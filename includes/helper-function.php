<?php

// Exit if accessed directly
if( ! defined( 'ABSPATH' ) ) exit();

/**
 * [woolentor_is_woocommerce]
 * @return [boolean]
 */
function woolentor_is_woocommerce() {
    return class_exists( 'WooCommerce' );
}

/**
 * Get the appropriate script handle based on WooCommerce version
 *
 * @param string $old_handle Old handle for WC < 10.3.0
 * @param string $new_handle New handle for WC >= 10.3.0
 * @return string The appropriate handle
 */
function woolentor_get_wc_script_handle( $old_handle, $new_handle ) {
    if ( defined( 'WC_VERSION' ) && version_compare( WC_VERSION, '10.3.0', '>=' ) ) {
        return $new_handle;
    }
    return $old_handle;
}

/**
 * [woolentor_is_pro]
 * @return [boolean]
 */
function woolentor_is_pro() {
    return class_exists( '\WooLentorPro\Base' );
}

/**
* Elementor Version check
* @return [boolean]
*/
function woolentor_is_elementor_version( $operator = '<', $version = '2.6.0' ) {
    return defined( 'ELEMENTOR_VERSION' ) && version_compare( ELEMENTOR_VERSION, $version, $operator );
}

/**
 * Get elementor instance
 * @return [\Elementor\Plugin]
 */
function woolentor_elementor() {
	return \Elementor\Plugin::instance();
}

/**
* Is Elementor check
* @return [boolean]
*/
function woolentor_is_elementor_editor(){
    return class_exists('\Elementor\Plugin') ? true : false;
}

/**
* Elementor editor mode
* @return [boolean]
*/
function woolentor_is_elementor_editor_mode(){
    if( woolentor_is_elementor_editor() && \Elementor\Plugin::instance()->editor->is_edit_mode() ){
        return true;
    }else{
        return false;
    }
}

/**
* Template Preview mode
* @return boolean
*/
function woolentor_is_preview_mode(){
    if( woolentor_is_elementor_editor_mode() || get_post_type() === 'woolentor-template' ){
        return true;
    }else{
        return false;
    }
}
/**
 * Has Elementor action
 *
 * @return [void]
 */
function woolentor_is_elementor_active() {
    return did_action('elementor/loaded');
}

/**
 * Build Page Conntent
 *
 * @param [ind] $page_id
 * @return [HTML]
 */
function woolentor_build_page_content( $page_id ){
    return class_exists('\Elementor\Plugin') ? \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $page_id ) : '';
}

/**
 * Elementor Widget Upgrade Pro notice manager
 *
 * @param [type] $widget
 * @param [type] $controls_manager
 * @param [type] $widget_name
 * @param [type] $option
 * @param array $condition
 * @return void
 * Backward-compatible alias — delegates to woolentor_upgrade_pro_notice() in alert mode.
 *
 * @deprecated Use woolentor_upgrade_pro_notice() with $args['mode'] = 'alert' instead.
 */
function woolentor_upgrade_pro_notice_elementor( $widget, $controls_manager, $widget_name, $option, $condition = [] ) {
    $args['mode'] = 'alert';
    $control_id = $option .'_pro_notice';
    $pre_condition = [];

    if( !empty($condition) ){
        $pre_condition = [
            $option => $condition,
        ];
    }
    
    woolentor_upgrade_pro_notice( $widget, $control_id, $pre_condition, $args );
}

/**
 * Add a pro-gating notice control inside an Elementor widget panel.
 * Reusable across any widget — supports simple AND conditions and complex nested OR/AND conditions.
 *
 * Three display modes via $args['mode']:
 *   'visual' (default) — centred lock icon + heading + description + "Upgrade to Pro" button.
 *   'compact' — inline purple "🔒 PRO ONLY" badge + short description, no button.
 *   Also triggered by $args['compact'] => true for backward compat.
 *   'alert' — Elementor's built-in info alert style ("This option is available in Pro").
 *
 * Condition auto-detection:
 *   Simple flat array → uses Elementor 'condition' key (AND logic).
 *   Array with 'relation'/'terms' → uses Elementor 'conditions' key (OR/AND nested logic).
 *
 * @param \Elementor\Widget_Base $widget      Widget instance ($this inside a widget).
 * @param string                 $control_id  Unique RAW_HTML control key for this notice.
 * @param array                  $condition   Elementor condition — flat or nested.
 * @param array                  $args        Options: mode, title, message, url, compact.
 */
function woolentor_upgrade_pro_notice( $widget, $control_id, $condition = [], $args = [] ) {
    $widget_name = $widget->get_name();
    $url = ! empty( $args['url'] )
        ? $args['url']
        : 'https://woolentor.com/pricing/?utm_source=elementor-widget-panel&utm_medium=' . $widget_name;

    // Resolve display mode — 'compact' => true is kept for backward compat.
    $mode = ! empty( $args['mode'] ) ? $args['mode'] : 'visual';
    if ( 'visual' === $mode && ! empty( $args['compact'] ) ) {
        $mode = 'compact';
    }

    switch ( $mode ) {

        case 'compact':
            $message = ! empty( $args['message'] )
                ? $args['message']
                : __( 'These settings apply to this variant in ShopLentor Pro. You can configure them here and they will be ready once you upgrade.', 'woolentor' );
            $html = '<div style="padding:10px 0 6px;">'
                . '<span style="display:inline-block;background:#6547f5;color:#fff;font-size:10px;'
                . 'font-weight:700;padding:2px 8px;border-radius:2px;margin-bottom:6px;letter-spacing:.5px;">'
                . '&#x1F512; PRO ONLY</span>'
                . '<p style="font-size:11px;color:#888;margin:0;line-height:1.5;">' . esc_html( $message ) . '</p>'
                . '</div>';
            $control_args = [
                'type' => \Elementor\Controls_Manager::RAW_HTML,
                'raw'  => $html,
            ];
            break;

        case 'alert':
            $message = ! empty( $args['message'] )
                ? $args['message']
                : 'This option is available<br> in the <strong><a href="' . esc_url( $url ) . '" target="_blank" style="color:#93003c;">Pro version</a></strong>.';
            $control_args = [
                'type' => \Elementor\Controls_Manager::RAW_HTML,
                'raw' => $message,
                'content_classes' => 'woolentor-pro-notice elementor-panel-alert elementor-panel-alert-info',
            ];
            break;

        default: // 'visual'
            $title   = ! empty( $args['title'] ) ? $args['title'] : __( 'Pro Variant', 'woolentor' );
            $message = ! empty( $args['message'] )
                ? $args['message']
                : __( 'This is a Pro variant. In the Elementor editor you can preview its design. Upgrade to ShopLentor Pro to fully customize and publish it on your live site.', 'woolentor' );
            $html = '<div style="padding:16px 0;text-align:center;">'
                . '<div style="font-size:28px;margin-bottom:8px;">&#x1F512;</div>'
                . '<div style="font-weight:700;font-size:13px;margin-bottom:6px;">' . esc_html( $title ) . '</div>'
                . '<p style="font-size:11px;color:#888;margin-bottom:14px;line-height:1.5;">' . esc_html( $message ) . '</p>'
                . '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer" '
                . 'style="display:inline-block;background:#6547f5;color:#fff;padding:7px 16px;'
                . 'border-radius:3px;font-size:11px;font-weight:600;text-decoration:none;">'
                . esc_html__( 'Upgrade to Pro', 'woolentor' )
                . '</a>'
                . '</div>';
            $control_args = [
                'type' => \Elementor\Controls_Manager::RAW_HTML,
                'raw'  => $html,
            ];
            break;
    }

    if ( ! empty( $condition ) ) {
        // Nested OR/AND structure → 'conditions' (plural); simple flat array → 'condition'.
        $key = isset( $condition['relation'] ) || isset( $condition['terms'] ) ? 'conditions' : 'condition';
        $control_args[ $key ] = $condition;
    }

    $widget->add_control( $control_id, $control_args );
}

/**
 * Get template content by id
 * @since 2.6.6
 * @param [type] $template_id
 * @return string
 */
function woolentor_get_template_content_by_id($template_id) {
    $template_post = get_post( $template_id );
    
    // Check if the post exists and its status is 'publish'
    if ( $template_post && $template_post->post_status === 'publish' ) {
        return class_exists('\Elementor\Plugin') ? \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $template_id ) : '';
    } else {
        return esc_html__( 'Template not published or does not exist', 'woolentor');
    }
}


/**
* Checked Current theme is FSE
*/
function woolentor_current_theme_is_fse() {
	if ( function_exists( 'wp_is_block_theme' ) ) {
		return (bool) wp_is_block_theme();
	}
	if ( function_exists( 'gutenberg_is_fse_theme' ) ) {
		return (bool) gutenberg_is_fse_theme();
	}

	return false;
}

/**
 * Get Current Theme Name
 */
function woolentor_get_current_theme() {
    $theme = wp_get_theme();
    return [ 'name' => $theme->get('Name'), 'slug' => $theme->get_stylesheet() ];
}

/**
 * All PHP file include from folder
 * @param mixed $folder_name
 * @return void
 */
function woolentor_include_all($folder_name){
    foreach (glob("{$folder_name}/*.php") as $filename){
        include $filename;
    }
}

/**
 * Single String Translate
 * @param mixed $name String identifier
 * @param mixed $value Default value
 * @param string $context Translation context/group (must match registration context)
 * @return mixed Translated string or original value
 */
function woolentor_translator( $name, $value, $context = 'ShopLentor' ){
    if( method_exists('\WooLentor\MultiLanguage\Languages','translator') ) {
        return \WooLentor\MultiLanguage\Languages::translator( $name, $value, $context );
    }
    return $value;
}

/**
 * Map a saved post or term ID to the current language (WPML / Polylang).
 *
 * Settings store the IDs picked in the admin, which belong to one language. On a translated page
 * the same product, page or category has another ID. Without a translation plugin, or when the
 * item has no translation, the ID comes back as it is. Non-numeric values (e.g. 'custom') too.
 *
 * @param mixed  $id
 * @param string $type Post type or taxonomy, e.g. 'product', 'page', 'product_cat'.
 * @return mixed
 */
if( ! function_exists( 'woolentor_current_language_id' ) ){ // Pro ships a copy for older free versions.
function woolentor_current_language_id( $id, $type = 'product' ){
    if( empty( $id ) || ! is_numeric( $id ) ){
        return $id;
    }
    return (int) apply_filters( 'wpml_object_id', (int) $id, $type, true );
}
}

/**
 * Map a list of saved post or term IDs to the current language.
 *
 * @see woolentor_current_language_id()
 * @param mixed  $ids  Array or comma separated string of IDs.
 * @param string $type Post type or taxonomy.
 * @return int[]
 */
if( ! function_exists( 'woolentor_current_language_ids' ) ){
function woolentor_current_language_ids( $ids, $type = 'product' ){
    if( empty( $ids ) ){
        return [];
    }
    if( ! is_array( $ids ) ){
        $ids = explode( ',', (string) $ids );
    }
    $mapped = [];
    foreach( $ids as $id ){
        $id = absint( $id );
        if( $id ){
            $mapped[] = woolentor_current_language_id( $id, $type );
        }
    }
    return $mapped;
}
}

/**
 * IDs to match against: the saved IDs plus the same items in the current language.
 *
 * For checks such as "is this product in the list". The saved IDs stay, so whatever matched
 * before still matches; translated copies match too. Not for building product lists, where
 * both copies would show (use woolentor_current_language_ids() there).
 *
 * @param mixed  $ids  Array or comma separated string of IDs.
 * @param string $type Post type or taxonomy.
 * @return int[]
 */
if( ! function_exists( 'woolentor_language_match_ids' ) ){
function woolentor_language_match_ids( $ids, $type = 'product' ){
    if( empty( $ids ) ){
        return [];
    }
    $saved = array_filter( array_map( 'absint', is_array( $ids ) ? $ids : explode( ',', (string) $ids ) ) );
    return array_values( array_unique( array_merge( $saved, woolentor_current_language_ids( $saved, $type ) ) ) );
}
}

/**
 * Register a string for translation with WPML/Polylang
 * Must be called before woolentor_translator() can find translations
 *
 * @param string $name Unique identifier for the string
 * @param string $value The default string value to register
 * @param string $group Group name for organization in translation interface
 * @return void
 */
function woolentor_register_string( $name, $value, $group = 'ShopLentor' ){
    if( method_exists('\WooLentor\MultiLanguage\Languages','register_string') ) {
        \WooLentor\MultiLanguage\Languages::register_string( $name, $value, $group );
    }
}

/**
 * [movepro_render_icon]
 * @param  array  $settings 
 * @param  string $new_icon  new icon id
 * @param  string $old_icon  Old icon id
 * @param  array  $attributes icon attributes
 * @return [html]  html | false
 */
function woolentor_render_icon( $settings = [], $new_icon = 'selected_icon', $old_icon = 'icon', $attributes = [] ){

    $migrated = isset( $settings['__fa4_migrated'][$new_icon] );
    $is_new = empty( $settings[$old_icon] ) && \Elementor\Icons_Manager::is_migration_allowed();

    $attributes['aria-hidden'] = 'true';
    $output = '';

    if ( woolentor_is_elementor_version( '>=', '2.6.0' ) && ( $is_new || $migrated ) ) {

        if ( empty( $settings[$new_icon]['library'] ) ) {
            return false;
        }

        $tag = 'i';
        // handler SVG Icon
        if ( 'svg' === $settings[$new_icon]['library'] ) {
            if ( ! isset( $settings[$new_icon]['value']['id'] ) ) {
                return '';
            }
            $output = Elementor\Core\Files\File_Types\Svg::get_inline_svg( $settings[$new_icon]['value']['id'] );

        } else {
            $icon_types = \Elementor\Icons_Manager::get_icon_manager_tabs();
            if ( isset( $icon_types[ $settings[$new_icon]['library'] ]['render_callback'] ) && is_callable( $icon_types[ $settings[$new_icon]['library'] ]['render_callback'] ) ) {
                return call_user_func_array( $icon_types[ $settings[$new_icon]['library'] ]['render_callback'], [ $settings[$new_icon], $attributes, $tag ] );
            }

            if ( empty( $attributes['class'] ) ) {
                $attributes['class'] = $settings[$new_icon]['value'];
            } else {
                if ( is_array( $attributes['class'] ) ) {
                    $attributes['class'][] = $settings[$new_icon]['value'];
                } else {
                    $attributes['class'] .= ' ' . $settings[$new_icon]['value'];
                }
            }
            $output = '<' . $tag . ' ' . \Elementor\Utils::render_html_attributes( $attributes ) . '></' . $tag . '>';
        }

    } else {
        if ( empty( $attributes['class'] ) ) {
            $attributes['class'] = !empty( $settings[ $old_icon ] ) ? $settings[ $old_icon ] : '';
        } else {
            if ( is_array( $attributes['class'] ) ) {
                $attributes['class'][] = $settings[ $old_icon ];
            } else {
                $attributes['class'] .= ' ' . $settings[ $old_icon ];
            }
        }
        $output = sprintf( '<i %s></i>', \Elementor\Utils::render_html_attributes( $attributes ) );
    }

    return $output;
 
}

/**
* [woolentor_generate_css]
* @param  [string] $key      
* @param  [string] $tab      
* @param  [string] $css_attr 
* @return [type]  
*/
function woolentor_generate_css( $key, $tab, $css_attr, $unit = '', $default = '', $important = '' ){
    $field_value = !empty( woolentor_get_option( $key, $tab ) ) ? woolentor_get_option( $key, $tab ) : $default;

    if( !empty( $field_value ) ){
        $css_attr .= ":{$field_value}{$unit}";
        return $css_attr."{$important};";
    }else{
        return false;
    }

}

/**
 * [woolentor_dimensions]
 * @param  [string] $key
 * @param  [string] $tab
 * @return [String | Bool]
 */
function woolentor_dimensions( $key, $tab, $css_attr, $default = [], $important = '' ){
    $dimensions = !empty( woolentor_get_option( $key, $tab ) ) ? woolentor_get_option( $key, $tab ) : $default;
    if( !empty( $dimensions['top'] ) || !empty( $dimensions['right'] ) || !empty( $dimensions['bottom'] ) || !empty( $dimensions['left'] ) ){

        $unit   = ( empty( $dimensions['unit'] ) ? 'px' : $dimensions['unit'] );
        $top    = ( !empty( $dimensions['top'] ) ? $dimensions['top'] : 0 );
        $right  = ( !empty( $dimensions['right'] ) ? $dimensions['right'] : 0 );
        $bottom = ( !empty( $dimensions['bottom'] ) ? $dimensions['bottom'] : 0 );
        $left   = ( !empty( $dimensions['left'] ) ? $dimensions['left'] : 0 );

        $css_attr .= ":{$top}{$unit} {$right}{$unit} {$bottom}{$unit} {$left}{$unit}";
        return $css_attr."{$important};";
        
    }else{
        return false;
    }
}

/**
 * [woolentor_css_position]
 * @param  [string] $key
 * @param  [string] $tab
 * @return [String | Bool]
 */
function woolentor_css_position( $key, $tab, $css_attr, $default = [], $important = '' ){
    $dimensions = !empty( woolentor_get_option( $key, $tab ) ) ? woolentor_get_option( $key, $tab ) : $default;
    if( !empty( $dimensions['top'] ) || !empty( $dimensions['right'] ) || !empty( $dimensions['bottom'] ) || !empty( $dimensions['left'] ) ){

        $unit   = ( empty( $dimensions['unit'] ) ? 'px' : $dimensions['unit'] );
        $top    = ( !empty( $dimensions['top'] ) ? $dimensions['top'].$unit : ($dimensions['top'] === "" ? "auto" : 0) );
        $right  = ( !empty( $dimensions['right'] ) ? $dimensions['right'].$unit : ($dimensions['right'] === "" ? "auto" : 0) );
        $bottom = ( !empty( $dimensions['bottom'] ) ? $dimensions['bottom'].$unit : ($dimensions['bottom'] === "" ? "auto" : 0) );
        $left   = ( !empty( $dimensions['left'] ) ? $dimensions['left'].$unit : ($dimensions['left'] === "" ? "auto" : 0) );

        $css_attr .= "top:{$top};right:{$right};bottom:{$bottom};left:{$left}";
        return $css_attr."{$important};";
        
    }else{
        return false;
    }
}

/**
 * [woolentor_get_cookie_name] Get Compare cookie name
 * @return [string] 
 */
function woolentor_get_cookie_name( $name ) {
    $name = 'woolentor_'.$name;
    if ( is_multisite() ){
        $name .= '_' . get_current_blog_id();
    }
    return $name;
}

/**
 * [woolentor_set_views_count]
 *
 * Not called by the plugin itself, the view counter it maintains is not read anywhere.
 * Kept for backward compatibility with third party code.
 *
 * @param  [int] $postid
 * @param  [string] $posttype
 * @return [null]
 */
function woolentor_set_views_count( $postid, $posttype ) {

    $count_key  = 'woolentor_views_count_'.$posttype;
    $count      = get_post_meta( $postid, $count_key, true );

    $cookie_name    = woolentor_get_cookie_name( 'already_views_count_'.$posttype );
    $products_list  = isset( $_COOKIE[$cookie_name] ) ? unserialize( $_COOKIE[ $cookie_name ], ['allowed_classes' => false] ) : [];
    $timestamp      = time();

    if( ! is_array( $products_list ) ){
        $products_list = [];
    }

    if( $count == '' ){
        $count = 1;
        delete_post_meta( $postid, $count_key );
        add_post_meta( $postid, $count_key, '1' );
        $products_list[$timestamp] = $postid;
    }else{
        // if the post has already been stored under the cookie
        if ( array_search( $postid, $products_list ) === false ) {
            $count++;
            update_post_meta( $postid, $count_key, $count );
            $products_list[$timestamp] = $postid;
        }
    }

    // This list only exists to avoid counting the same visitor twice, so it does not need
    // full history. Cap it, otherwise the cookie grows until requests fail with a 400.
    $max_products_limit = apply_filters( 'woolentor_max_counted_products', 20 );
    if ( count( $products_list ) > $max_products_limit ) {
        ksort( $products_list );
        $products_list = array_slice( $products_list, -$max_products_limit, null, true );
    }

    $cookie_duration = time() + ( 86400 * 5 );

    setcookie( $cookie_name, serialize( $products_list ), $cookie_duration, COOKIEPATH, COOKIE_DOMAIN, false, true );

}

/**
 * [woolentor_get_views_count]
 * @param  [int] $postid
 * @param  [string] $posttype
 * @return [string] 
 */
function woolentor_get_views_count( $postid, $posttype ){

    $count_key = 'woolentor_views_count_'.$posttype;

    $count =  get_post_meta( $postid, $count_key, true );
    if( $count == '' ){
        delete_post_meta( $postid, $count_key );
        add_post_meta( $postid, $count_key, '0' );
        return "0";
    }
    return $count;

}

/**
 * Get User Track data
 *
 * @return array
 */
function woolentor_get_track_user_data(){

    $user_id     = get_current_user_id();
    $cookie_name = woolentor_get_cookie_name( 'viewed_products_list' );
    if (! $user_id) {
        $products_list = isset( $_COOKIE[$cookie_name] ) ? unserialize( $_COOKIE[ $cookie_name ], ['allowed_classes' => false] ) : [];
    } else {
        $get_meta_data = get_user_meta( $user_id, $cookie_name, true );
        $products_list = ! empty( $get_meta_data ) ? $get_meta_data : [];
    }

    return $products_list;
}

/**
 * [woolentor_product_query]
 * @param  array  $query_args
 * @return [array] Generate query
 */
function woolentor_product_query( $query_args = [] ){
    
    $meta_query = $tax_query = array();

    $per_page = !empty( $query_args['per_page'] ) ? $query_args['per_page'] : 3;

    // Tex Query
    // 
    // Categories wise
    if( isset( $query_args['categories'] ) ){
        $field_name = 'slug';
        $tax_query[] = array(
            'taxonomy' => 'product_cat',
            'terms' => $query_args['categories'],
            'field' => $field_name,
            'include_children' => false
        );
    }

    // Tag wise
    if( isset( $query_args['tags'] ) ){
        $field_name = 'slug';
        $tax_query[] = array(
            'taxonomy' => 'product_tag',
            'terms' => $query_args['tags'],
            'field' => $field_name,
            'include_children' => false
        );
    }

    // Feature Product
    if( $query_args['product_type'] == 'featured' ){
        $tax_query[] = array(
            'taxonomy' => 'product_visibility',
            'field'    => 'name',
            'terms'    => 'featured',
            'operator' => 'IN',
        );
    }

    // Hide Hidden Item
    if( isset( $query_args['hidden'] ) && $query_args['hidden'] === true ){
        $tax_query[] = array(
            'taxonomy' => 'product_visibility',
            'field'    => 'name',
            'terms'    => array('exclude-from-search', 'exclude-from-catalog'),
            'operator' => 'NOT IN',
            'include_children' => false,
        );
    }

    // Meta Query
    /**
     * [$hide_out_of_stock] Check ( WooCommerce > Settings > Products > Inventory )
     */
    $hide_out_of_stock = ( isset( $query_args['hide_out_of_stock'] ) && $query_args['hide_out_of_stock'] === true ) ? 'yes' : get_option( 'woocommerce_hide_out_of_stock_items', 'no' );
    if( 'yes' === $hide_out_of_stock ){
        $meta_query[] = array(
            'key'     => '_stock_status',
            'value'   => 'instock',
            'compare' => '==',
        );
    }

    $args = array(
        'post_type'             => 'product',
        'post_status'           => 'publish',
        'ignore_sticky_posts'   => 1,
        'posts_per_page'        => $per_page,
        'meta_query'            => $meta_query,
        'tax_query'             => $tax_query,
    );

    // Product Type Check
    switch( $query_args['product_type'] ){

        case 'sale':
            $args['post__in'] = array_merge( array( 0 ), wc_get_product_ids_on_sale() );
        break;

        case 'best_selling':
            $args['meta_key']   = 'total_sales';
            $args['orderby']    = 'meta_value_num';
            $args['order']      = 'desc';
        break;

        case 'top_rated': 
            $args['meta_key']   = '_wc_average_rating';
            $args['orderby']    = 'meta_value_num';
            $args['order']      = 'desc';          
        break;

        case 'mixed_order':
            $args['orderby']    = 'rand';
        break;

        case 'show_byid':
            $args['post__in'] = $query_args['product_ids'];
            $args['orderby']  = $query_args['product_ids'];
        break;

        case 'show_byid_manually':
            $args['post__in'] = $query_args['product_ids'];
            $args['orderby']  = $query_args['product_ids'];
        break;

        default: /* Recent */
            $args['orderby']    = 'date';
            $args['order']      = 'desc';
        break;

    }

    /**
     * Custom Order
     */
    if( isset( $query_args['custom_order'] ) ){
        $args['orderby'] = $query_args['custom_order']['orderby'];
        $args['order'] = $query_args['custom_order']['order'];
    }

    return $args;

}

/**
 * Get all menu list
 * return array
 */
function woolentor_get_all_create_menus() {
    $raw_menus = wp_get_nav_menus();
    $menus     = wp_list_pluck( $raw_menus, 'name', 'term_id' );
    $parent    = isset( $_GET['parent_menu'] ) ? absint( $_GET['parent_menu'] ) : 0;
    if ( 0 < $parent && isset( $menus[ $parent ] ) ) {
        unset( $menus[ $parent ] );
    }
    return $menus;
}

/**
 *  Taxonomy List
 * @return array
 */
function woolentor_taxonomy_list( $taxonomy = 'product_cat', $option_value = 'slug' ){
    $terms = get_terms( array(
        'taxonomy'   => $taxonomy,
        'hide_empty' => true,
    ));
    $options = [];
    if ( ! empty( $terms ) && ! is_wp_error( $terms ) ){
        foreach ( $terms as $term ) {
            $options[ $term->$option_value ] = $term->name;
        }
    }
    return $options;
}

/**
 * Whether Elementor widget controls should build their option lists
 * (product categories, tags, templates ...).
 *
 * Elementor registers a widget's controls whenever it renders the widget,
 * also on a normal frontend page view where no panel shows those lists.
 * Building them there only costs queries, so it is skipped. Saved values
 * are not checked against the list, so rendering is unchanged.
 *
 * @return bool
 */
if( ! function_exists( 'woolentor_elementor_needs_control_options' ) ){ // Pro ships a copy for older free versions.
    function woolentor_elementor_needs_control_options() {
        $needs = true;

        $is_rest = defined( 'REST_REQUEST' ) && REST_REQUEST;
        $is_cli  = defined( 'WP_CLI' ) && WP_CLI;

        if ( ! is_admin() && ! wp_doing_ajax() && ! wp_doing_cron() && ! $is_rest && ! $is_cli ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read only, to detect the editor preview.
            $needs = isset( $_GET['elementor-preview'] );

            if ( ! $needs && class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->preview ) ) {
                $needs = \Elementor\Plugin::$instance->preview->is_preview_mode();
            }
        }

        return (bool) apply_filters( 'woolentor_elementor_needs_control_options', $needs );
    }
}

/**
 * Term list for an Elementor control. Empty on a frontend page view.
 *
 * @param string $taxonomy     Taxonomy name.
 * @param string $option_value Term field used as the option key.
 * @return array
 */
if( ! function_exists( 'woolentor_elementor_taxonomy_options' ) ){ // Pro ships a copy for older free versions.
    function woolentor_elementor_taxonomy_options( $taxonomy = 'product_cat', $option_value = 'slug' ) {
        return woolentor_elementor_needs_control_options() ? woolentor_taxonomy_list( $taxonomy, $option_value ) : [];
    }
}

/**
 * Elementor template list for an Elementor control. Empty on a frontend page view.
 *
 * @return array
 */
if( ! function_exists( 'woolentor_elementor_template_options' ) ){ // Pro ships a copy for older free versions.
    function woolentor_elementor_template_options() {
        return woolentor_elementor_needs_control_options() ? woolentor_elementor_template() : [];
    }
}

/**
 * User Role List
 * @return array
 */
function woolentor_user_role_list(){
    $options = [];
    $roles = get_editable_roles();
    if ( ! empty( $roles ) && ! is_wp_error( $roles ) ) {
        foreach ( $roles as $role_key => $role_value ) {
            $options[$role_key] = $role_value['name'];
        }
    }
    return $options;
}

/**
 * Get User Rule List if get_editable_roles is not working
 * @return array
 */
function woolentor_get_editable_roles(){
    $all_roles = wp_roles()->roles;

	/**
	 * Filters the list of editable roles.
	 *
	 * @since 2.8.0
	 *
	 * @param array[] $all_roles Array of arrays containing role information.
	 */
	$editable_roles = apply_filters( 'editable_roles', $all_roles );

    $rule_list = [];

    if ( ! empty( $editable_roles ) && ! is_wp_error( $editable_roles ) ) {
        foreach ( $editable_roles as $role_key => $role_value ) {
            $rule_list[$role_key] = $role_value['name'];
        }
    }
    return $rule_list;
}

/*
 * Get Post Type
 * return array
 */
function woolentor_get_post_types( $args = [] ) {
    $post_type_args = [
        'show_in_nav_menus' => true,
    ];
    if ( ! empty( $args['post_type'] ) ) {
        $post_type_args['name'] = $args['post_type'];
    }
    $_post_types = get_post_types( $post_type_args , 'objects' );

    $post_types  = [];
    if( !empty( $args['defaultadd'] ) ){
        $post_types[ strtolower($args['defaultadd']) ] = ucfirst($args['defaultadd']);
    }
    foreach ( $_post_types as $post_type => $object ) {
        $post_types[ $post_type ] = $object->label;
    }
    return $post_types;
}


/**
 * Get Post List
 * return array
 */
function woolentor_post_name( $post_type = 'post', $args = [] ){
    global $wpdb;

    $options = [];
    $options['0'] = __('Select','woolentor');
    $perpage = !empty( $args['limit'] ) ? (int) $args['limit'] : 20;

    // Only ID + title are needed, so skip loading full post objects (post_content
    // etc.). Same result as get_posts() defaults: published, newest first.
    $sql = $wpdb->prepare(
        "SELECT ID, post_title FROM {$wpdb->posts} WHERE post_type = %s AND post_status = 'publish' ORDER BY post_date DESC",
        $post_type
    );
    if ( $perpage > 0 ) {
        $sql .= $wpdb->prepare( ' LIMIT %d', $perpage );
    }

    $post_terms = $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- prepared above.
    if ( ! empty( $post_terms ) ){
        foreach ( $post_terms as $term ) {
            $options[ $term->ID ] = $term->post_title;
        }
        return $options;
    }else{
        return [];
    }
}

/*
 * Elementor Templates List
 * return array
 */
function woolentor_elementor_template() {
    $templates = woolentor_get_post_list();

    $template_lists = [];
    if ( !empty( $templates ) ) {
        foreach ( $templates as $template ) {
            $template_lists[ $template['post_id'] ] = $template['title'] . ' (' . $template['type'] . ')';
        }
    }
    return $template_lists;
}

/**
 * Get Post List
 * return array
 */
function woolentor_get_post_list( $args = [] ) {

    $defaults = [
        'post_type'      => 'elementor_library',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'order'          => 'ASC',
    ];

    $query_args = wp_parse_args( $args, $defaults );

    // Called many times per request (once per settings field / widget control);
    // run each distinct query only once.
    static $cache = [];
    $cache_key = md5( wp_json_encode( $query_args ) );
    if ( isset( $cache[ $cache_key ] ) ) {
        return $cache[ $cache_key ];
    }

    $query_args['no_found_rows']          = true;
    $query_args['update_post_term_cache'] = false;

    $all_posts = new \WP_Query( $query_args );

    $templates = [];

    if ( $all_posts->have_posts() ) {
        foreach ( $all_posts->get_posts() as $post ) {
            $tmpType = $query_args['post_type'] == 'elementor_library' ? get_post_meta( $post->ID, '_elementor_template_type', true ) : '';
            $templates[] = [
                'post_id' => $post->ID,
                'title'   => $post->post_title,
                'type'    => $tmpType,
            ];
        }
    }

    $cache[ $cache_key ] = $templates;

    return $templates;
}

/**
 * Settings field for picking a WooLentor or Elementor template.
 *
 * Templates are searched over AJAX when the dropdown opens, so building the
 * settings no longer loads every template. The value is still a single
 * template ID, the same as the classic select field saved.
 *
 * @param array $field          Field args (id, name, desc, condition ...).
 * @param array $template_types WooLentor template types to list (e.g. ['single']).
 * @return array
 */
function woolentor_template_select_field( $field, $template_types = [] ) {
    return array_merge(
        [
            'default'     => '0',
            'placeholder' => esc_html__( 'Select Template', 'woolentor' ),
        ],
        $field,
        [
            'type'          => 'ajaxselect',
            'multiple'      => false,
            'source'        => 'template',
            'template_type' => array_values( (array) $template_types ),
            'groups'        => [
                'woolentor' => __( 'WooLentor', 'woolentor' ),
                'elementor' => __( 'Elementor', 'woolentor' ),
            ],
        ]
    );
}

/*
 * Woolentor Templates List
 * return array
 */
function woolentor_wltemplate_list( $type = [] ){
    $template_lists = [];

    $args = array(
        'post_type'            => 'woolentor-template',
        'post_status'          => 'publish',
        'ignore_sticky_posts'  => 1,
        'posts_per_page'       => -1,
    );

    if( is_array( $type ) && count( $type ) > 0 ){
        $args['meta_key'] = 'woolentor_template_meta_type';
        $args['meta_value'] = $type;
        $args['meta_compare'] = 'IN';
    }

    // Called many times per request; run each distinct query only once.
    static $cache = [];
    $cache_key = md5( wp_json_encode( $args ) );
    if ( isset( $cache[ $cache_key ] ) ) {
        return $cache[ $cache_key ];
    }

    $args['no_found_rows']          = true;
    $args['update_post_term_cache'] = false;

    $templates = new WP_Query( $args );

    if( $templates->have_posts() ){
        $template_lists = [ '0' => __( 'Select Template', 'woolentor' ) ];
        foreach ( $templates->get_posts() as $post ) {
            $template_lists[ $post->ID ] = $post->post_title;
        }
    }else{
        $template_lists = [ '0' => __( 'No saved templates found.', 'woolentor' ) ];
    }
    wp_reset_query();
    $cache[ $cache_key ] = $template_lists;
    return $template_lists;

}

/*
 * Plugisn Options value
 * return on/off
 */
function woolentor_get_option( $option, $section, $default = '' ){
    $options = get_option( $section );
    if ( isset( $options[$option] ) ) {
        return $options[$option];
    }
    return $default;
}

function woolentor_get_option_label_text( $option, $section, $default = '' ){
    $options = get_option( $section );
    if ( isset( $options[$option] ) ) {
        if( !empty($options[$option]) ){
            return $options[$option];
        }
        return $default;
    }
    return $default;
}

/**
 * [woolentor_update_option]
 * @param  [string] $option
 * @param  [string] $section
 * @param  string $new_value
 * @return [string]
 */
function woolentor_update_option( $section, $option_key, $new_value ){
    $options_data = get_option( $section );
    if( isset( $options_data[$option_key] ) ){
        $options_data[$option_key] = $new_value;
    }else{
        $options_data = array( $option_key => $new_value );
    }
    update_option( $section, $options_data );
}

/**
 * [woolentor_clean]
 * @param  [JSON] $var
 * @return [array]
 */
function woolentor_clean( $var ) {
    if ( is_array( $var ) ) {
        return array_map( 'woolentor_clean', $var );
    } else {
        return is_scalar( $var ) ? sanitize_text_field( $var ) : $var;
    }
}

/**
 * Block Template Locate
 * @param  [string] $tmp_name Template name
 * @return [Template path]
 */
function woolentor_locate_template( $tmp_name, $template_path ) {
    $woo_tmp_base = WC()->template_path();

    $woo_tmp_path     = $woo_tmp_base .'woolentor/'. $tmp_name; //active theme directory/woocommerce/
    $theme_tmp_path   = 'woolentor/' . $tmp_name; //active theme root directory
    $plugin_tmp_path  = $template_path . $tmp_name . '.php';

    $located = locate_template( [ $woo_tmp_path, $theme_tmp_path ] );

    if ( ! $located && file_exists( $plugin_tmp_path ) ) {
        return apply_filters( 'woolentor_locate_template', $plugin_tmp_path, $tmp_name );
    }

    return apply_filters( 'woolentor_locate_template', $located, $tmp_name );
}

/**
 * get Template
 * @param  [string]  $tmp_name Template name
 * @param  [array]  $args template argument array
 * @param  boolean $echo
 * @return [void]
 */
function woolentor_get_template( $tmp_name, $args = null, $echo = true, $template_path = WOOLENTOR_TEMPLATE ) {
    $located = woolentor_locate_template( $tmp_name, $template_path );

    if ( $args && is_array( $args ) ) {
        extract( $args );
    }

    if ( $echo !== true ) { ob_start(); }

    // include file located.
    include( $located );

    if ( $echo !== true ) { return ob_get_clean(); }

}

/**
 * Call a shortcode function by tag name.
 *
 * @param string $tag     The shortcode whose function to call.
 * @param array  $atts    The attributes to pass to the shortcode function. Optional.
 * @param array  $content The shortcode's content. Default is null (none).
 *
 * @return string|bool False on failure, the result of the shortcode on success.
 */
function woolentor_do_shortcode( $tag, array $atts = array(), $content = null ) {
    global $shortcode_tags;

    if ( ! isset( $shortcode_tags[ $tag ] ) ) {
        return false;
    }

    return call_user_func( $shortcode_tags[ $tag ], $atts, $content, $tag );
}

/**
* Woocommerce Product last product id return
*/
function woolentor_get_last_product_id(){
    global $wpdb;

    $cache_key  = 'woolentor_last_product_id';
    $results    = wp_cache_get( $cache_key );

    // Getting last Product ID (max value)
    if ( false === $results ) {

        $sql_query = $wpdb->prepare("SELECT MAX(ID) FROM {$wpdb->prefix}posts WHERE post_type = %s AND post_status = %s", 'product', 'publish');
        $results   = $wpdb->get_col($sql_query);

        wp_cache_set( $cache_key, $results );
    }

    return reset($results);

}

/*
 * HTML Tag list
 * return array
 */
function woolentor_html_tag_lists() {
    $html_tag_list = [
        'h1'   => __( 'H1', 'woolentor' ),
        'h2'   => __( 'H2', 'woolentor' ),
        'h3'   => __( 'H3', 'woolentor' ),
        'h4'   => __( 'H4', 'woolentor' ),
        'h5'   => __( 'H5', 'woolentor' ),
        'h6'   => __( 'H6', 'woolentor' ),
        'p'    => __( 'p', 'woolentor' ),
        'div'  => __( 'div', 'woolentor' ),
        'span' => __( 'span', 'woolentor' ),
    ];
    return $html_tag_list;
}

/*
 * HTML Tag Validation
 * return strig
 */
function woolentor_validate_html_tag( $tag = 'div' ) {
    $allowed_html_tags = [
        'article',
        'aside',
        'footer',
        'header',
        'section',
        'nav',
        'main',
        'div',
        'h1',
        'h2',
        'h3',
        'h4',
        'h5',
        'h6',
        'p',
        'span',
    ];
    return in_array( strtolower( $tag ), $allowed_html_tags ) ? $tag : 'div';
}

/*
 * All list of allowed html tags.
 *
 * @param string $tag_type Allowed levels are title and desc
 * @return array
 */
function woolentor_get_html_allowed_tags($tag_type = 'title') {
	$accept_html_tags = [
        'span'   => [
			'class' => [],
			'id'    => [],
			'style' => [],
		],
		'strong' => [
			'class' => [],
			'id'    => [],
			'style' => [],
		],
		'br'     => [
			'class' => [],
			'id'    => [],
			'style' => [],
		],        
		'b'      => [
			'class' => [],
			'id'    => [],
			'style' => [],
		],
        'sub'    => [
			'class' => [],
			'id'    => [],
			'style' => [],
		],
		'sup'    => [
			'class' => [],
			'id'    => [],
			'style' => [],
		],
		'i'      => [
			'class' => [],
			'id'    => [],
			'style' => [],
		],
		'u'      => [
			'class' => [],
			'id'    => [],
			'style' => [],
		],
		's'      => [
			'class' => [],
			'id'    => [],
			'style' => [],
		],
		'em'     => [
			'class' => [],
			'id'    => [],
			'style' => [],
		],
		'del'    => [
			'class' => [],
			'id'    => [],
			'style' => [],
		],
		'ins'    => [
			'class' => [],
			'id'    => [],
			'style' => [],
		],

		'code'   => [
			'class' => [],
			'id'    => [],
			'style' => [],
		],
		'mark'   => [
			'class' => [],
			'id'    => [],
			'style' => [],
		],
		'small'  => [
			'class' => [],
			'id'    => [],
			'style' => [],
		],
		'strike' => [
			'class' => [],
			'id'    => [],
			'style' => [],
		],
		'abbr'   => [
			'title' => [],
			'class' => [],
			'id'    => [],
			'style' => [],
		],
	];

	if ('desc' === $tag_type) {
		$desc_tags = [
            'h1' => [
                'class' => [],
                'id'    => [],
                'style' => [],
            ],
            'h2' => [
                'class' => [],
                'id'    => [],
                'style' => [],
            ],
            'h3' => [
                'class' => [],
                'id'    => [],
                'style' => [],
            ],
            'h4' => [
                'class' => [],
                'id'    => [],
                'style' => [],
            ],
            'h5' => [
                'class' => [],
                'id'    => [],
                'style' => [],
            ],
            'h6' => [
                'class' => [],
                'id'    => [],
                'style' => [],
            ],
            'p' => [
                'class' => [],
                'id'    => [],
                'style' => [],
            ],
			'a'       => [
				'href'  => [],
				'title' => [],
				'class' => [],
				'id'    => [],
				'style' => [],
			],
			'q'       => [
				'cite'  => [],
				'class' => [],
				'id'    => [],
				'style' => [],
			],
			'img'     => [
				'src'    => [],
				'alt'    => [],
				'height' => [],
				'width'  => [],
				'class'  => [],
				'id'     => [],
				'title'  => [],
				'style'  => [],
			],
			'dfn'     => [
				'title' => [],
				'class' => [],
				'id'    => [],
				'style' => [],
			],
			'time'    => [
				'datetime' => [],
				'class'    => [],
				'id'       => [],
				'style'    => [],
			],
			'cite'    => [
				'title' => [],
				'class' => [],
				'id'    => [],
				'style' => [],
			],
			'acronym' => [
				'title' => [],
				'class' => [],
				'id'    => [],
				'style' => [],
			],
			'hr'      => [
				'class' => [],
				'id'    => [],
				'style' => [],
			],
            'div' => [
                'class' => [],
                'id'    => [],
                'style' => []
            ],
           
            'button' => [
                'class' => [],
                'id'    => [],
                'style' => [],
            ],

		];

		$accept_html_tags = array_merge($accept_html_tags, $desc_tags);
	}

	return $accept_html_tags;
}

/* 
* Category list
* return first one
*/
function woolentor_get_product_category_list( $id = null, $taxonomy = 'product_cat', $limit = 1 ) {
    $limit_to_show = apply_filters('woolentor_universer_category_limit', $limit);
    $terms = get_the_terms( $id, $taxonomy );
    $i = 0;
    if ( is_wp_error( $terms ) )
        return $terms;

    if ( empty( $terms ) )
        return false;

    foreach ( $terms as $term ) {
        $i++;
        $link = get_term_link( $term, $taxonomy );
        if ( is_wp_error( $link ) ) {
            return $link;
        }
        echo '<a href="' . esc_url( $link ) . '">' . esc_html($term->name) . '</a>';
        if( $i == $limit_to_show ){
            break;
        }else{ continue; }
    }
    
}

/**
 * Get archive title data
 *
 * @return array
 */
function woolentor_get_archive_data() {

    $data = [
        'title'     => '',
        'desc'      => '',
        'image_url' => ''
    ];
    
    if ( is_archive() ) {
        if ( is_product_category() ) {
            $get_obj        = get_queried_object();
            $attachment_id  = get_term_meta( $get_obj->term_id, 'thumbnail_id', true );
            $data['title']      = $get_obj->name;
            $data['desc']       = $get_obj->description;
            $data['image_url']  = $attachment_id ? wp_get_attachment_url( $attachment_id ) : '';
        } else if ( is_product_tag() || is_tag() ) {
            $get_obj       = get_queried_object();
            $data['title']  = $get_obj->name;
            $data['desc']   = $get_obj->description;
        } else if ( is_date() ) {
            $date = '';
            if ( is_year() ) {
                $date = get_the_date('Y');
            } else if ( is_month() ) {
                $date = get_the_date('F Y');
            } else if ( is_day() ) {
                $date = get_the_date('F j, Y');
            }
            $data['title']  = $date;

        } else if ( is_author() ) {
            // Name and bio are written by the user: encode [ ] so they never run as a shortcode.
            // The description is the public bio; the email address is private and never shown.
            $author_id     = (int) get_queried_object_id();
            $data['title'] = str_replace( array( '[', ']' ), array( '&#x5B;', '&#x5D;' ), (string) get_the_author_meta( 'display_name', $author_id ) );
            $data['image'] = get_avatar_url( $author_id );
            $data['desc']  = str_replace( array( '[', ']' ), array( '&#x5B;', '&#x5D;' ), (string) get_the_author_meta( 'description', $author_id ) );
        } else if ( is_tax() ) {
            $get_obj        = get_queried_object();
            $attachment_id  = get_term_meta( $get_obj->term_id, 'thumbnail_id', true );
            $data['title']      = $get_obj->name;
            $data['desc']       = $get_obj->description;
            $data['image_url']  = $attachment_id ? wp_get_attachment_url( $attachment_id ) : '';
        }else{
            $data['title'] = woocommerce_page_title( false );
            // A product search ("Search results: ...") contains the search term from the request:
            // encode brackets so it can never run as a shortcode.
            if ( is_search() ) {
                $data['title'] = str_replace( array( '[', ']' ), array( '&#x5B;', '&#x5D;' ), $data['title'] );
            }
        }
    } else if ( is_search() ) {
        // The search term comes from the request: encode brackets so it can never run as a shortcode.
        $data['title'] = str_replace( array( '[', ']' ), array( '&#x5B;', '&#x5D;' ), get_search_query() );
    } else if ( is_page() || is_singular() ) {
        $data['title']  = single_post_title( '', false );
    }

    return $data;

}

/*
* If Active WooCommerce
*/
if( class_exists('WooCommerce') ){

    /* Custom product badge */
    function woolentor_custom_product_badge( $show = 'yes' ){
        // If Enable Product Badge Module
        if( woolentor_get_option( 'enable', 'woolentor_badges_settings', 'off' ) == 'on' ){
            return;
        }
        global $product;
        $custom_saleflash_text = get_post_meta( get_the_ID(), '_saleflash_text', true );
        if( $show == 'yes' && is_a( $product, 'WC_Product' ) ){
            if( !empty( $custom_saleflash_text ) && $product->is_in_stock() ){
                if( $product->is_featured() ){
                    echo '<span class="ht-product-label ht-product-label-left hot">' . esc_html( $custom_saleflash_text ) . '</span>';
                }else{
                    echo '<span class="ht-product-label ht-product-label-left">' . esc_html( $custom_saleflash_text ) . '</span>';
                }
            }
        }
    }

    /* Sale Flash for Single Product page */
    function woolentor_show_product_sale_flash( $echo = true ){
        global $post, $product;
        if( is_a( $product, 'WC_Product' ) ){

            if( $echo == false ){ ob_start(); }

            if( $product->is_on_sale() && $product->is_in_stock() ){
                echo apply_filters( 'woocommerce_sale_flash', '<span class="onsale">' . esc_html__( 'Sale!', 'woolentor' ) . '</span>', $post, $product );
            }else{
                $out_of_stock = get_post_meta( get_the_ID(), '_stock_status', true );
                $out_of_stock_text = apply_filters( 'woolentor_shop_out_of_stock_text', __( 'Out of stock', 'woolentor' ) );
                if ( 'outofstock' === $out_of_stock ) {
                    echo '<span class="outofstock onsale">'.esc_html( $out_of_stock_text ).'</span>';
                }
            }

            if( $echo == false ){ return ob_get_clean(); }

        }
    }

    /* Sale badge */
    function woolentor_sale_flash( $offertype = 'default', $echo = true, $outofstocktxt = '' ){
        global $product;
        if( $echo == false ){ ob_start(); }
        if( $product->is_on_sale() && $product->is_in_stock() ){
            if( $offertype !='default' && $product->get_regular_price() > 0 ){
                $_off_percent = (1 - round($product->get_price() / $product->get_regular_price(), 2))*100;
                $_off_price = round($product->get_regular_price() - $product->get_price(), 0);
                $_price_symbol = get_woocommerce_currency_symbol();
                $symbol_pos = get_option('woocommerce_currency_pos', 'left');
                $price_display = '';
                switch( $symbol_pos ){
                    case 'left':
                        $price_display = '-'.$_price_symbol.$_off_price;
                    break;
                    case 'right':
                        $price_display = '-'.$_off_price.$_price_symbol;
                    break;
                    case 'left_space':
                        $price_display = '-'.$_price_symbol.' '.$_off_price;
                    break;
                    default: /* right_space */
                        $price_display = '-'.$_off_price.' '.$_price_symbol;
                    break;
                }
                if( $offertype == 'number' ){
                    echo '<span class="ht-product-label ht-product-label-right">'.esc_html($price_display).'</span>';
                }elseif( $offertype == 'percent'){
                    echo '<span class="ht-product-label ht-product-label-right">'.esc_html($_off_percent).'%</span>';
                }else{ echo ' '; }

            }else{
                $sale_badge_text = apply_filters( 'woolentor_sale_badge_text', esc_html__( 'Sale!', 'woolentor' ) );
                echo '<span class="ht-product-label ht-product-label-right">'.esc_html( $sale_badge_text ).'</span>';
            }
        }else{
            $out_of_stock = get_post_meta( get_the_ID(), '_stock_status', true );
            $out_of_stock_text = !empty( $outofstocktxt ) ? esc_html( $outofstocktxt ) : apply_filters( 'woolentor_shop_out_of_stock_text', __( 'Out of stock', 'woolentor' ) );
            if ( 'outofstock' === $out_of_stock ) {
                echo '<span class="ht-stockout ht-product-label ht-product-label-right">'.esc_html( $out_of_stock_text ).'</span>';
            }
        }
        if( $echo == false ){ return ob_get_clean(); }

    }

    // Shop page header result count
    function woolentor_product_result_count( $total, $perpage, $paged ){
        wc_set_loop_prop( 'total', $total );
        wc_set_loop_prop( 'per_page', $perpage );
        wc_set_loop_prop( 'current_page', $paged );

        if( function_exists('woocommerce_result_count') ){
            woocommerce_result_count();
        }else{
            $default_orderby = apply_filters( 'woocommerce_default_catalog_orderby', get_option( 'woocommerce_default_catalog_orderby', '' ) );
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $orderby = isset( $_GET['orderby'] ) ? wc_clean( wp_unslash( $_GET['orderby'] ) ) : $default_orderby;
            
            $geargs = array(
                'total'    => wc_get_loop_prop( 'total' ),
                'per_page' => wc_get_loop_prop( 'per_page' ),
                'current'  => wc_get_loop_prop( 'current_page' ),
                'orderby'  => $orderby,
            );
            wc_get_template( 'loop/result-count.php', $geargs );
        }
    }

    // Get product count
    function woolentor_get_product_count() {
        $cache_key = 'woolentor_catalog_product_count';
        $total     = wp_cache_get( $cache_key );
        if ( false === $total ) {
            $visibility_terms = wc_get_product_visibility_term_ids();
            $count_query      = new \WP_Query( [
                'post_type'      => 'product',
                'post_status'    => 'publish',
                'posts_per_page' => -1,
                'fields'         => 'ids',
                'no_found_rows'  => false,
                'tax_query'      => [ [
                    'taxonomy' => 'product_visibility',
                    'field'    => 'term_taxonomy_id',
                    'terms'    => $visibility_terms['exclude-from-catalog'],
                    'operator' => 'NOT IN',
                ] ],
            ] );
            $total = $count_query->found_posts;
            wp_cache_set( $cache_key, $total );
            wp_reset_postdata();
        }
        return $total;
    }

    // product shorting
    function woolentor_product_shorting( $getorderby ){
        ?>
            <form class="woocommerce-ordering" method="get">
                <select name="orderby" class="orderby">
                    <?php
                        $catalog_orderby = apply_filters( 'woocommerce_catalog_orderby', array(
                            'menu_order' => __( 'Default sorting', 'woolentor' ),
                            'popularity' => __( 'Sort by popularity', 'woolentor' ),
                            'rating'     => __( 'Sort by average rating', 'woolentor' ),
                            'date'       => __( 'Sort by latest', 'woolentor' ),
                            'price'      => __( 'Sort by price: low to high', 'woolentor' ),
                            'price-desc' => __( 'Sort by price: high to low', 'woolentor' ),
                        ) );
                        foreach ( $catalog_orderby as $id => $name ){
                            echo '<option value="' . esc_attr( $id ) . '" ' . selected( $getorderby, $id, false ) . '>' . esc_attr( $name ) . '</option>';
                        }
                    ?>
                </select>
                <?php
                    // Keep query string vars intact
                    foreach ( $_GET as $key => $val ) {
                        if ( 'orderby' === $key || 'submit' === $key )
                            continue;
                        if ( is_array( $val ) ) {
                            foreach( $val as $innerVal ) {
                                echo '<input type="hidden" name="' . esc_attr( $key ) . '[]" value="' . esc_attr( $innerVal ) . '" />';
                            }
                        } else {
                            echo '<input type="hidden" name="' . esc_attr( $key ) . '" value="' . esc_attr( $val ) . '" />';
                        }
                    }
                ?>
            </form>
        <?php
    }

    // Custom page pagination
    function woolentor_custom_pagination( $totalpage ){
        echo '<div class="ht-row woocommerce"><div class="ht-col-xs-12"><nav class="woocommerce-pagination">';
            echo wp_kses_post(paginate_links( apply_filters(
                    'woocommerce_pagination_args', array(
                        'base'=> esc_url( str_replace( 999999999, '%#%', remove_query_arg( 'add-to-cart', get_pagenum_link( 999999999, false ) ) ) ), 
                        'format'    => '', 
                        'current'   => max( 1, get_query_var( 'paged' ) ), 
                        'total'     => $totalpage, 
                        'prev_text' => '&larr;', 
                        'next_text' => '&rarr;', 
                        'type'      => 'list', 
                        'end_size'  => 3, 
                        'mid_size'  => 3 
                    )
                )       
            ));
        echo '</div></div></div>';
    }

    // Change Product Per page
    // if( woolentor_get_option( 'enablecustomlayout', 'woolentor_woo_template_tabs', 'on' ) == 'on' ){
    //     function woolentor_custom_number_of_posts() {
    //         $limit = woolentor_get_option( 'shoppageproductlimit', 'woolentor_woo_template_tabs', 2 );
    //         $postsperpage = apply_filters( 'product_custom_limit', $limit );
    //         return $postsperpage;
    //     }
    //     add_filter( 'loop_shop_per_page', 'woolentor_custom_number_of_posts', 99 );
    // }

    // Customize rating html
    if( !function_exists('woolentor_wc_get_rating_html') ){
        function woolentor_wc_get_rating_html( $block = '' ){
            if ( get_option( 'woocommerce_enable_review_rating' ) === 'no' ) { return; }
            global $product;
            $rating_count = $product->get_rating_count();
            $average      = $product->get_average_rating();
            $rating_whole = floor($average);
            $rating_fraction = $average - $rating_whole;
            $flug = 0;
            $percentage = (($average / 5) * 100);

            $icon_svg = get_option('elementor_experiment-e_font_icon_svg','default');
            $icon_prefix = ( $icon_svg == 'active' || $block == 'yes' ) ? 'fa' : 'fas';
            
            if ( $rating_count > 0 ) {
                $wrapper_class = is_single() ? 'rating-number' : 'top-rated-rating';
                ob_start();
            ?>
                <div class="<?php echo esc_attr( $wrapper_class ); ?>">
                    <span class="ht-product-ratting">
                        <span class="ht-product-user-ratting">
                            <?php for($i = 1; $i <= 5; $i++){
                                if($i <= $rating_whole || $percentage > 90){
                                    echo '<i class="'.esc_attr($icon_prefix).' fa-star"></i>';
                                } else {
                                    if( $rating_fraction > 0 && $flug == 0 ){
                                        if( $icon_svg == 'active' || $block == 'yes' ){
                                            echo '<i class="fa fa-star-half-o"></i>';
                                        }else{
                                            echo '<i class="fas fa-star-half-alt"></i>';
                                        }
                                        $flug = 1;
                                    } else {
                                        if( $icon_svg == 'active' || $block == 'yes' ){
                                            echo '<i class="fa fa-star-o"></i>';
                                        }else{
                                            echo '<i class="far fa-star empty"></i>';
                                        }
                                    }
                                }
                            } ?>
                        </span>
                    </span>
                </div>
                 <?php
                    $html = ob_get_clean();
                } else {
                    $html  = '';
                }

                return $html;
        }
    }

    // Geneate product rating
    function woolentor_wc_product_rating_generate( $product_obj = null ){
        if ( get_option( 'woocommerce_enable_review_rating' ) === 'no' ) { return; }

            if( $product_obj == null ){
                global $product;
                $product_obj = $product;
            }

            if ( $product_obj && is_a( $product_obj, 'WC_Product' ) ) {

                $rating_count = $product_obj->get_rating_count();
                $average      = $product_obj->get_average_rating();
                $rating_whole = floor($average);
                $rating_fraction = $average - $rating_whole;
                $flug = 0;
                $percentage = (($average / 5) * 100);

                $html = '';

                if ( $rating_count > 0 ) {
                    ob_start();
                    for($i = 1; $i <= 5; $i++){
                        if( $i <= $rating_whole || $percentage > 90 ){
                            echo '<svg class="star" viewBox="0 0 20 20"><path fill="currentColor" d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>';
                        } else {
                            if( $rating_fraction > 0 && $flug == 0 ){
                                echo '<svg class="star empty-half" viewBox="0 0 576 512"><path fill="currentColor" d="M288.1 353.6c10 0 19.9 2.3 29 7l74.4 37.9l-13-82.5c-3.2-20.2 3.5-40.7 17.9-55.2l59-59.1l-82.5-13.1c-20.2-3.2-37.7-15.9-47-34.1l-38-74.4v273.6zM457.4 489c-7.3 5.3-17 6.1-25 2l-144.3-73.4L143.8 491c-8 4.1-17.7 3.3-25-2s-11-14.2-9.6-23.2l25.2-159.9L20 191.4c-6.4-6.4-8.6-15.8-5.8-24.4s10.1-14.9 19.1-16.3l159.9-25.4l73.6-144.2c4.1-8 12.4-13.1 21.4-13.1s17.3 5.1 21.4 13.1L383 125.3l159.9 25.4c8.9 1.4 16.3 7.7 19.1 16.3s.5 18-5.8 24.4L441.7 305.9L467 465.8c1.4 8.9-2.3 17.9-9.6 23.2"/></svg>';
                                $flug = 1;
                            } else {
                                echo '<svg class="star empty" viewBox="0 0 20 20"><path fill="currentColor" d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>';
                            }
                        }
                    }
                    $html = ob_get_clean();
                }

                return $html;

            }

    }

    // HTML Markup Render in footer
    function woolentor_html_render_infooter(){
        if ( true === apply_filters( 'woolentor_footer_content_visibility', true ) ) {
            do_action( 'woolentor_footer_render_content' );
        }
    }
    add_action( 'wp_footer', 'woolentor_html_render_infooter' );

    /**
     * [woolentor_stock_status]
     */
    function woolentor_stock_status( $order_text, $available_text, $product_id ){

        if ( get_post_meta( $product_id, '_manage_stock', true ) == 'yes' ) {

            $total_stock = get_post_meta( $product_id, 'woolentor_total_stock_quantity', true );

            if ( ! $total_stock ) { echo '<div class="stock-management-progressbar">'.esc_html__( 'Set the initial stock amount from', 'woolentor' ).' <a href="'.get_edit_post_link( $product_id ).'" target="_blank">'.esc_html__( 'here', 'woolentor' ).'</a></div>'; return; } // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

            $current_stock = round( get_post_meta( $product_id, '_stock', true ) );

            $total_sold = $total_stock > $current_stock ? $total_stock - $current_stock : 0;
            $percentage = $total_sold > 0 ? round( $total_sold / $total_stock * 100 ) : 0;

            if ( $current_stock > 0 ) {
                echo '<div class="woolentor-stock-progress-bar">';
                    echo '<div class="wlstock-info">';
                        echo '<div class="wltotal-sold">' . esc_html__( $order_text, 'woolentor' ) . '<span>' . esc_html( $total_sold ) . '</span></div>';
                        echo '<div class="wlcurrent-stock">' . esc_html__( $available_text, 'woolentor' ) . '<span>' . esc_html( $current_stock ) . '</span></div>';
                    echo '</div>';
                    echo '<div class="wlprogress-area" title="' . esc_html__( 'Sold', 'woolentor' ) . ' ' . esc_attr( $percentage ) . '%">';
                        echo '<div class="wlprogress-bar"style="width:' . esc_attr( $percentage ) . '%;"></div>';
                    echo '</div>';
                echo '</div>';
            }else{
                echo '<div class="stock-management-progressbar">'.esc_html__( 'Set the initial stock amount from', 'woolentor' ).' <a href="'.get_edit_post_link( $product_id ).'" target="_blank">'.esc_html__( 'here', 'woolentor' ).'</a></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            }

        }

    }

    /**
     * [woolentor_minmax_price_limit]
     * @return [array] Price Limit
     * @todo Remove in future. and use new function `woolentor_minmax_price_limit()` instead of this.
     */
    function woolentor_minmax_price_limit_old() {
        global $wpdb;

        $value_min_cache_key  = 'woolentor_min_value_price';
        $value_max_cache_key  = 'woolentor_max_value_price';
        $value_min = wp_cache_get( $value_min_cache_key );
        $value_max = wp_cache_get( $value_max_cache_key );

        if ( false === $value_min ) {
            $value_min = $wpdb->get_var( $wpdb->prepare( "SELECT MIN( CAST( meta_value AS DECIMAL(10, 2) ) ) 
                FROM {$wpdb->postmeta} 
                WHERE meta_key = %s 
                AND meta_value REGEXP '^[0-9]+(\.[0-9]+)?$'", 
                '_price' 
            ));
            wp_cache_set( $value_min_cache_key, $value_min );
        }

        if ( false === $value_max ) {
            $value_max = $wpdb->get_var( $wpdb->prepare( "SELECT MAX( CAST( meta_value AS DECIMAL(10, 2) ) ) 
                FROM {$wpdb->postmeta} 
                WHERE meta_key = %s 
                AND meta_value REGEXP '^[0-9]+(\.[0-9]+)?$'", 
                '_price' 
            ));
            wp_cache_set( $value_max_cache_key, $value_max );
        }

        return apply_filters( 
            'woolentor_minmax_price_limit', 
            [
                'min' => (int)$value_min,
                'max' => (int)$value_max,
            ]
        );
    }

    /**
     * [woolentor_minmax_price_limit]
     * @return [array] Price Limit
     */
    function woolentor_minmax_price_limit() {
        global $wpdb;

        if ( ! woolentor_is_woocommerce() ) {
            return array(
                'min' => 0,
                'max' => 0,
            );
        }

        $use_contextual = apply_filters( 'woolentor_minmax_price_limit_use_contextual_taxonomy', true );

        $tax_query = array();
        if ( $use_contextual && class_exists( 'WooLentorProductQuery', false ) ) {
            $tax_query = WooLentorProductQuery::instance()->get_tax_query();
        }

        $tax_query = apply_filters( 'woolentor_minmax_price_limit_tax_query', $tax_query );

        $cache_suffix = 'global';
        if ( ! empty( $tax_query ) && is_array( $tax_query ) ) {
            $cache_suffix = md5( wp_json_encode( $tax_query ) );
        }

        $cache_group         = 'woolentor_price_bounds';
        $value_min_cache_key = 'woolentor_min_value_price_' . $cache_suffix;
        $value_max_cache_key = 'woolentor_max_value_price_' . $cache_suffix;

        $value_min = wp_cache_get( $value_min_cache_key, $cache_group );
        $value_max = wp_cache_get( $value_max_cache_key, $cache_group );

        if ( false !== $value_min && false !== $value_max ) {
            return apply_filters(
                'woolentor_minmax_price_limit',
                array(
                    'min' => (int) $value_min,
                    'max' => (int) $value_max,
                ),
                $tax_query
            );
        }

        $price_meta_clause = $wpdb->prepare(
            "( {$wpdb->posts}.ID = pm.post_id AND pm.meta_key = %s AND pm.meta_value REGEXP '^[0-9]+(\\.[0-9]+)?$' )",
            '_price'
        );

        if ( empty( $tax_query ) ) {
            // All published products with a valid _price row (catalog-wide).
            $sql = "SELECT MIN( CAST( pm.meta_value AS DECIMAL(10, 2) ) ), MAX( CAST( pm.meta_value AS DECIMAL(10, 2) ) )
				FROM {$wpdb->posts}
				INNER JOIN {$wpdb->postmeta} pm ON {$price_meta_clause}
				WHERE {$wpdb->posts}.post_type = 'product'
				AND {$wpdb->posts}.post_status = 'publish'";
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- No external fragments; $price_meta_clause uses prepare().
            $row = $wpdb->get_row( $sql, ARRAY_N );
        } else {
            $tax_sql       = new WP_Tax_Query( $tax_query );
            $sql_fragments = $tax_sql->get_sql( $wpdb->posts, 'ID' );

            $sql = "SELECT MIN( CAST( pm.meta_value AS DECIMAL(10, 2) ) ), MAX( CAST( pm.meta_value AS DECIMAL(10, 2) ) )
				FROM {$wpdb->posts}
				INNER JOIN {$wpdb->postmeta} pm ON {$price_meta_clause}
				{$sql_fragments['join']}
				WHERE {$wpdb->posts}.post_type = 'product'
				AND {$wpdb->posts}.post_status = 'publish'
				{$sql_fragments['where']}";
            // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Tax SQL from WP_Tax_Query; price clause prepared above.
            $row = $wpdb->get_row( $sql, ARRAY_N );
        }

        $value_min = ( isset( $row[0] ) && null !== $row[0] && '' !== $row[0] ) ? $row[0] : 0;
        $value_max = ( isset( $row[1] ) && null !== $row[1] && '' !== $row[1] ) ? $row[1] : 0;

        wp_cache_set( $value_min_cache_key, $value_min, $cache_group );
        wp_cache_set( $value_max_cache_key, $value_max, $cache_group );

        return apply_filters(
            'woolentor_minmax_price_limit',
            array(
                'min' => (int) $value_min,
                'max' => (int) $value_max,
            ),
            $tax_query
        );
    }

     /**
     * Product Hover Image For Universal all addon and any addon if need.
     *
     * @return void
     */
    function woolentor_product_secondary_image($gallery_images_ids, $image_size) {

		$hover_image_id = '';
        if( !empty( $gallery_images_ids[0] ) ){
            $hover_image_id = $gallery_images_ids[0];
        }

        if ( $hover_image_id != '' ) {
            $img = wp_get_attachment_image( $hover_image_id, $image_size );
            ?>
                <div class="woolentor-product-secondary-img">
                    <a href="<?php echo esc_url( get_permalink() ); ?>">
                        <?php echo wp_kses_post($img); ?>
                    </a>
                </div>
            <?php
        }

    }

}

/**
 * [woolentor_pro_get_taxonomies]
 * @return [array] product texonomies
 */
function woolentor_get_taxonomies( $object = 'product', $skip_terms = false ) {
    $all_taxonomies = get_object_taxonomies( $object );
    $taxonomies_list = [];
    foreach ( $all_taxonomies as $taxonomy_data ) {
        $taxonomy = get_taxonomy( $taxonomy_data );
        if( $skip_terms === true ){
            if( ( $taxonomy->show_ui ) && ( 'pa_' !== substr( $taxonomy_data, 0, 3 ) ) ) {
                $taxonomies_list[ $taxonomy_data ] = $taxonomy->label;
            }
        }else{
            if( $taxonomy->show_ui ) {
                $taxonomies_list[ $taxonomy_data ] = $taxonomy->label;
            }
        }
    }
    return $taxonomies_list;
}

/**
 * [woolentor_order_by_opts]
 * @return [array] [description]
 */
function woolentor_order_by_opts() {
    $options = [
        'none'                  => esc_html__( 'None', 'woolentor' ),
        'ID'                    => esc_html__( 'ID', 'woolentor' ),
        'date'                  => esc_html__( 'Date', 'woolentor' ),
        'name'                  => esc_html__( 'Name', 'woolentor' ),
        'title'                 => esc_html__( 'Title', 'woolentor' ),
        'comment_count'         => esc_html__( 'Comment count', 'woolentor' ),
        'rand'                  => esc_html__( 'Random', 'woolentor' ),
        'featured'              => esc_html__( 'Featured', 'woolentor' ),
        '_price'                => esc_html__( 'Product Price', 'woolentor' ),
        'total_sales'           => esc_html__( 'Top Seller', 'woolentor' ),
        '_wc_average_rating'    => esc_html__( 'Top Rated', 'woolentor' ),
    ];
    return apply_filters( 'woolentor_order_by_opts', $options );

}

/**
 * [woolentor_exist_quick_checkout]
 * @return [bool]
 */
function woolentor_exist_quick_checkout(){
    if( woolentor_get_option( 'enable', 'woolentor_quick_checkout_settings', 'off' ) == 'on' ){
        return true;
    }else{
        return false;
    }
}

/**
 * [woolentor_exist_compare_plugin]
 * @return [bool]
 */
function woolentor_exist_compare_plugin(){
    if( class_exists('Ever_Compare') || class_exists('\EverCompare\Frontend\Manage_Compare') ){
        return true;
    }elseif( class_exists('YITH_Woocompare') ){
        return true;
    }else{
        return false;
    }
}

/**
* Usages: Compare button shortcode [yith_compare_button] From "YITH WooCommerce Compare" plugins.
* Plugins URL: https://wordpress.org/plugins/yith-woocommerce-compare/
* File Path: yith-woocommerce-compare/includes/class.yith-woocompare-frontend.php
* The Function "woolentor_compare_button" Depends on YITH WooCommerce Compare plugins. If YITH WooCommerce Compare is installed and actived, then it will work.
*/
function woolentor_compare_button( $button_arg = array() ){

    global $product;

    if( $product === null ){
        $product = function_exists('wc_get_product') ? wc_get_product( woolentor_get_last_product_id() ) : null;
    }

    $product_id = $product->get_id();

    $button_style       = !empty( $button_arg['style'] ) ? $button_arg['style'] : 1;
    
    $button_title       = !empty( $button_arg['title'] ) ? $button_arg['title'] : esc_html__('Add to Compare','woolentor');
    $button_text        = !empty( $button_arg['btn_text'] ) ? $button_arg['btn_text'] : esc_html__('Add to Compare','woolentor');
    $button_added_text  = !empty( $button_arg['btn_added_txt'] ) ? $button_arg['btn_added_txt'] : esc_html__( 'Product Added','woolentor' );

    if( class_exists('Ever_Compare') || class_exists('\EverCompare\Frontend\Manage_Compare') ){

        if( !empty( $button_arg['btn_text_type'] ) && $button_arg['btn_text_type'] === 'text'){
            $button_text        = woolentor_get_option( 'button_text','ever_compare_settings_tabs', 'Compare' );
            $button_added_text  = woolentor_get_option( 'added_button_text','ever_compare_settings_tabs', 'Added' );
            $button_title       = $button_text;
        }

        $comp_link = \EverCompare\Frontend\Manage_Compare::instance()->get_compare_page_url();
        echo '<a title="'.esc_attr( $button_title ).'" href="'.esc_url( $comp_link ).'" class="htcompare-btn woolentor-compare" data-added-text="'.esc_attr( $button_added_text ).'" data-product_id="'.esc_attr( $product_id ).'" aria-label="'.esc_attr__('Compare','woolentor-pro').'" rel="nofollow">'.$button_text.'</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

    }elseif( class_exists('YITH_Woocompare') ){
        $comp_link = home_url() . '?action=yith-woocompare-add-product';
        $comp_link = add_query_arg('id', $product_id, $comp_link);

        if( $button_style == 1 ){
            if( class_exists('YITH_Woocompare_Frontend') ){
                echo do_shortcode('[yith_compare_button]');
            }
        }else{
            echo '<a title="'. esc_attr__('Add to Compare', 'woolentor') .'" href="'. esc_url( $comp_link ) .'" class="woolentor-compare compare" data-product_id="'. esc_attr( $product_id ) .'" aria-label="'.esc_attr__('Compare','woolentor-pro').'" rel="nofollow">'.esc_html__( 'Compare', 'woolentor' ).'</a>';
        }
    }else{
        return 0;
    }

}



/**
 * [woolentor_has_wishlist_plugin]
 * @return [bool]
 */
function woolentor_has_wishlist_plugin(){
    if( class_exists('WishSuite_Base') || class_exists('\WishSuite\Frontend\Manage_Wishlist') ){
        return true;
    }elseif( class_exists('YITH_WCWL') ){
        return true;
    }elseif( class_exists('TInvWL_Public_AddToWishlist') ){
        return true;
    }else{
        return apply_filters('woolentor_has_wishlist_plugin', false);
    }
}

/**
* Usages: "woolentor_add_to_wishlist_button()" function is used  to modify the wishlist button from "YITH WooCommerce Wishlist" plugins.
* Plugins URL: https://wordpress.org/plugins/yith-woocommerce-wishlist/
* File Path: yith-woocommerce-wishlist/templates/add-to-wishlist.php
* The below Function depends on YITH WooCommerce Wishlist plugins. If YITH WooCommerce Wishlist is installed and actived, then it will work.
*/

function woolentor_add_to_wishlist_button( $normalicon = '<i class="fa fa-heart-o"></i>', $addedicon = '<i class="fa fa-heart"></i>', $tooltip = 'no' ) {
    global $product;

    if( $product === null ){
        $product = function_exists('wc_get_product') ? wc_get_product( woolentor_get_last_product_id() ) : null;
    }

    $output = '';

    if( class_exists('WishSuite_Base') || class_exists('\WishSuite\Frontend\Manage_Wishlist') ){

        $button_class = ' wishlist'.( $tooltip == 'yes' ? '' : ' wltooltip_no' );

        $button_args = [
            'btn_class' => $button_class
        ];
        
        $wishsuite_filter = function( $button_arg ) use ( $button_args ) {
            if( strpos( $button_arg['button_class'], 'wishlist' ) === false ){
                $button_arg['button_class'] .= $button_args['btn_class'];
            }
            return $button_arg;
        };

        add_filter( 'wishsuite_button_arg', $wishsuite_filter, 90, 1 );
        $output .= do_shortcode('[wishsuite_button]');
        remove_filter( 'wishsuite_button_arg', $wishsuite_filter, 90 );

        return $output;

    }elseif( class_exists('TInvWL_Public_AddToWishlist') ){
        ob_start();
        TInvWL_Public_AddToWishlist::instance()->htmloutput();
        $output .= ob_get_clean();
        return $output;

    }elseif( class_exists( 'YITH_WCWL' ) ){

        if( !empty( get_option( 'yith_wcwl_wishlist_page_id' ) ) ){
            global $yith_wcwl;
            $url          = YITH_WCWL()->get_wishlist_url();
            $product_type = $product->get_type();
            $exists       = class_exists('YITH_WCWL_Wishlists') ? yith_wcwl_wishlists()->is_product_in_wishlist( $product->get_id() ) : $yith_wcwl->is_product_in_wishlist( $product->get_id() );
            $classes      = 'class="add_to_wishlist"';
            $add          = get_option( 'yith_wcwl_add_to_wishlist_text' );
            $browse       = get_option( 'yith_wcwl_browse_wishlist_text' );
            $added        = get_option( 'yith_wcwl_product_added_text' );

            $output  .= '<div class="'.( $tooltip == 'yes' ? '' : 'tooltip_no' ).' wishlist button-default yith-wcwl-add-to-wishlist add-to-wishlist-' . esc_attr( $product->get_id() ) . '">';
                $output .= '<div class="yith-wcwl-add-button';
                    $output .= $exists ? ' hide" style="display:none;"' : ' show"';
                    $output .= '><a href="' . esc_url( htmlspecialchars( YITH_WCWL()->get_wishlist_url() ) ) . '" data-product-id="' . esc_attr( $product->get_id() ) . '" data-product-type="' . esc_attr( $product_type ) . '" ' . $classes . ' aria-label="'.esc_attr__('Wishlist','woolentor-pro').'" rel="nofollow">'.$normalicon.'<span class="ht-product-action-tooltip">'.esc_html( $add ).'</span></a>';
                    $output .= '<i class="fa fa-spinner fa-pulse ajax-loading" style="visibility:hidden"></i>';
                $output .= '</div>';

                $output .= '<div class="yith-wcwl-wishlistaddedbrowse hide" style="display:none;"><a class="" href="' . esc_url( $url ) . '" aria-label="'.esc_attr__('Wishlist','woolentor-pro').'" rel="nofollow">'.$addedicon.'<span class="ht-product-action-tooltip">'.esc_html( $browse ).'</span></a></div>';
                $output .= '<div class="yith-wcwl-wishlistexistsbrowse ' . ( $exists ? 'show' : 'hide' ) . '" style="display:' . ( $exists ? 'block' : 'none' ) . '"><a href="' . esc_url( $url ) . '" class="" aria-label="'.esc_attr__('Wishlist','woolentor-pro').'" rel="nofollow">'.$addedicon.'<span class="ht-product-action-tooltip">'.esc_html( $added ).'</span></a></div>';
            $output .= '</div>';

            return $output;
        }

    }else{
        return apply_filters('woolentor_add_to_wishlist_output', 0 ,$normalicon , $addedicon , $tooltip);
    }


}

/**
 * [woolentor_has_quickview]
 * @return [bool]
 */
function woolentor_has_quickview(){
    // $status = woolentor_get_option( 'enable', 'woolentor_quickview_settings', 'on' );
    // if( $status == 'on' ){
    //     return true;
    // }else{
    //     return apply_filters('woolentor_has_quickview', false);
    // }
    
    if( class_exists('\Woolentor\Modules\QuickView\Frontend\Button_Manager') ){
        return true;
    }else{
        return apply_filters('woolentor_has_quickview', false);
    }

}

/*
* Ajax login Action
*/
global $user;
if ( empty( $user->ID ) ) {
    add_action('init', 'woolentor_ajax_login_init' );
}

function woolentor_ajax_login_init() {
    add_action( 'wp_ajax_nopriv_woolentor_ajax_login', 'woolentor_ajax_login' );
}

/*
 * ajax login
 */
function woolentor_ajax_login(){
    
    // $message = WC_Form_Handler::process_login();

    $all_notices = wc_print_notices( true );

    wp_send_json_success(
        [
            'notices' => $all_notices,
        ]
    );

    wp_die();

}

/**
 * Get Image Sizes
 */
function woolentor_get_image_size() {
    $sizes = get_intermediate_image_sizes();
    $filter = array('full' => 'Full');
    foreach ( $sizes as $value ) {
        $filter[$value] = ucwords( str_replace( array('_', '-'), array(' ', ' '), $value ) );
    }
    return $filter;
}

/**
 * Get Themes
 *
 * @return boolean
 */
function woolentor_get_theme_byname( $name ){
    $current_theme = wp_get_theme( $name );
    return $current_theme->exists();
}
/**
 * Get the directory name of the current theme regardless of the child theme.
 * 
 * @return // The directory name of the theme's "stylesheet" files, inside the theme root.
 */
function woolentor_get_current_theme_directory(){
    $current_theme_dir  = '';
    $current_theme      = wp_get_theme();
    if( $current_theme->exists() && $current_theme->parent() ){
        $parent_theme = $current_theme->parent();

        if( $parent_theme->exists() ){
            $current_theme_dir = $parent_theme->get_stylesheet();
        }
    } elseif( $current_theme->exists() ) {
        $current_theme_dir = $current_theme->get_stylesheet();
    }

    return $current_theme_dir;
}

/*
 * Products not found content.
 */
function woolentor_products_not_found_content(){
    return '<div class="products-not-found"><p class="woocommerce-info">' . esc_html__( 'No products were found matching your selection.','woolentor' ) . '</p></div>';
}

/**
 * Get countries
 */
if( !function_exists('woolentor_get_countries') ){
    function woolentor_get_countries(){
        $output = array();

        if( class_exists('WC_Countries') ){
            $countries = new WC_Countries();

            if ( is_object( $countries ) && ! empty( $countries ) ) {
                $countries = $countries->get_countries();

                if ( is_array( $countries ) && ! empty( $countries ) ) {
                    $output = $countries;
                }
            }
        }

        return $output;
    }
}

/**
 * Get users
 */
if( !function_exists('woolentor_get_users') ){
    function woolentor_get_users(){
        $options = array();

        $query = new WP_User_Query( array( 'fields' => array( 'display_name', 'ID' ) ) );
        if ( ! is_wp_error( $query ) && ! empty( $query->get_results() ) ) {
            foreach ( $query->get_results() as $item ) {
                $options[$item->ID] = $item->display_name;
            }
            }

        return $options;
    }
}

/**
 * Get user roles
 */
if( !function_exists('woolentor_get_user_roles') ){
    function woolentor_get_user_roles(){
        global $wp_roles;
        $options = array();

        if ( ! empty( $wp_roles ) ) {
            if ( ! empty( $wp_roles->roles ) ) {
                foreach ( $wp_roles->roles as $role_key => $role_value ) {
                    $options[$role_key] = $role_value['name'];
                }
            }
        }

        return $options;
    }
}

/**
 * Safe base URL for the product filter links.
 *
 * remove_query_arg() falls back to the raw $_SERVER['REQUEST_URI'] when it is given
 * false, and WordPress' build_query() emits parameter NAMES unencoded, so an attacker
 * supplied parameter name travels into the generated link untouched. Rebuilding the
 * query string with PHP's own http_build_query() keeps every active filter intact
 * while URL encoding the names as well as the values.
 *
 * @return string
 */
if( !function_exists('woolentor_filter_safe_current_url') ){
    function woolentor_filter_safe_current_url() {
        $request_uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';

        if( empty( $request_uri ) ){
            return '';
        }

        $parts = explode( '?', $request_uri, 2 );
        // URL-encode [ ] in the path so it can never run as a shortcode.
        $path  = str_replace( array( '[', ']' ), array( '%5B', '%5D' ), $parts[0] );

        $query_args = array();
        if( isset( $parts[1] ) ){
            wp_parse_str( $parts[1], $query_args );
        }

        return empty( $query_args ) ? $path : $path . '?' . http_build_query( $query_args );
    }
}

/**
 * Generate Filter Term Link
 *
 * @param [type] $filter_type
 * @param [type] $term
 * @param [type] $current_url
 * @return array
 */
if( !function_exists('woolentor_block_filter_generate_term_link') ){
    function woolentor_block_filter_generate_term_link( $filter_type, $term, $current_url = false ) {

        // Never let remove_query_arg() fall back to the raw request: rebuild a safe
        // base URL where the query string parameter names are URL encoded too.
        if ( empty( $current_url ) ) {
            $current_url = woolentor_filter_safe_current_url();
        }

        // remove_query_arg() only falls back to the current request when it is given false.
        // A null reaches strstr() inside add_query_arg(), which is deprecated on PHP 8.1+.
        if ( empty( $current_url ) ) {
            $current_url = false;
        }

        $filter_name = $filter_type;
        $str = substr( $filter_type, 0, 3 );
        if( 'pa_' === $str ){
            $filter_name = 'filter_' . wc_attribute_taxonomy_slug( $filter_type );
        }

        if( $filter_name === 'product_cat' || $filter_name === 'product_tag' || $filter_name === 'product_brand'){
            $filter_name = 'woolentor_'.$filter_name;
        }

        $current_filter = isset( $_GET[ $filter_name ] ) ? explode( ',', wc_clean( wp_unslash( $_GET[ $filter_name ] ) ) ) : array();
        $option_is_set  = in_array( $term->slug, $current_filter, true );

        // Generate choosen Class
        if( in_array( $term->slug, $current_filter ) ){
            $active_class = 'wlchosen';
        }else{
            $active_class = '';
        }

        // Term Link
        $current_filter = array_map( 'sanitize_title', $current_filter );
        if ( ! in_array( $term->slug, $current_filter, true ) ) {
            $current_filter[] = $term->slug;
        }
        $link = remove_query_arg( $filter_name, $current_url );

        foreach ( $current_filter as $key => $value ) {
            if ( $option_is_set && $value === $term->slug ) {
                unset( $current_filter[ $key ] );
            }
        }

        if ( ! empty( $current_filter ) ) {
            asort( $current_filter );
            $link = add_query_arg( 'wlfilter', '1', $link );
            $link = add_query_arg( $filter_name, implode( ',', $current_filter ), $link );
            $link = str_replace( '%2C', ',', $link );
        }
        return [
            'link'  => $link,
            'class' => $active_class,
        ];

    }
}
/**
 * Can this product go into the cart as part of a set, without asking the shopper anything?
 *
 * Lives here, in a file `Base::include_files()` loads on every request, because **two callers
 * that must never disagree** ask it: the Product Bundle widget, which decides what to list and
 * what to price, and the `woolentor_add_bundle_to_cart` endpoint, which decides what actually
 * goes in. If they diverge the shopper reads one total and is charged another.
 *
 * It started as a static method on the widget class and that was wrong: the widget is registered
 * on `elementor/widgets/register`, a hook admin-ajax.php never fires, so the endpoint's
 * `class_exists()` check was false on every real request and **every item was skipped**. A plain
 * function in an always-loaded file has no such dependency.
 *
 * A variable product needs a variation chosen and an external one lives on someone else's site;
 * neither can be added blind. An out-of-stock item would silently shrink the set.
 *
 * @param  WC_Product|false|null $product
 * @param  int                   $product_id
 * @return bool
 */
function woolentor_bundle_item_is_addable( $product, $product_id ) {
    return $product instanceof \WC_Product
        && 'publish' === get_post_status( $product_id )
        && $product->is_purchasable()
        && $product->is_in_stock()
        && ! $product->is_type( 'variable' )
        && ! $product->is_type( 'external' );
}

/**
 * Shop-wide rating summary for the Social Proof widget: the average, the review count and how
 * many reviews sit at each star.
 *
 * Six of the ten reference sections print an aggregate and one draws a full histogram, so this is
 * needed on most variants. It aggregates the `rating` comment meta across **every approved review
 * of every published product**, which grows with the catalogue — hence the transient. Without it
 * the query would run on every page view of every page carrying the widget.
 *
 * It lives here, in a file `Base::include_files()` loads unconditionally, for the same reason
 * `woolentor_bundle_item_is_addable()` does: more than one caller needs it and the widget class
 * is only loaded on `elementor/widgets/register`.
 *
 * Returns zeroes when the shop has no reviews. Callers must render nothing in that case rather
 * than an empty row of stars — see §3 of blueprint/social-proof-widget-plan.md.
 *
 * @return array  [ 'average' => float, 'count' => int, 'counts' => [5=>int,…,1=>int] ]
 */
function woolentor_sp_rating_summary() {

    $cached = get_transient( 'woolentor_sp_rating_summary' );

    if ( is_array( $cached ) ) {
        return $cached;
    }

    global $wpdb;

    $rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- aggregate over comment meta, cached in a transient below.
        "SELECT cm.meta_value AS rating, COUNT(*) AS total
           FROM {$wpdb->commentmeta} cm
     INNER JOIN {$wpdb->comments} c ON c.comment_ID = cm.comment_id
     INNER JOIN {$wpdb->posts} p ON p.ID = c.comment_post_ID
          WHERE cm.meta_key = 'rating'
            AND c.comment_approved = '1'
            AND p.post_type = 'product'
            AND p.post_status = 'publish'
       GROUP BY cm.meta_value"
    );

    $counts = [ 5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0 ];
    $total  = 0;
    $sum    = 0;

    foreach ( (array) $rows as $row ) {
        $star = (int) $row->rating;

        if ( $star < 1 || $star > 5 ) {
            continue;
        }

        $n              = (int) $row->total;
        $counts[ $star ] = $n;
        $total          += $n;
        $sum            += $star * $n;
    }

    $summary = [
        'average' => $total ? round( $sum / $total, 1 ) : 0.0,
        'count'   => $total,
        'counts'  => $counts,
    ];

    set_transient( 'woolentor_sp_rating_summary', $summary, DAY_IN_SECONDS );

    return $summary;
}

/**
 * Throw the rating summary away whenever a review could have changed it.
 *
 * Hooked to every transition a review can make: posted, approved or unapproved, edited, trashed,
 * untrashed, spammed and deleted. Miss one and the section quietly shows yesterday's average.
 */
function woolentor_sp_flush_rating_summary() {
    delete_transient( 'woolentor_sp_rating_summary' );
}
add_action( 'comment_post', 'woolentor_sp_flush_rating_summary' );
add_action( 'edit_comment', 'woolentor_sp_flush_rating_summary' );
add_action( 'deleted_comment', 'woolentor_sp_flush_rating_summary' );
add_action( 'trashed_comment', 'woolentor_sp_flush_rating_summary' );
add_action( 'untrashed_comment', 'woolentor_sp_flush_rating_summary' );
add_action( 'spammed_comment', 'woolentor_sp_flush_rating_summary' );
add_action( 'unspammed_comment', 'woolentor_sp_flush_rating_summary' );
add_action( 'transition_comment_status', 'woolentor_sp_flush_rating_summary' );
