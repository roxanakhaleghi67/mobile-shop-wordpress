<?php
/**
 * سئوی قوی: متا، OpenGraph، Schema محصول/سازمان/مسیر راهنما، نقشهٔ سایت و robots.
 *
 * @package Mobile_Shop_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * کلاس سئو.
 */
class MS_Core_SEO {

	/**
	 * سازنده.
	 */
	public function __construct() {
		add_action( 'wp_head', array( $this, 'meta_tags' ), 2 );
		add_action( 'wp_head', array( $this, 'canonical' ), 3 );
		add_action( 'wp_head', array( $this, 'product_schema' ), 20 );
		add_action( 'wp_head', array( $this, 'organization_schema' ), 21 );
		add_action( 'wp_head', array( $this, 'breadcrumb_schema' ), 22 );
		add_filter( 'robots_txt', array( $this, 'robots_txt' ), 10, 2 );
		add_action( 'init', array( $this, 'sitemap_rewrite' ) );
		add_filter( 'query_vars', array( $this, 'query_vars' ) );
		add_action( 'template_redirect', array( $this, 'render_sitemap' ) );
	}

	/**
	 * آدرس فعلی صفحه.
	 *
	 * @return string
	 */
	protected function current_url() {
		global $wp;
		return home_url( add_query_arg( array(), $wp->request ) );
	}

	/**
	 * متا تگ‌های پایه و OpenGraph.
	 */
	public function meta_tags() {
		$desc = get_bloginfo( 'description' );

		if ( is_singular() ) {
			global $post;
			$excerpt = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_strip_all_tags( $post->post_content );
			$excerpt = trim( $excerpt );
			$desc    = function_exists( 'mb_substr' ) ? mb_substr( $excerpt, 0, 160 ) : substr( $excerpt, 0, 160 );
		} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
			$desc = __( 'خرید آنلاین لوازم جانبی موبایل با ضمانت و ارسال سریع.', 'mobile-shop-core' );
		}

		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
		echo '<meta name="robots" content="index, follow, max-image-preview:large">' . "\n";
		echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . "\n";
		echo '<meta property="og:type" content="' . ( is_singular() ? 'article' : 'website' ) . '">' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( wp_get_document_title() ) . '">' . "\n";
		echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
		echo '<meta property="og:url" content="' . esc_url( $this->current_url() ) . '">' . "\n";
		echo '<meta property="og:locale" content="fa_IR">' . "\n";
		if ( is_singular() && has_post_thumbnail() ) {
			echo '<meta property="og:image" content="' . esc_url( get_the_post_thumbnail_url( null, 'large' ) ) . '">' . "\n";
		}
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	}

	/**
	 * لینک canonical برای جلوگیری از محتوای تکراری.
	 */
	public function canonical() {
		if ( is_singular() ) {
			echo '<link rel="canonical" href="' . esc_url( get_permalink() ) . '">' . "\n";
		} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
			echo '<link rel="canonical" href="' . esc_url( get_permalink( wc_get_page_id( 'shop' ) ) ) . '">' . "\n";
		}
	}

	/**
	 * Schema محصول (JSON-LD) برای گوگل.
	 */
	public function product_schema() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		// در wp_head هنوز حلقه اجرا نشده، پس محصول را از صفحهٔ جاری می‌گیریم.
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( get_queried_object_id() ) : null;
		if ( ! $product ) {
			return;
		}

		$schema = array(
			'@context'    => 'https://schema.org/',
			'@type'       => 'Product',
			'name'        => $product->get_name(),
			'description' => wp_strip_all_tags( $product->get_short_description() ? $product->get_short_description() : $product->get_description() ),
			'sku'         => $product->get_sku(),
			'brand'       => array(
				'@type' => 'Brand',
				'name'  => get_bloginfo( 'name' ),
			),
		);

		$image = wp_get_attachment_image_url( $product->get_image_id(), 'large' );
		if ( $image ) {
			$schema['image'] = $image;
		}

		if ( $product->get_average_rating() > 0 ) {
			$schema['aggregateRating'] = array(
				'@type'       => 'AggregateRating',
				'ratingValue' => $product->get_average_rating(),
				'reviewCount' => $product->get_review_count(),
			);
		}

		if ( $product->is_in_stock() ) {
			$schema['offers'] = array(
				'@type'         => 'Offer',
				'price'         => $product->get_price(),
				'priceCurrency' => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'IRR',
				'availability'  => 'https://schema.org/InStock',
				'url'           => get_permalink( $product->get_id() ),
			);
		}

		echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
	}

	/**
	 * Schema سازمان و وب‌سایت (با جست‌وجوی داخلی).
	 */
	public function organization_schema() {
		if ( ! is_front_page() ) {
			return;
		}
		$schema = array(
			'@context' => 'https://schema.org/',
			'@graph'   => array(
				array(
					'@type' => 'Organization',
					'name'  => get_bloginfo( 'name' ),
					'url'   => home_url( '/' ),
				),
				array(
					'@type'           => 'WebSite',
					'name'            => get_bloginfo( 'name' ),
					'url'             => home_url( '/' ),
					'potentialAction' => array(
						'@type'       => 'SearchAction',
						'target'      => home_url( '/?s={search_term_string}' ),
						'query-input' => 'required name=search_term_string',
					),
				),
			),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
	}

	/**
	 * Schema مسیر راهنما (BreadcrumbList).
	 */
	public function breadcrumb_schema() {
		if ( ! is_singular() ) {
			return;
		}
		$items = array(
			array(
				'@type'    => 'ListItem',
				'position' => 1,
				'name'     => __( 'خانه', 'mobile-shop-core' ),
				'item'     => home_url( '/' ),
			),
			array(
				'@type'    => 'ListItem',
				'position' => 2,
				'name'     => get_the_title(),
			),
		);
		$schema = array(
			'@context'        => 'https://schema.org/',
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $items,
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
	}

	/**
	 * افزودن آدرس نقشهٔ سایت به robots.txt.
	 *
	 * @param string $output محتوای robots.
	 * @param bool   $public آیا سایت عمومی است.
	 * @return string
	 */
	public function robots_txt( $output, $public ) {
		if ( $public ) {
			$output .= "\nSitemap: " . home_url( '/sitemap.xml' ) . "\n";
		}
		return $output;
	}

	/**
	 * ثبت قاعدهٔ بازنویسی برای نقشهٔ سایت.
	 */
	public function sitemap_rewrite() {
		add_rewrite_rule( '^sitemap\.xml$', 'index.php?ms_sitemap=1', 'top' );
	}

	/**
	 * ثبت متغیر پرس‌وجوی نقشهٔ سایت.
	 *
	 * @param array $vars متغیرها.
	 * @return array
	 */
	public function query_vars( $vars ) {
		$vars[] = 'ms_sitemap';
		return $vars;
	}

	/**
	 * خروجی نقشهٔ سایت ساده.
	 */
	public function render_sitemap() {
		if ( ! get_query_var( 'ms_sitemap' ) ) {
			return;
		}
		header( 'Content-Type: application/xml; charset=utf-8' );
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
		echo "\t<url><loc>" . esc_url( home_url( '/' ) ) . "</loc><changefreq>daily</changefreq><priority>1.0</priority></url>\n";

		$posts = get_posts( array( 'post_type' => array( 'post', 'page', 'product' ), 'numberposts' => 500, 'post_status' => 'publish' ) );
		foreach ( $posts as $p ) {
			$mod = get_post_modified_time( 'c', true, $p );
			echo "\t<url><loc>" . esc_url( get_permalink( $p ) ) . '</loc><lastmod>' . esc_html( $mod ) . "</lastmod><priority>0.7</priority></url>\n";
		}
		echo '</urlset>';
		exit;
	}
}
