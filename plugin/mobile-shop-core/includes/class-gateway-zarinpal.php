<?php
/**
 * درگاه پرداخت زرین‌پال (نسخهٔ ۴ API) برای ووکامرس.
 *
 * @package Mobile_Shop_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس درگاه زرین‌پال.
 */
class MS_Gateway_Zarinpal extends WC_Payment_Gateway {

	/**
	 * حالت آزمایشی.
	 *
	 * @var string
	 */
	public $sandbox;

	/**
	 * مرچنت‌کد.
	 *
	 * @var string
	 */
	public $merchant_id;

	/**
	 * سازنده.
	 */
	public function __construct() {
		$this->id                 = 'ms_zarinpal';
		$this->method_title       = __( 'زرین‌پال (Mobile Shop)', 'mobile-shop-core' );
		$this->method_description = __( 'پرداخت امن از طریق درگاه زرین‌پال. در حالت آزمایشی بدون کسر وجه، سفارش تکمیل می‌شود.', 'mobile-shop-core' );
		$this->has_fields         = false;
		$this->supports           = array( 'products' );

		$this->init_form_fields();
		$this->init_settings();

		$this->title       = $this->get_option( 'title' );
		$this->description = $this->get_option( 'description' );
		$this->merchant_id = trim( (string) $this->get_option( 'merchant_id' ) );
		$this->sandbox     = 'yes' === $this->get_option( 'sandbox', 'yes' ) || empty( $this->merchant_id );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		add_action( 'woocommerce_api_ms_zarinpal', array( $this, 'handle_callback' ) );
	}

	/**
	 * فیلدهای تنظیمات.
	 */
	public function init_form_fields() {
		$this->form_fields = array(
			'enabled'     => array(
				'title'   => __( 'فعال‌سازی', 'mobile-shop-core' ),
				'type'    => 'checkbox',
				'label'   => __( 'فعال کردن درگاه زرین‌پال', 'mobile-shop-core' ),
				'default' => 'yes',
			),
			'title'       => array(
				'title'       => __( 'عنوان نمایشی', 'mobile-shop-core' ),
				'type'        => 'text',
				'default'     => __( 'پرداخت اینترنتی (زرین‌پال)', 'mobile-shop-core' ),
				'desc_tip'    => true,
			),
			'description' => array(
				'title'   => __( 'توضیح برای مشتری', 'mobile-shop-core' ),
				'type'    => 'textarea',
				'default' => __( 'پرداخت امن از طریق درگاه بانکی زرین‌پال.', 'mobile-shop-core' ),
			),
			'merchant_id' => array(
				'title'       => __( 'مرچنت‌کد زرین‌پال', 'mobile-shop-core' ),
				'type'        => 'text',
				'description' => __( 'کد ۳۶ کاراکتری از پنل زرین‌پال. اگر خالی باشد، درگاه در حالت آزمایشی کار می‌کند.', 'mobile-shop-core' ),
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
		return add_query_arg( 'wc-api', 'ms_zarinpal', home_url( '/' ) );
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

		// حالت آزمایشی: بدون تماس با درگاه، سفارش تأیید می‌شود.
		if ( $this->sandbox ) {
			$order->add_order_note( __( 'پرداخت آزمایشی زرین‌پال: بدون تراکنش واقعی.', 'mobile-shop-core' ) );
			$order->payment_complete( 'TEST-' . $order_id );
			WC()->cart->empty_cart();
			return array(
				'result'   => 'success',
				'redirect' => $this->get_return_url( $order ),
			);
		}

		$amount = (int) round( $order->get_total() * 10 ); // تومان به ریال.
		$response = wp_remote_post(
			'https://payment.zarinpal.com/pg/v4/payment/request.json',
			array(
				'timeout' => 20,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode(
					array(
						'merchant_id'  => $this->merchant_id,
						'amount'       => $amount,
						'callback_url' => add_query_arg( 'order_id', $order_id, $this->callback_url() ),
						'description'  => sprintf( __( 'پرداخت سفارش شمارهٔ %s', 'mobile-shop-core' ), $order->get_order_number() ),
						'metadata'     => array(
							'email'  => $order->get_billing_email(),
							'mobile' => $order->get_billing_phone(),
						),
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			wc_add_notice( __( 'ارتباط با درگاه برقرار نشد. لطفاً دوباره تلاش کنید.', 'mobile-shop-core' ), 'error' );
			return array( 'result' => 'failure' );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! empty( $body['data']['authority'] ) && (int) $body['data']['code'] === 100 ) {
			$order->update_meta_data( '_ms_zarinpal_authority', sanitize_text_field( $body['data']['authority'] ) );
			$order->save();
			return array(
				'result'   => 'success',
				'redirect' => 'https://payment.zarinpal.com/pg/StartPay/' . rawurlencode( $body['data']['authority'] ),
			);
		}

		wc_add_notice( __( 'ایجاد تراکنش ناموفق بود. لطفاً دوباره تلاش کنید.', 'mobile-shop-core' ), 'error' );
		return array( 'result' => 'failure' );
	}

	/**
	 * بازگشت از درگاه و تأیید تراکنش.
	 */
	public function handle_callback() {
		$order_id  = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
		$authority = isset( $_GET['Authority'] ) ? sanitize_text_field( wp_unslash( $_GET['Authority'] ) ) : '';
		$status    = isset( $_GET['Status'] ) ? sanitize_text_field( wp_unslash( $_GET['Status'] ) ) : '';
		$order     = wc_get_order( $order_id );

		if ( ! $order) {
			wp_safe_redirect( wc_get_page_permalink( 'shop' ) );
			exit;
		}

		if ( 'OK' !== $status || ! $authority ) {
			$order->update_status( 'failed', __( 'پرداخت از سوی کاربر لغو شد یا ناموفق بود.', 'mobile-shop-core' ) );
			wc_add_notice( __( 'پرداخت ناموفق بود. در صورت کسر وجه، مبلغ بازگردانده می‌شود.', 'mobile-shop-core' ), 'error' );
			wp_safe_redirect( wc_get_checkout_url() );
			exit;
		}

		// بررسی اصالت بازگشت: Authority برگشتی باید همان Authority ذخیره‌شدهٔ همین سفارش باشد.
		$stored_authority = (string) $order->get_meta( '_ms_zarinpal_authority' );
		if ( '' === $stored_authority || ! hash_equals( $stored_authority, $authority ) ) {
			$order->update_status( 'failed', __( 'بازگشت نامعتبر از درگاه: کد رهگیری پرداخت با سفارش مطابقت ندارد.', 'mobile-shop-core' ) );
			wc_add_notice( __( 'پرداخت تأیید نشد. اگر مبلغی کسر شده، بازگردانده می‌شود.', 'mobile-shop-core' ), 'error' );
			wp_safe_redirect( wc_get_checkout_url() );
			exit;
		}

		$amount   = (int) round( $order->get_total() * 10 );
		$response = wp_remote_post(
			'https://payment.zarinpal.com/pg/v4/payment/verify.json',
			array(
				'timeout' => 20,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode(
					array(
						'merchant_id' => $this->merchant_id,
						'amount'      => $amount,
						'authority'   => $authority,
					)
				),
			)
		);

		$body = is_wp_error( $response ) ? array() : json_decode( wp_remote_retrieve_body( $response ), true );
		$code = isset( $body['data']['code'] ) ? (int) $body['data']['code'] : 0;

		if ( 100 === $code || 101 === $code ) {
			$ref = isset( $body['data']['ref_id'] ) ? sanitize_text_field( $body['data']['ref_id'] ) : '';
			$order->add_order_note( sprintf( __( 'پرداخت زرین‌پال تأیید شد. شمارهٔ پیگیری: %s', 'mobile-shop-core' ), $ref ) );
			$order->payment_complete( $authority );
			WC()->cart->empty_cart();
			wp_safe_redirect( $this->get_return_url( $order ) );
			exit;
		}

		$order->update_status( 'failed', __( 'تأیید تراکنش ناموفق بود.', 'mobile-shop-core' ) );
		wc_add_notice( __( 'تأیید پرداخت ناموفق بود.', 'mobile-shop-core' ), 'error' );
		wp_safe_redirect( wc_get_checkout_url() );
		exit;
	}

	/**
	 * آیکون درگاه در صفحهٔ تسویه (SVG سبک).
	 *
	 * @return string
	 */
	public function get_icon() {
		$icon = '<svg width="46" height="30" viewBox="0 0 46 30" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><rect width="46" height="30" rx="6" fill="#0b2545"/><text x="23" y="20" text-anchor="middle" font-size="11" fill="#12b8a6" font-family="Tahoma">ZP</text></svg>';
		return apply_filters( 'woocommerce_gateway_icon', $icon, $this->id );
	}
}
