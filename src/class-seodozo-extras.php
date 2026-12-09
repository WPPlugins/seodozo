<?php
/**
 * The rest of what a site needs from an SEO plugin, kept as plain as the rest of Seodozo:
 * hiding a page from Google, keeping date and author archives out of Google, a description
 * on category pages, sending an old address to a new one, a log of addresses that led
 * nowhere, and llms.txt, the file that tells AI assistants what a site is about.
 *
 * Everything here that the owner switched on keeps working in every edition, so a site is
 * never broken by a plan ending. Switching things on and off is done from Seodozo Pro.
 *
 * @package Seodozo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pages hidden from Google, archives, redirects, broken addresses and llms.txt.
 */
class Seodozo_Extras {

	const HIDE      = '_seodozo_hide';
	const ARCHIVES  = 'seodozo_archives';
	const REDIRECTS = 'seodozo_redirects';
	const MISSES    = 'seodozo_404';
	const LLMS      = 'seodozo_llms';
	const LLMS_RULE = 'seodozo_llms_rule';

	/**
	 * Hook in.
	 */
	public static function boot() {
		// An old address sent to a new one, and the log of addresses that led nowhere, work beside any SEO plugin.
		add_action( 'template_redirect', array( __CLASS__, 'redirect' ), 1 );
		add_action( 'template_redirect', array( __CLASS__, 'missed' ), 99 );
		// llms.txt is never a file on the server. WordPress answers for its address, so every site of a network gives out its own.
		self::llms_rule(); // this runs as WordPress starts up, which is when address rules are given
		add_filter( 'query_vars', array( __CLASS__, 'llms_var' ) );
		add_action( 'template_redirect', array( __CLASS__, 'llms' ), 0 );
		if ( self::llms_on() ) {
			// Kept in step with the site: what it says is put together afresh after a page is saved or removed.
			add_action( 'save_post', array( __CLASS__, 'llms_stale' ) );
			add_action( 'deleted_post', array( __CLASS__, 'llms_stale' ) );
		}

		// The rest is only done when Seodozo is the one looking after the site's SEO.
		if ( 'native' !== Seodozo_Adapters::current()->id() ) {
			return;
		}
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ), 20 );
		add_filter( 'wp_sitemaps_posts_query_args', array( __CLASS__, 'sitemap_posts' ) );
		add_filter( 'wp_sitemaps_add_provider', array( __CLASS__, 'sitemap_provider' ), 10, 2 );
		add_action( 'wp_head', array( __CLASS__, 'term_description' ), 1 );
	}

	/* ---------- hiding from Google ---------- */

	/**
	 * Whether Seodozo is the one that can hide a page: it is, when no SEO plugin is running.
	 *
	 * @return bool
	 */
	public static function can_hide() {
		return 'native' === Seodozo_Adapters::current()->id();
	}

	/**
	 * Whether date and author archives are being kept out of Google.
	 *
	 * @return bool
	 */
	public static function archives_off() {
		return '1' === (string) get_option( self::ARCHIVES, '' );
	}

	/**
	 * Whether every published post is by the same person, which makes the author page a copy of the blog.
	 *
	 * @return bool
	 */
	public static function one_author() {
		$n = get_transient( 'seodozo_authors' );
		if ( false === $n ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One count, kept for a day.
			$n = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT post_author) FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish'" );
			set_transient( 'seodozo_authors', $n, DAY_IN_SECONDS );
		}
		return (int) $n <= 1;
	}

	/**
	 * Tell search engines not to list a page the owner hid, or a date or author archive.
	 *
	 * @param array $robots What WordPress is about to say.
	 * @return array
	 */
	public static function robots( $robots ) {
		$hide = false;
		if ( is_singular() ) {
			$hide = '1' === (string) get_post_meta( get_queried_object_id(), self::HIDE, true );
		} elseif ( self::archives_off() && ( is_date() || ( is_author() && self::one_author() ) ) ) {
			$hide = true;
		}
		if ( $hide && is_array( $robots ) ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
			unset( $robots['index'], $robots['nofollow'] );
		}
		return $robots;
	}

	/**
	 * Leave hidden pages out of the sitemap WordPress makes.
	 *
	 * @param array $args The query for one sitemap page.
	 * @return array
	 */
	public static function sitemap_posts( $args ) {
		$args                 = is_array( $args ) ? $args : array();
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Only runs when a sitemap page is built.
		$args['meta_query']   = isset( $args['meta_query'] ) && is_array( $args['meta_query'] ) ? $args['meta_query'] : array();
		$args['meta_query'][] = array(
			'relation' => 'OR',
			array(
				'key'     => self::HIDE,
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => self::HIDE,
				'value'   => '1',
				'compare' => '!=',
			),
		);
		return $args;
	}

	/**
	 * Leave the list of authors out of the sitemap when author pages are kept out of Google.
	 *
	 * @param mixed  $provider The sitemap provider.
	 * @param string $name     Its name.
	 * @return mixed
	 */
	public static function sitemap_provider( $provider, $name ) {
		if ( 'users' === $name && self::archives_off() && self::one_author() ) {
			return false;
		}
		return $provider;
	}

	/**
	 * Hide a page from Google, or show it again.
	 *
	 * @param int  $post_id Page.
	 * @param bool $hide    Hide or show.
	 */
	public static function set_hidden( $post_id, $hide ) {
		if ( $hide ) {
			update_post_meta( $post_id, self::HIDE, '1' );
		} else {
			delete_post_meta( $post_id, self::HIDE );
		}
		Seodozo_Scanner::forget();
		self::llms_refresh();
	}

	/* ---------- category pages ---------- */

	/**
	 * Print a category's or tag's own description as the description Google shows for its page.
	 */
	public static function term_description() {
		if ( ! is_category() && ! is_tag() && ! is_tax() ) {
			return;
		}
		$term = get_queried_object();
		$text = $term instanceof WP_Term ? trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $term->description, true ) ) ) : '';
		if ( '' === $text ) {
			return;
		}
		if ( mb_strlen( $text ) > 170 ) {
			$text = rtrim( mb_substr( $text, 0, 167 ) ) . '…';
		}
		echo '<meta name="description" content="' . esc_attr( $text ) . '" />' . "\n";
	}

	/**
	 * Categories with posts in them, and how many of those have no description.
	 *
	 * @return array total, bare, names of the first few without one.
	 */
	public static function categories() {
		$terms = get_terms(
			array(
				'taxonomy'   => 'category',
				'hide_empty' => true,
			)
		);
		$out   = array(
			'total' => 0,
			'bare'  => 0,
			'names' => array(),
		);
		if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
			return $out;
		}
		foreach ( $terms as $term ) {
			++$out['total'];
			if ( '' === trim( wp_strip_all_tags( (string) $term->description, true ) ) ) {
				++$out['bare'];
				if ( count( $out['names'] ) < 5 ) {
					$out['names'][] = wp_specialchars_decode( $term->name, ENT_QUOTES );
				}
			}
		}
		return $out;
	}

	/* ---------- an old address sent to a new one ---------- */

	/**
	 * An address as it is compared: its path only, lower case, no slash at the end.
	 *
	 * @param string $url An address or a path.
	 * @return string '' when there is nothing usable.
	 */
	public static function path( $url ) {
		$url  = trim( (string) $url );
		$path = (string) wp_parse_url( '/' === substr( $url, 0, 1 ) ? 'http://x' . $url : $url, PHP_URL_PATH );
		$path = '/' . trim( strtolower( rawurldecode( $path ) ), '/' );
		$path = preg_replace( '#[\x00-\x1f<>"\'\s]+#', '', $path );
		return '/' === $path || strlen( $path ) > 300 ? '' : $path;
	}

	/**
	 * The address being asked for right now, as a path.
	 *
	 * @return string
	 */
	private static function path_now() {
		return isset( $_SERVER['REQUEST_URI'] ) ? self::path( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) ) : '';
	}

	/**
	 * Every old address and where it goes.
	 *
	 * @return array path => array( to, at ).
	 */
	public static function redirects() {
		$list = get_option( self::REDIRECTS, array() );
		return is_array( $list ) ? $list : array();
	}

	/**
	 * Send an old address to its new one.
	 */
	public static function redirect() {
		$list = self::redirects();
		if ( ! $list ) {
			return;
		}
		$path = self::path_now();
		if ( '' === $path || empty( $list[ $path ]['to'] ) ) {
			return;
		}
		$to = (string) $list[ $path ]['to'];
		if ( self::path( $to ) === $path ) {
			return;
		}
		if ( wp_safe_redirect( $to, 301, 'Seodozo' ) ) {
			exit;
		}
	}

	/**
	 * Add an old address and where it goes.
	 *
	 * @param string $from The old address.
	 * @param string $to   The new address, on this site.
	 * @return true|WP_Error
	 */
	public static function add_redirect( $from, $to ) {
		$path = self::path( $from );
		if ( '' === $path ) {
			return new WP_Error( 'seodozo_moved', __( 'Type the old address, for example /old-page. The front page itself cannot be sent elsewhere.', 'seodozo' ) );
		}
		$to = trim( (string) $to );
		if ( '/' === substr( $to, 0, 1 ) ) {
			$to = home_url( $to );
		}
		$to = esc_url_raw( $to );
		if ( '' === $to || wp_validate_redirect( $to, '' ) !== $to ) {
			return new WP_Error( 'seodozo_moved', __( 'The new address has to be a page on this site.', 'seodozo' ) );
		}
		if ( self::path( $to ) === $path ) {
			return new WP_Error( 'seodozo_moved', __( 'Those are the same address.', 'seodozo' ) );
		}
		$list = self::redirects();
		// One hop only: an address that is itself sent elsewhere cannot be a destination.
		if ( isset( $list[ self::path( $to ) ] ) ) {
			return new WP_Error( 'seodozo_moved', __( 'That new address is already being sent somewhere else. Choose the page visitors should end up on.', 'seodozo' ) );
		}
		if ( ! isset( $list[ $path ] ) && count( $list ) >= 300 ) {
			return new WP_Error( 'seodozo_moved', __( 'That is 300 addresses, which is as many as Seodozo keeps. Remove one you no longer need first.', 'seodozo' ) );
		}
		$list[ $path ] = array(
			'to' => $to,
			'at' => time(),
		);
		update_option( self::REDIRECTS, $list, true );
		// It no longer leads nowhere.
		$misses = self::misses();
		if ( isset( $misses[ $path ] ) ) {
			unset( $misses[ $path ] );
			update_option( self::MISSES, $misses, false );
		}
		return true;
	}

	/**
	 * Stop sending an old address anywhere.
	 *
	 * @param string $from The old address.
	 */
	public static function remove_redirect( $from ) {
		$list = self::redirects();
		$path = self::path( $from );
		if ( isset( $list[ $path ] ) ) {
			unset( $list[ $path ] );
			update_option( self::REDIRECTS, $list, true );
		}
	}

	/* ---------- addresses that led nowhere ---------- */

	/**
	 * Every address that led nowhere lately.
	 *
	 * @return array path => array( n, last ).
	 */
	public static function misses() {
		$list = get_option( self::MISSES, array() );
		return is_array( $list ) ? $list : array();
	}

	/**
	 * Note an address that led nowhere, so the owner can send it somewhere useful.
	 */
	public static function missed() {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : '';
		if ( ! is_404() || is_admin() || 'GET' !== $method ) {
			return;
		}
		$path = self::path_now();
		// Files, and the addresses robots try on every site, tell the owner nothing.
		if ( '' === $path || strlen( $path ) > 160 || preg_match( '#\.[a-z0-9]{2,5}$#', $path ) || preg_match( '#^/(wp-|\.|cgi-bin|vendor|admin|feed|xmlrpc)#', $path ) || false !== strpos( $path, '//' ) ) {
			return;
		}
		$list = self::misses();
		$n    = isset( $list[ $path ]['n'] ) ? (int) $list[ $path ]['n'] : 0;
		if ( ! $n && count( $list ) >= 100 ) {
			// Make room by dropping the one seen longest ago.
			uasort(
				$list,
				function ( $a, $b ) {
					return (int) $a['last'] - (int) $b['last'];
				}
			);
			array_shift( $list );
		}
		$list[ $path ] = array(
			'n'    => $n + 1,
			'last' => time(),
		);
		update_option( self::MISSES, $list, false );
	}

	/* ---------- llms.txt ---------- */

	/**
	 * Whether Seodozo is giving out llms.txt.
	 *
	 * @return bool
	 */
	public static function llms_on() {
		return '1' === (string) get_option( self::LLMS, '' );
	}

	/**
	 * The address rule for llms.txt, kept only while the switch is on. WordPress keeps its list of addresses,
	 * so it is asked to rebuild that list once when the switch changes, and never on an ordinary page view.
	 */
	public static function llms_rule() {
		$on = self::llms_on();
		if ( $on ) {
			add_rewrite_rule( '^llms\\.txt$', 'index.php?seodozo_llms=1', 'top' );
		}
		$want = $on ? '1' : '0';
		if ( (string) get_option( self::LLMS_RULE, '0' ) !== $want ) {
			update_option( self::LLMS_RULE, $want, true );
			flush_rewrite_rules( false );
		}
	}

	/**
	 * The name WordPress knows a request for llms.txt by.
	 *
	 * @param array $vars Names WordPress reads from an address.
	 * @return array
	 */
	public static function llms_var( $vars ) {
		$vars[] = 'seodozo_llms';
		return $vars;
	}

	/**
	 * When Seodozo is switched off on the Plugins screen: take the address rule back out.
	 */
	public static function llms_forget_rule() {
		global $wp_rewrite;
		if ( isset( $wp_rewrite->extra_rules_top['^llms\\.txt$'] ) ) {
			unset( $wp_rewrite->extra_rules_top['^llms\\.txt$'] );
		}
		delete_option( self::LLMS_RULE );
		flush_rewrite_rules( false );
	}

	/**
	 * Switch llms.txt on or off. Nothing is written to the server: the address rule follows the switch the next time WordPress starts.
	 *
	 * @param bool $on On or off.
	 */
	public static function llms_switch( $on ) {
		update_option( self::LLMS, $on ? '1' : '0', true );
		delete_transient( 'seodozo_llms_text' );
		// What Housekeeping read at that address a moment ago no longer holds.
		delete_transient( 'seodozo_f_' . md5( home_url( '/llms.txt' ) ) );
	}

	/**
	 * Something on the site changed: what llms.txt says is put together afresh the next time it is asked for.
	 */
	public static function llms_stale() {
		delete_transient( 'seodozo_llms_text' );
	}

	/**
	 * Bring llms.txt up to date.
	 */
	public static function llms_refresh() {
		delete_transient( 'seodozo_llms_text' );
	}

	/**
	 * Answer a request for llms.txt. It is known by the address rule, or, on a site whose list of addresses
	 * has not been rebuilt yet, by the address itself.
	 */
	public static function llms() {
		if ( ! self::llms_on() ) {
			return;
		}
		$asked = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
		if ( '1' !== (string) get_query_var( 'seodozo_llms' ) && (string) wp_parse_url( home_url( '/llms.txt' ), PHP_URL_PATH ) !== $asked ) {
			return;
		}
		status_header( 200 );
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Robots-Tag: noindex' );
		// Each line was made from plain text. It is escaped once more here, at the moment it is printed.
		echo esc_html( self::llms_text() );
		exit;
	}

	/**
	 * One line of plain text, safe inside the file.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function line( $text ) {
		return trim( preg_replace( '/[\s\[\]]+/', ' ', wp_strip_all_tags( wp_specialchars_decode( (string) $text, ENT_QUOTES ), true ) ) );
	}

	/**
	 * What llms.txt says: who the site is and what its main pages are about, in the owner's own wording.
	 *
	 * @return string
	 */
	public static function llms_text() {
		$kept = get_transient( 'seodozo_llms_text' );
		if ( is_string( $kept ) && '' !== $kept ) {
			return $kept;
		}
		$adapter = Seodozo_Adapters::current();
		$profile = Seodozo_Store::profile();
		$out     = '# ' . self::line( get_bloginfo( 'name' ) ) . "\n";
		$tagline = self::line( get_bloginfo( 'description' ) );
		if ( '' !== $tagline ) {
			$out .= "\n> " . $tagline . "\n";
		}
		if ( ! empty( $profile['confirmed'] ) && '' !== trim( (string) $profile['who'] ) ) {
			$out .= "\n" . self::line( $profile['who'] ) . "\n";
		}
		$groups = Seodozo_Scanner::groups();
		$front  = Seodozo_Scanner::front_id();
		$ids    = array_slice( array_merge( $groups['written'], $groups['need'] ), 0, 400 );
		$parts  = array(
			'page' => array(),
			'post' => array(),
		);
		foreach ( $ids as $id ) {
			if ( post_password_required( $id ) ) {
				continue;
			}
			$type = 'post' === get_post_type( $id ) ? 'post' : 'page';
			if ( count( $parts[ $type ] ) >= 60 ) {
				continue;
			}
			$title = self::line( get_the_title( $id ) );
			$desc  = self::line( $adapter->get_desc( $id ) );
			$line  = '- [' . ( '' !== $title ? $title : self::line( get_permalink( $id ) ) ) . '](' . esc_url_raw( get_permalink( $id ) ) . ')' . ( '' !== $desc ? ': ' . $desc : '' );
			if ( (int) $id === (int) $front ) {
				array_unshift( $parts[ $type ], $line );
			} else {
				$parts[ $type ][] = $line;
			}
		}
		if ( $parts['page'] ) {
			$out .= "\n## " . __( 'Pages', 'seodozo' ) . "\n\n" . implode( "\n", $parts['page'] ) . "\n";
		}
		if ( $parts['post'] ) {
			$out .= "\n## " . __( 'Articles', 'seodozo' ) . "\n\n" . implode( "\n", $parts['post'] ) . "\n";
		}
		set_transient( 'seodozo_llms_text', $out, 10 * MINUTE_IN_SECONDS );
		return $out;
	}
}
