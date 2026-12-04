<?php
/**
 * Rizk Noor theme functions.
 */

// Load the theme stylesheet (component rules: header, footer, chips, FAQ cards, bands).
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'rizk-noor', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
} );

// bKash/Nagad transaction ID at checkout (block checkout uses the additional-fields API).
add_action( 'woocommerce_init', function () {
	if ( function_exists( 'woocommerce_register_additional_checkout_field' ) ) {
		woocommerce_register_additional_checkout_field( array(
			'id'       => 'rizk/trx-id',
			'label'    => 'bKash / Nagad TrxID (পেমেন্টের পরে দিন)',
			'location' => 'order',
			'type'     => 'text',
			'required' => false,
		) );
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
