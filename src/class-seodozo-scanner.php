<?php

/**
 * Scanner: reads the site and works out which pages have nothing written
 * for search engines. It makes no AI calls and changes nothing.
 *
 * @package Seodozo
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Reads the site.
 */
class Seodozo_Scanner {
    /**
     * The most pages written in one round. Every page in a round is checked
     * by a person before it goes live, so a round stays a size a person can
     * check. The next round carries on where this one stopped.
     */
    const ROUND = 100;

    /**
     * Public content types, without media and without the template libraries
     * page builders register as public.
     *
     * @return array
     */
    public static function post_types() {
        $skip = array(
            'attachment',
            'elementor_library',
            'e-floating-buttons',
            'et_pb_layout',
            'fl-builder-template',
            'brizy_template',
            'oceanwp_library',
            'astra-advanced-hook',
            'ct_template',
            'bricks_template',
            'wp_block'
        );
        $types = array();
        foreach ( get_post_types( array(
            'public' => true,
        ), 'names' ) as $type ) {
            if ( !in_array( $type, $skip, true ) && is_post_type_viewable( $type ) ) {
                $types[] = $type;
            }
        }
        /**
         * Content types Seodozo reads.
         *
         * @param array $types Post type names.
         */
        return array_values( array_unique( (array) apply_filters( 'seodozo_post_types', $types ) ) );
    }

    /**
     * Pages that exist only to run a shop's basket and account screens.
     * They are not pages anyone searches for.
     *
     * @return array
     */
    private static function utility_ids() {
        $ids = array();
        if ( function_exists( 'wc_get_page_id' ) ) {
            foreach ( array('cart', 'checkout', 'myaccount') as $page ) {
                $ids[] = (int) wc_get_page_id( $page );
            }
        }
        /**
         * Pages Seodozo leaves alone.
         *
         * @param array $ids Post ids.
         */
        return array_filter( array_map( 'intval', (array) apply_filters( 'seodozo_skip_ids', $ids ) ) );
    }

    /**
     * Every published page id: the front page, then pages, then the rest,
     * newest first. Ids only, so a large site stays cheap to read.
     *
     * @return array
     */
    public static function all_ids() {
        $types = self::post_types();
        if ( empty( $types ) ) {
            return array();
        }
        $base = array(
            'post_status'            => 'publish',
            'fields'                 => 'ids',
            'has_password'           => false,
            'posts_per_page'         => -1,
            'no_found_rows'          => true,
            'update_post_term_cache' => false,
            'update_post_meta_cache' => false,
            'suppress_filters'       => true,
        );
        $ids = array();
        if ( in_array( 'page', $types, true ) ) {
            $ids = get_posts( array_merge( $base, array(
                'post_type' => 'page',
                'orderby'   => array(
                    'menu_order' => 'ASC',
                    'ID'         => 'ASC',
                ),
            ) ) );
        }
        $others = array_values( array_diff( $types, array('page') ) );
        if ( $others ) {
            $ids = array_merge( $ids, get_posts( array_merge( $base, array(
                'post_type' => $others,
                'orderby'   => 'date',
                'order'     => 'DESC',
            ) ) ) );
        }
        $ids = array_map( 'intval', $ids );
        $out = array_values( array_diff( $ids, self::utility_ids() ) );
        $front = self::front_id();
        if ( $front && in_array( $front, $out, true ) ) {
            $out = array_merge( array($front), array_values( array_diff( $out, array($front) ) ) );
        }
        return $out;
    }

    /**
     * The static front page, or 0 when the front page lists the latest posts.
     *
     * @return int
     */
    public static function front_id() {
        return ( 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0 );
    }

    /**
     * Meta key that marks a page the owner chose to leave out. Such a page is
     * not offered again until the owner asks for it.
     */
    const LEFT_OUT = '_seodozo_left_out';

    /**
     * Pages the owner chose to leave out, as post id => true.
     *
     * @return array
     */
    public static function left_out_ids() {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s", self::LEFT_OUT ) );
        return array_fill_keys( array_map( 'intval', (array) $ids ), true );
    }

    /**
     * Meta key the owner sets to say "this is a real page" when Seodozo took
     * it for a template's sample page.
     */
    const KEEP = '_seodozo_keep';

    /**
     * Sample pages found in this request.
     *
     * @var array|null
     */
    private static $samples = null;

    /**
     * Filler words that template sample text is made of. Real writing in any
     * language does not use three of them on one page.
     *
     * @return array
     */
    private static function filler() {
        return array(
            'lorem ipsum',
            'dolor sit amet',
            'consectetur',
            'adipiscing',
            'pellentesque',
            'vestibulum',
            'euismod',
            'eleifend',
            'pulvinar',
            'elementum',
            'tincidunt',
            'venenatis',
            'ullamcorper',
            'sollicitudin',
            'faucibus',
            'tristique',
            'vulputate',
            'scelerisque'
        );
    }

    /**
     * Whether some text is sample text left over from a template.
     *
     * @param string $text Page text.
     * @return bool
     */
    public static function is_sample_text( $text ) {
        $text = (string) $text;
        // The two pages every new WordPress site starts with.
        if ( false !== stripos( $text, 'Welcome to WordPress. This is your first post' ) || false !== stripos( $text, 'This is an example page. It' ) ) {
            return true;
        }
        $text = strtolower( $text );
        $hits = 0;
        foreach ( self::filler() as $word ) {
            if ( false !== strpos( $text, $word ) && ++$hits >= 3 ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Published pages that still hold a template's sample text, as post id =>
     * true. Pages the owner has said are real are not in it.
     *
     * @return array
     */
    public static function sample_ids() {
        global $wpdb;
        if ( null !== self::$samples ) {
            return self::$samples;
        }
        // One query finds the candidates. Each candidate is then checked properly.
        $likes = array();
        $args = array();
        foreach ( array(
            'lorem ipsum',
            'adipiscing',
            'consectetur',
            'pellentesque',
            'euismod',
            'tincidunt',
            'Welcome to WordPress. This is your first post',
            'This is an example page. It'
        ) as $word ) {
            $likes[] = 'post_content LIKE %s';
            $args[] = '%' . $wpdb->esc_like( $word ) . '%';
        }
        $sql = "SELECT ID, post_content FROM {$wpdb->posts} WHERE post_status = 'publish' AND ( " . implode( ' OR ', $likes ) . ' ) LIMIT 2000';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
        $rows = $wpdb->get_results( $wpdb->prepare( $sql, $args ) );
        $keep = array();
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        foreach ( (array) $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s", self::KEEP ) ) as $id ) {
            $keep[(int) $id] = true;
        }
        $found = array();
        foreach ( (array) $rows as $row ) {
            if ( !isset( $keep[(int) $row->ID] ) && self::is_sample_text( $row->post_content ) ) {
                $found[(int) $row->ID] = true;
            }
        }
        self::$samples = $found;
        return $found;
    }

    /**
     * Forget what was worked out, after pages were changed in this request.
     */
    public static function forget() {
        self::$samples = null;
    }

    /**
     * Sort every readable page into what happens to it.
     *
     * @return array need, sample, left (lists of ids), covered (a count).
     */
    public static function groups() {
        $adapter = Seodozo_Adapters::current();
        $described = $adapter->described_ids();
        $hidden = $adapter->noindex_ids();
        $left = self::left_out_ids();
        $samples = self::sample_ids();
        $out = array(
            'need'    => array(),
            'sample'  => array(),
            'left'    => array(),
            'written' => array(),
            'hidden'  => array(),
            'covered' => 0,
        );
        foreach ( self::all_ids() as $id ) {
            if ( isset( $hidden[$id] ) ) {
                // Hidden from Google: nothing to write for it, and listed apart so it can be shown again.
                $out['hidden'][] = $id;
                continue;
            }
            if ( isset( $described[$id] ) ) {
                ++$out['covered'];
                $out['written'][] = $id;
            } elseif ( isset( $left[$id] ) ) {
                $out['left'][] = $id;
            } elseif ( isset( $samples[$id] ) ) {
                $out['sample'][] = $id;
            } else {
                $out['need'][] = $id;
            }
        }
        return $out;
    }

    /**
     * One page as a row of the list on the first screen.
     *
     * @param int    $post_id Post.
     * @param string $group   need, sample or left.
     * @return array
     */
    public static function row( $post_id, $group ) {
        $type = get_post_type_object( get_post_type( $post_id ) );
        $url = get_permalink( $post_id );
        $url = ( $url ? $url : '' );
        $edit = ( current_user_can( 'edit_post', $post_id ) ? get_edit_post_link( $post_id, 'raw' ) : '' );
        $home = self::front_id() === (int) $post_id || (int) get_option( 'page_for_posts' ) === (int) $post_id;
        return array(
            'id'        => (int) $post_id,
            'group'     => $group,
            'page'      => wp_specialchars_decode( get_the_title( $post_id ), ENT_QUOTES ),
            'type'      => ( $type ? $type->labels->singular_name : '' ),
            'url'       => $url,
            'shown_url' => self::shown_url( $url ),
            'edit'      => ( $edit ? $edit : '' ),
            'can_trash' => !$home && current_user_can( 'delete_post', $post_id ),
        );
    }

    /**
     * The numbers for the first screen.
     *
     * @return array total, covered, need (ids, all of them), pct, left_out, samples.
     */
    public static function summary() {
        $groups = self::groups();
        $total = $groups['covered'] + count( $groups['need'] );
        return array(
            'total'    => $total,
            'covered'  => $groups['covered'],
            'need'     => $groups['need'],
            'pct'      => ( $total ? (int) floor( $groups['covered'] / $total * 100 ) : 100 ),
            'left_out' => count( $groups['left'] ),
            'samples'  => count( $groups['sample'] ),
            'hidden'   => count( $groups['hidden'] ),
        );
    }

    /**
     * A page's readable text, without markup.
     *
     * @param int $post_id Post.
     * @param int $limit   Most characters to return.
     * @return string
     */
    public static function page_text( $post_id, $limit = 3000 ) {
        $post = get_post( $post_id );
        if ( !$post ) {
            return '';
        }
        $text = self::plain( $post->post_content );
        $excerpt = self::plain( $post->post_excerpt );
        // Shops and listings often keep the real summary in the excerpt.
        if ( '' !== $excerpt && mb_strlen( $text ) < 400 && false === strpos( $text, $excerpt ) ) {
            $text = trim( $excerpt . ' ' . $text );
        }
        return wp_check_invalid_utf8( mb_substr( $text, 0, $limit ), true );
    }

    /**
     * Markup to plain text. Shortcode tags are taken out but the words inside
     * them are kept, because page builders wrap the whole page in shortcodes.
     * No shortcode is ever run.
     *
     * @param string $html Content.
     * @return string
     */
    private static function plain( $html ) {
        $text = (string) $html;
        $text = preg_replace( '/<(script|style|noscript|svg)\\b[^>]*>.*?<\\/\\1>/is', ' ', $text );
        $text = preg_replace( '/\\[\\/?[a-zA-Z][\\w\\-]*(?:\\s[^\\]]*)?\\/?\\]/', ' ', (string) $text );
        $text = wp_strip_all_tags( (string) $text, true );
        $text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
        $text = wp_strip_all_tags( $text, true );
        return trim( (string) preg_replace( '/\\s+/u', ' ', $text ) );
    }

    /**
     * How a page stands today.
     *
     * @param int $post_id Post.
     * @return array
     */
    public static function today( $post_id ) {
        $adapter = Seodozo_Adapters::current();
        $title = $adapter->get_title( $post_id );
        $desc = $adapter->get_desc( $post_id );
        $url = get_permalink( $post_id );
        $url = ( $url ? $url : '' );
        $name = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
        $plain = wp_specialchars_decode( get_the_title( $post_id ), ENT_QUOTES );
        return array(
            'post_id'   => (int) $post_id,
            'url'       => $url,
            'shown_url' => self::shown_url( $url ),
            'page'      => $plain,
            'title'     => ( '' !== $title ? $title : self::default_title( $post_id, $plain, $name ) ),
            'has_title' => '' !== $title,
            'desc'      => ( '' !== $desc ? $desc : self::snippet( $post_id ) ),
            'has_desc'  => '' !== $desc,
        );
    }

    /**
     * The opening words of a page, the way a search engine might lift them
     * when no description has been written.
     *
     * @param int $post_id Post.
     * @return string
     */
    private static function snippet( $post_id ) {
        $text = self::page_text( $post_id, 400 );
        if ( mb_strlen( $text ) <= 150 ) {
            return $text;
        }
        $cut = mb_substr( $text, 0, 150 );
        $space = strrpos( $cut, ' ' );
        // A space is a single byte, so cutting there never splits a letter.
        if ( false !== $space && $space > 90 ) {
            $cut = substr( $cut, 0, $space );
        }
        return rtrim( $cut, ' ,.;:' ) . ' ...';
    }

    /**
     * The headline WordPress gives a page when nobody has written one.
     *
     * @param int    $post_id Post.
     * @param string $page    Page name.
     * @param string $site    Site name.
     * @return string
     */
    private static function default_title( $post_id, $page, $site ) {
        if ( self::front_id() === (int) $post_id ) {
            $tagline = wp_specialchars_decode( get_bloginfo( 'description' ), ENT_QUOTES );
            return ( '' !== $tagline ? $site . ' - ' . $tagline : $site );
        }
        return trim( $page . ' - ' . $site, ' -' );
    }

    /**
     * A URL the way a results page prints it: host, then the path in steps.
     *
     * @param string $url URL.
     * @return string
     */
    public static function shown_url( $url ) {
        $parts = wp_parse_url( (string) $url );
        $host = ( isset( $parts['host'] ) ? preg_replace( '/^www\\./', '', $parts['host'] ) : '' );
        $path = ( isset( $parts['path'] ) ? trim( $parts['path'], '/' ) : '' );
        if ( '' === $path ) {
            return (string) $host;
        }
        return $host . ' › ' . str_replace( '/', ' › ', rawurldecode( $path ) );
    }

    /**
     * A small sample of the site for the assistant to read: the front page
     * text and the names of the main pages.
     *
     * @return array
     */
    public static function sample() {
        // Sample pages and pages the owner left out are not shown to the assistant at all.
        $skip = self::sample_ids() + self::left_out_ids();
        $ids = array();
        foreach ( self::all_ids() as $id ) {
            if ( !isset( $skip[$id] ) ) {
                $ids[] = $id;
            }
        }
        $front = self::front_id();
        $titles = array();
        foreach ( array_slice( $ids, 0, 40 ) as $id ) {
            $titles[] = wp_specialchars_decode( get_the_title( $id ), ENT_QUOTES );
        }
        $titles = array_values( array_filter( $titles ) );
        if ( $front && !isset( $skip[$front] ) ) {
            $home = self::page_text( $front, 2500 );
        } else {
            // No front page of its own to read: use the newest real pages.
            $home = '';
            foreach ( array_slice( $ids, 0, 3 ) as $id ) {
                $home .= wp_specialchars_decode( get_the_title( $id ), ENT_QUOTES ) . ': ' . self::page_text( $id, 700 ) . "\n\n";
            }
            $home = trim( $home );
        }
        return array(
            'name'      => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
            'tagline'   => wp_specialchars_decode( get_bloginfo( 'description' ), ENT_QUOTES ),
            'url'       => home_url( '/' ),
            'has_front' => $front && !isset( $skip[$front] ),
            'home'      => $home,
            'titles'    => $titles,
        );
    }

}
