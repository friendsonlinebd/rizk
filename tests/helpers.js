const fs = require('fs');
const path = require('path');
const THEME = path.join(__dirname, '..', 'wp-content', 'themes', 'rizk-noor');
const readTheme = (p) => fs.readFileSync(path.join(THEME, p), 'utf8');
const themeJson = () => JSON.parse(readTheme('theme.json'));
const color = (slug) => {
  const c = themeJson().settings.color.palette.find((p) => p.slug === slug);
  if (!c) throw new Error('missing palette slug: ' + slug);
  return c.color;
};
const lum = (hex) => {
  const n = hex.replace('#', '');
  const [r, g, b] = [0, 2, 4].map((i) => parseInt(n.slice(i, i + 2), 16) / 255)
    .map((v) => (v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4));
  return 0.2126 * r + 0.7152 * g + 0.0722 * b;
};
const ratio = (a, b) => {
  const [x, y] = [lum(a), lum(b)].sort((p, q) => q - p);
  return (x + 0.05) / (y + 0.05);
};
module.exports = { THEME, THEME_DIR: THEME, readTheme, themeJson, color, ratio, fs, path };
