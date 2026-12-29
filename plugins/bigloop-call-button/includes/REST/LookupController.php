<?php
/**
 * Lookups for rule pickers + public country endpoint.
 *
 * @package Bigloop\CallButton
 */

namespace Bigloop\CallButton\REST;

use Bigloop\CallButton\Conditions\ConditionRegistry;
use Bigloop\CallButton\Geo\GeoService;
use Bigloop\CallButton\I18n\ContentTranslator;

defined( 'ABSPATH' ) || exit;

/**
 * Routes:
 *   GET /conditions                       Condition types + post types + taxonomies (admin).
 *   GET /lookup/posts?type=&search=&include=   (admin)
 *   GET /lookup/terms?taxonomy=&search=&include= (admin)
 *   GET /geo                              Public: { country } for client-side country rules. Never cached.
 */
final class LookupController extends Controller {

	/**
	 * Conditions.
	 *
	 * @var ConditionRegistry
	 */
	private $conditions;

	/**
	 * Geo.
	 *
	 * @var GeoService
	 */
	private $geo;

	/**
	 * Content translator (languages for the Language rule).
	 *
	 * @var ContentTranslator|null
	 */
	private $translator;

	/**
	 * Constructor.
	 *
	 * @param ConditionRegistry      $conditions Conditions.
	 * @param GeoService             $geo        Geo.
	 * @param ContentTranslator|null $translator Content translator.
	 */
	public function __construct( ConditionRegistry $conditions, GeoService $geo, ?ContentTranslator $translator = null ) {
		$this->conditions = $conditions;
		$this->geo        = $geo;
		$this->translator = $translator;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		$ns   = RestServiceProvider::REST_NAMESPACE;
		$perm = array( $this, 'can_manage' );
		register_rest_route(
			$ns,
			'/conditions',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'conditions' ),
				'permission_callback' => $perm,
			)
		);
		register_rest_route(
			$ns,
			'/lookup/posts',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'posts' ),
				'permission_callback' => $perm,
			)
		);
		register_rest_route(
			$ns,
			'/lookup/terms',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'terms' ),
				'permission_callback' => $perm,
			)
		);
		register_rest_route(
			$ns,
			'/geo',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'country' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Condition types and pickers' option lists.
	 *
	 * @return \WP_REST_Response
	 */
	public function conditions(): \WP_REST_Response {
		$post_types = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $pt ) {
			if ( 'attachment' !== $pt->name ) {
				$post_types[] = array(
					'value' => $pt->name,
					'label' => $pt->labels->singular_name,
				);
			}
		}
		$taxonomies = array();
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $tax ) {
			if ( 'post_format' !== $tax->name ) {
				$taxonomies[] = array(
					'value' => $tax->name,
					'label' => $tax->labels->singular_name,
				);
			}
		}
		return rest_ensure_response(
			array(
				'conditions'  => array_values( array_map( static fn( $c ) => $c->to_array(), $this->conditions->all() ) ),
				'post_types'  => $post_types,
				'taxonomies'  => $taxonomies,
				'languages'   => $this->translator ? $this->translator->languages() : array(),
				'geo_enabled' => $this->geo->enabled(),
				'woocommerce' => class_exists( 'WooCommerce' ),
			)
		);
	}

	/**
	 * Post search (or resolve ids to titles with include=).
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function posts( \WP_REST_Request $request ): \WP_REST_Response {
		$type = sanitize_key( (string) $request->get_param( 'type' ) );
		$type = '' !== $type ? $type : 'page';
		$pto  = get_post_type_object( $type );
		// Only the public post types the rule editor offers, and only those the user can edit.
		if ( ! $pto || ! $pto->public || 'attachment' === $type || ! current_user_can( $pto->cap->edit_posts ) ) {
			return rest_ensure_response( array() );
		}

		// Drafts, scheduled and private posts are listed only to users who can see other people's.
		$statuses = array( 'publish' );
		if ( current_user_can( $pto->cap->edit_others_posts ) ) {
			$statuses[] = 'future';
			$statuses[] = 'draft';
		}
		if ( current_user_can( $pto->cap->read_private_posts ) ) {
			$statuses[] = 'private';
		}

		$include = array_filter( array_map( 'absint', explode( ',', (string) $request->get_param( 'include' ) ) ) );
		$args    = array(
			'post_type'      => $type,
			'post_status'    => $statuses,
			'posts_per_page' => 20,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'no_found_rows'  => true,
		);
		if ( $include ) {
			$args['post__in']       = array_slice( $include, 0, 100 );
			$args['posts_per_page'] = count( $args['post__in'] );
			$args['orderby']        = 'post__in';
		} elseif ( '' !== (string) $request->get_param( 'search' ) ) {
			$args['s'] = sanitize_text_field( (string) $request->get_param( 'search' ) );
		}

		$items = array();
		foreach ( get_posts( $args ) as $post ) {
			// Final per-post check, so a title is never returned to someone who may not read the post.
			if ( ! current_user_can( 'read_post', $post->ID ) ) {
				continue;
			}
			$label   = html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' );
			$items[] = array(
				'value' => (int) $post->ID,
				'label' => '' !== $label ? $label : sprintf( '#%d', $post->ID ),
			);
		}
		return rest_ensure_response( $items );
	}

	/**
	 * Term search (or resolve ids).
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function terms( \WP_REST_Request $request ): \WP_REST_Response {
		$taxonomy = sanitize_key( (string) $request->get_param( 'taxonomy' ) );
		$tax      = get_taxonomy( $taxonomy );
		// Only the public taxonomies the rule editor offers, and only to users who may assign their terms.
		if ( ! $tax || ! $tax->public || 'post_format' === $taxonomy || ! current_user_can( $tax->cap->assign_terms ) ) {
			return rest_ensure_response( array() );
		}
		$include = array_filter( array_map( 'absint', explode( ',', (string) $request->get_param( 'include' ) ) ) );
		$args    = array(
			'taxonomy'   => $taxonomy,
			'hide_empty' => false,
			'number'     => 30,
		);
		if ( $include ) {
			$args['include'] = array_slice( $include, 0, 100 );
		} elseif ( '' !== (string) $request->get_param( 'search' ) ) {
			$args['search'] = sanitize_text_field( (string) $request->get_param( 'search' ) );
		}
		$terms = get_terms( $args );
		return rest_ensure_response(
			is_wp_error( $terms ) ? array() : array_map(
				static function ( $t ) {
					return array(
						'value' => (int) $t->term_id,
						'label' => html_entity_decode( $t->name, ENT_QUOTES, 'UTF-8' ),
					);
				},
				$terms
			)
		);
	}

	/**
	 * Visitor country (public, uncached, no data stored).
	 *
	 * @return \WP_REST_Response
	 */
	public function country(): \WP_REST_Response {
		$response = rest_ensure_response( array( 'country' => $this->geo->country() ) );
		$response->header( 'Cache-Control', 'no-store, private, max-age=0' );
		$response->header( 'Vary', '*' );
		return $response;
	}
}
