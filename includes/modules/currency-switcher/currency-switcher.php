<?php
namespace Woolentor\Modules\CurrencySwitcher;
use WooLentor\Traits\ModuleBase;
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

class Currency_Switcher{

    use ModuleBase;

    /**
     * Class Constructor
     */
    public function __construct(){

        // Definded Constants
        $this->define_constants();

        // Include Nessary file
        $this->include();

        // initialize
        $this->init();

    }

    /**
     * Defined Required Constants
     *
     * @return void
     */
    public function define_constants(){
        define( 'Woolentor\Modules\CurrencySwitcher\MODULE_FILE', __FILE__ );
        define( 'Woolentor\Modules\CurrencySwitcher\MODULE_PATH', __DIR__ );
        define( 'Woolentor\Modules\CurrencySwitcher\WIDGETS_PATH', MODULE_PATH. "/includes/widgets" );
        define( 'Woolentor\Modules\CurrencySwitcher\BLOCKS_PATH', MODULE_PATH. "/includes/blocks" );
        define( 'Woolentor\Modules\CurrencySwitcher\MODULE_URL', plugins_url( '', MODULE_FILE ) );
        define( 'Woolentor\Modules\CurrencySwitcher\MODULE_ASSETS', MODULE_URL . '/assets' );
        define( 'Woolentor\Modules\CurrencySwitcher\ENABLED', self::$_enabled );
    }

    /**
     * Load Required File
     *
     * @return void
     */
    public function include(){
        require_once( MODULE_PATH. "/includes/Functions.php" );
        require_once( MODULE_PATH. "/includes/classes/Admin.php" );
        require_once( MODULE_PATH. "/includes/classes/Frontend.php" );
        require_once( MODULE_PATH. "/includes/classes/Order_Analytics.php" );
        require_once( MODULE_PATH. "/includes/classes/Cache_Compat.php" );
        require_once( MODULE_PATH. "/includes/classes/Widgets_And_Blocks.php" );

        // If Pro active
        if( $this->is_pro() ){
            if( file_exists(WOOLENTOR_ADDONS_PL_PATH_PRO .'includes/modules/currency-switcher/currency-switcher.php')){
                require_once( WOOLENTOR_ADDONS_PL_PATH_PRO .'includes/modules/currency-switcher/currency-switcher.php' );
            }
        }
    }

    /**
     * Module Initilize
     *
     * @return void
     */
    public function init(){
        // For Admin
        if ( $this->is_request( 'admin' ) || $this->is_request( 'rest' ) ) {
            Admin::instance();
        }
        // For Frontend
        if ( self::$_enabled && $this->is_request( 'frontend' ) ) {
            Frontend::instance();
        }

        // Register Widget and blocks
        if( self::$_enabled ){
            Widgets_And_Blocks::instance();
            // Exchange rate on orders + WooCommerce Analytics in store currency. Loaded on every
            // request type: Analytics imports run in cron / Action Scheduler.
            Order_Analytics::instance();
            // Page caches (LiteSpeed, WP Rocket) keep one copy per currency. Loaded on every
            // request type: cache plugins read the list in admin when they write their rules.
            Cache_Compat::instance();
        }

    }

}