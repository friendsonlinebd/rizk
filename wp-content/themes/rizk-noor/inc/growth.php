<?php
/**
 * Growth plumbing: real client IP behind Cloudflare/Caddy, thank-you page extras,
 * tracking hygiene and cache-safety headers. See docs/GROWTH.md.
 */

/**
 * Behind Cloudflare -> Caddy -> Apache the TCP peer is always Docker/Caddy.
 * The origin is only reachable through Caddy (127.0.0.1:8081), so the Cloudflare header can be trusted.
 * Needed for correct Meta CAPI client IP, WooCommerce geolocation and rate limits.
 */
$rizk_peer = isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '';
// Only trust the header when the direct peer is our own proxy (loopback/private Docker range).
// Caddy must also only accept Cloudflare traffic or strip client-supplied CF-Connecting-IP (see docs/GROWTH.md).
if ( $rizk_peer && ! filter_var( $rizk_peer, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE )
	&& ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) && filter_var( $_SERVER['HTTP_CF_CONNECTING_IP'], FILTER_VALIDATE_IP ) ) {
	$_SERVER['REMOTE_ADDR'] = $_SERVER['HTTP_CF_CONNECTING_IP'];
}

/** Never let Cloudflare/edge caches store the cart, checkout, account or order-received pages. */
add_action( 'send_headers', function () {
	if ( function_exists( 'is_checkout' ) && ( is_checkout() || is_cart() || is_account_page() || is_wc_endpoint_url( 'order-received' ) ) ) {
		nocache_headers();
	}
} );

/** Phone in international format (8801XXXXXXXXX) for Meta/Google user data. */
function rizk_intl_phone( $phone ) {
	$d = preg_replace( '/\D+/', '', (string) $phone );
	if ( '' === $d ) {
		return '';
	}
	if ( 0 === strpos( $d, '880' ) ) {
		return $d;
	}
	if ( 0 === strpos( $d, '0' ) ) {
		return '880' . substr( $d, 1 );
	}
	return '880' . $d;
}

/** PixelYourSite: send the phone with the country code. */
add_filter( 'pys_advanced_matching_phone', 'rizk_intl_phone' );

/** Thank-you page: payment status text, WhatsApp help, next-step link. */
add_action( 'woocommerce_thankyou', function ( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}
	$wa = apply_filters( 'rizk_whatsapp_number', '' );
	$out = '<div class="rz-thanks-box">';
	if ( $order->has_status( array( 'completed', 'processing' ) ) ) {
		$out .= '<p><strong>পেমেন্ট নিশ্চিত হয়েছে।</strong> ডাউনলোড লিংক উপরে দেওয়া আছে এবং আপনার ইমেইলেও পাঠানো হয়েছে।</p>';
	}
	$out .= '<p>অর্ডার নম্বর <strong>#' . esc_html( $order->get_order_number() ) . '</strong>। কোনো সমস্যা হলে আমাদের জানান।</p>';
	$out .= '<p class="rz-thanks-links">';
	if ( $wa ) {
		$out .= '<a class="rz-btn-gold" href="' . esc_url( 'https://wa.me/' . preg_replace( '/\D+/', '', $wa ) ) . '">হোয়াটসঅ্যাপে সাহায্য নিন</a> ';
	}
	$out .= '<a class="rz-btn-outline" href="' . esc_url( function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' ) ) . '">আরও প্রোডাক্ট দেখুন</a></p>';
	$out .= '</div>';
	echo $out; // phpcs:ignore WordPress.Security.EscapeOutput
}, 20 );

/** Digital products never need shipping/billing address. */
add_filter( 'woocommerce_cart_needs_shipping_address', '__return_false' );
