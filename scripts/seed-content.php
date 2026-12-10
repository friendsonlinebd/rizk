<?php
/**
 * Seeds pages and WooCommerce products from content/build/*.json.
 * Run with: wp eval-file scripts/seed-content.php
 * Idempotent: pages and products are matched by slug and updated in place.
 */

if (!defined('ABSPATH')) {
	fwrite(STDERR, "Run via wp eval-file.\n");
	exit(1);
}

$build = dirname(__DIR__) . '/content/build';
$pages = json_decode(file_get_contents($build . '/pages.json'), true);
$products = json_decode(file_get_contents($build . '/products.json'), true);

if (!is_array($pages) || !is_array($products)) {
	WP_CLI::error('Could not read content/build JSON. Run node scripts/build-content.js first.');
}

// 1. Remove superseded pages and the sample product.
$obsolete_pages = ['refund', 'privacy', 'delivery', 'ramadan-bundle', 'dawat'];
foreach ($obsolete_pages as $slug) {
	$p = get_page_by_path($slug, OBJECT, 'page');
	if ($p) {
		wp_delete_post($p->ID, true);
		WP_CLI::log("deleted page: $slug");
	}
}
$sample = get_page_by_path('akika-dawat-green-gold', OBJECT, 'product');
if ($sample) {
	wp_delete_post($sample->ID, true);
	WP_CLI::log('deleted sample product: akika-dawat-green-gold');
}

// 2. Upsert pages.
$page_ids = [];
foreach ($pages as $p) {
	$existing = get_page_by_path($p['slug'], OBJECT, 'page');
	$template = $p['template'] !== '' ? $p['template'] : 'default';
	$args = [
		'post_type'     => 'page',
		'post_status'   => 'publish',
		'post_name'     => $p['slug'],
		'post_title'    => $p['title'],
		'post_content'  => $p['content'],
		// Set explicitly: WooCommerce's shop page carries archive-product, which WP would reject.
		'page_template' => $template,
	];
	if ($existing) {
		$args['ID'] = $existing->ID;
		$id = wp_update_post($args, true);
	} else {
		$id = wp_insert_post($args, true);
	}
	if (is_wp_error($id)) {
		WP_CLI::error("page {$p['slug']}: " . $id->get_error_message());
	}
	update_post_meta($id, '_wp_page_template', $p['template'] !== '' ? $p['template'] : 'default');
	update_post_meta($id, '_rizk_seo_title', $p['seoTitle']);
	update_post_meta($id, '_rizk_meta_description', $p['metaDescription']);
	$page_ids[$p['slug']] = $id;
	WP_CLI::log("page: {$p['slug']} -> $id");
}

// 3. Front page is the home page copy.
if (isset($page_ids['home'])) {
	update_option('show_on_front', 'page');
	update_option('page_on_front', $page_ids['home']);
}

// 4. Upsert WooCommerce products as virtual, downloadable items.
foreach ($products as $p) {
	$existing = get_page_by_path($p['slug'], OBJECT, 'product');
	$product = $existing ? wc_get_product($existing->ID) : new WC_Product_Simple();
	if (!$product) {
		WP_CLI::error("cannot load product {$p['slug']}");
	}
	$product->set_name($p['name']);
	$product->set_slug($p['slug']);
	$product->set_status('publish');
	$product->set_catalog_visibility('visible');
	$product->set_regular_price($p['price']);
	$product->set_price($p['price']);
	$product->set_virtual(true);
	$product->set_downloadable(true);
	$product->set_short_description($p['shortDescription']);
	$product->set_description($p['description']);
	$id = $product->save();
	// Category for the seeded kids/ramadan products; new products are categorised in the admin.
	$seed_cats = [
		'bangla-bornomala-tracing-worksheet' => ['hatekhori', 'হাতেখড়ি'],
		'chotoder-dua-chart'                 => ['noor-kids', 'Noor Kids'],
		'ramadan-family-bundle'              => ['ramadan', 'রমজান'],
	];
	if (isset($seed_cats[$p['slug']])) {
		list($cat_slug, $cat_name) = $seed_cats[$p['slug']];
		$term = term_exists($cat_slug, 'product_cat');
		if (!$term) {
			$term = wp_insert_term($cat_name, 'product_cat', ['slug' => $cat_slug]);
		}
		if (!is_wp_error($term)) {
			wp_set_object_terms($id, [(int) (is_array($term) ? $term['term_id'] : $term)], 'product_cat');
		}
	}
	update_post_meta($id, '_rizk_seo_title', $p['seoTitle']);
	update_post_meta($id, '_rizk_meta_description', $p['metaDescription']);
	$page_ids[$p['slug']] = $id;
	WP_CLI::log("page: {$p['slug']} -> $id");
}

// 3. Front page is the home page copy.
if (isset($page_ids['home'])) {
	update_option('show_on_front', 'page');
	update_option('page_on_front', $page_ids['home']);
}

// 4. Upsert WooCommerce products as virtual, downloadable items.
foreach ($products as $p) {
	$existing = get_page_by_path($p['slug'], OBJECT, 'product');
	$product = $existing ? wc_get_product($existing->ID) : new WC_Product_Simple();
	if (!$product) {
		WP_CLI::error("cannot load product {$p['slug']}");
	}
	$product->set_name($p['name']);
	$product->set_slug($p['slug']);
	$product->set_status('publish');
	$product->set_catalog_visibility('visible');
	$product->set_regular_price($p['price']);
	$product->set_price($p['price']);
	$product->set_virtual(true);
	$product->set_downloadable(true);
	$product->set_short_description($p['shortDescription']);
	$product->set_description($p['description']);
	$id = $product->save();
	// Category from the theme catalog (also drives the shop page filter).
	$catalog = function_exists('rizk_shop_catalog') ? rizk_shop_catalog() : [];
	$cats = function_exists('rizk_shop_categories') ? rizk_shop_categories() : [];
	if (isset($catalog[$p['slug']])) {
		$cat_slug = $catalog[$p['slug']][0];
		$term = term_exists($cat_slug, 'product_cat');
		if (!$term) {
			$term = wp_insert_term($cats[$cat_slug]['name'], 'product_cat', ['slug' => $cat_slug, 'description' => $cats[$cat_slug]['desc']]);
		}
		if (!is_wp_error($term)) {
			wp_set_object_terms($id, [(int) (is_array($term) ? $term['term_id'] : $term)], 'product_cat');
		}
	}
	update_post_meta($id, '_rizk_seo_title', $p['name'] . ' | রিযক ডিজিটাল');
	update_post_meta($id, '_rizk_meta_description', $p['metaDescription']);
	WP_CLI::log("product: {$p['slug']} -> $id");
}

// 5. Flush permalinks so product and page routes resolve.
flush_rewrite_rules(false);
WP_CLI::success(count($page_ids) . ' pages and ' . count($products) . ' products seeded.');
