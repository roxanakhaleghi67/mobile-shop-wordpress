<?php
/**
 * تگ‌های قالب و توابع کمکی نمایش.
 *
 * @package Mobile_Shop
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * نمایش نوار اعتماد (ضمانت، ارسال، پشتیبانی، پرداخت امن).
 */
function mobile_shop_trust_bar() {
	$items = array(
		array(
			'icon'  => 'shield',
			'title' => __( 'ضمانت اصالت کالا', 'mobile-shop' ),
			'text'  => __( 'همهٔ محصولات اورجینال و گارانتی‌دار', 'mobile-shop' ),
		),
		array(
			'icon'  => 'truck',
			'title' => __( 'ارسال سریع', 'mobile-shop' ),
			'text'  => __( 'ارسال به سراسر کشور', 'mobile-shop' ),
		),
		array(
			'icon'  => 'headset',
			'title' => __( 'پشتیبانی واقعی', 'mobile-shop' ),
			'text'  => __( 'پاسخ‌گویی در ساعات کاری', 'mobile-shop' ),
		),
		array(
			'icon'  => 'lock',
			'title' => __( 'پرداخت امن', 'mobile-shop' ),
			'text'  => __( 'درگاه بانکی معتبر', 'mobile-shop' ),
		),
	);
	?>
	<div class="ms-trustbar" aria-label="<?php esc_attr_e( 'مزیت‌های خرید', 'mobile-shop' ); ?>">
		<div class="ms-container ms-trustbar__row">
			<?php foreach ( $items as $item ) : ?>
				<div class="ms-trustbar__item">
					<span class="ms-trustbar__icon" aria-hidden="true"><?php echo mobile_shop_icon( $item['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<span class="ms-trustbar__body">
						<strong><?php echo esc_html( $item['title'] ); ?></strong>
						<small><?php echo esc_html( $item['text'] ); ?></small>
					</span>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}

/**
 * آیکون‌های SVG درون‌خطی سبک (بدون درخواست شبکه).
 *
 * @param string $name نام آیکون.
 * @return string
 */
function mobile_shop_icon( $name ) {
	$open = '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">';
	$icons = array(
		'shield'  => '<path d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6l7-3z"/><path d="M9 12l2 2 4-4"/>',
		'truck'   => '<path d="M3 7h11v8H3z"/><path d="M14 10h4l3 3v2h-7z"/><circle cx="7" cy="17" r="1.6"/><circle cx="17.5" cy="17" r="1.6"/>',
		'headset' => '<path d="M4 13v-1a8 8 0 0116 0v1"/><rect x="3" y="13" width="4" height="6" rx="1"/><rect x="17" y="13" width="4" height="6" rx="1"/><path d="M20 19a4 4 0 01-4 3h-2"/>',
		'lock'    => '<rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 018 0v3"/>',
		'cart'    => '<circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2 3h3l2.4 11.2a1.5 1.5 0 001.5 1.2h8.4a1.5 1.5 0 001.5-1.2L21 7H6"/>',
		'search'  => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
		'filter'  => '<path d="M4 6h16M7 12h10M10 18h4"/>',
		'grid'    => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
		'home'    => '<path d="M4 11l8-7 8 7v9a1 1 0 01-1 1h-5v-6H10v6H5a1 1 0 01-1-1z"/>',
		'heart'   => '<path d="M12 20s-7-4.3-7-9a4 4 0 017-2.6A4 4 0 0119 11c0 4.7-7 9-7 9z"/>',
		'user'    => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0116 0"/>',
		'chevron' => '<path d="M9 6l6 6-6 6"/>',
	);
	return $open . ( isset( $icons[ $name ] ) ? $icons[ $name ] : '' ) . '</svg>';
}

/**
 * نمایش ستاره‌های امتیاز (بدون افزونهٔ خارجی).
 *
 * @param float $rating امتیاز ۰ تا ۵.
 * @return string
 */
function mobile_shop_stars( $rating ) {
	$rating = max( 0, min( 5, (float) $rating ) );
	$out    = '<span class="ms-stars" role="img" aria-label="' . esc_attr( sprintf( __( 'امتیاز %s از ۵', 'mobile-shop' ), $rating ) ) . '">';
	for ( $i = 1; $i <= 5; $i++ ) {
		$out .= '<span class="ms-star' . ( $i <= round( $rating ) ? ' is-on' : '' ) . '">★</span>';
	}
	$out .= '</span>';
	return $out;
}

/**
 * درصد تخفیف محصول.
 *
 * @param WC_Product $product محصول.
 * @return int
 */
function mobile_shop_discount_percent( $product ) {
	if ( ! $product || ! $product->is_on_sale() ) {
		return 0;
	}
	$regular = (float) $product->get_regular_price();
	$sale    = (float) $product->get_sale_price();
	if ( $regular <= 0 || $sale <= 0 || $sale >= $regular ) {
		return 0;
	}
	return (int) round( ( ( $regular - $sale ) / $regular ) * 100 );
}

/**
 * برچسب ویژهٔ محصول (تخفیف / ناموجود / جدید).
 *
 * @param WC_Product $product محصول.
 * @return string
 */
function mobile_shop_badge( $product ) {
	if ( ! $product ) {
		return '';
	}
	if ( ! $product->is_in_stock() ) {
		return '<span class="ms-badge ms-badge--out">' . esc_html__( 'ناموجود', 'mobile-shop' ) . '</span>';
	}
	$percent = mobile_shop_discount_percent( $product );
	if ( $percent > 0 ) {
		return '<span class="ms-badge ms-badge--sale">' . esc_html( sprintf( __( '%s٪ تخفیف', 'mobile-shop' ), number_format_i18n( $percent ) ) ) . '</span>';
	}
	$new_days = 21;
	$created  = $product->get_date_created();
	if ( $created && ( time() - $created->getTimestamp() ) < ( $new_days * DAY_IN_SECONDS ) ) {
		return '<span class="ms-badge ms-badge--new">' . esc_html__( 'جدید', 'mobile-shop' ) . '</span>';
	}
	return '';
}

/**
 * نمایش کارت محصول سفارشی (برای بخش‌های صفحهٔ اصلی).
 *
 * @param WC_Product $product محصول.
 */
function mobile_shop_product_card( $product ) {
	if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
		return;
	}
	$link = get_permalink( $product->get_id() );
	?>
	<div class="ms-card ms-product">
		<a class="ms-product__media" href="<?php echo esc_url( $link ); ?>">
			<?php echo mobile_shop_badge( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo wp_kses_post( $product->get_image( 'mobile-shop-card' ) ); ?>
		</a>
		<div class="ms-product__body">
			<h3 class="ms-product__title"><a href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h3>
			<?php if ( $product->get_average_rating() > 0 ) : ?>
				<div class="ms-product__rating"><?php echo mobile_shop_stars( $product->get_average_rating() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <small>(<?php echo esc_html( number_format_i18n( $product->get_review_count() ) ); ?>)</small></div>
			<?php endif; ?>
			<div class="ms-product__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></div>
			<a href="<?php echo esc_url( '?add-to-cart=' . $product->get_id() ); ?>"
				data-quantity="1"
				data-product_id="<?php echo esc_attr( $product->get_id() ); ?>"
				data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>"
				class="ms-btn ms-btn--primary add_to_cart_button ajax_add_to_cart <?php echo $product->is_type( 'simple' ) ? '' : 'is-disabled'; ?>"
				rel="nofollow">
				<?php esc_html_e( 'افزودن به سبد', 'mobile-shop' ); ?>
			</a>
		</div>
	</div>
	<?php
}
