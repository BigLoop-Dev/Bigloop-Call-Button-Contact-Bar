/**
 * Locked Pro previews: a crown badge, and a card that shows a disabled preview of a Pro feature.
 * Clicking either opens the Pro tab at that feature.
 */
/* eslint-disable camelcase -- function names use snake_case (project convention). */
import { __ } from '@wordpress/i18n';
import { Crown, ArrowRight } from 'lucide-react';
import { cx } from '@bigloop/ui';
import { open_pro } from '../lib/pro';

/**
 * Crown + "Pro". Interactive (opens the Pro tab) unless `static` is set.
 *
 * @param {Object}  props
 * @param {string}  props.feature  Feature id.
 * @param {boolean} props.isStatic Render as a plain label (inside another control).
 */
export function ProBadge( { feature, isStatic = false } ) {
	const content = (
		<>
			<Crown size={ 11 } aria-hidden="true" strokeWidth={ 2.5 } />
			{ __( 'Pro', 'bigloop-call-button-contact-bar' ) }
		</>
	);
	if ( isStatic ) {
		return <span className="blcb-probadge">{ content }</span>;
	}
	return (
		<button
			type="button"
			className="blcb-probadge"
			onClick={ ( e ) => {
				e.preventDefault();
				e.stopPropagation();
				open_pro( feature );
			} }
			title={ __(
				'Available in Pro: see what it adds',
				'bigloop-call-button-contact-bar'
			) }
		>
			{ content }
		</button>
	);
}

/**
 * A disabled preview of a Pro feature with a crown and a call to action.
 *
 * @param {Object} props
 * @param {string} props.feature     Feature id.
 * @param {string} props.title       Title.
 * @param {string} props.description One or two sentences.
 * @param {Object} props.children    The preview (rendered inert).
 * @param {string} props.className   Extra class.
 */
export function ProCard( {
	feature,
	title,
	description,
	children,
	className,
} ) {
	return (
		<div className={ cx( 'blcb-procard', className ) }>
			<div className="blcb-procard__preview" inert="" aria-hidden="true">
				{ children }
			</div>
			<button
				type="button"
				className="blcb-procard__body"
				onClick={ () => open_pro( feature ) }
			>
				<span className="blcb-procard__title">
					<ProBadge feature={ feature } isStatic /> { title }
				</span>
				<span className="blcb-procard__desc">{ description }</span>
				<span className="blcb-procard__cta">
					{ __( 'See what Pro adds', 'bigloop-call-button-contact-bar' ) }{ ' ' }
					<ArrowRight size={ 14 } aria-hidden="true" />
				</span>
			</button>
		</div>
	);
}
