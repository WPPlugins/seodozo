<?php

/**
 * Text: tidying wording so it is safe and the right length. Used for what the
 * owner types by hand as much as for what the assistant writes.
 *
 * @package Seodozo
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Text clean-up.
 */
class Seodozo_Text {
    const TITLE_MAX = 60;

    const DESC_MAX = 170;

    /**
     * Plain text: no markup, no stray quotes, no dashes between clauses.
     *
     * @param string $text Text.
     * @param int    $max  Hard limit in characters.
     * @return string
     */
    public static function clean( $text, $max ) {
        $text = html_entity_decode( (string) $text, ENT_QUOTES, 'UTF-8' );
        $text = wp_strip_all_tags( $text, true );
        $text = str_replace( array('<', '>'), ' ', $text );
        $text = wp_check_invalid_utf8( $text, true );
        $text = preg_replace( '/\\s*[\\x{2014}\\x{2013}]\\s*/u', ', ', $text );
        $text = preg_replace( '/\\s+-\\s+/u', ', ', $text );
        $text = preg_replace( '/!+/u', '.', $text );
        $text = preg_replace( '/\\s+/u', ' ', $text );
        $text = preg_replace( '/\\s+([,.;:])/u', '$1', $text );
        $text = preg_replace( '/,\\s*,/u', ',', $text );
        $text = preg_replace( '/\\.{2,}/u', '.', $text );
        $text = trim( (string) $text, " \t\n\r\x00\v\"'`" );
        $text = trim( (string) preg_replace( '/^[\\x{201C}\\x{201D}\\x{2018}\\x{2019}]+|[\\x{201C}\\x{201D}\\x{2018}\\x{2019}]+$/u', '', $text ) );
        return self::cut( $text, $max );
    }

    /**
     * Hard cut.
     *
     * @param string $text Text.
     * @param int    $max  Limit.
     * @return string
     */
    private static function cut( $text, $max ) {
        return mb_substr( (string) $text, 0, $max );
    }

}
