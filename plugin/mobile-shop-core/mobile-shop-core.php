<?php
/**
 * Plugin Name: Mobile Shop Core
 * Plugin URI:  https://github.com/roxanakhaleghi67/mobile-shop
 * Description: هستهٔ فروشگاه لوازم جانبی موبایل: بازطراحی پنل مدیریت، نقش‌ها، درگاه پرداخت زرین‌پال، پیامک/ایمیل تأیید سفارش، سئوی محصول و ابزار دادهٔ نمونه.
 * Version:     1.0.0
 * Author:      Roxana Khaleghi
 * Text Domain: mobile-shop-core
 * Requires PHP: 7.4
 * WC requires at least: 6.0
 * License:     GPL-2.0-or-later
 *
 * @package Mobile_Shop_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MS_CORE_VERSION', '1.0.0' );
define( 'MS_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'MS_CORE_URI', plugin_dir_url( __FILE__ ) );

/**
 * بارگذاری کلاس‌ها پس از آماده شدن افزونه‌ها.
 */
function ms_core_bootstrap() {
	require_once MS_CORE_DIR . 'includes/class-admin.php';
	require_once MS_CORE_DIR . 'includes/class-demo-importer.php';
	require_once MS_CORE_DIR . 'includes/class-seo.php';
	require_once MS_CORE_DIR . 'includes/class-sms.php';
	require_once MS_CORE_DIR . 'includes/class-contact-form.php';
	require_once MS_CORE_DIR . 'includes/class-wallet.php';
	require_once MS_CORE_DIR . 'includes/class-delivery-note.php';
	require_once MS_CORE_DIR . 'includes/class-channels.php';
	require_once MS_CORE_DIR . 'includes/class-checkout.php';

	new MS_Core_Admin();
	new MS_Core_SEO();
	new MS_Core_SMS();
	new MS_Core_Contact_Form();
	new MS_Wallet();
	new MS_Delivery_Note();
	new MS_Channels();
	new MS_Checkout();

	if ( class_exists( 'WooCommerce' ) ) {
		require_once MS_CORE_DIR . 'includes/class-gateway-zarinpal.php';
		require_once MS_CORE_DIR . 'includes/class-gateway-zibal.php';
		require_once MS_CORE_DIR . 'includes/class-gateway-wallet.php';
		add_filter( 'woocommerce_payment_gateways', 'ms_core_register_gateway' );
	}

	if ( defined( 'WP_CLI' ) && WP_CLI ) {
		MS_Core_Demo_Importer::register_cli();
	}
}
add_action( 'plugins_loaded', 'ms_core_bootstrap', 20 );

/**
 * ثبت درگاه زرین‌پال در ووکامرس.
 *
 * @param array $gateways درگاه‌ها.
 * @return array
 */
function ms_core_register_gateway( $gateways ) {
	$gateways[] = 'MS_Gateway_Zarinpal';
	$gateways[] = 'MS_Gateway_Zibal';
	$gateways[] = 'MS_Gateway_Wallet';
	return $gateways;
}

/**
 * فعال‌سازی: بررسی پیش‌نیازها و ساخت نقش پیش‌فرض.
 */
function ms_core_activate() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		deactivate_plugins( plugin_basename( __FILE__ ) );
		wp_die( esc_html__( 'برای فعال‌سازی این افزونه، ابتدا ووکامرس را نصب و فعال کنید.', 'mobile-shop-core' ) );
	}
	require_once MS_CORE_DIR . 'includes/class-admin.php';
	require_once MS_CORE_DIR . 'includes/class-demo-importer.php';
	MS_Core_Admin::install_roles();
	if ( class_exists( 'MS_Core_Demo_Importer' ) ) {
		MS_Core_Demo_Importer::polish_store();
	}
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'ms_core_activate' );

/**
 * حذف: پاک‌سازی زمان‌بندی‌ها و بازنویسی پیوندها.
 */
function ms_core_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'ms_core_deactivate' );
