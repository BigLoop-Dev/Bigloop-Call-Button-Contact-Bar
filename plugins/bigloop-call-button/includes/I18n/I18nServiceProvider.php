<?php
/**
 * Translations: bundled language files and multilingual-plugin support.
 *
 * @package Bigloop\CallButton
 */

namespace Bigloop\CallButton\I18n;

use Bigloop\CallButton\Actions\ActionTypeRegistry;
use Bigloop\CallButton\Core\Container;
use Bigloop\CallButton\Core\ServiceProvider;
use Bigloop\CallButton\Rendering\RuntimeCompiler;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the language loader and the content translator.
 */
final class I18nServiceProvider implements ServiceProvider {

	/**
	 * {@inheritDoc}
	 *
	 * @param Container $container Container.
	 */
	public function register( Container $container ): void {
		$container->set( Languages::class, static fn() => new Languages( BLCB_DIR . 'languages' ) );
		$container->set( ContentTranslator::class, static fn( Container $c ) => new ContentTranslator( $c->get( ActionTypeRegistry::class ) ) );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param Container $container Container.
	 */
	public function boot( Container $container ): void {
		$container->get( Languages::class )->register();

		add_filter(
			'bigloop_cb/widget_for_render',
			static fn( $w ) => is_array( $w ) ? $container->get( ContentTranslator::class )->localize( $w ) : $w
		);

		// WPML: register strings when the snapshot changes, and once in the admin for existing sites.
		add_action(
			'bigloop_cb/runtime_compiled',
			static function ( $snapshot ) use ( $container ) {
				if ( is_array( $snapshot ) ) {
					$container->get( ContentTranslator::class )->register_wpml( $snapshot );
				}
			}
		);
		add_action(
			'admin_init',
			static function () use ( $container ) {
				$translator = $container->get( ContentTranslator::class );
				if ( '' === $translator->provider() ) {
					return;
				}
				$snapshot = $container->get( RuntimeCompiler::class )->snapshot();
				$translator->register_wpml( $snapshot );
				$translator->register_polylang( $snapshot );
			}
		);
	}
}
