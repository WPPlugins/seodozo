<?php

/**
 * Plan: which edition is running, and where the owner stands with it.
 *
 * Free      the edition from WordPress.org. No Pro code is in it at all.
 * Trial     fourteen days of Pro, no card asked for. The assistant writes ten pages, the home page first.
 * Pro       a paid plan. Everything, with a monthly number of pages the assistant will write.
 * Lapsed    the Pro edition with no plan any more. Everything written stays, undo still works,
 *           and the Pro tools wait until a plan is back.
 *
 * @package Seodozo
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * The plan.
 */
class Seodozo_Plan {
    const TRIAL_DAYS = 14;

    const TRIAL_PAGES = 10;

    /**
     * Whether the Pro tools may be used on this site right now: a trial or a paid plan.
     *
     * @return bool
     */
    public static function pro() {
        return false;
    }

    /**
     * Whether this is the Pro edition's code, with or without a plan.
     *
     * @return bool
     */
    public static function has_code() {
        return false;
    }

    /**
     * What the screen needs to know about the plan.
     *
     * @return array
     */
    public static function view() {
        $fs = seodozo_fs();
        $registered = (bool) $fs->is_registered();
        $trial = self::pro() && $fs->is_trial();
        $site = ( $registered ? $fs->get_site() : null );
        $ends = ( $trial && $site && !empty( $site->trial_ends ) ? strtotime( $site->trial_ends . ' UTC' ) : 0 );
        $waiting = self::waiting();
        // A trial or a plan is running, but this is still the edition without the Pro tools: Seodozo Pro has to be installed.
        $install = !self::has_code() && ($fs->is_trial() || $fs->is_paying());
        return array(
            'pro'         => self::pro(),
            'code'        => self::has_code(),
            'trial'       => (bool) $trial,
            'trial_used'  => (bool) $fs->is_trial_utilized(),
            'trial_left'  => ( $ends ? max( 0, (int) ceil( ($ends - time()) / DAY_IN_SECONDS ) ) : 0 ),
            'paying'      => (bool) $fs->is_paying(),
            'name'        => ( self::pro() && !$trial ? (string) $fs->get_plan_title() : '' ),
            'trial_days'  => self::TRIAL_DAYS,
            'trial_pages' => self::TRIAL_PAGES,
            'waiting'     => '' !== $waiting,
            'waiting_for' => $waiting,
            'install'     => $install,
            'install_why' => ( $install ? ( $fs->is_trial() ? 'trial' : 'plan' ) : '' ),
            'urls'        => array(
                'trial'    => esc_url_raw( $fs->get_trial_url() ),
                'upgrade'  => esc_url_raw( $fs->get_upgrade_url() ),
                'account'  => ( $registered ? esc_url_raw( $fs->get_account_url() ) : '' ),
                'download' => ( $install ? esc_url_raw( $fs->_get_latest_download_local_url() ) : '' ),
                'upload'   => ( $install ? esc_url_raw( self_admin_url( 'plugin-install.php?tab=upload' ) ) : '' ),
            ),
        );
    }

    /**
     * Whether the trial is waiting for the owner to click the button in an email.
     *
     * Freemius asks for that click when the email address already has an account with it, which is
     * common: many plugins use it. Until the click nothing has started, so the screen has to say so
     * in plain sight instead of offering the trial again.
     *
     * @return string The address the email went to, or '' when nothing is waiting.
     */
    public static function waiting() {
        $fs = seodozo_fs();
        if ( $fs->is_registered() || !$fs->is_pending_activation() ) {
            if ( false !== get_option( 'seodozo_waiting', false ) ) {
                delete_option( 'seodozo_waiting' );
            }
            return '';
        }
        // The person who asked for the trial is the first to see a Seodozo screen afterwards, so their address is kept for anyone who looks later.
        $email = (string) get_option( 'seodozo_waiting', '' );
        if ( !is_email( $email ) ) {
            $user = wp_get_current_user();
            $email = ( $user && $user->exists() ? (string) $user->user_email : '' );
            if ( is_email( $email ) ) {
                update_option( 'seodozo_waiting', $email, false );
            }
        }
        return ( is_email( $email ) ? $email : (string) get_bloginfo( 'admin_email' ) );
    }

    /**
     * Where Seodozo's own picture is kept, for the Freemius screens.
     *
     * @return string
     */
    public static function icon() {
        return SEODOZO_DIR . 'assets/icon.png';
    }

}
