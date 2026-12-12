# Site variants and GitHub workflow

One theme (`rizk-noor`), one repository, three sellable setups. A bug fixed once ships to every variant and every client site.

| Variant | `rizk_variant` | What the visitor sees |
|---|---|---|
| A. Multi-product store | `store` (default) | Home page with product grid, shop, cart, checkout, thank-you |
| B. Single-product funnel | `funnel` | Landing page for one product (`templates/front-page-funnel.html` + `rizk/funnel` block) → checkout → thank-you. Slim header, no cart page, sticky "এখনই কিনুন" bar on phones |
| C. Variable-product store | `variable` | Store where products have options (e.g. PDF / এডিটেবল, licence tiers). Buy now passes the chosen variation |

## Switching / setting up a site
- wp-admin: **Appearance > Rizk Setup** — pick the variant, the funnel product, the WhatsApp number, optional demo product, press "সেটআপ চালান".
- WP-CLI: `wp rizk setup --variant=funnel --product=53` (`--demo` creates a sample product when the shop is empty).
- The routine is idempotent: it creates only missing pages (home, shop, cart, checkout, my-account), assigns WooCommerce pages, keeps an existing front page, and sets BDT, guest checkout and "download access after payment".

## Why one repo, not forks / template repos / branches
- **Fork:** a linked copy of a repo that can pull updates from the original ("upstream") with *Sync fork*. You cannot fork your own repo into the same account, and private forks follow the original's visibility. Useful for contributing to someone else's project, not for selling variants.
- **Template repo:** "Use this template" makes a copy with *unrelated history* — fixes can never be merged back or forward; every fix is copy-paste.
- **Branch per variant:** every fix must be merged into every branch; conflicts grow as variants drift.
- **One core theme + variant setting (chosen):** branding in `styles/*.json`, layout in templates/patterns, behaviour in `inc/variants.php`. A client-only change goes in a small child theme or mu-plugin on that client's site, never in the core.

## Releases and client updates
1. Bump `Version:` in `wp-content/themes/rizk-noor/style.css` (SemVer: patch = safe fix, minor = new feature, major = template change that needs checking). Always bump on CSS changes (Cloudflare caches `style.css?ver=`).
2. Commit, then `git tag vX.Y.Z && git push origin main --tags`.
3. GitHub Actions (`.github/workflows/release.yml`) runs `npm test`, checks the tag matches `Version:`, zips the theme as `rizk-noor.zip` and publishes a Release.
4. Client sites see the update in **Dashboard > Updates** (`inc/updater.php` reads the latest Release). Per site: `define( 'RIZK_UPDATE_REPO', 'owner/repo' );` or `define( 'RIZK_UPDATE_DISABLE', true );` in wp-config.php.

Note: this repo is **public**, so the code and release ZIPs are visible to anyone (allowed under the theme's GPL licence). If you want the code private, make this repo private and create a separate public `rizk-noor-releases` repo for ZIPs, then set `RIZK_UPDATE_REPO` on client sites.

## Demos
`blueprints/{store,funnel,variable}.json` are WordPress Playground blueprints: they install WooCommerce + the latest release ZIP and run `wp rizk setup --variant=… --demo`. Open one with
`https://playground.wordpress.net/#` + the blueprint JSON, or `https://playground.wordpress.net/?blueprint-url=<raw GitHub URL of the file>`.

## Selling
Themes are GPL: you may charge any price, but a buyer may share the code. Sell the service — set-up on the client's domain + a yearly care plan (updates, fixes, backups, support). Client secrets (payment numbers, API keys, SMTP) go in wp-admin/wp-config, never in git. Tell clients to edit content, not templates: a template edited in the Site Editor overrides the theme file and stops future fixes to it.

## Checklist for a new client site
- [ ] Install WordPress + WooCommerce, upload the latest `rizk-noor.zip`, activate.
- [ ] Appearance > Rizk Setup → variant, product, WhatsApp number.
- [ ] Pick a style variation (Appearance > Editor > Styles) or add a client `styles/<brand>.json`.
- [ ] Payment, tracking and email credentials (see `docs/GROWTH.md` TODO list).
- [ ] Fill contact/policy page placeholders.
- [ ] Check at 375px; never place a real order while testing.
