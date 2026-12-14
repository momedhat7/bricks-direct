<?php
/**
 * Three-way merge for Bricks data: base (before the work) + new (after it, on the dev copy) + cur (the target now).
 * Self-contained so the push plugin can ship it; the unit tests load it without WordPress.
 *
 * Rules, per setting leaf (elements, classes and other id lists are matched by id):
 *   base = new            -> keep cur          (we did not touch it)
 *   cur = new             -> already done
 *   cur = base            -> write new
 *   otherwise             -> conflict, reported, nothing written
 * Children lists merge as ordered sets: both sides' insertions and removals combine; only competing reorders conflict.
 */
if ( ! class_exists( 'BX_Merge_v1' ) ) {
	class BX_Merge_v1 {
		const VOLATILE = [ 'modified', 'user_id', '_modified', 'modified_by' ];
		public $stop = []; public $todo = 0; public $done = 0;

		public static function flat( $v, $path = [] ) {
			if ( ! is_array( $v ) ) { return [ implode( "\x1f", $path ) => $v ]; }
			if ( ! $v && $path ) { return [ implode( "\x1f", $path ) => [] ]; }
			$o = [];
			foreach ( $v as $k => $x ) { $o += self::flat( $x, array_merge( $path, [ $k ] ) ); }
			return $o;
		}
		/* The builder can store the same value differently ("0" vs 0), so scalars compare as text. */
		public static function same( $a, $b ) {
			if ( $a === null || $b === null || is_array( $a ) || is_array( $b ) ) { return $a === $b; }
			return (string) $a === (string) $b;
		}
		public static function same_tree( $a, $b ) {
			if ( ! is_array( $a ) || ! is_array( $b ) ) { return self::same( $a, $b ); }
			$fa = self::flat( $a ); $fb = self::flat( $b );
			foreach ( $fa + $fb as $k => $x ) { if ( ! self::same( $fa[ $k ] ?? null, $fb[ $k ] ?? null ) ) { return false; } }
			return true;
		}
		private static function put( &$arr, $path, $val ) {
			$k = array_shift( $path );
			if ( ! $path ) { if ( $val === null ) { unset( $arr[ $k ] ); } else { $arr[ $k ] = $val; } return; }
			if ( ! isset( $arr[ $k ] ) || ! is_array( $arr[ $k ] ) ) { if ( $val === null ) { return; } $arr[ $k ] = []; }
			self::put( $arr[ $k ], $path, $val );
			if ( $val === null && ! $arr[ $k ] ) { unset( $arr[ $k ] ); }
		}
		public static function show( $v ) {
			$s = is_scalar( $v ) || $v === null ? var_export( $v, true ) : json_encode( $v, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			return mb_substr( preg_replace( '/\s+/', ' ', (string) $s ), 0, 140 );
		}
		/**
		 * Signed executable code inside any value: Code element (executeCode), SVG (source: code), query editor.
		 * Returns [ [ 'what' => …, 'code' => …, 'signature' => … ], … ]. Bricks signs with wp_hash(), so a signature
		 * only validates on a site with the same WordPress salts.
		 */
		public static function signed( $v ) {
			$out = [];
			if ( ! is_array( $v ) ) { return $out; }
			if ( ! empty( $v['executeCode'] ) && isset( $v['code'] ) && is_string( $v['code'] ) && $v['code'] !== '' ) { $out[] = [ 'what' => 'code', 'code' => $v['code'], 'signature' => (string) ( $v['signature'] ?? '' ) ]; }
			elseif ( ( $v['source'] ?? '' ) === 'code' && isset( $v['code'] ) && is_string( $v['code'] ) && $v['code'] !== '' ) { $out[] = [ 'what' => 'SVG code', 'code' => $v['code'], 'signature' => (string) ( $v['signature'] ?? '' ) ]; }
			if ( ! empty( $v['useQueryEditor'] ) && isset( $v['queryEditor'] ) && is_string( $v['queryEditor'] ) && $v['queryEditor'] !== '' ) { $out[] = [ 'what' => 'query editor', 'code' => $v['queryEditor'], 'signature' => (string) ( $v['signature'] ?? '' ) ]; }
			foreach ( $v as $x ) { if ( is_array( $x ) ) { $out = array_merge( $out, self::signed( $x ) ); } }
			return $out;
		}
		public static function is_list( $v ) { return is_array( $v ) && $v && array_values( $v ) === $v && is_array( $v[0] ) && isset( $v[0]['id'] ); }
		/* a Bricks image value (image control, gallery item, background image): { id, url|full, filename, size } */
		public static function is_image( $v ) { return is_array( $v ) && isset( $v['id'] ) && is_numeric( $v['id'] ) && ( isset( $v['url'] ) || isset( $v['full'] ) ) && ! isset( $v['name'] ); }

		/* leaf-by-leaf merge of an associative array */
		public function settings( $base, $new, $cur, $where ) {
			$fb = self::flat( $base ?? [] ); $fn = self::flat( $new ?? [] ); $fc = self::flat( $cur ?? [] );
			$out = is_array( $cur ) ? $cur : [];
			foreach ( $fb + $fn as $path => $x ) {
				$was = $fb[ $path ] ?? null; $to = $fn[ $path ] ?? null; $now = $fc[ $path ] ?? null;
				if ( self::same( $was, $to ) ) { continue; }
				if ( self::same( $now, $to ) ) { $this->done++; continue; }
				if ( ! self::same( $now, $was ) ) { $this->stop[] = "$where: " . str_replace( "\x1f", ' > ', $path ) . ' was changed on this site to ' . self::show( $now ) . ' (the package wants ' . self::show( $to ) . ').'; continue; }
				$this->todo++;
				self::put( $out, explode( "\x1f", $path ), $to );
			}
			return $out;
		}

		/* ordered-set merge of a children list */
		public function children( array $base, array $new, array $cur, $where ) {
			$base = array_map( 'strval', $base ); $new = array_map( 'strval', $new ); $cur = array_map( 'strval', $cur );
			if ( $new === $base || $cur === $new ) { if ( $cur === $new && $new !== $base ) { $this->done++; } return $cur; }
			if ( $cur === $base ) { $this->todo++; return $new; }
			$common = array_values( array_intersect( $base, $new, $cur ) );
			$ob = array_values( array_intersect( $base, $common ) ); $on = array_values( array_intersect( $new, $common ) ); $oc = array_values( array_intersect( $cur, $common ) );
			if ( $on !== $ob && $oc !== $ob && $on !== $oc ) { $this->stop[] = "$where: the order of its children was changed both here and in the package."; return $cur; }
			$removed = array_diff( $base, $new );
			$out = array_values( array_diff( $cur, $removed ) );
			if ( $on !== $ob ) {   /* we reordered: lay our order over the common elements, keep theirs where they are */
				$i = 0; foreach ( $out as $k => $id ) { if ( in_array( $id, $common, true ) ) { $out[ $k ] = $on[ $i++ ]; } }
			}
			foreach ( $new as $pos => $id ) {   /* our insertions go after their nearest preceding sibling */
				if ( in_array( $id, $base, true ) || in_array( $id, $out, true ) ) { continue; }
				$at = 0;
				for ( $p = $pos - 1; $p >= 0; $p-- ) { $k = array_search( $new[ $p ], $out, true ); if ( $k !== false ) { $at = $k + 1; break; } }
				array_splice( $out, $at, 0, [ $id ] );
			}
			if ( $out === $cur ) { $this->done++; } else { $this->todo++; }
			return $out;
		}

		/* merge of a list of items with ids (elements, global classes, variables, components) */
		public function items( $base, $new, $cur, $label ) {
			$b = array_column( $base, null, 'id' ); $n = array_column( $new, null, 'id' ); $c = array_column( $cur, null, 'id' );
			$out = [];
			foreach ( $new as $e ) {
				$id = $e['id'];
				$where = "$label, " . ( $e['settings']['_cssId'] ?? ( $e['label'] ?? ( $e['name'] ?? '' ) ) ) . " ($id)";
				if ( ! isset( $b[ $id ] ) ) {
					if ( ! isset( $c[ $id ] ) ) { $out[ $id ] = $e; $this->todo++; }
					elseif ( self::same_tree( $c[ $id ], $e ) ) { $out[ $id ] = $c[ $id ]; $this->done++; }
					else { $this->stop[] = "$where: an item with this id already exists on this site."; $out[ $id ] = $c[ $id ]; }
					continue;
				}
				if ( ! isset( $c[ $id ] ) ) { if ( ! self::same_tree( $b[ $id ], $e ) ) { $this->stop[] = "$where was deleted on this site but changed in the package."; } continue; }
				$m = $c[ $id ];
				$keys = array_diff( array_unique( array_merge( array_keys( $b[ $id ] ), array_keys( $e ), array_keys( $c[ $id ] ) ) ), [ 'id', 'settings', 'children' ] );
				foreach ( $keys as $k ) {
					$was = $b[ $id ][ $k ] ?? null; $to = $e[ $k ] ?? null; $now = $c[ $id ][ $k ] ?? null;
					if ( self::same_tree( $was, $to ) ) { continue; }
					if ( self::same_tree( $now, $to ) ) { $this->done++; continue; }
					if ( ! self::same_tree( $now, $was ) && ! in_array( $k, self::VOLATILE, true ) ) { $this->stop[] = "$where: its $k was changed on this site."; continue; }
					$this->todo++;
					if ( $to === null ) { unset( $m[ $k ] ); } else { $m[ $k ] = $to; }
				}
				if ( array_key_exists( 'children', $e ) || array_key_exists( 'children', $b[ $id ] ) ) {
					$m['children'] = $this->children( (array) ( $b[ $id ]['children'] ?? [] ), (array) ( $e['children'] ?? [] ), (array) ( $c[ $id ]['children'] ?? [] ), $where );
				}
				if ( isset( $e['settings'] ) || isset( $b[ $id ]['settings'] ) ) {
					$m['settings'] = $this->settings( $b[ $id ]['settings'] ?? [], $e['settings'] ?? [], $c[ $id ]['settings'] ?? [], $where );
				}
				$out[ $id ] = $m;
			}
			foreach ( $base as $e ) {
				if ( isset( $n[ $e['id'] ] ) ) { continue; }
				if ( ! isset( $c[ $e['id'] ] ) ) { $this->done++; continue; }
				if ( self::same_tree( $c[ $e['id'] ], $e ) ) { $this->todo++; continue; }
				$this->stop[] = "$label, " . ( $e['label'] ?? ( $e['name'] ?? '' ) ) . " ({$e['id']}) is being removed but was edited on this site.";
				$out[ $e['id'] ] = $c[ $e['id'] ];
			}
			foreach ( $cur as $e ) { if ( ! isset( $b[ $e['id'] ] ) && ! isset( $n[ $e['id'] ] ) ) { $out[ $e['id'] ] = $e; } }
			/* Elements: Bricks renders top-level elements in the order of the flat array. Merge that order like a children
			   list, so a section added on this site keeps its place instead of moving to the end of the page. */
			if ( $out && array_key_exists( 'parent', reset( $out ) ) ) {
				$roots = fn( $list ) => array_values( array_map( fn( $e ) => (string) $e['id'], array_filter( (array) $list, fn( $e ) => empty( $e['parent'] ) ) ) );
				$rb = $roots( $base ); $rn = $roots( $new ); $rc = $roots( $cur );
				$t0 = $this->todo; $d0 = $this->done;
				$order = $this->children( $rb, $rn, $rc, "$label, top level" );
				$this->todo = $t0; $this->done = $d0;   /* additions and removals are counted above; count a pure reorder only */
				$common = array_values( array_intersect( $rb, $rn, $rc ) );
				$in = fn( $list ) => array_values( array_intersect( $list, $common ) );
				if ( $in( $rn ) !== $in( $rb ) ) { if ( $in( $rc ) === $in( $rn ) ) { $this->done++; } else { $this->todo++; } }
				$sorted = []; $left = $out;
				$walk = function ( $id ) use ( &$walk, &$sorted, &$left ) {
					if ( ! array_key_exists( $id, $left ) ) { return; }
					$sorted[ $id ] = $left[ $id ]; unset( $left[ $id ] );
					foreach ( (array) ( $sorted[ $id ]['children'] ?? [] ) as $c ) { $walk( $c ); }
				};
				foreach ( $order as $id ) { $walk( $id ); }
				$out = $sorted + $left;
			}
			return array_values( $out );
		}

		public function value( $base, $new, $cur, $label ) {
			if ( self::is_list( $new ) || self::is_list( $base ) ) { return $this->items( (array) $base, (array) $new, (array) $cur, $label ); }
			if ( is_array( $new ) || is_array( $base ) ) { return $this->settings( $base, $new, $cur, $label ); }
			if ( self::same( $base, $new ) ) { return $cur; }
			if ( self::same( $cur, $new ) ) { $this->done++; return $cur; }
			if ( ! self::same( $cur, $base ) ) { $this->stop[] = "$label was changed on this site."; return $cur; }
			$this->todo++;
			return $new;
		}

		/* structural problems in $after that $before did not have (orphans already on the site are tolerated) */
		public static function tree_problems( array $els ) {
			$p = []; $by = [];
			foreach ( $els as $e ) { $by[ (string) $e['id'] ] = $e; }
			foreach ( $by as $id => $e ) {
				foreach ( $e['children'] ?? [] as $ch ) {
					$ch = (string) $ch;
					if ( ! isset( $by[ $ch ] ) ) { $p[] = "element $id lists a missing child $ch"; }
					elseif ( (string) ( $by[ $ch ]['parent'] ?? '' ) !== (string) $id ) { $p[] = "element $ch is listed under $id but has another parent"; }
				}
			}
			return $p;
		}
		public static function new_tree_problems( $before, $after ) {
			return array_values( array_diff( self::tree_problems( (array) $after ), self::tree_problems( (array) $before ) ) );
		}

		/* readable change lines for the plan screen */
		public static function diff( $a, $b, $max = 40 ) {
			$out = [];
			if ( self::is_list( $a ) || self::is_list( $b ) ) {
				$A = array_column( (array) $a, null, 'id' ); $B = array_column( (array) $b, null, 'id' );
				$nm = fn( $x ) => ( $x['name'] ?? '' ) . ' ' . $x['id'] . ( ! empty( $x['settings']['_cssId'] ) ? ' #' . $x['settings']['_cssId'] : '' ) . ( ! empty( $x['label'] ) ? ' [' . $x['label'] . ']' : '' );
				foreach ( array_diff_key( $B, $A ) as $x ) { $out[] = '+ ' . $nm( $x ); }
				foreach ( array_diff_key( $A, $B ) as $x ) { $out[] = '- ' . $nm( $x ); }
				foreach ( array_intersect_key( $B, $A ) as $id => $x ) {
					$o = $A[ $id ];
					if ( ( $o['children'] ?? null ) !== ( $x['children'] ?? null ) ) { $out[] = '~ ' . $nm( $x ) . ' children'; }
					foreach ( self::diff_flat( $o['settings'] ?? [], $x['settings'] ?? [] ) as $l ) { $out[] = '~ ' . $nm( $x ) . ' ' . $l; }
					/* the rest of the envelope (custom selectors, label, themeStyles, component instance values) */
					foreach ( array_diff( array_unique( array_merge( array_keys( $o ), array_keys( $x ) ) ), [ 'id', 'parent', 'children', 'settings' ] ) as $k ) {
						foreach ( self::diff_flat( $o[ $k ] ?? null, $x[ $k ] ?? null ) as $l ) { $out[] = '~ ' . $nm( $x ) . " $k" . ( strpos( $l, ': ' ) === 0 ? '' : '.' ) . $l; }
					}
				}
			} else {
				$out = self::diff_flat( $a, $b );
			}
			return count( $out ) > $max ? array_merge( array_slice( $out, 0, $max ), [ '… and ' . ( count( $out ) - $max ) . ' more' ] ) : $out;
		}
		private static function diff_flat( $a, $b ) {
			$fa = self::flat( is_array( $a ) ? $a : [ '' => $a ] ); $fb = self::flat( is_array( $b ) ? $b : [ '' => $b ] ); $out = [];
			foreach ( $fa + $fb as $k => $x ) {
				$ha = array_key_exists( $k, $fa ); $hb = array_key_exists( $k, $fb );
				if ( $ha && $hb && self::same( $fa[ $k ], $fb[ $k ] ) ) { continue; }
				if ( ( $ha && $fa[ $k ] === [] && ! $hb ) || ( $hb && $fb[ $k ] === [] && ! $ha ) ) { continue; }
				$out[] = str_replace( "\x1f", '.', (string) $k ) . ': ' . ( $ha ? self::show( $fa[ $k ] ) : '(none)' ) . ' → ' . ( $hb ? self::show( $fb[ $k ] ) : '(removed)' );
			}
			return $out;
		}
	}
}
