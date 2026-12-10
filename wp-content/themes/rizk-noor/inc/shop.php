<?php
/**
 * Shop grid with category filter, built from WooCommerce categories and products.
 * Usage: [rizk_shop limit="12" filters="1"] or the dynamic block <!-- wp:rizk/shop /-->.
 * Nothing is hard-coded: new products and categories appear automatically.
 */

/** Card art colours, assigned to categories in a stable order. */
function rizk_shop_palette() {
	return array(
		array( '#1F5C4A', '#E3C565' ),
		array( '#7A1E2C', '#E3C565' ),
		array( '#1E2A4A', '#E3C565' ),
		array( '#FCE9E2', '#A84A32' ),
		array( '#2B2B2B', '#E3C565' ),
		array( '#16463A', '#E3C565' ),
		array( '#E8EEF7', '#2A4F7A' ),
	);
}

/** File format label from the product's first download (PDF, MP4...), else a generic label. */
function rizk_product_format( $product ) {
	$downloads = $product->get_downloads();
	if ( $downloads ) {
		$first = reset( $downloads );
		$ext   = strtoupper( pathinfo( wp_parse_url( $first->get_file(), PHP_URL_PATH ) ?: '', PATHINFO_EXTENSION ) );
		if ( $ext ) {
			return $ext . ' · ডিজিটাল ফাইল';
		}
	}
	return 'ডিজিটাল ফাইল';
}

function rizk_bn_digits( $s ) {
	return strtr( (string) $s, array( '0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯' ) );
}

add_shortcode( 'rizk_shop', function ( $atts = array() ) {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return '';
	}
	$atts = shortcode_atts( array( 'limit' => 100, 'filters' => '1' ), $atts );

	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) );
	$terms = is_wp_error( $terms ) ? array() : $terms;
	$style = array();
	$pal   = rizk_shop_palette();
	foreach ( $terms as $i => $t ) {
		$style[ $t->slug ] = $pal[ $i % count( $pal ) ];
	}

	$products = wc_get_products( array( 'status' => 'publish', 'limit' => (int) $atts['limit'], 'orderby' => 'date', 'order' => 'DESC' ) );
	$items    = array();
	$counts   = array();
	foreach ( $products as $p ) {
		$cat_ids = $p->get_category_ids();
		$term    = null;
		foreach ( $terms as $t ) {
			if ( in_array( $t->term_id, $cat_ids, true ) ) {
				$term = $t;
				break;
			}
		}
		$slug = $term ? $term->slug : 'other';
		$items[] = array( 'p' => $p, 'slug' => $slug, 'name' => $term ? $term->name : 'ডিজিটাল পণ্য' );
		$counts[ $slug ] = ( isset( $counts[ $slug ] ) ? $counts[ $slug ] : 0 ) + 1;
	}
	if ( ! $items ) {
		return '<p class="rz-shop-empty">এখনো কোনো প্রোডাক্ট নেই। শিগগিরই আসছে।</p>';
	}
	$default_style = array( '#1F5C4A', '#E3C565' );

	ob_start();
	?>
	<div class="rz-shop" data-rz-shop>
		<?php if ( '1' === (string) $atts['filters'] && count( $counts ) > 1 ) : ?>
		<div class="rz-filter" role="group" aria-label="প্রোডাক্ট ফিল্টার">
			<button type="button" class="rz-filter-btn is-active" data-cat="all" aria-pressed="true">সব <span><?php echo esc_html( rizk_bn_digits( count( $items ) ) ); ?></span></button>
			<?php foreach ( $terms as $t ) : if ( empty( $counts[ $t->slug ] ) ) { continue; } ?>
				<button type="button" class="rz-filter-btn" data-cat="<?php echo esc_attr( $t->slug ); ?>" aria-pressed="false"><?php echo esc_html( $t->name ); ?> <span><?php echo esc_html( rizk_bn_digits( $counts[ $t->slug ] ) ); ?></span></button>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
		<div class="rz-products rz-shop-grid">
			<?php foreach ( $items as $i ) :
				$p     = $i['p'];
				$st    = isset( $style[ $i['slug'] ] ) ? $style[ $i['slug'] ] : $default_style;
				$price = rizk_bn_digits( number_format( (float) $p->get_price(), 0, '', '' ) );
				$img   = $p->get_image_id() ? wp_get_attachment_image_url( $p->get_image_id(), 'medium' ) : '';
				?>
				<a class="rz-product" data-cat="<?php echo esc_attr( $i['slug'] ); ?>" href="<?php echo esc_url( $p->get_permalink() ); ?>">
					<div class="rz-product-art" style="background:<?php echo esc_attr( $st[0] ); ?><?php echo $img ? ';background-image:url(' . esc_url( $img ) . ');background-size:cover;background-position:center' : ''; ?>">
						<span class="rz-tag"><?php echo esc_html( $i['name'] ); ?></span>
						<?php if ( ! $img ) : ?>
						<div class="rz-frame" style="color:<?php echo esc_attr( $st[1] ); ?>;border-color:<?php echo esc_attr( $st[1] ); ?>"><?php echo esc_html( mb_substr( $p->get_name(), 0, 14 ) ); ?></div>
						<?php endif; ?>
					</div>
					<div class="rz-product-body">
						<strong><?php echo esc_html( $p->get_name() ); ?></strong>
						<small><?php echo esc_html( rizk_product_format( $p ) ); ?></small>
						<div class="rz-price-row"><b>৳<?php echo esc_html( $price ); ?></b><span>বিস্তারিত →</span></div>
					</div>
				</a>
			<?php endforeach; ?>
		</div>
		<p class="rz-shop-empty" hidden>এই ভাগে এখন কিছু নেই। অন্য ভাগ বেছে নিন।</p>
	</div>
	<script>
	(function(){var r=document.currentScript.previousElementSibling;if(!r||!r.hasAttribute('data-rz-shop'))return;var b=r.querySelectorAll('.rz-filter-btn'),c=r.querySelectorAll('.rz-product');if(!b.length)return;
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
		'attributes'      => array(
			'limit'   => array( 'type' => 'number', 'default' => 100 ),
			'filters' => array( 'type' => 'boolean', 'default' => true ),
		),
		'render_callback' => function ( $attrs ) {
			return do_shortcode( sprintf( '[rizk_shop limit="%d" filters="%d"]', (int) $attrs['limit'], ! empty( $attrs['filters'] ) ? 1 : 0 ) );
		},
	) );
} );
