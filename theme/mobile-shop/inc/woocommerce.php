<?php
/**
 * سازگاری و بهبودهای ووکامرس در قالب.
 *
 * @package Mobile_Shop
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * تمام‌عرض و بدون نوار کناری برای صفحه‌های فروشگاه (سازگار با Astra).
 *
 * @param string $layout چیدمان فعلی.
 * @return string
 */
function mobile_shop_astra_sidebar_layout( $layout ) {
	if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_category() || is_product_tag() ) ) {
		return 'no-sidebar';
	}
	return $layout;
}
add_filter( 'astra_page_layout', 'mobile_shop_astra_sidebar_layout' );

/**
 * چیدمان محتوای تمام‌عرض برای صفحه‌های فروشگاه.
 *
 * @param string $layout چیدمان فعلی.
 * @return string
 */
function mobile_shop_astra_content_layout( $layout ) {
	if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_category() || is_product_tag() ) ) {
		return 'full-width-container';
	}
	return $layout;
}
add_filter( 'astra_get_content_layout', 'mobile_shop_astra_content_layout' );

/**
 * تعداد محصول در هر صفحه (شبکهٔ ۴ ستونه).
 *
 * @return int
 */
function mobile_shop_products_per_page() {
	return 12;
}
add_filter( 'loop_shop_per_page', 'mobile_shop_products_per_page', 20 );

/**
 * تعداد ستون شبکهٔ محصولات.
 *
 * @return int
 */
function mobile_shop_loop_columns() {
	return 4;
}
add_filter( 'loop_shop_columns', 'mobile_shop_loop_columns', 20 );

/**
 * برچسب تخفیف درصدی به‌جای «فروش ویژه».
 */
function mobile_shop_sale_flash() {
	global $product;
	$percent = mobile_shop_discount_percent( $product );
	if ( $percent > 0 ) {
		echo '<span class="onsale ms-badge ms-badge--sale">' . esc_html( sprintf( __( '%s٪ تخفیف', 'mobile-shop' ), number_format_i18n( $percent ) ) ) . '</span>';
	} else {
		echo '<span class="onsale ms-badge ms-badge--sale">' . esc_html__( 'فروش ویژه', 'mobile-shop' ) . '</span>';
	}
}
remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
add_action( 'woocommerce_before_shop_loop_item_title', 'mobile_shop_sale_flash', 10 );

/**
 * افزودن نشان «ناموجود» در حلقهٔ محصولات.
 */
function mobile_shop_loop_stock_badge() {
	global $product;
	if ( $product && ! $product->is_in_stock() ) {
		echo '<span class="ms-badge ms-badge--out">' . esc_html__( 'ناموجود', 'mobile-shop' ) . '</span>';
	}
}
add_action( 'woocommerce_before_shop_loop_item_title', 'mobile_shop_loop_stock_badge', 9 );

/**
 * نمایش امتیاز و تعداد نظر در حلقه.
 */
function mobile_shop_loop_rating() {
	global $product;
	if ( ! $product || ! wc_review_ratings_enabled() ) {
		return;
	}
	$rating = (float) $product->get_average_rating();
	$count  = (int) $product->get_review_count();
	echo '<div class="ms-product__rating">' . mobile_shop_stars( $rating ) . ' <small>(' . esc_html( number_format_i18n( $count ) ) . ')</small></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
add_action( 'woocommerce_after_shop_loop_item_title', 'mobile_shop_loop_rating', 5 );

/**
 * متن دکمه در صفحهٔ محصول.
 *
 * @return string
 */
function mobile_shop_single_add_to_cart_text() {
	return __( 'افزودن به سبد خرید', 'mobile-shop' );
}
add_filter( 'woocommerce_product_single_add_to_cart_text', 'mobile_shop_single_add_to_cart_text' );

/**
 * پیام «به سبد افزوده شد» با دکمهٔ مشاهدهٔ سبد.
 *
 * @param string $message پیام.
 * @return string
 */
function mobile_shop_added_to_cart_message( $message ) {
	$message .= ' <a href="' . esc_url( wc_get_cart_url() ) . '" class="button wc-forward ms-btn ms-btn--primary">' . esc_html__( 'مشاهدهٔ سبد', 'mobile-shop' ) . '</a>';
	return $message;
}
add_filter( 'wc_add_to_cart_message_html', 'mobile_shop_added_to_cart_message' );

/**
 * ترتیب و بازچینش صفحات حساب کاربری با برچسب فارسی.
 *
 * @param array $items آیتم‌های منو.
 * @return array
 */
function mobile_shop_account_menu( $items ) {
	$order = array( 'dashboard', 'orders', 'downloads', 'edit-address', 'edit-account', 'customer-logout', 'payment-methods' );
	$new   = array();
	foreach ( $order as $key ) {
		if ( isset( $items[ $key ] ) ) {
			$new[ $key ] = $items[ $key ];
		}
	}
	foreach ( $items as $key => $value ) {
		if ( ! isset( $new[ $key ] ) ) {
			$new[ $key ] = $value;
		}
	}
	return $new;
}
add_filter( 'woocommerce_account_menu_items', 'mobile_shop_account_menu', 20 );

/**
 * افزودن تب علاقه‌مندی‌ها به حساب کاربری (لینک به افزونهٔ wishlist در صورت وجود).
 *
 * @param array $items آیتم‌ها.
 * @return array
 */
function mobile_shop_account_wishlist( $items ) {
	if ( function_exists( 'YITH_WCWL' ) ) {
		$items['wishlist'] = __( 'علاقه‌مندی‌ها', 'mobile-shop' );
	}
	return $items;
}
add_filter( 'woocommerce_account_menu_items', 'mobile_shop_account_wishlist', 25 );

/**
 * متن دکمهٔ ثبت سفارش در تسویه.
 *
 * @return string
 */
function mobile_shop_order_button_text() {
	return __( 'ثبت سفارش و پرداخت', 'mobile-shop' );
}
add_filter( 'woocommerce_order_button_text', 'mobile_shop_order_button_text' );

/**
 * حذف فیلدهای غیرضروری تسویه برای ساده‌سازی (شرکت، آدرس دوم).
 *
 * @param array $fields فیلدها.
 * @return array
 */
function mobile_shop_checkout_fields( $fields ) {
	if ( isset( $fields['billing']['billing_company'] ) ) {
		unset( $fields['billing']['billing_company'] );
	}
	if ( isset( $fields['billing']['billing_address_2'] ) ) {
		unset( $fields['billing']['billing_address_2'] );
	}
	return $fields;
}
add_filter( 'woocommerce_checkout_fields', 'mobile_shop_checkout_fields' );
