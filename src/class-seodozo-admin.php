<?php

/**
 * Admin: one menu item, one screen. The screen itself is drawn by
 * assets/app.js from what the REST routes return.
 *
 * @package Seodozo
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Admin screen.
 */
class Seodozo_Admin {
    const SLUG = 'seodozo';

    /**
     * Hook in.
     */
    public static function boot() {
        add_action( 'admin_menu', array(__CLASS__, 'menu') );
        add_action( 'admin_enqueue_scripts', array(__CLASS__, 'assets') );
        add_filter( 'plugin_action_links_' . plugin_basename( SEODOZO_FILE ), array(__CLASS__, 'links') );
    }

    /**
     * Add the menu item.
     */
    public static function menu() {
        // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- an inline menu icon.
        $icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="#a7aaad" d="M10 3a8 8 0 0 0-8 8c0 1.5.4 2.9 1.1 4.1l1.7-1A6 6 0 0 1 4 11a6 6 0 0 1 12 0c0 1.1-.3 2.2-.8 3.1l1.7 1A8 8 0 0 0 10 3zm3.6 4.2-4.3 3A1.4 1.4 0 1 0 11 12l2.6-4.8z"/></svg>' );
        add_menu_page(
            __( 'Seodozo', 'seodozo' ),
            __( 'Seodozo', 'seodozo' ),
            'manage_options',
            self::SLUG,
            array(__CLASS__, 'render'),
            $icon,
            58
        );
    }

    /**
     * A shortcut on the Plugins screen.
     *
     * @param array $links Links.
     * @return array
     */
    public static function links( $links ) {
        array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::SLUG ) ) . '">' . esc_html__( 'Open', 'seodozo' ) . '</a>' );
        return $links;
    }

    /**
     * Load the screen's files, on its own page only.
     *
     * @param string $hook Current admin page.
     */
    public static function assets( $hook ) {
        if ( 'toplevel_page_' . self::SLUG !== $hook ) {
            return;
        }
        // The Media Library chooser, for the site icon and the picture for shared pages.
        wp_enqueue_media();
        wp_enqueue_style(
            'seodozo',
            SEODOZO_URL . 'assets/app.css',
            array(),
            SEODOZO_VERSION
        );
        // Each edition has its own screen file. The free edition's holds only what the free edition does.
        $script = 'assets/app.js';
        wp_enqueue_script(
            'seodozo',
            SEODOZO_URL . $script,
            array('wp-i18n'),
            SEODOZO_VERSION,
            true
        );
        wp_set_script_translations( 'seodozo', 'seodozo' );
        wp_localize_script( 'seodozo', 'SeodozoBoot', array(
            'root'  => esc_url_raw( rest_url( Seodozo_Rest::NS ) ),
            'nonce' => wp_create_nonce( 'wp_rest' ),
        ) );
    }

    /**
     * The screen: an empty shell the script fills.
     */
    public static function render() {
        if ( !current_user_can( 'manage_options' ) ) {
            return;
        }
        echo '<div class="wrap seodozo-wrap"><h1 class="screen-reader-text">' . esc_html__( 'Seodozo', 'seodozo' ) . '</h1>';
        echo '<div id="seodozo-app" class="seodozo"><p class="seodozo-loading">' . esc_html__( 'Reading your site…', 'seodozo' ) . '</p></div>';
        echo '<noscript><p>' . esc_html__( 'This screen needs JavaScript switched on in your browser.', 'seodozo' ) . '</p></noscript></div>';
    }

}
