<?php
/**
 * دادهٔ نمونهٔ باکیفیت: دسته‌بندی، محصول، صفحه، منو، تنظیمات و سفارش آزمایشی.
 * قابل اجرا از طریق: wp mobile-shop seed    |    wp mobile-shop remove-demo
 *
 * @package Mobile_Shop_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس درون‌ریزی دادهٔ نمونه.
 */
class MS_Core_Demo_Importer {

	/**
	 * ثبت دستور WP-CLI.
	 */
	public static function register_cli() {
		WP_CLI::add_command( 'mobile-shop', __CLASS__ );
	}

	/**
	 * گزارش پیام (سازگار با CLI و وب).
	 *
	 * @param string $msg پیام.
	 */
	private static function log( $msg ) {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			WP_CLI::log( $msg );
		} else {
			update_option( 'ms_demo_last_log', $msg, false );
		}
	}

	/**
	 * افزودن همهٔ دادهٔ نمونه.
	 */
	public static function seed() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			self::log( 'ووکامرس فعال نیست.' );
			return;
		}

		update_option( 'ms_demo_mode', 'yes' );

		$cats       = self::create_categories();
		$attributes = self::create_attributes();
		self::create_products( $cats, $attributes );
		self::create_pages();
		self::configure_store();
		self::create_shipping();
		self::create_coupons();
		self::create_sample_orders();

		update_option( 'ms_demo_seeded', time() );
		self::polish_store();
		self::log( 'دادهٔ نمونه با موفقیت ساخته شد.' );
	}

	/**
	 * حذف کامل دادهٔ نمونه (فقط موارد ساخته‌شده).
	 */
	public static function remove_demo() {
		if ( 'yes' !== get_option( 'ms_demo_mode' ) ) {
			self::log( 'حالت نمونه فعال نیست؛ چیزی برای حذف نیست.' );
			return;
		}

		// حذف محصولات.
		$products = get_posts( array( 'post_type' => 'product', 'numberposts' => -1, 'post_status' => 'any', 'fields' => 'ids', 'meta_key' => '_ms_demo', 'meta_value' => 'yes' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		foreach ( $products as $id ) {
			wp_delete_post( $id, true );
		}

		// حذف صفحات نمونه.
		$pages = get_posts( array( 'post_type' => 'page', 'numberposts' => -1, 'post_status' => 'any', 'fields' => 'ids', 'meta_key' => '_ms_demo', 'meta_value' => 'yes' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		foreach ( $pages as $id ) {
			wp_delete_post( $id, true );
		}

		// حذف دسته‌بندی‌های محصول.
		foreach ( self::category_names() as $name ) {
			$term = get_term_by( 'name', $name, 'product_cat' );
			if ( $term ) {
				wp_delete_term( $term->term_id, 'product_cat' );
			}
		}

		// حذف سفارش‌های آزمایشی.
		if ( function_exists( 'wc_get_orders' ) ) {
			foreach ( wc_get_orders( array( 'limit' => -1, 'meta_key' => '_ms_demo', 'meta_value' => 'yes' ) ) as $order ) { // phpcs:ignore WordPress.DB.SlowDBQuery
				$order->delete( true );
			}
		}

		delete_option( 'ms_demo_mode' );
		self::log( 'دادهٔ نمونه حذف شد.' );
	}

	/**
	 * نام دسته‌بندی‌ها.
	 *
	 * @return array
	 */
	private static function category_names() {
		return array( 'شارژر', 'کابل', 'هندزفری', 'پاوربانک', 'قاب و کاور', 'هولدر', 'محافظ صفحه', 'ساعت و مچ‌بند', 'لوازم گیمینگ' );
	}

	/**
	 * ساخت دسته‌بندی‌ها.
	 *
	 * @return array slug => id
	 */
	private static function create_categories() {
		$map = array();
		foreach ( self::category_names() as $name ) {
			$term = term_exists( $name, 'product_cat' );
			if ( ! $term ) {
				$term = wp_insert_term( $name, 'product_cat' );
			}
			if ( ! is_wp_error( $term ) ) {
				$tid = is_array( $term ) ? (int) $term['term_id'] : (int) $term;
				update_term_meta( $tid, '_ms_demo', 'yes' );
				$map[ $name ] = $tid;
			}
		}
		return $map;
	}

	/**
	 * ساخت ویژگی‌های رنگ و مدل.
	 *
	 * @return array
	 */
	private static function create_attributes() {
		$colors = array( 'مشکی', 'سفید', 'آبی', 'قرمز', 'خاکستری' );
		$models = array( 'همهٔ گوشی‌ها', 'سری ۱۵', 'سری شیائومی', 'سری سامسونگ' );
		return array(
			'color' => self::ensure_attribute( 'رنگ', 'color', $colors ),
			'model' => self::ensure_attribute( 'مدل', 'model', $models ),
		);
	}

	/**
	 * اطمینان از وجود یک ویژگی سراسری.
	 *
	 * @param string $label برچسب.
	 * @param string $slug  اسلاگ.
	 * @param array  $terms اصطلاحات.
	 * @return int شناسهٔ تاکسونومی.
	 */
	private static function ensure_attribute( $label, $slug, $terms ) {
		$taxonomy = 'pa_' . $slug;
		if ( ! taxonomy_exists( $taxonomy ) ) {
			$attr_id = wc_create_attribute(
				array(
					'name'         => $label,
					'slug'         => $slug,
					'type'         => 'select',
					'order_by'     => 'menu_order',
					'has_archives' => false,
				)
			);
			if ( is_wp_error( $attr_id ) ) {
				return 0;
			}
			delete_transient( 'wc_attribute_taxonomies' );
			register_taxonomy( $taxonomy, 'product', array( 'hierarchical' => false, 'label' => $label, 'query_var' => true, 'rewrite' => false ) );
		}
		foreach ( $terms as $term ) {
			if ( ! term_exists( $term, $taxonomy ) ) {
				wp_insert_term( $term, $taxonomy );
			}
		}
		return $taxonomy;
	}

	/**
	 * دادهٔ نمونهٔ محصولات برای هر دسته.
	 *
	 * @return array
	 */
	private static function product_catalog() {
		return array(
			'شارژر'          => array( 'شارژر دیواری سریع ۳۰ وات', 'شارژر دیواری ۶۵ وات GaN', 'شارژر ماشین دو پورت', 'شارژر بی‌سیم ۱۵ وات', 'شارژر دیواری ۲۰ وات اورجینال' ),
			'کابل'           => array( 'کابل تایپ‌سی به تایپ‌سی ۱۰۰ وات', 'کابل لایتنینگ بافته‌شده', 'کابل میکرو ۲ آمپر', 'کابل سه‌کاره مغناطیسی', 'کابل تایپ‌سی به لایتنینگ' ),
			'هندزفری'        => array( 'هندزفری بلوتوثی نیمه‌داخل', 'هندزفری سیمی هندزفری‌داخل', 'هدفون آور‌ایر بلوتوثی', 'هندزفری گیمینگ سیمی', 'هدفون نویزکنسلینگ' ),
			'پاوربانک'       => array( 'پاوربانک ۱۰۰۰۰ میلی‌آمپر', 'پاوربانک ۲۰۰۰۰ میلی‌آمپر فست', 'پاوربانک مگ‌سیف ۵۰۰۰', 'پاوربانک خورشیدی ۳۰۰۰۰', 'پاوربانک باریک ۵۰۰۰' ),
			'قاب و کاور'     => array( 'قاب شفاف ضدضربه', 'کاور مگ‌سیف سیلیکونی', 'قاب چرمی ساده', 'کاور گلکسی با محافظ لنز', 'قاب شفاف ضدزردی' ),
			'هولدر'          => array( 'هولدر مغناطیسی داشبورد', 'هولدر پایهٔ میز', 'هولدر دوچرخه', 'هولدر ماشین دریچهٔ کولر', 'هولدر تلسکوپی' ),
			'محافظ صفحه'     => array( 'گلس فول‌چسب حریم خصوصی', 'محافظ صفحه شیشه‌ای', 'گلس نانو ضدخش', 'محافظ دوربین', 'گلسی مات آنتی‌فینگر' ),
			'ساعت و مچ‌بند'  => array( 'ساعت هوشمند سری ۹', 'مچ‌بند ورزشی ردیاب', 'بند فلزی میلانه', 'بند سیلیکونی رنگارنگ', 'ساعت هوشمند کودکان' ),
			'لوازم گیمینگ'   => array( 'دستهٔ بازی بلوتوثی', 'پایهٔ خنک‌کنندهٔ گوشی', 'مبدل تایپ‌سی به هدفون', 'پد موس گیمینگ', 'کیبورد مکانیکال بی‌سیم' ),
		);
	}

	/**
	 * بازهٔ قیمت نمونهٔ هر دسته (تومان) — بر اساس رنج متعارف بازار.
	 * این قیمت‌ها فقط نمونه‌اند و از پنل مدیریت کاملاً قابل تغییرند.
	 *
	 * @return array
	 */
	private static function price_ranges() {
		return array(
			'شارژر'         => array( 350000, 1200000 ),
			'کابل'          => array( 90000, 350000 ),
			'هندزفری'       => array( 250000, 2500000 ),
			'پاوربانک'      => array( 450000, 1900000 ),
			'قاب و کاور'    => array( 80000, 450000 ),
			'هولدر'         => array( 120000, 600000 ),
			'محافظ صفحه'    => array( 60000, 350000 ),
			'ساعت و مچ‌بند' => array( 400000, 3500000 ),
			'لوازم گیمینگ'  => array( 200000, 1800000 ),
		);
	}

	/**
	 * ساخت محصولات نمونه به همراه تصویر و ویژگی.
	 *
	 * @param array $cats       نگاشت دسته.
	 * @param array $attributes ویژگی‌ها.
	 */
	private static function create_products( $cats, $attributes ) {
		$colors = array( 'مشکی', 'سفید', 'آبی', 'قرمز', 'خاکستری' );
		$models = array( 'همهٔ گوشی‌ها', 'سری ۱۵', 'سری شیائومی', 'سری سامسونگ' );
		$ranges = self::price_ranges();

		foreach ( self::product_catalog() as $cat_name => $items ) {
			$range   = isset( $ranges[ $cat_name ] ) ? $ranges[ $cat_name ] : array( 150000, 900000 );
			$step    = (int) max( 1, ( $range[1] - $range[0] ) / max( 1, count( $items ) ) );
			foreach ( $items as $i => $title ) {
				// قیمت نمونهٔ واقع‌نما و قابل‌تکرار در بازهٔ دسته.
				$regular = $range[0] + ( $step * ( $i + 1 ) );
				$regular = $regular - ( $regular % 1000 );
				$on_sale = ( 0 === $i % 3 );
				$sale    = $on_sale ? (int) round( $regular * 0.8 / 1000 ) * 1000 : '';

				$product = new WC_Product_Simple();
				$product->set_name( $title );
				$product->set_status( 'publish' );
				$product->set_catalog_visibility( 'visible' );
				$product->set_description( sprintf( 'محصول «%s» از دستهٔ %s با کیفیت ساخت مناسب، سازگار با انواع گوشی‌های موجود در بازار. مناسب استفادهٔ روزمره با گارانتی فروشگاه.', $title, $cat_name ) );
				$product->set_short_description( sprintf( '%s — اورجینال، ضمانت‌دار و با ارسال سریع.', $title ) );
				$product->set_regular_price( (string) $regular );
				if ( $sale ) {
					$product->set_sale_price( (string) $sale );
				}
				$product->set_manage_stock( true );
				$product->set_stock_quantity( wp_rand( 2, 60 ) );
				$product->set_stock_status( 'instock' );
				$product->set_sku( 'MS-' . wp_rand( 10000, 99999 ) );

				if ( ! empty( $cats[ $cat_name ] ) ) {
					$product->set_category_ids( array( $cats[ $cat_name ] ) );
				}

				if ( ! empty( $attributes['color'] ) ) {
					$attr = new WC_Product_Attribute();
					$attr->set_id( wc_attribute_taxonomy_id_by_name( 'color' ) );
					$attr->set_name( 'pa_color' );
					$attr->set_options( array_slice( $colors, 0, 3 ) );
					$attr->set_visible( true );
					$attr->set_variation( false );
					$product->set_attributes( array( $attr ) );
				}

				$product_id = $product->save();
				update_post_meta( $product_id, '_ms_demo', 'yes' );

				// امتیاز و فروش نمونه برای نمایش پرفروش‌ها.
				update_post_meta( $product_id, 'total_sales', wp_rand( 5, 200 ) );
				update_post_meta( $product_id, '_wc_average_rating', wp_rand( 30, 50 ) / 10 );
				update_post_meta( $product_id, '_wc_review_count', wp_rand( 3, 40 ) );

				// تصویر نمونه.
				$image_id = self::generate_placeholder_image( $title, $cat_name );
				if ( $image_id ) {
					$product->set_image_id( $image_id );
					$product->save();
				}
			}
		}
	}

	/**
	 * ساخت یک تصویر نمونهٔ PNG (در صورت وجود GD) و افزودن به کتابخانهٔ رسانه.
	 *
	 * @param string $title عنوان.
	 * @param string $cat   دسته.
	 * @return int|0 شناسهٔ پیوست.
	 */
	private static function generate_placeholder_image( $title, $cat ) {
		if ( ! function_exists( 'imagecreatetruecolor' ) ) {
			return 0;
		}

		$width  = 600;
		$height = 600;
		$img    = imagecreatetruecolor( $width, $height );
		$palette = array( array( 11, 37, 69 ), array( 18, 184, 166 ), array( 30, 78, 140 ), array( 224, 64, 92 ) );
		$pick    = $palette[ abs( crc32( $title ) ) % count( $palette ) ];
		$bg      = imagecolorallocate( $img, $pick[0], $pick[1], $pick[2] );
		$fg      = imagecolorallocate( $img, 255, 255, 255 );
		imagefill( $img, 0, 0, $bg );
		imagestring( $img, 5, 30, 40, 'Mobile Shop', $fg );
		imagestring( $img, 4, 30, 70, 'Original Accessory', $fg );

		$tmp = wp_tempnam( 'ms-demo.png' );
		imagepng( $img, $tmp );
		imagedestroy( $img );

		$upload = wp_upload_bits( 'ms-demo-' . wp_generate_password( 8, false ) . '.png', null, file_get_contents( $tmp ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged

		if ( ! empty( $upload['error'] ) ) {
			return 0;
		}

		$attachment = array(
			'post_mime_type' => 'image/png',
			'post_title'     => $title,
			'post_content'   => '',
			'post_status'    => 'inherit',
		);
		$attach_id = wp_insert_attachment( $attachment, $upload['file'] );
		if ( ! $attach_id || is_wp_error( $attach_id ) ) {
			return 0;
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		wp_update_attachment_metadata( $attach_id, wp_generate_attachment_metadata( $attach_id, $upload['file'] ) );
		update_post_meta( $attach_id, '_ms_demo', 'yes' );
		return (int) $attach_id;
	}

	/**
	 * ساخت صفحات محتوایی و منو.
	 */
	/**
	 * یافتن برگه بر اساس عنوان (جایگزین منسوخ‌شدهٔ get_page_by_title).
	 *
	 * @param string $title عنوان برگه.
	 * @return int شناسهٔ برگه یا ۰.
	 */
	private static function find_page_by_title( $title ) {
		$query = new WP_Query(
			array(
				'post_type'              => 'page',
				'title'                  => $title,
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'post_status'            => 'any',
			)
		);
		return ! empty( $query->posts ) ? (int) $query->posts[0] : 0;
	}

	private static function create_pages() {
		$pages = array(
			'درباره ما'          => 'ما یک فروشگاه آنلاین تخصصی لوازم جانبی موبایل هستیم که با تمرکز بر اصالت کالا، قیمت منصفانه و پشتیبانی واقعی فعالیت می‌کند.',
			'تماس با ما'         => 'برای تماس با پشتیبانی از شماره‌ها و ایمیل درج‌شده در فوتر استفاده کنید یا فرم زیر را پر کنید. ساعات پاسخ‌گویی: شنبه تا پنجشنبه ۹ تا ۱۸.' . "\n\n[ms_contact_form]",
			'قوانین و مقررات'    => 'خرید از این فروشگاه به معنای پذیرش قوانین بازگشت کالا، شرایط ارسال و رویهٔ گارانتی است. کالای سالم تا ۷ روز قابل بازگشت است.',
			'حریم خصوصی'         => 'اطلاعات شما نزد ما محفوظ است و صرفاً برای پردازش سفارش و پشتیبانی استفاده می‌شود. اطلاعات شما در اختیار شخص ثالث قرار نمی‌گیرد.',
			'سؤالات متداول'      => 'هزینه و زمان ارسال چقدر است؟ امکان پرداخت در محل هست؟ گارانتی چگونه است؟ پاسخ همه در این صفحه آمده است.',
			'کیف پول'            => 'موجودی کیف پول خود را ببینید و در چند مرحله (حتی با چند کارت بانکی) شارژ کنید. هنگام تسویه می‌توانید از موجودی کیف پول پرداخت کنید.' . "\n\n[ms_wallet]",
		);

		$created = array();
		foreach ( $pages as $title => $content ) {
			$existing = self::find_page_by_title( $title );
			if ( $existing ) {
				$created[ $title ] = $existing;
				continue;
			}
			$id = wp_insert_post(
				array(
					'post_title'   => $title,
					'post_content' => $content,
					'post_status'  => 'publish',
					'post_type'    => 'page',
				)
			);
			if ( ! is_wp_error( $id ) ) {
				update_post_meta( $id, '_ms_demo', 'yes' );
				$created[ $title ] = $id;
			}
		}

		// صفحهٔ خانه.
		$existing_home = self::find_page_by_title( 'خانه' );
		if ( ! $existing_home ) {
			$home_id = wp_insert_post(
				array(
					'post_title'  => 'خانه',
					'post_status' => 'publish',
					'post_type'   => 'page',
				)
			);
			update_post_meta( $home_id, '_ms_demo', 'yes' );
		} else {
			$home_id = $existing_home;
		}
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home_id );

		self::build_menu( $created );
		self::build_footer_menu( $created );
	}

	/**
	 * اصلاح نهایی فروشگاه: خاموش‌کردن حالت «به‌زودی»، فارسی‌کردن عنوان صفحه‌های
	 * ووکامرس و پاک‌سازی صفحهٔ نمونهٔ وردپرس. قابل اجرا روی سایت‌های نصب‌شده هم هست.
	 */
	public static function polish_store() {
		if ( ! function_exists( 'wc_get_page_id' ) ) {
			return;
		}

		// ۱) حالت «به‌زودی» ووکامرس باید خاموش باشد.
		update_option( 'woocommerce_coming_soon', 'no' );
		update_option( 'woocommerce_coming_soon_store_pages_only', 'no' );
		update_option( 'woocommerce_task_list_hidden', 'yes' );
		update_option( 'woocommerce_task_list_complete', 'yes' );
		update_option(
			'woocommerce_onboarding_profile',
			array(
				'skipped'   => true,
				'completed' => true,
			)
		);

		// ۲) عنوان فارسی صفحه‌های ووکامرس (فقط اگر هنوز عنوان پیش‌فرض انگلیسی است).
		$titles = array(
			'shop'      => 'فروشگاه',
			'cart'      => 'سبد خرید',
			'checkout'  => 'تسویه حساب',
			'myaccount' => 'حساب کاربری',
			'terms'     => 'قوانین و مقررات',
		);
		$defaults = array( 'Shop', 'Cart', 'Checkout', 'My Account', 'My account', 'Terms and conditions', 'Terms and Conditions', 'Sample Page', 'برگه نمونه' );

		foreach ( $titles as $key => $fa_title ) {
			$page_id = (int) wc_get_page_id( $key );
			if ( $page_id <= 0 ) {
				continue;
			}
			$current = trim( (string) get_the_title( $page_id ) );
			if ( '' === $current || in_array( $current, $defaults, true ) ) {
				wp_update_post(
					array(
						'ID'         => $page_id,
						'post_title' => $fa_title,
					)
				);
			}
		}

		// ۲.۵) صفحه‌های پیش‌فرض انگلیسی ووکامرس (بازگشت کالا) به فارسی.
		$refund_id = (int) get_option( 'woocommerce_refund_returns_page_id' );
		if ( $refund_id > 0 ) {
			$refund_title = trim( (string) get_the_title( $refund_id ) );
			if ( '' === $refund_title || in_array( $refund_title, array( 'Refund and Returns Policy', 'Refund and returns policy' ), true ) ) {
				wp_update_post(
					array(
						'ID'         => $refund_id,
						'post_title' => 'شرایط بازگشت کالا',
					)
				);
			}
		}

		// ۳) صفحه‌های نمونهٔ وردپرس/ووکامرس که نباید در سایت کارفرما بمانند.
		$throwaway = array( 'Sample Page', 'برگه نمونه', 'Privacy Policy', 'Auto Draft' );
		foreach ( $throwaway as $title ) {
			$page = get_page_by_title( $title, OBJECT, 'page' );
			if ( ! $page ) {
				continue;
			}
			$protected = array( wc_get_page_id( 'shop' ), wc_get_page_id( 'cart' ), wc_get_page_id( 'checkout' ), wc_get_page_id( 'myaccount' ) );
			if ( ! in_array( (int) $page->ID, $protected, true ) ) {
				wp_delete_post( $page->ID, true );
			}
		}

		// ۴) پاورقی: حذف اعتبار انگلیسی قالب و گذاشتن متن فارسی خودمان.
		$astra = get_option( 'astra-settings' );
		$astra = is_array( $astra ) ? $astra : array();
		$credit = '© [current_year] [site_title] — تمامی حقوق محفوظ است.';
		$astra['footer-copyright-editor']     = $credit;
		$astra['footer-sml-section-1-credit'] = $credit;
		$astra['footer-sml-section-2-credit'] = '';
		update_option( 'astra-settings', $astra );

		self::log( 'وضعیت فروشگاه نهایی شد (حالت به‌زودی خاموش، صفحه‌ها فارسی).' );
	}

	/**
	 * ساخت منوی پاورقی با لینک‌های کاربردی.
	 *
	 * @param array $pages نگاشت عنوان => شناسه.
	 */
	private static function build_footer_menu( $pages ) {
		$menu_name = 'منوی پاورقی';
		$menu      = wp_get_nav_menu_object( $menu_name );
		$menu_id   = $menu ? $menu->term_id : wp_create_nav_menu( $menu_name );
		if ( is_wp_error( $menu_id ) ) {
			return;
		}

		$items = wp_get_nav_menu_items( $menu_id );
		if ( $items ) {
			foreach ( $items as $item ) {
				wp_delete_post( $item->ID, true );
			}
		}

		foreach ( array( 'درباره ما', 'تماس با ما', 'سؤالات متداول', 'قوانین و مقررات' ) as $t ) {
			if ( ! empty( $pages[ $t ] ) ) {
				wp_update_nav_menu_item(
					$menu_id,
					0,
					array(
						'menu-item-title'     => $t,
						'menu-item-object-id' => $pages[ $t ],
						'menu-item-object'    => 'page',
						'menu-item-type'      => 'post_type',
						'menu-item-status'    => 'publish',
					)
				);
			}
		}

		$locations               = get_theme_mod( 'nav_menu_locations', array() );
		$locations['footer_menu'] = $menu_id;
		set_theme_mod( 'nav_menu_locations', $locations );
	}

	/**
	 * ساخت منوی اصلی.
	 *
	 * @param array $pages نگاشت عنوان => شناسه.
	 */
	private static function build_menu( $pages ) {
		$menu_name = 'منوی اصلی';
		$menu      = wp_get_nav_menu_object( $menu_name );
		if ( ! $menu ) {
			$menu_id = wp_create_nav_menu( $menu_name );
		} else {
			$menu_id = $menu->term_id;
		}
		if ( is_wp_error( $menu_id ) ) {
			return;
		}

		// پاک‌سازی و بازسازی آیتم‌ها برای جلوگیری از تکرار.
		$items = wp_get_nav_menu_items( $menu_id );
		if ( $items ) {
			foreach ( $items as $item ) {
				wp_delete_post( $item->ID, true );
			}
		}

		wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-title' => 'خانه', 'menu-item-url' => home_url( '/' ), 'menu-item-status' => 'publish' ) );
		$shop_item_id = 0;
		if ( function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) > 0 ) {
			$shop_item_id = wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-title' => 'فروشگاه', 'menu-item-object-id' => wc_get_page_id( 'shop' ), 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
		}

		// دسته‌بندی‌ها به‌صورت زیرمنوی «فروشگاه» می‌آیند تا کاربر بین فروشگاه و دسته‌ها سردرگم نشود.
		if ( $shop_item_id && ! is_wp_error( $shop_item_id ) && taxonomy_exists( 'product_cat' ) ) {
			$terms = get_terms( array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
				'parent'     => 0,
				'orderby'    => 'name',
			) );
			if ( ! is_wp_error( $terms ) ) {
				foreach ( $terms as $term ) {
					wp_update_nav_menu_item( $menu_id, 0, array(
						'menu-item-title'     => $term->name,
						'menu-item-object-id' => $term->term_id,
						'menu-item-object'    => 'product_cat',
						'menu-item-type'      => 'taxonomy',
						'menu-item-parent-id' => $shop_item_id,
						'menu-item-status'    => 'publish',
					) );
				}
			}
		}
		foreach ( array( 'درباره ما', 'تماس با ما', 'سؤالات متداول', 'قوانین و مقررات' ) as $t ) {
			if ( ! empty( $pages[ $t ] ) ) {
				wp_update_nav_menu_item( $menu_id, 0, array( 'menu-item-title' => $t, 'menu-item-object-id' => $pages[ $t ], 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
			}
		}

		$locations            = get_theme_mod( 'nav_menu_locations', array() );
		$locations['primary'] = $menu_id;
		set_theme_mod( 'nav_menu_locations', $locations );
	}

	/**
	 * تنظیمات فروشگاه (واحد پول، مالیات، کشور).
	 */
	private static function configure_store() {
		$currencies = function_exists( 'get_woocommerce_currencies' ) ? get_woocommerce_currencies() : array();
		update_option( 'woocommerce_currency', isset( $currencies['IRT'] ) ? 'IRT' : 'IRR' );
		update_option( 'woocommerce_default_country', 'IR' );
		update_option( 'woocommerce_allowed_countries', 'specific' );
		update_option( 'woocommerce_specific_allowed_countries', array( 'IR' ) );
		update_option( 'woocommerce_calc_taxes', 'yes' );
		update_option( 'woocommerce_prices_include_tax', 'no' );
		update_option( 'woocommerce_enable_reviews', 'yes' );
		update_option( 'woocommerce_review_rating_verification_required', 'no' );
		update_option( 'woocommerce_enable_guest_checkout', 'yes' );
		update_option( 'woocommerce_enable_checkout_login_reminder', 'yes' );
		update_option( 'woocommerce_enable_signup_and_login_from_checkout', 'yes' );
		update_option( 'woocommerce_enable_myaccount_registration', 'yes' );
		update_option( 'woocommerce_registration_generate_password', 'yes' );

		// نرخ مالیات ۹٪.
		$rate_id = WC_Tax::_insert_tax_rate(
			array(
				'tax_rate_country'  => 'IR',
				'tax_rate'          => '9.0000',
				'tax_rate_name'     => 'ارزش افزوده',
				'tax_rate_priority' => 1,
				'tax_rate_compound' => 0,
				'tax_rate_shipping' => 1,
				'tax_rate_order'    => 1,
				'tax_rate_class'    => '',
			)
		);
		unset( $rate_id );
	}

	/**
	 * ساخت منطقهٔ حمل‌ونقل با نرخ ثابت.
	 */
	private static function create_shipping() {
		if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
			return;
		}
		$zones = WC_Shipping_Zones::get_zones();
		foreach ( $zones as $zone ) {
			if ( 'ایران' === $zone['zone_name'] ) {
				return;
			}
		}
		$zone = new WC_Shipping_Zone();
		$zone->set_zone_name( 'ایران' );
		$zone->add_location( 'IR', 'country' );
		$zone->save();

		$instance_id = $zone->add_shipping_method( 'flat_rate' );
		$option_key  = 'woocommerce_flat_rate_' . $instance_id . '_settings';
		update_option(
			$option_key,
			array(
				'title'      => 'ارسال با پست پیشتاز',
				'tax_status' => 'taxable',
				'cost'       => '45000',
			)
		);
	}

	/**
	 * ساخت کد تخفیف نمونه.
	 */
	private static function create_coupons() {
		$code = 'WELCOME10';
		if ( wc_get_coupon_id_by_code( $code ) ) {
			return;
		}
		$coupon = new WC_Coupon();
		$coupon->set_code( $code );
		$coupon->set_discount_type( 'percent' );
		$coupon->set_amount( 10 );
		$coupon->set_free_shipping( true );
		$coupon->set_usage_limit( 100 );
		$coupon->save();
		update_post_meta( $coupon->get_id(), '_ms_demo', 'yes' );
	}

	/**
	 * ساخت چند سفارش آزمایشی برای نمایش گزارش‌ها.
	 */
	private static function create_sample_orders() {
		$names = array(
			array( 'مریم', 'احمدی', '09120000001', 'تهران' ),
			array( 'علی', 'رضایی', '09120000002', 'اصفهان' ),
			array( 'سارا', 'موسوی', '09120000003', 'شیراز' ),
		);

		foreach ( $names as $i => $n ) {
			$order = wc_create_order();
			$order->set_billing_first_name( $n[0] );
			$order->set_billing_last_name( $n[1] );
			$order->set_billing_phone( $n[2] );
			$order->set_billing_city( $n[3] );
			$order->set_billing_country( 'IR' );

			$products = wc_get_products( array( 'limit' => wp_rand( 1, 3 ), 'orderby' => 'rand' ) );
			foreach ( $products as $product ) {
				$order->add_product( $product, 1 );
			}
			$order->set_payment_method( 'ms_zarinpal' );
			$order->calculate_totals();
			$order->update_status( 0 === $i % 2 ? 'completed' : 'processing' );
			$order->update_meta_data( '_ms_demo', 'yes' );
			$order->save();
		}
	}

	/**
	 * صفحهٔ مدیریتی درون‌ریزی دادهٔ نمونه.
	 */
	public static function render_admin_page() {
		$seeded = get_option( 'ms_demo_seeded' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'دادهٔ نمونهٔ فروشگاه', 'mobile-shop-core' ); ?></h1>
			<p><?php esc_html_e( 'با یک کلیک، دسته‌بندی‌ها، ۴۵ محصول نمونه با تصویر، صفحات محتوایی، منو، تنظیمات فروشگاه، کد تخفیف و چند سفارش آزمایشی ساخته می‌شود.', 'mobile-shop-core' ); ?></p>
			<?php if ( $seeded ) : ?>
				<p><strong><?php esc_html_e( 'وضعیت: دادهٔ نمونه ساخته شده است.', 'mobile-shop-core' ); ?></strong></p>
			<?php endif; ?>
			<form method="post">
				<?php wp_nonce_field( 'ms_demo_action', 'ms_demo_nonce' ); ?>
				<p>
					<button class="button button-primary" name="ms_demo_action" value="seed"><?php esc_html_e( 'ساخت دادهٔ نمونه', 'mobile-shop-core' ); ?></button>
					<button class="button" name="ms_demo_action" value="remove" onclick="return confirm('<?php echo esc_js( __( 'همهٔ محصولات و صفحات نمونه حذف می‌شوند. مطمئن هستید؟', 'mobile-shop-core' ) ); ?>')"><?php esc_html_e( 'حذف دادهٔ نمونه', 'mobile-shop-core' ); ?></button>
				</p>
			</form>
			<?php
			if ( isset( $_POST['ms_demo_action'] ) && check_admin_referer( 'ms_demo_action', 'ms_demo_nonce' ) ) {
				$action = sanitize_text_field( wp_unslash( $_POST['ms_demo_action'] ) );
				if ( 'seed' === $action ) {
					self::seed();
					echo '<div class="notice notice-success"><p>' . esc_html__( 'دادهٔ نمونه ساخته شد.', 'mobile-shop-core' ) . '</p></div>';
				} elseif ( 'remove' === $action ) {
					self::remove_demo();
					echo '<div class="notice notice-success"><p>' . esc_html__( 'دادهٔ نمونه حذف شد.', 'mobile-shop-core' ) . '</p></div>';
				}
			}
			?>
		</div>
		<?php
	}
}

// ثبت زیرمنو برای دادهٔ نمونه.
add_action(
	'admin_menu',
	function () {
		add_submenu_page(
			'ms-dashboard',
			__( 'دادهٔ نمونه', 'mobile-shop-core' ),
			__( 'دادهٔ نمونه', 'mobile-shop-core' ),
			'manage_options',
			'ms-demo-import',
			array( 'MS_Core_Demo_Importer', 'render_admin_page' )
		);
	}
);
