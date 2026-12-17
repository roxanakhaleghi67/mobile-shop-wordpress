<?php
/**
 * فیلدهای تسویه: اطلاعات فردی و شمارهٔ موبایل الزامی، کد ملی اختیاری.
 *
 * @package Mobile_Shop_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس تسویه.
 */
class MS_Checkout {

	/**
	 * سازنده.
	 */
	public function __construct() {
		add_filter( 'woocommerce_checkout_fields', array( $this, 'checkout_fields' ) );
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate' ), 10, 2 );
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'show_national_id' ) );
	}

	/**
	 * افزودن و الزامی‌کردن فیلدها.
	 *
	 * @param array $fields فیلدها.
	 * @return array
	 */
	public function checkout_fields( $fields ) {
		// شمارهٔ موبایل الزامی.
		if ( isset( $fields['billing']['billing_phone'] ) ) {
			$fields['billing']['billing_phone']['required'] = true;
			$fields['billing']['billing_phone']['label']    = __( 'شمارهٔ موبایل', 'mobile-shop-core' );
			$fields['billing']['billing_phone']['priority'] = 25;
		}

		// نام و نام خانوادگی الزامی.
		if ( isset( $fields['billing']['billing_first_name'] ) ) {
			$fields['billing']['billing_first_name']['required'] = true;
		}
		if ( isset( $fields['billing']['billing_last_name'] ) ) {
			$fields['billing']['billing_last_name']['required'] = true;
		}

		// کد ملی اختیاری (برای صدور فاکتور رسمی).
		$fields['billing']['billing_national_id'] = array(
			'type'        => 'text',
			'label'       => __( 'کد ملی (اختیاری)', 'mobile-shop-core' ),
			'required'    => false,
			'class'       => array( 'form-row-wide' ),
			'priority'    => 26,
			'placeholder' => __( 'برای فاکتور رسمی', 'mobile-shop-core' ),
		);

		return $fields;
	}

	/**
	 * اعتبارسنجی شمارهٔ موبایل ایرانی.
	 *
	 * @param array    $data   داده‌های ارسالی.
	 * @param WP_Error $errors خطاها.
	 */
	public function validate( $data, $errors ) {
		$phone = isset( $data['billing_phone'] ) ? preg_replace( '/[^0-9]/', '', $data['billing_phone'] ) : '';
		if ( $phone && ! preg_match( '/^09[0-9]{9}$/', $phone ) ) {
			$errors->add( 'billing_phone', __( 'شمارهٔ موبایل معتبر نیست. نمونهٔ درست: ۰۹۱۲۳۴۵۶۷۸۹', 'mobile-shop-core' ) );
		}
	}

	/**
	 * نمایش کد ملی در جزئیات سفارش پنل.
	 *
	 * @param WC_Order $order سفارش.
	 */
	public function show_national_id( $order ) {
		$nid = $order->get_meta( '_billing_national_id' );
		if ( $nid ) {
			echo '<p><strong>' . esc_html__( 'کد ملی:', 'mobile-shop-core' ) . '</strong> ' . esc_html( $nid ) . '</p>';
		}
	}
}
