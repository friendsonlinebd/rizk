<?php
/**
 * Attach cover images and a sample download to the "ডেমো: …" products
 * (run after demo-products.php). Idempotent: skips products that already
 * have an image / files.
 *
 *   RIZK_DEMO_ASSETS=/path/to/scripts/demo-assets wp eval-file scripts/demo-media.php --allow-root
 *
 * The sample PDF goes into woocommerce_uploads (protected), so the demo
 * order flow delivers a real file. Replace it with the real file before selling.
 */

if ( ! function_exists( 'wc_get_product' ) ) {
	echo "WooCommerce is not active.\n";
	return;
}
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$dir = getenv( 'RIZK_DEMO_ASSETS' ) ?: __DIR__ . '/demo-assets';
if ( ! is_dir( $dir ) ) {
	echo "assets dir not found: $dir\n";
	return;
}

$map = array(
	'ডেমো: ইংরেজি বর্ণমালা ওয়ার্কশিট'          => 'alphabet.jpg',
	'ডেমো: সংখ্যা শেখার প্যাক'                 => 'numbers.jpg',
	'ডেমো: রঙ ও আকৃতি কার্ড'                   => 'shapes.jpg',
	'ডেমো: ফরম্যাট বেছে নিন (PDF / এডিটেবল)' => 'format.jpg',
);

/** Copy the sample PDF into woocommerce_uploads once and return its URL. */
function rizk_demo_file_url( $dir ) {
	$up   = wp_upload_dir();
	$dest = trailingslashit( $up['basedir'] ) . 'woocommerce_uploads/rizk-demo/demo-sample.pdf';
	if ( ! file_exists( $dest ) ) {
		wp_mkdir_p( dirname( $dest ) );
		copy( trailingslashit( $dir ) . 'demo-sample.pdf', $dest );
	}
	return trailingslashit( $up['baseurl'] ) . 'woocommerce_uploads/rizk-demo/demo-sample.pdf';
}

function rizk_demo_make_downloadable( $p, $url ) {
	if ( $p->get_downloads() ) {
		return false;
	}
	$d = new WC_Product_Download();
	$d->set_id( wp_generate_uuid4() );
	$d->set_name( 'ডেমো ফাইল' );
	$d->set_file( $url );
	$p->set_downloadable( true );
	$p->set_virtual( true );
	$p->set_downloads( array( $d ) );
	$p->set_download_limit( 5 );
	$p->set_download_expiry( 30 );
	$p->save();
	return true;
}

$url = rizk_demo_file_url( $dir );

foreach ( wc_get_products( array( 'limit' => -1, 'status' => 'any' ) ) as $p ) {
	$name = $p->get_name();
	if ( ! isset( $map[ $name ] ) ) {
		continue;
	}
	if ( ! $p->get_image_id() ) {
		$tmp = wp_tempnam( $map[ $name ] );
		copy( trailingslashit( $dir ) . $map[ $name ], $tmp );
		$att = media_handle_sideload( array( 'name' => 'rizk-demo-' . $map[ $name ], 'tmp_name' => $tmp ), $p->get_id(), $name );
		if ( is_wp_error( $att ) ) {
			echo "image failed for #{$p->get_id()}: {$att->get_error_message()}\n";
		} else {
			$p->set_image_id( $att );
			$p->save();
			echo "image #{$att} -> #{$p->get_id()}\n";
		}
	}
	if ( $p->is_type( 'variable' ) ) {
		foreach ( $p->get_children() as $cid ) {
			$c = wc_get_product( $cid );
			if ( $c && rizk_demo_make_downloadable( $c, $url ) ) {
				echo "file -> variation #{$cid}\n";
			}
		}
	} elseif ( rizk_demo_make_downloadable( $p, $url ) ) {
		echo "file -> #{$p->get_id()}\n";
	}
}
