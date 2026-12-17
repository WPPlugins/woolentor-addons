<?php
namespace Woolentor\Modules\CurrencySwitcher;
use WooLentor\Traits\Singleton;
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

/**
 * Page cache compatibility.
 *
 * Prices depend on the currency cookie, so a page cache must keep one copy per currency.
 * Without this, a visitor could get a page cached for another currency. Visitors without the
 * cookie get the default-currency copy.
 */
class Cache_Compat {
    use Singleton;

    /**
     * Currency cookie name.
     */
    const COOKIE = 'woolentor_current_currency_code';

    /**
     * Constructor
     */
    public function __construct(){
        // LiteSpeed Cache (also used by QUIC.cloud): vary every page on the currency cookie.
        add_filter( 'litespeed_vary_cookies', [ $this, 'add_vary_cookie' ] );
        add_filter( 'litespeed_vary_curr_cookies', [ $this, 'add_vary_cookie' ] );

        // WP Rocket: one cache file per currency cookie value.
        add_filter( 'rocket_cache_dynamic_cookies', [ $this, 'add_vary_cookie' ] );
    }

    /**
     * Add the currency cookie to a cache plugin's vary cookie list.
     *
     * @param array $cookies Cookie names.
     * @return array
     */
    public function add_vary_cookie( $cookies ){
        if ( ! is_array( $cookies ) ) {
            $cookies = [];
        }
        if ( ! in_array( self::COOKIE, $cookies, true ) ) {
            $cookies[] = self::COOKIE;
        }
        return $cookies;
    }

}
