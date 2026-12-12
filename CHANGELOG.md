# Changelog (newest first)

Format: date — what changed — why — files. Keep updating after every change.

## 2026-12-12 — Demo store: cover images and sample download
- What: 4 cover images (theme colours, no Bangla text since local Pillow has no complex-script shaping) and a 1-page sample PDF in `scripts/demo-assets/`; new idempotent `scripts/demo-media.php` attaches them to the ডেমো products (images #104–107 on dev) and makes them downloadable (file in protected `woocommerce_uploads/rizk-demo/`, limit 5, expiry 30 days).
- Why: the launch plan's first step is a demo-store screen recording; blank products and no file made the demo look unfinished and the delivery untestable.
- Checked: shop at 375px shows the covers, no sideways scroll; direct PDF URL returns 403. Not done (owner): bKash number/gateway, SMTP (`woocommerce_email_from_address` is still admin@rizk.test).

## 2026-12-12 — Launch and marketing plan for selling the site
- New report `reports/ওয়েবসাইট বিক্রির লঞ্চ ও মার্কেটিং প্ল্যান.md` (Bangla): segments, competitors with BDT prices, packages, 30-day content calendar, Meta ad test, lead scripts, unit economics, dated timeline to Ramadan 2027. Research notes in `research_notes/` (gitignored). No site code changed.

## 2026-12-12 — v1.3.5: product page recheck
- Rechecked the option product at 375px and desktop: buttons fine. Fixed 'Related products' (now সম্পর্কিত প্রোডাক্ট) and hid the duplicate 'অতিরিক্ত তথ্য' heading under the tab. Still English: category name 'Uncategorized' (a database value). — `inc/orders.php`, `style.css`

## 2026-12-12 — v1.3.3–1.3.4: product page buttons on phones
- Problem: on phones the 'কার্টে যোগ করুন' and 'এখনই কিনুন' buttons sat side by side and wrapped to 3 lines, and the buy button was squeezed.
- Fix: below 600px both buttons stack full width (52px tall, text on one line); 'এখনই কিনুন' (buy now) goes first; variation select 48px. Gallery capped at 280px on phones. Checked at 375px on a variable and a simple product: both buttons 335×52, no sideways scroll.
- Files: `style.css` (end of file). Not yet checked: desktop layout of the same buttons (only the phone rules changed).

## 2026-12-12 — Demo products script
- `scripts/demo-products.php`: creates 3 simple ডেমো products and 1 variable (PDF / এডিটেবল) product. Idempotent, skips existing names. Run: `wp eval-file scripts/demo-products.php --allow-root` inside `rizq-web-1`. Ran on dev (IDs 98–101). Products have no files attached yet.

## 2026-12-12 — v1.3.0–1.3.2: three site variants + release pipeline
- `inc/variants.php`: option `rizk_variant` (store / funnel / variable); Appearance > Rizk Setup page and `wp rizk setup --variant=… [--product=ID] [--demo]` (idempotent: pages, WooCommerce page IDs, BDT, guest checkout, download access after payment).
- Funnel: `templates/front-page-funnel.html`, `parts/header-funnel.html` (used on every page in funnel mode), `rizk/funnel` landing block with Buy-now links, sticky mobile buy bar, cart page redirects to checkout.
- Variable: Bangla for variation strings (option select, clear, price range, breadcrumb Home). Buy now with a chosen variation tested on dev (199৳ variation reached checkout).
- `inc/updater.php`: theme updates from GitHub Releases (`rizk-noor.zip`). `.github/workflows/release.yml` builds the ZIP on `vX.Y.Z` tags. `blueprints/*.json` Playground demos. `docs/VARIANTS.md` guide.
- WhatsApp number for the thank-you button now set on the Rizk Setup page.
- Test rule 'no sliders' relaxed to 'no third-party carousel libraries' (owner asked for the hero slider in v1.1.6).
- Dev checks at 375px: funnel landing (padding, 52px CTA, slim header, no sideways scroll), funnel Buy now → checkout 399৳; dev restored to `store`, demo product trashed.
- Credentials left blank on purpose: TODO list in `docs/GROWTH.md`.

## 2026-12-12 — Phase 0 server work (no theme change)
- Deployed v1.2.0 to dev. Added Redis container + phpredis + Redis Object Cache plugin on the VPS (compose/Dockerfile backed up). Shop page load ~6.6s to ~1.4s. Details in `docs/GROWTH.md`.

## 2026-12-12 — v1.2.0: growth foundation (theme side)
- New `inc/growth.php`: real visitor IP from Cloudflare header, no-cache headers on cart/checkout/account/order-received, phone to 8801… helper for PixelYourSite, Bangla thank-you extras.
- Dev server: installed and activated PixelYourSite, GTM4WP, Cart Abandonment Recovery, WP Overnight PDF Invoices, UddoktaPay (unconfigured). DB backup taken first. Details in `docs/GROWTH.md`.
- New `templates/order-confirmation.html` (Bangla thank-you page) and its CSS. Plan + checklist in `docs/GROWTH.md`. — `functions.php`, `style.css`

## 2026-12-12 — v1.1.7: mini-cart close button
- The drawer's close (X) button showed only a dot: its SVG was squeezed to ~6px wide by flex. Fixed with a 44px flex-centred button and a fixed 24px icon. — `style.css`

## 2026-12-12 — v1.1.6: hero slider
- Home hero was blank on phones: my earlier 600px rule hid the only hero art (`.rz-sheet`). The fallback card is now shown on phones.
- New hero slider: dynamic block `rizk/hero-slider` (in `templates/front-page.html`), admin page **Appearance > Hero Slider** (media picker, drag to reorder, max 12). 0 images = fallback card, 1 = static image, 2+ = swipe/scroll-snap slider with dots, arrows (desktop), 5s autoplay that pauses on touch/hover and respects reduced-motion. — `inc/hero-slider.php`, `functions.php`, `templates/front-page.html`, `style.css`

## 2026-12-11 (night) — v1.1.5
- Notice banners (`.wc-block-components-notice-banner`, used for success and error): View cart is now a green pill on the right.

## 2026-12-11 (night) — v1.1.4
- Mini-cart drawer title translated (title and item counter are separate spans). The WhatsApp chat button (plugin Click to Chat, `#ht-ctc-chat`) is hidden while the drawer or mobile menu is open and on the checkout page, where it covered the Place Order area.
- 'You cannot add another…' error and its View cart button: Bangla text, clean layout (products are sold individually, so re-adding shows this).

## 2026-12-11 (evening) — v1.1.3: feedback from real phone
- Added-to-cart notice: Bangla text (the `_n` plural string needed `wc_add_to_cart_message_html`), icon + text + pill-style 'কার্ট দেখুন' button on one row.
- Mini-cart drawer: translated (title, Subtotal, Cart, Checkout) by running the inline translator on every page; close button no longer clipped; WhatsApp float hidden while the drawer is open.
- Checkout compact: tighter step spacing, smaller headings, 50px inputs, full-width Place Order. Removed my earlier extra side padding on cart/checkout `main` (it doubled the page padding). — `style.css`
- How-to-order template now uses the same hero + padded body as other pages (text was touching the screen edge). — `templates/page-how-to-order.html`

## 2026-12-11 (later) — v1.1.2: after live mobile check
- Shorter order-status placeholders so they are not cut off on phones.
- Added-to-cart notice and View cart button translated and laid out; product page Category/Reviews/Description translated via render_block map. — `inc/orders.php`, `style.css`

## 2026-12-11 — Mobile UI pass (deployed to dev, theme v1.1.1)
- **Deploy:** dev.iotbangladesh.com runs on the Contabo VPS (`ssh contabo`), Docker project `~/workspace/rizq`, theme at `~/workspace/rizq/wordpress/wp-content/themes/rizk-noor` (owner www-data). Backup of the previous theme: `~/rizk-noor.bak-20261211`. Bump the `Version:` in `style.css` on every CSS change, otherwise Cloudflare serves the old file (`?ver=` cache key).
- **Header:** hamburger moved to the far right, order logo / cart / menu; WhatsApp pill hidden on <=781px; title no longer wraps; fixes the 38px sideways scroll on every page. — `style.css`
- **Home/hero/grids/footer:** one-column grids, smaller hero art (side paper sheet hidden), 1-col footer, scrollable tables, `overflow-x: hidden`. — `style.css`
- **Single product page:** 20px side padding (content is `div.product`, not `main`); Add to cart and Buy now share the row at equal width on phones. — `style.css`
- **Floating WhatsApp button** sits lower so it covers less text. — `style.css`
- **Forms (Contact Form 7):** full-width inputs, 16px text, 48px height, full-width submit; fixes fields overflowing 375px. Order-tracking form stacks fields. — `style.css`
- **Bangla labels:** Add to cart, Description, Reviews, Category, order-tracking form text via `gettext`; cart/checkout page titles and empty-cart wording; React checkout/cart strings via inline JS translator. — `inc/orders.php`
- **Verified on dev site (CSS/JS injected, not deployed):** header, product page, filled cart, filled checkout at 375px. Checkout layout was already fine (Nagad fields, order summary, Place Order).
- **Left untouched on purpose:** contact and policy page content (placeholders; owner will edit).

## Earlier (from git history)
- Digital products sold individually, cleaner product buttons
- Add to cart and Buy now buttons inline; Buy now on product pages
- BD phone and Nagad TrxID validation, billing heading hidden, coupons off
- Mini-cart in header, checkout/cart templates, phone-only billing
