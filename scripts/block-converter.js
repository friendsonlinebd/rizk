// Converts the small markdown dialect used in content/site.js into Gutenberg block markup.
//   ## Heading      -> core/heading level 2
//   ### Heading     -> core/heading level 3
//   - item / 1. item -> list
//   > note          -> paragraph with class rizk-note
//   [[button|Text|/url]]      -> button
//   [[faq|Question|Answer]]   -> details (FAQ shown on the page)
//   [[chip|Text]]             -> chip paragraph
//   [[shortcode|[tag ...]]]   -> shortcode block
//   **bold** inside any text  -> <strong>
// Anything else is a paragraph.

function esc(s) {
  return s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

// Inline tokens inside a sentence or list item become links and chips; whole-line tokens become blocks.
function inline(s) {
  return esc(s)
    .replace(/\[\[button\|([^|\[\]]+)\|([^\[\]]+)\]\]/g, '<a class="rizk-inline-btn" href="$2">$1</a>')
    .replace(/\[\[chip\|([^\[\]]+)\]\]/g, '<span class="rizk-chip">$1</span>')
    .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
}

function para(text, className) {
  if (className) {
    return `<!-- wp:paragraph {"className":"${className}"} -->\n<p class="${className}">${inline(text)}</p>\n<!-- /wp:paragraph -->`;
  }
  return `<!-- wp:paragraph -->\n<p>${inline(text)}</p>\n<!-- /wp:paragraph -->`;
}

// "## Title {#anchor}" sets a heading anchor (used by in-page buttons).
function heading(text, level) {
  const m = text.match(/^(.*?)\s*\{#([\w-]+)\}\s*$/);
  const label = m ? m[1] : text;
  const anchor = m ? m[2] : '';
  const attrs = anchor ? `{"level":${level},"anchor":"${anchor}"}` : `{"level":${level}}`;
  const idAttr = anchor ? ` id="${anchor}"` : '';
  return `<!-- wp:heading ${attrs} -->\n<h${level}${idAttr}>${inline(label)}</h${level}>\n<!-- /wp:heading -->`;
}

function list(items, ordered) {
  const tag = ordered ? 'ol' : 'ul';
  const attrs = ordered ? ' {"ordered":true}' : '';
  const lis = items.map((i) => `<li>${inline(i)}</li>`).join('');
  return `<!-- wp:list${attrs} -->\n<${tag}>${lis}</${tag}>\n<!-- /wp:list -->`;
}

function button(text, url) {
  return `<!-- wp:buttons -->\n<div class="wp-block-buttons"><!-- wp:button -->\n<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="${esc(url)}">${inline(text)}</a></div>\n<!-- /wp:button --></div>\n<!-- /wp:buttons -->`;
}

function faq(question, answer) {
  const summary = JSON.stringify(question).replace(/--/g, '\\u002d\\u002d');
  return `<!-- wp:details {"summary":${summary}} -->\n<details class="wp-block-details"><summary>${inline(question)}</summary>\n${para(answer)}\n</details>\n<!-- /wp:details -->`;
}

function shortcode(code) {
  return `<!-- wp:shortcode -->\n${code}\n<!-- /wp:shortcode -->`;
}

function convert(md) {
  const out = [];
  let items = [];
  let ordered = false;

  const flushList = () => {
    if (items.length) out.push(list(items, ordered));
    items = [];
    ordered = false;
  };

  for (const raw of md.split('\n')) {
    const line = raw.trim();
    if (line === '') { flushList(); continue; }

    let m;
    if ((m = line.match(/^- (.*)$/))) {
      if (items.length && ordered) flushList();
      ordered = false;
      items.push(m[1]);
      continue;
    }
    if ((m = line.match(/^\d+\. (.*)$/))) {
      if (items.length && !ordered) flushList();
      ordered = true;
      items.push(m[1]);
      continue;
    }
    flushList();

    if ((m = line.match(/^\[\[button\|([^\[\]|]+)\|([^\[\]]+)\]\]$/))) { out.push(button(m[1], m[2])); continue; }
    if ((m = line.match(/^\[\[faq\|(.+?)\|(.+?)\]\]$/))) { out.push(faq(m[1], m[2])); continue; }
    if ((m = line.match(/^\[\[shortcode\|(.+)\]\]$/))) { out.push(shortcode(m[1])); continue; }
    if ((m = line.match(/^### (.*)$/))) { out.push(heading(m[1], 3)); continue; }
    if ((m = line.match(/^## (.*)$/))) { out.push(heading(m[1], 2)); continue; }
    if ((m = line.match(/^> (.*)$/))) { out.push(para(m[1], 'rizk-note')); continue; }
    out.push(para(line));
  }
  flushList();
  return out.join('\n\n');
}

module.exports = { convert, esc, inline };
