<?php
/**
 * Output: when the site has no SEO plugin, Seodozo prints the title and
 * description itself. When one is running, this file does nothing and that
 * plugin prints the values Seodozo wrote into its fields.
 *
 * @package Seodozo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Front-end output.
 */
class Seodozo_Output {

	/**
	 * Hook in, only when Seodozo is the one keeping the values.
	 */
	public static function boot() {
		if ( is_admin() ) {
			return;
		}
		$id = Seodozo_Adapters::current()->id();
		// Rank Math and Yoast print the Google tag from their own settings, which is where Seodozo saves it for them.
		if ( 'rank-math' !== $id && 'yoast' !== $id ) {
			add_action( 'wp_head', array( __CLASS__, 'verify' ), 1 );
		}
		if ( 'native' !== $id ) {
			return;
		}
		add_filter( 'pre_get_document_title', array( __CLASS__, 'title' ), 20 );
		add_action( 'wp_head', array( __CLASS__, 'description' ), 1 );
		add_action( 'wp_head', array( __CLASS__, 'social' ), 2 );
	}

	/**
	 * Print the tag that proves the site to Google Search Console.
	 */
	public static function verify() {
		$code = Seodozo_Checks::verify_code();
		if ( '' !== $code && ( is_front_page() || is_home() ) ) {
			echo '<meta name="google-site-verification" content="' . esc_attr( $code ) . '" />' . "\n";
		}
	}

	/**
	 * Print what Facebook, WhatsApp, LinkedIn and X read when a page is shared:
	 * its title, its description and a picture.
	 */
	public static function social() {
		/**
		 * Whether Seodozo prints the sharing tags. Switch off if another plugin prints them.
		 *
		 * @param bool $on Whether to print.
		 */
		if ( ! apply_filters( 'seodozo_social_tags', true ) ) {
			return;
		}
		$post_id = self::current_id();
		$front   = is_front_page();
		if ( ! $post_id && ! $front ) {
			return;
		}
		$site  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$title = $post_id ? get_post_meta( $post_id, '_seodozo_title', true ) : '';
		$title = is_scalar( $title ) ? trim( wp_strip_all_tags( (string) $title, true ) ) : '';
		if ( '' === $title ) {
			$title = $post_id ? wp_specialchars_decode( get_the_title( $post_id ), ENT_QUOTES ) : $site;
		}
		$desc = $post_id ? get_post_meta( $post_id, '_seodozo_desc', true ) : '';
		$desc = is_scalar( $desc ) ? trim( wp_strip_all_tags( (string) $desc, true ) ) : '';
		if ( '' === $desc && $front ) {
			$desc = wp_specialchars_decode( get_bloginfo( 'description' ), ENT_QUOTES );
		}
		$url   = $post_id ? get_permalink( $post_id ) : home_url( '/' );
		$image = $post_id && ! post_password_required( $post_id ) ? get_the_post_thumbnail_url( $post_id, 'full' ) : '';
		if ( ! $image ) {
			$image = Seodozo_Checks::share_image();
		}
		$tags = array(
			'og:type'      => $post_id && 'post' === get_post_type( $post_id ) ? 'article' : 'website',
			'og:site_name' => $site,
			'og:title'     => $title,
			'og:url'       => $url,
		);
		if ( '' !== $desc ) {
			$tags['og:description'] = $desc;
		}
		if ( $image ) {
			$tags['og:image'] = $image;
		}
		foreach ( $tags as $property => $content ) {
			echo '<meta property="' . esc_attr( $property ) . '" content="' . esc_attr( $content ) . '" />' . "\n";
		}
		echo '<meta name="twitter:card" content="' . esc_attr( $image ? 'summary_large_image' : 'summary' ) . '" />' . "\n";
	}

	/**
	 * The page being shown, when it is a single page or the posts page.
	 *
	 * @return int
	 */
	private static function current_id() {
		if ( is_singular() ) {
			return (int) get_queried_object_id();
		}
		if ( is_home() && ! is_front_page() ) {
			return (int) get_option( 'page_for_posts' );
		}
		return 0;
	}

	/**
	 * Use the stored title when there is one.
	 *
	 * @param string $title Title so far.
	 * @return string
	 */
	public static function title( $title ) {
		$post_id = self::current_id();
		if ( ! $post_id ) {
			return $title;
		}
		$custom = get_post_meta( $post_id, '_seodozo_title', true );
		$custom = is_scalar( $custom ) ? trim( wp_strip_all_tags( (string) $custom, true ) ) : '';
		// WordPress prints this value as it is, so it is made safe here.
		return '' !== $custom ? esc_html( $custom ) : $title;
	}

	/**
	 * Print the description.
	 */
	public static function description() {
		$post_id = self::current_id();
		if ( ! $post_id ) {
			return;
		}
		$desc = get_post_meta( $post_id, '_seodozo_desc', true );
		$desc = is_scalar( $desc ) ? trim( wp_strip_all_tags( (string) $desc, true ) ) : '';
		if ( '' === $desc ) {
			return;
		}
		echo '<meta name="description" content="' . esc_attr( $desc ) . '" />' . "\n";
	}
}
