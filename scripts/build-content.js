// Turns content/site.js into Gutenberg markup and writes JSON for the WordPress seeder.
// Output: content/build/pages.json, content/build/products.json
'use strict';

const fs = require('fs');
const path = require('path');
const { convert } = require('./block-converter');
const site = require('../content/site');

const OUT = path.join(__dirname, '..', 'content', 'build');
fs.mkdirSync(OUT, { recursive: true });

const pages = site.pages.map((p) => ({
  slug: p.slug,
  title: p.title,
  template: p.template || '',
  seoTitle: p.seoTitle,
  metaDescription: p.metaDescription,
  noindex: false,
  content: convert(p.body),
}));

const products = site.products.map((p) => ({
  slug: p.slug,
  name: p.name,
  price: p.price,
  shortDescription: p.short,
  metaDescription: p.metaDescription || '',
  virtual: true,
  downloadable: true,
  description: convert(p.body),
}));

fs.writeFileSync(path.join(OUT, 'pages.json'), JSON.stringify(pages, null, 2), 'utf8');
fs.writeFileSync(path.join(OUT, 'products.json'), JSON.stringify(products, null, 2), 'utf8');
console.log(`wrote ${pages.length} pages and ${products.length} products to content/build`);
