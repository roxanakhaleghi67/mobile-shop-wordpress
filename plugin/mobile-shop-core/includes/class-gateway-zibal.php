<?php
/**
 * درگاه پرداخت زیبال (API نسخهٔ ۱) برای ووکامرس.
 *
 * مرچنت‌کد به‌صورت پیش‌فرض خالی است تا مدیر فروشگاه خودش آن را در پنل وارد کند.
 *
 * @package Mobile_Shop_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس درگاه زیبال.
 */
class MS_Gateway_Zibal extends WC_Payment_Gateway {

	/**
	 * حالت آزمایشی.
	 *
	 * @var bool
	 */
	public $sandbox;

	/**
	 * مرچنت‌کد.
	 *
	 * @var string
	 */
	public $merchant;

	/**
	 * سازنده.
	 */
	public function __construct() {
		$this->id                 = 'ms_zibal';
		$this->method_title       = __( 'زیبال (Mobile Shop)', 'mobile-shop-core' );
		$this->method_description = __( 'پرداخت امن از طریق درگاه زیبال. مرچنت‌کد را از پنل زیبال بگیرید و اینجا وارد کنید. تا وقتی مرچنت‌کد خالی است، درگاه در حالت آزمایشی کار می‌کند.', 'mobile-shop-core' );
		$this->has_fields         = false;
		$this->supports           = array( 'products' );

		$this->init_form_fields();
		$this->init_settings();

		$this->title    = $this->get_option( 'title' );
		$this->description = $this->get_option( 'description' );
		$this->merchant = trim( (string) $this->get_option( 'merchant' ) );
		$this->sandbox  = 'yes' === $this->get_option( 'sandbox', 'yes' ) || empty( $this->merchant );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		add_action( 'woocommerce_api_ms_zibal', array( $this, 'handle_callback' ) );
	}

	/**
	 * فیلدهای تنظیمات.
	 */
	public function init_form_fields() {
		$this->form_fields = array(
			'enabled'     => array(
				'title'   => __( 'فعال‌سازی', 'mobile-shop-core' ),
				'type'    => 'checkbox',
				'label'   => __( 'فعال کردن درگاه زیبال', 'mobile-shop-core' ),
				'default' => 'yes',
			),
			'title'       => array(
				'title'   => __( 'عنوان نمایشی', 'mobile-shop-core' ),
				'type'    => 'text',
				'default' => __( 'پرداخت اینترنتی (زیبال)', 'mobile-shop-core' ),
			),
			'description' => array(
				'title'   => __( 'توضیح برای مشتری', 'mobile-shop-core' ),
				'type'    => 'textarea',
				'default' => __( 'پرداخت امن از طریق درگاه بانکی زیبال.', 'mobile-shop-core' ),
			),
			'merchant'    => array(
				'title'       => __( 'مرچنت‌کد زیبال', 'mobile-shop-core' ),
				'type'        => 'text',
				'description' => __( 'کد مرچنت از پنل زیبال. تا وقتی خالی باشد، درگاه در حالت آزمایشی کار می‌کند.', 'mobile-shop-core' ),
				'default'     => '',
			),
			'sandbox'     => array(
				'title'   => __( 'حالت آزمایشی', 'mobile-shop-core' ),
				'type'    => 'checkbox',
				'label'   => __( 'بدون اتصال واقعی به بانک (تست سفارش)', 'mobile-shop-core' ),
				'default' => 'yes',
			),
		);
	}

	/**
	 * آدرس بازگشت.
	 *
	 * @return string
	 */
	public function callback_url() {
		return add_query_arg( 'wc-api', 'ms_zibal', home_url( '/' ) );
	}

	/**
	 * پردازش پرداخت.
	 *
	 * @param int $order_id شناسهٔ سفارش.
	 * @return array
	 */
	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			wc_add_notice( __( 'سفارش یافت نشد.', 'mobile-shop-core' ), 'error' );
			return array( 'result' => 'failure' );
		}

		if ( $this->sandbox ) {
			$order->add_order_note( __( 'پرداخت آزمایشی زیبال: بدون تراکنش واقعی.', 'mobile-shop-core' ) );
			$order->payment_complete( 'TEST-' . $order_id );
			WC()->cart->empty_cart();
			return array(
				'result'   => 'success',
				'redirect' => $this->get_return_url( $order ),
			);
		}

		$amount   = (int) round( $order->get_total() * 10 ); // تومان به ریال.
		$response = wp_remote_post(
			'https://gateway.zibal.ir/v1/request',
			array(
				'timeout' => 20,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode(
					array(
						'merchant'    => $this->merchant,
						'amount'      => $amount,
						'callbackUrl' => add_query_arg( 'order_id', $order_id, $this->callback_url() ),
						'orderId'     => (string) $order->get_order_number(),
						'mobile'      => $order->get_billing_phone(),
						'description' => sprintf( __( 'پرداخت سفارش شمارهٔ %s', 'mobile-shop-core' ), $order->get_order_number() ),
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			wc_add_notice( __( 'ارتباط با درگاه برقرار نشد. لطفاً دوباره تلاش کنید.', 'mobile-shop-core' ), 'error' );
			return array( 'result' => 'failure' );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! empty( $body['trackId'] ) && (int) $body['result'] === 100 ) {
			$order->update_meta_data( '_ms_zibal_track_id', sanitize_text_field( (string) $body['trackId'] ) );
			$order->save();
			return array(
				'result'   => 'success',
				'redirect' => 'https://gateway.zibal.ir/start/' . rawurlencode( (string) $body['trackId'] ),
			);
		}

		wc_add_notice( __( 'ایجاد تراکنش ناموفق بود. لطفاً دوباره تلاش کنید.', 'mobile-shop-core' ), 'error' );
		return array( 'result' => 'failure' );
	}

	/**
	 * بازگشت از درگاه و تأیید تراکنش.
	 */
	public function handle_callback() {
		$order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
		$track_id = isset( $_GET['trackId'] ) ? sanitize_text_field( wp_unslash( $_GET['trackId'] ) ) : '';
		$success  = isset( $_GET['success'] ) ? (int) $_GET['success'] : 0;
		$order    = wc_get_order( $order_id );

		if ( ! $order ) {
			wp_safe_redirect( wc_get_page_permalink( 'shop' ) );
			exit;
		}

		$stored = (string) $order->get_meta( '_ms_zibal_track_id' );
		if ( 1 !== $success || ! $track_id || '' === $stored || ! hash_equals( $stored, $track_id ) ) {
			$order->update_status( 'failed', __( 'پرداخت زیبال لغو شد یا بازگشت نامعتبر بود.', 'mobile-shop-core' ) );
			wc_add_notice( __( 'پرداخت ناموفق بود. در صورت کسر وجه، مبلغ بازگردانده می‌شود.', 'mobile-shop-core' ), 'error' );
			wp_safe_redirect( wc_get_checkout_url() );
			exit;
		}

		$response = wp_remote_post(
			'https://gateway.zibal.ir/v1/verify',
			array(
				'timeout' => 20,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode(
					array(
						'merchant' => $this->merchant,
						'trackId'  => $track_id,
					)
				),
			)
		);

		$body   = is_wp_error( $response ) ? array() : json_decode( wp_remote_retrieve_body( $response ), true );
		$result = isset( $body['result'] ) ? (int) $body['result'] : 0;

		if ( 100 === $result || 201 === $result ) {
			$ref = isset( $body['refNumber'] ) ? sanitize_text_field( (string) $body['refNumber'] ) : '';
			$order->add_order_note( sprintf( __( 'پرداخت زیبال تأیید شد. شمارهٔ پیگیری: %s', 'mobile-shop-core' ), $ref ) );
			$order->payment_complete( $track_id );
			WC()->cart->empty_cart();
			wp_safe_redirect( $this->get_return_url( $order ) );
			exit;
		}

		$order->update_status( 'failed', __( 'تأیید تراکنش زیبال ناموفق بود.', 'mobile-shop-core' ) );
		wc_add_notice( __( 'تأیید پرداخت ناموفق بود.', 'mobile-shop-core' ), 'error' );
		wp_safe_redirect( wc_get_checkout_url() );
		exit;
	}

	/**
	 * آیکون درگاه.
	 *
	 * @return string
	 */
	public function get_icon() {
		$icon = '<svg width="46" height="30" viewBox="0 0 46 30" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><rect width="46" height="30" rx="6" fill="#0b2545"/><text x="23" y="20" text-anchor="middle" font-size="11" fill="#f5a623" font-family="Tahoma">ZB</text></svg>';
		return apply_filters( 'woocommerce_gateway_icon', $icon, $this->id );
	}
}
