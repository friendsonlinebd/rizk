<?php
/**
 * SEO and sharing: Bangla language attribute, Open Graph / Twitter tags,
 * robots.txt rules and the /sitemap.xml shortcut.
 */

/** The site is Bangla; WordPress locale stays en_US (no language pack needed). */
add_filter( 'language_attributes', function ( $output ) {
	return preg_replace( '/lang="[^"]*"/', 'lang="bn-BD"', $output );
} );

/** Open Graph + Twitter card tags so WhatsApp and Facebook shares show title, text and image. */
add_action( 'wp_head', function () {
	$title = wp_get_document_title();
	$url   = is_singular() ? get_permalink() : home_url( '/' );
	$desc  = is_singular() ? get_post_meta( get_queried_object_id(), '_rizk_meta_description', true ) : '';
	if ( ! $desc ) {
		$desc = 'ওয়ার্কশিট, টেমপ্লেট, ভিডিও ও অন্যান্য ডিজিটাল পণ্য, কিনুন bKash/Nagad-এ। পেমেন্ট যাচাইয়ের পর ডাউনলোড লিংক।';
	}
	$image = '';
	if ( is_singular() && has_post_thumbnail() ) {
		$image = get_the_post_thumbnail_url( null, 'large' );
	}
	if ( ! $image ) {
		$image = apply_filters( 'rizk_default_og_image', get_theme_file_uri( 'assets/og-default.png' ) );
	}
	$type = is_singular( 'product' ) ? 'product' : 'website';
	$tags = array(
		'og:type'         => $type,
		'og:site_name'    => get_bloginfo( 'name' ),
		'og:locale'       => 'bn_BD',
		'og:title'        => $title,
		'og:description'  => $desc,
		'og:url'          => $url,
		'og:image'        => $image,
		'twitter:card'    => 'summary_large_image',
		'twitter:title'   => $title,
		'twitter:description' => $desc,
		'twitter:image'   => $image,
	);
	foreach ( $tags as $k => $v ) {
		if ( ! $v ) {
			continue;
		}
		$attr = 0 === strpos( $k, 'og:' ) ? 'property' : 'name';
		printf( '<meta %s="%s" content="%s">' . "\n", $attr, esc_attr( $k ), esc_attr( $v ) );
	}
}, 6 );

/** robots.txt: keep carts, checkout and account pages out of search (WordPress adds the Sitemap line). */
add_filter( 'robots_txt', function ( $output ) {
	$output .= "\nDisallow: /cart/\nDisallow: /checkout/\nDisallow: /my-account/\nDisallow: /order-status/\n";
	return $output;
} );

/** /sitemap.xml is what most tools look for. */
add_action( 'template_redirect', function () {
	$path = (string) wp_parse_url( add_query_arg( array() ), PHP_URL_PATH );
	$base = untrailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) );
	if ( $base . '/sitemap.xml' === $path ) {
		wp_safe_redirect( home_url( '/wp-sitemap.xml' ), 301 );
		exit;
	}
}, 1 );
