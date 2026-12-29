// Every Pro prompt in Free: crowns, locked previews, the Pro tab and its "Get Pro" links. Turns Pro off then on with /tmp/claude-0/toggle-pro.php.
// Usage (from a folder whose Playwright matches the installed browser): node pro-upsell.js <id of a stack widget>
const { chromium } = require( 'playwright' );
const { execSync } = require( 'child_process' );
const base = 'http://127.0.0.1:8890';
const WID = Number( process.argv[ 2 ] );
let fails = 0;
const check = ( c, l ) => { console.log( ( c ? '  ✓ ' : '  ✗ ' ) + l ); if ( ! c ) fails++; };
( async () => {
	const b = await chromium.launch();
	const ctx = await b.newContext( { viewport: { width: 1440, height: 950 } } );
	const p = await ctx.newPage();
	const errors = [];
	p.on( 'pageerror', ( e ) => errors.push( e.message ) );
	p.on( 'console', ( m ) => { if ( m.type() === 'error' && ! /gravatar|ERR_|Failed to load resource/i.test( m.text() ) ) errors.push( m.text() ); } );
	await p.goto( base + '/wp-login.php' );
	await p.fill( '#user_login', 'admin' ); await p.fill( '#user_pass', 'password' );
	await p.click( '#wp-submit' ); await p.waitForLoadState( 'networkidle' );
	const app = ( page ) => p.goto( base + '/wp-admin/admin.php?page=' + page ).then( () => p.waitForSelector( '.blcb-topbar' ) );
	const atPro = async ( feature ) => {
		await p.waitForSelector( '.blcb-propage' );
		await p.waitForTimeout( 400 );
		const url = p.url();
		const inView = await p.evaluate( ( f ) => { const r = document.getElementById( 'blcb-pro-' + f ).getBoundingClientRect(); return r.top < innerHeight && r.bottom > 0; }, feature );
		return url.includes( 'page=bigloop-contact-pro' ) && url.includes( 'feature=' + feature ) && inView;
	};

	console.log( 'Plugins screen' );
	await p.goto( base + '/wp-admin/plugins.php' );
	const row = p.locator( 'tr[data-plugin$="/bigloop-call-button.php"] a:has-text("Get Pro")' );
	check( await row.count() === 1 && ( await row.getAttribute( 'href' ) ).includes( 'page=bigloop-contact-pro' ), '"Get Pro" link in the plugin row opens the Pro tab' );

	console.log( 'Top bar and navigation' );
	await app( 'bigloop-contact' );
	check( await p.locator( '.blcb-pro-link--get:has-text("Get Pro")' ).isVisible(), 'top bar shows "Get Pro" with a crown' );
	const navText = await p.locator( '.blcb-nav' ).innerText();
	check( /Analytics\s*Leads\s*Campaigns/.test( navText ), 'Leads and Campaigns sit after Analytics with crowns' );
	await p.click( '.blcb-nav__link--locked:has-text("Leads")' );
	check( await atPro( 'leads' ), 'Leads (locked) → Pro tab at the lead inbox' );
	await app( 'bigloop-contact' );
	check( await p.locator( '.blcb-edition__pro' ).isVisible(), 'dashboard edition card invites to see Pro' );
	await p.click( '.blcb-edition__pro a' );
	await p.waitForSelector( '.blcb-propage' );
	check( true, 'dashboard button → Pro tab' );

	console.log( 'Pro tab' );
	const get = p.locator( '.blcb-getpro' );
	const hrefs = await get.evaluateAll( ( as ) => as.map( ( a ) => a.href + '|' + a.target ) );
	check( hrefs.length >= 8 && hrefs.every( ( h ) => h === 'https://bigloop.dev/callnowpro-fpl|_blank' ), hrefs.length + ' "Get Pro" buttons, all to https://bigloop.dev/callnowpro-fpl in a new tab' );
	const sections = await p.locator( '.blcb-profeature' ).evaluateAll( ( s ) => s.map( ( x ) => x.id ) );
	check( sections.join( ',' ) === 'blcb-pro-callback,blcb-pro-leads,blcb-pro-campaigns,blcb-pro-sunflower,blcb-pro-fullscreen,blcb-pro-animations', 'six feature sections' );
	const animating = await p.evaluate( () => [ '.blcb-demo-sun__petal', '.blcb-demo-full__pill', '.blcb-demo-type', '.blcb-demo-leads__row', '.blcb-demo-camp__row i', '.blcb-demo-anim--pop span' ].every( ( s ) => getComputedStyle( document.querySelector( s ) ).animationName !== 'none' ) );
	check( animating, 'every feature has a running animated demo' );
	await p.screenshot( { path: 'protab-top.png' } );
	await p.screenshot( { path: 'protab-full.png', fullPage: true } );
	check( ( await p.locator( '#blcb-pro-compare tbody tr' ).count() ) === 10, 'Free vs Pro comparison table' );

	console.log( 'Locked controls lead to the right section' );
	await p.goto( base + '/wp-admin/admin.php?page=bigloop-contact-new&widget=' + WID );
	await p.waitForSelector( '[role=tab]' );
	await p.click( '[role=tab]:has-text("Layout")' );
	const card = p.locator( 'fieldset:has(legend:text-is("Menu layout")) label:has-text("Full screen")' );
	check( await card.locator( '.blcb-probadge svg' ).count() === 1, 'locked layout cards show a crown' );
	await card.click( { force: true } );
	check( await atPro( 'fullscreen' ), 'click on locked Full screen → Pro tab at Full screen (highlighted)' );
	check( await p.locator( '#blcb-pro-fullscreen.is-highlighted' ).count() === 1, 'section highlighted' );
	await p.goBack(); await p.waitForSelector( '[role=tab]' );
	await p.click( '[role=tab]:has-text("Effects")' );
	await p.click( 'fieldset:has(legend:text-is("Menu animation")) label:has-text("Pop")', { force: true } );
	check( await atPro( 'animations' ), 'click on locked Pop → Pro tab at animations' );

	await app( 'bigloop-contact-actions' );
	await p.click( 'button:has-text("New action")' );
	await p.waitForSelector( '.blcb-typecard' );
	const locked = p.locator( '.blcb-typecard.is-locked:has-text("Callback request")' );
	check( await locked.isVisible() && await locked.locator( '.blcb-probadge' ).count() === 1, 'action picker shows a locked "Callback request" with a crown' );
	await p.screenshot( { path: 'action-picker.png' } );
	await locked.click();
	check( await atPro( 'callback' ), 'locked Callback request → Pro tab at callback requests' );

	await app( 'bigloop-contact-analytics' );
	await p.waitForSelector( '.blcb-procard' );
	await p.locator( '.blcb-procard' ).scrollIntoViewIfNeeded();
	await p.screenshot( { path: 'analytics-procard.png' } );
	await p.click( '.blcb-procard__body' );
	check( await atPro( 'campaigns' ), 'Analytics locked report → Pro tab at campaign tracking' );

	console.log( 'With Pro active' );
	execSync( 'php /tmp/claude-0/toggle-pro.php on' );
	await app( 'bigloop-contact' );
	await p.waitForTimeout( 800 );
	check( await p.locator( '.blcb-pro-link--get' ).count() === 0 && await p.locator( '.blcb-nav__link--locked' ).count() === 0, 'no crowns or "Get Pro" once Pro is active' );
	check( await p.locator( '.blcb-edition >> text=Active' ).count() >= 2, 'dashboard now reports the Pro add-on as Active' );
	await p.goto( base + '/wp-admin/plugins.php' );
	check( await p.locator( 'tr[data-plugin$="/bigloop-call-button.php"] a:has-text("Get Pro")' ).count() === 0, 'no "Get Pro" in the plugin row' );
	await app( 'bigloop-contact-actions' );
	await p.click( 'button:has-text("New action")' );
	await p.waitForSelector( '.blcb-typecard' );
	check( await p.locator( '.blcb-typecard.is-locked' ).count() === 0 && await p.locator( '.blcb-typecard:has-text("Callback request")' ).count() === 1, 'real Callback request type, no locked card' );

	console.log( 'errors:', errors.length ? errors : 'none' );
	console.log( fails ? fails + ' FAILED' : 'ALL PASSED' );
	await b.close(); process.exit( fails ? 1 : 0 );
} )();
