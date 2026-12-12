# Rizk Digital — working instructions (read first, every session)

Bangla digital-products shop. WordPress block theme `wp-content/themes/rizk-noor` + WooCommerce (blocks cart/checkout), manual bKash/Nagad payment with TrxID.
Live dev site: https://dev.iotbangladesh.com (local Laragon site is usually NOT running — `rizk.test` is dead; test on the dev site).

## Always do, in this order
1. **Read `docs/PLAN.md` and `CHANGELOG.md`** before changing anything. Keep the plan current: tick items you finish, add new ones you discover.
2. **After every change**, add a dated entry to `CHANGELOG.md` (what / why / files). Never skip it, even for one-line CSS edits.
3. Update the user's memory (`~/.claude/projects/D--laragon-www-rizk/memory/`) when you learn something durable (preferences, decisions, gotchas).
4. Use the skill `.claude/skills/rizk-mobile-qa` for any UI/mobile work.

## Rules the owner has set
- **Mobile first.** Check every UI change at 375px wide. No horizontal scroll, tap targets >= 44px, inputs 16px font.
- Hamburger menu is on the **right** of the header; order is cart, then menu. WhatsApp pill is hidden on mobile (floating button covers it).
- UI language is **Bangla**. Translate any English that reaches customers.
- **Do not touch** contact and policy pages (`/contact/`, `/faq/`, `/about/`, `/refund-delivery-policy/`, `/privacy-policy/`, `/terms/`). They hold placeholders like `[01XXXXXXXXX]` the owner will fill in. Leave placeholders as they are.
- Never place real orders. Cart add/remove tests are fine on the dev site; never submit "Place Order".
- Commit only when asked.

## Architecture notes
- Styles: `rizk-noor/style.css` (append new rules at the end, grouped under a comment; theme tokens are CSS vars from `theme.json`).
- PHP: `functions.php` loads `inc/orders.php` (payment, Buy now, Bangla strings), `inc/security.php`, `inc/seo.php`.
- Bangla strings: PHP `gettext` map and cart/checkout `render_block` map in `inc/orders.php`; React blocks (cart/checkout) are translated by the inline JS in `wp_footer` in the same file. Add new strings to the right map.
- Templates in `templates/`, header/footer in `parts/`. There is no single-product template: WooCommerce's default renders `div.product` directly under `.wp-site-blocks`.
- Tests: `npm test` (tokens, typography, structure, content) from the repo root.
- Deploy: dev.iotbangladesh.com runs on the Contabo VPS (`ssh contabo`, Docker project `~/workspace/rizq`, container `rizq-web-1`, Redis in `rizq-redis-1`). Commit, then `git archive HEAD wp-content/themes/rizk-noor | ssh contabo '...copy into ~/workspace/rizq/wordpress/wp-content/themes/rizk-noor, chown www-data'` (full command in CHANGELOG). WP-CLI: `docker exec rizq-web-1 wp --allow-root --path=/var/www/html`. Bump `Version:` in style.css on every CSS change (Cloudflare caches it).
- Variants: one theme, `rizk_variant` = store | funnel | variable (`inc/variants.php`, `docs/VARIANTS.md`). Dev stays on `store`. Releases: tag `vX.Y.Z` = GitHub Actions ZIP; client sites update via `inc/updater.php`.
- Growth plan + owner credential TODOs: `docs/GROWTH.md`, reports in `reports/`.
