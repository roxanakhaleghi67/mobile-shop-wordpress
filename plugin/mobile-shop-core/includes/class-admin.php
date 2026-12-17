<?php
/**
 * بازطراحی پنل مدیریت، نقش‌ها و ابزارهای مدیر فروشگاه.
 *
 * @package Mobile_Shop_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس مدیریت پنل.
 */
class MS_Core_Admin {

	/**
	 * سازنده: ثبت هوک‌ها.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'wp_dashboard_setup', array( $this, 'dashboard_widgets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
		add_action( 'login_enqueue_scripts', array( $this, 'login_assets' ) );
		add_filter( 'admin_footer_text', array( $this, 'footer_text' ) );
	}

	/**
	 * ساخت نقش‌ها و دسترسی‌های سفارشی.
	 */
	public static function install_roles() {
		// نقش «پشتیبان فروشگاه»: مدیریت سفارش‌ها و مشتریان، بدون تغییر افزونه‌ها.
		remove_role( 'ms_support' );
		add_role(
			'ms_support',
			__( 'پشتیبان فروشگاه', 'mobile-shop-core' ),
			array(
				'read'                   => true,
				'edit_shop_orders'       => true,
				'read_shop_orders'       => true,
				'edit_others_shop_orders' => true,
				'publish_shop_orders'    => true,
				'read_private_shop_orders' => true,
				'list_users'             => true,
				'edit_users'             => false,
				'manage_woocommerce'     => false,
				'view_woocommerce_reports' => true,
			)
		);

		// اطمینان از دسترسی کامل مدیر به فروشگاه.
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			$caps = array( 'manage_woocommerce', 'view_woocommerce_reports', 'edit_shop_orders', 'read_shop_orders', 'edit_products', 'publish_products' );
			foreach ( $caps as $cap ) {
				$admin->add_cap( $cap );
			}
		}
	}

	/**
	 * منوی «فروشگاه من» برای دسترسی سریع.
	 */
	public function register_menu() {
		add_menu_page(
			__( 'فروشگاه من', 'mobile-shop-core' ),
			__( 'فروشگاه من', 'mobile-shop-core' ),
			'manage_options',
			'ms-dashboard',
			array( $this, 'render_dashboard_page' ),
			'dashicons-store',
			2
		);
	}

	/**
	 * صفحهٔ داشبورد سریع.
	 */
	public function render_dashboard_page() {
		$stats = $this->get_stats();
		?>
		<div class="wrap ms-admin">
			<h1><?php esc_html_e( 'داشبورد فروشگاه', 'mobile-shop-core' ); ?></h1>
			<p class="ms-admin__lead"><?php esc_html_e( 'نمای کلی فروش و میان‌برهای پرکاربرد.', 'mobile-shop-core' ); ?></p>

			<div class="ms-admin__cards">
				<?php
				$cards = array(
					array( __( 'فروش امروز', 'mobile-shop-core' ), wc_price( $stats['today'] ) ),
					array( __( 'فروش ۷ روز اخیر', 'mobile-shop-core' ), wc_price( $stats['week'] ) ),
					array( __( 'سفارش‌های در انتظار', 'mobile-shop-core' ), number_format_i18n( $stats['pending'] ) ),
					array( __( 'محصولات', 'mobile-shop-core' ), number_format_i18n( $stats['products'] ) ),
					array( __( 'مشتریان', 'mobile-shop-core' ), number_format_i18n( $stats['customers'] ) ),
					array( __( 'کالای ناموجود', 'mobile-shop-core' ), number_format_i18n( $stats['out_of_stock'] ) ),
				);
				foreach ( $cards as $card ) {
					echo '<div class="ms-admin__card"><span>' . esc_html( $card[0] ) . '</span><strong>' . wp_kses_post( $card[1] ) . '</strong></div>';
				}
				?>
			</div>

			<div class="ms-admin__quick">
				<h2><?php esc_html_e( 'کارهای پرکاربرد', 'mobile-shop-core' ); ?></h2>
				<a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=product' ) ); ?>"><?php esc_html_e( 'افزودن محصول', 'mobile-shop-core' ); ?></a>
				<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=shop_order' ) ); ?>"><?php esc_html_e( 'سفارش‌ها', 'mobile-shop-core' ); ?></a>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings' ) ); ?>"><?php esc_html_e( 'تنظیمات ووکامرس', 'mobile-shop-core' ); ?></a>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=ms-demo-import' ) ); ?>"><?php esc_html_e( 'دادهٔ نمونه', 'mobile-shop-core' ); ?></a>
			</div>
		</div>
		<?php
	}

	/**
	 * آمار فروش برای داشبورد.
	 *
	 * @return array
	 */
	public function get_stats() {
		if ( ! function_exists( 'wc_get_orders' ) ) {
			return array( 'today' => 0, 'week' => 0, 'pending' => 0, 'products' => 0, 'customers' => 0, 'out_of_stock' => 0 );
		}

		$today_start = strtotime( 'today' );
		$week_start  = strtotime( '-6 days', $today_start );

		$today_orders = wc_get_orders(
			array(
				'limit'        => -1,
				'status'       => array( 'processing', 'completed', 'on-hold' ),
				'date_created' => '>=' . $today_start,
				'return'       => 'ids',
			)
		);
		$week_orders = wc_get_orders(
			array(
				'limit'        => -1,
				'status'       => array( 'processing', 'completed', 'on-hold' ),
				'date_created' => '>=' . $week_start,
				'return'       => 'ids',
			)
		);

		$sum = function ( $ids ) {
			$total = 0;
			foreach ( $ids as $id ) {
				$order = wc_get_order( $id );
				if ( $order ) {
					$total += (float) $order->get_total();
				}
			}
			return $total;
		};

		$pending = wc_get_orders( array( 'limit' => -1, 'status' => 'pending', 'return' => 'ids' ) );

		return array(
			'today'        => $sum( $today_orders ),
			'week'         => $sum( $week_orders ),
			'pending'      => count( $pending ),
			'products'     => (int) wp_count_posts( 'product' )->publish,
			'customers'    => count( get_users( array( 'role' => 'customer', 'fields' => 'ID' ) ) ),
			'out_of_stock' => count( wc_get_products( array( 'limit' => -1, 'stock_status' => 'outofstock', 'return' => 'ids' ) ) ),
		);
	}

	/**
	 * ویجت داشبورد وردپرس: خلاصهٔ فروش.
	 */
	public function dashboard_widgets() {
		wp_add_dashboard_widget( 'ms_sales_widget', __( 'فروشگاه من — خلاصهٔ فروش', 'mobile-shop-core' ), array( $this, 'render_widget' ) );
	}

	/**
	 * محتوای ویجت.
	 */
	public function render_widget() {
		$s = $this->get_stats();
		?>
		<ul class="ms-widget-list">
			<li><span><?php esc_html_e( 'فروش امروز', 'mobile-shop-core' ); ?></span><strong><?php echo wp_kses_post( wc_price( $s['today'] ) ); ?></strong></li>
			<li><span><?php esc_html_e( 'فروش هفته', 'mobile-shop-core' ); ?></span><strong><?php echo wp_kses_post( wc_price( $s['week'] ) ); ?></strong></li>
			<li><span><?php esc_html_e( 'در انتظار پرداخت', 'mobile-shop-core' ); ?></span><strong><?php echo esc_html( number_format_i18n( $s['pending'] ) ); ?></strong></li>
			<li><span><?php esc_html_e( 'کالای ناموجود', 'mobile-shop-core' ); ?></span><strong><?php echo esc_html( number_format_i18n( $s['out_of_stock'] ) ); ?></strong></li>
		</ul>
		<p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=ms-dashboard' ) ); ?>"><?php esc_html_e( 'مشاهدهٔ داشبورد فروشگاه', 'mobile-shop-core' ); ?></a></p>
		<?php
	}

	/**
	 * استایل پنل مدیریت (سبک، RTL).
	 *
	 * @param string $hook صفحهٔ فعلی.
	 */
	public function admin_assets( $hook ) {
		wp_enqueue_style( 'ms-admin', MS_CORE_URI . 'assets/admin.css', array(), MS_CORE_VERSION );
	}

	/**
	 * استایل صفحهٔ ورود.
	 */
	public function login_assets() {
		$primary = get_theme_mod( 'ms_primary_color', '#0b2545' );
		$accent  = get_theme_mod( 'ms_accent_color', '#12b8a6' );
		printf(
			'<style>body.login{background:%1$s;}body.login #login h1 a{color:#fff;}body.login #loginform{border-radius:14px;}body.login .button-primary{background:%2$s!important;border-color:%2$s!important;color:#04211d!important;}</style>',
			esc_html( $primary ),
			esc_html( $accent )
		);
	}

	/**
	 * متن فوتر پنل.
	 *
	 * @param string $text متن فعلی.
	 * @return string
	 */
	public function footer_text( $text ) {
		return __( 'ساخته‌شده با ❤ برای فروشگاه لوازم جانبی موبایل', 'mobile-shop-core' );
	}
}
