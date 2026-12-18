<?php
/**
 * کاتالوگ نسخهٔ ۲: جست‌وجوی محصول، مرتب‌سازی‌های تازه، فیلتر قیمت و موجودی،
 * شمارش بازدید محصول و نوار ابزار حرفه‌ای فروشگاه.
 *
 * همه‌چیز بدون جاوااسکریپت هم کار می‌کند (فرم GET) و با جاوااسکریپت سریع‌تر می‌شود.
 *
 * @package Mobile_Shop
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * ۱) تشخیص صفحهٔ کاتالوگ
 * ---------------------------------------------------------------------- */

/**
 * آیا صفحهٔ جاری یک صفحهٔ فهرست محصول است؟
 *
 * @return bool
 */
function ms_v2_is_catalog() {
	if ( ! function_exists( 'is_shop' ) ) {
		return false;
	}
	if ( is_shop() || is_product_taxonomy() ) {
		return true;
	}
	return is_search() && 'product' === get_query_var( 'post_type' );
}

/**
 * آدرس پایهٔ فهرست جاری (برای فرم‌های فیلتر).
 *
 * @return string
 */
function ms_v2_catalog_base_url() {
	if ( function_exists( 'wc_get_page_permalink' ) && ! is_search() ) {
		return wc_get_page_permalink( 'shop' );
	}
	if ( is_search() ) {
		return add_query_arg(
			array(
				's'         => get_search_query(),
				'post_type' => 'product',
			),
			home_url( '/' )
		);
	}
	return home_url( '/' );
}

/* -------------------------------------------------------------------------
 * ۲) گزینه‌های مرتب‌سازی
 * ---------------------------------------------------------------------- */

/**
 * فهرست مرتب‌سازی‌های فروشگاه (کیفیت‌محور، نه فقط تاریخ).
 *
 * @return array
 */
function ms_v2_orderby_choices() {
	return array(
		'popularity' => __( 'پرفروش‌ترین', 'mobile-shop' ),
		'date'       => __( 'جدیدترین', 'mobile-shop' ),
		'price'      => __( 'ارزان‌ترین', 'mobile-shop' ),
		'price-desc' => __( 'گران‌ترین', 'mobile-shop' ),
		'rating'     => __( 'بیشترین امتیاز', 'mobile-shop' ),
		'views'      => __( 'پربازدیدترین', 'mobile-shop' ),
		'discount'   => __( 'بیشترین تخفیف', 'mobile-shop' ),
	);
}

/**
 * جایگزینی گزینه‌های پیش‌فرض ووکامرس با فهرست بالا.
 *
 * @param array $options گزینه‌های فعلی.
 * @return array
 */
function ms_v2_catalog_orderby( $options ) {
	return ms_v2_orderby_choices();
}
add_filter( 'woocommerce_catalog_orderby', 'ms_v2_catalog_orderby', 20 );
add_filter( 'woocommerce_default_catalog_orderby_options', 'ms_v2_catalog_orderby', 20 );

/**
 * مرتب‌سازی پیش‌فرض فروشگاه: پرفروش‌ترین‌ها اول.
 *
 * @return string
 */
function ms_v2_default_orderby() {
	return 'popularity';
}
add_filter( 'woocommerce_default_catalog_orderby', 'ms_v2_default_orderby', 20 );

/* -------------------------------------------------------------------------
 * ۳) اعمال مرتب‌سازی و فیلترها روی کوئری
 * ---------------------------------------------------------------------- */

/**
 * خواندن یک مقدار GET امن.
 *
 * @param string $key     کلید.
 * @param mixed  $default مقدار پیش‌فرض.
 * @return mixed
 */
function ms_v2_get_param( $key, $default = '' ) {
	if ( ! isset( $_GET[ $key ] ) || is_array( $_GET[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return $default;
	}
	return sanitize_text_field( wp_unslash( $_GET[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

/**
 * ساخت meta_query ترکیبی برای قیمت و موجودی.
 *
 * @return array
 */
function ms_v2_meta_query() {
	$meta = array();

	$min = ms_v2_get_param( 'min_price' );
	$max = ms_v2_get_param( 'max_price' );
	if ( '' !== $min || '' !== $max ) {
		$range = array( 'key' => '_price', 'type' => 'NUMERIC' );
		if ( '' !== $min && '' !== $max ) {
			$range['value']   = array( (float) $min, (float) $max );
			$range['compare'] = 'BETWEEN';
		} elseif ( '' !== $min ) {
			$range['value']   = (float) $min;
			$range['compare'] = '>=';
		} else {
			$range['value']   = (float) $max;
			$range['compare'] = '<=';
		}
		$meta[] = $range;
	}

	if ( '1' === ms_v2_get_param( 'instock' ) ) {
		$meta[] = array(
			'key'     => '_stock_status',
			'value'   => 'instock',
			'compare' => '=',
		);
	}

	return $meta;
}

/**
 * اعمال مرتب‌سازی/فیلتر روی کوئری اصلی فهرست محصولات.
 *
 * @param WP_Query $q کوئری.
 */
function ms_v2_catalog_query( $q ) {
	if ( is_admin() || ! $q->is_main_query() || ! ms_v2_is_catalog() ) {
		return;
	}

	$orderby = ms_v2_get_param( 'orderby' );

	if ( 'views' === $orderby ) {
		$q->set( 'meta_key', '_ms_views' );
		$q->set( 'orderby', 'meta_value_num' );
		$q->set( 'order', 'DESC' );
	} elseif ( 'discount' === $orderby ) {
		$q->set( 'meta_key', '_ms_discount' );
		$q->set( 'orderby', 'meta_value_num' );
		$q->set( 'order', 'DESC' );
	}

	$meta = ms_v2_meta_query();
	if ( $meta ) {
		$existing = (array) $q->get( 'meta_query' );
		$q->set( 'meta_query', array_merge( $existing, $meta ) );
	}

	$q->set( 'posts_per_page', (int) apply_filters( 'ms_v2_products_per_page', 12 ) );
}
add_action( 'pre_get_posts', 'ms_v2_catalog_query' );

/* -------------------------------------------------------------------------
 * ۴) شمارش بازدید و درصد تخفیف (برای مرتب‌سازی)
 * ---------------------------------------------------------------------- */

/**
 * افزودن یک بازدید به محصول.
 */
function ms_v2_count_view() {
	if ( ! is_singular( 'product' ) || is_admin() ) {
		return;
	}
	$id = get_queried_object_id();
	if ( ! $id ) {
		return;
	}
	$views = (int) get_post_meta( $id, '_ms_views', true );
	update_post_meta( $id, '_ms_views', $views + 1 );
}
add_action( 'template_redirect', 'ms_v2_count_view' );

/**
 * ذخیرهٔ درصد تخفیف محصول برای مرتب‌سازی «بیشترین تخفیف».
 *
 * @param int $post_id شناسهٔ محصول.
 */
function ms_v2_store_discount( $post_id ) {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return;
	}
	$product = wc_get_product( $post_id );
	if ( ! $product ) {
		return;
	}
	$regular = (float) $product->get_regular_price();
	$sale    = (float) $product->get_sale_price();
	$percent = ( $regular > 0 && $sale > 0 && $sale < $regular ) ? (int) round( ( 1 - $sale / $regular ) * 100 ) : 0;
	update_post_meta( $post_id, '_ms_discount', $percent );
}
add_action( 'save_post_product', 'ms_v2_store_discount', 30 );
add_action( 'woocommerce_update_product', 'ms_v2_store_discount', 30 );

/**
 * یک‌بار محاسبهٔ درصد تخفیف برای محصولات قدیمی.
 */
function ms_v2_backfill_discount() {
	if ( 'yes' === get_option( 'ms_v2_meta_backfilled' ) ) {
		return;
	}
	update_option( 'ms_v2_meta_backfilled', 'yes' );
	$ids = get_posts(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'fields'         => 'ids',
			'posts_per_page' => 500,
		)
	);
	foreach ( $ids as $id ) {
		ms_v2_store_discount( $id );
		// متای بازدید باید برای همهٔ محصولات وجود داشته باشد، وگرنه مرتب‌سازی «پربازدیدترین» آن‌ها را حذف می‌کند.
		if ( '' === get_post_meta( $id, '_ms_views', true ) ) {
			update_post_meta( $id, '_ms_views', 0 );
		}
		if ( '' === get_post_meta( $id, '_ms_discount', true ) ) {
			update_post_meta( $id, '_ms_discount', 0 );
		}
	}
}
add_action( 'init', 'ms_v2_backfill_discount' );

/* -------------------------------------------------------------------------
 * ۵) نوار ابزار: شمارش، جست‌وجو در نتایج، مرتب‌سازی، فیلترها
 * ---------------------------------------------------------------------- */

/**
 * حذف کنترل‌های پیش‌فرض ووکامرس.
 */
function ms_v2_remove_default_loop_controls() {
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );
	remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 20 );
}
add_action( 'init', 'ms_v2_remove_default_loop_controls' );

/**
 * نمایش نوار ابزار و فیلترها بالای شبکهٔ محصولات.
 */
function ms_v2_catalog_toolbar() {
	if ( ! ms_v2_is_catalog() ) {
		return;
	}

	global $wp_query;
	$total    = (int) $wp_query->found_posts;
	$orderby  = ms_v2_get_param( 'orderby', apply_filters( 'woocommerce_default_catalog_orderby', 'popularity' ) );
	$min      = ms_v2_get_param( 'min_price' );
	$max      = ms_v2_get_param( 'max_price' );
	$instock  = ms_v2_get_param( 'instock' );
	$search   = is_search() ? get_search_query() : ms_v2_get_param( 's' );
	$base     = ms_v2_catalog_base_url();
	$has_filter = ( '' !== $min || '' !== $max || '1' === $instock );

	$cat_current = 0;
	if ( is_product_category() ) {
		$cat_current = (int) get_queried_object_id();
	}
	?>
	<div class="ms-toolbar-wrap">
		<form class="ms-toolbar" method="get" action="<?php echo esc_url( $base ); ?>" role="search">
			<?php if ( is_search() ) : ?>
				<input type="hidden" name="post_type" value="product">
			<?php endif; ?>

			<div class="ms-toolbar__count">
				<?php
				echo esc_html(
					$total > 0
						? sprintf( _n( '%s محصول', '%s محصول', $total, 'mobile-shop' ), number_format_i18n( $total ) )
						: __( 'محصولی پیدا نشد', 'mobile-shop' )
				);
				?>
			</div>

			<label class="ms-toolbar__search">
				<span class="screen-reader-text"><?php esc_html_e( 'جست‌وجو در محصولات', 'mobile-shop' ); ?></span>
				<?php echo mobile_shop_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>"
					placeholder="<?php esc_attr_e( 'جست‌وجوی محصول…', 'mobile-shop' ); ?>">
				<?php if ( is_search() ) : ?>
					<input type="hidden" name="post_type" value="product">
				<?php endif; ?>
			</label>

			<label class="ms-toolbar__sort">
				<span class="screen-reader-text"><?php esc_html_e( 'مرتب‌سازی', 'mobile-shop' ); ?></span>
				<select name="orderby" data-ms-autosubmit>
					<?php foreach ( ms_v2_orderby_choices() as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $orderby, $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<button type="button" class="ms-toolbar__filters-btn <?php echo $has_filter ? 'is-active' : ''; ?>"
				data-ms-filters aria-expanded="false" aria-controls="ms-filters">
				<?php echo mobile_shop_icon( 'filter' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php esc_html_e( 'فیلترها', 'mobile-shop' ); ?>
			</button>

			<div class="ms-filters" id="ms-filters" hidden>
				<div class="ms-filters__group">
					<span class="ms-filters__label"><?php esc_html_e( 'دسته‌بندی', 'mobile-shop' ); ?></span>
					<div class="ms-chips">
						<a class="ms-chip <?php echo 0 === $cat_current ? 'is-active' : ''; ?>"
							href="<?php echo esc_url( remove_query_arg( array( 'product_cat', 'min_price', 'max_price', 'instock', 'orderby' ), $base ) ); ?>">
							<?php esc_html_e( 'همه', 'mobile-shop' ); ?>
						</a>
						<?php
						$cats = get_terms(
							array(
								'taxonomy'   => 'product_cat',
								'hide_empty' => true,
								'parent'     => 0,
							)
						);
						if ( ! is_wp_error( $cats ) ) :
							foreach ( $cats as $cat ) :
								$url = get_term_link( $cat );
								if ( is_wp_error( $url ) ) {
									continue;
								}
								?>
								<a class="ms-chip <?php echo $cat_current === (int) $cat->term_id ? 'is-active' : ''; ?>"
									href="<?php echo esc_url( add_query_arg( array_filter( array( 'orderby' => $orderby !== 'popularity' ? $orderby : '' ) ), $url ) ); ?>">
									<?php echo esc_html( $cat->name ); ?>
									<span class="ms-chip__count"><?php echo esc_html( number_format_i18n( $cat->count ) ); ?></span>
								</a>
								<?php
							endforeach;
						endif;
						?>
					</div>
				</div>

				<div class="ms-filters__group ms-filters__group--price">
					<span class="ms-filters__label"><?php esc_html_e( 'محدودهٔ قیمت (تومان)', 'mobile-shop' ); ?></span>
					<div class="ms-filters__price">
						<input type="number" name="min_price" min="0" step="10000" inputmode="numeric"
							value="<?php echo esc_attr( $min ); ?>" placeholder="<?php esc_attr_e( 'از', 'mobile-shop' ); ?>">
						<span>—</span>
						<input type="number" name="max_price" min="0" step="10000" inputmode="numeric"
							value="<?php echo esc_attr( $max ); ?>" placeholder="<?php esc_attr_e( 'تا', 'mobile-shop' ); ?>">
					</div>
					<label class="ms-filters__check">
						<input type="checkbox" name="instock" value="1" <?php checked( '1', $instock ); ?>>
						<?php esc_html_e( 'فقط کالاهای موجود', 'mobile-shop' ); ?>
					</label>
				</div>

				<div class="ms-filters__actions">
					<button type="submit" class="ms-btn ms-btn--primary"><?php esc_html_e( 'اعمال فیلتر', 'mobile-shop' ); ?></button>
					<?php if ( $has_filter ) : ?>
						<a class="ms-btn ms-btn--ghost" href="<?php echo esc_url( remove_query_arg( array( 'min_price', 'max_price', 'instock' ) ) ); ?>">
							<?php esc_html_e( 'حذف فیلترها', 'mobile-shop' ); ?>
						</a>
					<?php endif; ?>
				</div>
			</div>
		</form>

		<?php if ( $has_filter ) : ?>
			<div class="ms-active-filters">
				<?php if ( '' !== $min || '' !== $max ) : ?>
					<span class="ms-active-filter">
						<?php
						echo esc_html(
							'' !== $min && '' !== $max
								? sprintf( __( 'قیمت %s تا %s تومان', 'mobile-shop' ), number_format_i18n( (int) $min ), number_format_i18n( (int) $max ) )
								: ( '' !== $min
									? sprintf( __( 'از %s تومان', 'mobile-shop' ), number_format_i18n( (int) $min ) )
									: sprintf( __( 'تا %s تومان', 'mobile-shop' ), number_format_i18n( (int) $max ) ) )
						);
						?>
						<a href="<?php echo esc_url( remove_query_arg( array( 'min_price', 'max_price' ) ) ); ?>" aria-label="<?php esc_attr_e( 'حذف فیلتر قیمت', 'mobile-shop' ); ?>">×</a>
					</span>
				<?php endif; ?>
				<?php if ( '1' === $instock ) : ?>
					<span class="ms-active-filter">
						<?php esc_html_e( 'فقط موجود', 'mobile-shop' ); ?>
						<a href="<?php echo esc_url( remove_query_arg( 'instock' ) ); ?>" aria-label="<?php esc_attr_e( 'حذف فیلتر موجودی', 'mobile-shop' ); ?>">×</a>
					</span>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
}
add_action( 'woocommerce_before_shop_loop', 'ms_v2_catalog_toolbar', 15 );

/**
 * ساختار دکمهٔ بیشتر/صفحه‌بندی خوانا.
 *
 * @param array $args آرگومان‌ها.
 * @return array
 */
function ms_v2_pagination_args( $args ) {
	$args['prev_text'] = __( 'قبلی', 'mobile-shop' );
	$args['next_text'] = __( 'بعدی', 'mobile-shop' );
	$args['type']      = 'list';
	return $args;
}
add_filter( 'woocommerce_pagination_args', 'ms_v2_pagination_args' );

/**
 * صفحهٔ نتیجهٔ خالی: پیشنهاد دسته‌ها به‌جای بن‌بست.
 */
function ms_v2_empty_shop_message() {
	$cats = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'number'     => 6,
		)
	);
	echo '<div class="ms-empty">';
	echo '<p>' . esc_html__( 'با این فیلترها محصولی پیدا نشد. یکی از این دسته‌ها را ببینید:', 'mobile-shop' ) . '</p>';
	if ( ! is_wp_error( $cats ) && $cats ) {
		echo '<div class="ms-chips">';
		foreach ( $cats as $cat ) {
			$url = get_term_link( $cat );
			if ( ! is_wp_error( $url ) ) {
				echo '<a class="ms-chip" href="' . esc_url( $url ) . '">' . esc_html( $cat->name ) . '</a>';
			}
		}
		echo '</div>';
	}
	echo '<p><a class="ms-btn ms-btn--primary" href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '">' . esc_html__( 'نمایش همهٔ محصولات', 'mobile-shop' ) . '</a></p>';
	echo '</div>';
}
add_filter( 'woocommerce_no_products_found', 'ms_v2_empty_shop_message', 20 );