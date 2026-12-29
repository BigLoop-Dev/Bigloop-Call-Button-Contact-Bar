<?php
/**
 * Translations: bundled language files, translated defaults on the front end, multilingual
 * plugin support (WPML and Polylang simulated with their public APIs) and the Language rule.
 *
 * The test site needs the test-locale mu-plugin (?test_locale=xx_XX forces a locale).
 *
 * Usage: php tests/integration/i18n.php /path/to/wordpress http://site.test
 */
// phpcs:disable
$wp_dir = $argv[1] ?? '';
$url    = rtrim( $argv[2] ?? '', '/' );
$_SERVER['HTTP_HOST']   = parse_url( $url, PHP_URL_HOST ) . ( parse_url( $url, PHP_URL_PORT ) ? ':' . parse_url( $url, PHP_URL_PORT ) : '' );
$_SERVER['REQUEST_URI'] = '/';
require $wp_dir . '/wp-load.php';
$fail = 0; $pass = 0;
function ok( $c, $l, $d = '' ) { global $fail, $pass; if ( $c ) { $pass++; echo "  ✓ $l\n"; } else { $fail++; echo "  ✗ $l" . ( '' !== $d ? " — $d" : '' ) . "\n"; } }
function r( $m, $p, $body = array(), $q_args = array() ) { $q = new WP_REST_Request( $m, '/bigloop-call-button/v1' . $p ); $q->set_query_params( $q_args ); if ( $body ) { $q->set_header( 'content-type', 'application/json' ); $q->set_body( wp_json_encode( $body ) ); } $res = rest_do_request( $q ); return array( $res->get_status(), json_decode( wp_json_encode( rest_get_server()->response_to_data( $res, false ) ), true ) ); }
function fetch( $u ) { return (string) @file_get_contents( $u, false, stream_context_create( array( 'http' => array( 'timeout' => 30, 'ignore_errors' => true ) ) ) ); }

use Bigloop\CallButton\I18n\Languages;
use Bigloop\CallButton\I18n\ContentTranslator;
use Bigloop\CallButton\Conditions\ConditionRegistry;
use Bigloop\CallButton\Conditions\Context;

wp_set_current_user( 1 );
$c = bigloop_call_button()->container();

echo "Bundled files\n";
$dir = BLCB_DIR . 'languages/';
foreach ( Languages::BUNDLED as $loc ) {
	$base = $dir . 'bigloop-call-button-contact-bar-' . $loc;
	ok( is_readable( $base . '.mo' ) && is_readable( $base . '.l10n.php' ) && is_readable( $base . '.po' ), "$loc: .po, .mo and .l10n.php present" );
	ok( 2 === count( glob( $base . '-*.json' ) ), "$loc: script JSON for the admin app and the block" );
	$php = include $base . '.l10n.php';
	ok( is_array( $php ) && count( $php['messages'] ) >= 900, "$loc: .l10n.php loads with all messages", is_array( $php ) ? (string) count( $php['messages'] ) : 'not an array' );
}
ok( is_readable( $dir . 'bigloop-call-button-contact-bar.pot' ), 'POT template present for translators' );

echo "Loader\n";
$langs = new Languages( $dir );
ok( 'es_ES' === $langs->bundled_locale( 'es_MX' ) && 'es_ES' === $langs->bundled_locale( 'es_AR' ), 'Spanish variants use es_ES' );
ok( 'ru_RU' === $langs->bundled_locale( 'ru_UA' ) && 'hy' === $langs->bundled_locale( 'hy' ) && 'ja' === $langs->bundled_locale( 'ja' ), 'Russian, Armenian, Japanese mapped' );
ok( 'de_DE' === $langs->bundled_locale( 'de_CH' ) && 'de_DE' === $langs->bundled_locale( 'de_DE_formal' ) && 'hi_IN' === $langs->bundled_locale( 'hi_IN' ), 'German variants use de_DE; Hindi mapped' );
ok( '' === $langs->bundled_locale( 'fr_FR' ) && '' === $langs->bundled_locale( 'en_US' ), 'unbundled languages left alone' );
$admin_md5 = md5( 'assets/build/admin.js' );
$from_wp   = WP_LANG_DIR . '/plugins/bigloop-call-button-contact-bar-es_MX-' . $admin_md5 . '.json';
ok( $dir . 'bigloop-call-button-contact-bar-es_ES-' . $admin_md5 . '.json' === $langs->script_file( $from_wp, 'bigloop-call-button-admin', 'bigloop-call-button-contact-bar' ), 'admin script falls back to the bundled JSON (es_MX → es_ES)' );
ok( $from_wp === $langs->script_file( $from_wp, 'x', 'other-domain' ), 'other text domains untouched' );
wp_mkdir_p( WP_LANG_DIR . '/plugins' );
$pack = WP_LANG_DIR . '/plugins/bigloop-call-button-contact-bar-ja-' . $admin_md5 . '.json';
file_put_contents( $pack, '{}' );
ok( $pack === $langs->script_file( $pack, 'bigloop-call-button-admin', 'bigloop-call-button-contact-bar' ), 'a language-pack JSON wins over the bundled one' );
unlink( $pack );

$cli = static function ( string $locale, string $code ): string {
	$cmd = 'BLCB_TEST_LOCALE=' . escapeshellarg( $locale ) . ' ' . escapeshellarg( PHP_BINARY ) . ' -r ' . escapeshellarg( '$_SERVER["HTTP_HOST"]=' . var_export( $_SERVER['HTTP_HOST'], true ) . '; require ' . var_export( ABSPATH . 'wp-load.php', true ) . '; ' . $code );
	return trim( (string) shell_exec( $cmd ) );
};
ok( 'Связаться с нами' === $cli( 'ru_RU', 'echo __( "Contact us", "bigloop-call-button-contact-bar" );' ), 'ru_RU strings load in a fresh request' );
$pack_mo = WP_LANG_DIR . '/plugins/bigloop-call-button-contact-bar-ja.l10n.php';
file_put_contents( $pack_mo, "<?php return ['messages'=>['Contact us'=>'PACK']];" );
ok( 'PACK' === $cli( 'ja', 'echo __( "Contact us", "bigloop-call-button-contact-bar" );' ), 'a WordPress.org language pack takes priority over the bundled file' );
unlink( $pack_mo );
ok( 'お問い合わせ' === $cli( 'ja', 'echo __( "Contact us", "bigloop-call-button-contact-bar" );' ), 'without the pack the bundled Japanese is used' );

echo "Front end: default labels follow the visitor's language\n";
list( , $act ) = r( 'POST', '/actions', array( 'type' => 'phone', 'label' => '', 'value' => array( 'number' => '+1 555 010 0199' ) ) );
list( , $own ) = r( 'POST', '/actions', array( 'type' => 'email', 'label' => 'Write to Anna', 'tooltip' => 'Replies within a day', 'value' => array( 'address' => 'anna@example.com' ) ) );
list( $s, $w ) = r( 'POST', '/widgets', array( 'title' => 'i18n test', 'enabled' => true, 'config' => array( 'type' => 'menu', 'actions' => array( array( 'id' => $act['id'] ), array( 'id' => $own['id'] ) ), 'rules' => array( 'match' => 'all', 'items' => array( array( 'type' => 'url', 'op' => 'contains', 'value' => 'blcbi18n' ) ) ) ) ) );
ok( in_array( $s, array( 200, 201 ), true ) && ! empty( $w['id'] ), 'test widget created', $s . ' ' . wp_json_encode( $w ) );
$snap = $c->get( \Bigloop\CallButton\Rendering\RuntimeCompiler::class )->rebuild();
$mine = array_values( array_filter( $snap['widgets'], static fn( $x ) => (int) $x['id'] === (int) $w['id'] ) )[0] ?? array();
ok( 'type' === ( $mine['actions'][0]['label_from'] ?? '' ) && 'action' === ( $mine['actions'][1]['label_from'] ?? '' ), 'snapshot records where each label comes from' );
$expect = array(
	'es_ES' => array( 'Llamada telefónica', 'Opciones de contacto' ),
	'ja'    => array( '電話をかける', '連絡方法' ),
	'ru_RU' => array( 'Телефонный звонок', 'Способы связи' ),
	'hy'    => array( 'Հեռախոսազանգ', 'Կապի տարբերակներ' ),
	'de_DE' => array( 'Anruf', 'Kontaktmöglichkeiten' ),
	'hi_IN' => array( 'फ़ोन कॉल', 'संपर्क विकल्प' ),
);
foreach ( $expect as $loc => $want ) {
	$html = fetch( $url . '/blcbi18n/?test_locale=' . $loc );
	ok( false !== strpos( $html, $want[0] ) && false !== strpos( $html, $want[1] ), "$loc: type label and menu name rendered in $loc" );
	ok( false !== strpos( $html, 'Write to Anna' ), "$loc: the owner's own label is kept as typed" );
}
$html = fetch( $url . '/blcbi18n/?test_locale=fr_FR' );
ok( false !== strpos( $html, 'Phone call' ), 'fr_FR (not bundled): English defaults' );

echo "WPML (simulated through its public filters)\n";
$t        = $c->get( ContentTranslator::class );
$wpml_reg = array();
add_action( 'wpml_register_single_string', static function ( $ctx, $name, $value ) use ( &$wpml_reg ) { $wpml_reg[ $name ] = array( $ctx, $value ); }, 10, 3 );
$wpml_tr = array(
	'Action #' . $own['id'] . ': label'   => 'Escribe a Anna',
	'Action #' . $own['id'] . ': tooltip' => 'Respondemos en un día',
	'Action #' . $own['id'] . ': link'    => 'mailto:ana@example.es',
	'Action #' . $act['id'] . ': link'    => 'javascript:alert(1)',
);
add_filter( 'wpml_translate_single_string', static fn( $v, $ctx, $name ) => ContentTranslator::CONTEXT === $ctx && isset( $wpml_tr[ $name ] ) ? $wpml_tr[ $name ] : $v, 10, 3 );
add_filter( 'wpml_current_language', static fn() => 'es' );
add_filter( 'wpml_active_languages', static fn() => array( 'en' => array( 'native_name' => 'English' ), 'es' => array( 'native_name' => 'Español' ) ) );
ok( 'wpml' === $t->provider(), 'WPML detected' );
delete_option( ContentTranslator::WPML_OPTION );
$t->register_wpml( $snap );
$name = 'Action #' . $own['id'] . ': tooltip';
ok( isset( $wpml_reg[ $name ] ) && array( ContentTranslator::CONTEXT, 'Replies within a day' ) === $wpml_reg[ $name ], 'strings registered in the "Bigloop Call Button & Contact Bar" group' );
ok( ! isset( $wpml_reg[ 'Action #' . $act['id'] . ': label' ] ), "a type's default label is not registered (the plugin translates it)" );
ok( isset( $wpml_reg[ 'Action #' . $act['id'] . ': link' ] ), 'links are registered, so each language can use its own number' );
$count = count( $wpml_reg );
$wpml_reg = array();
$t->register_wpml( $snap );
ok( array() === $wpml_reg && $count > 0, 'unchanged strings are not registered again' );
$loc = $t->localize( $mine );
ok( 'Escribe a Anna' === $loc['actions'][1]['label'] && 'Respondemos en un día' === $loc['actions'][1]['tooltip'], 'label and tooltip translated' );
ok( 'mailto:ana@example.es' === $loc['actions'][1]['href'], 'translated link used' );
ok( 0 === strpos( $loc['actions'][0]['href'], 'tel:' ), 'an unsafe translated link (javascript:) is ignored', $loc['actions'][0]['href'] );
$html = $c->get( \Bigloop\CallButton\Rendering\Renderer::class )->floating( $mine );
ok( false !== strpos( $html, 'Escribe a Anna' ) && false !== strpos( $html, 'mailto:ana@example.es' ) && false === strpos( $html, 'javascript:' ), 'renderer outputs the translated widget' );
ok( 'es' === ContentTranslator::detect_language(), 'current language read from WPML' );
list( , $meta ) = r( 'GET', '/conditions' );
ok( array( 'en', 'es' ) === array_column( (array) ( $meta['languages'] ?? array() ), 'value' ), 'Language rule offers WPML languages', wp_json_encode( $meta['languages'] ?? null ) );

echo "Language display rule\n";
$reg  = $c->get( ConditionRegistry::class );
$rule = array( 'match' => 'all', 'items' => array( array( 'type' => 'language', 'op' => 'in', 'value' => array( 'es' ) ) ) );
ok( array() === $reg->sanitize( $rule )['errors'], 'rule validates' );
ok( 'show' === $reg->evaluate( $rule['items'] ? $rule : $rule, new Context( array( 'language' => 'es' ) ) )['result'], 'shows for Spanish' );
ok( 'hide' === $reg->evaluate( $rule, new Context( array( 'language' => 'en' ) ) )['result'], 'hides for English' );
$rule['items'][0]['op'] = 'not_in';
ok( 'show' === $reg->evaluate( $rule, new Context( array( 'language' => 'en' ) ) )['result'], '"is not one of" works' );
ok( 'hide' === $reg->evaluate( $rule, new Context( array( 'language' => 'ES' ) ) )['result'], 'case-insensitive' );

echo "Polylang (simulated with its API functions)\n";
$GLOBALS['pll_registered'] = array();
if ( ! function_exists( 'pll__' ) ) {
	define( 'POLYLANG_VERSION', 'test' );
	function pll__( $s ) { return 'Write to Anna' === $s ? 'Пишите Анне' : $s; }
	function pll_register_string( $name, $string, $group = 'polylang', $multiline = false ) { $GLOBALS['pll_registered'][ $name ] = array( $string, $group ); }
	function pll_current_language( $field = 'slug' ) { return 'ru'; }
	function pll_languages_list( $args = array() ) { return 'name' === ( $args['fields'] ?? '' ) ? array( 'English', 'Русский' ) : array( 'en', 'ru' ); }
}
ok( 'polylang' === $t->provider(), 'Polylang detected (and preferred)' );
$t->register_polylang( $snap );
ok( isset( $GLOBALS['pll_registered'][ 'Action #' . $own['id'] . ': label' ] ) && ContentTranslator::CONTEXT === $GLOBALS['pll_registered'][ 'Action #' . $own['id'] . ': label' ][1], 'strings registered with pll_register_string' );
$loc = $t->localize( $mine );
ok( 'Пишите Анне' === $loc['actions'][1]['label'], 'label translated with pll__' );
ok( 'ru' === ContentTranslator::detect_language(), 'current language read from Polylang' );
ok( array( 'en', 'ru' ) === array_column( $t->languages(), 'value' ), 'Language rule offers Polylang languages' );

echo "Other plugins: bigloop_cb/translate_text\n";
add_filter( 'bigloop_cb/translate_text', static fn( $out, $orig, $name, $kind ) => 'line' === $kind && 'Write to Anna' === $orig ? '<b>Custom</b>' : $out, 10, 4 );
$loc = $t->localize( $mine );
ok( 'Custom' === $loc['actions'][1]['label'], 'filter applies; markup is stripped' );

r( 'DELETE', '/widgets/' . $w['id'] );
r( 'DELETE', '/actions/' . $act['id'] );
r( 'DELETE', '/actions/' . $own['id'] );
delete_option( ContentTranslator::WPML_OPTION );

echo "\n$pass passed, $fail failed\n";
exit( $fail ? 1 : 0 );
