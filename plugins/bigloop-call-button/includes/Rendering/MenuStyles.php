<?php
/**
 * Menu layouts and menu animations.
 *
 * @package Bigloop\CallButton
 */

namespace Bigloop\CallButton\Rendering;

defined( 'ABSPATH' ) || exit;

/**
 * The free plugin has one menu layout ("stack") and one menu animation ("fold"). Extensions such as Pro
 * add more through the `bigloop_cb/menu_styles` filter. A widget saved with a style that is no longer
 * available (for example after Pro is deactivated) falls back to the free one; its saved choice is kept.
 */
final class MenuStyles {

	/** Every layout a widget may store. */
	public const LAYOUTS = array( 'stack', 'sunflower', 'fullscreen' );

	/** Every menu animation a widget may store. */
	public const ANIMATIONS = array( 'fold', 'pop', 'slide' );

	/**
	 * Styles that can be used right now.
	 *
	 * @return array{layouts: string[], animations: string[]}
	 */
	public static function available(): array {
		/**
		 * Filters the menu layouts and animations that can be used.
		 *
		 * @since 0.7.0
		 *
		 * @param array{layouts: string[], animations: string[]} $styles Available styles.
		 */
		$styles = (array) apply_filters(
			'bigloop_cb/menu_styles',
			array(
				'layouts'    => array( 'stack' ),
				'animations' => array( 'fold' ),
			)
		);
		return array(
			'layouts'    => array_values( array_unique( array_merge( array( 'stack' ), array_intersect( self::LAYOUTS, (array) ( $styles['layouts'] ?? array() ) ) ) ) ),
			'animations' => array_values( array_unique( array_merge( array( 'fold' ), array_intersect( self::ANIMATIONS, (array) ( $styles['animations'] ?? array() ) ) ) ) ),
		);
	}

	/**
	 * The layout and animation a widget actually renders with.
	 *
	 * @param array<string,mixed> $config Widget config.
	 * @return array{layout: string, animation: string}
	 */
	public static function effective( array $config ): array {
		$available = self::available();
		$layout    = (string) ( $config['appearance']['menu_layout'] ?? 'stack' );
		$animation = (string) ( $config['effects']['menu_animation'] ?? 'fold' );
		return array(
			'layout'    => in_array( $layout, $available['layouts'], true ) ? $layout : 'stack',
			'animation' => in_array( $animation, $available['animations'], true ) ? $animation : 'fold',
		);
	}
}
