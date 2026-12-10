<?php
/**
 * Manual payment verification setup (idempotent).
 * Run with: wp eval-file scripts/setup-manual-payment.php
 *
 * - Downloads open only after an admin marks the order Completed.
 * - bKash/Nagad go through the CodeCareBD gateway (TrxID required, duplicates blocked).
 * - The old placeholder "Direct bank transfer" method is switched off.
 * bKash stays off until a real number is set in WooCommerce > Payments > bKash.
 */
if (!defined('ABSPATH')) {
	fwrite(STDERR, "Run via wp eval-file.\n");
	exit(1);
}

update_option('woocommerce_downloads_grant_access_after_payment', 'no');
update_option('woocommerce_file_download_method', 'force');
update_option('woocommerce_downloads_redirect_fallback_allowed', 'no');
update_option('woocommerce_downloads_add_hash_to_filename', 'yes');

// Placeholder number (01XXXXXXXXX) in the old manual method, so turn it off.
$bacs = get_option('woocommerce_bacs_settings', array());
$bacs['enabled'] = 'no';
update_option('woocommerce_bacs_settings', $bacs);

// Orders stay On-hold until verified.
foreach (array('ccd_nagad' => 'cdd_nagad_order_status', 'ccd_bkash' => 'bkash_order_status') as $gw => $key) {
	$s = get_option("woocommerce_{$gw}_settings", array());
	$s[$key] = 'wc-on-hold';
	if ('ccd_nagad' === $gw) {
		$s['ccd_nagad_instructions'] = 'পেমেন্ট করার পর প্রেরকের নম্বর ও TrxID দিন। আমরা মিলিয়ে দেখে ডাউনলোড লিংক পাঠাব।';
		$s['ccd_nagad_description'] = 'Nagad অ্যাপ থেকে নিচের নম্বরে Send Money করুন, তারপর নিচের ঘরগুলো পূরণ করুন।';
	}
	update_option("woocommerce_{$gw}_settings", $s);
}

if (class_exists('WP_CLI')) {
	WP_CLI::success('Manual payment verification configured.');
} else {
	echo "done\n";
}

// Coupons off (manual-payment store).
update_option( 'woocommerce_enable_coupons', 'no' );
