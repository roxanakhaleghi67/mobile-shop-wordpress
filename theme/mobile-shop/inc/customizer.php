<?php
/**
 * تنظیمات سفارشی‌ساز (Customizer) برای برند و اطلاعات تماس.
 *
 * @package Mobile_Shop
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ثبت تنظیمات.
 *
 * @param WP_Customize_Manager $wp_customize مدیریت سفارشی‌ساز.
 */
function mobile_shop_customize_register( $wp_customize ) {
	$wp_customize->add_section(
		'mobile_shop_brand',
		array(
			'title'    => __( 'تنظیمات فروشگاه Mobile Shop', 'mobile-shop' ),
			'priority' => 30,
		)
	);

	$fields = array(
		'ms_brand_name'   => array(
			'default' => get_bloginfo( 'name' ),
			'label'   => __( 'نام برند (لوگوی متنی)', 'mobile-shop' ),
			'type'    => 'text',
		),
		'ms_primary_color' => array(
			'default' => '#0b2545',
			'label'   => __( 'رنگ اصلی (سرمه‌ای)', 'mobile-shop' ),
			'type'    => 'color',
		),
		'ms_accent_color'  => array(
			'default' => '#12b8a6',
			'label'   => __( 'رنگ تأکیدی (فیروزه‌ای)', 'mobile-shop' ),
			'type'    => 'color',
		),
		'ms_phone'        => array(
			'default' => '۰۲۱-۰۰۰۰۰۰۰۰',
			'label'   => __( 'تلفن پشتیبانی', 'mobile-shop' ),
			'type'    => 'text',
		),
		'ms_email'        => array(
			'default' => get_option( 'admin_email' ),
			'label'   => __( 'ایمیل فروشگاه', 'mobile-shop' ),
			'type'    => 'email',
		),
		'ms_address'      => array(
			'default' => __( 'تهران، خیابان نمونه', 'mobile-shop' ),
			'label'   => __( 'نشانی', 'mobile-shop' ),
			'type'    => 'text',
		),
		'ms_instagram'    => array(
			'default' => '',
			'label'   => __( 'اینستاگرام (آدرس کامل)', 'mobile-shop' ),
			'type'    => 'url',
		),
		'ms_telegram'     => array(
			'default' => '',
			'label'   => __( 'تلگرام (آدرس کامل)', 'mobile-shop' ),
			'type'    => 'url',
		),
		'ms_whatsapp'     => array(
			'default' => '',
			'label'   => __( 'واتساپ (شماره بین‌المللی مثل 98912...)', 'mobile-shop' ),
			'type'    => 'text',
		),
		'ms_hero_title'   => array(
			'default' => __( 'لوازم جانبی موبایل، اورجینال و باضمانت', 'mobile-shop' ),
			'label'   => __( 'عنوان بنر هیرو', 'mobile-shop' ),
			'type'    => 'text',
		),
		'ms_hero_text'    => array(
			'default' => __( 'شارژر، هندزفری، پاوربانک و همهٔ لوازم جانبی با ارسال سریع و پرداخت امن.', 'mobile-shop' ),
			'label'   => __( 'متن بنر هیرو', 'mobile-shop' ),
			'type'    => 'textarea',
		),
		'ms_hero_cta'     => array(
			'default' => __( 'مشاهدهٔ فروشگاه', 'mobile-shop' ),
			'label'   => __( 'متن دکمهٔ بنر', 'mobile-shop' ),
			'type'    => 'text',
		),
		'ms_announcement' => array(
			'default' => __( 'ارسال رایگان برای خرید بالای ۵۰۰ هزار تومان', 'mobile-shop' ),
			'label'   => __( 'متن نوار اعلان بالای سایت', 'mobile-shop' ),
			'type'    => 'text',
		),
	);

	foreach ( $fields as $key => $field ) {
		$wp_customize->add_setting(
			$key,
			array(
				'default'           => $field['default'],
				'sanitize_callback' => 'color' === $field['type'] ? 'sanitize_hex_color' : ( 'url' === $field['type'] ? 'esc_url_raw' : ( 'email' === $field['type'] ? 'sanitize_email' : 'wp_kses_post' ) ),
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			$key,
			array(
				'label'   => $field['label'],
				'section' => 'mobile_shop_brand',
				'type'    => $field['type'],
			)
		);
	}
}
add_action( 'customize_register', 'mobile_shop_customize_register' );

/**
 * چاپ متغیرهای رنگ به‌صورت inline برای اعمال روی سایت.
 */
function mobile_shop_output_brand_css() {
	$primary = get_theme_mod( 'ms_primary_color', '#0b2545' );
	$accent  = get_theme_mod( 'ms_accent_color', '#12b8a6' );
	printf(
		'<style id="mobile-shop-brand">:root{--ms-primary:%1$s;--ms-accent:%2$s;}</style>',
		esc_html( $primary ),
		esc_html( $accent )
	);
}
add_action( 'wp_head', 'mobile_shop_output_brand_css', 5 );

/**
 * دسترسی آسان به تنظیمات با پیش‌فرض.
 *
 * @param string $key     کلید.
 * @param mixed  $default پیش‌فرض.
 * @return mixed
 */
function ms_mod( $key, $default = '' ) {
	return get_theme_mod( $key, $default );
}
