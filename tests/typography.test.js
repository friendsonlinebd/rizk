const test = require('node:test');
const assert = require('node:assert');
const { themeJson, readTheme, fs, path, THEME } = require('./helpers');

const families = () => themeJson().settings.typography.fontFamilies;
const fam = (slug) => families().find((f) => f.slug === slug);

test('font families: Hind Siliguri body, Tiro Bangla heading, Baloo Da 2 kids', () => {
  assert.match(fam('body-bn').fontFamily, /Hind Siliguri/);
  assert.match(fam('heading-bn').fontFamily, /Tiro Bangla/);
  assert.match(fam('kids-display').fontFamily, /Baloo Da 2/);
});

test('body fallback stack covers common Bengali system fonts', () => {
  const s = fam('body-bn').fontFamily;
  for (const f of ['Noto Sans Bengali', 'Nirmala UI', 'Vrinda', 'Kohinoor Bangla', 'sans-serif']) assert.ok(s.includes(f), f);
});

test('fonts are self-hosted woff2 with font-display swap', () => {
  for (const f of families()) {
    for (const face of f.fontFace || []) {
      assert.strictEqual(face.fontDisplay, 'swap');
      for (const src of [].concat(face.src)) assert.match(src, /^file:\.\/assets\/fonts\/.+\.woff2$/);
    }
  }
});

test('Hind Siliguri loads only weights 400 and 600; Tiro Bangla only 400', () => {
  assert.deepStrictEqual(fam('body-bn').fontFace.map((f) => String(f.fontWeight)).sort(), ['400', '600']);
  assert.ok(fam('heading-bn').fontFace.every((f) => String(f.fontWeight) === '400'));
});

test('no Inter/Playfair loaded site-wide (landing-page font budget)', () => {
  const faces = families().flatMap((f) => (f.fontFace || []).map((x) => x.fontFamily));
  assert.ok(!faces.some((n) => /Inter|Playfair/.test(n)));
});

test('base font size is at least 17px and line-height 1.7', () => {
  const sizes = themeJson().settings.typography.fontSizes;
  const base = sizes.find((s) => s.slug === 'base');
  const px = base.size.endsWith('rem') ? parseFloat(base.size) * 16 : parseFloat(base.size);
  assert.ok(px >= 17, base.size);
  assert.strictEqual(themeJson().styles.typography.lineHeight, '1.7');
});

test('Bengali rules: no letter-spacing, no synthetic bold, no break-all', () => {
  const css = readTheme('style.css');
  assert.match(css, /:lang\(bn\)[^{]*\{[^}]*letter-spacing:\s*0/);
  assert.match(css, /font-synthesis:\s*none/);
  assert.doesNotMatch(css, /break-all/);
  assert.match(css, /text-underline-offset:\s*0\.2em/);
});

test('style.css has a valid theme header', () => {
  assert.match(readTheme('style.css'), /Theme Name:\s*Rizk Noor/);
});

test('every referenced font file exists or is listed in the font manifest', () => {
  const manifest = readTheme('assets/fonts/README.md');
  for (const f of families()) for (const face of f.fontFace || []) {
    const rel = face.src[0].replace('file:./', '');
    assert.ok(fs.existsSync(path.join(THEME, rel)) || manifest.includes(path.basename(rel)), rel);
  }
});
