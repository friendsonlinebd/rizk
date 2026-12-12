# Keep the block checkout and add growth tools around it

Rizk Digital should **keep its WooCommerce block checkout and add growth tools around it, not replace it with a funnel builder**. The core stack costs almost nothing:

- **Tracking:** PixelYourSite Free for Meta Pixel plus Conversions API, and GTM4WP (free) for Google Tag Manager, GA4 and the Google Ads tag.
- **Payments:** the official UddoktaPay plugin, which replaces the manual TrxID flow and supports block checkout.
- **Invoices:** WP Overnight PDF Invoices with its mPDF extension, so Bangla text renders correctly.
- **Cart recovery:** the free Cart Abandonment Recovery plugin.
- **Thank-you page:** a Bangla order-confirmation template built into the theme.
- **Caching:** a Cloudflare edge cache with Redis behind it.

Recurring cost is about **৳199/month (UddoktaPay Starter) plus $0–5/month (Cloudflare APO, optional)**. Two items on the wish list do not fit this stack as stated:

- **LiteSpeed Cache's page cache cannot run on the official Apache image**, so it should be skipped.
- **True one-click upsells cannot work with manual bKash/Nagad or a UddoktaPay redirect**, because neither gateway stores a payment token. Offers made before payment (order bumps) are the realistic replacement.

A paid funnel builder (FunnelKit Plus, about $149.50 the first year and $299 a year after) is worth considering only after the basics are measured. It brings a real risk: it would replace the checkout and with it the Bangla translations and payment UI that already work. The biggest hidden risk across the whole plan is **double tracking**, so each platform needs exactly one tool firing its Purchase event.

## Five of the eleven requests have a free, block-compatible answer

The table below covers every item the owner listed. "Fit" means how well each option works with this specific stack: block theme, block checkout, Apache in Docker, Caddy and Cloudflare.

| Need | Recommended | Cost | Fit / caveat |
|---|---|---|---|
| Meta Pixel + server-side events (CAPI) | PixelYourSite Free | $0 | Block checkout not officially documented, so test it |
| Google Tag Manager + GA4 + Google Ads tag | GTM4WP (free); add tags inside GTM | $0 | Only plugin that documents block Cart/Checkout support |
| Funnel builder (bumps, upsells, A/B, analytics) | Defer; if bought, FunnelKit Plus | $149.50 then $299/yr | Replaces block checkout; one-click upsells won't work with your gateways |
| Cart abandonment | Cart Abandonment Recovery (free) | $0 | Supports block checkout; mainly captures email |
| LiteSpeed Cache | Do not use for page cache | — | Page cache needs a LiteSpeed server |
| Page cache instead | Cloudflare Cache Rule or APO + Redis object cache | $0–5/mo | Must bypass cart, checkout, thank-you, `/wp-json/` |
| PDF invoice + download link email | WP Overnight free + mPDF extension + Noto Sans Bengali | $0 | Default engine (dompdf) breaks Bangla |
| UddoktaPay | Official `uddoktapay-gateway` plugin | ৳0 (20/mo) or ৳199/mo | Supports block checkout and HPOS |
| Thank-you page | Theme `templates/order-confirmation.html` + PHP hooks | $0 | Keeps current checkout untouched |

**Tracking.** **PixelYourSite (PYS) Free** has 400,000+ installs and was updated in December 2026. It includes the Meta Pixel "with Conversion API support", GA4, a GTM container option and Consent Mode in the free version. Google Ads conversion tracking needs Pro at $199/yr ([wordpress.org PYS](https://wordpress.org/plugins/pixelyoursite/); [PYS pricing](https://www.pixelyoursite.com/pricing)). **GTM4WP** has 700,000+ installs and is the only tracking plugin whose listing explicitly supports the **Cart, Checkout and Mini-Cart blocks**. It also supports Consent Mode v2 and Enhanced Conversions data in its purchase dataLayer ([wordpress.org GTM4WP](https://wordpress.org/plugins/duracelltomi-google-tag-manager/)).

The two plugins split the work cleanly. PYS Free handles Meta, browser and server. GTM4WP handles Google: GA4 and the Google Ads conversion tag both live inside the GTM container, which avoids paying $199/yr for PYS Pro just to get Google Ads. The paid alternatives cost more for the same result:

- Pixel Manager puts server-side tracking behind Pro at $149/yr and up ([SweetCode pricing](https://sweetcode.com/pricing/)).
- Conversios charges for CAPI ([wordpress.org Conversios](https://wordpress.org/plugins/enhanced-e-commerce-for-woocommerce-store/)).
- Meta's own plugin is rated **2.1/5**, with complaints about CPU load and connection loops ([wordpress.org Meta for WooCommerce](https://wordpress.org/plugins/facebook-for-woocommerce/)).

**UddoktaPay** is the most valuable single change. Customers still pay into the owner's own bKash or Nagad account, because UddoktaPay is non-custodial and takes no percentage. It reads the transaction, matches it to the order and confirms it automatically. Hosted pricing is free for 20 checkouts a month, then **৳199/month for 500** ([UddoktaPay](https://uddoktapay.com/)). The official plugin supports **block checkout and HPOS** and verifies each payment server-to-server. It holds orders whose amounts don't match for manual review, and it can set a separate post-payment status for downloadable products ([wordpress.org UddoktaPay](https://wordpress.org/plugins/uddoktapay-gateway/)). Set that status to **Completed** and mark products Virtual + Downloadable. The download links then arrive in the Completed email without the owner checking TrxIDs by hand ([WooCommerce downloads docs](https://woocommerce.com/document/digital-downloadable-product-handling/)).

## Four incompatibilities would break the current shop

**LiteSpeed Cache cannot page-cache on Apache.** The plugin's own listing says automatic page caching needs a LiteSpeed or OpenLiteSpeed server, LiteSpeed WebADC, or the QUIC.cloud CDN. Only the "general features" (minify, lazy-load, image optimization) run on Apache ([wordpress.org LiteSpeed Cache](https://wordpress.org/plugins/litespeed-cache/)). Putting QUIC.cloud in front of Cloudflare would chain two CDNs. Swapping Docker images to OpenLiteSpeed is a hosting migration, not a plugin install. Cloudflare is already in front of the site, so the edge cache belongs there:

- **APO** caches HTML and already skips checkout pages and WooCommerce cookies ([Cloudflare APO](https://developers.cloudflare.com/automatic-platform-optimization/about/index.md)). Its current price was not confirmed, so check the Cloudflare dashboard.
- **A free Cache Rule** works too. It caches HTML and bypasses it when the cookie name contains `wordpress_logged_in_`, `wp_woocommerce_session_` or `woocommerce_items_in_cart`, and on the cart, checkout and account paths ([StackHarbor KB](https://stackharbor.com/en/knowledge-base/cfops-woocommerce-cache-bypass-cookies/)).

The block cart and checkout are React apps that call `/wp-json/wc/store/`, so that path must never be cached. The thank-you page must be bypassed as well, or the Purchase event fires with another customer's values.

**One-click upsells need a stored payment token, and your gateways have none.** FunnelKit states that "the payment gateway must offer card tokenization" ([FunnelKit gateway compatibility](https://funnelkit.com/docs/one-click-upsells/supported-payment-methods/payment-gateway-compatibility-for-one-click-upsell/)). CartFlows skips the upsell for unsupported gateways ([CartFlows supported gateways](https://cartflows.com/docs/supported-payment-gateways-by-cartflows)). Both list WooCommerce's built-in Cash on Delivery and Bank Transfer as compatible, because those orders are unpaid anyway. A custom bKash/Nagad gateway or UddoktaPay is not on either list.

In practice, a "yes" after payment would mean a second payment and a second redirect. **Order bumps work with any gateway**, because they change the cart before payment. CartFlows confirms that most gateways work with order bumps and pre-checkout offers ([CartFlows supported gateways](https://cartflows.com/docs/supported-payment-gateways-by-cartflows)).

**Funnel builders replace the block checkout.** FunnelKit and CartFlows both use a store-wide "Store Checkout" override. Neither documents support for WooCommerce's Checkout block or for block themes, and no Bengali translation is listed for either ([wordpress.org Funnel Builder](https://wordpress.org/plugins/funnel-builder/); [wordpress.org CartFlows](https://wordpress.org/plugins/cartflows/)). FunnelKit's block route needs its separate SlingBlocks plugin, and FunnelKit notes "the native checkout block is single-step only" ([FunnelKit guide](https://funnelkit.com/?p=88013)). Adopting one means rebuilding three things the shop already has: the Bangla `render_block` and inline-JS translations, the payment UI, and the 375px mobile QA.

**Bangla breaks in default PDF invoices.** WP Overnight's free plugin is solid: v6.0.1 with 300,000+ installs. It attaches invoices to chosen emails and gives customers a My Account download ([wordpress.org WP Overnight](https://wordpress.org/plugins/woocommerce-pdf-invoices-packing-slips/)). But its default engine is dompdf. A dompdf maintainer confirms that dompdf **has no text shaping**, which is the step that builds Bengali conjuncts and attaches vowel signs ([dompdf issue #2627](https://www.github.com/dompdf/dompdf/issues/2627)).

mPDF does support Bengali shaping. It needs a font that carries shaping tables (for example Noto Sans Bengali) with `useOTL` set to `0xFF` for that font ([mPDF OTL docs](https://mpdf.github.io/fonts-languages/opentype-layout-otl.html)). WP Overnight offers a free mPDF extension (PHP 8.1+), but its docs name only Arabic and Hebrew ([GitHub mPDF extension](https://github.com/wpovernight/woocommerce-pdf-ips-mpdf)). Whether it exposes the font settings is **unverified**. Another invoice plugin fixed the same problem by mapping mPDF's Bengali font to Noto Sans Bengali, so the approach is proven ([SR POS](https://gl.wordpress.org/plugins/sr-pos-pdf-invoice-for-woo/)). The fallback is an invoice with English labels and numerals, with Bangla kept in the HTML email body, where the browser shapes text correctly.

**Double tracking needs firm rules.** Meta deduplicates browser and server events only when they share `event_name` and `event_id` within 48 hours. It does **not** deduplicate two browser pixels that both fire Purchase ([Meta dedup docs](https://developers.facebook.com/docs/marketing-api/conversions-api/deduplicate-pixel-and-server-events)). That leads to four rules:

- **Do not install Meta for WooCommerce next to PYS.**
- **Turn off GA4 and GTM output inside PYS** once GTM4WP owns Google.
- **Do not install Google for WooCommerce** alongside a Google Ads tag in GTM. A reviewer reports it sends purchase even when GTM is the intended source ([wordpress.org Google for WooCommerce](https://wordpress.org/plugins/google-listings-and-ads/)).
- **Do not run FunnelKit or CartFlows pixel features**, if one is ever installed.

## Purchase tracking depends on order status and real IPs

PYS fires Purchase on the thank-you page **only for order statuses ticked in "Track Purchases"**. It never fires when the status changes later ([PYS docs](https://www.pixelyoursite.com/docs/woocommerce-order-status-the-purchase-event)). Manual bKash orders land in "on-hold", so the on-hold, processing and completed statuses must all be ticked, or those sales disappear from Meta.

After UddoktaPay goes live, check that its `redirect_url` returns to `/checkout/order-received/…`, where the event fires. Customers who close the tab on the payment page produce no browser Purchase. PYS Pro's "Advanced Purchase Tracking" re-sends those through the API when the order reaches a chosen status ([PYS APT](https://www.pixelyoursite.com/docs/apt)). That is a reason to upgrade later if the gap shows up in reports.

Two server-side details decide how well Meta matches buyers to ad clicks.

**Phone numbers need the country code.** Meta requires phone numbers hashed as digits with a country code ([Meta customer information parameters](https://developers.facebook.com/docs/marketing-api/conversions-api/parameters/customer-information-parameters)). A Bangladeshi `01XXXXXXXXX` must become `8801XXXXXXXXX` before hashing. Phone is the main identifier in BD checkouts, so confirm what PYS sends and add a filter if needed.

**WordPress must see the buyer's real IP.** Behind Cloudflare and Caddy, WordPress has to read the client IP from `CF-Connecting-IP`. Otherwise CAPI reports Cloudflare's or Docker's IP as the buyer's.

**Server-side GTM can wait.** Plugin-based CAPI already delivers the main server-side benefit for Meta. Stape's free tier (10K requests a month) is small, and its Pro plan is $17–20/month ([Stape pricing](https://stape.io/price)). Google recommends at least two server instances, at roughly $30–50 each per month on Cloud Run ([Google infra planning](https://developers.google.com/tag-platform/learn/sst-fundamentals/7-planning-infrastructure?authuser=0)). A self-hosted container on the existing VPS would cost nothing extra but adds maintenance. Revisit it only when ad spend is meaningful and Meta's Event Match Quality score stays low.

**Cart abandonment is the weakest fit for Bangladesh.** Cart Abandonment Recovery is free, has 300,000+ installs, and has tracked the block checkout since v1.3.0. It captures the cart once an **email** is typed and sends timed emails with coupons. SMS is Pro-only and WhatsApp is "coming soon" ([wordpress.org Cart Abandonment Recovery](https://wordpress.org/plugins/woo-cart-abandonment-recovery/)). Whether it captures carts from a **phone number alone** is unverified. No plugin was found that connects to a Bangladeshi SMS gateway.

The practical setup has three parts:

- Move the phone and email fields to the top of the checkout.
- Write the recovery emails in Bangla.
- Later, use the plugin's webhook to send phone numbers and carts to a local bulk-SMS API or a WhatsApp Business API provider, through a small custom bridge.

**Thank-you page.** WooCommerce's Order Confirmation template can be overridden in the theme's `/templates/` folder ([WooCommerce order confirmation docs](https://woocommerce.com/document/woocommerce-store-editing/customizing-order-confirmation-page/)). Add Bangla payment-status text there, plus gateway-specific messages through `woocommerce_thankyou_{gateway_id}` hooks in `inc/orders.php`. While an order is on hold, the page should say in Bangla that downloads unlock after verification. Below that, add a WhatsApp help button and a simple "Buy now" link to a related product. That link is a gateway-proof stand-in for a post-purchase upsell.

## A six-phase rollout over about two to three weeks

The effort figures are estimates for one developer, not sourced numbers. Every phase is tested on dev.iotbangladesh.com at 375px before it moves to production. The project rule against clicking "Place Order" means checkout-completing tests must use admin-created test orders, or be run by the owner.

| Phase | Work | Effort | Test on dev |
|---|---|---|---|
| 0. Plumbing | Real client IP from `CF-Connecting-IP`; `X-Forwarded-Proto` → HTTPS in `wp-config.php`; Redis container + Redis Object Cache plugin; Cloudflare Cache Rule (or APO) with bypasses for cart, checkout, order-received, my-account, `/wp-json/`, `wc-ajax`, `wc-api` | 1 day | `curl -I` shows HIT on home/product and BYPASS on cart/checkout/thank-you and with a cart cookie; mini-cart count still correct; no "invalid nonce" |
| 1. Tracking | PYS Free (Meta Pixel + CAPI token, tick on-hold/processing/completed, GA4 off); GTM4WP + GTM container with GA4 and Google Ads conversion tags; consent banner if needed; remove any stray `fbq`/`gtag` | 1–1.5 days | Meta Events Manager "Test events" shows browser + server events marked Deduplicated; GA4 DebugView; Tag Assistant; InitiateCheckout fires on the React checkout |
| 2. UddoktaPay + thank-you page | Install plugin in sandbox (`sandbox.uddoktapay.com`); downloadable status = Completed; WAF skip rule for the webhook path; products Virtual + Downloadable, Force downloads, limit/expiry; Bangla `order-confirmation.html`; keep manual TrxID gateway as fallback | 2 days | Sandbox payment returns to order-received; order auto-completes; download link works; Purchase fires once; Bangla labels on the gateway |
| 3. Invoices + emails | WP Overnight free + mPDF extension + Noto Sans Bengali (`useOTL` 0xFF); attach to Completed email; translate email strings via gettext map | 1 day | Render ক্ষ, ন্ত্র, reph, vowel signs and ৳; fall back to English labels if broken |
| 4. Cart recovery | Cart Abandonment Recovery free; Bangla email sequence (15 min / 1 h / 24 h); phone+email first in checkout; later webhook → BD SMS/WhatsApp | 1 day (+1–2 for bridge) | Abandon a cart with a test email; restore link rebuilds the block cart |
| 5. Funnels (optional) | Order bump first; trial FunnelKit Lite / CartFlows Free on a staging copy only | 2–4 days | Bangla strings, payment UI, 375px layout, tracking dedup all survive; otherwise do not ship |

UddoktaPay goes before invoices and cart recovery because it changes order statuses, and every later piece depends on statuses: Purchase triggers, invoice emails, download access and recovery flows. The manual TrxID gateway should stay enabled for a few weeks after launch, as the notes advise. The personal-wallet automation also has to be proven with small real payments, which **the owner must make personally**.

## Decisions the owner must make

| Decision | Options | Recommendation |
|---|---|---|
| UddoktaPay plan | Hosted Free (20/mo), Starter ৳199/mo, self-hosted (price unpublished) | Hosted Free to test, Starter at launch |
| Which order status counts as a "purchase" for ads | On-hold (fast signal, fake TrxIDs inflate it) vs Completed (accurate, slower) | On-hold/thank-you now; after UddoktaPay most orders complete instantly anyway |
| Google Ads in GTM vs PYS Pro | GTM4WP free vs $199/yr | GTM4WP free |
| Cloudflare APO vs free Cache Rule | APO (auto purge, price unconfirmed) vs rule + short TTL | Start with free Cache Rule; buy APO if purging is a hassle |
| Invoice language | Full Bangla (needs mPDF test) vs English labels | Try Bangla; accept English fallback |
| Cart recovery channel | Email only vs paid SMS/WhatsApp bridge | Email now; SMS once volume justifies it |
| Funnel builder | None, WPFunnels Free, FunnelKit Plus (~$149.50 then $299/yr), CartFlows Pro (~$299/yr) | None for now; revisit after 1–2 months of data |
| Consent banner | Needed if targeting EU/UK visitors; optional for BD-only | Owner's legal call |

The funnel-builder prices are uncertain. FunnelKit's own comparison article lists Plus at $179.50, not the $149.50 on its pricing page ([FunnelKit vs CartFlows](https://funnelkit.com/funnelkit-vs-cartflows/)), and CartFlows prices vary between sources. Recheck all of them on the day of purchase.

## Conclusion

The funnel builder is the item with the least value for this shop. Its marquee feature, the one-click upsell, needs stored card tokens, which Bangladeshi mobile-wallet payments do not provide. The rest of the list delivers its value without one: automatic payment confirmation, instant downloads, accurate Purchase signals and a clear Bangla thank-you page. UddoktaPay is the hinge of the plan. Once it is live, on-hold orders become rare, Purchase tracking becomes accurate, and download emails go out without waiting for a manual check.

Four things remain unproven and should be checked on the dev site before money is spent:

- PYS firing InitiateCheckout on the block checkout.
- mPDF shaping Bangla through the WP Overnight extension.
- Cart capture from a phone number alone.
- UddoktaPay's behaviour with personal (non-merchant) wallets.

Each takes an afternoon to test, and each one decides whether the free option is enough or a paid upgrade is needed.
