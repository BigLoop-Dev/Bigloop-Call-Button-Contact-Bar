<?php
/**
 * Pro add-on status and sales link.
 *
 * @package Bigloop\CallButton
 */

namespace Bigloop\CallButton\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Whether Pro is active (Pro reports itself through `bigloop_cb/pro_status`) and where to get it.
 */
final class ProInfo {

	/** Pro sales page. */
	public const URL = 'https://bigloop.dev/callnowpro-fpl';

	/**
	 * Pro status.
	 *
	 * @return array{active: bool, version: string|null, license: array|null}
	 */
	public static function status(): array {
		/** This filter is documented in includes/REST/OverviewController.php */
		$status           = (array) apply_filters(
			'bigloop_cb/pro_status',
			array(
				'active'  => false,
				'version' => null,
				'license' => null,
			)
		);
		$status['active'] = ! empty( $status['active'] );
		return $status;
	}

	/**
	 * Pro sales page URL.
	 */
	public static function url(): string {
		/**
		 * Filters the "Get Pro" link.
		 *
		 * @since 0.7.1
		 *
		 * @param string $url URL.
		 */
		return esc_url_raw( (string) apply_filters( 'bigloop_cb/pro_url', self::URL ) );
	}
}
