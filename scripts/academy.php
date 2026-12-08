<?php
/**
 * Look things up in the Bricks Academy from the terminal (no browser, no MCP). Plain PHP CLI; no WordPress needed.
 *
 *   php academy.php search <words…>            best-matching pages (title, headings, description), with their Markdown URLs
 *   php academy.php read <path|url> [heading]   a page as Markdown, or only the section under a heading containing [heading]
 *   php academy.php schema <element>            the official JSON schema of an element's settings (keys, control types, options)
 *   php academy.php hooks <words…>              search the 290+ PHP hook pages only
 *
 * The Academy publishes /content-index.json (every page with its headings and a .md alternate) and
 * /downloads/bricks-schema.zip (JSON Schema of every element, control and global option). Both are cached for 7 days in
 * $BX_CACHE (default ~/.cache/bricks-direct). refresh=1 forces a new download. Only public documentation is requested.
 */
const BX_ACADEMY = 'https://academy.bricksbuilder.io';
$argv_ = array_slice( $argv, 1 );
$refresh = in_array( 'refresh=1', $argv_, true );
$argv_ = array_values( array_filter( $argv_, fn( $a ) => $a !== 'refresh=1' ) );
$cmd = array_shift( $argv_ ) ?? '';
$cache = rtrim( getenv( 'BX_CACHE' ) ?: ( getenv( 'HOME' ) . '/.cache/bricks-direct' ), '/' );
if ( ! is_dir( $cache ) ) { @mkdir( $cache, 0755, true ); }

function ac_get( $url ) {
	$ctx = stream_context_create( [ 'http' => [ 'timeout' => 40, 'header' => "User-Agent: bricks-direct (docs lookup)\r\n", 'ignore_errors' => true ] ] );
	$body = @file_get_contents( $url, false, $ctx );
	$code = 0;
	foreach ( $http_response_header ?? [] as $h ) { if ( preg_match( '#^HTTP/\S+ (\d{3})#', $h, $m ) ) { $code = (int) $m[1]; } }
	if ( $body === false || $code >= 400 ) { fwrite( STDERR, "could not fetch $url (HTTP $code)\n" ); return null; }
	return $body;
}
function ac_cached( $name, $url, $binary = false ) {
	global $cache, $refresh;
	$f = "$cache/$name";
	if ( $refresh || ! is_file( $f ) || time() - filemtime( $f ) > 7 * 86400 ) {
		$b = ac_get( $url );
		if ( $b !== null ) { file_put_contents( $f, $b ); }
		elseif ( ! is_file( $f ) ) { exit( 1 ); }
	}
	return $f;
}
function ac_index() {
	$j = json_decode( file_get_contents( ac_cached( 'academy-index.json', BX_ACADEMY . '/content-index.json' ) ), true );
	return $j['items'] ?? [];
}
function ac_search( array $words, $only = null ) {
	$words = array_values( array_filter( array_map( 'strtolower', $words ) ) );
	if ( ! $words ) { fwrite( STDERR, "give some words to search for\n" ); exit( 2 ); }
	$hits = [];
	foreach ( ac_index() as $it ) {
		if ( $only && strpos( $it['url'], $only ) === false ) { continue; }
		$t = strtolower( $it['title'] ?? '' ); $h = strtolower( implode( ' | ', (array) ( $it['headings'] ?? [] ) ) ); $d = strtolower( $it['description'] ?? '' ); $u = strtolower( $it['url'] );
		$score = 0; $all = true;
		foreach ( $words as $w ) {
			$s = ( strpos( $t, $w ) !== false ? 6 : 0 ) + ( strpos( $u, $w ) !== false ? 3 : 0 ) + ( strpos( $h, $w ) !== false ? 2 : 0 ) + ( strpos( $d, $w ) !== false ? 1 : 0 );
			if ( ! $s ) { $all = false; } $score += $s;
		}
		if ( $score ) { $hits[] = [ $score + ( $all ? 10 : 0 ) - ( strpos( $u, '/schema/' ) !== false ? 2 : 0 ), $it ]; }
	}
	usort( $hits, fn( $a, $b ) => $b[0] <=> $a[0] );
	foreach ( array_slice( $hits, 0, 12 ) as [ $s, $it ] ) {
		$path = str_replace( BX_ACADEMY, '', rtrim( $it['url'], '/' ) );
		echo $it['title'], "\n   ", $path, '   (', mb_strimwidth( (string) ( $it['description'] ?? '' ), 0, 110, '…' ), ")\n";
	}
	if ( ! $hits ) { echo "no matches\n"; }
	echo "\nread one: php academy.php read <path> [heading]\n";
}

switch ( $cmd ) {
	case 'search':
		ac_search( $argv_ );
		break;
	case 'hooks':
		ac_search( $argv_, '/developer/hooks/' );
		break;
	case 'read':
		$p = $argv_[0] ?? ''; if ( $p === '' ) { fwrite( STDERR, "usage: read <path|url> [heading]\n" ); exit( 2 ); }
		$p = preg_replace( '#^https?://academy\.bricksbuilder\.io#', '', $p );
		$p = '/' . trim( preg_replace( '#\.md$#', '', $p ), '/' );
		$md = ac_get( BX_ACADEMY . $p . '.md' );
		if ( $md === null ) { exit( 1 ); }
		$md = preg_replace( '/\A---.*?\n---\n/s', '', $md );
		$md = preg_replace( [ '/^import .*$/m', '/!\[[^\]]*\]\([^)]*\)/', '/<figcaption>.*?<\/figcaption>/s', '/\n{3,}/' ], [ '', '', '', "\n\n" ], $md );
		if ( ! empty( $argv_[1] ) ) {
			$want = strtolower( implode( ' ', array_slice( $argv_, 1 ) ) ); $out = ''; $on = false; $lvl = 0;
			foreach ( preg_split( '/\n/', $md ) as $line ) {
				if ( preg_match( '/^(#{1,6})\s+(.*)$/', $line, $m ) ) {
					if ( $on && strlen( $m[1] ) <= $lvl ) { break; }
					if ( ! $on && strpos( strtolower( $m[2] ), $want ) !== false ) { $on = true; $lvl = strlen( $m[1] ); }
				}
				if ( $on ) { $out .= $line . "\n"; }
			}
			$md = $out !== '' ? $out : "no heading containing \"$want\" on that page\n";
		}
		echo trim( $md ), "\n\n(source: ", BX_ACADEMY, $p, "/)\n";
		break;
	case 'schema':
		$name = strtolower( $argv_[0] ?? '' ); if ( $name === '' ) { fwrite( STDERR, "usage: schema <element name, e.g. heading | common/conditions | global/theme-styles | settings/page>\n" ); exit( 2 ); }
		if ( ! class_exists( 'ZipArchive' ) ) { fwrite( STDERR, "PHP's zip extension is missing; read " . BX_ACADEMY . "/developer/schema/ instead\n" ); exit( 1 ); }
		$zip = new ZipArchive();
		if ( $zip->open( ac_cached( 'bricks-schema.zip', BX_ACADEMY . '/downloads/bricks-schema.zip', true ) ) !== true ) { fwrite( STDERR, "cannot open the schema zip\n" ); exit( 1 ); }
		$entry = null;
		foreach ( [ "$name.json", "elements/$name.json" ] as $try ) { for ( $i = 0; $i < $zip->numFiles; $i++ ) { $n = $zip->getNameIndex( $i ); if ( substr( $n, -strlen( $try ) ) === $try ) { $entry = $n; break 2; } } }
		if ( ! $entry ) { fwrite( STDERR, "no schema for $name\n" ); exit( 1 ); }
		$j = json_decode( $zip->getFromName( $entry ), true );
		echo $entry, ' (schema ', $j['schemaVersion'] ?? '?', '; compare with `bricks schema ', $name, '`, which reads the installed Bricks)', "\n";
		if ( isset( $j['settings'] ) ) {
			foreach ( $j['settings'] as $k => $c ) {
				$opt = isset( $c['options'] ) && is_array( $c['options'] ) ? ' [' . mb_strimwidth( implode( '|', array_keys( $c['options'] ) ), 0, 70, '…' ) . ']' : '';
				$def = array_key_exists( 'default', $c ) ? ' default=' . mb_strimwidth( json_encode( $c['default'] ), 0, 40, '…' ) : '';
				echo str_pad( $k, 28 ), ' ', str_pad( (string) ( $c['controlType'] ?? '' ), 14 ), $opt, $def, "\n";
			}
		} else {
			echo json_encode( $j, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ), "\n";
		}
		break;
	default:
		fwrite( STDERR, "usage: php academy.php search <words> | read <path> [heading] | schema <element> | hooks <words>\n" );
		exit( 2 );
}
