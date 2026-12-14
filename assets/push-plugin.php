<?php
/**
 * Plugin Name: __TITLE__
 * Description: One-time tool that applies prepared Bricks changes to __TARGET__ with a three-way merge, a backup and Undo. Tools > __TITLE__. Delete it once the changes are accepted.
 * Version: 2.0
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
require_once __DIR__ . '/merge.php';

/* Built by bricks-direct/scripts/build-push.php. payload.json.gz holds, per item, base (before the work) and new (after it,
   on the dev copy). Posts are matched by id, then by post type + slug; posts created on the dev copy are created here.
   Post ids inside template conditions, internal links and Template elements are translated to this site's ids. */
class BX_PUSH_CLASS {
	const TARGET = '__TARGET__';
	const BACKUP = '__SLUG___backup';
	private $p = null;
	private $pending = [];   /* dev ids of posts that will be created; references to them are translated after creation */

	private function payload() {
		if ( $this->p === null ) { $this->p = json_decode( gzdecode( file_get_contents( __DIR__ . '/payload.json.gz' ) ), true ); }
		return $this->p;
	}
	private function opt( $n ) { global $wpdb; return $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $n ) ); }
	private function meta( $id, $key ) { global $wpdb; return $wpdb->get_col( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s", $id, $key ) ); }
	private function guard() {
		$e = [];
		foreach ( [ 'siteurl', 'home' ] as $n ) { if ( untrailingslashit( (string) $this->opt( $n ) ) !== untrailingslashit( self::TARGET ) ) { $e[] = 'This tool is for ' . self::TARGET . " but $n here is " . $this->opt( $n ) . '. Nothing can run here.'; } }
		return $e;
	}
	private function backup() { $b = $this->opt( self::BACKUP ); return $b ? json_decode( gzdecode( base64_decode( $b ) ), true ) : null; }

	/* ---------- posts: match by id, then by type + slug ---------- */
	private function resolve( $dev_id ) {
		global $wpdb;
		$d = $this->payload()['posts'][ $dev_id ] ?? null;
		if ( ! $d ) { return null; }
		if ( $d['type'] === 'attachment' && ! empty( $d['file'] ) ) {   /* media: the same file in the uploads folder */
			$hit = $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file' AND meta_value = %s LIMIT 1", $d['file'] ) );
			return $hit ? (int) $hit : null;
		}
		$p = get_post( (int) $dev_id );
		if ( $p && $p->post_type === $d['type'] && $p->post_name === $d['slug'] ) { return $p->ID; }
		$found = get_posts( [ 'name' => $d['slug'], 'post_type' => $d['type'], 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ] );
		return $found ? (int) $found[0] : null;
	}
	/* translate dev post ids inside a value to this site's ids; $miss collects ids that cannot be translated */
	private function remap( $v, array $map, array &$miss ) {
		if ( ! is_array( $v ) ) { return $v; }
		$tr = function ( $id ) use ( $map, &$miss ) {
			if ( ! isset( $this->payload()['posts'][ (string) $id ] ) ) { return $id; }
			if ( isset( $map[ (string) $id ] ) ) { return $map[ (string) $id ]; }
			if ( isset( $this->pending[ (string) $id ] ) ) { return $id; }
			$miss[] = $id; return $id;
		};
		if ( ( $v['main'] ?? '' ) === 'ids' && isset( $v['ids'] ) && is_array( $v['ids'] ) ) { $v['ids'] = array_map( $tr, $v['ids'] ); }
		if ( ( $v['type'] ?? '' ) === 'internal' && isset( $v['postId'] ) && is_numeric( $v['postId'] ) ) { $n = $tr( $v['postId'] ); $v['postId'] = is_string( $v['postId'] ) ? (string) $n : $n; }
		if ( ( $v['name'] ?? '' ) === 'template' && isset( $v['settings']['template'] ) && is_numeric( $v['settings']['template'] ) ) { $v['settings']['template'] = $tr( $v['settings']['template'] ); }
		if ( BX_Merge_v1::is_image( $v ) && isset( $this->payload()['posts'][ (string) $v['id'] ] ) ) { $n = $tr( $v['id'] ); $v['id'] = is_int( $v['id'] ) ? (int) $n : (string) $n; }   /* only media that came in the package; type kept */
		foreach ( $v as $k => $x ) { if ( is_array( $x ) ) { $v[ $k ] = $this->remap( $x, $map, $miss ); } }
		return $v;
	}

	/* ---------- plan: nothing is written here ---------- */
	public function plan() {
		$stop = $this->guard(); $w = []; $create = []; $lines = [];
		$m = new BX_Merge_v1();
		if ( $stop ) { return [ 'stop' => $stop, 'todo' => 0, 'done' => 0, 'w' => [], 'create' => [], 'lines' => [], 'jobs' => [] ]; }
		$pl = $this->payload();
		$map = [];
		foreach ( $pl['posts'] ?? [] as $dev => $d ) {
			$t = $this->resolve( $dev );
			if ( $t ) { $map[ (string) $dev ] = $t; }
			elseif ( ! empty( $d['new'] ) ) { $create[ (string) $dev ] = $d; }
		}
		$this->pending = $create;
		foreach ( $create as $dev => $d ) {   /* media files: in the package, and nothing else already at their path */
			if ( $d['type'] !== 'attachment' ) { continue; }
			$src = __DIR__ . '/files/' . $d['file'];
			$dest = trailingslashit( wp_upload_dir( null, false )['basedir'] ) . $d['file'];
			if ( ! is_file( $src ) || sha1_file( $src ) !== $d['sha1'] ) { $stop[] = "Media {$d['file']}: the file is missing from the package or damaged. Upload the zip again."; continue; }
			if ( file_exists( $dest ) ) { $stop[] = "Media {$d['file']}: a file already sits at that path but is not in the media library. Move it away first."; continue; }
			$lines[ 'Media ' . $d['file'] ] = [ '+ new media file, ' . round( filesize( $src ) / 1024 ) . ' KB' . ( $d['alt'] !== '' ? ", alt text \"{$d['alt']}\"" : '' ) ];
		}
		foreach ( $pl['items'] as $it ) {
			$miss = [];
			$base = $this->remap( $it['base'], $map, $miss ); $new = $this->remap( $it['new'], $map, $miss );
			if ( preg_match( '/^post:(\d+):(.+)$/', $it['key'], $mm ) ) {
				$dev = $mm[1];
				if ( isset( $create[ $dev ] ) ) { $w[] = [ 'kind' => 'meta', 'dev' => $dev, 'id' => null, 'key' => $mm[2], 'old' => null, 'new' => maybe_serialize( $new ), 'label' => $it['label'] ]; $m->todo++; $lines[ $it['label'] ] = [ 'created with this page' ]; continue; }
				$id = $map[ $dev ] ?? ( isset( $pl['posts'][ $dev ] ) ? null : (int) $dev );
				if ( ! $id ) { $stop[] = "{$it['label']}: no post with the slug \"" . ( $pl['posts'][ $dev ]['slug'] ?? '?' ) . '" exists here.'; continue; }
				$rows = $this->meta( $id, $mm[2] );
				if ( count( $rows ) > 1 ) { $stop[] = "{$it['label']}: the database holds " . count( $rows ) . ' copies of this value. Sort that out first.'; continue; }
				if ( ! $rows && $base !== null ) { $stop[] = "{$it['label']}: this site has no value here, but the package expected one."; continue; }
				$lock = explode( ':', (string) get_post_meta( $id, '_edit_lock', true ) );
				if ( count( $lock ) === 2 && time() - (int) $lock[0] < 150 ) { $stop[] = "{$it['label']}: this page is open in the builder or editor right now (user {$lock[1]}). Its next save would overwrite the update. Close that tab, wait two minutes, then apply."; continue; }
				$raw = $rows[0] ?? null; $w0 = [ 'kind' => 'meta', 'dev' => $dev, 'id' => $id, 'key' => $mm[2] ];
			} else {
				$name = substr( $it['key'], 7 ); $raw = $this->opt( $name ); $w0 = [ 'kind' => 'option', 'dev' => null, 'id' => null, 'key' => $name ];
			}
			if ( $miss ) { $stop[] = "{$it['label']}: refers to posts that do not exist here (dev ids " . implode( ', ', array_unique( $miss ) ) . '). Include them in the package or create them first.'; continue; }
			$cur = $raw === null ? null : maybe_unserialize( $raw );
			$merged = $m->value( $base, $new, $cur, $it['label'] );
			if ( BX_Merge_v1::is_list( $merged ) && isset( $merged[0]['children'] ) ) { foreach ( BX_Merge_v1::new_tree_problems( $cur, $merged ) as $p ) { $stop[] = "{$it['label']}: $p"; } }
			$lines[ $it['label'] ] = BX_Merge_v1::diff( $cur, $merged );
			/* signed code from the dev site validates here only if both sites share WordPress salts */
			$have = array_map( fn( $c ) => $c['code'] . "\0" . $c['signature'], BX_Merge_v1::signed( $cur ) );   /* blocks this site already has, unchanged */
			$bad = array_filter( BX_Merge_v1::signed( $merged ), fn( $c ) => ! in_array( $c['code'] . "\0" . $c['signature'], $have, true ) && ( $c['signature'] === '' || ! hash_equals( wp_hash( $c['code'] ), $c['signature'] ) ) );
			if ( $bad ) { array_unshift( $lines[ $it['label'] ], 'NOTE: ' . count( $bad ) . ' signed code block(s) (' . implode( ', ', array_unique( array_column( $bad, 'what' ) ) ) . ') will not run on this site until an admin reviews and signs them (Bricks > Settings > Custom code: Code review, then sign). The update itself is safe to apply.' ); }
			$w[] = $w0 + [ 'old' => $raw, 'new' => maybe_serialize( $merged ), 'label' => $it['label'] ];
		}
		$jobs = $this->stale_cleanups();
		foreach ( $jobs as $j ) { $lines['Scheduled jobs'][] = "- remove the leftover upload clean-up that would delete media {$j['id']} \"{$j['title']}\" (queued for " . gmdate( 'Y-m-d H:i', $j['ts'] ) . ' UTC)'; }
		return [ 'stop' => array_merge( $stop, $m->stop ), 'todo' => $m->todo + count( $create ) + count( $jobs ), 'done' => $m->done, 'w' => $w, 'create' => $create, 'lines' => $lines, 'jobs' => $jobs ];
	}

	/* WordPress deletes an uploaded plugin zip (a temporary media item) 2 hours after upload, by id. If that job is still
	   queued and the id now belongs to real media (posts created with explicit ids can take it), the job would delete that
	   media. These are listed in the plan and removed on Apply; genuine temporary uploads (context "upgrader") are left alone. */
	private function stale_cleanups() {
		$o = [];
		foreach ( (array) _get_cron_array() as $ts => $hooks ) {
			foreach ( $hooks['upgrader_scheduled_cleanup'] ?? [] as $ev ) {
				$id = (int) ( $ev['args'][0] ?? 0 ); $p = $id ? get_post( $id ) : null;
				if ( $p && $p->post_type === 'attachment' && get_post_meta( $id, '_wp_attachment_context', true ) !== 'upgrader' ) { $o[] = [ 'ts' => (int) $ts, 'id' => $id, 'title' => $p->post_title, 'args' => $ev['args'] ]; }
			}
		}
		return $o;
	}
	/* copies a packaged media file to its uploads path and registers it (thumbnails included); Undo deletes both */
	private function create_media( $d ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$dest = trailingslashit( wp_upload_dir( null, false )['basedir'] ) . $d['file'];
		if ( ! wp_mkdir_p( dirname( $dest ) ) ) { return new WP_Error( 'bx_dir', 'cannot create ' . dirname( $dest ) ); }
		if ( ! copy( __DIR__ . '/files/' . $d['file'], $dest ) ) { return new WP_Error( 'bx_copy', "cannot write $dest" ); }
		$id = wp_insert_attachment( [ 'post_mime_type' => $d['mime'], 'post_title' => $d['title'], 'post_name' => $d['slug'], 'post_status' => 'inherit' ], $dest, 0, true );
		if ( is_wp_error( $id ) ) { @unlink( $dest ); return $id; }
		wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $dest ) );
		if ( ( $d['alt'] ?? '' ) !== '' ) { update_post_meta( $id, '_wp_attachment_image_alt', $d['alt'] ); }
		return $id;
	}
	private function read( $x ) { return $x['kind'] === 'meta' ? ( $x['id'] ? ( $this->meta( $x['id'], $x['key'] )[0] ?? null ) : null ) : $this->opt( $x['key'] ); }
	private function write_rows( $w ) {
		global $wpdb;
		$ok = true;
		foreach ( $w as $x ) {
			$now = $this->read( $x );
			if ( $now !== $x['new'] ) {
				$table = $x['kind'] === 'meta' ? $wpdb->postmeta : $wpdb->options;
				$where = $x['kind'] === 'meta' ? [ 'post_id' => $x['id'], 'meta_key' => $x['key'] ] : [ 'option_name' => $x['key'] ];
				$col = $x['kind'] === 'meta' ? 'meta_value' : 'option_value';
				if ( $x['new'] === null ) { $r = $wpdb->delete( $table, $where ); }
				elseif ( $now === null ) { $r = $wpdb->insert( $table, $where + [ $col => $x['new'] ] + ( $x['kind'] === 'option' ? [ 'autoload' => 'auto' ] : [] ) ); }
				else { $r = $wpdb->update( $table, [ $col => $x['new'] ], $where ); }
				$ok = $ok && $r !== false;
			}
			$ok = $ok && $this->read( $x ) === $x['new'];
		}
		if ( $ok && in_array( 'bricks_global_classes', array_column( $w, 'key' ), true ) ) { $wpdb->update( $wpdb->options, [ 'option_value' => (string) time() ], [ 'option_name' => 'bricks_global_classes_timestamp' ] ); }
		return $ok;
	}
	private function after_write() {
		wp_cache_flush();
		if ( class_exists( '\Bricks\Database' ) && \Bricks\Database::get_setting( 'cssLoading' ) === 'file' && class_exists( '\Bricks\Assets_Files' ) ) { \Bricks\Assets_Files::regenerate_css_files(); }
		if ( function_exists( 'sg_cachepress_purge_everything' ) ) { sg_cachepress_purge_everything(); }
		if ( function_exists( 'rocket_clean_domain' ) ) { rocket_clean_domain(); }
		if ( class_exists( 'LiteSpeed\Purge' ) ) { do_action( 'litespeed_purge_all' ); }
		if ( function_exists( 'w3tc_flush_all' ) ) { w3tc_flush_all(); }
	}
	public function apply() {
		global $wpdb;
		$pl = $this->plan();
		if ( $pl['stop'] ) { return $pl['stop']; }
		if ( ! $pl['todo'] ) { return [ 'Already applied, nothing to do.' ]; }
		if ( $this->backup() ) { return [ 'A backup from an earlier run exists. Use Undo first.' ]; }
		/* 1. create the posts that exist only on the dev copy, then plan again with their new ids */
		$created = [];
		foreach ( $pl['create'] as $dev => $d ) {
			$id = $d['type'] === 'attachment' ? $this->create_media( $d ) : wp_insert_post( [ 'post_type' => $d['type'], 'post_name' => $d['slug'], 'post_title' => $d['title'], 'post_status' => $d['status'], 'menu_order' => (int) ( $d['menu_order'] ?? 0 ) ], true );
			if ( is_wp_error( $id ) ) { foreach ( $created as $c ) { wp_delete_post( $c, true ); } return [ "Could not create \"{$d['title']}\": " . $id->get_error_message() ]; }
			$created[ $dev ] = $id;
		}
		if ( $created ) { $pl = $this->plan(); if ( $pl['stop'] ) { foreach ( $created as $c ) { wp_delete_post( $c, true ); } return $pl['stop']; } }
		/* 2. back up every row we will touch, then write them in one transaction */
		$b = [ 'time' => gmdate( 'c' ), 'created' => array_values( $created ), 'w' => [] ];
		foreach ( $pl['w'] as $x ) { $b['w'][] = [ 'kind' => $x['kind'], 'id' => $x['id'], 'key' => $x['key'], 'new' => $x['old'], 'after' => sha1( (string) $x['new'] ) ]; }
		$wpdb->insert( $wpdb->options, [ 'option_name' => self::BACKUP, 'option_value' => base64_encode( gzencode( wp_json_encode( $b ), 9 ) ), 'autoload' => 'no' ] );
		$r = $this->backup();
		if ( ! $r || $r['w'] !== json_decode( wp_json_encode( $b['w'] ), true ) ) { $wpdb->delete( $wpdb->options, [ 'option_name' => self::BACKUP ] ); foreach ( $created as $c ) { wp_delete_post( $c, true ); } return [ 'Nothing was changed: the backup did not read back correctly.' ]; }
		$wpdb->query( 'START TRANSACTION' );
		$ok = $this->write_rows( $pl['w'] );
		$wpdb->query( $ok ? 'COMMIT' : 'ROLLBACK' );
		if ( ! $ok ) { $wpdb->delete( $wpdb->options, [ 'option_name' => self::BACKUP ] ); foreach ( $created as $c ) { wp_delete_post( $c, true ); } return [ 'Stopped and put back. ' . $wpdb->last_error ]; }
		foreach ( $this->stale_cleanups() as $j ) { wp_unschedule_event( $j['ts'], 'upgrader_scheduled_cleanup', $j['args'] ); }   /* not restored by Undo: the job would only delete media */
		$this->after_write();
		return [];
	}
	public function undo() {
		global $wpdb;
		if ( $g = $this->guard() ) { return $g; }
		$b = $this->backup(); if ( ! $b ) { return [ 'There is no backup to restore.' ]; }
		foreach ( $b['w'] as $x ) {
			if ( sha1( (string) $this->read( $x ) ) !== $x['after'] ) { return [ ( $x['id'] ? "Post {$x['id']} ({$x['key']})" : $x['key'] ) . ' was edited after the update, so Undo would lose that edit. Nothing was changed.' ]; }
		}
		$wpdb->query( 'START TRANSACTION' );
		$ok = $this->write_rows( $b['w'] );
		$wpdb->query( $ok ? 'COMMIT' : 'ROLLBACK' );
		if ( ! $ok ) { return [ 'Undo failed, nothing was changed.' ]; }
		foreach ( $b['created'] ?? [] as $c ) { wp_delete_post( (int) $c, true ); }
		$wpdb->delete( $wpdb->options, [ 'option_name' => self::BACKUP ] );
		$this->after_write();
		return [];
	}

	/* ---------- Tools screen ---------- */
	public function menu() { add_management_page( '__TITLE__', '__TITLE__', 'manage_options', '__SLUG__', [ $this, 'screen' ] ); }
	public function screen() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		echo '<div class="wrap"><h1>' . esc_html( '__TITLE__' ) . '</h1>';
		$do = isset( $_POST['bx_do'] ) ? sanitize_key( $_POST['bx_do'] ) : '';
		if ( $do ) {
			check_admin_referer( '__SLUG__' );
			$r = $do === 'apply' ? $this->apply() : ( $do === 'undo' ? $this->undo() : [ 'Unknown action.' ] );
			echo $r ? '<div class="notice notice-error"><ul style="list-style:disc;padding-left:2em"><li>' . implode( '</li><li>', array_map( 'esc_html', $r ) ) . '</li></ul></div>' : '<div class="notice notice-success"><p><strong>' . ( $do === 'apply' ? 'Done. The changes are on this site.' : 'Undone.' ) . '</strong></p></div>';
		}
		$c = $this->plan(); $b = $this->backup();
		echo '<p>' . esc_html( $this->payload()['summary'] ?? '' ) . '</p>';
		echo '<p>Changes still to make: <strong>' . (int) $c['todo'] . '</strong>. Already in place: <strong>' . (int) $c['done'] . '</strong>. Conflicts: <strong>' . count( $c['stop'] ) . '</strong>.' . ( $c['create'] ? ' New pages, templates or media: <strong>' . esc_html( implode( ', ', array_column( $c['create'], 'title' ) ) ) . '</strong>.' : '' ) . '</p>';
		if ( $c['stop'] ) { echo '<div class="notice notice-warning inline"><p>The update will not run until these are sorted out. Nothing has been changed.</p><ul style="list-style:disc;padding-left:2em"><li>' . implode( '</li><li>', array_map( 'esc_html', $c['stop'] ) ) . '</li></ul></div>'; }
		foreach ( $c['lines'] as $label => $lines ) {
			if ( ! $lines ) { continue; }
			echo '<details style="margin:.5em 0"><summary><strong>' . esc_html( $label ) . '</strong>: ' . count( $lines ) . ' change(s)</summary><pre style="white-space:pre-wrap;background:#f6f7f7;padding:8px;max-height:320px;overflow:auto">' . esc_html( implode( "\n", $lines ) ) . '</pre></details>';
		}
		echo '<form method="post">'; wp_nonce_field( '__SLUG__' );
		if ( ! $c['stop'] && $c['todo'] && ! $b ) { echo '<p>Close any open Bricks builder tabs first: a builder tab saved later would overwrite these changes.</p><p><button class="button button-primary button-hero" name="bx_do" value="apply">Apply</button></p>'; }
		if ( $b ) { echo '<p>Backup saved ' . esc_html( $b['time'] ) . '.</p><p><button class="button" name="bx_do" value="undo">Undo</button></p>'; }
		echo '</form></div>';
	}
}
$GLOBALS['__SLUG__'] = new BX_PUSH_CLASS();
add_action( 'admin_menu', [ $GLOBALS['__SLUG__'], 'menu' ] );

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( '__SLUG__', function ( $args ) {
		$t = $GLOBALS['__SLUG__'];
		$do = $args[0] ?? 'plan';
		if ( $do === 'plan' ) {
			$pl = $t->plan();
			WP_CLI::log( wp_json_encode( [ 'todo' => $pl['todo'], 'done' => $pl['done'], 'create' => array_column( $pl['create'], 'title' ), 'jobs' => array_column( $pl['jobs'], 'id' ), 'stop' => $pl['stop'], 'changes' => $pl['lines'] ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
			return;
		}
		if ( ! in_array( $do, [ 'apply', 'undo' ], true ) ) { WP_CLI::error( 'Use plan, apply or undo.' ); }
		$r = $t->$do();
		if ( $r ) { foreach ( $r as $x ) { WP_CLI::log( $x ); } WP_CLI::error( "$do reported problems" ); }
		WP_CLI::success( $do );
	} );
}
