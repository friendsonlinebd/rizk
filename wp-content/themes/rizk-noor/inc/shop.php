<?php
/**
 * Shop page: category filter + product grid in the home page card style.
 * Usage: [rizk_shop] (placed by templates/page-shop.html).
 */

/** Categories shown as filter chips, with the art colours used on the home page. */
function rizk_shop_categories() {
	return array(
		'dawat'    => array( 'name' => 'দাওয়াত কার্ড', 'bg' => '#7A1E2C', 'fg' => '#E3C565', 'desc' => 'বিয়ে, আকিকা, গায়ে হলুদসহ সব অনুষ্ঠানের দাওয়াত' ),
		'video'    => array( 'name' => 'ভিডিও দাওয়াত', 'bg' => '#2B2B2B', 'fg' => '#E3C565', 'desc' => 'WhatsApp স্ট্যাটাসের মাপে MP4' ),
		'hatekhori' => array( 'name' => 'হাতেখড়ি', 'bg' => '#FCE9E2', 'fg' => '#A84A32', 'desc' => '৩–৮ বছরের ওয়ার্কশিট' ),
		'noor-kids' => array( 'name' => 'Noor Kids', 'bg' => '#1E2A4A', 'fg' => '#E3C565', 'desc' => 'দোয়া ও ইসলামিক আদব' ),
		'ramadan'  => array( 'name' => 'রমজান', 'bg' => '#16463A', 'fg' => '#E3C565', 'desc' => 'রমজান 2027-এর প্ল্যানার ও চার্ট' ),
	);
}

/** Per-product category, art label and file format. */
function rizk_shop_catalog() {
	return array(
		'digital-biyer-card'                 => array( 'dawat', 'শুভ বিবাহ', 'PNG · নাম-তারিখসহ' ),
		'gaye-holud-dawat-card'              => array( 'dawat', 'গায়ে হলুদ', 'PNG · নাম-তারিখসহ' ),
		'akika-dawat-card'                   => array( 'dawat', 'আকিকা', 'PNG · ইসলামিক ডিজাইন' ),
		'walima-dawat-card'                  => array( 'dawat', 'ওয়ালিমা', 'PNG · নাম-তারিখসহ' ),
		'boubhat-dawat-card'                 => array( 'dawat', 'বৌভাত', 'PNG · নাম-তারিখসহ' ),
		'akd-dawat-card'                     => array( 'dawat', 'আকদ', 'PNG · নাম-তারিখসহ' ),
		'jonmodin-dawat-card'                => array( 'dawat', 'জন্মদিন', 'PNG · নাম-তারিখসহ' ),
		'milad-dawat-card'                   => array( 'dawat', 'মিলাদ', 'PNG · ইসলামিক ডিজাইন' ),
		'iftar-dawat-card'                   => array( 'dawat', 'ইফতার', 'PNG · ইসলামিক ডিজাইন' ),
		'biyer-dawat-video'                  => array( 'video', '▶ দাওয়াত', 'MP4 · WhatsApp স্ট্যাটাসের মাপে' ),
		'bangla-bornomala-tracing-worksheet' => array( 'hatekhori', 'অ আ ই', 'PDF · ৩–৬ বছর' ),
		'chotoder-dua-chart'                 => array( 'noor-kids', 'দোয়া', 'PDF · মুখহীন চিত্র' ),
		'ramadan-family-bundle'              => array( 'ramadan', 'রমজান', 'PDF · রমজান 2027' ),
	);
}

function rizk_bn_digits( $s ) {
	return strtr( (string) $s, array( '0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯' ) );
}

add_shortcode( 'rizk_shop', function () {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return '';
	}
	$cats    = rizk_shop_categories();
	$catalog = rizk_shop_catalog();
	$items   = array();
	$order    = array_flip( array_keys( $catalog ) );
	$products = wc_get_products( array( 'status' => 'publish', 'limit' => 100 ) );
	usort( $products, function ( $a, $b ) use ( $order ) {
		$x = isset( $order[ $a->get_slug() ] ) ? $order[ $a->get_slug() ] : 999;
		$y = isset( $order[ $b->get_slug() ] ) ? $order[ $b->get_slug() ] : 999;
		return $x - $y;
	} );
	foreach ( $products as $p ) {
		$meta  = isset( $catalog[ $p->get_slug() ] ) ? $catalog[ $p->get_slug() ] : array( 'dawat', mb_substr( $p->get_name(), 0, 10 ), 'ডিজিটাল ফাইল' );
		$items[] = array( 'p' => $p, 'cat' => $meta[0], 'label' => $meta[1], 'fmt' => $meta[2] );
	}
	$counts = array();
	foreach ( $items as $i ) {
		$counts[ $i['cat'] ] = ( isset( $counts[ $i['cat'] ] ) ? $counts[ $i['cat'] ] : 0 ) + 1;
	}
	// Dawat filter also covers video invitations.
	$total = count( $items );

	ob_start();
	?>
	<div class="rz-shop" data-rz-shop>
		<div class="rz-filter" role="group" aria-label="প্রোডাক্ট ফিল্টার">
			<button type="button" class="rz-filter-btn is-active" data-cat="all" aria-pressed="true">সব <span><?php echo esc_html( rizk_bn_digits( $total ) ); ?></span></button>
			<?php foreach ( $cats as $slug => $c ) : if ( empty( $counts[ $slug ] ) ) { continue; } ?>
				<button type="button" class="rz-filter-btn" data-cat="<?php echo esc_attr( $slug ); ?>" aria-pressed="false"><?php echo esc_html( $c['name'] ); ?> <span><?php echo esc_html( rizk_bn_digits( $counts[ $slug ] ) ); ?></span></button>
			<?php endforeach; ?>
		</div>
		<div class="rz-products rz-shop-grid">
			<?php foreach ( $items as $i ) :
				$c     = $cats[ $i['cat'] ];
				$p     = $i['p'];
				$price = rizk_bn_digits( number_format( (float) $p->get_price(), 0, '', '' ) );
				$from  = in_array( $i['cat'], array( 'dawat', 'video' ), true ) ? ' থেকে' : '';
				?>
				<a class="rz-product" data-cat="<?php echo esc_attr( $i['cat'] ); ?>" href="<?php echo esc_url( $p->get_permalink() ); ?>">
					<div class="rz-product-art" style="background:<?php echo esc_attr( $c['bg'] ); ?>">
						<span class="rz-tag"><?php echo esc_html( $c['name'] ); ?></span>
						<div class="rz-frame" style="color:<?php echo esc_attr( $c['fg'] ); ?>;border-color:<?php echo esc_attr( $c['fg'] ); ?>"><?php echo esc_html( $i['label'] ); ?></div>
					</div>
					<div class="rz-product-body">
						<strong><?php echo esc_html( $p->get_name() ); ?></strong>
						<small><?php echo esc_html( $i['fmt'] ); ?></small>
						<div class="rz-price-row"><b>৳<?php echo esc_html( $price . $from ); ?></b><span>বিস্তারিত →</span></div>
					</div>
				</a>
			<?php endforeach; ?>
		</div>
		<p class="rz-shop-empty" hidden>এই ভাগে এখন কিছু নেই। অন্য ভাগ বেছে নিন।</p>
	</div>
	<script>
	(function(){var r=document.querySelector('[data-rz-shop]');if(!r)return;var b=r.querySelectorAll('.rz-filter-btn'),c=r.querySelectorAll('.rz-product');
	function f(k){c.forEach(function(e){e.hidden=!(k==='all'||e.dataset.cat===k)});b.forEach(function(x){var on=x.dataset.cat===k;x.classList.toggle('is-active',on);x.setAttribute('aria-pressed',on)})}
	b.forEach(function(x){x.addEventListener('click',function(){f(x.dataset.cat);history.replaceState(null,'','#'+x.dataset.cat)})});
	var h=location.hash.slice(1);if(h&&r.querySelector('[data-cat="'+h+'"]'))f(h);})();
	</script>
	<?php
	// Compact the markup so wpautop cannot inject <p>/<br> into the grid.
	return preg_replace( '/>\s+</', '><', ob_get_clean() );
} );

// Dynamic block twin of the shortcode, so block templates skip wpautop.
add_action( 'init', function () {
	register_block_type( 'rizk/shop', array(
		'render_callback' => function () {
			return do_shortcode( '[rizk_shop]' );
		},
	) );
} );
