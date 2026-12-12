<?php
/**
 * Create demo products for a Rizk site (idempotent: skips names that already exist).
 *
 * Run inside the WordPress container, e.g.:
 *   wp eval-file scripts/demo-products.php --allow-root
 *
 * Products are virtual, have no files attached and are named "ডেমো: …" so they
 * are easy to find and trash. Upload real files under each product before selling.
 */

if ( ! function_exists( 'wc_get_product' ) ) {
	echo "WooCommerce is not active.\n";
	return;
}

$existing = array();
foreach ( wc_get_products( array( 'limit' => -1, 'status' => 'any', 'return' => 'objects' ) ) as $p ) {
	$existing[ $p->get_name() ] = true;
}

$simple = array(
	array( 'ডেমো: ইংরেজি বর্ণমালা ওয়ার্কশিট', '199', 'ডেমো। শিশুদের জন্য A–Z ওয়ার্কশিট, প্রিন্ট করে ব্যবহারযোগ্য।' ),
	array( 'ডেমো: সংখ্যা শেখার প্যাক', '149', 'ডেমো। ১ থেকে ১০০ পর্যন্ত সংখ্যা ও গণনার অনুশীলন।' ),
	array( 'ডেমো: রঙ ও আকৃতি কার্ড', '99', 'ডেমো। রঙ ও আকৃতি চেনার ফ্ল্যাশকার্ড সেট।' ),
);

foreach ( $simple as $it ) {
	if ( isset( $existing[ $it[0] ] ) ) {
		echo "skip (exists): {$it[0]}\n";
		continue;
	}
	$p = new WC_Product_Simple();
	$p->set_name( $it[0] );
	$p->set_status( 'publish' );
	$p->set_virtual( true );
	$p->set_regular_price( $it[1] );
	$p->set_short_description( $it[2] );
	$p->set_description( 'ডেমো বিবরণ। আসল ফাইল আপলোড করার পর এখানে প্যাকের বিস্তারিত লিখুন।' );
	$p->save();
	echo "created #{$p->get_id()}: {$it[0]}\n";
}

$variable_name = 'ডেমো: ফরম্যাট বেছে নিন (PDF / এডিটেবল)';
if ( isset( $existing[ $variable_name ] ) ) {
	echo "skip (exists): $variable_name\n";
	return;
}

$attr = new WC_Product_Attribute();
$attr->set_name( 'ফরম্যাট' );
$attr->set_options( array( 'PDF', 'এডিটেবল' ) );
$attr->set_visible( true );
$attr->set_variation( true );

$v = new WC_Product_Variable();
$v->set_name( $variable_name );
$v->set_status( 'publish' );
$v->set_short_description( 'ডেমো। PDF বা এডিটেবল ফরম্যাট বেছে নিন।' );
$v->set_attributes( array( $attr ) );
$vid = $v->save();

foreach ( array( 'PDF' => '199', 'এডিটেবল' => '399' ) as $opt => $price ) {
	$var = new WC_Product_Variation();
	$var->set_parent_id( $vid );
	$var->set_attributes( array( sanitize_title( 'ফরম্যাট' ) => $opt ) );
	$var->set_virtual( true );
	$var->set_regular_price( $price );
	$var->set_status( 'publish' );
	$var->save();
}
WC_Product_Variable::sync( $vid );
echo "created #$vid: $variable_name\n";
