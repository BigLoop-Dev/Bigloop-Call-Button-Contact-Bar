<?php
/**
 * Checks for the WordPress.org review fixes: lookup permissions, sanitized country
 * detection, opt-in Google Analytics events and enqueued widget CSS.
 *
 * Usage: php tests/integration/review.php /path/to/wordpress http://site.test
 */
// phpcs:disable
$wp_dir = $argv[1] ?? '';
$url    = rtrim( $argv[2] ?? '', '/' );
$_SERVER['HTTP_HOST']   = parse_url( $url, PHP_URL_HOST );
$_SERVER['REQUEST_URI'] = '/';
require $wp_dir . '/wp-load.php';
$fail = 0; $pass = 0;
function ok( $c, $l, $d = '' ) { global $fail, $pass; if ( $c ) { $pass++; echo "  ✓ $l\n"; } else { $fail++; echo "  ✗ $l" . ( $d ? " — $d" : '' ) . "\n"; } }
function r( $m, $p, $q_args = array() ) { $q = new WP_REST_Request( $m, '/bigloop-call-button/v1' . $p ); $q->set_query_params( $q_args ); $res = rest_do_request( $q ); return array( $res->get_status(), json_decode( wp_json_encode( rest_get_server()->response_to_data( $res, false ) ), true ) ); }
function labels( $items ) { return is_array( $items ) ? array_column( $items, 'label' ) : array(); }

// A hidden post type and taxonomy, like an LMS or membership plugin might register.
register_post_type( 'blcbt_secret', array( 'public' => false, 'show_ui' => true, 'label' => 'Secret' ) );
register_taxonomy( 'blcbt_secret_tax', 'post', array( 'public' => false, 'show_ui' => true, 'label' => 'Secret tax' ) );
wp_set_current_user( 1 );
do_action( 'rest_api_init', rest_get_server() );

$made = array();
$admin_id = 1;
$author   = get_user_by( 'login', 'blcbt_author' );
$author   = $author ? $author->ID : wp_insert_user( array( 'user_login' => 'blcbt_author', 'user_pass' => wp_generate_password(), 'role' => 'author', 'user_email' => 'blcbt_author@example.com' ) );
$made[] = $secret  = wp_insert_post( array( 'post_type' => 'blcbt_secret', 'post_status' => 'publish', 'post_title' => 'BLCBT Hidden CPT item' ) );
$made[] = $private = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'private', 'post_title' => 'BLCBT Admin private post', 'post_author' => $admin_id ) );
$made[] = $draft   = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'draft', 'post_title' => 'BLCBT Admin draft post', 'post_author' => $admin_id ) );
$made[] = $public  = wp_insert_post( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => 'BLCBT Public post', 'post_author' => $admin_id ) );
$term = wp_insert_term( 'BLCBT hidden term', 'blcbt_secret_tax' );
$cat  = wp_insert_term( 'BLCBT public category', 'category' );

echo "Lookup: administrator\n";
list( $s, $items ) = r( 'GET', '/lookup/posts', array( 'type' => 'blcbt_secret' ) );
ok( 200 === $s && array() === $items, 'non-public post type returns nothing', wp_json_encode( $items ) );
list( , $items ) = r( 'GET', '/lookup/posts', array( 'type' => 'post', 'search' => 'BLCBT' ) );
$l = labels( $items );
ok( in_array( 'BLCBT Public post', $l, true ) && in_array( 'Private: BLCBT Admin private post', $l, true ) && in_array( 'BLCBT Admin draft post', $l, true ), 'admin sees public, private and draft posts', wp_json_encode( $l ) );
list( , $items ) = r( 'GET', '/lookup/posts', array( 'type' => 'nav_menu_item' ) );
ok( array() === $items, 'internal post types (nav_menu_item) return nothing' );
list( , $items ) = r( 'GET', '/lookup/terms', array( 'taxonomy' => 'blcbt_secret_tax' ) );
ok( array() === $items, 'non-public taxonomy returns nothing', wp_json_encode( $items ) );
list( , $items ) = r( 'GET', '/lookup/terms', array( 'taxonomy' => 'category', 'search' => 'BLCBT' ) );
ok( in_array( 'BLCBT public category', labels( $items ), true ), 'public category terms listed' );

echo "Lookup: author given plugin access\n";
$grant = static function ( $granted, $user ) use ( $author ) { return $granted || (int) $user->ID === (int) $author; };
add_filter( 'bigloop_cb/can_manage', $grant, 10, 2 );
wp_set_current_user( $author );
list( $s, $items ) = r( 'GET', '/lookup/posts', array( 'type' => 'post', 'search' => 'BLCBT' ) );
$l = labels( $items );
ok( 200 === $s && in_array( 'BLCBT Public post', $l, true ), 'author sees published posts', $s . ' ' . wp_json_encode( $l ) );
ok( ! in_array( 'Private: BLCBT Admin private post', $l, true ) && ! in_array( 'BLCBT Admin private post', $l, true ) && ! in_array( 'BLCBT Admin draft post', $l, true ), 'author does not see others\' private or draft titles', wp_json_encode( $l ) );
list( , $items ) = r( 'GET', '/lookup/posts', array( 'type' => 'post', 'include' => $private . ',' . $draft . ',' . $public ) );
ok( array( 'BLCBT Public post' ) === labels( $items ), 'resolving ids never reveals restricted titles', wp_json_encode( $items ) );
list( , $items ) = r( 'GET', '/lookup/posts', array( 'type' => 'page' ) );
ok( array() === $items, 'author cannot list pages (no edit_pages)', wp_json_encode( $items ) );
remove_filter( 'bigloop_cb/can_manage', $grant, 10 );
list( $s ) = r( 'GET', '/lookup/posts', array( 'type' => 'post' ) );
ok( in_array( $s, array( 401, 403 ), true ), 'author without plugin access is refused', (string) $s );
wp_set_current_user( 1 );

echo "Country detection\n";
$settings = bigloop_call_button()->container()->get( \Bigloop\CallButton\Settings\Settings::class );
$before   = $settings->all();
$settings->update( array( 'geo' => array( 'enabled' => true, 'source' => 'auto', 'header' => 'GEOIP_COUNTRY_CODE' ) ) );
$geo = new \Bigloop\CallButton\Geo\GeoService( $settings );
$seen = array();
$spy  = static function ( $code, $source ) use ( &$seen ) { $seen[] = func_get_args(); return $code; };
add_filter( 'bigloop_cb/geo_country', $spy, 10, 2 );
ok( 'GB' === $geo->country( array( 'HTTP_CF_IPCOUNTRY' => ' gb ' ) ), 'Cloudflare header trimmed and upper-cased' );
ok( array( 'GB', 'auto' ) === ( $seen[0] ?? null ), 'filter gets only the validated code and the source setting, not $_SERVER', wp_json_encode( $seen ) );
ok( 'US' === $geo->country( array( 'HTTP_CF_IPCOUNTRY' => '<b>US</b>' ) ), 'markup in the header is stripped' );
ok( null === $geo->country( array( 'HTTP_CF_IPCOUNTRY' => 'US; DROP' ) ), 'anything but a two-letter code is rejected' );
ok( 'FR' === $geo->country( array( 'HTTP_CF_IPCOUNTRY' => 'XX', 'GEOIP_COUNTRY_CODE' => 'fr' ) ), 'auto falls back to the configured header' );
ok( null === $geo->country( array( 'HTTP_CF_IPCOUNTRY' => array( 'US' ) ) ), 'non-string header ignored' );
$_SERVER['HTTP_CF_IPCOUNTRY'] = "de\\";
ok( 'DE' === $geo->country(), 'real $_SERVER value is unslashed and sanitized' );
$_SERVER['HTTP_CF_IPCOUNTRY'] = 'de';
ok( 'DE' === $geo->country(), 'real $_SERVER value read' );
unset( $_SERVER['HTTP_CF_IPCOUNTRY'] );
remove_filter( 'bigloop_cb/geo_country', $spy, 10 );

echo "Google Analytics events are opt-in
";
$schema = $settings->schema();
ok( false === ( $schema['analytics']['ga_events']['default'] ?? null ), 'ga_events defaults to off' );
$settings->update( array( 'analytics' => array( 'ga_events' => false ) ) );
$cfg = \Bigloop\CallButton\Analytics\AnalyticsServiceProvider::frontend_config( $settings );
ok( '' === $cfg['ga'], 'no GA event name sent to the browser while off' );
$settings->update( array( 'analytics' => array( 'ga_events' => true ) ) );
$cfg = \Bigloop\CallButton\Analytics\AnalyticsServiceProvider::frontend_config( $settings );
ok( 'bigloop_contact_click' === $cfg['ga'], 'event name sent once turned on' );

echo "Widget CSS uses the style API
";
$settings->update( $before );
list( , $w ) = array( null, wp_insert_post( array( 'post_type' => 'blcb_widget', 'post_status' => 'publish', 'post_title' => 'BLCBT review widget' ) ) );
$html = (string) @file_get_contents( $url . '/', false, stream_context_create( array( 'http' => array( 'timeout' => 20, 'ignore_errors' => true ) ) ) );
ok( false === strpos( $html, 'blcb-inline-css' ), 'no hand-written <style> tag' );
if ( false !== strpos( $html, 'id="blcb-root"' ) ) {
	ok( (bool) preg_match( "#<style id=[\"']bigloop-call-button-widgets-inline-css[\"']>[^<]*\\#blcb-w-#", $html ), 'widget CSS printed by wp_add_inline_style()' );
	ok( strpos( $html, "bigloop-call-button-widgets-inline-css" ) < strpos( $html, 'id="blcb-root"' ), 'CSS printed before the widget markup' );
} else {
	echo "  (no widget on the home page; covered by widgets.php)\n";
}
wp_delete_post( $w, true );

foreach ( $made as $id ) { wp_delete_post( $id, true ); }
if ( ! is_wp_error( $term ) ) { wp_delete_term( $term['term_id'], 'blcbt_secret_tax' ); }
if ( ! is_wp_error( $cat ) ) { wp_delete_term( $cat['term_id'], 'category' ); }
require_once ABSPATH . 'wp-admin/includes/user.php';
wp_delete_user( $author );

echo "\n$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
