<?php
/**
 * Site variants: one theme, three sellable setups.
 *
 *   store    — multi-product shop (default, today's Rizk Digital)
 *   funnel   — single-product landing page -> checkout -> thank-you
 *   variable — shop of variable products (e.g. PDF / Editable, licence tiers)
 *
 * The variant is the option `rizk_variant`. Set it on Appearance > Rizk Setup
 * or with WP-CLI: `wp rizk setup --variant=funnel --product=123`.
 * See docs/VARIANTS.md.
 */

const RIZK_VARIANTS = array(
	'store'    => 'মাল্টি-প্রোডাক্ট স্টোর',
	'funnel'   => 'সিঙ্গেল-প্রোডাক্ট ফানেল',
	'variable' => 'ভ্যারিয়েশনসহ স্টোর',
);

/** Current variant slug. */
function rizk_variant() {
	$v = get_option( 'rizk_variant', 'store' );
	return isset( RIZK_VARIANTS[ $v ] ) ? $v : 'store';
}

/** Product sold by the funnel variant (option, else newest published product). */
function rizk_funnel_product() {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return null;
	}
	$id = (int) get_option( 'rizk_funnel_product', 0 );
	$p  = $id ? wc_get_product( $id ) : null;
	if ( ! $p ) {
		$ids = wc_get_products( array( 'status' => 'publish', 'limit' => 1, 'return' => 'ids', 'orderby' => 'date', 'order' => 'DESC' ) );
		$p   = $ids ? wc_get_product( $ids[0] ) : null;
	}
	return $p && $p->is_purchasable() ? $p : null;
}

/** "Buy now" URL that empties the cart, adds the product and opens checkout (handled in inc/orders.php). */
function rizk_buy_now_url( $product ) {
	return add_query_arg( array( 'add-to-cart' => $product->get_id(), 'rizk_buy_now' => 1 ), home_url( '/' ) );
}

/** WhatsApp number from the setup page feeds the thank-you button. */
add_filter( 'rizk_whatsapp_number', function ( $n ) {
	return $n ? $n : (string) get_option( 'rizk_whatsapp', '' );
}, 5 );

add_filter( 'body_class', function ( $c ) {
	$c[] = 'rz-variant-' . rizk_variant();
	return $c;
} );

/** Funnel: front page uses templates/front-page-funnel.html. */
add_filter( 'frontpage_template_hierarchy', function ( $templates ) {
	if ( 'funnel' === rizk_variant() ) {
		array_unshift( $templates, 'front-page-funnel' );
	}
	return $templates;
} );

/** Funnel: the slim header (logo only, no menu or mini-cart) on every page. */
add_filter( 'render_block_data', function ( $block ) {
	if ( 'core/template-part' === ( $block['blockName'] ?? '' ) && 'header' === ( $block['attrs']['slug'] ?? '' ) && 'funnel' === rizk_variant() ) {
		$block['attrs']['slug'] = 'header-funnel';
	}
	return $block;
} );

/** Funnel: there is no cart page, people go straight to checkout (or back to the landing page). */
add_action( 'template_redirect', function () {
	if ( 'funnel' !== rizk_variant() || ! function_exists( 'is_cart' ) || ! is_cart() ) {
		return;
	}
	wp_safe_redirect( WC()->cart && ! WC()->cart->is_empty() ? wc_get_checkout_url() : home_url( '/' ) );
	exit;
} );

/** Funnel landing block: product hero, price, CTA, description, sticky mobile bar. */
add_action( 'init', function () {
	register_block_type( 'rizk/funnel', array(
		'api_version'     => 3,
		'title'           => 'Rizk Funnel Landing',
		'category'        => 'theme',
		'render_callback' => 'rizk_render_funnel',
	) );
} );

function rizk_render_funnel() {
	$p = rizk_funnel_product();
	if ( ! $p ) {
		return current_user_can( 'manage_options' )
			? '<p class="rz-wrap">ফানেলের জন্য কোনো প্রোডাক্ট নেই। Appearance &gt; Rizk Setup থেকে প্রোডাক্ট বেছে নিন।</p>'
			: '';
	}
	$url   = rizk_buy_now_url( $p );
	$img   = $p->get_image_id() ? wp_get_attachment_image( $p->get_image_id(), 'large', false, array( 'class' => 'rz-funnel-img', 'loading' => 'eager', 'fetchpriority' => 'high' ) ) : '';
	$short = $p->get_short_description();
	$long  = $p->get_description();
	ob_start();
	?>
	<section class="rz-funnel-hero">
		<div class="rz-wrap rz-funnel-grid">
			<div class="rz-funnel-copy">
				<span class="rizk-chip">ইনস্ট্যান্ট ডাউনলোড · বাংলায়</span>
				<h1><?php echo esc_html( $p->get_name() ); ?></h1>
				<?php if ( $short ) : ?><div class="rz-lead"><?php echo wp_kses_post( wpautop( $short ) ); ?></div><?php endif; ?>
				<p class="rz-funnel-price"><?php echo wp_kses_post( $p->get_price_html() ); ?></p>
				<a class="rz-btn-gold rz-funnel-cta" href="<?php echo esc_url( $url ); ?>">এখনই কিনুন</a>
				<p class="rz-small">bKash / Nagad-এ পেমেন্ট · পেমেন্টের পর ডাউনলোড লিংক · বাংলায় সাপোর্ট</p>
			</div>
			<?php if ( $img ) : ?><div class="rz-funnel-art"><?php echo $img; // phpcs:ignore ?></div><?php endif; ?>
		</div>
	</section>
	<?php if ( $long ) : ?>
	<section class="rz-section rz-funnel-details">
		<div class="rz-wrap rz-funnel-body"><h2>ভেতরে কী আছে</h2><?php echo wp_kses_post( wpautop( $long ) ); ?>
			<p><a class="rz-btn-gold rz-funnel-cta" href="<?php echo esc_url( $url ); ?>">অর্ডার করুন — <?php echo wp_kses_post( wc_price( $p->get_price() ) ); ?></a></p>
		</div>
	</section>
	<?php endif; ?>
	<div class="rz-funnel-bar"><span><?php echo wp_kses_post( $p->get_price_html() ); ?></span><a class="rz-btn-gold" href="<?php echo esc_url( $url ); ?>">এখনই কিনুন</a></div>
	<?php
	return ob_get_clean();
}

/** Bangla for variable-product UI strings. */
add_filter( 'gettext', function ( $t, $text, $domain ) {
	if ( 'woocommerce' !== $domain ) {
		return $t;
	}
	static $map = array(
		'Choose an option'  => 'একটি অপশন বেছে নিন',
		'Clear'             => 'মুছুন',
		'Clear options'     => 'অপশন মুছুন',
		'Select options'    => 'অপশন বেছে নিন',
		'Select an option'  => 'একটি অপশন বেছে নিন',
		'This product has multiple variants. The options may be chosen on the product page' => 'এই প্রোডাক্টের একাধিক অপশন আছে। প্রোডাক্ট পেজে অপশন বেছে নিন',
		'Please select some product options before adding this product to your cart.' => 'কার্টে যোগ করার আগে অপশন বেছে নিন।',
		'Sorry, this product is unavailable. Please choose a different combination.' => 'দুঃখিত, এই অপশনটি পাওয়া যাচ্ছে না। অন্য অপশন বেছে নিন।',
		'Price range: %1$s through %2$s' => 'দাম: %1$s থেকে %2$s',
	);
	return isset( $map[ $text ] ) ? $map[ $text ] : $t;
}, 20, 3 );

/** Breadcrumb "Home". */
add_filter( 'gettext_with_context', function ( $t, $text, $context, $domain ) {
	return ( 'woocommerce' === $domain && 'Home' === $text && 'breadcrumb' === $context ) ? 'হোম' : $t;
}, 20, 4 );

/* ---------- Admin: Appearance > Rizk Setup ---------- */

add_action( 'admin_menu', function () {
	add_theme_page( 'Rizk Setup', 'Rizk Setup', 'manage_options', 'rizk-setup', 'rizk_setup_page' );
} );

add_action( 'admin_post_rizk_setup', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed' );
	}
	check_admin_referer( 'rizk_setup' );
	$variant = sanitize_key( $_POST['rizk_variant'] ?? 'store' );
	$product = absint( $_POST['rizk_funnel_product'] ?? 0 );
	update_option( 'rizk_whatsapp', preg_replace( '/[^0-9+]/', '', (string) wp_unslash( $_POST['rizk_whatsapp'] ?? '' ) ) );
	$log = rizk_run_setup( $variant, $product, ! empty( $_POST['rizk_demo'] ) );
	set_transient( 'rizk_setup_log', $log, 60 );
	wp_safe_redirect( admin_url( 'themes.php?page=rizk-setup&done=1' ) );
	exit;
} );

function rizk_setup_page() {
	$log = get_transient( 'rizk_setup_log' );
	?>
	<div class="wrap">
		<h1>Rizk Setup</h1>
		<p>সাইটের ধরন বেছে নিন। সেটআপ চালালে দরকারি পেজ (শপ, কার্ট, চেকআউট, অ্যাকাউন্ট, হোম) তৈরি হয় ও WooCommerce সেটিংস ঠিক হয়। আবার চালালে কিছু ডুপ্লিকেট হয় না।</p>
		<?php if ( $log ) : ?><div class="notice notice-success"><p><?php echo wp_kses_post( implode( '<br>', (array) $log ) ); ?></p></div><?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="rizk_setup"><?php wp_nonce_field( 'rizk_setup' ); ?>
			<table class="form-table" role="presentation">
				<tr><th>সাইটের ধরন</th><td>
					<?php foreach ( RIZK_VARIANTS as $k => $label ) : ?>
						<label style="display:block;margin:4px 0"><input type="radio" name="rizk_variant" value="<?php echo esc_attr( $k ); ?>" <?php checked( rizk_variant(), $k ); ?>> <?php echo esc_html( $label . " ($k)" ); ?></label>
					<?php endforeach; ?>
				</td></tr>
				<tr><th><label for="rizk_funnel_product">ফানেলের প্রোডাক্ট</label></th><td>
					<select name="rizk_funnel_product" id="rizk_funnel_product"><option value="0">— সর্বশেষ প্রোডাক্ট —</option>
					<?php foreach ( function_exists( 'wc_get_products' ) ? wc_get_products( array( 'status' => 'publish', 'limit' => 200 ) ) : array() as $p ) : ?>
						<option value="<?php echo (int) $p->get_id(); ?>" <?php selected( (int) get_option( 'rizk_funnel_product' ), $p->get_id() ); ?>><?php echo esc_html( $p->get_name() ); ?></option>
					<?php endforeach; ?></select>
					<p class="description">শুধু ফানেল ধরনে ব্যবহার হয়।</p></td></tr>
				<tr><th><label for="rizk_whatsapp">WhatsApp নম্বর</label></th><td><input type="text" id="rizk_whatsapp" name="rizk_whatsapp" value="<?php echo esc_attr( get_option( 'rizk_whatsapp', '' ) ); ?>" placeholder="8801XXXXXXXXX" class="regular-text"><p class="description">থ্যাংক-ইউ পেজের সাহায্য বাটনে দেখাবে। ফাঁকা রাখলে বাটন লুকানো থাকবে।</p></td></tr>
				<tr><th>ডেমো প্রোডাক্ট</th><td><label><input type="checkbox" name="rizk_demo" value="1"> কোনো প্রোডাক্ট না থাকলে একটি ডেমো প্রোডাক্ট তৈরি করুন</label></td></tr>
			</table>
			<?php submit_button( 'সেটআপ চালান' ); ?>
		</form>
	</div>
	<?php
}

/* ---------- Setup routine (admin page + WP-CLI) ---------- */

/**
 * Idempotent setup. Returns log lines.
 */
function rizk_run_setup( $variant, $product_id = 0, $demo = false ) {
	$log = array();
	if ( ! isset( RIZK_VARIANTS[ $variant ] ) ) {
		return array( "Unknown variant: $variant" );
	}
	update_option( 'rizk_variant', $variant );
	$log[] = 'Variant: ' . $variant;

	if ( ! function_exists( 'WC' ) ) {
		$log[] = 'WooCommerce is not active: pages and shop settings skipped.';
		return $log;
	}

	$pages = array(
		'home'      => array( 'হোম', '', 'page_on_front' ),
		'shop'      => array( 'সব প্রোডাক্ট', '', 'woocommerce_shop_page_id' ),
		'cart'      => array( 'কার্ট', '<!-- wp:woocommerce/cart /-->', 'woocommerce_cart_page_id' ),
		'checkout'  => array( 'চেকআউট', '<!-- wp:woocommerce/checkout /-->', 'woocommerce_checkout_page_id' ),
		'my-account'=> array( 'আমার অ্যাকাউন্ট', '<!-- wp:shortcode -->[woocommerce_my_account]<!-- /wp:shortcode -->', 'woocommerce_myaccount_page_id' ),
	);
	foreach ( $pages as $slug => $def ) {
		$opt = $def[2] ?? '';
		$id  = $opt ? (int) get_option( $opt ) : 0;
		if ( ! $id || 'publish' !== get_post_status( $id ) ) {
			$existing = get_page_by_path( $slug );
			$id       = $existing ? $existing->ID : wp_insert_post( array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => $slug,
				'post_title'   => $def[0],
				'post_content' => $def[1],
			) );
			$log[] = ( $existing ? 'Found' : 'Created' ) . " page /$slug/ (#$id)";
		}
		if ( $opt && $id ) {
			update_option( $opt, $id );
		}
		$front = (int) get_option( 'page_on_front' );
		if ( 'home' === $slug && $id && ( 'page' !== get_option( 'show_on_front' ) || ! $front || 'publish' !== get_post_status( $front ) ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $id );
		}
	}

	// Digital-shop defaults (BDT, guest checkout, downloads open right after payment, protected files).
	update_option( 'woocommerce_currency', 'BDT' );
	update_option( 'woocommerce_enable_guest_checkout', 'yes' );
	update_option( 'woocommerce_downloads_grant_access_after_payment', 'yes' );
	if ( 'redirect' === get_option( 'woocommerce_file_download_method' ) ) {
		update_option( 'woocommerce_file_download_method', 'force' );
	}
	$log[] = 'WooCommerce: BDT, guest checkout, download access after payment.';

	if ( $demo && ! wc_get_products( array( 'status' => 'publish', 'limit' => 1, 'return' => 'ids' ) ) ) {
		$product_id = 'variable' === $variant ? rizk_demo_variable_product() : rizk_demo_simple_product();
		$log[]      = "Created demo product #$product_id (add the real file under Downloadable files).";
	}
	if ( 'funnel' === $variant ) {
		update_option( 'rizk_funnel_product', (int) $product_id );
		$p     = rizk_funnel_product();
		$log[] = $p ? 'Funnel product: ' . $p->get_name() . ' (#' . $p->get_id() . ')' : 'Funnel product: none yet — publish a product.';
	}
	flush_rewrite_rules( false );
	return $log;
}

function rizk_demo_simple_product() {
	$p = new WC_Product_Simple();
	$p->set_name( 'ডেমো প্রিন্টেবল প্যাক' );
	$p->set_status( 'publish' );
	$p->set_virtual( true );
	$p->set_regular_price( '299' );
	$p->set_short_description( 'প্রিন্ট করে ব্যবহারযোগ্য অ্যাক্টিভিটি শিট। পেমেন্টের পর ডাউনলোড।' );
	$p->set_description( "এখানে প্যাকের বিস্তারিত লিখুন: কত পৃষ্ঠা, কোন বয়সের জন্য, কী কী থাকছে।" );
	return $p->save();
}

function rizk_demo_variable_product() {
	$attr = new WC_Product_Attribute();
	$attr->set_name( 'ফরম্যাট' );
	$attr->set_options( array( 'PDF', 'এডিটেবল' ) );
	$attr->set_visible( true );
	$attr->set_variation( true );

	$p = new WC_Product_Variable();
	$p->set_name( 'ডেমো ওয়ার্কশিট প্যাক (ফরম্যাটসহ)' );
	$p->set_status( 'publish' );
	$p->set_short_description( 'PDF বা এডিটেবল ফরম্যাট বেছে নিন।' );
	$p->set_attributes( array( $attr ) );
	$id = $p->save();
	foreach ( array( 'PDF' => '199', 'এডিটেবল' => '399' ) as $opt => $price ) {
		$v = new WC_Product_Variation();
		$v->set_parent_id( $id );
		$v->set_attributes( array( sanitize_title( 'ফরম্যাট' ) => $opt ) );
		$v->set_virtual( true );
		$v->set_regular_price( $price );
		$v->set_status( 'publish' );
		$v->save();
	}
	WC_Product_Variable::sync( $id );
	return $id;
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Set up the site as one of the Rizk variants.
	 *
	 * ## OPTIONS
	 * --variant=<variant>
	 * : store | funnel | variable
	 * [--product=<id>]
	 * : Product sold by the funnel variant.
	 * [--demo]
	 * : Create a demo product if the shop has none.
	 *
	 * ## EXAMPLES
	 *     wp rizk setup --variant=funnel --product=53
	 */
	WP_CLI::add_command( 'rizk setup', function ( $args, $assoc ) {
		foreach ( rizk_run_setup( $assoc['variant'] ?? 'store', (int) ( $assoc['product'] ?? 0 ), ! empty( $assoc['demo'] ) ) as $line ) {
			WP_CLI::log( $line );
		}
		WP_CLI::success( 'Done.' );
	} );
}
