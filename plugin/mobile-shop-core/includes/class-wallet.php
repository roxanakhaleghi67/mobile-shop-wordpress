<?php
/**
 * کیف پول کاربر: شارژ حساب و پرداخت از موجودی.
 *
 * کاربر می‌تواند کیف پول را (حتی با چند کارت، در چند مرحله) شارژ کند و هنگام خرید
 * هم از موجودی کیف پول پرداخت کند و هم از درگاه زیبال.
 *
 * @package Mobile_Shop_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس کیف پول.
 */
class MS_Wallet {

	const META_BALANCE = '_ms_wallet_balance';
	const META_TOPUP   = '_ms_wallet_topup';
	const META_USER    = '_ms_wallet_user';
	const META_CREDITED = '_ms_wallet_credited';

	/**
	 * سازنده.
	 */
	public function __construct() {
		add_shortcode( 'ms_wallet', array( $this, 'render_wallet' ) );
		add_action( 'admin_post_ms_wallet_topup', array( $this, 'handle_topup' ) );
		add_action( 'woocommerce_order_status_processing', array( $this, 'credit_on_paid' ) );
		add_action( 'woocommerce_order_status_completed', array( $this, 'credit_on_paid' ) );
		add_action( 'show_user_profile', array( $this, 'user_balance_field' ) );
		add_action( 'edit_user_profile', array( $this, 'user_balance_field' ) );
		add_action( 'personal_options_update', array( $this, 'save_user_balance' ) );
		add_action( 'edit_user_profile_update', array( $this, 'save_user_balance' ) );
	}

	/**
	 * موجودی کیف پول کاربر.
	 *
	 * @param int $user_id شناسهٔ کاربر.
	 * @return float
	 */
	public static function balance( $user_id = 0 ) {
		$user_id = $user_id ? $user_id : get_current_user_id();
		return (float) get_user_meta( $user_id, self::META_BALANCE, true );
	}

	/**
	 * تغییر موجودی (مثبت = افزایش، منفی = کاهش).
	 *
	 * @param int   $user_id شناسهٔ کاربر.
	 * @param float $amount  مبلغ.
	 * @return float موجودی جدید.
	 */
	public static function adjust( $user_id, $amount ) {
		$new = self::balance( $user_id ) + (float) $amount;
		if ( $new < 0 ) {
			$new = 0;
		}
		update_user_meta( $user_id, self::META_BALANCE, $new );
		return $new;
	}

	/**
	 * نمایش کیف پول با فرم شارژ (شورت‌کد [ms_wallet]).
	 *
	 * @return string
	 */
	public function render_wallet() {
		if ( ! is_user_logged_in() ) {
			return '<p>' . esc_html__( 'برای استفاده از کیف پول ابتدا وارد حساب خود شوید.', 'mobile-shop-core' ) . '</p>';
		}
		$balance = self::balance();
		$notice  = isset( $_GET['ms_wallet'] ) ? sanitize_text_field( wp_unslash( $_GET['ms_wallet'] ) ) : '';
		ob_start();
		?>
		<div class="ms-wallet">
			<div class="ms-wallet__balance">
				<span><?php esc_html_e( 'موجودی کیف پول شما:', 'mobile-shop-core' ); ?></span>
				<strong><?php echo esc_html( number_format_i18n( $balance ) ); ?> <?php esc_html_e( 'تومان', 'mobile-shop-core' ); ?></strong>
			</div>
			<?php if ( 'ok' === $notice ) : ?>
				<p class="ms-wallet__ok"><?php esc_html_e( 'کیف پول با موفقیت شارژ شد.', 'mobile-shop-core' ); ?></p>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ms-wallet__form">
				<input type="hidden" name="action" value="ms_wallet_topup">
				<?php wp_nonce_field( 'ms_wallet_topup' ); ?>
				<label for="ms-wallet-amount"><?php esc_html_e( 'مبلغ شارژ (تومان)', 'mobile-shop-core' ); ?></label>
				<input id="ms-wallet-amount" type="number" name="amount" min="1000" step="1000" value="100000" required>
				<button type="submit" class="button"><?php esc_html_e( 'شارژ کیف پول', 'mobile-shop-core' ); ?></button>
			</form>
			<p class="ms-wallet__hint"><?php esc_html_e( 'می‌توانید در چند مرحله و با چند کارت بانکی، کیف پول را شارژ کنید. هنگام تسویه، گزینهٔ «پرداخت از کیف پول» را انتخاب کنید.', 'mobile-shop-core' ); ?></p>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * ساخت سفارش شارژ و هدایت به پرداخت.
	 */
	public function handle_topup() {
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url() );
			exit;
		}
		check_admin_referer( 'ms_wallet_topup' );

		$amount = isset( $_POST['amount'] ) ? (float) preg_replace( '/[^0-9.]/', '', wp_unslash( $_POST['amount'] ) ) : 0;
		if ( $amount < 1000 ) {
			wp_safe_redirect( add_query_arg( 'ms_wallet', 'low', wp_get_referer() ) );
			exit;
		}

		$order = wc_create_order( array( 'customer_id' => get_current_user_id() ) );
		if ( is_wp_error( $order ) ) {
			wp_safe_redirect( add_query_arg( 'ms_wallet', 'error', wp_get_referer() ) );
			exit;
		}

		$fee = new WC_Order_Item_Fee();
		$fee->set_name( __( 'شارژ کیف پول', 'mobile-shop-core' ) );
		$fee->set_amount( $amount );
		$fee->set_total( $amount );
		$order->add_item( $fee );
		$order->set_created_via( 'ms-wallet' );
		$order->update_meta_data( self::META_TOPUP, $amount );
		$order->update_meta_data( self::META_USER, get_current_user_id() );
		$order->calculate_totals();
		$order->save();

		wp_safe_redirect( $order->get_checkout_payment_url() );
		exit;
	}

	/**
	 * شارژ کیف پول پس از پرداخت موفق سفارش.
	 *
	 * @param int $order_id شناسهٔ سفارش.
	 */
	public function credit_on_paid( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		$topup = (float) $order->get_meta( self::META_TOPUP );
		if ( $topup <= 0 || $order->get_meta( self::META_CREDITED ) ) {
			return;
		}
		$user_id = (int) $order->get_meta( self::META_USER );
		if ( ! $user_id ) {
			return;
		}
		self::adjust( $user_id, $topup );
		$order->update_meta_data( self::META_CREDITED, 'yes' );
		$order->add_order_note( sprintf( __( 'کیف پول کاربر به مبلغ %s تومان شارژ شد.', 'mobile-shop-core' ), number_format_i18n( $topup ) ) );
		$order->save();
	}

	/**
	 * نمایش موجودی در پروفایل کاربر (برای مدیر).
	 *
	 * @param WP_User $user کاربر.
	 */
	public function user_balance_field( $user ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		?>
		<h2><?php esc_html_e( 'کیف پول', 'mobile-shop-core' ); ?></h2>
		<table class="form-table">
			<tr>
				<th><label for="ms-wallet-balance"><?php esc_html_e( 'موجودی کیف پول (تومان)', 'mobile-shop-core' ); ?></label></th>
				<td>
					<input type="number" name="ms_wallet_balance" id="ms-wallet-balance" value="<?php echo esc_attr( self::balance( $user->ID ) ); ?>" class="regular-text">
					<p class="description"><?php esc_html_e( 'می‌توانید موجودی را دستی اصلاح کنید.', 'mobile-shop-core' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * ذخیرهٔ موجودی از پروفایل.
	 *
	 * @param int $user_id شناسهٔ کاربر.
	 */
	public function save_user_balance( $user_id ) {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! isset( $_POST['ms_wallet_balance'] ) ) {
			return;
		}
		update_user_meta( $user_id, self::META_BALANCE, (float) preg_replace( '/[^0-9.\-]/', '', wp_unslash( $_POST['ms_wallet_balance'] ) ) );
	}
}
