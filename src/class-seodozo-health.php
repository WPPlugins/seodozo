<?php
/**
 * Dozo Health: the figure in the bar at the top of the screen.
 *
 * One percentage that says how well the site is looked after, and a count
 * the moment a new page has nothing written for Google.
 *
 * @package Seodozo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Dozo Health.
 */
class Seodozo_Health {

	const CACHE = 'seodozo_health';
	const TALLY = 'seodozo_checks_tally';
	const DAILY = 'seodozo_daily';

	/**
	 * Hook in.
	 */
	public static function boot() {
		add_action( 'admin_bar_menu', array( __CLASS__, 'bar' ), 90 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'style' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'style' ) );

		// Anything that can change the count makes the figure be worked out again.
		add_action( 'transition_post_status', array( __CLASS__, 'on_status' ), 10, 2 );
		add_action( 'deleted_post', array( __CLASS__, 'forget' ) );
		add_action( 'added_post_meta', array( __CLASS__, 'on_meta' ), 10, 3 );
		add_action( 'updated_post_meta', array( __CLASS__, 'on_meta' ), 10, 3 );
		add_action( 'deleted_post_meta', array( __CLASS__, 'on_meta' ), 10, 3 );
		add_action( 'update_option_blog_public', array( __CLASS__, 'forget' ) );
		add_action( 'seodozo_page_changed', array( __CLASS__, 'forget' ) );

		// Once a day Housekeeping is run quietly, so the figure stays true while nobody is looking.
		add_action( self::DAILY, array( __CLASS__, 'daily' ) );
		add_action( self::DAILY . '_first', array( __CLASS__, 'daily' ) );
		if ( ! wp_next_scheduled( self::DAILY ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::DAILY );
		}
	}

	/**
	 * The plugin is being switched off: stop the daily look.
	 */
	public static function stop() {
		wp_clear_scheduled_hook( self::DAILY );
		wp_clear_scheduled_hook( self::DAILY . '_first' );
		delete_transient( 'seodozo_health' );
	}

	/**
	 * Forget the worked-out figure.
	 */
	public static function forget() {
		delete_transient( self::CACHE );
	}

	/**
	 * A page was published, or stopped being published.
	 *
	 * @param string $new_status New status.
	 * @param string $old_status Old status.
	 */
	public static function on_status( $new_status, $old_status ) {
		if ( $new_status !== $old_status && ( 'publish' === $new_status || 'publish' === $old_status ) ) {
			self::forget();
		}
	}

	/**
	 * A page's wording changed, here or in the SEO plugin's own box.
	 *
	 * @param int|array $meta_id Meta ID.
	 * @param int       $post_id Post.
	 * @param string    $key     Meta key.
	 */
	public static function on_meta( $meta_id, $post_id, $key ) {
		$watched = array( '_seodozo_desc', 'rank_math_description', 'rank_math_robots', '_yoast_wpseo_metadesc', '_yoast_wpseo_meta-robots-noindex', '_seopress_titles_desc', '_seopress_robots_index', '_genesis_description', '_genesis_noindex', '_aioseo_description', Seodozo_Scanner::LEFT_OUT, Seodozo_Scanner::KEEP );
		if ( in_array( $key, $watched, true ) ) {
			self::forget();
		}
	}

	/**
	 * Keep the result of a Housekeeping run: how many checks, how many in order.
	 *
	 * @param array $rows Rows from Seodozo_Checks::all().
	 */
	public static function tally( $rows ) {
		$good = 0;
		$bad  = 0;
		foreach ( $rows as $row ) {
			if ( 'good' === $row['state'] ) {
				++$good;
			} elseif ( 'bad' === $row['state'] ) {
				++$bad;
			}
		}
		update_option(
			self::TALLY,
			array(
				'good'  => $good,
				'bad'   => $bad,
				'total' => count( $rows ),
				'time'  => time(),
			),
			false
		);
		self::forget();
	}

	/**
	 * The daily look.
	 */
	public static function daily() {
		Seodozo_Checks::all();
	}

	/**
	 * Where the site stands.
	 *
	 * The figure is half pages and half Housekeeping: a site with every page written
	 * but half its Housekeeping undone is not a healthy site, and neither is the reverse.
	 * It reads 100% only when nothing at all needs the owner.
	 *
	 * @return array pct, state, need, open, total, covered, checks_good, checks_total, hidden.
	 */
	public static function get() {
		$hit = get_transient( self::CACHE );
		if ( is_array( $hit ) && isset( $hit['pct'], $hit['open'] ) ) {
			return $hit;
		}
		Seodozo_Scanner::forget();
		$summary = Seodozo_Scanner::summary();
		$tally   = get_option( self::TALLY, array() );
		if ( ! is_array( $tally ) || empty( $tally['total'] ) ) {
			// Housekeeping has never been opened on this site: count the instant checks now,
			// and book the full look for the next minute.
			$tally = array(
				'good'  => 0,
				'bad'   => 0,
				'total' => 0,
			);
			foreach ( Seodozo_Checks::all( false ) as $row ) {
				++$tally['total'];
				if ( 'good' === $row['state'] ) {
					++$tally['good'];
				} elseif ( 'bad' === $row['state'] ) {
					++$tally['bad'];
				}
			}
			if ( ! wp_next_scheduled( self::DAILY . '_first' ) ) {
				wp_schedule_single_event( time() + 30, self::DAILY . '_first' );
			}
		}
		$pages  = (int) $summary['pct'];
		$house  = $tally['total'] ? 100 * (int) $tally['good'] / (int) $tally['total'] : 100;
		$need   = count( $summary['need'] );
		$open   = max( 0, (int) $tally['total'] - (int) $tally['good'] );
		$hidden = '0' === (string) get_option( 'blog_public' );
		$pct    = (int) floor( 0.5 * $pages + 0.5 * $house );
		// Anything still to do keeps it off the top.
		if ( $pct >= 100 && ( $need > 0 || $open > 0 || $hidden ) ) {
			$pct = 99;
		}

		$state = 'green';
		if ( $hidden || $pct < 50 || ! empty( $tally['bad'] ) ) {
			$state = 'red';
		} elseif ( $need > 0 || $open > 0 ) {
			$state = 'orange';
		}
		$out = array(
			'pct'          => max( 0, min( 100, $pct ) ),
			'state'        => $state,
			'need'         => $need,
			'open'         => $open,
			'total'        => (int) $summary['total'],
			'covered'      => (int) $summary['covered'],
			'checks_good'  => (int) $tally['good'],
			'checks_total' => (int) $tally['total'],
			'hidden'       => $hidden,
		);
		set_transient( self::CACHE, $out, 10 * MINUTE_IN_SECONDS );
		return $out;
	}

	/**
	 * A small rev counter: the needle sits at the figure.
	 *
	 * @param int $pct 0 to 100.
	 * @return string Markup, already safe to print.
	 */
	private static function meter( $pct ) {
		$angle = -110 + 220 * $pct / 100;
		return '<svg class="sdz-meter" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10" fill="none" stroke="#fff" stroke-width="2.4"/><g class="sdz-needle" transform="rotate(' . esc_attr( round( $angle, 1 ) ) . ' 12 12)"><path d="M12 12V4.5" stroke="#FBBF24" stroke-width="2.8" stroke-linecap="round"/></g><circle cx="12" cy="12" r="2.2" fill="#FBBF24"/></svg>';
	}

	/**
	 * What the bar shows, as plain values. The bar is drawn from this when a page loads,
	 * and the Seodozo screen uses the same values to bring the bar up to date without a reload.
	 *
	 * @return array pct, state, count, angle, say, lines (id, text, href, dot).
	 */
	public static function view() {
		$h    = self::get();
		$home = admin_url( 'admin.php?page=' . Seodozo_Admin::SLUG );

		if ( $h['hidden'] ) {
			$say = __( 'Your site is hidden from Google', 'seodozo' );
		} elseif ( $h['need'] > 0 ) {
			/* translators: %s: number of pages. */
			$say = sprintf( _n( '%s page has nothing written for Google', '%s pages have nothing written for Google', $h['need'], 'seodozo' ), number_format_i18n( $h['need'] ) );
		} elseif ( $h['open'] > 0 ) {
			/* translators: %s: number of things. */
			$say = sprintf( _n( '%s thing in Housekeeping needs you', '%s things in Housekeeping need you', $h['open'], 'seodozo' ), number_format_i18n( $h['open'] ) );
		} else {
			$say = __( 'Seodozo is looking after this site', 'seodozo' );
		}

		$lines = array();
		if ( $h['hidden'] ) {
			$lines[] = array( 'hidden', __( 'Your site is hidden from Google. Fix this first', 'seodozo' ), $home . '#housekeeping', 'red' );
		}
		if ( $h['need'] > 0 ) {
			/* translators: %s: number of pages. */
			$lines[] = array( 'need', sprintf( _n( '%s new page needs wording. Write it now', '%s pages need wording. Write them now', $h['need'], 'seodozo' ), number_format_i18n( $h['need'] ) ), $home, 'orange' );
		}
		/* translators: 1: pages written, 2: all pages. */
		$lines[] = array( 'pages', sprintf( __( 'Pages written for Google: %1$s of %2$s', 'seodozo' ), number_format_i18n( $h['covered'] ), number_format_i18n( $h['total'] ) ), $home, $h['need'] > 0 ? 'orange' : 'green' );
		/* translators: 1: checks in order, 2: all checks. */
		$lines[] = array( 'house', sprintf( __( 'Housekeeping: %1$s of %2$s in order', 'seodozo' ), number_format_i18n( $h['checks_good'] ), number_format_i18n( $h['checks_total'] ) ), $home . '#housekeeping', $h['open'] > 0 ? 'orange' : 'green' );
		$lines[] = array( 'open', __( 'Open Seodozo', 'seodozo' ), $home, '' );

		$out = array();
		foreach ( $lines as $line ) {
			$out[] = array(
				'id'   => $line[0],
				'text' => $line[1],
				'href' => $line[2],
				'dot'  => $line[3],
			);
		}
		return array(
			'pct'   => $h['pct'],
			'state' => $h['state'],
			// Everything that needs the owner: pages with nothing written, and Housekeeping still to do.
			'count' => $h['need'] + $h['open'],
			'angle' => round( -110 + 220 * $h['pct'] / 100, 1 ),
			/* translators: 1: percentage, 2: what needs attention. */
			'tip'   => sprintf( __( 'Dozo Health %1$s%%. %2$s.', 'seodozo' ), $h['pct'], $say ),
			'lines' => $out,
		);
	}

	/**
	 * Add Dozo Health to the bar at the top of the screen.
	 *
	 * @param WP_Admin_Bar $bar The bar.
	 */
	public static function bar( $bar ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$v = self::view();

		$title  = '<span class="sdz-pill sdz-pill--' . esc_attr( $v['state'] ) . '">' . self::meter( $v['pct'] );
		$title .= '<span class="sdz-pill__name">' . esc_html__( 'Dozo Health', 'seodozo' ) . '</span>';
		$title .= '<span class="sdz-pill__pct">' . esc_html( $v['pct'] ) . '%</span>';
		$title .= '<span class="sdz-pill__count"' . ( $v['count'] > 0 ? '' : ' hidden' ) . '>' . esc_html( number_format_i18n( $v['count'] ) ) . '</span>';
		$title .= '</span>';

		$bar->add_node(
			array(
				'id'    => 'seodozo-health',
				'title' => $title,
				'href'  => admin_url( 'admin.php?page=' . Seodozo_Admin::SLUG ),
				'meta'  => array( 'title' => $v['tip'] ),
			)
		);
		foreach ( $v['lines'] as $line ) {
			$bar->add_node(
				array(
					'parent' => 'seodozo-health',
					'id'     => 'seodozo-health-' . $line['id'],
					'title'  => '<span class="sdz-dot' . ( '' !== $line['dot'] ? ' sdz-dot--' . esc_attr( $line['dot'] ) : '' ) . '"></span>' . esc_html( $line['text'] ),
					'href'   => $line['href'],
				)
			);
		}
	}

	/**
	 * The look of the pill, wherever the bar is shown.
	 */
	public static function style() {
		if ( ! is_admin_bar_showing() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$css = '#wpadminbar #wp-admin-bar-seodozo-health>.ab-item{display:flex;align-items:center;padding:0 8px}'
			. '#wpadminbar .sdz-pill{display:inline-flex;align-items:center;gap:6px;height:22px;padding:0 9px 0 6px;border-radius:999px;color:#fff;font-weight:600;font-size:12.5px;line-height:22px}'
			. '#wpadminbar .sdz-pill--green{background:#15803D}#wpadminbar .sdz-pill--orange{background:#C2410C}#wpadminbar .sdz-pill--red{background:#B91C1C}'
			. '#wpadminbar .sdz-meter{display:block;flex:0 0 18px}'
			. '#wpadminbar .sdz-pill__pct{font-weight:800}'
			. '#wpadminbar .sdz-pill__count[hidden]{display:none}#wpadminbar .sdz-pill__count{min-width:18px;height:18px;margin-left:2px;padding:0 5px;border-radius:999px;background:#fff;color:#0B1F4B;font-weight:800;font-size:11.5px;line-height:18px;text-align:center;box-sizing:border-box}'
			. '#wpadminbar #wp-admin-bar-seodozo-health .ab-submenu .ab-item{color:#fff}'
			. '#wpadminbar .sdz-dot{display:inline-block;width:9px;height:9px;margin-right:8px;border-radius:50%;background:#8c8f94}'
			. '#wpadminbar .sdz-dot--green{background:#22c55e}#wpadminbar .sdz-dot--orange{background:#fb923c}#wpadminbar .sdz-dot--red{background:#f87171}'
			. '@media screen and (max-width:782px){#wpadminbar #wp-admin-bar-seodozo-health{display:block}#wpadminbar #wp-admin-bar-seodozo-health>.ab-item{height:46px;padding:0 6px}#wpadminbar .sdz-pill__name{display:none}}';
		wp_add_inline_style( 'admin-bar', $css );
	}
}
