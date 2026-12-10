<?php
/**
 * Manual payment verification flow.
 *
 * Customer pays by bKash/Nagad (CodeCareBD gateway, TrxID required), the order
 * stays On-hold, and downloads open only after an admin marks it Completed.
 */

/** Only Completed orders may download (belt and braces on top of the WooCommerce setting). */
add_filter( 'woocommerce_order_is_download_permitted', function ( $permitted, $order ) {
	return $order instanceof WC_Order && $order->has_status( 'completed' );
}, 20, 2 );

/** If a Completed order is moved back (wrong TrxID, refund, cancel) the download links stop working. */
add_action( 'woocommerce_order_status_changed', function ( $order_id, $from, $to ) {
	if ( 'completed' !== $from || 'completed' === $to ) {
		return;
	}
	$store = WC_Data_Store::load( 'customer-download' );
	$store->delete_by_order_id( $order_id );
}, 10, 3 );

/** Bangla notice on the order-received page while the payment is being checked. */
add_action( 'woocommerce_thankyou', function ( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( ! $order || ! $order->has_status( 'on-hold' ) ) {
		return;
	}
	echo '<div class="rz-verify-note"><strong>আপনার পেমেন্ট যাচাই হচ্ছে।</strong> আমরা TrxID মিলিয়ে দেখার পর অর্ডার নিশ্চিত করব। নিশ্চিত হলেই আপনার ইমেইলে ডাউনলোড লিংক যাবে, আর এই অর্ডার পেজ ও <a href="' . esc_url( home_url( '/order-status/' ) ) . '">অর্ডার স্ট্যাটাস</a> পেজেও লিংক দেখা যাবে। সাধারণত কয়েক ঘণ্টার মধ্যেই হয়ে যায়।</div>';
}, 5 );

/** Bangla line in the "order on-hold" customer email. */
add_action( 'woocommerce_email_before_order_table', function ( $order, $sent_to_admin, $plain_text, $email ) {
	if ( $sent_to_admin || ! $email || 'customer_on_hold_order' !== $email->id ) {
		return;
	}
	$msg = 'আপনার পেমেন্ট যাচাই চলছে। TrxID মিলে গেলে আমরা আরেকটি ইমেইলে ডাউনলোড লিংক পাঠাব।';
	echo $plain_text ? esc_html( $msg ) . "\n\n" : '<p>' . esc_html( $msg ) . '</p>';
}, 5, 4 );

/** Bangla line in the "order completed" customer email. */
add_action( 'woocommerce_email_before_order_table', function ( $order, $sent_to_admin, $plain_text, $email ) {
	if ( $sent_to_admin || ! $email || 'customer_completed_order' !== $email->id ) {
		return;
	}
	$msg = 'আপনার পেমেন্ট নিশ্চিত হয়েছে। নিচের টেবিলের লিংক থেকে ফাইল ডাউনলোড করুন। লিংকে ডাউনলোডের সংখ্যা ও মেয়াদের সীমা থাকতে পারে।';
	echo $plain_text ? esc_html( $msg ) . "\n\n" : '<p>' . esc_html( $msg ) . '</p>';
}, 5, 4 );

/**
 * Download protection defaults for new downloadable products (5 downloads, 30 days).
 * Editable per product afterwards; override with the rizk_download_defaults filter.
 */
add_action( 'woocommerce_new_product', function ( $product_id ) {
	$product = wc_get_product( $product_id );
	if ( ! $product || ! $product->is_downloadable() ) {
		return;
	}
	$d = apply_filters( 'rizk_download_defaults', array( 'limit' => 5, 'expiry' => 30 ) );
	if ( -1 === (int) $product->get_download_limit() ) {
		$product->set_download_limit( (int) $d['limit'] );
	}
	if ( -1 === (int) $product->get_download_expiry() ) {
		$product->set_download_expiry( (int) $d['expiry'] );
	}
	$product->save();
} );

/** Admin warning when "Redirect only" is selected (links could be shared). */
add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_woocommerce' ) || 'redirect' !== get_option( 'woocommerce_file_download_method' ) ) {
		return;
	}
	echo '<div class="notice notice-error"><p><strong>ডাউনলোড নিরাপত্তা:</strong> File download method এখন "Redirect only", এতে ফাইলের লিংক শেয়ার হয়ে যেতে পারে। WooCommerce &gt; Settings &gt; Products &gt; Downloadable products-এ "Force downloads" বেছে নিন।</p></div>';
} );

/**
 * Checkout: billing asks only for a mandatory phone number (email stays for the delivery message).
 * Digital store, so address, name, company and postcode are not collected.
 */
add_filter( 'woocommerce_default_address_fields', function ( $fields ) {
	foreach ( array( 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'state', 'postcode', 'country' ) as $k ) {
		if ( isset( $fields[ $k ] ) ) {
			$fields[ $k ]['required'] = false;
			$fields[ $k ]['hidden']   = true;
		}
	}
	return $fields;
}, 99 );
add_filter( 'woocommerce_get_country_locale_default', function ( $l ) { return $l; } );
add_filter( 'woocommerce_get_country_locale', function ( $locales ) {
	foreach ( $locales as $cc => $loc ) {
		foreach ( array( 'first_name', 'last_name', 'address_1', 'address_2', 'city', 'state', 'postcode' ) as $k ) {
			$locales[ $cc ][ $k ]['required'] = false;
			$locales[ $cc ][ $k ]['hidden']   = true;
		}
	}
	return $locales;
}, 99 );
add_filter( 'pre_option_woocommerce_checkout_phone_field', function () { return 'required'; } );
add_filter( 'pre_option_woocommerce_checkout_company_field', function () { return 'hidden'; } );
add_filter( 'pre_option_woocommerce_checkout_address_2_field', function () { return 'hidden'; } );

/**
 * Server-side checkout validation (block checkout / Store API), runs before the gateway plugin's own checks:
 *  - billing phone must be a Bangladesh mobile number (01XXXXXXXXX, +880/880 prefix allowed)
 *  - Nagad transaction ID must be exactly 8 letters/digits
 */
add_action( 'woocommerce_store_api_checkout_update_order_from_request', function ( $order, $request ) {
	$fail = function ( $msg ) {
		throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'rizk_validation_error', esc_html( $msg ), 400 );
	};

	$phone = preg_replace( '/[\s\-]/', '', (string) $order->get_billing_phone() );
	$phone = preg_replace( '/^(\+?880)/', '0', $phone );
	if ( ! preg_match( '/^01[3-9][0-9]{8}$/', $phone ) ) {
		$fail( 'সঠিক বাংলাদেশি মোবাইল নম্বর দিন (যেমন 01XXXXXXXXX)।' );
	}

	if ( 'ccd_nagad' === $order->get_payment_method() || false !== strpos( (string) $order->get_payment_method(), 'nagad' ) ) {
		$trx = '';
		foreach ( (array) ( $request['payment_data'] ?? array() ) as $item ) {
			if ( isset( $item['key'] ) && 'ccd_nagad_transaction_id' === $item['key'] ) {
				$trx = trim( (string) $item['value'] );
			}
		}
		if ( ! preg_match( '/^[A-Za-z0-9]{8}$/', $trx ) ) {
			$fail( 'Nagad TrxID অবশ্যই ৮ অক্ষরের (ইংরেজি অক্ষর ও সংখ্যা) হতে হবে।' );
		}
	}
}, 5, 2 );

/** "Buy now": add the product to a fresh cart and go straight to checkout. */
add_action( 'woocommerce_after_add_to_cart_button', function () {
	global $product;
	if ( ! $product instanceof WC_Product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
		return;
	}
	printf(
		'<button type="submit" name="add-to-cart" value="%1$d" formaction="%2$s" class="single_add_to_cart_button button alt wp-element-button rizk-buy-now">%3$s</button>',
		(int) $product->get_id(),
		esc_url( add_query_arg( 'rizk_buy_now', '1', get_permalink( $product->get_id() ) ) ),
		esc_html__( 'এখনই কিনুন', 'rizk-noor' )
	);
} );
add_filter( 'woocommerce_add_to_cart_validation', function ( $ok ) {
	if ( $ok && ! empty( $_REQUEST['rizk_buy_now'] ) && WC()->cart ) { // phpcs:ignore WordPress.Security.NonceVerification
		WC()->cart->empty_cart();
	}
	return $ok;
}, 1 );
add_filter( 'woocommerce_add_to_cart_redirect', function ( $url ) {
	return ! empty( $_REQUEST['rizk_buy_now'] ) ? wc_get_checkout_url() : $url; // phpcs:ignore WordPress.Security.NonceVerification
} );
add_filter( 'woocommerce_cart_redirect_after_error', function ( $url ) {
	return ! empty( $_REQUEST['rizk_buy_now'] ) ? wc_get_checkout_url() : $url; // phpcs:ignore WordPress.Security.NonceVerification
} );

/** Digital goods are bought once: no quantity box. */
add_filter( 'woocommerce_is_sold_individually', function ( $yes, $product ) {
	return $yes || $product->is_virtual() || $product->is_downloadable();
}, 10, 2 );
