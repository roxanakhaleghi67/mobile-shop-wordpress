<?php
/**
 * کانال‌های سفارش: دکمهٔ ربات تلگرام و بله روی صفحهٔ محصول.
 *
 * @package Mobile_Shop_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس کانال‌های سفارش.
 */
class MS_Channels {

	const OPT = 'ms_channels';

	/**
	 * سازنده.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'woocommerce_after_add_to_cart_button', array( $this, 'product_buttons' ) );
		add_action( 'woocommerce_after_shop_loop_item', array( $this, 'loop_button' ), 20 );
	}

	/**
	 * پیش‌فرض‌ها.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled'       => 'yes',
			'telegram_url'  => '',
			'bale_url'      => '',
			'button_text'   => __( 'سفارش از طریق پیام‌رسان', 'mobile-shop-core' ),
		);
	}

	/**
	 * گزینه‌ها.
	 *
	 * @return array
	 */
	public static function options() {
		return wp_parse_args( (array) get_option( self::OPT, array() ), self::defaults() );
	}

	/**
	 * زیرمنو.
	 */
	public function register_menu() {
		add_submenu_page(
			'ms-dashboard',
			__( 'کانال‌های سفارش', 'mobile-shop-core' ),
			__( 'کانال‌های سفارش', 'mobile-shop-core' ),
			'manage_options',
			'ms-channels',
			array( $this, 'render_page' )
		);
	}

	/**
	 * ثبت تنظیمات.
	 */
	public function register_settings() {
		register_setting( 'ms_channels_group', self::OPT, array( $this, 'sanitize' ) );
	}

	/**
	 * پاک‌سازی ورودی.
	 *
	 * @param array $in ورودی.
	 * @return array
	 */
	public function sanitize( $in ) {
		$in = (array) $in;
		return array(
			'enabled'      => ( isset( $in['enabled'] ) && 'yes' === $in['enabled'] ) ? 'yes' : 'no',
			'telegram_url' => esc_url_raw( $in['telegram_url'] ?? '' ),
			'bale_url'     => esc_url_raw( $in['bale_url'] ?? '' ),
			'button_text'  => sanitize_text_field( $in['button_text'] ?? '' ),
		);
	}

	/**
	 * صفحهٔ تنظیمات.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'دسترسی مجاز نیست.', 'mobile-shop-core' ) );
		}
		$o = self::options();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'کانال‌های سفارش', 'mobile-shop-core' ); ?></h1>
			<p><?php esc_html_e( 'آدرس ربات تلگرام و بله را وارد کنید تا روی صفحهٔ محصول، دکمهٔ سفارش از طریق پیام‌رسان نمایش داده شود.', 'mobile-shop-core' ); ?></p>
			<form method="post" action="options.php">
				<?php settings_fields( 'ms_channels_group' ); ?>
				<table class="form-table">
					<tr>
						<th><?php esc_html_e( 'فعال‌سازی', 'mobile-shop-core' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( self::OPT ); ?>[enabled]" value="yes" <?php checked( $o['enabled'], 'yes' ); ?>> <?php esc_html_e( 'نمایش دکمهٔ پیام‌رسان روی محصول', 'mobile-shop-core' ); ?></label></td>
					</tr>
					<tr>
						<th><label for="ms-tg"><?php esc_html_e( 'آدرس ربات تلگرام', 'mobile-shop-core' ); ?></label></th>
						<td><input id="ms-tg" type="url" class="regular-text" name="<?php echo esc_attr( self::OPT ); ?>[telegram_url]" value="<?php echo esc_attr( $o['telegram_url'] ); ?>" placeholder="https://t.me/YourBot"></td>
					</tr>
					<tr>
						<th><label for="ms-bale"><?php esc_html_e( 'آدرس ربات بله', 'mobile-shop-core' ); ?></label></th>
						<td><input id="ms-bale" type="url" class="regular-text" name="<?php echo esc_attr( self::OPT ); ?>[bale_url]" value="<?php echo esc_attr( $o['bale_url'] ); ?>" placeholder="https://ble.ir/YourBot"></td>
					</tr>
					<tr>
						<th><label for="ms-btn"><?php esc_html_e( 'متن دکمه', 'mobile-shop-core' ); ?></label></th>
						<td><input id="ms-btn" type="text" class="regular-text" name="<?php echo esc_attr( self::OPT ); ?>[button_text]" value="<?php echo esc_attr( $o['button_text'] ); ?>"></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * دکمه‌ها روی صفحهٔ محصول.
	 */
	public function product_buttons() {
		$o = self::options();
		if ( 'yes' !== $o['enabled'] ) {
			return;
		}
		echo $this->buttons_html( $o ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * دکمهٔ کوچک در حلقهٔ فروشگاه.
	 */
	public function loop_button() {
		$o = self::options();
		if ( 'yes' !== $o['enabled'] || ( ! $o['telegram_url'] && ! $o['bale_url'] ) ) {
			return;
		}
		echo '<div class="ms-channels ms-channels--loop">' . $this->buttons_html( $o ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * ساخت HTML دکمه‌ها.
	 *
	 * @param array $o گزینه‌ها.
	 * @return string
	 */
	protected function buttons_html( $o ) {
		$out = '<div class="ms-channels">';
		if ( $o['telegram_url'] ) {
			$out .= '<a class="button ms-channels__btn ms-channels__btn--tg" target="_blank" rel="noopener" href="' . esc_url( $o['telegram_url'] ) . '">' . esc_html( $o['button_text'] ) . ' (تلگرام)</a>';
		}
		if ( $o['bale_url'] ) {
			$out .= '<a class="button ms-channels__btn ms-channels__btn--bale" target="_blank" rel="noopener" href="' . esc_url( $o['bale_url'] ) . '">' . esc_html( $o['button_text'] ) . ' (بله)</a>';
		}
		$out .= '</div>';
		return $out;
	}
}
