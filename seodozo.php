<?php

/**
 * Plugin Name:       Seodozo
 * Description:       See how your site looks on Google, write any page's wording yourself, and put right the rest of what Google needs with one-click fixes. Dozo Health keeps watch from the top bar.
 * Version:           1.3.12
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Dozo Plugins
 * Author URI:        https://dozoplugins.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       seodozo
 *
 *
 * @package Seodozo
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/*
 * Two editions, one codebase (Freemius).
 *
 * Seodozo, the free edition on WordPress.org, is complete in itself: it shows how the site looks
 * on Google today, lets the owner write or change any page's wording by hand, checks the rest of
 * what Google needs (Housekeeping) with its one-click fixes and click-by-click steps, sends old
 * addresses on to new ones, and keeps Dozo Health in the top bar. Nothing in it is locked, timed
 * or counted. Seodozo Pro is a separate plugin, not hosted on WordPress.org, that adds a writing
 * assistant (a service) and the business card. None of Pro's code is in the free plugin.
 *
 * When both editions are installed, the one loaded second only tells Freemius where it lives and
 * stops; switching Pro on then switches the free edition off (the SDK's documented pattern).
 */
if ( function_exists( 'seodozo_fs' ) ) {
    seodozo_fs()->set_basename( false, __FILE__ );
} else {
    define( 'SEODOZO_VERSION', '1.3.12' );
    define( 'SEODOZO_FILE', __FILE__ );
    define( 'SEODOZO_DIR', plugin_dir_path( __FILE__ ) );
    define( 'SEODOZO_URL', plugin_dir_url( __FILE__ ) );
    if ( !function_exists( 'seodozo_fs' ) ) {
        /**
         * The Freemius SDK: licences, the 14-day trial and the account screen.
         *
         * @return Freemius
         */
        function seodozo_fs() {
            global $seodozo_fs;
            if ( !isset( $seodozo_fs ) ) {
                require_once SEODOZO_DIR . 'vendor/freemius/start.php';
                $seodozo_fs = fs_dynamic_init( array(
                    'id'               => '46858',
                    'slug'             => 'seodozo',
                    'premium_slug'     => 'seodozo-premium',
                    'type'             => 'plugin',
                    'public_key'       => 'pk_9c5fd4b8af7344949f399d091948c',
                    'is_premium'       => false,
                    'premium_suffix'   => 'Pro',
                    'has_paid_plans'   => true,
                    'has_addons'       => false,
                    'is_org_compliant' => true,
                    'trial'            => array(
                        'days'               => 14,
                        'is_require_payment' => false,
                    ),
                    'menu'             => array(
                        'slug'       => 'seodozo',
                        'first-path' => 'admin.php?page=seodozo',
                        'account'    => true,
                        'contact'    => false,
                        'support'    => false,
                        'pricing'    => true,
                    ),
                    'is_live'          => true,
                ) );
            }
            return $seodozo_fs;
        }

        seodozo_fs();
        do_action( 'seodozo_fs_loaded' );
    }
    require_once SEODOZO_DIR . 'src/class-seodozo-plan.php';
    require_once SEODOZO_DIR . 'src/class-seodozo-text.php';
    require_once SEODOZO_DIR . 'src/class-seodozo-store.php';
    require_once SEODOZO_DIR . 'src/class-seodozo-adapter.php';
    require_once SEODOZO_DIR . 'src/class-seodozo-adapter-rank-math.php';
    require_once SEODOZO_DIR . 'src/class-seodozo-adapter-yoast.php';
    require_once SEODOZO_DIR . 'src/class-seodozo-adapter-seopress.php';
    require_once SEODOZO_DIR . 'src/class-seodozo-adapter-aioseo.php';
    require_once SEODOZO_DIR . 'src/class-seodozo-adapter-tsf.php';
    require_once SEODOZO_DIR . 'src/class-seodozo-adapter-native.php';
    require_once SEODOZO_DIR . 'src/class-seodozo-adapters.php';
    require_once SEODOZO_DIR . 'src/class-seodozo-scanner.php';
    require_once SEODOZO_DIR . 'src/class-seodozo-cache.php';
    require_once SEODOZO_DIR . 'src/class-seodozo-checks.php';
    require_once SEODOZO_DIR . 'src/class-seodozo-health.php';
    require_once SEODOZO_DIR . 'src/class-seodozo-rest.php';
    require_once SEODOZO_DIR . 'src/class-seodozo-output.php';
    require_once SEODOZO_DIR . 'src/class-seodozo-extras.php';
    require_once SEODOZO_DIR . 'src/class-seodozo-admin.php';
    // On deactivation: stop the daily look. Nothing the owner wrote is touched.
    register_deactivation_hook( __FILE__, array('Seodozo_Health', 'stop') );
    // And WordPress's list of addresses is rebuilt without the one Seodozo answers for.
    register_deactivation_hook( __FILE__, array('Seodozo_Extras', 'llms_forget_rule') );
    // Deleting the plugin: Freemius records it, then Seodozo clears up after itself (this replaces uninstall.php).
    seodozo_fs()->add_action( 'after_uninstall', array('Seodozo_Store', 'uninstall') );
    // Seodozo's own picture on the Freemius screens, in place of the grey plug.
    seodozo_fs()->add_filter( 'plugin_icon', array('Seodozo_Plan', 'icon') );
    add_action( 'rest_api_init', array('Seodozo_Rest', 'register') );
    add_action( 'init', array('Seodozo_Output', 'boot') );
    add_action( 'init', array('Seodozo_Extras', 'boot') );
    add_action( 'init', array('Seodozo_Checks', 'boot') );
    add_action( 'init', array('Seodozo_Health', 'boot') );
    if ( is_admin() ) {
        Seodozo_Admin::boot();
    }
}
// End of the one-edition-per-request guard.