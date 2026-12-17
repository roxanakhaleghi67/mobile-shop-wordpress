<?php
/**
 * صفحهٔ «تحویل و رسید» در پنل مدیریت: نتیجهٔ تحویل و مشخصات تحویل‌گیرنده، قابل چاپ.
 *
 * @package Mobile_Shop_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس تحویل و رسید.
 */
class MS_Delivery_Note {

	/**
	 * سازنده.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
	}

	/**
	 * ثبت زیرمنوی «تحویل و رسید» زیر «فروشگاه من».
	 */
	public function register_menu() {
		add_submenu_page(
			'ms-dashboard',
			__( 'تحویل و رسید', 'mobile-shop-core' ),
			__( 'تحویل و رسید', 'mobile-shop-core' ),
			'manage_woocommerce',
			'ms-delivery',
			array( $this, 'render_page' )
		);
	}

	/**
	 * نمایش صفحه: فهرست سفارش‌ها یا نسخهٔ چاپی یک سفارش.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'دسترسی مجاز نیست.', 'mobile-shop-core' ) );
		}

		$order_id = isset( $_GET['order'] ) ? absint( $_GET['order'] ) : 0;
		if ( $order_id && isset( $_GET['print'] ) ) {
			$this->render_print( $order_id );
			return;
		}

		$orders = wc_get_orders(
			array(
				'limit'   => 50,
				'orderby' => 'date',
				'order'   => 'DESC',
				'status'  => array( 'processing', 'completed', 'on-hold' ),
			)
		);

		echo '<div class="wrap"><h1>' . esc_html__( 'تحویل و رسید', 'mobile-shop-core' ) . '</h1>';
		echo '<p>' . esc_html__( 'برای هر سفارش، مشخصات تحویل‌گیرنده را ببینید و نسخهٔ قابل چاپ را برای ارائه به مراجع چاپ کنید.', 'mobile-shop-core' ) . '</p>';
		echo '<table class="widefat striped"><thead><tr>';
		echo '<th>' . esc_html__( 'شمارهٔ سفارش', 'mobile-shop-core' ) . '</th>';
		echo '<th>' . esc_html__( 'تاریخ', 'mobile-shop-core' ) . '</th>';
		echo '<th>' . esc_html__( 'تحویل‌گیرنده', 'mobile-shop-core' ) . '</th>';
		echo '<th>' . esc_html__( 'موبایل', 'mobile-shop-core' ) . '</th>';
		echo '<th>' . esc_html__( 'وضعیت', 'mobile-shop-core' ) . '</th>';
		echo '<th>' . esc_html__( 'مبلغ', 'mobile-shop-core' ) . '</th>';
		echo '<th>' . esc_html__( 'چاپ', 'mobile-shop-core' ) . '</th>';
		echo '</tr></thead><tbody>';

		foreach ( $orders as $order ) {
			$print_url = add_query_arg(
				array(
					'page'  => 'ms-delivery',
					'order' => $order->get_id(),
					'print' => 1,
				),
				admin_url( 'admin.php' )
			);
			echo '<tr>';
			echo '<td>#' . esc_html( $order->get_order_number() ) . '</td>';
			echo '<td>' . esc_html( wc_format_datetime( $order->get_date_created() ) ) . '</td>';
			echo '<td>' . esc_html( trim( $order->get_formatted_billing_full_name() ) ) . '</td>';
			echo '<td>' . esc_html( $order->get_billing_phone() ) . '</td>';
			echo '<td>' . esc_html( wc_get_order_status_name( $order->get_status() ) ) . '</td>';
			echo '<td>' . wp_kses_post( wc_price( $order->get_total() ) ) . '</td>';
			echo '<td><a class="button" target="_blank" href="' . esc_url( $print_url ) . '">' . esc_html__( 'چاپ رسید', 'mobile-shop-core' ) . '</a></td>';
			echo '</tr>';
		}

		echo '</tbody></table></div>';
	}

	/**
	 * نسخهٔ چاپی یک سفارش.
	 *
	 * @param int $order_id شناسهٔ سفارش.
	 */
	protected function render_print( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			wp_die( esc_html__( 'سفارش یافت نشد.', 'mobile-shop-core' ) );
		}
		$items = $order->get_items();
		?>
		<!DOCTYPE html>
		<html lang="fa" dir="rtl">
		<head>
			<meta charset="utf-8">
			<title><?php echo esc_html( sprintf( __( 'رسید تحویل سفارش %s', 'mobile-shop-core' ), $order->get_order_number() ) ); ?></title>
			<style>
				body { font-family: Tahoma, sans-serif; padding: 24px; color: #111; }
				h1 { font-size: 20px; }
				table { width: 100%; border-collapse: collapse; margin-top: 12px; }
				th, td { border: 1px solid #ccc; padding: 8px; text-align: right; }
				.meta { margin: 6px 0; }
				@media print { .no-print { display: none; } }
			</style>
		</head>
		<body>
			<div class="no-print" style="margin-bottom:12px;">
				<button onclick="window.print()"><?php esc_html_e( 'چاپ', 'mobile-shop-core' ); ?></button>
			</div>
			<h1><?php echo esc_html( get_bloginfo( 'name' ) ); ?> — <?php esc_html_e( 'رسید تحویل سفارش', 'mobile-shop-core' ); ?></h1>
			<div class="meta"><?php esc_html_e( 'شمارهٔ سفارش:', 'mobile-shop-core' ); ?> #<?php echo esc_html( $order->get_order_number() ); ?></div>
			<div class="meta"><?php esc_html_e( 'تاریخ:', 'mobile-shop-core' ); ?> <?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></div>
			<div class="meta"><?php esc_html_e( 'تحویل‌گیرنده:', 'mobile-shop-core' ); ?> <?php echo esc_html( trim( $order->get_formatted_billing_full_name() ) ); ?></div>
			<div class="meta"><?php esc_html_e( 'موبایل:', 'mobile-shop-core' ); ?> <?php echo esc_html( $order->get_billing_phone() ); ?></div>
			<div class="meta"><?php esc_html_e( 'نشانی:', 'mobile-shop-core' ); ?> <?php echo esc_html( $order->get_formatted_billing_address() ); ?></div>
			<table>
				<thead><tr><th><?php esc_html_e( 'کالا', 'mobile-shop-core' ); ?></th><th><?php esc_html_e( 'تعداد', 'mobile-shop-core' ); ?></th><th><?php esc_html_e( 'مبلغ', 'mobile-shop-core' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $items as $item ) : ?>
					<tr>
						<td><?php echo esc_html( $item->get_name() ); ?></td>
						<td><?php echo esc_html( $item->get_quantity() ); ?></td>
						<td><?php echo wp_kses_post( wc_price( $item->get_total() ) ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
				<tfoot>
					<tr><th colspan="2"><?php esc_html_e( 'مجموع', 'mobile-shop-core' ); ?></th><td><?php echo wp_kses_post( wc_price( $order->get_total() ) ); ?></td></tr>
				</tfoot>
			</table>
			<p class="meta"><?php esc_html_e( 'وضعیت تحویل:', 'mobile-shop-core' ); ?> <?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?></p>
			<p class="meta"><?php esc_html_e( 'امضا و مهر تحویل‌گیرنده:', 'mobile-shop-core' ); ?> ____________________</p>
		</body>
		</html>
		<?php
		exit;
	}
}
