/**
 * Pro tab (Free). Explains what Pro adds, with a small animated demo per feature, and links to the sales page.
 * Every locked Pro control in the plugin opens this screen at its feature (?feature=…). When Pro is active it
 * replaces this screen with its licence UI.
 */

import { __ } from '@wordpress/i18n';
import { useEffect } from '@wordpress/element';
import { cx } from '@bigloop/ui';
import {
	Crown,
	Check,
	ArrowUpRight,
	PhoneIncoming,
	Inbox,
	BarChart3,
	Flower2,
	Maximize,
	Sparkles,
	Clock,
} from 'lucide-react';

const DOTS = [
	'#15803d',
	'#0f7a5a',
	'#4338ca',
	'#1d4ed8',
	'#0369a1',
	'#b91c1c',
];

/**
 * "Get Pro" link to the sales page.
 *
 * @param {Object}  props
 * @param {Object}  props.boot  Boot data.
 * @param {boolean} props.large Hero size.
 */
function GetPro( { boot, large = false } ) {
	return (
		<a
			className={ cx( 'blcb-getpro', large && 'blcb-getpro--lg' ) }
			href={ boot.pro?.url }
			target="_blank"
			rel="noopener noreferrer"
		>
			<Crown size={ large ? 18 : 16 } aria-hidden="true" />
			{ __( 'Get Bigloop Call Button Pro', 'bigloop-call-button-contact-bar' ) }
			<ArrowUpRight size={ 16 } aria-hidden="true" />
			<span className="bl-visually-hidden">
				{ __( '(opens in a new tab)', 'bigloop-call-button-contact-bar' ) }
			</span>
		</a>
	);
}

/**
 * Phone frame with a sample page behind its content.
 *
 * @param {Object} props
 * @param {Object} props.children  Content.
 * @param {string} props.className Extra class.
 */
function Phone( { children, className } ) {
	return (
		<div
			className={ cx( 'blcb-demo-phone', className ) }
			aria-hidden="true"
		>
			<div className="blcb-demo-phone__page">
				<i style={ { width: '55%' } } />
				<b />
				<i style={ { width: '90%' } } />
				<i style={ { width: '75%' } } />
				<i style={ { width: '85%' } } />
				<i style={ { width: '60%' } } />
			</div>
			{ children }
		</div>
	);
}

function DemoSunflower() {
	// Inner arc: 2, outer arc: 4 (a corner fans over a quarter circle).
	const spots = [
		[ -66, -12 ],
		[ -12, -66 ],
		[ -118, -14 ],
		[ -102, -62 ],
		[ -62, -102 ],
		[ -14, -118 ],
	];
	return (
		<Phone className="blcb-demo-sun">
			<div className="blcb-demo-sun__fab" />
			{ spots.map( ( [ x, y ], i ) => (
				<span
					key={ i }
					className="blcb-demo-sun__petal"
					style={ {
						'--x': x + 'px',
						'--y': y + 'px',
						'--i': i,
						background: DOTS[ i ],
					} }
				/>
			) ) }
		</Phone>
	);
}

function DemoFullscreen() {
	return (
		<Phone className="blcb-demo-full">
			<div className="blcb-demo-full__glass" />
			<div className="blcb-demo-full__list">
				{ [
					__( 'Call us', 'bigloop-call-button-contact-bar' ),
					__( 'WhatsApp', 'bigloop-call-button-contact-bar' ),
					__( 'Email', 'bigloop-call-button-contact-bar' ),
					__( 'Book online', 'bigloop-call-button-contact-bar' ),
				].map( ( l, i ) => (
					<span
						key={ l }
						className="blcb-demo-full__pill"
						style={ { '--i': i } }
					>
						<em style={ { background: DOTS[ i ] } } />
						{ l }
					</span>
				) ) }
			</div>
			<div className="blcb-demo-full__close" />
		</Phone>
	);
}

function DemoCallback() {
	return (
		<div className="blcb-demo-card blcb-demo-callback" aria-hidden="true">
			<strong>
				{ __( 'Request a callback', 'bigloop-call-button-contact-bar' ) }
			</strong>
			<span className="blcb-demo-label">
				{ __( 'Name', 'bigloop-call-button-contact-bar' ) }
			</span>
			<span className="blcb-demo-field">
				<span
					className="blcb-demo-type"
					style={ { '--n': 12, '--d': '0.4s' } }
				>
					Dana Morales
				</span>
			</span>
			<span className="blcb-demo-label">
				{ __( 'Phone', 'bigloop-call-button-contact-bar' ) }
			</span>
			<span className="blcb-demo-field">
				<span
					className="blcb-demo-type"
					style={ { '--n': 14, '--d': '1.4s' } }
				>
					(212) 555-0187
				</span>
			</span>
			<span className="blcb-demo-callback__send">
				{ __( 'Call me back', 'bigloop-call-button-contact-bar' ) }
			</span>
			<span className="blcb-demo-callback__done">
				<Check size={ 16 } />{ ' ' }
				{ __(
					'Thanks! We will call you back soon.',
					'bigloop-call-button-contact-bar'
				) }
			</span>
		</div>
	);
}

function DemoLeads() {
	const rows = [
		[
			'Dana Morales',
			'(212) 555-0187',
			__( 'New', 'bigloop-call-button-contact-bar' ),
		],
		[
			'Sam Lee',
			'(646) 555-0142',
			__( 'Contacted', 'bigloop-call-button-contact-bar' ),
		],
		[ 'Priya Shah', '(917) 555-0199', __( 'Won', 'bigloop-call-button-contact-bar' ) ],
	];
	return (
		<div className="blcb-demo-card blcb-demo-leads" aria-hidden="true">
			<strong>{ __( 'Leads', 'bigloop-call-button-contact-bar' ) }</strong>
			{ rows.map( ( [ name, phone, status ], i ) => (
				<span
					key={ name }
					className="blcb-demo-leads__row"
					style={ { '--i': i } }
				>
					<span>
						<b>{ name }</b>
						<small>{ phone }</small>
					</span>
					<em className={ 'is-' + i }>{ status }</em>
				</span>
			) ) }
		</div>
	);
}

function DemoCampaigns() {
	const rows = [
		[ 'google / organic', 86 ],
		[ 'newsletter / email', 64 ],
		[ 'facebook / social', 47 ],
		[ 'chatgpt.com / ai', 31 ],
	];
	return (
		<div className="blcb-demo-card blcb-demo-camp" aria-hidden="true">
			<strong>
				{ __( 'Calls and leads by source', 'bigloop-call-button-contact-bar' ) }
			</strong>
			{ rows.map( ( [ label, w ], i ) => (
				<span
					key={ label }
					className="blcb-demo-camp__row"
					style={ { '--w': w + '%', '--i': i } }
				>
					<small>{ label }</small>
					<i />
				</span>
			) ) }
		</div>
	);
}

function DemoAnimations() {
	return (
		<div className="blcb-demo-anims" aria-hidden="true">
			{ [
				[ 'fold', __( 'Fold', 'bigloop-call-button-contact-bar' ) ],
				[ 'pop', __( 'Pop', 'bigloop-call-button-contact-bar' ) ],
				[ 'slide', __( 'Slide', 'bigloop-call-button-contact-bar' ) ],
			].map( ( [ id, label ] ) => (
				<div
					key={ id }
					className={ 'blcb-demo-anim blcb-demo-anim--' + id }
				>
					{ [ 0, 1, 2 ].map( ( i ) => (
						<span
							key={ i }
							style={ { '--i': i, background: DOTS[ i + 1 ] } }
						/>
					) ) }
					<b />
					<small>
						{ label }
						{ id === 'fold' ? '' : ' · Pro' }
					</small>
				</div>
			) ) }
		</div>
	);
}

const FEATURES = () => [
	{
		id: 'callback',
		icon: PhoneIncoming,
		title: __( 'Callback requests', 'bigloop-call-button-contact-bar' ),
		text: __(
			'Add a "Call me back" button. Visitors leave their name and number in a short, accessible form, and you get an email right away. Built-in spam protection with no CAPTCHA, and it works with page caching.',
			'bigloop-call-button-contact-bar'
		),
		points: [
			__(
				'Name, phone, email and message fields',
				'bigloop-call-button-contact-bar'
			),
			__( 'Instant email notification', 'bigloop-call-button-contact-bar' ),
			__( 'Spam protection without CAPTCHAs', 'bigloop-call-button-contact-bar' ),
		],
		demo: DemoCallback,
	},
	{
		id: 'leads',
		icon: Inbox,
		title: __( 'Lead inbox', 'bigloop-call-button-contact-bar' ),
		text: __(
			'Every request lands in a simple inbox inside WordPress. Mark leads as contacted, qualified, won or lost, add notes, assign them to your team and export to CSV.',
			'bigloop-call-button-contact-bar'
		),
		points: [
			__( 'Statuses, notes and history', 'bigloop-call-button-contact-bar' ),
			__( 'Assign leads to team members', 'bigloop-call-button-contact-bar' ),
			__( 'CSV export and privacy tools', 'bigloop-call-button-contact-bar' ),
		],
		demo: DemoLeads,
	},
	{
		id: 'campaigns',
		icon: BarChart3,
		title: __( 'Campaign tracking', 'bigloop-call-button-contact-bar' ),
		text: __(
			'See which ads, newsletters, search engines, social networks and AI assistants bring the visitors who call, message and request callbacks. No cookies needed.',
			'bigloop-call-button-contact-bar'
		),
		points: [
			__(
				'UTM campaigns, sources and landing pages',
				'bigloop-call-button-contact-bar'
			),
			__( 'Clicks and leads side by side', 'bigloop-call-button-contact-bar' ),
			__( 'Cookie-free', 'bigloop-call-button-contact-bar' ),
		],
		demo: DemoCampaigns,
	},
	{
		id: 'sunflower',
		icon: Flower2,
		title: __( 'Sunflower menu', 'bigloop-call-button-contact-bar' ),
		text: __(
			'Your contact options bloom around the button in two arcs that always open toward the middle of the screen, from any corner or edge, on desktop and mobile.',
			'bigloop-call-button-contact-bar'
		),
		points: [
			__(
				'Fits any corner or edge automatically',
				'bigloop-call-button-contact-bar'
			),
			__( 'Labels appear on hover', 'bigloop-call-button-contact-bar' ),
			__( 'Blooms open, folds back in', 'bigloop-call-button-contact-bar' ),
		],
		demo: DemoSunflower,
	},
	{
		id: 'fullscreen',
		icon: Maximize,
		title: __( 'Full screen menu', 'bigloop-call-button-contact-bar' ),
		text: __(
			'One tap blurs the page behind a frosted liquid-glass layer and shows big, easy-to-tap buttons in the middle of the screen, with a playful entrance.',
			'bigloop-call-button-contact-bar'
		),
		points: [
			__( 'Large buttons with labels', 'bigloop-call-button-contact-bar' ),
			__( 'Scrolls when you have many options', 'bigloop-call-button-contact-bar' ),
			__( 'Keyboard and screen-reader friendly', 'bigloop-call-button-contact-bar' ),
		],
		demo: DemoFullscreen,
	},
	{
		id: 'animations',
		icon: Sparkles,
		title: __( 'More menu animations', 'bigloop-call-button-contact-bar' ),
		text: __(
			'Give the stacked menu more personality with the springy Pop and the sideways Slide, for opening and closing.',
			'bigloop-call-button-contact-bar'
		),
		points: [
			__( 'Pop and Slide', 'bigloop-call-button-contact-bar' ),
			__( 'Respects reduced motion', 'bigloop-call-button-contact-bar' ),
		],
		demo: DemoAnimations,
	},
];

export default function Pro( { boot, params } ) {
	const feature = params && params.feature;

	// Opened from a locked Pro control: scroll to that feature and highlight it.
	useEffect( () => {
		if ( ! feature ) {
			return;
		}
		const el = document.getElementById( 'blcb-pro-' + feature );
		if ( el ) {
			el.scrollIntoView( { block: 'center' } );
			el.classList.add( 'is-highlighted' );
			const timer = setTimeout(
				() => el.classList.remove( 'is-highlighted' ),
				2400
			);
			return () => clearTimeout( timer );
		}
	}, [ feature ] );

	const compare = [
		[
			__(
				'Floating buttons, expandable menus and contact bars',
				'bigloop-call-button-contact-bar'
			),
			true,
			true,
		],
		[
			__(
				'Unlimited widgets and actions, full styling, squircle shapes',
				'bigloop-call-button-contact-bar'
			),
			true,
			true,
		],
		[
			__(
				'Scheduling, holidays and display rules',
				'bigloop-call-button-contact-bar'
			),
			true,
			true,
		],
		[ __( 'Click analytics', 'bigloop-call-button-contact-bar' ), true, true ],
		[
			__( 'Stack menu with the Fold animation', 'bigloop-call-button-contact-bar' ),
			true,
			true,
		],
		[
			__( 'Callback requests and lead inbox', 'bigloop-call-button-contact-bar' ),
			false,
			true,
		],
		[
			__( 'Campaign and source tracking', 'bigloop-call-button-contact-bar' ),
			false,
			true,
		],
		[
			__( 'Sunflower and Full screen menus', 'bigloop-call-button-contact-bar' ),
			false,
			true,
		],
		[
			__( 'Pop and Slide animations', 'bigloop-call-button-contact-bar' ),
			false,
			true,
		],
		[
			__(
				'Automatic Pro updates and priority support',
				'bigloop-call-button-contact-bar'
			),
			false,
			true,
		],
	];

	return (
		<div className="blcb-propage">
			<section className="blcb-prohero">
				<div className="blcb-prohero__text">
					<span className="blcb-prohero__chip">
						<Crown size={ 14 } aria-hidden="true" />{ ' ' }
						{ __(
							'Bigloop Call Button Pro',
							'bigloop-call-button-contact-bar'
						) }
					</span>
					<h1>
						{ __(
							'Turn more visitors into calls and leads',
							'bigloop-call-button-contact-bar'
						) }
					</h1>
					<p>
						{ __(
							'Pro adds callback forms with a lead inbox, shows which campaigns bring you customers, and gives your contact menu two eye-catching new layouts. The free plugin keeps working exactly as it does today.',
							'bigloop-call-button-contact-bar'
						) }
					</p>
					<div className="blcb-prohero__actions">
						<GetPro boot={ boot } large />
						<a
							className="blcb-prohero__compare"
							href="#blcb-pro-compare"
						>
							{ __(
								'Compare Free and Pro',
								'bigloop-call-button-contact-bar'
							) }
						</a>
					</div>
				</div>
				<div className="blcb-prohero__visual">
					<DemoFullscreen />
					<DemoSunflower />
				</div>
			</section>

			{ FEATURES().map( ( f, i ) => {
				const Icon = f.icon;
				const Demo = f.demo;
				return (
					<section
						key={ f.id }
						id={ 'blcb-pro-' + f.id }
						className={ cx(
							'blcb-profeature',
							i % 2 && 'is-flipped',
							feature === f.id && 'is-target'
						) }
					>
						<div className="blcb-profeature__demo">
							<Demo />
						</div>
						<div className="blcb-profeature__text">
							<span className="blcb-profeature__icon">
								<Icon size={ 20 } aria-hidden="true" />
							</span>
							<h2>{ f.title }</h2>
							<p>{ f.text }</p>
							<ul>
								{ f.points.map( ( p ) => (
									<li key={ p }>
										<Check size={ 16 } aria-hidden="true" />{ ' ' }
										{ p }
									</li>
								) ) }
							</ul>
							<GetPro boot={ boot } />
						</div>
					</section>
				);
			} ) }

			<section id="blcb-pro-compare" className="blcb-procompare">
				<h2>{ __( 'Free and Pro', 'bigloop-call-button-contact-bar' ) }</h2>
				<table>
					<thead>
						<tr>
							<th scope="col">
								{ __( 'Feature', 'bigloop-call-button-contact-bar' ) }
							</th>
							<th scope="col">
								{ __( 'Free', 'bigloop-call-button-contact-bar' ) }
							</th>
							<th scope="col">
								<Crown size={ 14 } aria-hidden="true" />{ ' ' }
								{ __( 'Pro', 'bigloop-call-button-contact-bar' ) }
							</th>
						</tr>
					</thead>
					<tbody>
						{ compare.map( ( [ label, free, pro ] ) => (
							<tr key={ label }>
								<th scope="row">{ label }</th>
								<td>
									{ free ? (
										<Check
											size={ 18 }
											aria-label={ __(
												'Included',
												'bigloop-call-button-contact-bar'
											) }
										/>
									) : (
										<span
											aria-label={ __(
												'Not included',
												'bigloop-call-button-contact-bar'
											) }
										>
											–
										</span>
									) }
								</td>
								<td>
									{ pro ? (
										<Check
											size={ 18 }
											aria-label={ __(
												'Included',
												'bigloop-call-button-contact-bar'
											) }
										/>
									) : (
										'–'
									) }
								</td>
							</tr>
						) ) }
					</tbody>
				</table>
				<p className="blcb-procompare__next">
					<Clock size={ 16 } aria-hidden="true" />{ ' ' }
					{ __(
						'Coming next to Pro: A/B testing, CRM, Slack and webhook integrations, multiple locations and dynamic numbers, white-label and scheduled email reports.',
						'bigloop-call-button-contact-bar'
					) }
				</p>
			</section>

			<section className="blcb-procta">
				<Crown size={ 28 } aria-hidden="true" />
				<h2>
					{ __(
						'Ready for more calls and leads?',
						'bigloop-call-button-contact-bar'
					) }
				</h2>
				<p>
					{ __(
						'Install Pro next to the free plugin. Your widgets, actions and settings stay exactly as they are.',
						'bigloop-call-button-contact-bar'
					) }
				</p>
				<GetPro boot={ boot } large />
			</section>
		</div>
	);
}
