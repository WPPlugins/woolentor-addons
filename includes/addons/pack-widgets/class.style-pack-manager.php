<?php
namespace WooLentor;
/**
 * Style Pack Manager
 * Central registry for all style packs. Single source of truth for pack slugs,
 * labels, variant counts, and CSS asset registration.
 *
 * @package WooLentor
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class Style_Pack_Manager {

    private static $_instance = null;

    /**
     * Registered packs.
     * @var array
     */
    private static $packs = [];

    /**
     * Number of design variants per pack (same for all packs).
     */
    const VARIANT_COUNT = 3;

    public static function instance() {
        if ( is_null( self::$_instance ) ) {
            self::$_instance = new self();
        }
        return self::$_instance;
    }

    private function __construct() {
        $this->register_packs();
        add_action( 'wp_enqueue_scripts', [ $this, 'register_pack_styles' ], 5 );
        add_action( 'elementor/frontend/after_enqueue_styles', [ $this, 'register_pack_styles' ], 5 );
    }

    // ─── Registry ─────────────────────────────────────────────────────────────

    private function register_packs() {
        $packs = [
            'editorial' => [
                'slug'      => 'editorial',
                'label'     => 'Editorial',
                'variants'  => self::VARIANT_COUNT,
                'pages'     => [ 'home', 'shop', 'product', 'cart', 'checkout' ]
            ],
            'modern' => [
                'slug'      => 'modern',
                'label'     => 'Modern',
                'variants'  => self::VARIANT_COUNT,
                'pages'     => [ 'home', 'shop', 'product', 'cart', 'checkout' ]
            ],
            'luxury' => [
                'slug'      => 'luxury',
                'label'     => 'Luxury',
                'variants'  => self::VARIANT_COUNT,
                'pages'     => [ 'home', 'shop', 'product', 'cart', 'checkout' ]
            ],
            'magazine' => [
                'slug'      => 'magazine',
                'label'     => 'Magazine',
                'variants'  => self::VARIANT_COUNT,
                'pages'     => [ 'home', 'shop', 'product', 'cart', 'checkout' ]
            ],
        ];

        self::$packs = apply_filters( 'woolentor_style_packs', $packs );
    }

    // ─── Public getters ───────────────────────────────────────────────────────

    /**
     * Get all registered packs.
     * @return array
     */
    public static function get_all_packs() {
        return self::$packs;
    }

    /**
     * Get a single pack by slug. Returns null if not found.
     * @param  string $slug
     * @return array|null
     */
    public static function get_pack( $slug ) {
        return self::$packs[ $slug ] ?? null;
    }

    /**
     * Get all pack slugs.
     * @return string[]
     */
    public static function get_pack_slugs() {
        return array_keys( self::$packs );
    }

    /**
     * Get slug => label map. Used to populate Elementor SELECT controls.
     * @return array
     */
    public static function get_pack_labels() {
        $labels = [];
        foreach ( self::$packs as $slug => $pack ) {
            $labels[ $slug ] = __( $pack['label'], 'woolentor' );
        }
        return $labels;
    }

    /**
     * Get variant options for Elementor SELECT controls.
     * Returns [ 'v1' => 'Variant 1', 'v2' => 'Variant 2', 'v3' => 'Variant 3' ]
     * @return array
     */
    public static function get_variant_options() {
        $options = [];
        for ( $i = 1; $i <= self::VARIANT_COUNT; $i++ ) {
            /* translators: %d: variant number */
            $options[ 'v' . $i ] = sprintf( __( 'Variant %d', 'woolentor' ), $i );
        }
        return $options;
    }

    // ─── Validation ───────────────────────────────────────────────────────────

    /**
     * Check whether a pack slug is registered.
     * @param  string $slug
     * @return bool
     */
    public static function is_valid_pack( $slug ) {
        return isset( self::$packs[ $slug ] );
    }

    /**
     * Check whether a variant key is valid (v1 … v{VARIANT_COUNT}).
     * @param  string $variant
     * @return bool
     */
    public static function is_valid_variant( $variant ) {
        $allowed = [];
        for ( $i = 1; $i <= self::VARIANT_COUNT; $i++ ) {
            $allowed[] = 'v' . $i;
        }
        return in_array( $variant, $allowed, true );
    }

    /**
     * Sanitize and validate a pack slug. Returns fallback on failure.
     * @param  string $slug
     * @param  string $fallback
     * @return string
     */
    public static function sanitize_pack( $slug, $fallback = 'modern' ) {
        $slug = sanitize_key( $slug );
        return self::is_valid_pack( $slug ) ? $slug : $fallback;
    }

    /**
     * Sanitize and validate a variant key. Returns 'v1' on failure.
     * @param  string $variant
     * @return string
     */
    public static function sanitize_variant( $variant ) {
        $variant = sanitize_key( $variant );
        return self::is_valid_variant( $variant ) ? $variant : 'v1';
    }

    // ─── Asset registration ───────────────────────────────────────────────────

    /**
     * Widgets with base rules of their own in assets/pack-widgets/css/base/{slug}.css.
     * Pack widgets not listed here (Hero Banner, Marquee) only need base/core.css.
     */
    const BASE_STYLE_WIDGETS = [
        'blog-posts',
        'campaign-banner',
        'compare-table',
        'flash-sale',
        'offer-banner',
        'product-bundle',
        'product-showcase',
        'shop-by-category',
        'shop-the-look',
        'social-proof',
        'store-highlights',
    ];

    /**
     * Handle of the shared core stylesheet: slider nav and dots, countdown, marquee and
     * the four packs' tokens (scoped per [data-wl-pack="{slug}"]).
     */
    const CORE_STYLE_HANDLE = 'wl-pack-core';

    /**
     * Hooked registration of the base stylesheets.
     */
    public function register_pack_styles() {
        self::register_base_styles();
    }

    /**
     * Register the base stylesheets: core, one per widget, and the legacy combined handle.
     *
     * The legacy `wl-pack-base` handle keeps its single combined file, pack-widgets-base.css,
     * so anything still declaring it as a dependency (an older ShopLentor Pro, custom code)
     * loads the same one file as before instead of core plus every widget's base file.
     * Safe to call more than once.
     */
    public static function register_base_styles() {
        if ( wp_style_is( self::CORE_STYLE_HANDLE, 'registered' ) ) {
            return;
        }

        $base_url = WOOLENTOR_ADDONS_PL_URL . 'assets/pack-widgets/css/base/';

        wp_register_style( self::CORE_STYLE_HANDLE, $base_url . 'core.css', [], WOOLENTOR_VERSION );

        foreach ( self::BASE_STYLE_WIDGETS as $widget ) {
            wp_register_style( 'wl-pack-base-' . $widget, $base_url . $widget . '.css', [ self::CORE_STYLE_HANDLE ], WOOLENTOR_VERSION );
        }

        if ( ! wp_style_is( self::get_style_handle(), 'registered' ) ) {
            wp_register_style( self::get_style_handle(), WOOLENTOR_ADDONS_PL_URL . 'assets/pack-widgets/css/pack-widgets-base.css', [], WOOLENTOR_VERSION );
        }
    }

    /**
     * Base stylesheet handle a pack widget's per-pack stylesheets depend on: the widget's own
     * base file (which pulls in core), or core alone for widgets without base rules.
     *
     * An unknown slug gets the legacy combined handle, so it still receives every base rule.
     *
     * @param  string $widget  Widget slug, e.g. 'shop-the-look'.
     * @return string          WP style handle.
     */
    public static function get_widget_base_handle( $widget ) {
        if ( did_action( 'init' ) ) {
            self::register_base_styles();
        }

        if ( in_array( $widget, self::BASE_STYLE_WIDGETS, true ) ) {
            return 'wl-pack-base-' . $widget;
        }

        if ( in_array( $widget, [ 'hero-banner', 'marquee' ], true ) ) {
            return self::CORE_STYLE_HANDLE;
        }

        return self::get_style_handle();
    }

    /**
     * Legacy handle that loads every pack widget's base rules from one combined file.
     * Pack widgets now depend on get_widget_base_handle() instead; this stays for anything
     * that still declares it, such as an older ShopLentor Pro.
     *
     * @param  string $slug  Unused. Kept for backward compatibility.
     * @return string        WP style handle.
     */
    public static function get_style_handle( $slug = '' ) {
        return 'wl-pack-base';
    }

    /**
     * Stylesheet handles a pack widget declares from get_style_depends().
     *
     * Every widget has one stylesheet per pack, but an instance only ever renders the pack
     * picked in its "Style" control, so on the frontend only that pack's sheet is returned.
     * All packs are returned whenever the pick can't be relied on: in the Elementor editor
     * and its preview (packs are switched live there), and for the settings-less widget-type
     * instance Elementor uses to enqueue every widget's styles in the preview.
     *
     * Filter `woolentor_pack_widget_style_handles` to change the result; returning $all
     * restores the old load-every-pack behaviour.
     *
     * @param  string      $prefix  Handle prefix without the pack, e.g. 'wl-pack-hero-banner'.
     * @param  object|null $widget  The widget instance asking (pass $this).
     * @return string[]
     */
    public static function get_widget_style_handles( $prefix, $widget = null ) {
        $all = [];
        foreach ( self::get_pack_slugs() as $pack ) {
            $all[] = "{$prefix}-{$pack}";
        }

        $pack    = self::get_rendered_pack( $widget );
        $handles = null === $pack ? $all : [ "{$prefix}-{$pack}" ];

        return apply_filters( 'woolentor_pack_widget_style_handles', $handles, $prefix, $widget, $all );
    }

    /**
     * The pack this widget instance renders on the frontend, or null when every pack
     * should be loaded instead (editor, preview, no instance settings).
     *
     * Mirrors the widgets' render(): sanitize_pack( $settings['style'] ?? 'modern', 'modern' ).
     *
     * @param  object|null $widget
     * @return string|null
     */
    private static function get_rendered_pack( $widget ) {
        if ( ! $widget instanceof \Elementor\Element_Base || ! $widget->get_id() ) {
            return null;
        }

        if ( self::is_elementor_editing() ) {
            return null;
        }

        $style = $widget->get_settings( 'style' );

        return self::sanitize_pack( is_string( $style ) ? $style : 'modern', 'modern' );
    }

    /**
     * Whether the current request is the Elementor editor or its preview iframe.
     *
     * @return bool
     */
    private static function is_elementor_editing() {
        if ( ! class_exists( '\Elementor\Plugin' ) || ! isset( \Elementor\Plugin::$instance ) ) {
            return false;
        }

        $elementor = \Elementor\Plugin::$instance;

        if ( isset( $elementor->editor ) && $elementor->editor->is_edit_mode() ) {
            return true;
        }

        return isset( $elementor->preview ) && $elementor->preview->is_preview_mode();
    }

    // ─── Template resolution ──────────────────────────────────────────────────

    /**
     * Resolve and validate a template file path for Pattern B widgets.
     * Prevents directory traversal attacks.
     *
     * Builds the path: {base_dir}/{pack}/{variant}.php
     * Returns empty string if the file does not exist or escapes base_dir.
     *
     * @param  string $base_dir  Absolute path to the widget's templates/ folder.
     * @param  string $pack      Pack slug  (e.g. 'modern').
     * @param  string $variant   Variant key (e.g. 'v1').
     * @return string            Validated absolute path, or empty string.
     */
    public static function resolve_template( $base_dir, $pack, $variant ) {
        $pack    = self::sanitize_pack( $pack );
        $variant = self::sanitize_variant( $variant );

        $base_dir  = trailingslashit( wp_normalize_path( $base_dir ) );
        $candidate = wp_normalize_path( $base_dir . $pack . '/' . $variant . '.php' );

        if ( ! file_exists( $candidate ) ) {
            return '';
        }

        $real_base   = wp_normalize_path( realpath( $base_dir ) );
        $real_target = wp_normalize_path( realpath( $candidate ) );

        if ( ! $real_target || strpos( $real_target, $real_base ) !== 0 ) {
            return '';
        }

        return apply_filters( 'woolentor_pack_template_path', $real_target, $pack, $variant );
    }

    /**
     * Check whether a style + variant combination is pro-only.
     *
     * @param  string $style    Pack slug (e.g. 'editorial').
     * @param  string $variant  Variant key (e.g. 'v2').
     * @param  array  $pro_map  Widget's own map: [ 'style' => [ 'v2', 'v3' ], ... ]
     * @return bool
     */
    public static function is_pro_variant( $style, $variant, array $pro_map ) {
        return isset( $pro_map[ $style ] ) && in_array( $variant, $pro_map[ $style ], true );
    }

    /**
     * Echo a frontend "requires Pro" notice for a locked variant.
     * Called by pack widgets on the frontend when pro is not active.
     *
     * @param string $style        Pack slug (e.g. 'editorial').
     * @param string $variant      Variant key (e.g. 'v2').
     * @param string $widget_label Human-readable widget name (e.g. 'Hero Banner').
     */
    public static function render_upgrade_notice( $style, $variant, $widget_label = '' ) {
        $variant_label = 'Variant ' . ltrim( $variant, 'v' );
        $style_label   = ucfirst( $style );
        $label         = $widget_label ? $widget_label : __( 'This widget', 'woolentor' );
        echo '<div style="display:flex;align-items:center;justify-content:center;'
            . 'min-height:200px;padding:40px 20px;background:#f4f4f4;'
            . 'border:2px dashed #ddd;border-radius:6px;text-align:center;">'
            . '<div>'
            . '<div style="font-size:36px;margin-bottom:10px;">&#x1F512;</div>'
            . '<div style="font-weight:700;font-size:16px;margin-bottom:8px;">'
            . esc_html( $style_label . ' — ' . $variant_label )
            . '</div>'
            /* translators: %s: widget label, e.g. "Hero Banner" */
            . '<p style="font-size:13px;color:#888;margin:0;">'
            . sprintf( esc_html__( 'This %s variant requires ShopLentor Pro.', 'woolentor' ), esc_html( $label ) )
            . '</p>'
            . '</div>'
            . '</div>';
    }
}
