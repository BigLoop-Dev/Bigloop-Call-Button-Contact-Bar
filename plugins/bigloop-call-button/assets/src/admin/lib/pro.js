/**
 * Pro upsell plumbing: every locked Pro control opens the Pro tab, scrolled to the feature it belongs to.
 */
/* eslint-disable camelcase -- function names use snake_case (project convention). */
import { urlFor } from './router';

let navigator = null;
let pages = {};

/**
 * Called once by the app shell.
 *
 * @param {(route: string, params: Object) => void} navigate Router navigate.
 * @param {Object}                                  all      boot.pages.
 */
export function set_pro_navigator( navigate, all ) {
	navigator = navigate;
	pages = all || {};
}

/**
 * Opens the Pro tab at a feature.
 *
 * @param {string} feature Feature id (sunflower, fullscreen, animations, callback, leads, campaigns).
 */
export function open_pro( feature ) {
	const params = feature ? { feature } : {};
	if ( navigator ) {
		navigator( 'pro', params );
	} else if ( pages.pro ) {
		window.location.href = urlFor( pages, 'pro', params );
	}
}

/**
 * Whether Pro is active (from boot data).
 *
 * @param {Object} boot Boot data.
 * @return {boolean} Active.
 */
export function pro_active( boot ) {
	return !! ( boot && boot.pro && boot.pro.active );
}
