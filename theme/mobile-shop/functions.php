<?php
/**
 * توابع قالب فرزند Mobile Shop.
 *
 * @package Mobile_Shop
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // دسترسی مستقیم ممنوع.
}

define( 'MOBILE_SHOP_VERSION', '2.0.0' );
define( 'MOBILE_SHOP_DIR', get_stylesheet_directory() );
define( 'MOBILE_SHOP_URI', get_stylesheet_directory_uri() );

require_once MOBILE_SHOP_DIR . '/inc/setup.php';
require_once MOBILE_SHOP_DIR . '/inc/assets.php';
require_once MOBILE_SHOP_DIR . '/inc/template-tags.php';
require_once MOBILE_SHOP_DIR . '/inc/customizer.php';
require_once MOBILE_SHOP_DIR . '/inc/hooks.php';
require_once MOBILE_SHOP_DIR . '/inc/catalog.php';
require_once MOBILE_SHOP_DIR . '/inc/live-search.php';

if ( class_exists( 'WooCommerce' ) ) {
	require_once MOBILE_SHOP_DIR . '/inc/woocommerce.php';
}
