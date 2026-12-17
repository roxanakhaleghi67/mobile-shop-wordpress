<?php
/**
 * درگاه پرداخت از موجودی کیف پول.
 *
 * @package Mobile_Shop_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس درگاه کیف پول.
 */
class MS_Gateway_Wallet extends WC_Payment_Gateway {

	/**
	 * سازنده.
	 */
	public function __construct() {
		$this->id                 = 'ms_wallet';
		$this->method_title       = __( 'کیف پول (Mobile Shop)', 'mobile-shop-core' );
		$this->method_description = __( 'پرداخت مستقیم از موجودی کیف پول کاربر. اگر موجودی کافی نباشد، سفارش پرداخت نمی‌شود.', 'mobile-shop-core' );
		$this->has_fields         = false;
		$this->supports           = array( 'products' );

		$this->init_form_fields();
		$this->init_settings();

		$this->title       = $this->get_option( 'title' );
		$this->description = $this->get_option( 'description' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	/**
	 * فیلدهای تنظیمات.
	 */
	public function init_form_fields() {
		$this->form_fields = array(
			'enabled'     => array(
				'title'   => __( 'فعال‌سازی', 'mobile-shop-core' ),
				'type'    => 'checkbox',
				'label'   => __( 'فعال کردن پرداخت با کیف پول', 'mobile-shop-core' ),
				'default' => 'yes',
			),
			'title'       => array(
				'title'   => __( 'عنوان نمایشی', 'mobile-shop-core' ),
				'type'    => 'text',
				'default' => __( 'پرداخت از کیف پول', 'mobile-shop-core' ),
			),
			'description' => array(
				'title'   => __( 'توضیح برای مشتری', 'mobile-shop-core' ),
				'type'    => 'textarea',
				'default' => __( 'مبلغ سفارش از موجودی کیف پول شما کسر می‌شود.', 'mobile-shop-core' ),
			),
		);
	}

	/**
	 * فقط وقتی کاربر وارد شده و کیف پول فعال است نمایش داده شود.
	 *
	 * @return bool
	 */
	public function is_available() {
		if ( ! is_user_logged_in() ) {
			return false;
		}
		return parent::is_available();
	}

	/**
	 * پردازش پرداخت از کیف پول.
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

		$total   = (float) $order->get_total();
		$balance = MS_Wallet::balance( $order->get_user_id() );

		if ( $balance < $total ) {
			wc_add_notice( __( 'موجودی کیف پول کافی نیست. لطفاً کیف پول را شارژ کنید یا از درگاه بانکی پرداخت کنید.', 'mobile-shop-core' ), 'error' );
			return array( 'result' => 'failure' );
		}

		MS_Wallet::adjust( $order->get_user_id(), -$total );
		$order->add_order_note( sprintf( __( 'پرداخت از کیف پول انجام شد. مبلغ %s تومان کسر شد.', 'mobile-shop-core' ), number_format_i18n( $total ) ) );
		$order->payment_complete( 'WALLET-' . $order_id );
		WC()->cart->empty_cart();

		return array(
			'result'   => 'success',
			'redirect' => $this->get_return_url( $order ),
		);
	}
}
