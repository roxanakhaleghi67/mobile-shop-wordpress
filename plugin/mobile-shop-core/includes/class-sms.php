<?php
/**
 * پیامک تأیید سفارش (قابل تنظیم) + هماهنگی ایمیل.
 *
 * @package Mobile_Shop_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس پیامک فروشگاه.
 */
class MS_Core_SMS {

	/**
	 * گزینه‌ها.
	 *
	 * @var array
	 */
	private $opts;

	/**
	 * سازنده.
	 */
	public function __construct() {
		$this->opts = wp_parse_args(
			get_option( 'ms_sms_settings', array() ),
			array(
				'enabled'   => 'no',
				'provider'  => 'kavenegar',
				'api_key'   => '',
				'sender'    => '',
				'text'      => 'سفارش شما ثبت شد. کد پیگیری: %order_id%',
			)
		);

		add_action( 'woocommerce_order_status_processing', array( $this, 'on_order_confirmed' ), 10, 2 );
		add_action( 'woocommerce_order_status_completed', array( $this, 'on_order_confirmed' ), 10, 2 );
		add_action( 'admin_menu', array( $this, 'settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * ارسال پیامک هنگام تأیید سفارش.
	 *
	 * @param int      $order_id شناسهٔ سفارش.
	 * @param WC_Order $order    سفارش.
	 */
	public function on_order_confirmed( $order_id, $order = null ) {
		if ( 'yes' !== $this->opts['enabled'] ) {
			return;
		}
		$order = $order ? $order : wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		$phone = preg_replace( '/\D/', '', $order->get_billing_phone() );
		if ( ! $phone ) {
			return;
		}

		$text = str_replace(
			array( '%order_id%', '%name%', '%total%' ),
			array( $order->get_order_number(), $order->get_billing_first_name(), wp_strip_all_tags( wc_price( $order->get_total() ) ) ),
			$this->opts['text']
		);

		$this->send( $phone, $text );
		$order->add_order_note( sprintf( __( 'پیامک تأیید سفارش به %s ارسال شد.', 'mobile-shop-core' ), $phone ) );
	}

	/**
	 * ارسال پیامک از طریق سرویس‌دهنده.
	 *
	 * @param string $phone شمارهٔ گیرنده.
	 * @param string $text  متن پیام.
	 * @return bool|WP_Error
	 */
	public function send( $phone, $text ) {
		$api_key = $this->opts['api_key'];
		if ( empty( $api_key ) ) {
			// حالت آزمایشی: فقط ثبت در لاگ.
			error_log( '[MobileShop SMS TEST] to=' . $phone . ' text=' . $text ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			return true;
		}

		$url = '';
		$body = array();

		switch ( $this->opts['provider'] ) {
			case 'kavenegar':
				$url  = 'https://api.kavenegar.com/v1/' . rawurlencode( $api_key ) . '/sms/send.json';
				$body = array(
					'receptor' => $phone,
					'message'  => $text,
					'sender'   => $this->opts['sender'],
				);
				break;
			case 'smsir':
				$url  = 'https://api.sms.ir/v1/send/bulk';
				$body = array(
					'lineNumber' => $this->opts['sender'],
					'messageText' => $text,
					'mobiles'    => array( $phone ),
				);
				break;
			default:
				return new WP_Error( 'ms_no_provider', __( 'سرویس‌دهندهٔ پیامک پشتیبانی نمی‌شود.', 'mobile-shop-core' ) );
		}

		$response = wp_remote_post(
			$url,
			array(
				'timeout' => 15,
				'headers' => array(
					'Content-Type' => 'application/json',
					'Accept'       => 'application/json',
					'x-api-key'    => $api_key,
				),
				'body'    => wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = wp_remote_retrieve_response_code( $response );
		return ( $code >= 200 && $code < 300 );
	}

	/**
	 * ثبت تنظیمات.
	 */
	public function register_settings() {
		register_setting( 'ms_sms_group', 'ms_sms_settings', array( 'sanitize_callback' => array( $this, 'sanitize' ) ) );
	}

	/**
	 * پاک‌سازی ورودی.
	 *
	 * @param array $input ورودی.
	 * @return array
	 */
	public function sanitize( $input ) {
		return array(
			'enabled'  => ( isset( $input['enabled'] ) && 'yes' === $input['enabled'] ) ? 'yes' : 'no',
			'provider' => in_array( ( $input['provider'] ?? '' ), array( 'kavenegar', 'smsir' ), true ) ? $input['provider'] : 'kavenegar',
			'api_key'  => sanitize_text_field( $input['api_key'] ?? '' ),
			'sender'   => sanitize_text_field( $input['sender'] ?? '' ),
			'text'     => sanitize_textarea_field( $input['text'] ?? '' ),
		);
	}

	/**
	 * صفحهٔ تنظیمات پیامک.
	 */
	public function settings_page() {
		add_options_page(
			__( 'پیامک فروشگاه', 'mobile-shop-core' ),
			__( 'پیامک فروشگاه', 'mobile-shop-core' ),
			'manage_options',
			'ms-sms',
			array( $this, 'render_page' )
		);
	}

	/**
	 * نمایش صفحهٔ تنظیمات.
	 */
	public function render_page() {
		$o = $this->opts;
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'تنظیمات پیامک تأیید سفارش', 'mobile-shop-core' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'ms_sms_group' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'فعال‌سازی', 'mobile-shop-core' ); ?></th>
						<td><label><input type="checkbox" name="ms_sms_settings[enabled]" value="yes" <?php checked( $o['enabled'], 'yes' ); ?>> <?php esc_html_e( 'ارسال پیامک هنگام تأیید سفارش', 'mobile-shop-core' ); ?></label></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'سرویس‌دهنده', 'mobile-shop-core' ); ?></th>
						<td>
							<select name="ms_sms_settings[provider]">
								<option value="kavenegar" <?php selected( $o['provider'], 'kavenegar' ); ?>>کاوه‌نگار</option>
								<option value="smsir" <?php selected( $o['provider'], 'smsir' ); ?>>SMS.ir</option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'کلید API', 'mobile-shop-core' ); ?></th>
						<td><input type="password" class="regular-text" name="ms_sms_settings[api_key]" value="<?php echo esc_attr( $o['api_key'] ); ?>" autocomplete="new-password"> <p class="description"><?php esc_html_e( 'کلید از پنل سرویس‌دهنده. اگر خالی باشد، پیامک فقط در لاگ ثبت می‌شود (حالت آزمایشی).', 'mobile-shop-core' ); ?></p></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'شمارهٔ فرستنده', 'mobile-shop-core' ); ?></th>
						<td><input type="text" class="regular-text" name="ms_sms_settings[sender]" value="<?php echo esc_attr( $o['sender'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'متن پیام', 'mobile-shop-core' ); ?></th>
						<td><textarea class="large-text" rows="3" name="ms_sms_settings[text]"><?php echo esc_textarea( $o['text'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'متغیرها: %order_id% ، %name% ، %total%', 'mobile-shop-core' ); ?></p></td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
