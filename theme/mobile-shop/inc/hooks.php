<?php
/**
 * هوک‌های قالب: نوار اعلان، هدر فروشگاهی، سبد شناور، فوتر.
 *
 * @package Mobile_Shop
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * نوار اعلان بالای سایت (Astra: قبل از هدر).
 */
function mobile_shop_announcement_bar() {
	$text = ms_mod( 'ms_announcement', '' );
	if ( ! $text ) {
		return;
	}
	echo '<div class="ms-announce"><div class="ms-container">' . esc_html( $text ) . '</div></div>';
}
add_action( 'astra_header_before', 'mobile_shop_announcement_bar' );

/**
 * نوار اعتماد بعد از هدر فقط در صفحهٔ اصلی.
 */
function mobile_shop_trustbar_hook() {
	if ( is_front_page() ) {
		mobile_shop_trust_bar();
	}
}
add_action( 'astra_header_after', 'mobile_shop_trustbar_hook', 5 );

/**
 * سبد خرید شناور (دکمهٔ گرد) و کشوی سبد.
 */
function mobile_shop_floating_cart() {
	if ( ! function_exists( 'WC' ) ) {
		return;
	}
	$count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	?>
	<div class="ms-flycart">
		<a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="ms-flycart__btn" aria-label="<?php esc_attr_e( 'سبد خرید', 'mobile-shop' ); ?>">
			<?php echo mobile_shop_icon( 'cart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<span class="ms-flycart__count"><?php echo esc_html( number_format_i18n( $count ) ); ?></span>
		</a>
	</div>
	<?php
}
add_action( 'wp_footer', 'mobile_shop_floating_cart', 20 );

/**
 * به‌روزرسانی شمارندهٔ سبد با ایجکس ووکامرس.
 *
 * @param array $fragments قطعه‌های به‌روزرسانی.
 * @return array
 */
function mobile_shop_cart_count_fragment( $fragments ) {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return $fragments;
	}
	$count = WC()->cart->get_cart_contents_count();
	$fragments['.ms-flycart__count'] = '<span class="ms-flycart__count">' . esc_html( number_format_i18n( $count ) ) . '</span>';
	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'mobile_shop_cart_count_fragment' );

/**
 * متن دکمهٔ افزودن به سبد ووکامرس در آرشیو.
 */
function mobile_shop_loop_add_to_cart_text() {
	return __( 'افزودن به سبد', 'mobile-shop' );
}
add_filter( 'woocommerce_product_add_to_cart_text', 'mobile_shop_loop_add_to_cart_text' );

/**
 * لینک‌های مفید فوتر (ستون‌های محتوایی).
 */
function mobile_shop_footer_note() {
	?>
	<div class="ms-footer-note">
		<div class="ms-container">
			<p>&copy; <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php echo esc_html( ms_mod( 'ms_brand_name', get_bloginfo( 'name' ) ) ); ?> — <?php esc_html_e( 'تمامی حقوق محفوظ است.', 'mobile-shop' ); ?></p>
		</div>
	</div>
	<?php
}
add_action( 'wp_footer', 'mobile_shop_footer_note', 30 );
