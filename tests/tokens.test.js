const test = require('node:test');
const assert = require('node:assert');
const { themeJson, color, ratio } = require('./helpers');

test('palette has the Rizk Noor tokens from the plan', () => {
  const expected = {
    base: '#FBF7EE', surface: '#FFFFFF', contrast: '#2B2B2B', muted: '#5E5E5E',
    border: '#E6DCC6', 'input-border': '#7D7158', primary: '#1F5C4A',
    'primary-dark': '#174536', accent: '#C9A227', 'accent-text': '#86650B',
    'accent-light': '#E3C565', success: '#1E7B45', warning: '#E8A317', error: '#B42318',
    dawat: '#7A1E2C', 'kids-text': '#A84A32', kids: '#E07A5F', noor: '#1E2A4A',
  };
  for (const [slug, hex] of Object.entries(expected)) {
    assert.strictEqual(color(slug).toUpperCase(), hex, slug);
  }
});

// [text, background, minimum ratio] — AA 4.5 for text, 3 for UI/large text
const pairs = [
  ['contrast', 'base', 4.5], ['primary', 'base', 4.5], ['base', 'primary', 4.5],
  ['contrast', 'accent', 4.5], ['accent-text', 'base', 4.5], ['accent-light', 'primary', 4.5],
  ['accent-light', 'noor', 4.5], ['kids-text', 'base', 4.5], ['contrast', 'kids', 4.5],
  ['dawat', 'base', 4.5], ['muted', 'base', 4.5], ['noor', 'base', 4.5],
  ['contrast', 'warning', 4.5], ['base', 'success', 4.5], ['error', 'base', 4.5],
  ['input-border', 'base', 3], ['input-border', 'surface', 3],
];
for (const [fg, bg, min] of pairs) {
  test(`contrast ${fg} on ${bg} >= ${min}`, () => {
    assert.ok(ratio(color(fg), color(bg)) >= min, `${fg}/${bg} = ${ratio(color(fg), color(bg)).toFixed(2)}`);
  });
}

test('gold and coral are never used as text colour in styles', () => {
  const t = themeJson();
  const banned = ['accent', 'kids'];
  const walk = (o, trail = []) => {
    if (o && typeof o === 'object') {
      for (const [k, v] of Object.entries(o)) {
        if (k === 'text' && typeof v === 'string') {
          for (const b of banned) assert.ok(!v.includes(`--color--${b}`) && !v.includes(`|${b}`) || v.includes('accent-'), trail.concat(k).join('.') + ' uses ' + v);
        }
        walk(v, trail.concat(k));
      }
    }
  };
  walk(t.styles);
  assert.ok(t.styles.elements.link.color.text.includes('accent-text') || t.styles.elements.link.color.text.includes('primary'));
});

test('primary button is gold fill with ink text and a dark-gold border', () => {
  const b = themeJson().styles.elements.button;
  assert.match(b.color.background, /accent/);
  assert.match(b.color.text, /contrast/);
  assert.match(JSON.stringify(b.border), /accent-text/);
});
