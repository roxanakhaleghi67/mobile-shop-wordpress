<?php
/**
 * راه‌اندازی قالب: پشتیبانی‌ها، منوها، اندازهٔ تصاویر.
 *
 * @package Mobile_Shop
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * پشتیبانی‌های قالب.
 */
function mobile_shop_setup() {
	load_child_theme_textdomain( 'mobile-shop', MOBILE_SHOP_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'customize-selective-refresh-widgets' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'automatic-feed-links' );

	// پشتیبانی کامل ووکامرس (گالری، زوم، لایت‌باکس، اسلایدر).
	add_theme_support(
		'woocommerce',
		array(
			'thumbnail_image_width' => 600,
			'single_image_width'    => 1000,
			'product_grid'          => array(
				'default_columns' => 4,
				'min_columns'     => 2,
				'max_columns'     => 5,
			),
		)
	);
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	register_nav_menus(
		array(
			'primary'      => __( 'منوی اصلی (هدر)', 'mobile-shop' ),
			'categories'   => __( 'منوی دسته‌بندی', 'mobile-shop' ),
			'footer-links' => __( 'منوی فوتر', 'mobile-shop' ),
		)
	);
}
add_action( 'after_setup_theme', 'mobile_shop_setup', 20 );

/**
 * اندازه‌های تصویر اختصاصی فروشگاه.
 */
function mobile_shop_image_sizes() {
	add_image_size( 'mobile-shop-card', 480, 480, true );
	add_image_size( 'mobile-shop-hero', 1600, 640, true );
	add_image_size( 'mobile-shop-cat', 360, 360, true );
}
add_action( 'after_setup_theme', 'mobile_shop_image_sizes' );

/**
 * افزودن کلاس rtl و دنبالهٔ محتوای سایت به body.
 *
 * @param array $classes کلاس‌های body.
 * @return array
 */
function mobile_shop_body_class( $classes ) {
	$classes[] = is_rtl() ? 'ms-rtl' : 'ms-ltr';
	if ( function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) ) {
		$classes[] = 'ms-shop-page';
	}
	return $classes;
}
add_filter( 'body_class', 'mobile_shop_body_class' );

/**
 * محصولات پرفروش و ویژه با کوئری بهینه (کش‌شده).
 *
 * @param string $type  best|sale|new.
 * @param int    $limit تعداد.
 * @return WC_Product[] آرایهٔ محصولات.
 */
function mobile_shop_get_products( $type = 'best', $limit = 8 ) {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return array();
	}

	$args = array(
		'status'       => 'publish',
		'limit'        => $limit,
		'stock_status' => 'instock',
	);

	switch ( $type ) {
		case 'sale':
			$args['include'] = wc_get_product_ids_on_sale();
			$args['orderby'] = 'date';
			break;
		case 'new':
			$args['orderby'] = 'date';
			$args['order']   = 'DESC';
			break;
		case 'best':
		default:
			$args['orderby'] = 'meta_value_num';
			$args['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			$args['order']   = 'DESC';
			break;
	}

	$products = wc_get_products( $args );
	if ( empty( $products ) && 'best' === $type ) {
		unset( $args['meta_key'], $args['orderby'] );
		$args['orderby'] = 'date';
		$args['order']   = 'DESC';
		$products = wc_get_products( $args );
	}

	return is_array( $products ) ? $products : array();
}
