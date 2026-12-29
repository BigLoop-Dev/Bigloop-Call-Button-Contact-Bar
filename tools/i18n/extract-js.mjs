/**
 * Extracts @wordpress/i18n calls from JS source files with @babel/parser.
 *
 * Usage: node tools/i18n/extract-js.mjs <text-domain> <dir> [dir ...]
 * Prints a JSON array of { msgid, msgid_plural, msgctxt, comment, ref }.
 */
import { readFileSync, readdirSync, statSync } from 'node:fs';
import { join, relative } from 'node:path';
import { parse } from '@babel/parser';

const [ domain, ...dirs ] = process.argv.slice( 2 );
const specs = { __: 's', _x: 'sc', _n: 'spn', _nx: 'spnc' };
const out = [];

const walk_files = ( dir ) =>
	readdirSync( dir ).flatMap( ( name ) => {
		const path = join( dir, name );
		if ( name === 'node_modules' || name === 'build' || name.startsWith( '.' ) ) {
			return [];
		}
		if ( statSync( path ).isDirectory() ) {
			return walk_files( path );
		}
		return /\.(js|jsx)$/.test( name ) && ! /\.test\.js$/.test( name ) ? [ path ] : [];
	} );

const literal = ( node ) => {
	if ( ! node ) {
		return null;
	}
	if ( node.type === 'StringLiteral' ) {
		return node.value;
	}
	if ( node.type === 'TemplateLiteral' && node.expressions.length === 0 ) {
		return node.quasis.map( ( q ) => q.value.cooked ).join( '' );
	}
	if ( node.type === 'BinaryExpression' && node.operator === '+' ) {
		const a = literal( node.left );
		const b = literal( node.right );
		return a === null || b === null ? null : a + b;
	}
	return null;
};

const translator_comment = ( comments, line ) => {
	// The closest "translators:" comment ending on this line or up to 3 lines above.
	const hit = comments
		.filter( ( c ) => /translators:/i.test( c.value ) && c.loc.end.line <= line && c.loc.end.line >= line - 3 )
		.pop();
	return hit
		? hit.value.replace( /^[\s*]*translators:\s*/is, '' ).replace( /\s*\n\s*\*?\s*/g, ' ' ).trim()
		: '';
};

for ( const dir of dirs ) {
	for ( const file of walk_files( dir ) ) {
		const code = readFileSync( file, 'utf8' );
		const ast = parse( code, { sourceType: 'module', plugins: [ 'jsx' ], errorRecovery: true } );
		const visit = ( node ) => {
			if ( ! node || typeof node.type !== 'string' ) {
				return;
			}
			if ( node.type === 'CallExpression' ) {
				const callee = node.callee;
				const name =
					callee.type === 'Identifier'
						? callee.name
						: callee.type === 'MemberExpression' && callee.property.type === 'Identifier'
						? callee.property.name
						: null;
				const spec = specs[ name ];
				if ( spec ) {
					const entry = { msgid: null, msgid_plural: null, msgctxt: null };
					[ ...spec ].forEach( ( role, i ) => {
						const v = literal( node.arguments[ i ] );
						if ( role === 's' ) entry.msgid = v;
						if ( role === 'p' ) entry.msgid_plural = v;
						if ( role === 'c' ) entry.msgctxt = v;
					} );
					const dom = literal( node.arguments[ spec.length ] );
					if ( dom === domain && entry.msgid !== null ) {
						// Translator notes only explain placeholders; a nearby note belongs to a string that has one.
						entry.comment = /%/.test( entry.msgid ) ? translator_comment( ast.comments, node.loc.start.line ) : '';
						entry.ref = `${ relative( process.cwd(), file ) }:${ node.loc.start.line }`;
						out.push( entry );
					}
				}
			}
			for ( const key of Object.keys( node ) ) {
				if ( key === 'loc' || key === 'leadingComments' || key === 'trailingComments' ) {
					continue;
				}
				const v = node[ key ];
				if ( Array.isArray( v ) ) {
					v.forEach( visit );
				} else if ( v && typeof v === 'object' ) {
					visit( v );
				}
			}
		};
		visit( ast.program );
	}
}
process.stdout.write( JSON.stringify( out, null, 1 ) );
