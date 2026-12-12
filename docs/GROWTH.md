# Growth stack (tracking, payments, invoices, cart recovery, caching)

Source: `reports/WooCommerce growth stack plan.md`. Decisions: keep the WooCommerce block checkout; no funnel builder yet; no LiteSpeed page cache (Apache image).

## Done in the theme (v1.2.0)
- `inc/growth.php`: real client IP from `CF-Connecting-IP`; no-cache headers on cart/checkout/account/order-received; `rizk_intl_phone()` (01XXXXXXXXX -> 8801XXXXXXXXX) hooked into PixelYourSite; Bangla thank-you extras (status, WhatsApp button via `rizk_whatsapp_number` filter, "more products" link).
- `templates/order-confirmation.html`: Bangla order-confirmation template (status, summary, downloads, totals, billing).

## Server / plugin checklist (dev VPS, Docker project `~/workspace/rizq`)
Phase 0 plumbing
- [x] Redis container + phpredis in `Dockerfile` + Redis Object Cache plugin (done 2026-12-12).
- [ ] Cloudflare Cache Rule (cache HTML; bypass cookies `wordpress_logged_in_`, `wp_woocommerce_session_`, `woocommerce_items_in_cart`; bypass paths `/cart`, `/checkout`, `/my-account`, `/order-status`, `/wp-json/`, `wc-ajax`, `wc-api`, `/wp-admin`). Owner does this in the Cloudflare dashboard.
Phase 1 tracking (needs owner IDs: Meta Pixel ID + CAPI token, GTM container ID)
- [ ] PixelYourSite Free: Meta Pixel + CAPI; Track Purchases on on-hold/processing/completed; GA4 and GTM OFF inside PYS.
- [ ] GTM4WP: GTM container ID; GA4 + Google Ads tags live in GTM.
- [ ] Do NOT install Meta for WooCommerce / Google for WooCommerce.
Phase 2 payments (needs UddoktaPay panel URL + API key)
- [ ] UddoktaPay plugin, sandbox first; downloadable status = Completed; keep manual TrxID gateway as fallback.
- [ ] Cloudflare WAF skip for the UddoktaPay webhook/return paths.
Phase 3 invoices
- [ ] WP Overnight PDF Invoices + mPDF extension + Noto Sans Bengali; test conjuncts; fallback English labels.
Phase 4 cart recovery
- [ ] Cart Abandonment Recovery (free); Bangla emails 15m / 1h / 24h.

Security note: CF-Connecting-IP is trusted only when the direct peer is private/loopback. Make Caddy (`/etc/caddy/sites/rizq.caddy`) accept only Cloudflare IPs or overwrite that header, otherwise a client reaching Caddy directly could spoof it.

## Status 2026-12-12 (dev VPS)
- DB backup: `~/rizk-db-backup-20261212.sql` on the VPS. WP-CLI installed inside container `rizq-web-1` (`docker exec rizq-web-1 wp --allow-root --path=/var/www/html ...`; lost if the image is rebuilt).
- Installed + activated (no IDs/keys entered yet, so they send nothing): pixelyoursite 11.4.8, duracelltomi-google-tag-manager 2.1.2, woo-cart-abandonment-recovery 2.2.3, woocommerce-pdf-invoices-packing-slips 6.0.1, uddoktapay-gateway 2.7.0.
- NOT done: Redis, Cloudflare cache rule, plugin settings (need owner IDs/keys), mPDF + Bangla font test, Bangla cart-recovery emails, theme v1.2.0 deploy.

## Update 2026-12-12 (later): Phase 0 partly done
- Theme v1.2.0 pushed to main and deployed to dev (close-button fix v1.1.7 verified live: icon 24px in a 44px button).
- Redis: `redis:7-alpine` service added to `~/workspace/rizq/compose.yml`; `Dockerfile` installs phpredis via install-php-extensions; `WP_REDIS_HOST=redis` in WORDPRESS_CONFIG_EXTRA. Redis Object Cache plugin active, status Connected. Backups: `compose.yml.bak-20261212`, `Dockerfile.bak-20261212`. /shop/ went from ~6.6s to ~1.4s.
- WP-CLI lives in the container only (`/usr/local/bin/wp`); re-download after any rebuild.
- STILL OPEN: Cloudflare Cache Rule (owner, dashboard) and Caddy Cloudflare-only restriction; plugin settings (need owner IDs/keys).

## TODO — owner fills in later (left blank on purpose)
Enter these yourself in wp-admin / wp-config / Cloudflare. Never in chat or git.
- [ ] Meta Pixel ID + Conversions API token → PixelYourSite (then tick on-hold/processing/completed under Track Purchases; GA4/GTM OFF inside PYS)
- [ ] GTM container ID → Settings > Google Tag Manager (GTM4WP); add GA4 + Google Ads tags inside GTM
- [ ] UddoktaPay panel URL + API key → WooCommerce > Payments > UddoktaPay (sandbox first; downloadable status = Completed)
- [ ] WhatsApp shop number → `add_filter( 'rizk_whatsapp_number', fn() => '8801XXXXXXXXX' );` in a site mu-plugin, or the Rizk Setup page
- [ ] Cloudflare Cache Rule + WAF skip for UddoktaPay webhook (dashboard)
- [ ] Caddy: accept only Cloudflare IPs (`/etc/caddy/sites/rizq.caddy`)
- [ ] Email: FluentSMTP + Brevo API key; SPF/DKIM/DMARC records

## Phase status (2026-12-12 end of day)
- Phase 0: code, deploy, Redis DONE. Open: Cloudflare Cache Rule, Caddy Cloudflare-only (owner/dashboard).
- Phase 1 tracking, 2 UddoktaPay, 3 email/invoices/R2, 4 cart recovery: plugins installed (except FluentSMTP and the R2/S3 extension), all unconfigured; blocked on owner credentials above.
- Phase 5 funnel features: checkout-link CTA done via funnel variant; order bump plugin NOT chosen yet (research needed).
- Phase 6 variants: DONE (v1.3.x, docs/VARIANTS.md). Playground blueprints untested.
- Cleanup: rename category done; `wp rizk setup` does not rename Uncategorized.
