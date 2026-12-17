<?php
/**
 * Stops request data printed by ShopLentor blocks and Elementor widgets from being run as a shortcode.
 *
 * Block output (do_blocks, priority 9) and Elementor page output are printed before WordPress core runs
 * do_shortcode() on the_content (priority 11), and core also runs shortcodes found inside HTML attributes.
 * Some of our markup reflects the request inside attributes: the search box value, and the hidden fields
 * WooCommerce adds to the sorting and price forms (wc_query_string_form_fields() echoes every $_GET value).
 * A visitor could put "[any_shortcode]" in the URL and the server would run it.
 *
 * When the request has a "[" or "]" in any key or value, or an array parameter, this class encodes the brackets inside HTML attributes of
 * our block and widget output. Browsers decode the entities, so forms and scripts see the same values.
 * Requests without brackets are not touched at all.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

class WooLentor_Shortcode_Guard {

    /**
     * Cached result of request_has_brackets().
     * @var bool|null
     */
    private static $request_has_brackets = null;

    public static function init() {
        add_filter( 'render_block', [ __CLASS__, 'filter_block' ], 99, 2 );
        add_filter( 'elementor/widget/render_content', [ __CLASS__, 'filter_widget' ], 99, 2 );
    }

    /**
     * ShopLentor Gutenberg blocks.
     */
    public static function filter_block( $block_content, $block ) {
        if ( empty( $block['blockName'] ) || 0 !== strpos( $block['blockName'], 'woolentor/' ) ) {
            return $block_content;
        }
        return self::maybe_encode( $block_content );
    }

    /**
     * ShopLentor Elementor widgets (free and pro).
     */
    public static function filter_widget( $widget_content, $widget ) {
        if ( ! is_object( $widget ) || ! method_exists( $widget, 'get_name' ) ) {
            return $widget_content;
        }
        $name = (string) $widget->get_name();
        if ( 0 !== strpos( $name, 'wl-' ) && 0 !== strpos( $name, 'woolentor-' ) && 0 !== strpos( $name, 'wb-' ) ) {
            return $widget_content;
        }
        return self::maybe_encode( $widget_content );
    }

    /**
     * Encode the brackets inside HTML attributes, only when the request carries brackets.
     *
     * @param  string $html
     * @return string
     */
    public static function maybe_encode( $html ) {
        if ( ! is_string( $html ) || false === strpos( $html, '[' ) || ! self::request_has_brackets() ) {
            return $html;
        }

        $encoded = preg_replace_callback(
            '#<script\b.*?</script>|<style\b.*?</style>|<[a-zA-Z][^<>]*>#is',
            function( $match ) {
                // Leave inline scripts and styles as they are.
                if ( 0 === stripos( $match[0], '<script' ) || 0 === stripos( $match[0], '<style' ) ) {
                    return $match[0];
                }
                return strtr( $match[0], [ '[' => '&#x5B;', ']' => '&#x5D;' ] );
            },
            $html
        );

        return is_string( $encoded ) ? $encoded : $html;
    }

    /**
     * Whether the request can put a square bracket into our markup.
     *
     * True when any GET/POST key or value contains a bracket, or when a parameter is an array:
     * WooCommerce rebuilds array parameters as names like "x[key]" (wc_query_string_form_fields()),
     * so "?x[any_shortcode]=y" brings the brackets back even though PHP removed them from the data.
     *
     * @return bool
     */
    private static function request_has_brackets() {
        if ( null === self::$request_has_brackets ) {
            self::$request_has_brackets = self::has_brackets( $_GET ) || self::has_brackets( $_POST ) || self::path_has_brackets(); // phpcs:ignore WordPress.Security.NonceVerification
        }
        return self::$request_has_brackets;
    }

    /**
     * @param  array $values Request data (top level of $_GET / $_POST).
     * @return bool
     */
    private static function has_brackets( $values ) {
        if ( ! is_array( $values ) ) {
            return false;
        }
        foreach ( $values as $key => $value ) {
            // A nested array is printed back as "key[...]".
            if ( is_array( $value ) || self::string_has_brackets( $key ) || self::string_has_brackets( $value ) ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether the URL path (not only the query) has brackets. The path is printed back by
     * widgets that build the current URL from it.
     *
     * @return bool
     */
    private static function path_has_brackets() {
        $uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $path = is_string( $uri ) ? strtok( $uri, '?' ) : '';
        return is_string( $path ) && ( self::string_has_brackets( $path ) || self::string_has_brackets( rawurldecode( $path ) ) );
    }

    private static function string_has_brackets( $value ) {
        return is_string( $value ) && ( false !== strpos( $value, '[' ) || false !== strpos( $value, ']' ) );
    }

    /**
     * Encode square brackets, e.g. in the hidden fields printed by wc_query_string_form_fields().
     *
     * @param  string $html
     * @return string
     */
    public static function encode_brackets( $html ) {
        return strtr( (string) $html, [ '[' => '&#x5B;', ']' => '&#x5D;' ] );
    }

}

WooLentor_Shortcode_Guard::init();
