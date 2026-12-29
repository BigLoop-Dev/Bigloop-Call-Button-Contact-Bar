<?php
/**
 * Menu layouts and animations: Free's one layout, extension-provided ones, fallback when the extension is gone.
 * Covers Free only; when Pro is active its Menu layouts module is switched off and on through its option.
 *
 * Usage: php tests/integration/layouts.php /path/to/wordpress http://127.0.0.1:8890
 */
// phpcs:disable
[ , $wp_dir, $url ] = $argv + array( '', '', '' );
$url                = rtrim( $url, '/' );
$_SERVER['HTTP_HOST'] = parse_url( $url, PHP_URL_HOST ) . ':' . parse_url( $url, PHP_URL_PORT );
require $wp_dir . '/wp-load.php';

$fail = 0;
$pass = 0;
function ok( $c, $l, $d = '' ) { global $fail, $pass; if ( $c ) { $pass++; echo "  ✓ $l\n"; } else { $fail++; echo "  ✗ $l" . ( $d ? " — $d" : '' ) . "\n"; } }
function r( $m, $p, $b = null ) { $q = new WP_REST_Request( $m, '/bigloop-call-button/v1' . $p ); if ( null !== $b ) { $q->set_header( 'content-type', 'application/json' ); $q->set_body( wp_json_encode( $b ) ); } $res = rest_do_request( $q ); return array( $res->get_status(), json_decode( wp_json_encode( rest_get_server()->response_to_data( $res, false ) ), true ) ); }
function fetch( $u ) { return (string) @file_get_contents( $u, false, stream_context_create( array( 'http' => array( 'timeout' => 20, 'ignore_errors' => true ) ) ) ); }
// The widget's root element and the CSS for it on a fetched page.
function root_of( $html, $id ) { return preg_match( '/<div id="blcb-w-' . $id . '" class="([^"]*)"/', $html, $m ) ? $m[1] : ''; }

use Bigloop\CallButton\Rendering\MenuStyles;

foreach ( get_posts( array( 'post_type' => array( 'blcb_widget', 'blcb_action' ), 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ) as $id ) { wp_delete_post( $id, true ); }
wp_set_current_user( 1 );
do_action( 'rest_api_init', rest_get_server() );
$pro_active = class_exists( 'Bigloop\CallButtonPro\Modules\ModuleRegistry' );
$set_pro    = function ( $on ) {
	$state            = (array) get_option( 'blcbp_modules', array() );
	$state['layouts'] = $on;
	update_option( 'blcbp_modules', $state, false );
};
if ( $pro_active ) {
	$set_pro( false ); // Takes effect on the next request; this process already booted the module.
}

echo "Schema\n";
$d = MenuStyles::effective( array() );
ok( 'stack' === $d['layout'] && 'fold' === $d['animation'], 'defaults: stack layout, fold animation' );
[ , $phone ] = r( 'POST', '/actions', array( 'type' => 'phone', 'label' => 'Call', 'value' => array( 'number' => '+15550001111' ) ) );
[ , $mail ]  = r( 'POST', '/actions', array( 'type' => 'email', 'label' => 'Email', 'value' => array( 'address' => 'a@b.co' ) ) );
$refs = array( array( 'id' => $phone['id'] ), array( 'id' => $mail['id'] ) );
[ $s, $bad ] = r( 'POST', '/widgets', array( 'title' => 'Bad', 'config' => array( 'type' => 'menu', 'actions' => $refs, 'appearance' => array( 'menu_layout' => 'spiral' ), 'effects' => array( 'menu_animation' => 'wobble' ) ) ) );
ok( 400 === $s && isset( $bad['data']['errors']['appearance.menu_layout'], $bad['data']['errors']['effects.menu_animation'] ), 'unknown layout and animation rejected with field errors' );
[ $s, $w ] = r( 'POST', '/widgets', array( 'title' => 'Sunflower', 'enabled' => true, 'config' => array( 'type' => 'menu', 'actions' => $refs, 'appearance' => array( 'menu_layout' => 'sunflower', 'item_labels' => 'always' ), 'effects' => array( 'menu_animation' => 'pop' ) ) ) );
ok( 201 === $s && 'sunflower' === $w['config']['appearance']['menu_layout'] && 'pop' === $w['config']['effects']['menu_animation'], 'a Pro layout can be saved (kept even while unavailable)' );
[ , $old ] = r( 'GET', '/widgets/' . $w['id'] );
[ , $plain ] = r( 'POST', '/widgets', array( 'title' => 'Plain', 'enabled' => true, 'config' => array( 'type' => 'menu', 'actions' => $refs ) ) );
ok( 'stack' === $plain['config']['appearance']['menu_layout'] && 'fold' === $plain['config']['effects']['menu_animation'], 'new widgets default to stack and fold' );

echo "Free only (no extension)\n";
remove_all_filters( 'bigloop_cb/menu_styles' );
$avail = MenuStyles::available();
ok( array( 'stack' ) === $avail['layouts'] && array( 'fold' ) === $avail['animations'], 'only stack and fold are available' );
$html = fetch( $url . '/?nocache=' . wp_rand() );
$cls  = root_of( $html, $w['id'] );
ok( false !== strpos( $cls, 'blcb-layout--stack' ) && false !== strpos( $cls, 'blcb-menuanim--fold' ), 'saved Pro choices fall back to stack + fold on the site', $cls );
ok( (bool) preg_match( '/#blcb-w-' . $w['id'] . ' \.blcb-menu__list\{[^}]*--blcb-side:1/', $html ), 'stack placement CSS present, with the menu side for animations' );
ok( false === strpos( $html, 'layouts.css' ), 'no Pro layout assets without the extension' );

echo "With an extension\n";
add_filter( 'bigloop_cb/menu_styles', function ( $s ) { $s['layouts'][] = 'sunflower'; $s['layouts'][] = 'fullscreen'; $s['layouts'][] = 'bogus'; $s['animations'][] = 'pop'; return $s; } );
$avail = MenuStyles::available();
ok( array( 'stack', 'sunflower', 'fullscreen' ) === $avail['layouts'] && array( 'fold', 'pop' ) === $avail['animations'], 'extension adds layouts; unknown names ignored' );
$preview = function ( $appearance, $effects = array() ) use ( $refs ) {
	[ , $p ] = r( 'POST', '/widgets/preview', array( 'config' => array( 'type' => 'menu', 'actions' => $refs, 'appearance' => $appearance, 'effects' => $effects ) ) );
	return $p;
};
$p = $preview( array( 'menu_layout' => 'sunflower', 'item_labels' => 'always' ), array( 'menu_animation' => 'pop' ) );
ok( false !== strpos( $p['html'], 'blcb-layout--sunflower' ) && false !== strpos( $p['html'], 'blcb-menuanim--pop' ), 'sunflower + pop rendered when available' );
ok( false === strpos( $p['css'], '.blcb-menu__list{' ), 'no stack placement CSS for the sunflower (the layout places its own items)' );
ok( substr_count( $p['html'], 'blcb-item__label blcb-sr' ) === 2 && substr_count( $p['html'], 'blcb-tip' ) >= 2, 'sunflower: labels become tooltips even when "show labels" is chosen' );
$p = $preview( array( 'menu_layout' => 'fullscreen', 'item_labels' => 'never' ) );
ok( false !== strpos( $p['html'], 'blcb-layout--fullscreen' ) && 0 === substr_count( $p['html'], 'blcb-item__label blcb-sr' ) && false === strpos( $p['html'], 'blcb-tip' ), 'full screen: labels always shown, no tooltips' );
$p = $preview( array( 'menu_layout' => 'stack', 'item_labels' => 'never' ), array( 'menu_animation' => 'slide' ) );
ok( false !== strpos( $p['html'], 'blcb-layout--stack' ) && false !== strpos( $p['html'], 'blcb-menuanim--fold' ) && substr_count( $p['html'], 'blcb-item__label blcb-sr' ) === 2, 'stack keeps its label setting; an unregistered animation (slide) falls back to fold' );
[ , $btn ] = r( 'POST', '/widgets/preview', array( 'config' => array( 'type' => 'button', 'actions' => array( $refs[0] ), 'appearance' => array( 'menu_layout' => 'fullscreen' ) ) ) );
ok( false === strpos( $btn['html'], 'blcb-layout--' ), 'single buttons ignore menu layouts' );

if ( $pro_active ) {
	echo "Pro's Menu layouts module\n";
	$set_pro( true );
	$html = fetch( $url . '/?nocache=' . wp_rand() );
	$cls  = root_of( $html, $w['id'] );
	ok( false !== strpos( $cls, 'blcb-layout--sunflower' ) && false !== strpos( $cls, 'blcb-menuanim--pop' ), 'site renders the saved sunflower + pop with Pro on', $cls );
	ok( false !== strpos( $html, 'bigloop-call-button-pro/assets/build/layouts.css' ) && false !== strpos( $html, 'bigloop-call-button-pro/assets/build/layouts.js' ), 'Pro layout styles and script on the page' );
	ok( false === strpos( $html, '#blcb-w-' . $w['id'] . ' .blcb-menu__list{' ), 'no stack placement CSS for that widget' );
	$cls = root_of( $html, $plain['id'] );
	ok( false !== strpos( $cls, 'blcb-layout--stack' ), 'other widgets unchanged' );
	$set_pro( false );
	$html = fetch( $url . '/?nocache=' . wp_rand() );
	ok( false !== strpos( root_of( $html, $w['id'] ), 'blcb-layout--stack' ) && false === strpos( $html, 'layouts.css' ), 'module off: falls back to stack, no Pro assets' );
	$set_pro( true );
}

foreach ( array( $w['id'], $plain['id'] ) as $id ) { wp_delete_post( $id, true ); }
echo "\n{$pass} passed, {$fail} failed\n";
exit( $fail ? 1 : 0 );
