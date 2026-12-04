const test = require('node:test');
const assert = require('node:assert');
const { convert } = require('../scripts/block-converter');
const site = require('../content/site');
const { readTheme, fs, path } = require('./helpers');

const REQUIRED_PAGES = [
  'home', 'dawat', 'hatekhori', 'noor-kids', 'shop', 'how-to-order', 'order-status',
  'about', 'contact', 'faq', 'refund-delivery-policy', 'privacy-policy', 'terms', 'free-sample',
];
const REQUIRED_PRODUCTS = {
  'digital-biyer-card': 299, 'gaye-holud-dawat-card': 299, 'akika-dawat-card': 299,
  'biyer-dawat-video': 699, 'walima-dawat-card': 299, 'boubhat-dawat-card': 299,
  'akd-dawat-card': 299, 'jonmodin-dawat-card': 299, 'milad-dawat-card': 249,
  'iftar-dawat-card': 249, 'bangla-bornomala-tracing-worksheet': 199,
  'chotoder-dua-chart': 129, 'ramadan-family-bundle': 399,
};

// ---- converter ----
test('converter turns headings, lists and paragraphs into balanced block markup', () => {
  const out = convert('## শিরোনাম\n\nঅনুচ্ছেদ **গাঢ়**\n\n- এক\n- দুই\n\n1. প্রথম\n2. দ্বিতীয়');
  assert.match(out, /<!-- wp:heading \{"level":2\} -->\n<h2>শিরোনাম<\/h2>/);
  assert.match(out, /<strong>গাঢ়<\/strong>/);
  assert.match(out, /<!-- wp:list -->\n<ul><li>এক<\/li><li>দুই<\/li><\/ul>/);
  assert.match(out, /<!-- wp:list \{"ordered":true\} -->\n<ol>/);
  assert.strictEqual((out.match(/<!-- wp:/g) || []).length, (out.match(/<!-- \/wp:/g) || []).length);
});

test('converter escapes HTML in copy and builds buttons and FAQ blocks', () => {
  const out = convert('ফাঁকা <script> & "x"\n\n[[button|অর্ডার করুন|/dawat/]]\n\n[[faq|প্রশ্ন?|উত্তর।]]');
  assert.ok(!out.includes('<script>'));
  assert.match(out, /href="\/dawat\/">অর্ডার করুন<\/a>/);
  assert.match(out, /<!-- wp:details \{"summary":"প্রশ্ন\?"\} -->/);
  assert.match(out, /<summary>প্রশ্ন\?<\/summary>/);
});

test('converter keeps shortcodes intact', () => {
  const out = convert('[[shortcode|[products limit="24"]]]');
  assert.match(out, /\[products limit="24"\]/);
});

// ---- content inventory ----
test('every required page exists with a title and body', () => {
  const slugs = site.pages.map((p) => p.slug);
  for (const s of REQUIRED_PAGES) {
    assert.ok(slugs.includes(s), 'missing page ' + s);
  }
  for (const p of site.pages) {
    assert.ok(p.title && p.body, p.slug);
  }
});

test('every required product exists at the planned price', () => {
  const byslug = Object.fromEntries(site.products.map((p) => [p.slug, p]));
  for (const [slug, price] of Object.entries(REQUIRED_PRODUCTS)) {
    assert.ok(byslug[slug], 'missing product ' + slug);
    assert.strictEqual(byslug[slug].price, String(price), slug);
    assert.ok(byslug[slug].name && byslug[slug].short && byslug[slug].body, slug);
  }
});

test('SEO meta descriptions stay within a sensible length', () => {
  for (const p of [...site.pages, ...site.products]) {
    if (!p.metaDescription) continue;
    const n = [...p.metaDescription].length;
    assert.ok(n >= 60 && n <= 170, `${p.slug} meta length ${n}`);
  }
});

// ---- compliance and honesty rules from the content plan ----
const allBodies = () => [...site.pages, ...site.products].map((p) => ({ slug: p.slug, text: p.body || p.content || '' }));

test('no invented reviews or placeholder review blocks are published', () => {
  for (const { slug, text } of allBodies()) {
    assert.ok(!/placeholder — replace with real reviews/.test(text), slug);
  }
});

test('no fake discounts such as "90% off"', () => {
  for (const { slug, text } of allBodies()) {
    assert.doesNotMatch(text, /৯০%\s*ছাড়|90%\s*off/i, slug);
  }
});

test('payment copy never tells customers to use Cash Out', () => {
  for (const { slug, text } of allBodies()) {
    assert.doesNotMatch(text, /Cash Out/i, slug);
  }
});

test('DBID line is hidden until a real DBID number exists', () => {
  const footer = readTheme('parts/footer.html');
  assert.doesNotMatch(footer, /DBID:\s*\[/);
  for (const { slug, text } of allBodies()) {
    assert.doesNotMatch(text, /DBID:\s*\[/, slug);
  }
});

test('every page that makes a delivery promise also keeps the 72-hour complaint promise on contact', () => {
  const contact = site.pages.find((p) => p.slug === 'contact');
  assert.match(contact.body, /৭২ ঘণ্টা/);
});

test('free sample and landing pages do not claim a price of zero', () => {
  for (const p of site.products) assert.ok(Number(p.price) > 0, p.slug);
});

// ---- theme links line up with the page slugs ----
test('footer and header links point at pages that exist in the content', () => {
  const slugs = new Set(site.pages.map((p) => p.slug).concat(site.products.map((p) => 'product/' + p.slug)));
  for (const part of ['parts/footer.html', 'parts/header.html']) {
    const hrefs = [...readTheme(part).matchAll(/href="\/([^"#?]+?)\/?"/g)].map((m) => m[1]);
    for (const h of hrefs) {
      if (h.startsWith('wa.me')) continue;
      assert.ok(slugs.has(h) || h.startsWith('product/') || h === 'checkout', part + ' -> /' + h);
    }
  }
});
