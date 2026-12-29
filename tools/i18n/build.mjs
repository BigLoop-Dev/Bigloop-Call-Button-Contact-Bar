/**
 * Builds the translation files for a plugin without WP-CLI or gettext.
 *
 *   node tools/i18n/build.mjs free          # POT + every locale in languages/src
 *   node tools/i18n/build.mjs pro
 *   node tools/i18n/build.mjs free --pot     # only the POT (and the to-translate lists)
 *
 * Sources: languages/src/<locale>.json, a map of POT key → translation. The key is the msgid,
 * or "context\u0004msgid" when there is a context. Plural entries take an array of forms.
 *
 * Output in languages/: <domain>.pot, and per locale .po, .mo, .l10n.php and one Jed JSON
 * per built script that uses translations (<domain>-<locale>-<md5 of script path>.json).
 * The build stops if a translation's placeholders or HTML tags differ from the English.
 */
/* eslint-disable camelcase -- project convention: snake_case function names. */
import { execFileSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { existsSync, mkdirSync, readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';

const ROOT = new URL( '../..', import.meta.url ).pathname;

const PLUGINS = {
	free: {
		dir: 'plugins/bigloop-call-button',
		domain: 'bigloop-call-button-contact-bar',
		name: 'Bigloop Call Button & Contact Bar',
		js_dirs: [ 'plugins/bigloop-call-button/assets/src', 'packages/ui/src' ],
		scripts: [ 'assets/build/admin.js', 'assets/build/block.js' ],
		block_json: [ 'blocks/contact-widget/block.json' ],
	},
};

export const LOCALES = {
	de_DE: { lang: 'de', plural: 'nplurals=2; plural=(n != 1);', nplurals: 2, team: 'German' },
	hi_IN: { lang: 'hi', plural: 'nplurals=2; plural=(n != 1);', nplurals: 2, team: 'Hindi' },
	es_ES: { lang: 'es', plural: 'nplurals=2; plural=(n != 1);', nplurals: 2, team: 'Spanish (Spain)' },
	hy: { lang: 'hy', plural: 'nplurals=2; plural=(n != 1);', nplurals: 2, team: 'Armenian' },
	ja: { lang: 'ja', plural: 'nplurals=1; plural=0;', nplurals: 1, team: 'Japanese' },
	ru_RU: {
		lang: 'ru',
		plural: 'nplurals=3; plural=(n % 10 == 1 && n % 100 != 11) ? 0 : ((n % 10 >= 2 && n % 10 <= 4 && (n % 100 < 12 || n % 100 > 14)) ? 1 : 2);',
		nplurals: 3,
		team: 'Russian',
	},
};

const key_of = ( e ) => ( e.msgctxt ? `${ e.msgctxt }\u0004${ e.msgid }` : e.msgid );

/** Collects every string from PHP, JS and block.json. */
export function extract( which ) {
	const cfg = PLUGINS[ which ];
	const php = JSON.parse(
		execFileSync( 'php', [ join( ROOT, 'tools/i18n/extract-php.php' ), join( ROOT, cfg.dir ), cfg.domain, 'assets' ], { maxBuffer: 64e6 } ).toString()
	).map( ( e ) => ( { ...e, ref: `${ e.ref }`, js: false } ) );
	const js = JSON.parse(
		execFileSync( 'node', [ join( ROOT, 'tools/i18n/extract-js.mjs' ), cfg.domain, ...cfg.js_dirs.map( ( d ) => join( ROOT, d ) ) ], { cwd: ROOT, maxBuffer: 64e6 } ).toString()
	).map( ( e ) => ( { ...e, ref: e.ref.replace( `${ cfg.dir }/`, '' ), js: true } ) );
	const block = [];
	for ( const rel of cfg.block_json ) {
		const meta = JSON.parse( readFileSync( join( ROOT, cfg.dir, rel ), 'utf8' ) );
		if ( meta.title ) block.push( { msgid: meta.title, msgctxt: 'block title', ref: rel, comment: '', js: false } );
		if ( meta.description ) block.push( { msgid: meta.description, msgctxt: 'block description', ref: rel, comment: '', js: false } );
		for ( const k of meta.keywords || [] ) block.push( { msgid: k, msgctxt: 'block keyword', ref: rel, comment: '', js: false } );
	}
	const map = new Map();
	for ( const e of [ ...php, ...js, ...block ] ) {
		const k = key_of( e );
		const prev = map.get( k );
		if ( prev ) {
			prev.refs.push( e.ref );
			prev.js = prev.js || e.js;
			prev.comment = prev.comment || e.comment;
			prev.msgid_plural = prev.msgid_plural || e.msgid_plural;
		} else {
			map.set( k, { msgid: e.msgid, msgid_plural: e.msgid_plural || null, msgctxt: e.msgctxt || null, comment: e.comment || '', refs: [ e.ref ], js: e.js } );
		}
	}
	return [ ...map.values() ];
}

const po_str = ( s ) =>
	'"' +
	s.replace( /\\/g, '\\\\' ).replace( /"/g, '\\"' ).replace( /\t/g, '\\t' ).replace( /\r/g, '\\r' ).replace( /\n/g, '\\n"\n"' ) +
	'"';

function po_file( cfg, entries, locale, tr ) {
	const info = locale ? LOCALES[ locale ] : null;
	const head = [
		`Project-Id-Version: ${ cfg.name }`,
		'Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/bigloop-call-button-contact-bar',
		'MIME-Version: 1.0',
		'Content-Type: text/plain; charset=UTF-8',
		'Content-Transfer-Encoding: 8bit',
		`X-Domain: ${ cfg.domain }`,
		...( info ? [ `Language: ${ locale }`, `Language-Team: ${ info.team }`, `Plural-Forms: ${ info.plural }` ] : [] ),
	];
	const header_line = ( h ) => po_str( h ).slice( 0, -1 ) + '\\n"';
	let out = `# Copyright (C) ${ new Date().getFullYear() } Bigloop\n# This file is distributed under the GPL-2.0-or-later.\nmsgid ""\nmsgstr ""\n${ head.map( header_line ).join( '\n' ) }\n`;
	for ( const e of entries ) {
		out += '\n';
		if ( e.comment ) out += `#. translators: ${ e.comment }\n`;
		out += `#: ${ e.refs.slice( 0, 6 ).join( ' ' ) }\n`;
		if ( /%(\d+\$)?[sdfu]/.test( e.msgid ) ) out += '#, php-format\n';
		if ( e.msgctxt ) out += `msgctxt ${ po_str( e.msgctxt ) }\n`;
		out += `msgid ${ po_str( e.msgid ) }\n`;
		const t = tr ? tr[ key_of( e ) ] : undefined;
		if ( e.msgid_plural ) {
			out += `msgid_plural ${ po_str( e.msgid_plural ) }\n`;
			const n = info ? info.nplurals : 2;
			for ( let i = 0; i < n; i++ ) out += `msgstr[${ i }] ${ po_str( Array.isArray( t ) ? t[ i ] || '' : '' ) }\n`;
		} else {
			out += `msgstr ${ po_str( typeof t === 'string' ? t : '' ) }\n`;
		}
	}
	return out;
}

function mo_file( pairs ) {
	// pairs: [ [ original, translation ] ], header first ("" key). Sorted by original bytes.
	const sorted = pairs
		.map( ( [ o, t ] ) => [ Buffer.from( o, 'utf8' ), Buffer.from( t, 'utf8' ) ] )
		.sort( ( a, b ) => Buffer.compare( a[ 0 ], b[ 0 ] ) );
	const n = sorted.length;
	const o_table = 28;
	const t_table = o_table + n * 8;
	let offset = t_table + n * 8;
	const head = Buffer.alloc( 28 );
	head.writeUInt32LE( 0x950412de, 0 );
	head.writeUInt32LE( 0, 4 );
	head.writeUInt32LE( n, 8 );
	head.writeUInt32LE( o_table, 12 );
	head.writeUInt32LE( t_table, 16 );
	head.writeUInt32LE( 0, 20 );
	head.writeUInt32LE( offset, 24 );
	const ot = Buffer.alloc( n * 8 );
	const tt = Buffer.alloc( n * 8 );
	const blobs = [];
	sorted.forEach( ( [ o ], i ) => {
		ot.writeUInt32LE( o.length, i * 8 );
		ot.writeUInt32LE( offset, i * 8 + 4 );
		blobs.push( o, Buffer.from( [ 0 ] ) );
		offset += o.length + 1;
	} );
	sorted.forEach( ( [ , t ], i ) => {
		tt.writeUInt32LE( t.length, i * 8 );
		tt.writeUInt32LE( offset, i * 8 + 4 );
		blobs.push( t, Buffer.from( [ 0 ] ) );
		offset += t.length + 1;
	} );
	return Buffer.concat( [ head, ot, tt, ...blobs ] );
}

const php_str = ( s ) => "'" + s.replace( /\\/g, '\\\\' ).replace( /'/g, "\\'" ) + "'";
// "\4" and "\0" must be real bytes inside a double-quoted PHP string.
const php_key = ( s ) => ( /[\u0000\u0004]/.test( s ) ? '"' + s.replace( /[\\"$]/g, ( c ) => '\\' + c ).replace( /\u0004/g, '\\4' ).replace( /\u0000/g, '\\0' ) + '"' : php_str( s ) );

function l10n_php( cfg, locale, messages ) {
	const lines = Object.entries( messages ).map( ( [ k, v ] ) => `${ php_key( k ) }=>${ php_key( v ) }` );
	return (
		'<?php\n' +
		`return ['project-id-version'=>${ php_str( cfg.name ) },'x-domain'=>${ php_str( cfg.domain ) },'language'=>${ php_str( locale ) },` +
		`'plural-forms'=>${ php_str( LOCALES[ locale ].plural ) },'messages'=>[${ lines.join( ',' ) }]];\n`
	);
}

const TOKEN = /%(?:\d+\$)?[sdfu]|<\/?[a-zA-Z][a-zA-Z0-9]*\s*\/?>|\{\{?[a-zA-Z_]+\}?\}/g;
const tokens = ( s ) => ( s.match( TOKEN ) || [] ).slice().sort().join( ' ' );

/** Problems in a translation: wrong placeholder/tag set, wrong plural count, empty. */
function check( e, t, locale ) {
	const errs = [];
	if ( e.msgid_plural ) {
		if ( ! Array.isArray( t ) || t.length !== LOCALES[ locale ].nplurals ) {
			return [ `needs ${ LOCALES[ locale ].nplurals } plural forms` ];
		}
		t.forEach( ( f, i ) => {
			// Every form needs the plural's placeholders, except that "%d" may be dropped in a one-form (e.g. "1 item") singular.
			const want = tokens( e.msgid_plural );
			if ( tokens( f ) !== want && ! ( tokens( f ) === tokens( e.msgid ) ) ) errs.push( `form ${ i }: placeholders ${ tokens( f ) } ≠ ${ want }` );
		} );
		return errs;
	}
	if ( typeof t !== 'string' || t.trim() === '' ) return [ 'empty' ];
	if ( tokens( t ) !== tokens( e.msgid ) ) errs.push( `placeholders/tags "${ tokens( t ) }" ≠ "${ tokens( e.msgid ) }"` );
	return errs;
}

function build( which, only_pot ) {
	const cfg = PLUGINS[ which ];
	const out_dir = join( ROOT, cfg.dir, 'languages' );
	mkdirSync( join( out_dir, 'src' ), { recursive: true } );
	const entries = extract( which ).sort( ( a, b ) => a.refs[ 0 ].localeCompare( b.refs[ 0 ], 'en' ) );
	writeFileSync( join( out_dir, `${ cfg.domain }.pot` ), po_file( cfg, entries, null, null ) );
	console.log( `${ which }: ${ entries.length } strings → ${ cfg.domain }.pot` );
	if ( only_pot ) return;

	const scripts = cfg.scripts
		.filter( ( rel ) => existsSync( join( ROOT, cfg.dir, rel ) ) )
		.map( ( rel ) => ( { rel, code: readFileSync( join( ROOT, cfg.dir, rel ), 'utf8' ) } ) );
	const in_script = ( code, s ) => [ JSON.stringify( s ).slice( 1, -1 ), s.replace( /'/g, "\\'" ), s ].some( ( v ) => code.includes( v ) );

	let failed = 0;
	for ( const file of readdirSync( join( out_dir, 'src' ) ).filter( ( f ) => f.endsWith( '.json' ) ) ) {
		const locale = file.slice( 0, -5 );
		if ( ! LOCALES[ locale ] ) continue;
		const tr = JSON.parse( readFileSync( join( out_dir, 'src', file ), 'utf8' ) );
		const missing = [];
		const pairs = [];
		const messages = {};
		for ( const e of entries ) {
			const t = tr[ key_of( e ) ];
			if ( t === undefined ) {
				missing.push( key_of( e ) );
				continue;
			}
			const errs = check( e, t, locale );
			if ( errs.length ) {
				failed++;
				console.error( `  ✗ ${ locale } "${ e.msgid.slice( 0, 70 ) }": ${ errs.join( '; ' ) }` );
				continue;
			}
			const orig = ( e.msgctxt ? `${ e.msgctxt }\u0004` : '' ) + e.msgid + ( e.msgid_plural ? `\u0000${ e.msgid_plural }` : '' );
			const val = Array.isArray( t ) ? t.join( '\u0000' ) : t;
			pairs.push( [ orig, val ] );
			messages[ key_of( e ) ] = val;
		}
		const header = `Project-Id-Version: ${ cfg.name }\nMIME-Version: 1.0\nContent-Type: text/plain; charset=UTF-8\nContent-Transfer-Encoding: 8bit\nLanguage: ${ locale }\nPlural-Forms: ${ LOCALES[ locale ].plural }\nX-Domain: ${ cfg.domain }\n`;
		const base = join( out_dir, `${ cfg.domain }-${ locale }` );
		writeFileSync( `${ base }.po`, po_file( cfg, entries, locale, tr ) );
		writeFileSync( `${ base }.mo`, mo_file( [ [ '', header ], ...pairs ] ) );
		writeFileSync( `${ base }.l10n.php`, l10n_php( cfg, locale, messages ) );

		// One Jed JSON per script, holding the strings that script contains.
		let json_count = 0;
		for ( const s of scripts ) {
			const data = { '': { domain: 'messages', lang: locale, 'plural-forms': LOCALES[ locale ].plural } };
			for ( const e of entries ) {
				const t = messages[ key_of( e ) ];
				if ( ! e.js || t === undefined || ! in_script( s.code, e.msgid ) ) continue;
				data[ key_of( e ) ] = t.split( '\u0000' );
			}
			if ( Object.keys( data ).length === 1 ) continue;
			const md5 = createHash( 'md5' ).update( s.rel ).digest( 'hex' );
			const json = { 'translation-revision-date': new Date().toISOString(), generator: 'bigloop-i18n', source: s.rel, domain: 'messages', locale_data: { messages: data } };
			writeFileSync( `${ base }-${ md5 }.json`, JSON.stringify( json ) );
			json_count += Object.keys( data ).length - 1;
		}
		console.log(
			`  ${ locale }: ${ pairs.length }/${ entries.length } translated, ${ json_count } in script JSON` +
				( missing.length ? `, ${ missing.length } missing` : '' )
		);
	}
	if ( failed ) {
		console.error( `${ failed } translation(s) rejected.` );
		process.exitCode = 1;
	}
}

if ( process.argv[ 1 ] && process.argv[ 1 ].endsWith( 'build.mjs' ) ) {
	const which = process.argv[ 2 ] || 'free';
	if ( ! PLUGINS[ which ] ) {
		console.error( 'Usage: node tools/i18n/build.mjs free [--pot]' );
		process.exit( 2 );
	}
	build( which, process.argv.includes( '--pot' ) );
}
