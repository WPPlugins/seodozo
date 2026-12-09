<?php
/**
 * Clears the copies of pages that caching plugins keep.
 *
 * @package Seodozo
 */

defined( 'ABSPATH' ) || exit;

/**
 * A caching plugin hands visitors and search engines a stored copy of each
 * page. After Seodozo changes what a page says to Google, the stored copy is
 * out of date until it is cleared. Only the caching plugin's own documented
 * calls are used, and only when that plugin is there.
 */
class Seodozo_Cache {

	/**
	 * One page changed.
	 *
	 * @param int $post_id Post.
	 */
	public static function page( $post_id ) {
		$post_id = (int) $post_id;
		clean_post_cache( $post_id );
		if ( function_exists( 'rocket_clean_post' ) ) {
			rocket_clean_post( $post_id );
		}
		if ( function_exists( 'w3tc_flush_post' ) ) {
			w3tc_flush_post( $post_id );
		}
		if ( function_exists( 'wp_cache_post_change' ) ) {
			wp_cache_post_change( $post_id );
		}
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own documented hook.
		do_action( 'litespeed_purge_post', $post_id );
		/**
		 * Fires after Seodozo changes the wording of a page.
		 *
		 * @param int $post_id Post.
		 */
		do_action( 'seodozo_page_changed', $post_id );
	}

	/**
	 * Something on every page changed: the business card, the site title,
	 * the share picture, a switch in the SEO plugin.
	 */
	public static function site() {
		/**
		 * Whether Seodozo clears the caching plugin's stored pages after a site-wide change.
		 *
		 * @param bool $clear True to clear them.
		 */
		if ( ! apply_filters( 'seodozo_clear_site_cache', true ) ) {
			return;
		}
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}
		if ( function_exists( 'w3tc_flush_posts' ) ) {
			w3tc_flush_posts();
		}
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}
		if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
			sg_cachepress_purge_cache();
		}
		if ( function_exists( 'wpfc_clear_all_cache' ) ) {
			wpfc_clear_all_cache();
		}
		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Each is the caching plugin's own documented hook.
		do_action( 'litespeed_purge_all' );
		do_action( 'breeze_clear_all_cache' );
		// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		/**
		 * Fires after Seodozo changes something that is printed on every page.
		 */
		do_action( 'seodozo_site_changed' );
	}
}
