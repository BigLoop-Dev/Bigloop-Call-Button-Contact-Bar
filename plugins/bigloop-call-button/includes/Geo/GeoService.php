<?php
/**
 * Visitor country detection without external services.
 *
 * @package Bigloop\CallButton
 */

namespace Bigloop\CallButton\Geo;

use Bigloop\CallButton\Settings\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Reads a two-letter country code that the hosting stack already provides:
 *   - Cloudflare's CF-IPCountry header (when the site is proxied through Cloudflare with IP geolocation on), or
 *   - a server variable set by the host or web server (e.g. GEOIP_COUNTRY_CODE from mod_geoip / nginx GeoIP).
 *
 * No IP address is stored and no request leaves the server. Developers can plug in any other source with the
 * `bigloop_cb/geo_country` filter.
 */
final class GeoService {

	/**
	 * Settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param Settings $settings Settings.
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Whether country detection is turned on.
	 *
	 * @return bool
	 */
	public function enabled(): bool {
		return (bool) $this->settings->get( 'geo.enabled' );
	}

	/**
	 * Visitor country (ISO 3166-1 alpha-2, upper case) or null when unknown.
	 *
	 * Only the one configured country header is read, sanitized and validated; no other
	 * server variable is read or passed on.
	 *
	 * @param array<string,mixed>|null $server Server vars (tests only; defaults to $_SERVER).
	 * @return string|null
	 */
	public function country( ?array $server = null ): ?string {
		if ( ! $this->enabled() ) {
			return null;
		}
		$source = (string) $this->settings->get( 'geo.source' );
		$code   = null;

		if ( 'cloudflare' === $source || 'auto' === $source ) {
			$code = $this->read_header( 'HTTP_CF_IPCOUNTRY', $server );
		}
		if ( null === $code && ( 'header' === $source || 'auto' === $source ) ) {
			$var = strtoupper( (string) $this->settings->get( 'geo.header' ) );
			// Only geolocation-style variables may be read (never arbitrary environment values).
			if ( preg_match( '/^[A-Z0-9_]{1,60}$/', $var ) && preg_match( '/GEO|COUNTRY/', $var ) ) {
				$code = $this->read_header( $var, $server );
			}
		}

		/**
		 * Filters the detected visitor country.
		 *
		 * @since 0.4.0
		 * @since 0.6.2 The second parameter is the detection source setting, not the server variables.
		 *
		 * @param string|null $code   Validated two-letter code, or null when unknown.
		 * @param string      $source Detection source setting: auto, cloudflare or header.
		 */
		$code = apply_filters( 'bigloop_cb/geo_country', $code, $source );
		return is_string( $code ) && preg_match( '/^[A-Z]{2}$/', $code ) ? $code : null;
	}

	/**
	 * Reads one server variable and returns it only if it is a valid country code.
	 *
	 * @param string                   $name   Variable name (already checked against a strict pattern).
	 * @param array<string,mixed>|null $server Server vars (tests only).
	 * @return string|null Upper-case ISO 3166-1 alpha-2 code, or null.
	 */
	private function read_header( string $name, ?array $server ): ?string {
		if ( null !== $server ) {
			$raw = isset( $server[ $name ] ) && is_string( $server[ $name ] ) ? sanitize_text_field( $server[ $name ] ) : '';
		} else {
			$raw = isset( $_SERVER[ $name ] ) ? sanitize_text_field( wp_unslash( $_SERVER[ $name ] ) ) : '';
		}
		$code = strtoupper( trim( $raw ) );
		// "XX"/"T1" are Cloudflare's unknown / Tor markers.
		return preg_match( '/^[A-Z]{2}$/', $code ) && ! in_array( $code, array( 'XX', 'T1' ), true ) ? $code : null;
	}
}
