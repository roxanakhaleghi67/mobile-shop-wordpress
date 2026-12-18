<?php
/**
 * بارگذاری استایل‌ها و اسکریپت‌ها.
 *
 * @package Mobile_Shop
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * بارگذاری فایل‌های سمت کاربر.
 */
function mobile_shop_enqueue_assets() {
	// قالب پایه.
	wp_enqueue_style( 'mobile-shop-parent', get_template_directory_uri() . '/style.css', array(), MOBILE_SHOP_VERSION );

	// فونت فارسی وزیرمتن (با fallback محلی).
	wp_enqueue_style(
		'mobile-shop-font',
		'https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css',
		array(),
		'33.003'
	);

	// استایل اصلی فروشگاه.
	wp_enqueue_style( 'mobile-shop-main', MOBILE_SHOP_URI . '/assets/css/main.css', array( 'mobile-shop-parent' ), MOBILE_SHOP_VERSION );

	// استایل نسخهٔ ۲: کاتالوگ، جست‌وجو و نوار موبایل.
	wp_enqueue_style( 'mobile-shop-catalog', MOBILE_SHOP_URI . '/assets/css/catalog.css', array( 'mobile-shop-main' ), MOBILE_SHOP_VERSION );

	// جلوه‌های ظاهری نسخهٔ ۲.
	wp_enqueue_style( 'mobile-shop-polish', MOBILE_SHOP_URI . '/assets/css/polish.css', array( 'mobile-shop-catalog' ), MOBILE_SHOP_VERSION );

	// اسکریپت فروشگاه (با defer).
	wp_enqueue_script( 'mobile-shop-main', MOBILE_SHOP_URI . '/assets/js/main.js', array(), MOBILE_SHOP_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	wp_enqueue_script( 'mobile-shop-catalog', MOBILE_SHOP_URI . '/assets/js/catalog.js', array(), MOBILE_SHOP_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
}
add_action( 'wp_enqueue_scripts', 'mobile_shop_enqueue_assets', 20 );

/**
 * Resource Hints برای سرعت (preconnect/preload).
 *
 * @param array  $hints  هینت‌های موجود.
 * @param string $relation نوع رابطه.
 * @return array
 */
function mobile_shop_resource_hints( $hints, $relation ) {
	if ( 'preconnect' === $relation ) {
		$hints[] = array(
			'href'        => 'https://cdn.jsdelivr.net',
			'crossorigin' => 'anonymous',
		);
	}
	return $hints;
}
add_filter( 'wp_resource_hints', 'mobile_shop_resource_hints', 10, 2 );

/**
 * حذف ایموجی و اسکریپت‌های اضافی برای سبک‌تر شدن صفحات (بدون آسیب به ووکامرس).
 */
function mobile_shop_trim_head() {
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'rsd_link' );
}
add_action( 'init', 'mobile_shop_trim_head' );
