/**
 * Writes a numbered list of strings to translate (for human or assisted translation).
 * Usage: node tools/i18n/worklist.mjs free|pro <out.json>
 */
import { writeFileSync } from 'node:fs';
import { extract } from './build.mjs';
const [ which, out ] = process.argv.slice( 2 );
const list = extract( which )
	.sort( ( a, b ) => a.refs[ 0 ].localeCompare( b.refs[ 0 ], 'en' ) )
	.map( ( e, i ) => ( { i, key: e.msgctxt ? `${ e.msgctxt }\u0004${ e.msgid }` : e.msgid, msgid: e.msgid, plural: e.msgid_plural, ctx: e.msgctxt, note: e.comment, ref: e.refs[ 0 ] } ) );
writeFileSync( out, JSON.stringify( list, null, 1 ) );
console.log( list.length );
