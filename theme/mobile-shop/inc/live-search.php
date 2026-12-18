<?php
/**
 * جست‌وجوی زندهٔ محصولات: نوار جست‌وجو در هدر + پیشنهاد لحظه‌ای با ایجکس.
 *
 * @package Mobile_Shop
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * نوار جست‌وجو زیر هدر (در همهٔ صفحه‌ها، به‌جز تسویه حساب).
 */
function ms_v2_header_search() {
	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
		return;
	}
	?>
	<div class="ms-searchbar">
		<div class="ms-container">
			<form class="ms-searchbar__form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>"
				autocomplete="off">
				<label class="screen-reader-text" for="ms-search-input"><?php esc_html_e( 'جست‌وجوی محصول', 'mobile-shop' ); ?></label>
				<?php echo mobile_shop_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<input id="ms-search-input" type="search" name="s"
					value="<?php echo esc_attr( get_search_query() ); ?>"
					placeholder="<?php esc_attr_e( 'چه چیزی می‌خواهید؟ مثلاً پاوربانک ۲۰۰۰۰', 'mobile-shop' ); ?>"
					aria-autocomplete="list" aria-controls="ms-suggest" aria-expanded="false"
					data-ms-search-input>
				<input type="hidden" name="post_type" value="product">
				<button type="submit" class="ms-searchbar__submit"><?php esc_html_e( 'جست‌وجو', 'mobile-shop' ); ?></button>
				<button type="button" class="ms-searchbar__clear" data-ms-search-clear hidden
					aria-label="<?php esc_attr_e( 'پاک کردن جست‌وجو', 'mobile-shop' ); ?>">×</button>
			</form>
			<div class="ms-suggest" id="ms-suggest" role="listbox" hidden></div>
		</div>
	</div>
	<?php
}
add_action( 'astra_header_after', 'ms_v2_header_search', 1 );

/**
 * نقطهٔ پایانی ایجکس برای پیشنهاد جست‌وجو.
 */
function ms_v2_ajax_search() {
	$term = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
	$term = trim( $term );

	if ( mb_strlen( $term ) < 2 ) {
		wp_send_json_success( array( 'items' => array(), 'total' => 0 ) );
	}

	$cache_key = 'ms_s_' . md5( $term );
	$cached    = get_transient( $cache_key );
	if ( is_array( $cached ) ) {
		wp_send_json_success( $cached );
	}

	$query = new WP_Query(
		array(
			'post_type'           => 'product',
			'post_status'         => 'publish',
			's'                   => $term,
			'posts_per_page'      => 6,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => false,
			'tax_query'           => array(
				array(
					'taxonomy' => 'product_visibility',
					'field'    => 'name',
					'terms'    => 'exclude-from-catalog',
					'operator' => 'NOT IN',
				),
			),
		)
	);

	$items = array();
	foreach ( $query->posts as $post ) {
		$product = wc_get_product( $post->ID );
		if ( ! $product ) {
			continue;
		}
		$thumb = get_the_post_thumbnail_url( $post->ID, 'woocommerce_thumbnail' );
		$cats  = wp_get_post_terms( $post->ID, 'product_cat', array( 'fields' => 'names' ) );
		$items[] = array(
			'title'    => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
			'url'      => get_permalink( $post ),
			'price'    => wp_strip_all_tags( $product->get_price_html() ),
			'thumb'    => $thumb ? $thumb : wc_placeholder_img_src( 'woocommerce_thumbnail' ),
			'category' => ( is_array( $cats ) && $cats ) ? $cats[0] : '',
			'in_stock' => $product->is_in_stock(),
		);
	}

	$payload = array(
		'items'      => $items,
		'total'      => (int) $query->found_posts,
		'more_label' => __( 'دیدن همهٔ نتایج', 'mobile-shop' ),
	);

	set_transient( $cache_key, $payload, 5 * MINUTE_IN_SECONDS );
	wp_send_json_success( $payload );
}
add_action( 'wp_ajax_ms_live_search', 'ms_v2_ajax_search' );
add_action( 'wp_ajax_nopriv_ms_live_search', 'ms_v2_ajax_search' );

/**
 * انتقال تنظیمات ایجکس و متن‌ها به جاوااسکریپت.
 */
function ms_v2_search_script_data() {
	if ( ! wp_script_is( 'mobile-shop-main', 'enqueued' ) ) {
		return;
	}
	wp_localize_script(
		'mobile-shop-main',
		'MS_SEARCH',
		array(
			'url'      => admin_url( 'admin-ajax.php' ),
			'action'   => 'ms_live_search',
			'empty'    => __( 'چیزی پیدا نشد. املای عبارت را بررسی کنید.', 'mobile-shop' ),
			'loading'  => __( 'در حال جست‌وجو…', 'mobile-shop' ),
			'all'      => __( 'دیدن همهٔ نتایج', 'mobile-shop' ),
			'in_stock' => __( 'موجود', 'mobile-shop' ),
			'no_stock' => __( 'ناموجود', 'mobile-shop' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'ms_v2_search_script_data', 30 );

/**
 * ارتفاع نوار جست‌وجو را به سئوی ساخت‌یافته اضافه کن (SearchAction).
 *
 * @param array $graph دادهٔ ساخت‌یافته.
 * @return array
 */
function ms_v2_search_schema( $graph ) {
	if ( ! is_array( $graph ) ) {
		return $graph;
	}
	$graph['potentialAction'] = array(
		'@type'       => 'SearchAction',
		'target'      => home_url( '/?s={search_term_string}&post_type=product' ),
		'query-input' => 'required name=search_term_string',
	);
	return $graph;
}
add_filter( 'ms_seo_organization_schema', 'ms_v2_search_schema' );