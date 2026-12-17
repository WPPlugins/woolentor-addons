<?php
namespace WoolentorOptions\Api;

use WP_REST_Controller;
use WP_Error;

/**
 * Changelog Handler
 */
class ChangeLog extends WP_REST_Controller {

    /**
     * Constructor
     */
    public function __construct() {
        $this->namespace = 'woolentoropt/v1';
        $this->rest_base = 'changelog';
    }

    /**
     * Register Routes
     */
    public function register_routes() {
        // Get changelog data
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base,
            [
                [
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => [$this, 'get_changelog'],
                    'permission_callback' => [$this, 'permissions_check'],
                ]
            ]
        );

        // Mark as read
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/mark-read',
            [
                [
                    'methods'             => \WP_REST_Server::CREATABLE,
                    'callback'            => [$this, 'mark_as_read'],
                    'permission_callback' => [$this, 'permissions_check'],
                ]
            ]
        );

        // Get notification status
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base . '/status',
            [
                [
                    'methods'             => \WP_REST_Server::READABLE,
                    'callback'            => [$this, 'get_status'],
                    'permission_callback' => [$this, 'permissions_check'],
                ]
            ]
        );
    }

    /**
     * Permission Check
     */
    public function permissions_check($request) {
        if (!current_user_can('manage_options')) {
            return new WP_Error(
                'rest_forbidden',
                esc_html__('You do not have permissions to manage this resource.', 'woolentor'),
                ['status' => 401]
            );
        }
        return true;
    }

    /**
     * Get Changelog Data
     */
    public function get_changelog($request) {
        try {
            // Get changelog data from your source
            $changelog = $this->get_changelog_data();
            
            return rest_ensure_response([
                'success' => true,
                'data'    => $changelog
            ]);

        } catch (\Exception $e) {
            return new WP_Error(
                'changelog_error',
                $e->getMessage(),
                ['status' => 500]
            );
        }
    }

    /**
     * Mark Changelog as Read
     */
    public function mark_as_read($request) {
        try {
            $user_id = get_current_user_id();
            $last_version = $this->get_latest_version();
            
            update_user_meta($user_id, 'woolentor_changelog_read', $last_version);
            
            return rest_ensure_response([
                'success' => true,
                'message' => __('Marked as read successfully', 'woolentor')
            ]);

        } catch (\Exception $e) {
            return new WP_Error(
                'mark_read_error',
                $e->getMessage(),
                ['status' => 500]
            );
        }
    }

    /**
     * Get Notification Status
     */
    public function get_status($request) {
        try {
            $user_id = get_current_user_id();
            $last_read = get_user_meta($user_id, 'woolentor_changelog_read', true);
            $latest_version = $this->get_latest_version();
            
            $has_unread = version_compare($last_read, $latest_version, '<');
            
            return rest_ensure_response([
                'success' => true,
                'data'    => [
                    'has_unread' => $has_unread,
                    'last_read'  => $last_read,
                    'latest'     => $latest_version
                ]
            ]);

        } catch (\Exception $e) {
            return new WP_Error(
                'status_error',
                $e->getMessage(),
                ['status' => 500]
            );
        }
    }

    /**
     * Get Latest Version
     */
    private function get_latest_version() {
        $changelog = $this->get_changelog_data();
        return !empty($changelog[0]['version']) ? $changelog[0]['version'] : '1.0.0';
    }

    /**
     * Get Changelog Data
     */
    private function get_changelog_data() {
        return [
            [
                'version' => '3.6.4',
                'date'    => '2026-12-17',
                'changes' => [
                    'Fixes' => [
                        'Update shortcode bracket encoding entities from decimal to hex',
                        'Product Filter and Horizontal Filter (widget and block) URL encoding for shortcode brackets in the request path.',
                        'Quick View add to cart now passes only server-built cart item data.',
                        'Blog Posts widget shortcode bracket encoding in post title, author name and category/tag names.',
                        'Archive Title on author pages now shows the author bio instead of the email address.',
                        'Shortcode bracket encoding in Blog Posts widget excerpt.',
                    ],
                    'Improved' => [
                        'Style pack widgets now load only the CSS file for the style selected in each widget, instead of every style file. A page with 4 pack widgets now loads 4 stylesheets instead of 16.',
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.6.2',
                'date'    => '2026-12-08',
                'changes' => [
                    'New Features' => [
                        'Filter for track the recent view product.',
                    ],
                    'Fixes' => [
                        'Freeze on moble screen with slick slider dot showing issue.'
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.6.1',
                'date'    => '2026-11-30',
                'changes' => [
                    'New Features' => [
                        'Currency Switcher Browser (cache-friendly) option for currency switch module.',
                    ],
                    'Fixes' => [
                        'Improve page list showing field classic field to ajax search for batter performance.',
                        'Template list showing dropdown convert classic mode to ajax search filed all settings option.',
                        'Taxonomy list showing dropdown query performance issue resolved and exclude the query from rest api end point.',
                        'Content Injection issue with the search query params with product filter Elementor widget and Block.',
                    ],
                    'Compatibility' => [
                        'WPML String translation in Free all module and template builder.',
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.5.9',
                'date'    => '2026-11-17',
                'changes' => [
                    'New Features' => [
                        'Product Compare Table - Elementor Addon flowing by 2026 tread.',
                    ],
                    'Fixes' => [
                        'Slider activation issue with tabs and Accordion',
                        'Badge shows twice issue in product showcase Elementor widget.',
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.5.7',
                'date'    => '2026-11-09',
                'changes' => [
                    'New Features' => [
                        'Flash Sale - Elementor Addon flowing by 2026 tread'
                    ],
                    'Fixes' => [
                        'Flash same module discount badge showing issue in side mini cart.',
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.5.6',
                'date'    => '2026-11-04',
                'changes' => [
                    'Fixes' => [
                        'Template Id parsing waring for non english site.',
                        'Badge default value marge for ignore the warning.',
                        'Some minor bugs fixed.'
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.5.5',
                'date'    => '2026-10-19',
                'changes' => [
                    'New Features' => [
                        'Blog Post Elementor Addon flowing by 2026 tread.',
                        'Tabs menu style option Product showcase elementor widget.'
                    ],
                    'Fixes' => [
                        'Free Shipping Bar - Module mode should not add free shipping to all packages globally.',
                        'Mobile layout two column issue in product showcase elementor widget.',
                        'Elementor condition build issue in (Social Proof, Product bundle, shop by category, Shop the Look and Product showcase) widget.',
                        'Some minor bugs fixed.',
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.5.4',
                'date'    => '2026-10-29',
                'changes' => [
                    'New Features' => [
                        'Blog Post Elementor Addon flowing by 2026 tread.',
                    ],
                    'Fixes' => [
                        'Grid Product layout not showing issue in Elementor editor when Elementor Flexbox container is enabled.',
                        'Social proof elementor addon field conditions build warning.',
                        'Editorial, Luxury and Magazine layout Product Grid broken issue in Gutenberg Editor.',
                        'Product dimension filed style issue in the block editor panel.',
                        'Quick action button and Add to cart button style issue in the Gutenberg Product Grid Modern, Editor, Luxury and Magazine Block.',
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.5.3',
                'date'    => '2026-09-22',
                'changes' => [
                    'New Features' => [
                        '2 (Product Bundle and Social Proof) Elementor Addon flowing by 2026 tread.',
                        '2 (Product Bundle and Social Proof) with 12 variant Elementor Addon flowing by 2026 tread. (Pro)',
                    ],
                    'Fixes' => [
                        'Remove deprecated Add to Cart button markup in product page (Razorpay gateway plugin).',
                        'Some minor bugs fixed.',
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.5.2',
                'date'    => '2026-09-17',
                'changes' => [
                    'New Features' => [
                        'Slider option in (Product Grid - Modern, Product Grid Editorial and Product Grid Luxury) Elementor Addon (Pro).',
                        'Show variation / item data in side mini cart. (Pro)',
                    ],
                    'Fixes' => [
                        'Product tab grid column render issue in mobile device.',
                        'Stored Cross-Site Scripting (XSS) vulnerability in the Product Filter Horizontal and Vertical elementor addons.',
                        'Some minor bugs fixed.',
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.5.0',
                'date'    => '2026-09-08',
                'changes' => [
                    'New Features' => [
                        'Product Tabs widget column responsive settings.',
                    ],
                    'Fixes' => [
                        'Card info field not show in the checkout page with WooCommerce PayPal plugin.',
                        'Template design broken in the frontend when the template is built with Elementor Flexbox container.',
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.4.9',
                'date'    => '2026-08-31',
                'changes' => [
                    'New Features' => [
                        '3 (Shop by Category, Product Showcase, Shop the Look) Elementor Addon flowing by 2026 tread.',
                        '3 (Shop by Category, Product Showcase, Shop the Look) with 12 variant Elementor Addon flowing by 2026 tread. (Pro)',
                    ],
                    'Fixes' => [
                        'Some Minor bugs fixed',
                        'PayPal Smart button render issue in Single Product Page.',
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.4.8',
                'date'    => '2026-08-24',
                'changes' => [
                    'New Features' => [
                        'Archive page template for all product taxonomies.',
                        '4 (Campaign Banner, Marquee, Offer Banner, Store Highlights) Elementor Addon flowing by 2026 tread.',
                        '4 (Campaign Banner, Marquee, Offer Banner, Store Highlights) with 12 variant Elementor Addon flowing by 2026 tread. (Pro)',
                    ],
                    'Fixes' => [
                        'Quick View product render issue with private and password protected product.'
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.4.7',
                'date'    => '2026-08-18',
                'changes' => [
                    'New Features' => [
                        'Quantity text change option added in Single product Add to cart button.',
                        'Optional "Solid heart when added" icon style, with separate color pickers for default/added heart states in wishlist module.',
                        'selected quantity now carried through wishlist share links in wishlist module.',
                        'Hide Button Text option for an icon-only button in wishlist module.',
                        'Shareable link generate feature added in wishlist module.',
                        'Multi-Step Checkout page addon animation control and offset control option. (Pro)'
                    ],
                    'Fixes' => [
                        'z-index on the wishlist button to stop header overlap.',
                        'button keeps a discernible aria-label even when text is hidden.',
                        'Product view count store issue.',
                        'Quantity increase and decrease issue in Single product Add to cart button.',
                        'Few text Translate issue with the Product grid addon.',
                        'Remove inline JavaScript print issue in few Elementor addons.',
                        'Step navigation and Field Error animation issue. (Pro)',
                        'Invalid date showing issue in license info page. (Pro)',
                        'Price filter wrapper class name typo issue. (Pro)'
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.4.6',
                'date'    => '2026-07-26',
                'changes' => [
                    'New Features' => [
                        'Product Grid Editorial and Magazine Style Load More Button style option has been added. (Pro)',
                        'Checkout Notices Elementor Widget for checkout notice show in any position. (Pro)'
                    ],
                    'Fixes' => [
                        'Abandon cart data fetching issue.',
                        'Option data fetching issue with the Flash-Sale countdown block.',
                        'Abandonment cart module email sending and Analytics data showing issue.'
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.4.5',
                'date'    => '2026-07-12',
                'changes' => [
                    'New Features' => [
                        'Hero Banner Widget in Elementor (6 Variations)',
                        'Hero Banner Widget in Elementor (12 Variations) (Pro)'
                    ],
                    'Fixes' => [
                        'Popup Builder settings saving issue.',
                        'Variation Swatches specific product configure saving issues.',
                        'Add to cart elementor widget throw error in few environments.',
                        'Email Automation task and template create issue. (Pro)',
                        'Order Bump status change issue. (Pro)',
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.4.4',
                'date'    => '2026-06-21',
                'changes' => [
                    'New Features' => [
                        'Express Checkout Button Widget for Elementor (Pro)',
                        'Express Checkout Button Gutenberg Block. (Pro)',
                        'Muti-Bar render issue. (Pro)'
                    ],
                    'Fixes' => [
                        'Minor Issues.',
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.4.3',
                'date'    => '2026-06-15',
                'changes' => [
                    'New Features' => [
                        'Free Shipping Bar Widget in Elementor.',
                        'Free Shipping Bar Block in Gutenberg.',
                        'Cart table - Aura style Widget in Elementor. (Pro)',
                        'Cart Total - Aura style Widget in Elementor. (Pro)',
                        'Cart Cross Sell - Aura style Widget in Elementor. (Pro)',
                        'Empty Cart - Aura style Widget in Elementor. (Pro)'
                    ],
                    'Fixes' => [
                        'Module Drawer Settings icon issue in Module Settings Page.',
                        'Widget Icon CSS Issue.'
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.4.1',
                'date'    => '2026-06-07',
                'changes' => [
                    'New Features' => [
                        'Shortcode for free shipping bar module. Usage: [woolentor_free_shipping_bar]'
                    ],
                    'Fixes' => [
                        'Analytics data fetching API error in Free Shipping Bar module.',
                        'Free Shipping Bar Module CSS Issue with grid view.',
                        'Sales Report To Email Module report generate issue with HOP feature.'
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.4.0',
                'date'    => '2026-05-24',
                'changes' => [
                    'New Features' => [
                        'Free Shipping Bar Module'
                    ],
                    'Fixes' => [
                        'Minor Issues'
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.3.9',
                'date'    => '2026-05-03',
                'changes' => [
                    'New Features' => [
                        'Animation control and box-shadow control option in Modern, Editorial and Luxury Elementor addon.',
                        'Overlay control and overlay color option added in Special day offer banner Elementor addon.',
                        'Typography option has been added in WL: Breadcrumbs Elementor widget.',
                        'Typography option in Gutenberg all Block.',
                        'Minimum and Maximum price range calculate dynamically base on category archive page value.',
                        'Coupon field height control option in cart table (list style) (Pro)'
                    ],
                    'Improved' => [
                        'Template library design for batter UI.',
                        'Currency Switcher field with search input.',
                        'Description hide show toggle issue in Cart table List style Elementor addon. (pro)'
                    ],
                    'Fixes' => [
                        'Wishlist icon render issue with cart table list style addon.',
                        'Elementor widget product expanding grid spacing issue.',
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],

            [
                'version' => '3.3.8',
                'date'    => '2026-04-12',
                'changes' => [
                    'New Features' => [
                        'Show Currency Name and Show Currency Symbol option added in currency Switcher Elementor addon and Gutenberg block.',
                        'Dropdown and currency selected area width control option in Elementor addon and Gutenberg block.',
                        'Link Share button style option added in Compare table elementor addon.',
                        'Shopify like Checkout module Theme Header and Footer enable/disable option and logo area enable/disable option if theme header footer enable.',
                        'Nested Tree view in category list elementor widget. (Pro)'
                    ],
                    'Improved' => [
                        'Template library design for batter UI.',
                        'Currency Switcher field with search input.',
                    ],
                    'Fixes' => [
                        'Wishlist table setting heading saving issue if column is empty.',
                        'Compare table setting heading saving issue if column is empty.',
                        'Lighthouse accessibility audit failures issue with slick slider.',
                        'Single Product Navigation Gutenberg block Icon showing issue. (Pro)'
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.3.6',
                'date'    => '2026-03-29',
                'changes' => [
                    'New Features' => [
                        'Countdown Style option in Flash Sale module.',
                        'Template library for Elementor editor mode.',
                    ],
                    'Fixes' => [
                        'Product review form showing issue in Elementor editor mode.',
                        'TaxDomain early register notice issue with Abandon cart module.',
                        'Template 0 selected issue in ShopLentor > Settings > Others Settings select field if template list not found.',
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.3.5',
                'date'    => '2026-03-11',
                'changes' => [
                    'New Features' => [
                        'Product AJAX search Elementor addon.',
                        'Add AJAX Search product field added and converted all setting with AJAX.',
                        'Add Elementor Custom control added for product search field.',
                    ],
                    'Improved' => [
                        'Template library improvement with popup Redesign.',
                    ],
                    'Fixes' => [
                        'Enable all and disable all button not working issue in setup wizard module step.',
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.3.4',
                'date'    => '2026-02-24',
                'changes' => [
                    'New Features' => [
                        'Add setup wizard.',
                    ],
                    'Fixes' => [
                        'Dashboard layout improvement in laptop screen.'
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.'
                    ],
                ],
            ],
            [
                'version' => '3.3.3',
                'date'    => '2026-02-15',
                'changes' => [
                    'Fixes' => [
                        'Permalink flash issue.'
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.3.2',
                'date'    => '2026-02-01',
                'changes' => [
                    'New Features' => [
                        'Add noflow attribute in product filter link.',
                    ],
                    'Fixes' => [
                        'Elementor promotional widget list rendering issue.',
                        'Infinite scroll and load more product current query issue.',
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.2.9',
                'date'    => '2025-12-01',
                'changes' => [
                    'New Features' => [
                        'Product Grid - Editorial Gutenberg Block.',
                        'Product Grid - Magazine Gutenberg Block.',
                    ],
                    'Fixes' => [
                        'Add to button styling issue for grouped and external products in the Product Grid – Modern widget.',
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.2.8',
                'date'    => '2025-11-23',
                'changes' => [
                    'New Features' => [
                        'Product Grid - Luxury Gutenberg Block.',
                        'Product Grid - Editorial Elementor Widget.',
                        'Product Grid - Magazine Elementor Widget.',
                    ],
                    'Fixes' => [
                        'Two column responsive issue in Product Grid - Luxury widget.',
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.',
                    ],
                ],
            ],
            [
                'version' => '3.2.7',
                'date'    => '2025-11-11',
                'changes' => [
                    'New Features' => [
                        'Product Grid - Modern Gutenberg Block.',
                        'Product Grid - Luxury Elementor Widget.',
                    ],
                    'Fixes' => [
                        'Product Grid - Modern compatibility with product Horizontal and Vertical filter widget.',
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.'
                    ],
                ]
            ],
            [
                'version' => '3.2.6',
                'date'    => '2025-11-02',
                'changes' => [
                    'New Features' => [
                        'Category, review, badge, and pagination style options in the Product Grid – Modern widget.',
                        'Option to show or hide badges in the Product Grid – Modern widget.',
                        'Support for current taxonomy page queries in the Product Grid – Modern widget.',
                        'Custom preloader option for the Quick View module.',
                    ],
                    'Fixes' => [
                        'Add to Cart button styling issue for grouped and external products in the Product Grid – Modern widget.',
                        'Add to Cart button loader display issue with block-supported themes in the Product Grid – Modern widget.',
                        'WooCommerce deprecated script warning.',
                        'Responsive column layout issue.',
                        'Compare icon color change issue in the Add to Cart widget.',
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.'
                    ],
                ]
            ],
            [
                'version' => '3.1.7',
                'date'    => '2025-08-04',
                'changes' => [
                    'New Features' => [
                        'Order By Item remove option in Product Filter and Horizotal Product filter addon.',
                    ],
                    'Fixes' => [
                        'Recent View Counter data save issue.',
                        'Category Spacing issue in Universal Product layout addon.',
                        'Product Badge render issue with Advanced Product Filter module.',
                        'Shopify Like Checkout Module Login Form Error message display issue.',
                        'Orderby warning issue in result Count Addon.',
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.'
                    ],
                ]
            ],
            [
                'version' => '3.1.2',
                'date'    => '2025-04-15',
                'changes' => [
                    'Improvements' => [
                        'Template Library Design and import process.',
                        'Better UI/UX Wishlist and Compare Module Setting.'
                    ],
                    'Fixes' => [
                        'Variation Swatch Color Picker showing issue.',
                        'Variation Swatch showing issue in Product Archive page.',
                        'Wishlist table product remove issue fixed',
                        'Empty Product bases render issue.'
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.'
                    ],
                ]
            ],
            [
                'version' => '3.1.0',
                'date'    => '2025-02-18',
                'changes' => [
                    'Improvements' => [
                        'Enhanced dashboard performance',
                        'Better UI/UX'
                    ],
                    'Fixes' => [
                        'Wishlist icon position issue with add to cart addon.',
                        'Dynamic Text showing issue in Available Stock Progressbar fixed',
                        'Wishlist table product remove issue fixed',
                        'Description, Price and ratting hide show issue fixed in Product Accordion addon',
                        'Description, Price, Title and ratting hide show issue fixed in Product Curvy addon',
                        'Warnings: Undefined Array Keys in Product Stock Progress Bar Block',
                        'Warnings: Undefined Array Keys in Checkout Page'
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.'
                    ],
                ]
            ],
            [
                'version' => '3.0.3',
                'date'    => '2025-01-07',
                'changes' => [
                    'New Features' => [
                        'Sales Report Email Module.',
                        'Smart Cross Sell Popup Module.',
                        'Store Vacation Module.',
                        'Filter hook for Manage category list showing limit in universal product layout.',
                    ],
                    'Fixes' => [
                        'PHP Warning with shopify like checkout module.'
                    ],
                    'Compatibility' => [
                        'Latest WordPress and WooCommerce version.'
                    ],
                ]
            ],
        ];
    }
}