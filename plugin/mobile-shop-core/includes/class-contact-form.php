<?php
/**
 * فرم تماس ساده و امن فروشگاه (شورت‌کد [ms_contact_form]).
 *
 * بدون وابستگی به افزونهٔ جانبی؛ سبک و مناسب PageSpeed.
 * پیام با wp_mail به ایمیل مدیر ارسال می‌شود و جایی ذخیره نمی‌شود.
 *
 * @package Mobile_Shop_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس فرم تماس.
 */
class MS_Core_Contact_Form {

	/**
	 * سازنده: ثبت شورت‌کد و پردازش ارسال.
	 */
	public function __construct() {
		add_shortcode( 'ms_contact_form', array( $this, 'render' ) );
		add_action( 'admin_post_ms_contact', array( $this, 'handle' ) );
		add_action( 'admin_post_nopriv_ms_contact', array( $this, 'handle' ) );
	}

	/**
	 * نمایش فرم (و پیام نتیجه در صورت وجود).
	 *
	 * @return string
	 */
	public function render() {
		$status = isset( $_GET['ms_contact'] ) ? sanitize_key( wp_unslash( $_GET['ms_contact'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$notice = '';
		if ( 'ok' === $status ) {
			$notice = '<div class="ms-notice ms-notice--ok">' . esc_html__( 'پیام شما ارسال شد. به‌زودی پاسخ می‌دهیم.', 'mobile-shop-core' ) . '</div>';
		} elseif ( 'err' === $status ) {
			$notice = '<div class="ms-notice ms-notice--err">' . esc_html__( 'ارسال پیام ناموفق بود؛ لطفاً همهٔ فیلدهای لازم را کامل کنید.', 'mobile-shop-core' ) . '</div>';
		}

		ob_start();
		echo $notice; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- رشتهٔ بالا خودش esc شده.
		?>
		<form class="ms-contact" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="ms_contact">
			<?php wp_nonce_field( 'ms_contact', 'ms_contact_nonce' ); ?>
			<p class="ms-contact__row">
				<label for="ms-cf-name"><?php esc_html_e( 'نام و نام خانوادگی', 'mobile-shop-core' ); ?></label>
				<input id="ms-cf-name" type="text" name="ms_name" required>
			</p>
			<p class="ms-contact__row">
				<label for="ms-cf-email"><?php esc_html_e( 'ایمیل', 'mobile-shop-core' ); ?></label>
				<input id="ms-cf-email" type="email" name="ms_email" required>
			</p>
			<p class="ms-contact__row">
				<label for="ms-cf-subject"><?php esc_html_e( 'موضوع', 'mobile-shop-core' ); ?></label>
				<input id="ms-cf-subject" type="text" name="ms_subject">
			</p>
			<p class="ms-contact__row">
				<label for="ms-cf-message"><?php esc_html_e( 'پیام', 'mobile-shop-core' ); ?></label>
				<textarea id="ms-cf-message" name="ms_message" rows="5" required></textarea>
			</p>
			<p class="ms-contact__hp" aria-hidden="true">
				<label>وب‌سایت<input type="text" name="ms_website" tabindex="-1" autocomplete="off"></label>
			</p>
			<p><button type="submit" class="ms-btn ms-btn--primary"><?php esc_html_e( 'ارسال پیام', 'mobile-shop-core' ); ?></button></p>
		</form>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * پردازش ارسال فرم (nonce، تلهٔ ربات، پاک‌سازی و ایمیل).
	 */
	public function handle() {
		$nonce = isset( $_POST['ms_contact_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['ms_contact_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ms_contact' ) ) {
			$this->redirect( false );
		}

		// تلهٔ ربات: این فیلد باید خالی بماند.
		if ( ! empty( $_POST['ms_website'] ) ) {
			$this->redirect( true );
		}

		$name    = isset( $_POST['ms_name'] ) ? sanitize_text_field( wp_unslash( $_POST['ms_name'] ) ) : '';
		$email   = isset( $_POST['ms_email'] ) ? sanitize_email( wp_unslash( $_POST['ms_email'] ) ) : '';
		$subject = isset( $_POST['ms_subject'] ) ? sanitize_text_field( wp_unslash( $_POST['ms_subject'] ) ) : '';
		$message = isset( $_POST['ms_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ms_message'] ) ) : '';

		$ok = false;
		if ( '' !== $name && is_email( $email ) && '' !== $message ) {
			$to      = get_option( 'admin_email' );
			$subject = '' !== $subject ? $subject : sprintf( __( 'پیام تازه از فرم تماس — %s', 'mobile-shop-core' ), $name );
			$body    = sprintf( "نام: %s\nایمیل: %s\n\n%s", $name, $email, $message );
			$headers = array( 'Reply-To: ' . $name . ' <' . $email . '>' );
			$ok      = (bool) wp_mail( $to, $subject, $body, $headers );
		}

		$this->redirect( $ok );
	}

	/**
	 * بازگشت به صفحهٔ تماس با پیام نتیجه.
	 *
	 * @param bool $ok موفقیت‌آمیز بودن.
	 */
	private function redirect( $ok ) {
		$ref = wp_get_referer();
		if ( ! $ref ) {
			$ref = home_url( '/' );
		}
		wp_safe_redirect( add_query_arg( 'ms_contact', $ok ? 'ok' : 'err', $ref ) );
		exit;
	}
}
