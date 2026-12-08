<?php
/**
 * Rizk Noor theme functions.
 */

require_once get_theme_file_path( 'inc/shop.php' );

// Root-relative links ("/shop/") must keep working when WordPress lives in a subfolder (e.g. localhost/rizk).
add_filter( 'render_block', function ( $html ) {
	$base = untrailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) );
	if ( '' === $base || false === strpos( $html, 'href="/' ) ) {
		return $html;
	}
	return preg_replace( '#href="/(?!/)(?!' . preg_quote( ltrim( $base, '/' ), '#' ) . '/)#', 'href="' . $base . '/', $html );
}, 20 );

// Load the theme stylesheet (component rules: header, footer, chips, FAQ cards, bands).
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'rizk-noor', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
} );

// Order details form at checkout (block checkout additional-fields API).
// Saved on the order so the team can build the card from it. All optional, so
// the ramadan bundle and bundles without details can still be bought.
add_action( 'woocommerce_init', function () {
	if ( ! function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
		return;
	}
	$fields = array(
		array(
			'id'       => 'rizk/event-type',
			'label'    => 'অনুষ্ঠানের ধরন (দাওয়াত অর্ডারের জন্য)',
			'location' => 'order',
			'type'     => 'select',
			'options'  => array(
				array( 'value' => 'biye', 'label' => 'বিয়ে' ),
				array( 'value' => 'holud', 'label' => 'গায়ে হলুদ' ),
				array( 'value' => 'akd', 'label' => 'আকদ' ),
				array( 'value' => 'walima', 'label' => 'ওয়ালিমা' ),
				array( 'value' => 'boubhat', 'label' => 'বৌভাত' ),
				array( 'value' => 'akika', 'label' => 'আকিকা' ),
				array( 'value' => 'birthday', 'label' => 'জন্মদিন' ),
				array( 'value' => 'milad', 'label' => 'মিলাদ ও দোয়া মাহফিল' ),
				array( 'value' => 'iftar', 'label' => 'ইফতার' ),
				array( 'value' => 'other', 'label' => 'অন্যান্য' ),
			),
			'required' => false,
		),
		array( 'id' => 'rizk/names', 'label' => 'নাম (কনে-বর / শিশু / পরিবার)', 'location' => 'order', 'type' => 'text', 'required' => false ),
		array( 'id' => 'rizk/event-date', 'label' => 'অনুষ্ঠানের তারিখ', 'location' => 'order', 'type' => 'date', 'required' => false ),
		array( 'id' => 'rizk/event-time', 'label' => 'সময় (যেমন: দুপুর ২টা)', 'location' => 'order', 'type' => 'text', 'required' => false ),
		array( 'id' => 'rizk/venue', 'label' => 'স্থান / ঠিকানা', 'location' => 'order', 'type' => 'text', 'required' => false ),
		array( 'id' => 'rizk/notes', 'label' => 'বিশেষ অনুরোধ বা ড্রেস কোড', 'location' => 'order', 'type' => 'text', 'required' => false ),
		array( 'id' => 'rizk/trx-id', 'label' => 'bKash / Nagad TrxID (পেমেন্টের পরে দিন)', 'location' => 'order', 'type' => 'text', 'required' => false ),
	);
	foreach ( $fields as $field ) {
		woocommerce_register_additional_checkout_field( $field );
	}
} );

// Preload the body font so Bengali text paints without a layout jump.
add_action( 'wp_head', function () {
	$url = get_theme_file_uri( 'assets/fonts/hind-siliguri-400.woff2' );
	printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( $url ) );
}, 1 );

// Never page-cache dynamic commerce pages.
add_action( 'template_redirect', function () {
	if ( ! function_exists( 'is_checkout' ) ) {
		return;
	}
	if ( is_checkout() || is_cart() || is_account_page() ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
	}
} );

// SEO title and meta description written by scripts/seed-content.php.
add_filter( 'pre_get_document_title', function ( $title ) {
	$id = get_queried_object_id();
	if ( $id && ( is_singular() ) ) {
		$custom = get_post_meta( $id, '_rizk_seo_title', true );
		if ( $custom ) {
			return $custom;
		}
	}
	return $title;
} );

add_action( 'wp_head', function () {
	if ( ! is_singular() ) {
		return;
	}
	$desc = get_post_meta( get_queried_object_id(), '_rizk_meta_description', true );
	if ( $desc ) {
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
	}
}, 5 );

// Variations are registered from /styles; sub-brand body classes help CSS hooks.
add_filter( 'body_class', function ( $classes ) {
	foreach ( array( 'noor-kids', 'hatekhori' ) as $slug ) {
		if ( is_page( $slug ) ) {
			$classes[] = 'rizk-kids';
		}
	}
	return $classes;
} );
