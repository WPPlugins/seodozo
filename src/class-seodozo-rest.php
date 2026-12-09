<?php

/**
 * REST routes used by the admin screen. Every route needs an administrator.
 *
 * @package Seodozo
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * REST API.
 */
class Seodozo_Rest {
    const NS = 'seodozo/v1';

    /**
     * Register the routes.
     */
    public static function register() {
        $routes = array(
            array('GET', '/state', 'state'),
            array('POST', '/left-out/clear', 'left_out_clear'),
            array('GET', '/pages', 'pages'),
            array('POST', '/pages/set', 'pages_set'),
            array('POST', '/pages/trash', 'pages_trash'),
            array('POST', '/pages/wording', 'pages_wording'),
            array('POST', '/welcome', 'welcome'),
            array('GET', '/checks', 'checks'),
            array('POST', '/checks/fix', 'checks_fix'),
            array('POST', '/checks/done', 'checks_done'),
            array('POST', '/pages/hide', 'pages_hide'),
            array('GET', '/moved', 'moved'),
            array('POST', '/moved/add', 'moved_add'),
            array('POST', '/moved/remove', 'moved_remove'),
            array('POST', '/moved/forget', 'moved_forget')
        );
        foreach ( $routes as $route ) {
            register_rest_route( self::NS, $route[1], array(
                'methods'             => $route[0],
                'callback'            => array(__CLASS__, $route[2]),
                'permission_callback' => array(__CLASS__, 'allowed'),
            ) );
        }
    }

    /**
     * Only administrators.
     *
     * @return bool
     */
    public static function allowed() {
        return current_user_can( 'manage_options' );
    }

    /**
     * Turn a WP_Error into a response the screen can show.
     *
     * @param WP_Error $error Error.
     * @return WP_REST_Response
     */
    public static function fail( $error ) {
        return new WP_REST_Response(array(
            'ok'      => false,
            'message' => $error->get_error_message(),
            'code'    => $error->get_error_code(),
        ), 200);
    }

    /**
     * A text parameter.
     *
     * @param WP_REST_Request $request Request.
     * @param string          $key     Name.
     * @return string
     */
    public static function text( $request, $key ) {
        return sanitize_text_field( (string) $request->get_param( $key ) );
    }

    /**
     * Everything the screen needs to draw itself.
     *
     * @return array
     */
    public static function snapshot() {
        $adapter = Seodozo_Adapters::current();
        $summary = Seodozo_Scanner::summary();
        $previews = array();
        foreach ( array_slice( $summary['need'], 0, 4 ) as $post_id ) {
            $previews[] = Seodozo_Scanner::today( $post_id );
        }
        // Extras sold beside Seodozo (photo descriptions), and where each one can be had.
        $extras = array();
        /**
         * Extras sold beside Seodozo: a name (for example photos) and the address of its page.
         *
         * @param array $extras Name to address.
         */
        $extras = array_map( 'esc_url_raw', (array) apply_filters( 'seodozo_extras', $extras ) );
        $data = array(
            'health'   => Seodozo_Health::view(),
            'welcome'  => '1' !== (string) get_user_meta( get_current_user_id(), 'seodozo_welcome', true ),
            'hide'     => Seodozo_Extras::can_hide(),
            'ok'       => true,
            'version'  => SEODOZO_VERSION,
            'site'     => array(
                'name' => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
                'url'  => home_url( '/' ),
            ),
            'adapter'  => array(
                'id'    => $adapter->id(),
                'label' => $adapter->label(),
            ),
            'plan'     => Seodozo_Plan::view(),
            'extras'   => (object) $extras,
            'summary'  => array(
                'total'    => $summary['total'],
                'covered'  => $summary['covered'],
                'need'     => count( $summary['need'] ),
                'pct'      => $summary['pct'],
                'left_out' => $summary['left_out'],
                'samples'  => $summary['samples'],
                'hidden'   => $summary['hidden'],
            ),
            'previews' => $previews,
        );
        return $data;
    }

    /**
     * GET /state
     *
     * @return WP_REST_Response
     */
    public static function state() {
        return rest_ensure_response( self::snapshot() );
    }

    /**
     * POST /left-out/clear: offer the pages the owner left out again.
     *
     * @return WP_REST_Response
     */
    public static function left_out_clear() {
        delete_post_meta_by_key( Seodozo_Scanner::LEFT_OUT );
        return rest_ensure_response( self::snapshot() );
    }

    /**
     * GET /pages: one group of the site's pages, twenty at a time.
     *
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response
     */
    public static function pages( $request ) {
        $group = self::text( $request, 'group' );
        $group = ( in_array( $group, array(
            'need',
            'sample',
            'left',
            'written',
            'hidden'
        ), true ) ? $group : 'need' );
        $offset = absint( $request->get_param( 'offset' ) );
        $groups = Seodozo_Scanner::groups();
        $slice = array_slice( $groups[$group], $offset, 20 );
        // Which of these the assistant wrote (Seodozo Pro), so the screen can say so.
        $ours = array();
        $rows = array();
        foreach ( $slice as $post_id ) {
            $row = Seodozo_Scanner::row( $post_id, $group );
            if ( 'written' === $group ) {
                $row['today'] = Seodozo_Scanner::today( $post_id );
                // Whether the description showing now is the one Seodozo put there.
                $row['ours'] = isset( $ours[$post_id] ) && $ours[$post_id] === $row['today']['desc'];
            }
            $rows[] = $row;
        }
        return rest_ensure_response( array(
            'ok'    => true,
            'group' => $group,
            'rows'  => $rows,
            'total' => count( $groups[$group] ),
            'more'  => count( $groups[$group] ) > $offset + 20,
        ) );
    }

    /**
     * POST /pages/set: leave a page out, put it back, or say a sample page is real.
     *
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response
     */
    public static function pages_set( $request ) {
        $post_id = absint( $request->get_param( 'id' ) );
        $action = self::text( $request, 'action' );
        if ( !$post_id || !get_post( $post_id ) ) {
            return self::fail( new WP_Error('seodozo_gone', __( 'That page no longer exists.', 'seodozo' )) );
        }
        if ( 'leave' === $action ) {
            update_post_meta( $post_id, Seodozo_Scanner::LEFT_OUT, 1 );
        } elseif ( 'back' === $action ) {
            delete_post_meta( $post_id, Seodozo_Scanner::LEFT_OUT );
        } elseif ( 'real' === $action ) {
            update_post_meta( $post_id, Seodozo_Scanner::KEEP, 1 );
        }
        Seodozo_Scanner::forget();
        return rest_ensure_response( self::snapshot() );
    }

    /**
     * POST /pages/wording: the owner types their own headline or description for a page.
     *
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response
     */
    public static function pages_wording( $request ) {
        $post_id = absint( $request->get_param( 'id' ) );
        if ( !$post_id || 'publish' !== get_post_status( $post_id ) || !current_user_can( 'edit_post', $post_id ) ) {
            return self::fail( new WP_Error('seodozo_gone', __( 'That page can no longer be changed here.', 'seodozo' )) );
        }
        $desc = Seodozo_Text::clean( self::text( $request, 'desc' ), 320 );
        if ( '' === $desc ) {
            return self::fail( new WP_Error('seodozo_empty', __( 'The description cannot be empty.', 'seodozo' )) );
        }
        $adapter = Seodozo_Adapters::current();
        $adapter->set_desc( $post_id, $desc );
        if ( null !== $request->get_param( 'title' ) ) {
            // An empty headline goes back to the one WordPress makes by itself.
            $adapter->set_title( $post_id, Seodozo_Text::clean( self::text( $request, 'title' ), 120 ) );
        }
        Seodozo_Cache::page( $post_id );
        $row = Seodozo_Scanner::row( $post_id, 'written' );
        $row['today'] = Seodozo_Scanner::today( $post_id );
        $row['ours'] = false;
        return rest_ensure_response( array(
            'ok'  => true,
            'row' => $row,
        ) );
    }

    /**
     * POST /pages/trash: move one page, or every sample page, to the Trash.
     * WordPress keeps trashed pages for thirty days, so this can be put right.
     *
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response
     */
    public static function pages_trash( $request ) {
        $ids = array(absint( $request->get_param( 'id' ) ));
        if ( rest_sanitize_boolean( $request->get_param( 'all_samples' ) ) ) {
            $groups = Seodozo_Scanner::groups();
            $ids = array_slice( $groups['sample'], 0, 200 );
        }
        $front = Seodozo_Scanner::front_id();
        $blog = (int) get_option( 'page_for_posts' );
        $done = 0;
        foreach ( array_filter( array_map( 'intval', $ids ) ) as $post_id ) {
            if ( $post_id === $front || $post_id === $blog || 'publish' !== get_post_status( $post_id ) || !current_user_can( 'delete_post', $post_id ) ) {
                continue;
            }
            if ( wp_trash_post( $post_id ) ) {
                ++$done;
            }
        }
        Seodozo_Scanner::forget();
        $state = self::snapshot();
        $state['trashed'] = $done;
        return rest_ensure_response( $state );
    }

    /**
     * GET /checks: housekeeping. Kept apart from the state because it reads the site's own pages, which takes a moment.
     *
     * @return WP_REST_Response
     */
    public static function checks() {
        return rest_ensure_response( array(
            'ok'     => true,
            'checks' => Seodozo_Checks::all(),
            'groups' => Seodozo_Checks::groups(),
            'health' => Seodozo_Health::view(),
        ) );
    }

    /**
     * POST /checks/fix: put right something Seodozo is able to.
     *
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response
     */
    public static function checks_fix( $request ) {
        $id = self::text( $request, 'id' );
        $value = $request->get_param( 'value' );
        $value = ( is_scalar( $value ) ? (string) $value : '' );
        // Google's proof is pasted as a whole <meta> tag, which the plain-text cleaner would empty. Everything else is plain text.
        if ( 'set_verify' === $id ) {
            $tags = array(
                'meta' => array(
                    'name'    => true,
                    'content' => true,
                ),
            );
            $value = wp_kses( $value, $tags );
        } else {
            $value = sanitize_text_field( $value );
        }
        $done = Seodozo_Checks::fix( $id, $value );
        if ( is_wp_error( $done ) ) {
            return self::fail( $done );
        }
        Seodozo_Cache::site();
        return self::checks();
    }

    /**
     * POST /welcome: put the welcome away, or bring it back.
     *
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response
     */
    public static function welcome( $request ) {
        if ( rest_sanitize_boolean( $request->get_param( 'show' ) ) ) {
            delete_user_meta( get_current_user_id(), 'seodozo_welcome' );
        } else {
            update_user_meta( get_current_user_id(), 'seodozo_welcome', '1' );
        }
        return rest_ensure_response( self::snapshot() );
    }

    /**
     * POST /checks/done: the owner says a job is done, or takes that back.
     *
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response
     */
    public static function checks_done( $request ) {
        Seodozo_Checks::mark( self::text( $request, 'id' ), rest_sanitize_boolean( $request->get_param( 'done' ) ) );
        return self::checks();
    }

    /**
     * POST /pages/hide: hide one page from Google, or show it again.
     *
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response
     */
    public static function pages_hide( $request ) {
        $post_id = absint( $request->get_param( 'id' ) );
        $hide = rest_sanitize_boolean( $request->get_param( 'hide' ) );
        if ( !Seodozo_Extras::can_hide() ) {
            return self::fail( new WP_Error('seodozo_hide', __( 'The SEO plugin on this site has its own switch for this. Open the page for editing and use that plugin\'s box.', 'seodozo' )) );
        }
        if ( !$post_id || 'publish' !== get_post_status( $post_id ) || !current_user_can( 'edit_post', $post_id ) ) {
            return self::fail( new WP_Error('seodozo_gone', __( 'That page can no longer be changed here.', 'seodozo' )) );
        }
        if ( $hide && Seodozo_Scanner::front_id() === $post_id ) {
            return self::fail( new WP_Error('seodozo_hide', __( 'Your front page cannot be hidden from Google. It is the page Google lists you by.', 'seodozo' )) );
        }
        Seodozo_Extras::set_hidden( $post_id, $hide );
        Seodozo_Cache::page( $post_id );
        $out = self::snapshot();
        $out['hidden'] = $hide;
        return rest_ensure_response( $out );
    }

    /**
     * The addresses that led nowhere, the old addresses being sent on, and the pages they can be sent to.
     *
     * @return array
     */
    private static function moved_data() {
        $misses = array();
        foreach ( Seodozo_Extras::misses() as $path => $hit ) {
            $misses[] = array(
                'path' => (string) $path,
                'n'    => (int) $hit['n'],
                'last' => date_i18n( get_option( 'date_format' ), (int) $hit['last'] ),
            );
        }
        usort( $misses, function ( $a, $b ) {
            return $b['n'] - $a['n'];
        } );
        $sent = array();
        foreach ( Seodozo_Extras::redirects() as $path => $to ) {
            $sent[] = array(
                'from' => (string) $path,
                'to'   => (string) $to['to'],
                'show' => Seodozo_Scanner::shown_url( (string) $to['to'] ),
            );
        }
        $groups = Seodozo_Scanner::groups();
        $pages = array(array(
            'url'   => home_url( '/' ),
            'title' => __( 'Your front page', 'seodozo' ),
        ));
        foreach ( array_slice( array_merge( $groups['written'], $groups['need'], $groups['left'] ), 0, 300 ) as $id ) {
            if ( Seodozo_Scanner::front_id() === (int) $id ) {
                continue;
            }
            $pages[] = array(
                'url'   => (string) get_permalink( $id ),
                'title' => wp_specialchars_decode( get_the_title( $id ), ENT_QUOTES ),
            );
        }
        return array(
            'ok'     => true,
            'misses' => $misses,
            'sent'   => $sent,
            'pages'  => $pages,
        );
    }

    /**
     * GET /moved.
     *
     * @return WP_REST_Response
     */
    public static function moved() {
        return rest_ensure_response( self::moved_data() );
    }

    /**
     * POST /moved/add: send an old address to a page.
     *
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response
     */
    public static function moved_add( $request ) {
        $done = Seodozo_Extras::add_redirect( self::text( $request, 'from' ), self::text( $request, 'to' ) );
        if ( is_wp_error( $done ) ) {
            return self::fail( $done );
        }
        Seodozo_Cache::site();
        return rest_ensure_response( self::moved_data() );
    }

    /**
     * POST /moved/remove: stop sending an old address anywhere.
     *
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response
     */
    public static function moved_remove( $request ) {
        Seodozo_Extras::remove_redirect( self::text( $request, 'from' ) );
        Seodozo_Cache::site();
        return rest_ensure_response( self::moved_data() );
    }

    /**
     * POST /moved/forget: drop one address from the list of those that led nowhere, or all of them.
     *
     * @param WP_REST_Request $request Request.
     * @return WP_REST_Response
     */
    public static function moved_forget( $request ) {
        $path = Seodozo_Extras::path( self::text( $request, 'path' ) );
        $list = ( rest_sanitize_boolean( $request->get_param( 'all' ) ) ? array() : Seodozo_Extras::misses() );
        unset($list[$path]);
        update_option( Seodozo_Extras::MISSES, $list, false );
        return rest_ensure_response( self::moved_data() );
    }

}
