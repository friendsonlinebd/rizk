const test = require('node:test');
const assert = require('node:assert');
const { themeJson, readTheme, fs, path, THEME } = require('./helpers');

test('theme.json is schema v3 with fluid type and spacing scale', () => {
  const t = themeJson();
  assert.strictEqual(t.version, 3);
  assert.ok(t.settings.typography.fluid);
  const slugs = t.settings.spacing.spacingSizes.map((s) => s.slug);
  for (const s of ['20', '30', '40', '50', '60', '70', '80']) assert.ok(slugs.includes(s), s);
});

test('radius and card shadow tokens exist', () => {
  const t = themeJson();
  assert.ok(t.settings.shadow.presets.find((s) => s.slug === 'card'));
  assert.strictEqual(t.settings.custom.radius.input, '8px');
  assert.strictEqual(t.settings.custom.radius.card, '12px');
});

test('required block templates exist', () => {
  for (const f of ['index', 'front-page', 'page', 'single', '404', 'page-landing', 'page-how-to-order']) {
    assert.ok(fs.existsSync(path.join(THEME, 'templates', f + '.html')), f);
  }
  for (const f of ['header', 'footer']) assert.ok(fs.existsSync(path.join(THEME, 'parts', f + '.html')), f);
});

test('templates registered in theme.json customTemplates', () => {
  const names = themeJson().customTemplates.map((c) => c.name);
  assert.ok(names.includes('page-landing') && names.includes('page-how-to-order'));
});

const patterns = ['hero', 'how-it-works', 'sticky-order-bar', 'payment-instructions', 'order-status', 'faq', 'trust-chips'];
for (const p of patterns) {
  test(`pattern ${p} exists with header and Bangla copy`, () => {
    const f = readTheme(`patterns/${p}.php`);
    assert.match(f, new RegExp('Slug:\\s*rizk-noor/' + p + '\\s'));
    assert.match(f, /[ঀ-৿]/);
  });
}

// The owner asked for one hero slider (v1.1.6, inc/hero-slider.php); third-party carousels stay banned.
test('no third-party carousel libraries in the theme', () => {
  const walk = (d) => fs.readdirSync(d, { withFileTypes: true }).flatMap((e) => e.isDirectory() ? walk(path.join(d, e.name)) : [path.join(d, e.name)]);
  for (const f of walk(THEME).filter((x) => /\.(html|php|css|js)$/.test(x))) {
    assert.doesNotMatch(fs.readFileSync(f, 'utf8'), /swiper|slick-carousel|owl-carousel|splide|glide\.js/i, f);
  }
});

test('footer has phone, Dhaka, legal links, payment methods and the 72-hour promise', () => {
  const f = readTheme('parts/footer.html');
  for (const s of ['ঢাকা', '/terms/', '/privacy-policy/', '/refund-delivery-policy/', 'bKash', 'Nagad', '৭২ ঘণ্টা']) assert.ok(f.includes(s), s);
});

test('header has menu navigation and a wa.me WhatsApp link', () => {
  const h = readTheme('parts/header.html');
  assert.match(h, /wp:navigation/);
  assert.match(h, /wa\.me/);
});

test('payment pattern: Copy button, correct Send Money wording, no Cash Out instruction, ref = order number', () => {
  const p = readTheme('patterns/payment-instructions.php');
  assert.match(p, /Send Money/);
  assert.match(p, /Copy|কপি/);
  assert.doesNotMatch(p, /Cash Out/i);
  assert.match(p, /অর্ডার নম্বর/);
});

test('order status pattern covers three states', () => {
  const p = readTheme('patterns/order-status.php');
  for (const s of ['পেমেন্ট যাচাই হচ্ছে', 'ডিজাইন চলছে', 'ডেলিভারি সম্পন্ন']) assert.ok(p.includes(s), s);
});

test('no "90% off" style exaggeration', () => {
  for (const p of fs.readdirSync(path.join(THEME, 'patterns'))) {
    assert.doesNotMatch(readTheme('patterns/' + p), /৯০%\s*ছাড়|90%\s*off/i);
  }
});

test('functions.php preloads body font and adds a no-cache guard for checkout', () => {
  const f = readTheme('functions.php');
  assert.match(f, /rel=["']preload["']|preload/);
  assert.match(f, /is_checkout|is_cart|is_account_page/);
});

test('sub-brand style variations exist: dawat, kids, noor', () => {
  for (const v of ['dawat', 'kids', 'noor']) {
    const j = JSON.parse(readTheme(`styles/${v}.json`));
    assert.strictEqual(j.version, 3);
    assert.ok(j.title);
  }
});
