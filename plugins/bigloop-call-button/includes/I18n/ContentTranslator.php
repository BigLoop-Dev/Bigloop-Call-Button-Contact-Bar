<?php
/**
 * Makes the text site owners type into widgets and actions translatable with multilingual plugins.
 *
 * @package Bigloop\CallButton
 */

namespace Bigloop\CallButton\I18n;

use Bigloop\CallButton\Actions\ActionTypeRegistry;
use Bigloop\CallButton\Actions\FieldValidator;

defined( 'ABSPATH' ) || exit;

/**
 * Registers widget and action text with WPML String Translation or Polylang, and swaps in the
 * translation for the visitor's language when a widget renders.
 *
 * Plugins that translate the finished page (TranslatePress, Weglot, GTranslate) need nothing from
 * here: the widget markup is part of the page they translate. Other plugins can hook
 * `bigloop_cb/translate_text`.
 */
final class ContentTranslator {

	/**
	 * Group name shown in WPML String Translation and Polylang's string list.
	 */
	public const CONTEXT = 'Bigloop Call Button & Contact Bar';

	/**
	 * Option holding the signature of the strings last registered with WPML.
	 */
	public const WPML_OPTION = 'blcb_wpml_strings';

	/**
	 * Action types (labels for actions that use their type's default label).
	 *
	 * @var ActionTypeRegistry
	 */
	private $types;

	/**
	 * Constructor.
	 *
	 * @param ActionTypeRegistry $types Action types.
	 */
	public function __construct( ActionTypeRegistry $types ) {
		$this->types = $types;
	}

	/**
	 * Which multilingual plugin is active: wpml, polylang or ''.
	 *
	 * @return string
	 */
	public function provider(): string {
		if ( defined( 'POLYLANG_VERSION' ) && function_exists( 'pll__' ) ) {
			return 'polylang';
		}
		if ( defined( 'ICL_SITEPRESS_VERSION' ) || has_filter( 'wpml_translate_single_string' ) ) {
			return 'wpml';
		}
		return '';
	}

	/**
	 * Visitor's current language code ('' when no multilingual plugin says).
	 *
	 * WPML and Polylang codes look like "en" or "pt-br"; without them this is the site locale.
	 *
	 * @return string
	 */
	public function current_language(): string {
		return self::detect_language();
	}

	/**
	 * Static form of current_language() for code without the container (display-rule context).
	 *
	 * @return string
	 */
	public static function detect_language(): string {
		$lang = '';
		if ( function_exists( 'pll_current_language' ) ) {
			$lang = (string) pll_current_language( 'slug' );
		} elseif ( has_filter( 'wpml_current_language' ) ) {
			$lang = (string) apply_filters( 'wpml_current_language', null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's public API hook.
		}
		if ( '' === $lang || 'all' === $lang ) {
			$lang = determine_locale();
		}
		/**
		 * Filters the language the "Language" display rule compares against.
		 *
		 * @since 0.8.0
		 *
		 * @param string $lang Language code or locale.
		 */
		return (string) apply_filters( 'bigloop_cb/current_language', $lang );
	}

	/**
	 * Languages for the "Language" display rule picker.
	 *
	 * @return array<int, array{value: string, label: string}>
	 */
	public function languages(): array {
		$out = array();
		if ( function_exists( 'pll_languages_list' ) ) {
			$slugs = (array) pll_languages_list( array( 'fields' => 'slug' ) );
			$names = (array) pll_languages_list( array( 'fields' => 'name' ) );
			foreach ( $slugs as $i => $slug ) {
				$out[] = array(
					'value' => (string) $slug,
					'label' => (string) ( $names[ $i ] ?? $slug ),
				);
			}
		} elseif ( has_filter( 'wpml_active_languages' ) ) {
			foreach ( (array) apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) ) as $code => $lang ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's public API hook.
				$out[] = array(
					'value' => (string) $code,
					'label' => (string) ( $lang['native_name'] ?? $lang['translated_name'] ?? $code ),
				);
			}
		} else {
			// The site's installed languages. Names come from PHP's intl extension when present;
			// nothing is fetched from WordPress.org.
			foreach ( array_unique( array_merge( array( get_locale() ), get_available_languages() ) ) as $locale ) {
				$label = $locale;
				if ( class_exists( '\\Locale' ) ) {
					$name  = \Locale::getDisplayName( $locale, $locale );
					$label = is_string( $name ) && '' !== $name ? $name . ' (' . $locale . ')' : $locale;
				}
				$out[] = array(
					'value' => $locale,
					'label' => $label,
				);
			}
		}
		/**
		 * Filters the languages offered by the "Language" display rule.
		 *
		 * @since 0.8.0
		 *
		 * @param array $out List of { value, label }.
		 */
		return (array) apply_filters( 'bigloop_cb/languages', $out );
	}

	/**
	 * Translatable strings in a snapshot, keyed by a stable name.
	 *
	 * Action text is named per action, so an action used in several widgets is translated once.
	 * A label a widget overrides is named per widget.
	 *
	 * @param array<string,mixed> $snapshot Runtime snapshot.
	 * @return array<string, array{value: string, kind: string}>
	 */
	public function strings( array $snapshot ): array {
		$out = array();
		foreach ( (array) ( $snapshot['widgets'] ?? array() ) as $w ) {
			$wid     = (int) ( $w['id'] ?? 0 );
			$content = (array) ( $w['config']['content'] ?? array() );
			foreach ( array(
				'label'      => 'button label',
				'menu_label' => 'menu label',
			) as $key => $what ) {
				if ( '' !== trim( (string) ( $content[ $key ] ?? '' ) ) ) {
					$out[ sprintf( 'Widget #%d: %s', $wid, $what ) ] = array(
						'value' => (string) $content[ $key ],
						'kind'  => 'line',
					);
				}
			}
			foreach ( (array) ( $w['actions'] ?? array() ) as $a ) {
				foreach ( $this->action_strings( $wid, $a ) as $name => $entry ) {
					$out[ $name ] = $entry;
				}
			}
		}
		return $out;
	}

	/**
	 * Translatable strings of one compiled action.
	 *
	 * @param int                 $wid Widget id.
	 * @param array<string,mixed> $a   Compiled action.
	 * @return array<string, array{value: string, kind: string}>
	 */
	private function action_strings( int $wid, array $a ): array {
		$aid  = (int) ( $a['id'] ?? 0 );
		$from = (string) ( $a['label_from'] ?? 'action' );
		$out  = array();
		if ( 'widget' === $from ) {
			$out[ sprintf( 'Widget #%d: label for action #%d', $wid, $aid ) ] = array(
				'value' => (string) $a['label'],
				'kind'  => 'line',
			);
		} elseif ( 'action' === $from ) {
			$out[ sprintf( 'Action #%d: label', $aid ) ] = array(
				'value' => (string) $a['label'],
				'kind'  => 'line',
			);
		}
		foreach ( array(
			'tooltip' => 'tooltip',
			'aria'    => 'screen reader label',
		) as $key => $what ) {
			if ( '' !== trim( (string) ( $a[ $key ] ?? '' ) ) ) {
				$out[ sprintf( 'Action #%d: %s', $aid, $what ) ] = array(
					'value' => (string) $a[ $key ],
					'kind'  => 'line',
				);
			}
		}
		// The link, so each language can use its own number, address or prefilled message.
		if ( '' !== (string) ( $a['href'] ?? '' ) ) {
			$out[ sprintf( 'Action #%d: link', $aid ) ] = array(
				'value' => (string) $a['href'],
				'kind'  => 'link',
			);
		}
		return $out;
	}

	/**
	 * Translates one string into the current language.
	 *
	 * @param string $value Original text.
	 * @param string $name  Stable string name.
	 * @param string $kind  line or link.
	 * @return string
	 */
	public function translate( string $value, string $name, string $kind = 'line' ): string {
		if ( '' === $value ) {
			return $value;
		}
		$out = $value;
		switch ( $this->provider() ) {
			case 'polylang':
				$out = (string) pll__( $value );
				break;
			case 'wpml':
				$out = (string) apply_filters( 'wpml_translate_single_string', $value, self::CONTEXT, $name ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's public API hook.
				break;
		}
		/**
		 * Filters widget and action text for the current language.
		 *
		 * For plugins other than WPML and Polylang. Links are validated after this filter.
		 *
		 * @since 0.8.0
		 *
		 * @param string $out   Text (already translated by WPML or Polylang when active).
		 * @param string $value Original text.
		 * @param string $name  Stable name, e.g. "Action #12: label".
		 * @param string $kind  "line" or "link".
		 */
		$out = (string) apply_filters( 'bigloop_cb/translate_text', $out, $value, $name, $kind );

		if ( 'link' === $kind ) {
			// A translated link must still be a link the plugin would accept.
			$protocols = array_unique( array_merge( wp_allowed_protocols(), FieldValidator::CUSTOM_PROTOCOLS ) );
			$out       = trim( $out );
			return '' !== $out && '' !== esc_url( $out, $protocols ) ? $out : $value;
		}
		$out = trim( wp_strip_all_tags( $out ) );
		return '' !== $out ? $out : $value;
	}

	/**
	 * Returns a compiled widget with its text in the visitor's language.
	 *
	 * @param array<string,mixed> $w Compiled widget.
	 * @return array<string,mixed>
	 */
	public function localize( array $w ): array {
		$wid = (int) ( $w['id'] ?? 0 );
		foreach ( array(
			'label'      => 'button label',
			'menu_label' => 'menu label',
		) as $key => $what ) {
			if ( isset( $w['config']['content'][ $key ] ) && '' !== trim( (string) $w['config']['content'][ $key ] ) ) {
				$w['config']['content'][ $key ] = $this->translate( (string) $w['config']['content'][ $key ], sprintf( 'Widget #%d: %s', $wid, $what ) );
			}
		}
		foreach ( (array) ( $w['actions'] ?? array() ) as $i => $a ) {
			$aid  = (int) ( $a['id'] ?? 0 );
			$from = (string) ( $a['label_from'] ?? 'action' );
			if ( 'type' === $from ) {
				// The type's own label, in the visitor's language (not the language it was saved in).
				$type = $this->types->get( (string) ( $a['type'] ?? '' ) );
				if ( $type ) {
					$a['label'] = $type->label();
				}
			} else {
				$a['label'] = $this->translate( (string) $a['label'], 'widget' === $from ? sprintf( 'Widget #%d: label for action #%d', $wid, $aid ) : sprintf( 'Action #%d: label', $aid ) );
			}
			$a['tooltip']       = $this->translate( (string) ( $a['tooltip'] ?? '' ), sprintf( 'Action #%d: tooltip', $aid ) );
			$a['aria']          = $this->translate( (string) ( $a['aria'] ?? '' ), sprintf( 'Action #%d: screen reader label', $aid ) );
			$a['href']          = $this->translate( (string) ( $a['href'] ?? '' ), sprintf( 'Action #%d: link', $aid ), 'link' );
			$w['actions'][ $i ] = $a;
		}
		return $w;
	}

	/**
	 * Registers the snapshot's strings with WPML String Translation (only when they changed).
	 *
	 * @param array<string,mixed> $snapshot Runtime snapshot.
	 * @return void
	 */
	public function register_wpml( array $snapshot ): void {
		if ( 'wpml' !== $this->provider() || ! has_action( 'wpml_register_single_string' ) ) {
			return;
		}
		$strings   = $this->strings( $snapshot );
		$signature = md5( (string) wp_json_encode( $strings ) );
		if ( get_option( self::WPML_OPTION ) === $signature ) {
			return;
		}
		foreach ( $strings as $name => $entry ) {
			do_action( 'wpml_register_single_string', self::CONTEXT, $name, $entry['value'] ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's public API hook.
		}
		update_option( self::WPML_OPTION, $signature, false );
	}

	/**
	 * Registers the snapshot's strings with Polylang (Polylang expects this on every admin load).
	 *
	 * @param array<string,mixed> $snapshot Runtime snapshot.
	 * @return void
	 */
	public function register_polylang( array $snapshot ): void {
		if ( 'polylang' !== $this->provider() || ! function_exists( 'pll_register_string' ) ) {
			return;
		}
		foreach ( $this->strings( $snapshot ) as $name => $entry ) {
			pll_register_string( $name, $entry['value'], self::CONTEXT, false );
		}
	}
}
