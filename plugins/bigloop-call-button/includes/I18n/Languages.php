<?php
/**
 * Loads the translations bundled in /languages when WordPress has no language pack.
 *
 * @package Bigloop\CallButton
 */

namespace Bigloop\CallButton\I18n;

defined( 'ABSPATH' ) || exit;

/**
 * Bundled translations, used only as a fallback.
 *
 * Language packs from translate.wordpress.org (in wp-content/languages/plugins) always win, so
 * community translations can improve on the bundled ones. Regional variants fall back to the
 * bundled language (es_MX and es_AR use es_ES, de_CH and de_DE_formal use de_DE, for example).
 */
final class Languages {

	public const DOMAIN = 'bigloop-call-button-contact-bar';

	/**
	 * Bundled locales.
	 *
	 * @var string[]
	 */
	public const BUNDLED = array( 'de_DE', 'es_ES', 'hi_IN', 'hy', 'ja', 'ru_RU' );

	/**
	 * Folder holding the bundled files (with trailing slash).
	 *
	 * @var string
	 */
	private $dir;

	/**
	 * Text domain.
	 *
	 * @var string
	 */
	private $domain;

	/**
	 * Bundled locales.
	 *
	 * @var string[]
	 */
	private $bundled;

	/**
	 * Constructor.
	 *
	 * @param string   $dir     Folder holding the bundled files.
	 * @param string   $domain  Text domain.
	 * @param string[] $bundled Bundled locales.
	 */
	public function __construct( string $dir, string $domain = self::DOMAIN, array $bundled = self::BUNDLED ) {
		$this->dir     = trailingslashit( $dir );
		$this->domain  = $domain;
		$this->bundled = $bundled;
	}

	/**
	 * Hooks the loaders.
	 *
	 * @return void
	 */
	public function register(): void {
		// Before anything on init renders text; translations must not load before init (WordPress 6.7+).
		add_action( 'init', array( $this, 'load' ), 0 );
		add_action( 'change_locale', array( $this, 'reload' ) );
		add_filter( 'load_script_translation_file', array( $this, 'script_file' ), 10, 3 );
	}

	/**
	 * Bundled locale that serves a WordPress locale, or '' when none does.
	 *
	 * @param string $locale WordPress locale, e.g. es_MX.
	 * @return string
	 */
	public function bundled_locale( string $locale ): string {
		if ( in_array( $locale, $this->bundled, true ) ) {
			return $locale;
		}
		$lang = strtolower( (string) strtok( $locale, '_' ) );
		foreach ( $this->bundled as $candidate ) {
			if ( strtolower( (string) strtok( $candidate, '_' ) ) === $lang ) {
				return $candidate;
			}
		}
		return '';
	}

	/**
	 * Whether WordPress has a language pack for this domain and locale.
	 *
	 * @param string $locale Locale.
	 * @return bool
	 */
	private function has_language_pack( string $locale ): bool {
		$base = WP_LANG_DIR . '/plugins/' . $this->domain . '-' . $locale;
		return is_readable( $base . '.mo' ) || is_readable( $base . '.l10n.php' );
	}

	/**
	 * Loads the bundled PHP translations for the current locale when no language pack exists.
	 *
	 * @return void
	 */
	public function load(): void {
		$this->load_for( determine_locale() );
	}

	/**
	 * Reloads after switch_to_locale() / restore_previous_locale().
	 *
	 * @param string $locale New locale.
	 * @return void
	 */
	public function reload( $locale ): void {
		unload_textdomain( $this->domain, true );
		$this->load_for( (string) $locale );
	}

	/**
	 * Loads the bundled file serving a locale.
	 *
	 * @param string $locale Locale.
	 * @return void
	 */
	private function load_for( string $locale ): void {
		$bundled = $this->bundled_locale( $locale );
		if ( '' === $bundled || $this->has_language_pack( $locale ) ) {
			return; // English, an unbundled language, or a language pack WordPress loads itself.
		}
		// load_textdomain() prefers the .l10n.php file next to the .mo (WordPress 6.5+).
		load_textdomain( $this->domain, $this->dir . $this->domain . '-' . $bundled . '.mo', $locale );
	}

	/**
	 * Points script translations at the bundled JSON when WordPress has none.
	 *
	 * @param string|false $file   Translation file WordPress will read.
	 * @param string       $handle Script handle.
	 * @param string       $domain Text domain.
	 * @return string|false
	 */
	public function script_file( $file, $handle, $domain ) {
		if ( $domain !== $this->domain || ! is_string( $file ) || is_readable( $file ) ) {
			return $file;
		}
		// WordPress names the file {domain}-{locale}-{md5 of the script path}.json.
		$name = basename( $file );
		if ( ! preg_match( '/^' . preg_quote( $this->domain, '/' ) . '-(.+)-([a-f0-9]{32})\.json$/', $name, $m ) ) {
			return $file;
		}
		$bundled = $this->bundled_locale( $m[1] );
		if ( '' === $bundled ) {
			return $file;
		}
		$candidate = $this->dir . $this->domain . '-' . $bundled . '-' . $m[2] . '.json';
		return is_readable( $candidate ) ? $candidate : $file;
	}
}
