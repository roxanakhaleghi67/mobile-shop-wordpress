<?php
/**
 * صفحهٔ اصلی فروشگاه: هیرو، دسته‌بندی‌ها، پرفروش‌ها، پیشنهاد ویژه، برندها.
 *
 * @package Mobile_Shop
 */

get_header();

$ms_brand    = ms_mod( 'ms_brand_name', get_bloginfo( 'name' ) );
$ms_hero_t   = ms_mod( 'ms_hero_title', __( 'لوازم جانبی موبایل، اورجینال و باضمانت', 'mobile-shop' ) );
$ms_hero_x   = ms_mod( 'ms_hero_text', __( 'شارژر، هندزفری، پاوربانک و همهٔ لوازم جانبی با ارسال سریع و پرداخت امن.', 'mobile-shop' ) );
$ms_hero_cta = ms_mod( 'ms_hero_cta', __( 'مشاهدهٔ فروشگاه', 'mobile-shop' ) );
$ms_shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
?>

<main id="ms-main" class="ms-main">

	<!-- بخش ۱: بنر هیرو -->
	<section class="ms-hero">
		<div class="ms-container ms-hero__inner">
			<div class="ms-hero__content">
				<span class="ms-hero__eyebrow"><?php echo esc_html( $ms_brand ); ?></span>
				<h1 class="ms-hero__title"><?php echo esc_html( $ms_hero_t ); ?></h1>
				<p class="ms-hero__text"><?php echo esc_html( $ms_hero_x ); ?></p>
				<div class="ms-hero__actions">
					<a class="ms-btn ms-btn--accent ms-btn--lg" href="<?php echo esc_url( $ms_shop_url ); ?>"><?php echo esc_html( $ms_hero_cta ); ?></a>
					<a class="ms-btn ms-btn--ghost ms-btn--lg" href="#ms-categories"><?php esc_html_e( 'دسته‌بندی‌ها', 'mobile-shop' ); ?></a>
				</div>
			</div>
			<div class="ms-hero__art" aria-hidden="true">
				<div class="ms-hero__phone">
					<span class="ms-hero__dot"></span>
					<span class="ms-hero__glow"></span>
				</div>
			</div>
		</div>
	</section>

	<!-- بخش ۲: دسته‌بندی‌ها -->
	<section class="ms-section ms-cats" id="ms-categories">
		<div class="ms-container">
			<header class="ms-section__head">
				<h2 class="ms-section__title"><?php esc_html_e( 'خرید بر اساس دسته‌بندی', 'mobile-shop' ); ?></h2>
				<a class="ms-section__more" href="<?php echo esc_url( $ms_shop_url ); ?>"><?php esc_html_e( 'همهٔ محصولات', 'mobile-shop' ); ?></a>
			</header>
			<div class="ms-cats__grid">
				<?php
				if ( function_exists( 'wc_get_product_terms' ) ) {
					$terms = get_terms(
						array(
							'taxonomy'   => 'product_cat',
							'hide_empty' => false,
							'number'     => 10,
						)
					);
					if ( ! is_wp_error( $terms ) ) {
						foreach ( $terms as $term ) {
							if ( 'uncategorized' === $term->slug ) {
								continue;
							}
							$thumb_id = get_term_meta( $term->term_id, 'thumbnail_id', true );
							$img      = $thumb_id ? wp_get_attachment_image( $thumb_id, 'mobile-shop-cat' ) : '<span class="ms-cats__placeholder">' . esc_html( function_exists( 'mb_substr' ) ? mb_substr( $term->name, 0, 1 ) : substr( $term->name, 0, 1 ) ) . '</span>';
							printf(
								'<a class="ms-cat" href="%1$s"><span class="ms-cat__img">%2$s</span><span class="ms-cat__name">%3$s</span><span class="ms-cat__count">%4$s</span></a>',
								esc_url( get_term_link( $term ) ),
								wp_kses_post( $img ),
								esc_html( $term->name ),
								esc_html( sprintf( _n( '%s کالا', '%s کالا', $term->count, 'mobile-shop' ), number_format_i18n( $term->count ) ) )
							);
						}
					}
				}
				?>
			</div>
		</div>
	</section>

	<!-- بخش ۳: پرفروش‌ها -->
	<?php
	$best = mobile_shop_get_products( 'best', 8 );
	if ( $best ) :
		?>
	<section class="ms-section ms-products">
		<div class="ms-container">
			<header class="ms-section__head">
				<h2 class="ms-section__title"><?php esc_html_e( 'پرفروش‌ترین‌ها', 'mobile-shop' ); ?></h2>
				<a class="ms-section__more" href="<?php echo esc_url( $ms_shop_url ); ?>"><?php esc_html_e( 'مشاهدهٔ همه', 'mobile-shop' ); ?></a>
			</header>
			<div class="ms-grid ms-grid--4">
				<?php foreach ( $best as $product ) : ?>
					<?php mobile_shop_product_card( $product ); ?>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<!-- بخش ۴: پیشنهاد ویژه -->
	<?php
	$sale = mobile_shop_get_products( 'sale', 4 );
	if ( $sale ) :
		?>
	<section class="ms-section ms-deal">
		<div class="ms-container">
			<div class="ms-deal__box">
				<div class="ms-deal__side">
					<h2 class="ms-deal__title"><?php esc_html_e( 'پیشنهاد ویژهٔ امروز', 'mobile-shop' ); ?></h2>
					<p class="ms-deal__text"><?php esc_html_e( 'تخفیف‌های محدود روی لوازم جانبی پرمصرف. تا پایان موجودی.', 'mobile-shop' ); ?></p>
					<a class="ms-btn ms-btn--accent" href="<?php echo esc_url( $ms_shop_url ); ?>"><?php esc_html_e( 'دیدن تخفیف‌ها', 'mobile-shop' ); ?></a>
				</div>
				<div class="ms-deal__grid ms-grid ms-grid--3">
					<?php foreach ( $sale as $product ) : ?>
						<?php mobile_shop_product_card( $product ); ?>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<!-- بخش ۵: برندها -->
	<section class="ms-section ms-brands">
		<div class="ms-container">
			<h2 class="ms-section__title ms-section__title--center"><?php esc_html_e( 'برندهایی که می‌توانید بخرید', 'mobile-shop' ); ?></h2>
			<div class="ms-brands__row">
				<?php
				$brands = array( 'Anker', 'Baseus', 'Xiaomi', 'Samsung', 'Apple', 'Joyroom', 'Remax', 'Green Lion' );
				foreach ( $brands as $brand ) {
					echo '<span class="ms-brand">' . esc_html( $brand ) . '</span>';
				}
				?>
			</div>
		</div>
	</section>

	<!-- بخش ۶: درباره/اعتماد -->
	<section class="ms-section ms-about">
		<div class="ms-container ms-about__grid">
			<div class="ms-about__col">
				<h2 class="ms-section__title"><?php esc_html_e( 'چرا از ما بخرید؟', 'mobile-shop' ); ?></h2>
				<ul class="ms-ticks">
					<li><?php esc_html_e( 'ضمانت اصالت و بازگشت کالا', 'mobile-shop' ); ?></li>
					<li><?php esc_html_e( 'ارسال سریع به سراسر کشور', 'mobile-shop' ); ?></li>
					<li><?php esc_html_e( 'پشتیبانی قبل و بعد از خرید', 'mobile-shop' ); ?></li>
					<li><?php esc_html_e( 'پرداخت امن از طریق درگاه بانکی', 'mobile-shop' ); ?></li>
				</ul>
			</div>
			<div class="ms-about__col ms-about__cta">
				<h3><?php esc_html_e( 'سؤالی دارید؟', 'mobile-shop' ); ?></h3>
				<p><?php esc_html_e( 'کارشناسان ما آمادهٔ راهنمایی شما هستند.', 'mobile-shop' ); ?></p>
				<a class="ms-btn ms-btn--primary" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>"><?php esc_html_e( 'تماس با ما', 'mobile-shop' ); ?></a>
			</div>
		</div>
	</section>

</main>

<?php
get_footer();
