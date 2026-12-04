<?php
/**
 * Creates the Contact Form 7 forms and configures the manual bKash/Nagad
 * payment instructions (Direct bank transfer). The CodeCareBD gateway is
 * left untouched.
 * Run with: wp eval-file scripts/seed-forms-payments.php
 * Idempotent: forms are matched by title.
 */

if (!defined('ABSPATH')) {
	fwrite(STDERR, "Run via wp eval-file.\n");
	exit(1);
}

if (!post_type_exists('wpcf7_contact_form')) {
	WP_CLI::error('Contact Form 7 is not active.');
}

$admin_email = get_option('admin_email');

$forms = [
	'contact' => [
		'title' => 'যোগাযোগ ফর্ম',
		'form'  => implode("\n", [
			'<div class="rz-form">',
			'<label>আপনার নাম *' . "\n" . '[text* your-name placeholder "আপনার নাম"]</label>',
			'<label>WhatsApp নম্বর *' . "\n" . '[tel* your-phone placeholder "01XXXXXXXXX"]</label>',
			'<label>ইমেইল' . "\n" . '[email your-email placeholder "name@example.com"]</label>',
			'<label>বিষয়' . "\n" . '[select your-subject "অর্ডার সম্পর্কে প্রশ্ন" "পেমেন্ট সমস্যা" "ফাইল পাইনি / খুলছে না" "অভিযোগ" "অন্যান্য"]</label>',
			'<label>অর্ডার নম্বর (থাকলে)' . "\n" . '[text your-order placeholder "RD-XXXX"]</label>',
			'<label>বার্তা *' . "\n" . '[textarea* your-message]</label>',
			'[submit "পাঠান"]',
			'</div>',
		]),
		'subject' => 'নতুন যোগাযোগ: [your-subject]',
		'body'    => "নাম: [your-name]\nWhatsApp: [your-phone]\nইমেইল: [your-email]\nঅর্ডার নম্বর: [your-order]\n\nবার্তা:\n[your-message]",
		'success' => 'ধন্যবাদ। আমরা ২৪ ঘণ্টার মধ্যে জবাব দেব, অভিযোগ হলে ৭২ ঘণ্টার মধ্যে।',
	],
	'free-sample' => [
		'title' => 'ফ্রি নমুনা',
		'form'  => implode("\n", [
			'<div class="rz-form">',
			'<label>আপনার নাম *' . "\n" . '[text* your-name placeholder "আপনার নাম"]</label>',
			'<label>WhatsApp নম্বর *' . "\n" . '[tel* your-phone placeholder "01XXXXXXXXX"]</label>',
			'<label>ইমেইল (ফাইলের কপি পেতে)' . "\n" . '[email your-email placeholder "name@example.com"]</label>',
			'<label>নমুনা বেছে নিন' . "\n" . '[checkbox your-samples "হাতেখড়ি" "Noor Kids" "রমজান"]</label>',
			'<label>সন্তানের বয়স (ঐচ্ছিক)' . "\n" . '[radio your-age "৩–৪" "৫–৬" "৭–৮"]</label>',
			'[acceptance your-consent]নতুন প্যাক আর অফারের খবর WhatsApp-এ পেতে চাই। যেকোনো সময় বন্ধ করা যাবে।[/acceptance]',
			'[submit "নমুনা পাঠান"]',
			'</div>',
		]),
		'subject' => 'ফ্রি নমুনা অনুরোধ: [your-name]',
		'body'    => "নাম: [your-name]\nWhatsApp: [your-phone]\nইমেইল: [your-email]\nনমুনা: [your-samples]\nবয়স: [your-age]\nপ্রচারমূলক খবর: [your-consent]",
		'success' => 'ধন্যবাদ! নমুনা ফাইলের লিংক ইমেইলে ও WhatsApp-এ পাঠানো হবে।',
	],
];

foreach ($forms as $key => $f) {
	$existing = get_posts([
		'post_type'   => 'wpcf7_contact_form',
		'title'       => $f['title'],
		'post_status' => 'any',
		'numberposts' => 1,
	]);
	$id = $existing ? $existing[0]->ID : wp_insert_post([
		'post_type'   => 'wpcf7_contact_form',
		'post_status' => 'publish',
		'post_title'  => $f['title'],
	]);
	update_post_meta($id, '_form', $f['form']);
	update_post_meta($id, '_mail', [
		'active'             => true,
		'subject'            => $f['subject'],
		'sender'             => get_bloginfo('name') . ' <wordpress@localhost>',
		'recipient'          => $admin_email,
		'body'               => $f['body'],
		'additional_headers' => 'Reply-To: [your-email]',
		'attachments'        => '',
		'use_html'           => false,
		'exclude_blank'      => false,
	]);
	update_post_meta($id, '_messages', [
		'mail_sent_ok' => $f['success'],
		'mail_sent_ng' => 'বার্তা পাঠানো যায়নি। আবার চেষ্টা করুন বা WhatsApp-এ লিখুন।',
		'validation_error' => 'লাল চিহ্নিত ঘরগুলো পূরণ করুন।',
		'invalid_required' => 'এই ঘরটি পূরণ করা বাধ্যতামূলক।',
	]);
	update_post_meta($id, '_additional_settings', '');
	update_post_meta($id, '_locale', 'bn_BD');
	WP_CLI::log("form: {$f['title']} -> $id");
}

// Manual bKash/Nagad instructions, shown at checkout as Direct bank transfer.
$bacs = [
	'enabled'          => 'yes',
	'title'            => 'bKash / Nagad (Send Money)',
	'description'      => 'bKash বা Nagad অ্যাপ থেকে নিচের নম্বরে Send Money করুন। চেকআউটে TrxID লিখে অর্ডার নিশ্চিত করুন। পেমেন্ট যাচাইয়ের পর ফাইল পাবেন।',
	'instructions'     => "১. bKash/Nagad অ্যাপে Send Money চাপুন।\n২. নম্বর: [01XXXXXXXXX]\n৩. মোট টাকা লিখুন।\n৪. Reference-এ আপনার মোবাইল নম্বরের শেষ ৪ সংখ্যা লিখুন।\n৫. TrxID নিশ্চিতকরণ SMS থেকে কপি করে চেকআউটে দিন।",
	'account_details'  => [
		[
			'account_name'   => 'রিযক ডিজিটাল',
			'account_number' => '01XXXXXXXXX',
			'sort_code'      => '',
			'bank_name'      => 'bKash / Nagad',
			'iban'           => '',
			'bic'            => '',
		],
	],
];
update_option('woocommerce_bacs_settings', $bacs);
WP_CLI::log('payment: manual bKash/Nagad instructions saved (Direct bank transfer)');

WP_CLI::success('Forms and manual payment instructions configured.');
