<?php

/**
 * Housekeeping: the things search engines need besides wording.
 *
 * Each check ends in one of four states: good, bad (needs fixing), warn
 * (worth fixing) or todo (a job only the owner can do). Where Seodozo can
 * put something right itself it offers to. Where it cannot, it gives the
 * owner the exact clicks.
 *
 * @package Seodozo
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Housekeeping checks.
 */
class Seodozo_Checks {
    const DONE = 'seodozo_done';

    const XMLRPC = 'seodozo_xmlrpc_off';

    /**
     * The photo add-on from Dozo Plugins: photo descriptions written for the owner, and smaller pictures.
     * Sold beside Seodozo, not part of it.
     */
    const PHOTO_ADDON = 'Mediadozo';

    const SITEMAP = 'seodozo_sitemap';

    const ROBOTS = 'seodozo_robots_sitemap';

    const SHARE = 'seodozo_share';

    const VERIFY = 'seodozo_verify';

    /**
     * Hook in: the sitemap line in the robots file.
     */
    public static function boot() {
        add_filter(
            'robots_txt',
            array(__CLASS__, 'robots_line'),
            99,
            2
        );
        // The owner closed XML-RPC from Housekeeping: refuse sign-ins and pingbacks through it, and stop advertising it.
        if ( '1' === (string) get_option( self::XMLRPC, '' ) ) {
            add_filter( 'xmlrpc_enabled', '__return_false' );
            add_filter( 'xmlrpc_methods', '__return_empty_array' );
            add_filter( 'wp_headers', array(__CLASS__, 'no_pingback_header') );
            remove_action( 'wp_head', 'rsd_link' );
        }
    }

    /**
     * Stop telling other sites where to send pingbacks once XML-RPC is closed.
     *
     * @param array $headers Headers WordPress is about to send.
     * @return array
     */
    public static function no_pingback_header( $headers ) {
        if ( is_array( $headers ) ) {
            unset($headers['X-Pingback']);
        }
        return $headers;
    }

    /**
     * Whether what the site's own addresses gave a moment ago may be used again.
     *
     * @var bool
     */
    private static $reuse = false;

    /**
     * Jobs that cannot change the sitemap or the robots file.
     *
     * @param string $id Job.
     */
    private static function quick( $id ) {
        if ( in_array( $id, array(
            'set_title',
            'set_tagline',
            'set_icon',
            'set_share',
            'title_keep',
            'gbp',
            'gbp_skip',
            'xmlrpc',
            'archives',
            'llms',
            'rankmath_show'
        ), true ) ) {
            self::$reuse = true;
        }
    }

    /**
     * Add the sitemap's address to the robots file WordPress makes, when the
     * owner asked for that and nothing else has added one.
     *
     * @param string $output The robots file so far.
     * @param bool   $is_public  Whether the site allows search engines.
     * @return string
     */
    public static function robots_line( $output, $is_public ) {
        $url = (string) get_option( self::SITEMAP, '' );
        if ( $is_public && '' !== $url && get_option( self::ROBOTS ) && false === stripos( (string) $output, 'sitemap:' ) ) {
            $output = rtrim( (string) $output ) . "\n\nSitemap: " . esc_url_raw( $url ) . "\n";
        }
        return $output;
    }

    /**
     * Read one of the site's own addresses from the inside.
     *
     * @param string $url Address on this site.
     * @return array|null code and body, or null when the site cannot reach itself.
     */
    private static function fetch( $url ) {
        // A save that cannot change what these addresses give (the site's name, say) uses what was read a moment ago,
        // so the answer comes back at once and not after the site has read itself all over again.
        $key = 'seodozo_f_' . md5( $url );
        if ( self::$reuse ) {
            $hit = get_transient( $key );
            if ( is_array( $hit ) && array_key_exists( 'got', $hit ) ) {
                return $hit['got'];
            }
        }
        $got = self::fetch_now( $url );
        if ( null === $got || strlen( $got['body'] ) < 200000 ) {
            set_transient( $key, array(
                'got' => $got,
            ), 2 * MINUTE_IN_SECONDS );
        } else {
            delete_transient( $key );
        }
        return $got;
    }

    /**
     * Read one of the site's own addresses, fresh.
     *
     * @param string $url Address on this site.
     * @return array|null code and body, or null when the site cannot reach itself.
     */
    private static function fetch_now( $url ) {
        /** This filter is documented in wp-includes/class-wp-http-streams.php */
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- A WordPress core filter, applied the way core applies it when a site reads itself.
        $sslverify = apply_filters( 'https_local_ssl_verify', false );
        $response = wp_remote_get( $url, array(
            'timeout'     => 8,
            'redirection' => 3,
            'sslverify'   => $sslverify,
            'headers'     => array(
                'Cache-Control' => 'no-cache',
            ),
        ) );
        if ( is_wp_error( $response ) ) {
            return null;
        }
        return array(
            'code' => (int) wp_remote_retrieve_response_code( $response ),
            'body' => (string) wp_remote_retrieve_body( $response ),
        );
    }

    /**
     * Whether a real file of this name sits in the folder the site is served from. It is only ever looked for, never written:
     * a real robots.txt or llms.txt there is what visitors get, whatever WordPress would have answered.
     *
     * @param string $name File name.
     * @return bool
     */
    private static function in_site_folder( $name ) {
        if ( !function_exists( 'get_home_path' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        return file_exists( get_home_path() . $name );
    }

    /**
     * The address of the sitemap WordPress makes by itself. WordPress is asked for it, because the address depends on
     * the site's permalink setting; there is none while WordPress's sitemaps are switched off.
     *
     * @return string Address, or ''.
     */
    private static function core_sitemap() {
        $server = wp_sitemaps_get_server();
        if ( !$server || !$server->sitemaps_enabled() ) {
            return '';
        }
        return (string) get_sitemap_url( 'index' );
    }

    /**
     * The address of the sitemap the site's SEO plugin makes, asked of that plugin itself where it can say,
     * so the address is right whatever the site's permalink setting.
     *
     * @param string $id Which SEO plugin.
     * @return string Address, or '' when that plugin makes no sitemap.
     */
    private static function plugin_sitemap( $id ) {
        try {
            if ( 'rank-math' === $id ) {
                if ( !in_array( 'sitemap', (array) get_option( 'rank_math_modules', array() ), true ) ) {
                    return '';
                }
                return ( is_callable( array('\\RankMath\\Sitemap\\Router', 'get_base_url') ) ? (string) \RankMath\Sitemap\Router::get_base_url( 'sitemap_index.xml' ) : home_url( '/sitemap_index.xml' ) );
            }
            if ( 'yoast' === $id ) {
                return ( is_callable( array('WPSEO_Sitemaps_Router', 'get_base_url') ) ? (string) WPSEO_Sitemaps_Router::get_base_url( 'sitemap_index.xml' ) : home_url( '/sitemap_index.xml' ) );
            }
            if ( 'seopress' === $id ) {
                return home_url( '/sitemaps.xml' );
                // SEOPress has no function for it; this is the one address it uses
            }
            if ( 'aioseo' === $id || 'tsf' === $id ) {
                return home_url( '/sitemap.xml' );
                // likewise for All in One SEO and The SEO Framework
            }
        } catch ( Throwable $error ) {
            return '';
        }
        return '';
    }

    /**
     * Whether the site lets search engines in at all.
     *
     * @return array
     */
    private static function visible() {
        if ( '0' === (string) get_option( 'blog_public' ) ) {
            return array(
                'id'    => 'visible',
                'group' => 'found',
                'state' => 'bad',
                'title' => __( 'Your site is asking Google to stay away', 'seodozo' ),
                'text'  => __( 'A WordPress setting called "Discourage search engines from indexing this site" is ticked. It is often left on from when a site was being built. While it is on, nothing else on this screen matters.', 'seodozo' ),
                'fix'   => array(
                    'id'    => 'visible',
                    'label' => __( 'Let search engines in', 'seodozo' ),
                ),
            );
        }
        return array(
            'id'    => 'visible',
            'group' => 'found',
            'state' => 'good',
            'title' => __( 'Search engines are allowed in', 'seodozo' ),
            'text'  => __( 'The WordPress setting that hides a whole site from Google is off.', 'seodozo' ),
        );
    }

    /**
     * Where a sitemap might be, the likeliest first.
     *
     * @return array
     */
    private static function sitemap_candidates() {
        $list = array();
        $seo = self::plugin_sitemap( Seodozo_Adapters::current()->id() );
        if ( '' !== $seo ) {
            $list[] = $seo;
        }
        // The sitemap WordPress makes by itself.
        $core = self::core_sitemap();
        if ( '' !== $core ) {
            $list[] = $core;
        }
        return array_values( array_unique( $list ) );
    }

    /**
     * The sitemap: find it, check it answers, and say where it goes.
     *
     * @return array
     */
    private static function sitemap() {
        if ( '0' === (string) get_option( 'blog_public' ) ) {
            return array(
                'id'    => 'sitemap',
                'state' => 'todo',
                'title' => __( 'Your sitemap comes back once search engines are let in', 'seodozo' ),
                'plain' => true,
                'text'  => __( 'A sitemap is the list of your pages that search engines read. WordPress switches it off while the site is hidden. Fix that first, and this is checked again.', 'seodozo' ),
            );
        }
        $found = '';
        $reached = false;
        $failed = 0;
        foreach ( self::sitemap_candidates() as $url ) {
            $got = self::fetch( $url );
            if ( null === $got ) {
                // A site that cannot read itself fails the same way every time. Two tries is enough to know.
                ++$failed;
                if ( $failed >= 2 && !$reached ) {
                    break;
                }
                continue;
            }
            $reached = true;
            if ( 200 === $got['code'] && (false !== stripos( $got['body'], '<sitemapindex' ) || false !== stripos( $got['body'], '<urlset' )) ) {
                $found = $url;
                break;
            }
        }
        $steps = array(
            __( 'Open Google Search Console and choose your site. If your site is not in it yet, add it there first.', 'seodozo' ),
            __( 'Click Sitemaps in the menu on the left.', 'seodozo' ),
            __( 'Under "Add a new sitemap", paste the address shown here and click Submit.', 'seodozo' ),
            __( 'Come back and press "I have done this".', 'seodozo' )
        );
        $link = array(
            'label' => __( 'Open Google Search Console', 'seodozo' ),
            'url'   => 'https://search.google.com/search-console',
        );
        if ( '' !== $found ) {
            update_option( self::SITEMAP, $found, false );
            $done = self::is_done( 'sitemap' );
            $row = array(
                'id'    => 'sitemap',
                'state' => ( $done ? 'good' : 'todo' ),
                'title' => ( $done ? __( 'Your sitemap is working and you have given it to Google', 'seodozo' ) : __( 'Your sitemap is working. Now give it to Google', 'seodozo' ) ),
                'text'  => __( 'A sitemap is the list of your pages that search engines read. Your site makes one by itself and keeps it up to date. Google finds your pages faster when you hand it the address once.', 'seodozo' ),
            );
            $row['copy'] = $found;
            $row['steps'] = ( $done ? array() : $steps );
            $row['link'] = $link;
            $row['done'] = array(
                'id'  => 'sitemap',
                'now' => $done,
            );
            return $row;
        }
        // With no address to try at all (WordPress's own sitemap switched off, and no SEO plugin making one) there is nothing to open by hand.
        $guess = self::sitemap_candidates();
        if ( !$reached && $guess ) {
            $row = array(
                'id'    => 'sitemap',
                'state' => 'todo',
                'title' => __( 'Check your sitemap by hand', 'seodozo' ),
                'text'  => __( 'Your host does not let the site read its own pages, so Seodozo could not check the sitemap from here. Open the address below. If you see a list of links, it is working and you can give that address to Google.', 'seodozo' ),
            );
            $row['copy'] = $guess[0];
            $row['steps'] = $steps;
            $row['link'] = array(
                'label' => __( 'Open the sitemap', 'seodozo' ),
                'url'   => $guess[0],
            );
            return $row;
        }
        delete_option( self::SITEMAP );
        $row = array(
            'id'    => 'sitemap',
            'state' => 'bad',
            'title' => __( 'No working sitemap was found', 'seodozo' ),
            'text'  => __( 'A sitemap is the list of your pages that search engines read. None of the usual addresses on your site answered with one.', 'seodozo' ),
        );
        if ( 'rank-math' === Seodozo_Adapters::current()->id() ) {
            $row['text'] .= ' ' . __( 'Rank Math has its own sitemap, and it is switched off.', 'seodozo' );
            $row['fix'] = array(
                'id'    => 'rm_sitemap',
                'label' => __( 'Switch Rank Math\'s sitemap on', 'seodozo' ),
            );
            $row['steps'] = array(__( 'Or do it yourself: click Rank Math SEO in the left menu, then Dashboard.', 'seodozo' ), __( 'Find the box called Sitemap and click its switch so it turns blue.', 'seodozo' ));
        }
        // Kept as a plain "if" of its own, so the block is recognised and left out of the free edition.
        $other = 'rank-math' !== Seodozo_Adapters::current()->id();
        if ( $other && !$guess ) {
            $row['text'] = __( 'A sitemap is the list of your pages that search engines read. WordPress makes one by itself, but on this site that has been switched off, most likely by another plugin.', 'seodozo' );
            $row['steps'] = array(__( 'Look through your plugins for one with a sitemap setting: an SEO, security or speed plugin. Switch its sitemap on, or switch off its setting that removes the WordPress sitemap.', 'seodozo' ), __( 'Come back and press "Check again".', 'seodozo' ));
            return $row;
        }
        if ( $other ) {
            $row['steps'] = array(__( 'Click Settings, then Permalinks, and click Save Changes without changing anything. That refreshes the addresses WordPress answers.', 'seodozo' ), __( 'Come back and press "Check again".', 'seodozo' ));
            $row['link'] = array(
                'label' => __( 'Open Permalinks', 'seodozo' ),
                'url'   => admin_url( 'options-permalink.php' ),
            );
        }
        return $row;
    }

    /**
     * Read a robots file: does it shut everyone out, and does it name a sitemap.
     *
     * @param string $body The file.
     * @return array blocked, sitemap.
     */
    public static function read_robots( $body ) {
        $everyone = false;
        $fresh = true;
        $blocked = false;
        $allowed = false;
        $sitemap = false;
        foreach ( preg_split( '/\\r\\n|\\r|\\n/', (string) $body ) as $line ) {
            $line = trim( (string) preg_replace( '/#.*$/', '', $line ) );
            if ( '' === $line ) {
                continue;
            }
            if ( preg_match( '/^user-agent\\s*:\\s*(.+)$/i', $line, $m ) ) {
                // Several user-agent lines in a row share the rules that follow.
                if ( $fresh ) {
                    $everyone = false;
                }
                if ( '*' === trim( $m[1] ) ) {
                    $everyone = true;
                }
                $fresh = false;
                continue;
            }
            $fresh = true;
            if ( preg_match( '/^sitemap\\s*:/i', $line ) ) {
                $sitemap = true;
            } elseif ( $everyone && preg_match( '/^disallow\\s*:\\s*\\/\\s*$/i', $line ) ) {
                $blocked = true;
            } elseif ( $everyone && preg_match( '/^allow\\s*:\\s*\\/\\s*$/i', $line ) ) {
                $allowed = true;
            }
        }
        return array(
            'blocked' => $blocked && !$allowed,
            'sitemap' => $sitemap,
        );
    }

    /**
     * The robots file.
     *
     * @return array
     */
    private static function robots() {
        $url = home_url( '/robots.txt' );
        $got = self::fetch( $url );
        $file = self::in_site_folder( 'robots.txt' );
        $open = array(
            'label' => __( 'Open your robots file', 'seodozo' ),
            'url'   => $url,
        );
        if ( null === $got || 200 !== $got['code'] ) {
            $row = array(
                'id'    => 'robots',
                'state' => 'todo',
                'title' => __( 'Check your robots file by hand', 'seodozo' ),
                'text'  => __( 'The robots file tells search engines where they may go. Seodozo could not read yours from here. Open it: if you see a line that says exactly "Disallow: /" under "User-agent: *", it is shutting search engines out and needs changing.', 'seodozo' ),
            );
            $row['link'] = $open;
            return $row;
        }
        $read = self::read_robots( $got['body'] );
        if ( $read['blocked'] ) {
            $row = array(
                'id'    => 'robots',
                'state' => 'bad',
                'title' => __( 'Your robots file shuts every search engine out', 'seodozo' ),
            );
            $row['link'] = $open;
            if ( '0' === (string) get_option( 'blog_public' ) ) {
                $row['text'] = __( 'It says "Disallow: /", because the WordPress setting that hides the site is on. Fixing that setting, above, fixes this too.', 'seodozo' );
            } elseif ( $file ) {
                $row['text'] = __( 'It says "Disallow: /". The file is a real file in your site\'s main folder, which Seodozo will not edit for you.', 'seodozo' );
                $row['steps'] = array(
                    __( 'Log in to your hosting and open its File Manager.', 'seodozo' ),
                    __( 'In your site\'s main folder (the one holding wp-config.php), open robots.txt.', 'seodozo' ),
                    __( 'Change the line "Disallow: /" to "Disallow:" with nothing after it, and save.', 'seodozo' ),
                    __( 'Not sure? Send your host this sentence: "Please change Disallow: / to Disallow: in my robots.txt".', 'seodozo' )
                );
            } else {
                $row['text'] = __( 'It says "Disallow: /". WordPress is not doing this itself, so another plugin is adding it. Look in your SEO or security plugin for a robots.txt editor and remove that line.', 'seodozo' );
            }
            return $row;
        }
        if ( !$read['sitemap'] ) {
            $sitemap = (string) get_option( self::SITEMAP, '' );
            $row = array(
                'id'    => 'robots',
                'state' => 'warn',
                'title' => __( 'Your robots file lets search engines in, but does not point to your sitemap', 'seodozo' ),
                'text'  => __( 'Search engines other than Google find your sitemap through this file. One line fixes it.', 'seodozo' ),
            );
            $row['link'] = $open;
            if ( $file ) {
                // The sitemap Seodozo found; failing that, the one WordPress itself says it makes.
                $known = ( '' !== $sitemap ? $sitemap : self::core_sitemap() );
                /* translators: %s: sitemap address. */
                $line = ( '' !== $known ? sprintf( __( 'Add this line at the end and save: Sitemap: %s', 'seodozo' ), $known ) : __( 'Add a line at the end that says Sitemap: followed by the address of your sitemap, and save.', 'seodozo' ) );
                $row['steps'] = array(__( 'In your hosting File Manager, open robots.txt in your site\'s main folder.', 'seodozo' ), $line);
            } elseif ( '' !== $sitemap ) {
                $row['fix'] = array(
                    'id'    => 'robots_sitemap',
                    'label' => __( 'Add the line for me', 'seodozo' ),
                );
            }
            return $row;
        }
        $row = array(
            'id'    => 'robots',
            'state' => 'good',
            'title' => __( 'Your robots file lets search engines in and points to your sitemap', 'seodozo' ),
            'text'  => __( 'The robots file tells search engines where they may go. Yours is in order.', 'seodozo' ),
        );
        $row['link'] = $open;
        return $row;
    }

    /**
     * The switches inside the SEO plugin that most often go wrong.
     *
     * @return array Rows.
     */
    private static function seo_plugin() {
        $adapter = Seodozo_Adapters::current();
        if ( 'native' === $adapter->id() ) {
            // No SEO plugin: Seodozo does the job itself. Rank Math can still be added beside it by anyone who wants it.
            if ( !self::is_done( 'rankmath_show' ) ) {
                $row = array(
                    'id'    => 'rankmath',
                    'group' => 'found',
                    'state' => 'good',
                    'title' => __( 'Seodozo is working by itself', 'seodozo' ),
                    'text'  => __( 'No other SEO plugin is needed. Seodozo adds your titles, descriptions and sharing details to your pages itself, hides the pages you choose from Google, and sends old addresses on to new ones. It works even better with the free version of Rank Math beside it, which adds more controls for those who want them. Add it whenever you like: Seodozo carries everything it has written across.', 'seodozo' ),
                );
                $row['skip'] = array(
                    'id'    => 'rankmath_show',
                    'now'   => false,
                    'label' => __( 'Show me how to add Rank Math free', 'seodozo' ),
                );
                return array($row);
            }
            $row = array(
                'id'    => 'rankmath',
                'group' => 'found',
                'state' => 'todo',
                'title' => __( 'Adding Rank Math beside Seodozo', 'seodozo' ),
                'text'  => __( 'Seodozo works by itself, and even better with the free version of Rank Math beside it. These are the clicks to add it. Seodozo then writes into Rank Math and checks its switches, and one button here in Housekeeping moves the wording already written across. It is best done once your pages are written.', 'seodozo' ),
            );
            $row['steps'] = array(
                __( 'Click Plugins in the left menu, then Add New Plugin.', 'seodozo' ),
                __( 'In the search box, type Rank Math SEO.', 'seodozo' ),
                __( 'On the box called "Rank Math SEO", click Install Now, then Activate.', 'seodozo' ),
                __( 'Rank Math opens a short setup. The free version is all you need. Finish it, then come back to Seodozo.', 'seodozo' )
            );
            $row['link'] = array(
                'label' => __( 'Find Rank Math in the plugin list', 'seodozo' ),
                'url'   => admin_url( 'plugin-install.php?s=rank%20math%20seo&tab=search&type=term' ),
            );
            $row['skip'] = array(
                'id'    => 'rankmath_show',
                'now'   => true,
                'label' => __( 'Carry on without it', 'seodozo' ),
            );
            return array($row);
        }
        if ( 'rank-math' !== $adapter->id() ) {
            /* translators: %s: name of the SEO plugin. */
            $sd_title = sprintf( __( 'Two switches to check inside %s', 'seodozo' ), $adapter->label() );
            /* translators: %s: name of the SEO plugin. */
            $sd_text = sprintf( __( 'Seodozo cannot read the settings of %s. In its settings, check that its sitemap is switched on, and that none of your content types (Pages, Posts) is set to "noindex", which hides them from Google.', 'seodozo' ), $adapter->label() );
            $row = array(
                'id'    => 'plugin',
                'state' => 'todo',
                'title' => $sd_title,
                'text'  => $sd_text,
            );
            $row['done'] = array(
                'id'  => 'plugin',
                'now' => self::is_done( 'plugin' ),
            );
            return array($row);
        }
        $rows = array();
        $titles = (array) get_option( 'rank-math-options-titles', array() );
        $modules = (array) get_option( 'rank_math_modules', array() );
        $link = array(
            'label' => __( 'Open Rank Math, Titles & Meta', 'seodozo' ),
            'url'   => admin_url( 'admin.php?page=rank-math-options-titles' ),
        );
        if ( isset( $titles['robots_global'] ) && in_array( 'noindex', (array) $titles['robots_global'], true ) ) {
            $row = array(
                'id'    => 'rm_global',
                'state' => 'bad',
                'title' => __( 'Rank Math is set to hide your whole site from Google', 'seodozo' ),
                'text'  => __( 'In Rank Math\'s Titles & Meta settings, "No Index" is ticked for the whole site.', 'seodozo' ),
            );
            $row['steps'] = array(__( 'Click Rank Math SEO in the left menu, then Titles & Meta.', 'seodozo' ), __( 'On the first tab, Global Meta, find Robots Meta.', 'seodozo' ), __( 'Untick "No Index", tick "Index", and click Save Changes.', 'seodozo' ));
            $row['link'] = $link;
            $rows[] = $row;
        }
        $hidden = array();
        foreach ( Seodozo_Scanner::post_types() as $type ) {
            $on = isset( $titles["pt_{$type}_custom_robots"] ) && 'on' === $titles["pt_{$type}_custom_robots"];
            $set = ( isset( $titles["pt_{$type}_robots"] ) ? (array) $titles["pt_{$type}_robots"] : array() );
            if ( $on && in_array( 'noindex', $set, true ) ) {
                $object = get_post_type_object( $type );
                $hidden[] = ( $object ? $object->labels->name : $type );
            }
        }
        if ( $hidden ) {
            /* translators: %s: list of content types, such as Posts, Pages. */
            $sd_title = sprintf( __( 'Rank Math is hiding these from Google: %s', 'seodozo' ), implode( ', ', $hidden ) );
            $row = array(
                'id'    => 'rm_hidden',
                'state' => 'bad',
                'title' => $sd_title,
                'text'  => __( 'In Rank Math\'s Titles & Meta settings, the Robots Meta switch for that kind of content is on, with "No Index" ticked. Every page of that kind is hidden from Google, whatever is written for it.', 'seodozo' ),
            );
            $row['steps'] = array(__( 'Click Rank Math SEO in the left menu, then Titles & Meta.', 'seodozo' ), __( 'In the list of tabs, click the kind of content named above.', 'seodozo' ), __( 'Find the switch ending in "Robots Meta". Either switch it off, or untick "No Index" under it. Click Save Changes.', 'seodozo' ));
            $row['link'] = $link;
            $rows[] = $row;
        }
        if ( !in_array( 'rich-snippet', $modules, true ) ) {
            $row = array(
                'id'    => 'rm_schema',
                'state' => 'warn',
                'title' => __( 'Rank Math\'s Schema switch is off', 'seodozo' ),
                'text'  => __( 'Schema is how a page tells Google what it is: an article, a business, a product. Rank Math can do this for every page but its switch is off. It is worth switching on.', 'seodozo' ),
            );
            $row['fix'] = array(
                'id'    => 'rm_schema',
                'label' => __( 'Switch it on for me', 'seodozo' ),
            );
            $row['steps'] = array(__( 'Or do it yourself: click Rank Math SEO in the left menu, then Dashboard.', 'seodozo' ), __( 'Find the box called Schema (Structured Data) and click its switch so it turns blue.', 'seodozo' ));
            $rows[] = $row;
        }
        if ( empty( $rows ) ) {
            $row = array(
                'id'    => 'rm_ok',
                'state' => 'good',
                'title' => __( 'Rank Math\'s main switches are set right', 'seodozo' ),
                'text'  => __( 'None of your content is set to be hidden from Google in Rank Math\'s Titles & Meta, and its Schema switch is on.', 'seodozo' ),
            );
            $row['link'] = $link;
            $rows[] = $row;
        }
        return $rows;
    }

    /**
     * Pages whose wording sits in Seodozo's own fields while another SEO plugin is the one that gives
     * Google the wording now. It stopped showing the day that plugin was switched on.
     *
     * @return array Post ids.
     */
    public static function left_behind() {
        $own = Seodozo_Adapters::by_id( 'native' );
        if ( !$own || 'native' === Seodozo_Adapters::current()->id() ) {
            return array();
        }
        return array_map( 'intval', array_keys( $own->described_ids() + $own->titled_ids() ) );
    }

    /**
     * The row for that wording: one button moves it to where the site keeps its wording now.
     *
     * @return array Rows: one, or none.
     */
    private static function own_wording() {
        $adapter = Seodozo_Adapters::current();
        $count = count( self::left_behind() );
        $moved = (int) get_transient( 'seodozo_own_moved' );
        if ( 0 === $count && $moved > 0 ) {
            /* translators: 1: number of pages, 2: name of the SEO plugin. */
            $sd_text = sprintf( _n(
                'The wording of %1$s page is now kept in %2$s, where your site looks for it.',
                'The wording of %1$s pages is now kept in %2$s, where your site looks for it.',
                $moved,
                'seodozo'
            ), number_format_i18n( $moved ), $adapter->label() );
            return array(array(
                'id'    => 'own_wording',
                'group' => 'found',
                'state' => 'good',
                'title' => __( 'Your wording was moved across', 'seodozo' ),
                'text'  => $sd_text,
            ));
        }
        if ( 0 === $count ) {
            return array();
        }
        /* translators: %s: number of pages. */
        $sd_title = sprintf( _n(
            'The wording written for %s page has stopped showing',
            'The wording written for %s pages has stopped showing',
            $count,
            'seodozo'
        ), number_format_i18n( $count ) );
        /* translators: %s: name of the SEO plugin. */
        $sd_text = sprintf( __( 'It was written while Seodozo kept your wording itself. %1$s now gives Google your wording and it looks in its own place, so Google is no longer given what was written for these pages. One click moves it across. It only goes into spaces that are empty: where %1$s already has wording for a page, that wording is kept.', 'seodozo' ), $adapter->label() );
        $row = array(
            'id'    => 'own_wording',
            'group' => 'found',
            'state' => 'bad',
            'title' => $sd_title,
            'text'  => $sd_text,
        );
        $row['fix'] = array(
            'id'    => 'own_wording',
            'label' => __( 'Move it across', 'seodozo' ),
        );
        return array($row);
    }

    /**
     * Move that wording across. Only into empty spaces, so nothing written in the other plugin is changed.
     *
     * @return int Pages whose wording was moved.
     */
    private static function move_own_wording() {
        $current = Seodozo_Adapters::current();
        $own = Seodozo_Adapters::by_id( 'native' );
        $moved = 0;
        if ( !$own || 'native' === $current->id() ) {
            return 0;
        }
        foreach ( array_slice( self::left_behind(), 0, 2000 ) as $post_id ) {
            $did = false;
            $desc = $own->get_desc( $post_id );
            $title = $own->get_title( $post_id );
            if ( '' !== $desc ) {
                if ( '' === $current->get_desc( $post_id ) ) {
                    $current->set_desc( $post_id, $desc );
                    $did = true;
                }
                $own->set_desc( $post_id, '' );
            }
            if ( '' !== $title ) {
                if ( '' === $current->get_title( $post_id ) ) {
                    $current->set_title( $post_id, $title );
                    $did = true;
                }
                $own->set_title( $post_id, '' );
            }
            if ( $did ) {
                ++$moved;
            }
            Seodozo_Cache::page( $post_id );
        }
        Seodozo_Scanner::forget();
        set_transient( 'seodozo_own_moved', $moved, HOUR_IN_SECONDS );
        return $moved;
    }

    /**
     * What kind of name the site has.
     *
     * @param string $name The site's name.
     * @return string 'starter' for a name WordPress or a template gives a new site, 'host' for the web address, '' otherwise.
     */
    private static function name_kind( $name ) {
        $plain = strtolower( trim( (string) $name ) );
        $host = strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) );
        $start = array(
            'my wordpress site',
            'my wordpress website',
            'my wordpress blog',
            'my blog',
            'my site',
            'my website',
            'wordpress',
            'site title',
            'a wordpress site',
            'just another wordpress site',
            'test',
            'home',
            'untitled'
        );
        if ( in_array( $plain, $start, true ) ) {
            return 'starter';
        }
        if ( '' !== $plain && in_array( $host, array($plain, 'www.' . $plain), true ) ) {
            return 'host';
        }
        return '';
    }

    /**
     * The site's name.
     *
     * @return array
     */
    private static function title() {
        $name = trim( wp_specialchars_decode( (string) get_option( 'blogname' ), ENT_QUOTES ) );
        $row = array(
            'id'    => 'title',
            'group' => 'look',
        );
        $row['field'] = array(
            'id'     => 'set_title',
            'label'  => __( 'The name of your site or business', 'seodozo' ),
            'value'  => $name,
            'max'    => 70,
            'button' => __( 'Save the name', 'seodozo' ),
        );
        $kind = self::name_kind( $name );
        if ( '' === $name ) {
            $row['state'] = 'bad';
            $row['title'] = __( 'Your site has no name', 'seodozo' );
            $row['text'] = __( 'The site title is the name Google shows above your pages in its results, and the name in the browser tab. Yours is empty. Type the name your customers know you by.', 'seodozo' );
        } elseif ( 'starter' === $kind ) {
            $row['state'] = 'warn';
            /* translators: %s: the site's name. */
            $row['title'] = sprintf( __( 'Your site is called "%s"', 'seodozo' ), $name );
            $row['text'] = __( 'That reads like the name the site was given when it was set up, not the name of a business. This is the name Google shows above your pages in its results. Type the name your customers know you by.', 'seodozo' );
        } elseif ( 'host' === $kind && !self::is_done( 'title_keep' ) ) {
            // A web address can be a real name. The owner decides: type another, or keep this one.
            $row['state'] = 'warn';
            /* translators: %s: the site's name. */
            $row['title'] = sprintf( __( 'Your site is called "%s"', 'seodozo' ), $name );
            $row['text'] = __( 'That is your web address. It may be the name your customers know you by, or it may only be what the site was called when it was set up. This is the name Google shows above your pages in its results. Type a different name and save it, or keep this one.', 'seodozo' );
            $row['done'] = array(
                'id'    => 'title_keep',
                'now'   => false,
                'label' => __( 'Keep this name', 'seodozo' ),
            );
        } elseif ( 'host' === $kind ) {
            $row['state'] = 'good';
            /* translators: %s: the site's name. */
            $row['title'] = sprintf( __( 'Your site is called "%s"', 'seodozo' ), $name );
            $row['text'] = __( 'You chose to keep your web address as your name. This is the name Google shows above your pages in its results, and the name in the browser tab.', 'seodozo' );
        } elseif ( mb_strlen( $name ) > 60 ) {
            $row['state'] = 'warn';
            $row['title'] = __( 'Your site name is long', 'seodozo' );
            /* translators: %s: number of characters. */
            $row['text'] = sprintf( __( 'It is %s characters, and Google cuts names off at about 60. A short name works best. What you do belongs in the tagline, next.', 'seodozo' ), number_format_i18n( mb_strlen( $name ) ) );
        } else {
            $row['state'] = 'good';
            /* translators: %s: the site's name. */
            $row['title'] = sprintf( __( 'Your site is called "%s"', 'seodozo' ), $name );
            $row['text'] = __( 'This is the name Google shows above your pages in its results, and the name in the browser tab.', 'seodozo' );
        }
        return $row;
    }

    /**
     * The tagline.
     *
     * @return array
     */
    private static function tagline() {
        $tagline = trim( wp_specialchars_decode( (string) get_option( 'blogdescription' ), ENT_QUOTES ) );
        // The tagline WordPress used to give every new site, in English and as WordPress's own language files have it.
        // It is read from WordPress's translations directly: it is not a sentence of this plugin's, so it is not passed through this plugin's text domain.
        $stock = 'Just another WordPress site';
        $default = in_array( $tagline, array($stock, (string) get_translations_for_domain( 'default' )->translate( $stock )), true );
        $profile = Seodozo_Store::profile();
        $suggest = ( ('' === $tagline || $default) && !empty( $profile['confirmed'] ) && '' !== trim( (string) $profile['who'] ) ? trim( (string) $profile['who'] ) : '' );
        // "We are a family dentist in Whitby." reads better beside a name as "A family dentist in Whitby."
        if ( preg_match( '/^we are\\s+(.+)$/iu', $suggest, $m ) ) {
            $suggest = mb_strtoupper( mb_substr( $m[1], 0, 1 ) ) . mb_substr( $m[1], 1 );
        }
        $row = array(
            'id'    => 'tagline',
            'group' => 'look',
        );
        $row['field'] = array(
            'id'      => 'set_tagline',
            'label'   => __( 'A few words on what you do', 'seodozo' ),
            'value'   => ( $default ? '' : $tagline ),
            'suggest' => $suggest,
            'hint'    => ( '' !== $suggest ? __( 'Filled in from what you told your assistant about your business. Change it as you like.', 'seodozo' ) : '' ),
            'max'     => 160,
            'button'  => __( 'Save the tagline', 'seodozo' ),
        );
        $what = __( 'The tagline is a few words on what you do. It sits beside your name in the browser tab and often in Google\'s results.', 'seodozo' );
        if ( $default ) {
            $row['state'] = 'warn';
            $row['title'] = __( 'Your site still says "Just another WordPress site"', 'seodozo' );
            $row['text'] = __( 'That is the tagline WordPress starts with, and it can show beside your name on Google.', 'seodozo' ) . ' ' . $what;
        } elseif ( '' === $tagline ) {
            $row['state'] = 'warn';
            $row['title'] = __( 'Your site has no tagline', 'seodozo' );
            $row['text'] = $what;
        } elseif ( mb_strlen( $tagline ) > 120 ) {
            $row['state'] = 'warn';
            $row['title'] = __( 'Your tagline is long', 'seodozo' );
            /* translators: %s: number of characters. */
            $row['text'] = sprintf( __( 'It is %s characters. A tagline works best as one short line, about ten words.', 'seodozo' ), number_format_i18n( mb_strlen( $tagline ) ) ) . ' ' . $what;
        } else {
            $row['state'] = 'good';
            /* translators: %s: the tagline. */
            $row['title'] = sprintf( __( 'Your tagline: "%s"', 'seodozo' ), $tagline );
            $row['text'] = $what;
        }
        return $row;
    }

    /**
     * The site icon.
     *
     * @return array
     */
    private static function icon() {
        $now = ( function_exists( 'has_site_icon' ) && has_site_icon() ? (string) get_site_icon_url( 128 ) : '' );
        $row = array(
            'id'    => 'icon',
            'group' => 'look',
            'pic'   => $now,
        );
        $row['pick'] = array(
            'id'    => 'set_icon',
            'label' => ( '' !== $now ? __( 'Change the picture', 'seodozo' ) : __( 'Choose a picture', 'seodozo' ) ),
            'title' => __( 'Choose your site icon', 'seodozo' ),
            'now'   => $now,
        );
        if ( '' !== $now ) {
            $row['state'] = 'good';
            $row['title'] = __( 'Your site icon is set', 'seodozo' );
            $row['text'] = __( 'This is the small picture in the browser tab, in bookmarks, and beside your name in Google\'s results on phones.', 'seodozo' );
            return $row;
        }
        $row['state'] = 'warn';
        $row['title'] = __( 'Your site has no icon', 'seodozo' );
        $row['text'] = __( 'The site icon is the small picture in the browser tab, in bookmarks, and beside your name in Google\'s results on phones. Without one, people see a blank square. Use a square picture, at least 512 pixels wide and tall. Your logo on a plain background works well.', 'seodozo' );
        $row['steps'] = array(__( 'Or do it yourself: click Settings, then General.', 'seodozo' ), __( 'Beside Site Icon, click "Choose a Site Icon", pick your picture, and click Save Changes at the bottom.', 'seodozo' ));
        return $row;
    }

    /**
     * Where the picture for shared pages is kept on this site.
     *
     * @return string rank-math, yoast, own or guide.
     */
    private static function share_mode() {
        $id = Seodozo_Adapters::current()->id();
        if ( 'rank-math' === $id || 'yoast' === $id ) {
            return $id;
        }
        return ( 'native' === $id ? 'own' : 'guide' );
    }

    /**
     * The picture that goes with a page when it is shared.
     *
     * @return string Address of the picture, or ''.
     */
    public static function share_image() {
        $mode = self::share_mode();
        if ( 'rank-math' === $mode ) {
            $titles = (array) get_option( 'rank-math-options-titles', array() );
            return ( isset( $titles['open_graph_image'] ) ? (string) $titles['open_graph_image'] : '' );
        }
        if ( 'yoast' === $mode ) {
            $social = (array) get_option( 'wpseo_social', array() );
            return ( isset( $social['og_default_image'] ) ? (string) $social['og_default_image'] : '' );
        }
        $id = (int) get_option( self::SHARE, 0 );
        $url = ( $id ? wp_get_attachment_image_url( $id, 'full' ) : '' );
        return ( $url ? (string) $url : '' );
    }

    /**
     * The share picture.
     *
     * @return array
     */
    private static function share() {
        $mode = self::share_mode();
        $what = __( 'When someone shares one of your pages on Facebook, WhatsApp, LinkedIn or X, a picture goes with it. A page with no picture of its own uses this one.', 'seodozo' );
        $row = array(
            'id'    => 'share',
            'group' => 'look',
        );
        if ( 'guide' === $mode ) {
            $label = Seodozo_Adapters::current()->label();
            $done = self::is_done( 'share' );
            $row['state'] = ( $done ? 'good' : 'todo' );
            $row['title'] = ( $done ? __( 'Your picture for shared pages is set', 'seodozo' ) : __( 'Set a picture for when your pages are shared', 'seodozo' ) );
            $row['text'] = $what;
            $row['done'] = array(
                'id'  => 'share',
                'now' => $done,
            );
            if ( !$done ) {
                $row['steps'] = array(
                    /* translators: %s: name of the SEO plugin. */
                    sprintf( __( 'Open the settings of %s and look for a section called Social, Social Networks or Facebook.', 'seodozo' ), $label ),
                    __( 'Find the box for a default image and choose a wide picture, about 1200 by 630 pixels. Save.', 'seodozo' ),
                );
            }
            return $row;
        }
        $now = self::share_image();
        $row['pic'] = $now;
        $row['pic_wide'] = true;
        $row['pick'] = array(
            'id'    => 'set_share',
            'label' => ( '' !== $now ? __( 'Change the picture', 'seodozo' ) : __( 'Choose a picture', 'seodozo' ) ),
            'title' => __( 'Choose the picture for shared pages', 'seodozo' ),
            'now'   => $now,
            'wide'  => true,
        );
        if ( '' !== $now ) {
            $row['state'] = 'good';
            $row['title'] = __( 'Your picture for shared pages is set', 'seodozo' );
            $row['text'] = $what;
        } else {
            $row['state'] = 'warn';
            $row['title'] = __( 'Shared pages have no picture to fall back on', 'seodozo' );
            $row['text'] = $what . ' ' . __( 'Without it, a shared link can show as plain text, which few people click. Choose a wide picture, about 1200 by 630 pixels. A photo of your work or your shopfront with your name on it works well.', 'seodozo' );
        }
        return $row;
    }

    /**
     * The code that proves the site to Google Search Console.
     *
     * @return string
     */
    public static function verify_code() {
        $id = Seodozo_Adapters::current()->id();
        if ( 'rank-math' === $id ) {
            $general = (array) get_option( 'rank-math-options-general', array() );
            return ( isset( $general['google_verify'] ) ? trim( (string) $general['google_verify'] ) : '' );
        }
        if ( 'yoast' === $id ) {
            $yoast = (array) get_option( 'wpseo', array() );
            return ( isset( $yoast['googleverify'] ) ? trim( (string) $yoast['googleverify'] ) : '' );
        }
        return trim( (string) get_option( self::VERIFY, '' ) );
    }

    /**
     * Proving the site to Google.
     *
     * @return array
     */
    private static function verify() {
        $code = self::verify_code();
        $done = self::is_done( 'verify' );
        $what = __( 'Google Search Console is Google\'s free tool that shows how your site is doing in search and tells you when something is wrong. Before it shows you anything, Google needs proof the site is yours.', 'seodozo' );
        $row = array(
            'id'    => 'verify',
            'group' => 'found',
        );
        $row['link'] = array(
            'label' => __( 'Open Google Search Console', 'seodozo' ),
            'url'   => 'https://search.google.com/search-console',
        );
        if ( '' !== $code || $done ) {
            $row['state'] = 'good';
            $row['title'] = ( '' !== $code ? __( 'Your proof for Google Search Console is in place', 'seodozo' ) : __( 'You have proved the site to Google Search Console', 'seodozo' ) );
            $row['text'] = $what . (( '' !== $code ? ' ' . __( 'Your site carries the tag Google asked for. If Search Console still says "not verified", open it and press Verify.', 'seodozo' ) : '' ));
            if ( '' === $code ) {
                $row['done'] = array(
                    'id'  => 'verify',
                    'now' => true,
                );
            }
            return $row;
        }
        $row['state'] = 'todo';
        $row['title'] = __( 'Prove to Google that the site is yours', 'seodozo' );
        $row['text'] = $what . ' ' . __( 'It takes about three minutes, once.', 'seodozo' );
        $row['copy'] = home_url( '/' );
        $row['steps'] = array(
            __( 'Open Google Search Console and sign in with a Google account. Click "Add property".', 'seodozo' ),
            __( 'Choose the box on the right, "URL prefix". Paste your site\'s address, shown here, and click Continue.', 'seodozo' ),
            __( 'Under "Other verification methods", click "HTML tag". Click Copy beside the tag it shows.', 'seodozo' ),
            __( 'Come back here, paste the tag into the box below, and press "Save the tag".', 'seodozo' ),
            __( 'Go back to Search Console and click Verify.', 'seodozo' )
        );
        $row['field'] = array(
            'id'          => 'set_verify',
            'label'       => __( 'Paste the HTML tag from Google here', 'seodozo' ),
            'value'       => '',
            'placeholder' => '<meta name="google-site-verification" content="…" />',
            'max'         => 300,
            'button'      => __( 'Save the tag', 'seodozo' ),
        );
        $row['done'] = array(
            'id'    => 'verify',
            'now'   => false,
            'label' => __( 'I proved it another way', 'seodozo' ),
        );
        return $row;
    }

    /**
     * Breadcrumbs: the trail Google shows in place of a long address.
     *
     * @return array
     */
    private static function breadcrumbs() {
        $adapter = Seodozo_Adapters::current();
        $what = __( 'Breadcrumbs tell Google where a page sits in your site. In its results, Google then shows a tidy trail such as "Home › Services › Teeth whitening" where the long web address would be.', 'seodozo' );
        $row = array(
            'id'    => 'breadcrumbs',
            'group' => 'found',
            'state' => 'good',
            'title' => __( 'Google is told where each page sits in your site', 'seodozo' ),
        );
        // Nothing else on this site adds the trail. Rank Math free can, and so can Seodozo Pro.
        if ( in_array( $adapter->id(), array('native', 'seopress'), true ) ) {
            $row['state'] = 'warn';
            $row['title'] = __( 'Google is not told where each page sits in your site', 'seodozo' );
            $row['text'] = $what . ' ' . __( 'Nothing on this site adds that trail yet. The free Rank Math plugin can add it, and Seodozo switches it on for you once Rank Math is beside it. Seodozo Pro adds the trail to every page by itself.', 'seodozo' );
            return $row;
        }
        if ( 'rank-math' === $adapter->id() ) {
            $general = (array) get_option( 'rank-math-options-general', array() );
            $on = isset( $general['breadcrumbs'] ) && 'on' === $general['breadcrumbs'] || current_theme_supports( 'rank-math-breadcrumbs' );
            if ( $on ) {
                $row['text'] = $what . ' ' . __( 'Rank Math\'s breadcrumbs switch is on.', 'seodozo' );
                return $row;
            }
            $row['state'] = 'warn';
            $row['title'] = __( 'Rank Math\'s breadcrumbs switch is off', 'seodozo' );
            $row['text'] = $what . ' ' . __( 'Rank Math can do this for every page, but its switch starts in the off position. Switching it on changes nothing your visitors see.', 'seodozo' );
            $row['fix'] = array(
                'id'    => 'rm_breadcrumbs',
                'label' => __( 'Switch it on for me', 'seodozo' ),
            );
            $row['steps'] = array(__( 'Or do it yourself: click Rank Math SEO in the left menu, then General Settings.', 'seodozo' ), __( 'Click the Breadcrumbs tab, switch on "Enable breadcrumbs function", and click Save Changes.', 'seodozo' ));
            return $row;
        }
        /* translators: %s: name of the SEO plugin. */
        $row['text'] = $what . ' ' . sprintf( __( '%s adds this to your pages itself.', 'seodozo' ), $adapter->label() );
        return $row;
    }

    /**
     * Local details: what the business card still lacks for a business people visit or call out.
     *
     * @return array Rows.
     */
    private static function local() {
        $rows = array();
        $lines = array();
        // Google Business Profile: outside the site, and only the owner can claim it.
        $skip = self::is_done( 'gbp_skip' );
        $done = self::is_done( 'gbp' );
        $row = array(
            'id'    => 'gbp',
            'group' => 'local',
        );
        if ( $skip ) {
            $row['state'] = 'good';
            $row['title'] = __( 'Google Maps listing: not needed for you', 'seodozo' );
            $row['text'] = __( 'You said customers do not visit you and you do not visit them, so there is no place for Google to list.', 'seodozo' );
            $row['skip'] = array(
                'id'    => 'gbp_skip',
                'now'   => true,
                'label' => __( 'That has changed', 'seodozo' ),
            );
            $rows[] = $row;
            return $rows;
        }
        $row['link'] = array(
            'label' => __( 'Open Google Business Profile', 'seodozo' ),
            'url'   => 'https://business.google.com/',
        );
        $row['done'] = array(
            'id'  => 'gbp',
            'now' => $done,
        );
        if ( $done ) {
            $row['state'] = 'good';
            $row['title'] = __( 'Your business is on Google Maps', 'seodozo' );
            $row['text'] = __( 'You have a Google Business Profile. Keep its name, address and phone number the same as on your site, letter for letter.', 'seodozo' );
            $row['lines'] = array_values( $lines );
            $rows[] = $row;
            return $rows;
        }
        $row['state'] = 'todo';
        $row['title'] = __( 'Put your business on Google Maps', 'seodozo' );
        $row['text'] = __( 'A Google Business Profile is the box with your name, hours, photos and reviews that shows on Google and Google Maps. It is free and separate from your website. For a business with local customers it brings in more than anything else on this screen, and only you can claim it.', 'seodozo' );
        $row['steps'] = array(
            __( 'Open Google Business Profile and sign in with the Google account you want to manage it with.', 'seodozo' ),
            __( 'Type your business name. If Google already lists it, choose it and claim it. If not, add it.', 'seodozo' ),
            ( $lines ? __( 'Enter your details exactly as they are shown here, letter for letter. Google trusts a business more when its name, address and phone match everywhere.', 'seodozo' ) : __( 'Enter your name, address and phone exactly as they appear on your website, letter for letter. Google trusts a business more when they match everywhere.', 'seodozo' ) ),
            __( 'Google then checks the business is real, by phone, text, email or a short video. Follow what it asks.', 'seodozo' ),
            __( 'Come back and press "I have done this".', 'seodozo' )
        );
        $row['lines'] = array_values( $lines );
        $row['skip'] = array(
            'id'    => 'gbp_skip',
            'now'   => false,
            'label' => __( 'Customers do not visit me and I do not visit them', 'seodozo' ),
        );
        $rows[] = $row;
        return $rows;
    }

    /**
     * Photos with no description.
     *
     * @return array
     */
    private static function photos() {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Two counts over the media library, read once when Housekeeping is opened.
        $total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_status = 'inherit' AND post_mime_type LIKE 'image/%'" );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- As above.
        $with = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_wp_attachment_image_alt' AND m.meta_value <> '' WHERE p.post_type = 'attachment' AND p.post_status = 'inherit' AND p.post_mime_type LIKE 'image/%'" );
        $bare = max( 0, $total - $with );
        $row = array(
            'id'    => 'photos',
            'group' => 'basics',
        );
        $what = __( 'A photo\'s description (its "alt text") is how Google knows what a picture shows, and what a screen reader says aloud to someone who cannot see it.', 'seodozo' );
        if ( 0 === $total || 0 === $bare ) {
            $row['state'] = 'good';
            $row['title'] = ( 0 === $total ? __( 'No photos to describe yet', 'seodozo' ) : __( 'Every photo has a description', 'seodozo' ) );
            $row['text'] = $what;
            return $row;
        }
        $row['state'] = 'warn';
        /* translators: 1: number of photos with no description, 2: number of photos. */
        $row['title'] = sprintf( _n(
            '%1$s of your %2$s photo has no description',
            '%1$s of your %2$s photos have no description',
            $total,
            'seodozo'
        ), number_format_i18n( $bare ), number_format_i18n( $total ) );
        $row['text'] = $what . ' ' . sprintf( 
            /* translators: %s: name of the photo add-on. */
            __( 'There are two ways to add them: write them by hand with the steps here, or have %s, our photo add-on, write them for you.', 'seodozo' ),
            self::PHOTO_ADDON
         );
        // Describing photos is done by hand in every edition. Having them written for you is a separate add-on
        // from Dozo Plugins, not part of Seodozo or Seodozo Pro, so nothing here is held back for a plan.
        $row['steps_title'] = __( 'By hand, starting with the photos on your busiest pages:', 'seodozo' );
        $row['steps'] = array(__( 'Click Media in the left menu, then Library.', 'seodozo' ), __( 'Click a photo. On the right, type one plain sentence in the box called "Alternative Text" saying what the photo shows.', 'seodozo' ), __( 'It saves by itself. Use the arrows at the top to move to the next photo.', 'seodozo' ));
        $row['link'] = array(
            'label' => __( 'Open your Media Library', 'seodozo' ),
            'url'   => admin_url( 'upload.php' ),
        );
        $row['extra'] = 'photos';
        // The add-on is sold by Dozo Plugins and is not in the WordPress plugin list. Its page address comes from the
        // Dozo service once it is on sale; until then the screen says it is coming.
        /* translators: %s: number of photos. */
        $sd_lead = sprintf( _n(
            'Rather not write %s description by hand?',
            'Rather not write %s descriptions by hand?',
            $bare,
            'seodozo'
        ), number_format_i18n( $bare ) );
        /* translators: %s: name of the photo add-on. */
        $sd_text = sprintf( __( '%s writes your photo descriptions for you and makes your pictures smaller, so your pages load faster.', 'seodozo' ), self::PHOTO_ADDON );
        $sd_note = __( 'It is a separate add-on from Dozo Plugins: powerful media tools, with nothing to change in your current setup.', 'seodozo' );
        // Said only once there is a page to send anyone to.
        $sd_where = __( 'You get it from dozoplugins.com, not from the WordPress plugin list.', 'seodozo' );
        $row['addon'] = array(
            'name'  => self::PHOTO_ADDON,
            'lead'  => $sd_lead,
            'text'  => $sd_text,
            'note'  => $sd_note,
            'where' => $sd_where,
        );
        /**
         * The "photos with no description" row. The photo add-on uses this to take the row over once it is installed.
         *
         * @param array $row   The row.
         * @param int   $bare  Photos with no description.
         * @param int   $total All photos.
         */
        return (array) apply_filters(
            'seodozo_check_photos',
            $row,
            $bare,
            $total
        );
    }

    /**
     * Small things about the site itself.
     *
     * @return array Rows.
     */
    private static function basics() {
        $rows = array();
        $general = array(
            'label' => __( 'Open General settings', 'seodozo' ),
            'url'   => admin_url( 'options-general.php' ),
        );
        if ( 'https' !== wp_parse_url( home_url( '/' ), PHP_URL_SCHEME ) ) {
            $row = array(
                'id'    => 'https',
                'group' => 'basics',
                'state' => 'warn',
                'title' => __( 'Your site address does not start with https', 'seodozo' ),
                'text'  => __( 'Browsers mark such sites "Not secure" and Google prefers secure ones.', 'seodozo' ),
            );
            $row['steps'] = array(__( 'Ask your host to switch on the free security certificate (SSL) for your site. Most do it in one click.', 'seodozo' ), __( 'Then click Settings, then General, and change both addresses to start with https. Click Save Changes.', 'seodozo' ));
            $row['link'] = $general;
            $rows[] = $row;
        } else {
            $rows[] = array(
                'id'    => 'https',
                'group' => 'basics',
                'state' => 'good',
                'title' => __( 'Your site is secure (https)', 'seodozo' ),
                'text'  => __( 'Browsers show the padlock and Google prefers secure sites.', 'seodozo' ),
            );
        }
        // The two addresses in Settings, General should name the same site.
        $home = wp_parse_url( home_url( '/' ) );
        $site = wp_parse_url( site_url( '/' ) );
        if ( isset( 
            $home['host'],
            $site['host'],
            $home['scheme'],
            $site['scheme']
         ) && (strtolower( $home['host'] ) !== strtolower( $site['host'] ) || $home['scheme'] !== $site['scheme']) ) {
            /* translators: 1: WordPress address, 2: site address. */
            $sd_text = sprintf( __( 'In Settings, General, "WordPress Address" is %1$s and "Site Address" is %2$s. One has www or https and the other does not. Google can treat these as two different sites. Unless your host set this up on purpose, make them the same.', 'seodozo' ), site_url(), home_url() );
            $row = array(
                'id'    => 'address',
                'group' => 'basics',
                'state' => 'warn',
                'title' => __( 'Your two site addresses do not match', 'seodozo' ),
                'text'  => $sd_text,
            );
            $row['steps'] = array(__( 'Click Settings, then General.', 'seodozo' ), __( 'Make "WordPress Address (URL)" and "Site Address (URL)" exactly the same, then click Save Changes. You will be asked to log in again.', 'seodozo' ), __( 'Not sure which is right? Ask your host before changing it. A wrong address here can lock you out.', 'seodozo' ));
            $row['link'] = $general;
            $rows[] = $row;
        }
        if ( '' === (string) get_option( 'permalink_structure' ) ) {
            $row = array(
                'id'    => 'permalinks',
                'group' => 'basics',
                'state' => 'warn',
                'title' => __( 'Your page addresses are numbers, not words', 'seodozo' ),
                'text'  => __( 'Addresses like /?p=123 tell people and Google nothing. Addresses with the page name in them are clearer. Changing this changes every address on the site, so do it early in a site\'s life.', 'seodozo' ),
            );
            $row['steps'] = array(__( 'Click Settings, then Permalinks.', 'seodozo' ), __( 'Choose "Post name" and click Save Changes.', 'seodozo' ));
            $row['link'] = array(
                'label' => __( 'Open Permalinks', 'seodozo' ),
                'url'   => admin_url( 'options-permalink.php' ),
            );
            $rows[] = $row;
        } else {
            $rows[] = array(
                'id'    => 'permalinks',
                'group' => 'basics',
                'state' => 'good',
                'title' => __( 'Your page addresses use words', 'seodozo' ),
                'text'  => __( 'An address with the page\'s name in it tells people and Google what the page is about.', 'seodozo' ),
            );
        }
        $rows[] = self::xmlrpc();
        $rows[] = self::photos();
        return $rows;
    }

    /**
     * Hidden archives, category descriptions, addresses that lead nowhere, and llms.txt.
     *
     * @return array Rows.
     */
    private static function extras() {
        $rows = array();
        $native = 'native' === Seodozo_Adapters::current()->id();
        $posts = (int) wp_count_posts( 'post' )->publish;
        // Date and author pages: only Seodozo's to decide when no SEO plugin is running, and only worth it on a site with posts.
        if ( $native && $posts > 0 ) {
            $row = array(
                'id'    => 'archives',
                'group' => 'found',
            );
            if ( Seodozo_Extras::archives_off() ) {
                $row['state'] = 'good';
                $row['title'] = __( 'Date and author pages are kept out of Google', 'seodozo' );
                $row['text'] = __( 'WordPress lists your posts again by month, and by author when there is only one. Google is asked to leave those copies out. Your posts and your category pages are still listed as normal.', 'seodozo' );
                $row['skip'] = array(
                    'id'    => 'archives',
                    'now'   => true,
                    'label' => __( 'Let Google list them again', 'seodozo' ),
                );
            } else {
                $row['state'] = 'todo';
                $row['title'] = __( 'WordPress makes extra pages Google does not need', 'seodozo' );
                $row['text'] = __( 'WordPress lists your posts again by month, and by author. On most sites those pages only repeat what is already there, and Google can read them as thin copies of your real pages. Seodozo can ask Google to leave them out. Your posts and your category pages are not touched.', 'seodozo' );
                $row['done'] = array(
                    'id'    => 'archives',
                    'now'   => false,
                    'label' => __( 'Keep them out of Google', 'seodozo' ),
                );
            }
            $rows[] = $row;
        }
        // Category pages.
        $cats = ( $posts > 0 ? Seodozo_Extras::categories() : array(
            'total' => 0,
        ) );
        if ( $cats['total'] > 0 ) {
            $row = array(
                'id'    => 'categories',
                'group' => 'found',
            );
            if ( 0 === $cats['bare'] ) {
                $row['state'] = 'good';
                $row['title'] = __( 'Every category has a description', 'seodozo' );
                $row['text'] = __( 'A category page lists your posts on one subject. Its description is what Google shows for that page.', 'seodozo' );
            } else {
                $row['state'] = 'todo';
                /* translators: 1: categories with no description, 2: categories in all. */
                $row['title'] = sprintf( _n(
                    '%1$s of your %2$s category has no description',
                    '%1$s of your %2$s categories have no description',
                    $cats['total'],
                    'seodozo'
                ), number_format_i18n( $cats['bare'] ), number_format_i18n( $cats['total'] ) );
                /* translators: %s: names of categories. */
                $row['text'] = __( 'A category page lists your posts on one subject. Its description is what Google shows for that page. Without one, Google picks a few words by itself.', 'seodozo' ) . ' ' . sprintf( __( 'Missing one: %s.', 'seodozo' ), implode( ', ', $cats['names'] ) . (( $cats['bare'] > count( $cats['names'] ) ? '…' : '' )) );
                $row['steps'] = array(
                    __( 'Click Posts in the left menu, then Categories.', 'seodozo' ),
                    __( 'Click the name of a category.', 'seodozo' ),
                    __( 'In the box called Description, type a sentence or two saying what the posts in it are about.', 'seodozo' ),
                    __( 'Click Update. Do the same for the others, then come back here and press Check again.', 'seodozo' )
                );
                $row['link'] = array(
                    'label' => __( 'Open your categories', 'seodozo' ),
                    'url'   => admin_url( 'edit-tags.php?taxonomy=category' ),
                );
            }
            $rows[] = $row;
        }
        // Addresses that lead nowhere, and old addresses sent on.
        $misses = count( Seodozo_Extras::misses() );
        $sent = count( Seodozo_Extras::redirects() );
        $row = array(
            'id'    => 'moved',
            'group' => 'found',
        );
        /* translators: %s: number of old addresses. */
        $going = ( $sent ? ' ' . sprintf( _n(
            '%s old address is being sent on to its new page.',
            '%s old addresses are being sent on to their new pages.',
            $sent,
            'seodozo'
        ), number_format_i18n( $sent ) ) : '' );
        if ( $misses > 0 ) {
            $row['state'] = 'warn';
            /* translators: %s: number of addresses. */
            $row['title'] = sprintf( _n(
                '%s address on your site leads nowhere',
                '%s addresses on your site lead nowhere',
                $misses,
                'seodozo'
            ), number_format_i18n( $misses ) );
            $row['text'] = __( 'People or Google asked for these and got "page not found". Usually a page was renamed or deleted. Send each one on to the page that replaced it, so nobody is lost and Google passes the old page\'s standing to the new one.', 'seodozo' ) . $going;
        } else {
            $row['state'] = 'good';
            $row['title'] = __( 'No broken addresses', 'seodozo' );
            $row['text'] = __( 'Seodozo notes every address on your site that leads nowhere, so you can send it on to the right page.', 'seodozo' ) . $going;
        }
        $row['open'] = array(
            'view'  => 'moved',
            'label' => ( $misses > 0 ? __( 'See them and send them on', 'seodozo' ) : __( 'Send an old address to a new page', 'seodozo' ) ),
        );
        $rows[] = $row;
        // llms.txt.
        $row = array(
            'id'    => 'llms',
            'group' => 'found',
        );
        // With the switch on, the address is read back to see that the site really gives it out.
        $llms_on = Seodozo_Extras::llms_on();
        $llms_got = ( $llms_on ? self::fetch( home_url( '/llms.txt' ) ) : null );
        if ( self::in_site_folder( 'llms.txt' ) ) {
            $row['state'] = 'good';
            $row['title'] = __( 'You have an llms.txt file', 'seodozo' );
            $row['text'] = __( 'It is the file AI assistants such as ChatGPT and Claude look for to learn what a site is about. Yours is a real file in your site\'s main folder, put there by hand or by another plugin, so that is the one given out and Seodozo leaves it alone.', 'seodozo' );
        } elseif ( $llms_on && null !== $llms_got && (200 !== $llms_got['code'] || 0 !== strpos( ltrim( $llms_got['body'] ), '#' )) ) {
            // Switched on, yet the address does not give it out: said plainly, with the way to put it right.
            $row['state'] = 'warn';
            $row['title'] = __( 'llms.txt is switched on, but your site is not giving it out', 'seodozo' );
            $row['link'] = array(
                'label' => __( 'Open the address', 'seodozo' ),
                'url'   => home_url( '/llms.txt' ),
            );
            if ( '' === (string) get_option( 'permalink_structure' ) ) {
                $row['text'] = __( 'Seodozo answers for the address llms.txt through WordPress, and WordPress can only do that on a site that uses named page addresses. Yours uses the plain kind, which end in ?p=123.', 'seodozo' );
                $row['steps'] = array(__( 'In the WordPress menu open Settings, then Permalinks.', 'seodozo' ), __( 'Choose "Post name" and press Save Changes.', 'seodozo' ), __( 'Come back here and press "Check again".', 'seodozo' ));
            } else {
                $row['text'] = __( 'Seodozo answers for the address llms.txt through WordPress, but on this site something answers first: your server, a caching plugin, or another plugin.', 'seodozo' );
                $row['steps'] = array(__( 'If you use a caching plugin, clear its cache, then press "Check again" here.', 'seodozo' ), __( 'Still the same? Send your host this sentence: "Please pass requests for /llms.txt to WordPress, the same as a page that does not exist as a file."', 'seodozo' ));
            }
            $row['skip'] = array(
                'id'    => 'llms',
                'now'   => true,
                'label' => __( 'Switch it off', 'seodozo' ),
            );
        } elseif ( $llms_on ) {
            $row['state'] = 'good';
            $row['title'] = __( 'AI assistants are told what your site is about', 'seodozo' );
            $row['text'] = __( 'Seodozo gives out llms.txt, which AI assistants such as ChatGPT and Claude look for. It holds your site\'s name and the descriptions of your pages, and it keeps itself up to date. Nothing is written to your server: WordPress answers for the address.', 'seodozo' );
            $row['link'] = array(
                'label' => __( 'See the file', 'seodozo' ),
                'url'   => home_url( '/llms.txt' ),
            );
            $row['skip'] = array(
                'id'    => 'llms',
                'now'   => true,
                'label' => __( 'Switch it off', 'seodozo' ),
            );
        } else {
            $row['state'] = 'todo';
            $row['title'] = __( 'Tell AI assistants what your site is about', 'seodozo' );
            $row['text'] = __( 'ChatGPT, Claude and other AI assistants look for a file called llms.txt. Seodozo can make it from your site\'s name and the descriptions of your pages, and keep it up to date. It only repeats what is already public on your site.', 'seodozo' );
            $row['done'] = array(
                'id'    => 'llms',
                'now'   => false,
                'label' => __( 'Switch it on', 'seodozo' ),
            );
        }
        $rows[] = $row;
        return $rows;
    }

    /**
     * XML-RPC: an old way for other programs to sign in to WordPress.
     *
     * @return array
     */
    private static function xmlrpc() {
        $row = array(
            'id'    => 'xmlrpc',
            'group' => 'basics',
        );
        $what = __( 'XML-RPC is an old way for other programs to sign in to WordPress. Most sites never use it, and it is a door attackers try over and over. A site that gets broken into can drop out of Google quickly.', 'seodozo' );
        if ( '1' === (string) get_option( self::XMLRPC, '' ) ) {
            $row['state'] = 'good';
            $row['title'] = __( 'XML-RPC is closed', 'seodozo' );
            $row['text'] = __( 'You closed it from here. The WordPress phone app and Jetpack are the usual things that need it. If one of those stops working, open it again.', 'seodozo' );
            $row['skip'] = array(
                'id'    => 'xmlrpc',
                'now'   => true,
                'label' => __( 'Open it again', 'seodozo' ),
            );
            return $row;
        }
        /** This filter is documented in wp-includes/class-wp-xmlrpc-server.php */
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- A WordPress core filter, read to see whether XML-RPC is open.
        if ( !apply_filters( 'xmlrpc_enabled', true ) ) {
            $row['state'] = 'good';
            $row['title'] = __( 'XML-RPC is closed', 'seodozo' );
            $row['text'] = __( 'Another plugin on this site has already closed it.', 'seodozo' ) . ' ' . $what;
            return $row;
        }
        if ( class_exists( 'Jetpack' ) ) {
            $row['state'] = 'good';
            $row['title'] = __( 'XML-RPC is open because Jetpack needs it', 'seodozo' );
            $row['text'] = __( 'Jetpack talks to your site through XML-RPC, so it is left as it is.', 'seodozo' );
            return $row;
        }
        $row['state'] = 'todo';
        $row['title'] = __( 'XML-RPC is open', 'seodozo' );
        $row['text'] = $what . ' ' . __( 'Close it unless you use the WordPress phone app or Jetpack. You can open it again from here at any time.', 'seodozo' );
        $row['done'] = array(
            'id'    => 'xmlrpc',
            'now'   => false,
            'label' => __( 'Close it', 'seodozo' ),
        );
        return $row;
    }

    /**
     * The short name of a check, for the scorecard.
     *
     * @param string $id Check.
     * @return string
     */
    private static function short( $id ) {
        $names = array(
            'visible'        => __( 'Open to Google', 'seodozo' ),
            'sitemap'        => __( 'Sitemap', 'seodozo' ),
            'robots'         => __( 'Robots file', 'seodozo' ),
            'robots_sitemap' => __( 'Sitemap in robots file', 'seodozo' ),
            'verify'         => __( 'Search Console', 'seodozo' ),
            'plugin'         => __( 'SEO plugin switches', 'seodozo' ),
            'rankmath'       => __( 'SEO plugin', 'seodozo' ),
            'own_wording'    => __( 'Wording carried across', 'seodozo' ),
            'rm_ok'          => __( 'Rank Math switches', 'seodozo' ),
            'rm_global'      => __( 'Site not hidden', 'seodozo' ),
            'rm_hidden'      => __( 'Nothing hidden by mistake', 'seodozo' ),
            'rm_schema'      => __( 'Schema switched on', 'seodozo' ),
            'rm_sitemap'     => __( 'Rank Math sitemap', 'seodozo' ),
            'rm_breadcrumbs' => __( 'Breadcrumbs', 'seodozo' ),
            'breadcrumbs'    => __( 'Breadcrumbs', 'seodozo' ),
            'title'          => __( 'Site name', 'seodozo' ),
            'tagline'        => __( 'Tagline', 'seodozo' ),
            'icon'           => __( 'Site icon', 'seodozo' ),
            'share'          => __( 'Sharing picture', 'seodozo' ),
            'card'           => __( 'Business card (schema)', 'seodozo' ),
            'local'          => __( 'Local details', 'seodozo' ),
            'gbp'            => __( 'Google Maps listing', 'seodozo' ),
            'https'          => __( 'Secure address (https)', 'seodozo' ),
            'address'        => __( 'Site addresses match', 'seodozo' ),
            'permalinks'     => __( 'Page addresses', 'seodozo' ),
            'photos'         => __( 'Photo descriptions', 'seodozo' ),
            'xmlrpc'         => __( 'XML-RPC closed', 'seodozo' ),
            'archives'       => __( 'Date and author pages', 'seodozo' ),
            'categories'     => __( 'Category descriptions', 'seodozo' ),
            'moved'          => __( 'Broken addresses', 'seodozo' ),
            'llms'           => __( 'AI guide (llms.txt)', 'seodozo' ),
        );
        return ( isset( $names[$id] ) ? $names[$id] : '' );
    }

    /**
     * The parts of Housekeeping, in the order they are shown.
     *
     * @return array
     */
    public static function groups() {
        return array(
            'look'   => array(
                'title' => __( 'Your name and look', 'seodozo' ),
                'text'  => __( 'What people see of you before they ever reach your site.', 'seodozo' ),
            ),
            'found'  => array(
                'title' => __( 'Being found', 'seodozo' ),
                'text'  => __( 'Whether Google can get in, read your pages and list them.', 'seodozo' ),
            ),
            'local'  => array(
                'title' => __( 'Who and where you are', 'seodozo' ),
                'text'  => __( 'Your business details, for Google and for Google Maps.', 'seodozo' ),
            ),
            'basics' => array(
                'title' => __( 'Site basics', 'seodozo' ),
                'text'  => __( 'Small things about the site itself.', 'seodozo' ),
            ),
        );
    }

    /**
     * Every check, part by part, the most serious first within each part.
     *
     * @param bool $network Whether to include the checks that read the site's own pages. Without them the list is instant.
     * @return array
     */
    public static function all( $network = true ) {
        // What tells Google how the site is laid out and who is behind it. The business card is Seodozo Pro's.
        $schema = array(self::breadcrumbs());
        $rows = array_merge(
            array(
                self::title(),
                self::tagline(),
                self::icon(),
                self::share()
            ),
            array(self::visible(), self::verify()),
            // These two read the site's own pages over the network, which takes a moment.
            ( $network ? array(self::sitemap(), self::robots()) : array() ),
            self::seo_plugin(),
            self::own_wording(),
            $schema,
            self::local(),
            self::basics(),
            self::extras()
        );
        $part = array_flip( array_keys( self::groups() ) );
        $rank = array(
            'bad'  => 0,
            'warn' => 1,
            'todo' => 2,
            'good' => 3,
        );
        $keep = array();
        foreach ( $rows as $i => $row ) {
            if ( !isset( $row['group'] ) ) {
                $row['group'] = 'found';
            }
            $row['short'] = self::short( $row['id'] );
            $keep[] = array(
                $part[$row['group']],
                $rank[$row['state']],
                $i,
                $row
            );
        }
        usort( $keep, function ( $a, $b ) {
            foreach ( array(0, 1, 2) as $k ) {
                if ( $a[$k] !== $b[$k] ) {
                    return $a[$k] - $b[$k];
                }
            }
            return 0;
        } );
        $rows = array_map( function ( $entry ) {
            return $entry[3];
        }, $keep );
        // Dozo Health, in the bar at the top of the screen, counts these.
        if ( $network ) {
            Seodozo_Health::tally( $rows );
        }
        return $rows;
    }

    /**
     * Whether the owner has said a job is done.
     *
     * @param string $id Job.
     * @return bool
     */
    private static function is_done( $id ) {
        $done = (array) get_option( self::DONE, array() );
        return !empty( $done[$id] );
    }

    /**
     * Record that the owner has done a job, or take that back.
     *
     * @param string $id  Job.
     * @param bool   $now Done or not.
     */
    public static function mark( $id, $now ) {
        self::quick( $id );
        // Kept by themselves and loaded with the site's other settings, because every page load asks for them.
        $own = array(
            'xmlrpc'   => self::XMLRPC,
            'archives' => Seodozo_Extras::ARCHIVES,
            'llms'     => Seodozo_Extras::LLMS,
        );
        if ( 'llms' === $id ) {
            Seodozo_Extras::llms_switch( $now );
            return;
        }
        if ( isset( $own[$id] ) ) {
            update_option( $own[$id], ( $now ? '1' : '0' ), true );
            return;
        }
        if ( !in_array( $id, array(
            'sitemap',
            'plugin',
            'verify',
            'share',
            'gbp',
            'gbp_skip',
            'rankmath_show',
            'title_keep'
        ), true ) ) {
            return;
        }
        $done = (array) get_option( self::DONE, array() );
        if ( $now ) {
            $done[$id] = 1;
        } else {
            unset($done[$id]);
        }
        update_option( self::DONE, $done, false );
    }

    /**
     * Check a picture the owner chose from the Media Library.
     *
     * @param int  $id   Attachment.
     * @param bool $icon Whether it is for the site icon (square) or for shared pages (wide).
     * @return true|WP_Error
     */
    private static function picture_ok( $id, $icon ) {
        $meta = ( $id && wp_attachment_is_image( $id ) ? wp_get_attachment_metadata( $id ) : false );
        $w = ( is_array( $meta ) && isset( $meta['width'] ) ? (int) $meta['width'] : 0 );
        $h = ( is_array( $meta ) && isset( $meta['height'] ) ? (int) $meta['height'] : 0 );
        if ( !$w || !$h ) {
            return new WP_Error('seodozo_fix', __( 'That is not a picture Seodozo can use. Choose a JPG, PNG or WebP picture from your Media Library.', 'seodozo' ));
        }
        if ( $icon ) {
            if ( min( $w, $h ) < 512 ) {
                /* translators: 1: width, 2: height. */
                return new WP_Error('seodozo_fix', sprintf( __( 'That picture is %1$s by %2$s pixels. A site icon needs to be at least 512 wide and 512 tall, or it looks blurred. Please choose a bigger one.', 'seodozo' ), $w, $h ));
            }
            if ( abs( $w - $h ) > 0.06 * max( $w, $h ) ) {
                /* translators: 1: width, 2: height. */
                return new WP_Error('seodozo_fix', sprintf( __( 'That picture is %1$s by %2$s pixels. A site icon has to be square, the same width as height, or it gets squashed. Please choose a square one.', 'seodozo' ), $w, $h ));
            }
            return true;
        }
        if ( $w < 600 || $h < 315 ) {
            /* translators: 1: width, 2: height. */
            return new WP_Error('seodozo_fix', sprintf( __( 'That picture is %1$s by %2$s pixels, which is too small to show when a page is shared. Please choose one at least 600 wide, and best of all 1200 by 630.', 'seodozo' ), $w, $h ));
        }
        return true;
    }

    /**
     * Put something right that Seodozo is able to.
     *
     * @param string $id    Which fix.
     * @param string $value What the owner typed or chose, for the fixes that need it.
     * @return true|WP_Error
     */
    public static function fix( $id, $value = '' ) {
        $value = ( is_scalar( $value ) ? trim( (string) $value ) : '' );
        self::quick( $id );
        // While the whole site is hidden from Google, nothing else matters.
        if ( 'visible' === $id ) {
            update_option( 'blog_public', '1' );
            return true;
        }
        if ( 'own_wording' === $id ) {
            self::move_own_wording();
            return true;
        }
        if ( 'set_title' === $id || 'set_tagline' === $id ) {
            $text = mb_substr( sanitize_text_field( $value ), 0, ( 'set_title' === $id ? 70 : 160 ) );
            if ( '' === $text ) {
                return new WP_Error('seodozo_fix', ( 'set_title' === $id ? __( 'Type a name first.', 'seodozo' ) : __( 'Type a few words first.', 'seodozo' ) ));
            }
            if ( 'set_title' === $id ) {
                $old = trim( wp_specialchars_decode( (string) get_option( 'blogname' ), ENT_QUOTES ) );
                if ( $text === $old ) {
                    // Saving the name the site already has is the owner saying "this is my name".
                    if ( 'starter' === self::name_kind( $text ) ) {
                        return new WP_Error('seodozo_fix', __( 'That is the name the site was given when it was set up, so nothing has changed. Type the name your customers know you by, then save.', 'seodozo' ));
                    }
                    if ( 'host' === self::name_kind( $text ) ) {
                        self::mark( 'title_keep', true );
                    }
                    return true;
                }
                // A new name is a new decision.
                self::mark( 'title_keep', false );
            }
            update_option( ( 'set_title' === $id ? 'blogname' : 'blogdescription' ), $text );
            return true;
        }
        if ( 'set_icon' === $id ) {
            $ok = self::picture_ok( (int) $value, true );
            if ( is_wp_error( $ok ) ) {
                return $ok;
            }
            update_option( 'site_icon', (int) $value );
            return true;
        }
        if ( 'set_share' === $id ) {
            $ok = self::picture_ok( (int) $value, false );
            if ( is_wp_error( $ok ) ) {
                return $ok;
            }
            $url = (string) wp_get_attachment_image_url( (int) $value, 'full' );
            $mode = self::share_mode();
            if ( 'rank-math' === $mode ) {
                $titles = (array) get_option( 'rank-math-options-titles', array() );
                $titles['open_graph_image'] = $url;
                $titles['open_graph_image_id'] = (int) $value;
                update_option( 'rank-math-options-titles', $titles );
            } elseif ( 'yoast' === $mode ) {
                $social = (array) get_option( 'wpseo_social', array() );
                $social['og_default_image'] = $url;
                $social['og_default_image_id'] = (int) $value;
                update_option( 'wpseo_social', $social );
            } else {
                update_option( self::SHARE, (int) $value, false );
            }
            return true;
        }
        if ( 'set_verify' === $id ) {
            // Take the whole tag Google gives, or the code by itself.
            $code = $value;
            if ( preg_match( '/content\\s*=\\s*["\']([^"\']+)["\']/i', $value, $m ) ) {
                $code = $m[1];
            }
            $code = trim( $code );
            if ( !preg_match( '/^[A-Za-z0-9_\\-]{20,120}$/', $code ) ) {
                return new WP_Error('seodozo_fix', __( 'That does not look like the tag from Google. In Search Console choose "HTML tag", click Copy, and paste the whole line here. It starts with <meta name="google-site-verification".', 'seodozo' ));
            }
            $adapter = Seodozo_Adapters::current()->id();
            if ( 'rank-math' === $adapter ) {
                $general = (array) get_option( 'rank-math-options-general', array() );
                $general['google_verify'] = $code;
                update_option( 'rank-math-options-general', $general );
            } elseif ( 'yoast' === $adapter ) {
                $yoast = (array) get_option( 'wpseo', array() );
                $yoast['googleverify'] = $code;
                update_option( 'wpseo', $yoast );
            } else {
                update_option( self::VERIFY, $code, false );
            }
            return true;
        }
        if ( 'rm_breadcrumbs' === $id ) {
            if ( 'rank-math' !== Seodozo_Adapters::current()->id() ) {
                return new WP_Error('seodozo_fix', __( 'That cannot be fixed from here.', 'seodozo' ));
            }
            $general = (array) get_option( 'rank-math-options-general', array() );
            $general['breadcrumbs'] = 'on';
            update_option( 'rank-math-options-general', $general );
            return true;
        }
        if ( 'robots_sitemap' === $id ) {
            update_option( self::ROBOTS, 1, false );
            return true;
        }
        if ( 'rm_sitemap' === $id || 'rm_schema' === $id ) {
            $module = ( 'rm_sitemap' === $id ? 'sitemap' : 'rich-snippet' );
            // Rank Math's own way of switching one of its modules on.
            if ( !class_exists( '\\RankMath\\Helper' ) || !method_exists( '\\RankMath\\Helper', 'update_modules' ) ) {
                return new WP_Error('seodozo_fix', __( 'Rank Math would not take the change from here. Please use the steps shown instead.', 'seodozo' ));
            }
            \RankMath\Helper::update_modules( array(
                $module => 'on',
            ) );
            if ( !in_array( $module, (array) get_option( 'rank_math_modules', array() ), true ) ) {
                return new WP_Error('seodozo_fix', __( 'Rank Math would not take the change from here. Please use the steps shown instead.', 'seodozo' ));
            }
            // Tell Rank Math the way its own switch does, and have it refresh the site's addresses on the next page load.
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.ValidHookName.UseUnderscores -- Rank Math's own action, named by Rank Math.
            do_action( 'rank_math/module_changed', $module, 'on' );
            if ( method_exists( '\\RankMath\\Helper', 'schedule_flush_rewrite' ) ) {
                \RankMath\Helper::schedule_flush_rewrite();
            } else {
                delete_option( 'rewrite_rules' );
            }
            return true;
        }
        return new WP_Error('seodozo_fix', __( 'That cannot be fixed from here.', 'seodozo' ));
    }

}
