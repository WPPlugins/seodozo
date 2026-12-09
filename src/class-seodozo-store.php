<?php

/**
 * Storage every edition of Seodozo uses: the names of its two tables, what is cleared when the
 * plugin is deleted, and the lines about the business the owner confirmed.
 *
 * The tables themselves, and everything that reads or writes them, belong to the assistant in
 * Seodozo Pro (class-seodozo-store-pro.php). This edition never creates them. It only knows their
 * names so that deleting the plugin can clear up after a site that once ran Seodozo Pro.
 *
 * @package Seodozo
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * The shared part of the store.
 */
class Seodozo_Store_Base {
    /**
     * Runs table name.
     *
     * @return string
     */
    public static function runs_table() {
        global $wpdb;
        return $wpdb->prefix . 'seodozo_runs';
    }

    /**
     * Items table name.
     *
     * @return string
     */
    public static function items_table() {
        global $wpdb;
        return $wpdb->prefix . 'seodozo_items';
    }

    /**
     * Runs when Seodozo is deleted from the Plugins screen.
     *
     * It removes Seodozo's own tables and settings. The wording that was made
     * live stays on the pages: it belongs to the site owner now, and removing a
     * plugin should never quietly take descriptions off a site. Use Undo before
     * deleting if you want them gone.
     */
    public static function uninstall() {
        global $wpdb;
        // phpcs:disable WordPress.DB.DirectDatabaseQuery -- this plugin's own tables, removed with the plugin.
        $wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', self::items_table() ) );
        $wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', self::runs_table() ) );
        // phpcs:enable
        delete_post_meta_by_key( '_seodozo_left_out' );
        delete_post_meta_by_key( '_seodozo_keep' );
        delete_metadata(
            'user',
            0,
            'seodozo_welcome',
            '',
            true
        );
        delete_post_meta_by_key( '_seodozo_hide' );
        // WordPress's list of addresses is rebuilt without the one for llms.txt.
        if ( class_exists( 'Seodozo_Extras' ) ) {
            Seodozo_Extras::llms_forget_rule();
        }
        wp_clear_scheduled_hook( 'seodozo_daily' );
        wp_clear_scheduled_hook( 'seodozo_daily_first' );
        delete_transient( 'seodozo_health' );
        delete_transient( 'seodozo_own_moved' );
        foreach ( array(
            'seodozo_plan_seen',
            'seodozo_db_version',
            'seodozo_settings',
            'seodozo_profile',
            'seodozo_voice',
            'seodozo_usage',
            'seodozo_no_switch',
            'seodozo_redone',
            'seodozo_card',
            'seodozo_done',
            'seodozo_sitemap',
            'seodozo_robots_sitemap',
            'seodozo_share',
            'seodozo_verify',
            'seodozo_checks_tally',
            'seodozo_cloud',
            'seodozo_waiting',
            'seodozo_xmlrpc_off',
            'seodozo_archives',
            'seodozo_redirects',
            'seodozo_404',
            'seodozo_llms',
            'seodozo_llms_file',
            'seodozo_llms_rule'
        ) as $option ) {
            delete_option( $option );
        }
    }

    /**
     * The lines about the business that the owner confirmed in Seodozo Pro's "About you" step.
     * Empty on a site that never ran it. The tagline suggestion and llms.txt use them when they are there.
     *
     * @return array
     */
    public static function profile() {
        $saved = get_option( 'seodozo_profile', array() );
        return wp_parse_args( ( is_array( $saved ) ? $saved : array() ), array(
            'who'       => '',
            'help'      => '',
            'action'    => '',
            'known'     => '',
            'extra'     => '',
            'confirmed' => false,
        ) );
    }

}

if ( !class_exists( 'Seodozo_Store', false ) ) {
    /**
     * The store, in the edition without the assistant: the shared part and nothing more.
     */
    class Seodozo_Store extends Seodozo_Store_Base {
    }

}