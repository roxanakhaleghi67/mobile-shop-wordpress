<?php
/**
 * دادهٔ نمونهٔ فروشگاه موبایل‌شاپ — اجرا با:
 *   wp eval-file demo/seed.php --allow-root
 *
 * این فایل در بستر وردپرس اجرا می‌شود و از توابع ووکامرس استفاده می‌کند.
 * اگر افزونهٔ «Mobile Shop Core» فعال باشد، از همان منطق استفاده می‌کند تا داده تکرار نشود.
 *
 * @package MobileShop
 */

if ( ! defined( 'ABSPATH' ) ) {
	if ( PHP_SAPI === 'cli' ) {
		echo "این فایل باید با «wp eval-file» اجرا شود.\n";
	}
	return;
}

if ( ! function_exists( 'wc_get_products' ) ) {
	echo "ووکامرس فعال نیست؛ ابتدا ووکامرس را نصب و فعال کنید.\n";
	return;
}

if ( class_exists( 'MS_Core_Demo_Importer' ) ) {
	// مسیر اصلی: افزونهٔ اختصاصی منطق کامل درون‌ریزی را دارد.
	MS_Core_Demo_Importer::seed();
	echo "دادهٔ نمونه با استفاده از Mobile Shop Core ساخته شد.\n";
	return;
}

/*
 * مسیر جایگزین: اگر افزونه فعال نبود، دادهٔ نمونهٔ پایه ساخته می‌شود
 * تا سایت در هر شرایطی خالی نماند.
 */

$cats = array(
	'شارژر'         => array( 'شارژر دیواری سریع ۳۰ وات', 'شارژر دیواری ۶۵ وات GaN', 'شارژر ماشین دو پورت' ),
	'کابل'          => array( 'کابل تایپ‌سی به تایپ‌سی', 'کابل لایتنینگ بافته‌شده', 'کابل سه‌کاره' ),
	'هندزفری'       => array( 'هندزفری بلوتوثی', 'هدفون آورایر', 'هندزفری سیمی' ),
	'پاوربانک'      => array( 'پاوربانک ۱۰۰۰۰', 'پاوربانک ۲۰۰۰۰ فست', 'پاوربانک مگ‌سیف' ),
	'قاب و کاور'    => array( 'قاب شفاف ضدضربه', 'کاور مگ‌سیف', 'قاب چرمی' ),
	'هولدر'         => array( 'هولدر مغناطیسی', 'هولدر پایهٔ میز', 'هولدر دوچرخه' ),
	'محافظ صفحه'    => array( 'گلس حریم خصوصی', 'محافظ شیشه‌ای', 'گلس نانو' ),
	'ساعت و مچ‌بند' => array( 'ساعت هوشمند سری ۹', 'مچ‌بند ورزشی', 'بند فلزی' ),
	'لوازم گیمینگ'  => array( 'دستهٔ بازی بلوتوثی', 'پایهٔ خنک‌کننده', 'مبدل هدفون' ),
);

foreach ( $cats as $cat_name => $items ) {
	$term = term_exists( $cat_name, 'product_cat' );
	if ( ! $term ) {
		$term = wp_insert_term( $cat_name, 'product_cat' );
	}
	$term_id = is_array( $term ) ? (int) $term['term_id'] : (int) $term;

	foreach ( $items as $i => $title ) {
		$price = 90000 + ( $i * 220000 );
		$product = new WC_Product_Simple();
		$product->set_name( $title );
		$product->set_status( 'publish' );
		$product->set_regular_price( (string) $price );
		$product->set_category_ids( array( $term_id ) );
		$product->set_description( sprintf( 'محصول «%s» از دستهٔ %s با کیفیت مناسب و ضمانت فروشگاه.', $title, $cat_name ) );
		$product->set_manage_stock( true );
		$product->set_stock_quantity( wp_rand( 3, 40 ) );
		$product_id = $product->save();
		update_post_meta( $product_id, '_ms_demo', 'yes' );
		update_post_meta( $product_id, 'total_sales', wp_rand( 5, 150 ) );
	}
}

echo "دادهٔ نمونهٔ پایه ساخته شد (افزونهٔ Mobile Shop Core فعال نبود).\n";
