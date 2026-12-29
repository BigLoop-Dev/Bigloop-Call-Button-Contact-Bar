<?php
/**
 * Extracts gettext calls from PHP files with PHP's own tokenizer.
 *
 * Usage: php tools/i18n/extract-php.php <plugin-dir> <text-domain> [exclude-dir ...]
 * Prints a JSON array of { msgid, msgid_plural, msgctxt, comment, ref }.
 */
$root    = rtrim( $argv[1], '/' );
$domain  = $argv[2];
$exclude = array_slice( $argv, 3 );
$specs   = array(
	'__' => 's', '_e' => 's', 'esc_html__' => 's', 'esc_html_e' => 's', 'esc_attr__' => 's', 'esc_attr_e' => 's',
	'_x' => 'sc', '_ex' => 'sc', 'esc_html_x' => 'sc', 'esc_attr_x' => 'sc',
	'_n' => 'spn', '_n_noop' => 'sp', '_nx' => 'spnc', '_nx_noop' => 'spc',
);
$out = array();
$it  = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
foreach ( $it as $file ) {
	$path = $file->getPathname();
	$rel  = substr( $path, strlen( $root ) + 1 );
	if ( '.php' !== substr( $path, -4 ) ) {
		continue;
	}
	foreach ( array_merge( array( 'node_modules', 'vendor', 'tests', 'languages' ), $exclude ) as $ex ) {
		if ( 0 === strpos( $rel, $ex . '/' ) ) {
			continue 2;
		}
	}
	$tokens  = token_get_all( file_get_contents( $path ) );
	$n       = count( $tokens );
	$comment = '';
	for ( $i = 0; $i < $n; $i++ ) {
		$t = $tokens[ $i ];
		if ( is_array( $t ) && in_array( $t[0], array( T_COMMENT, T_DOC_COMMENT ), true ) && false !== stripos( $t[1], 'translators:' ) ) {
			$comment = trim( preg_replace( '#^.*?translators:\s*#is', '', preg_replace( '#\*/\s*$#', '', $t[1] ) ) );
			$comment = trim( preg_replace( '#\s*\n\s*\*?\s*#', ' ', $comment ) );
			continue;
		}
		if ( ! is_array( $t ) || T_STRING !== $t[0] || ! isset( $specs[ $t[1] ] ) ) {
			continue;
		}
		// Must be a function call, not a method or a declaration.
		$p = $i - 1;
		while ( $p >= 0 && is_array( $tokens[ $p ] ) && T_WHITESPACE === $tokens[ $p ][0] ) { $p--; }
		if ( $p >= 0 && is_array( $tokens[ $p ] ) && in_array( $tokens[ $p ][0], array( T_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION ), true ) ) { continue; }
		$j = $i + 1;
		while ( $j < $n && is_array( $tokens[ $j ] ) && T_WHITESPACE === $tokens[ $j ][0] ) { $j++; }
		if ( '(' !== $tokens[ $j ] ) { continue; }
		// Collect top-level arguments as lists of tokens.
		$args = array( array() ); $depth = 0;
		for ( $k = $j + 1; $k < $n; $k++ ) {
			$tk = $tokens[ $k ];
			if ( in_array( $tk, array( '(', '[', '{' ), true ) ) { $depth++; }
			if ( in_array( $tk, array( ')', ']', '}' ), true ) ) { if ( 0 === $depth ) { break; } $depth--; }
			if ( ',' === $tk && 0 === $depth ) { $args[] = array(); continue; }
			if ( is_array( $tk ) && in_array( $tk[0], array( T_WHITESPACE, T_COMMENT ), true ) ) { continue; }
			$args[ count( $args ) - 1 ][] = $tk;
		}
		$lit = static function ( $arg ) {
			// One or more string literals joined with '.'.
			$s = '';
			foreach ( $arg as $idx => $tk ) {
				if ( 1 === $idx % 2 ) { if ( '.' !== $tk ) { return null; } continue; }
				if ( ! is_array( $tk ) || T_CONSTANT_ENCAPSED_STRING !== $tk[0] ) { return null; }
				$s .= eval( 'return ' . $tk[1] . ';' );
			}
			return '' === $s && ! $arg ? null : $s;
		};
		$spec  = $specs[ $t[1] ];
		$entry = array( 'msgid' => null, 'msgid_plural' => null, 'msgctxt' => null );
		$pos   = 0;
		foreach ( str_split( $spec ) as $role ) {
			$v = isset( $args[ $pos ] ) ? $lit( $args[ $pos ] ) : null;
			if ( 's' === $role ) { $entry['msgid'] = $v; }
			if ( 'p' === $role ) { $entry['msgid_plural'] = $v; }
			if ( 'c' === $role ) { $entry['msgctxt'] = $v; }
			$pos++;
		}
		$dom = isset( $args[ $pos ] ) ? $lit( $args[ $pos ] ) : null;
		if ( $dom !== $domain || null === $entry['msgid'] ) { $comment = ''; continue; }
		$entry['comment'] = $comment;
		$entry['ref']     = $rel . ':' . $t[2];
		$out[]            = $entry;
		$comment          = '';
	}
}
echo json_encode( $out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
