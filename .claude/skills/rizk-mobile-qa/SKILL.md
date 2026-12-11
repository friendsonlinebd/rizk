---
name: rizk-mobile-qa
description: Mobile QA and fix workflow for the Rizk Digital WordPress/WooCommerce site. Use for any UI, layout, translation or responsive work on dev.iotbangladesh.com.
---

# Rizk mobile QA

1. Read `CLAUDE.md`, `docs/PLAN.md`, `CHANGELOG.md`.
2. Open the dev site in the built-in browser, `resize_window` preset mobile (375x812). Reset to desktop at the end.
3. Overflow audit (run in the page): load each URL in a hidden 375px iframe and list elements with `right > 376`. Pages: `/ /shop/ /how-to-order/ /order-status/ /product/ramadan-family-bundle/ /free-sample/ /faq/ /about/ /cart/ /checkout/ /contact/ ...` (menu/footer links list them).
4. Screenshot at scale 0.4-0.5, scroll in steps; look for clipped buttons, cramped columns, English text.
5. Filled cart test: open `/?add-to-cart=<product id>` (find id in the product page form `name="add-to-cart"`), then `/cart/` and `/checkout/`; wait ~3s, blocks render late. Never click Place Order.
6. Dev site does not have local edits until deployed: preview by injecting the new CSS/JS with `javascript_exec` (a `<style>` element) before claiming it works.
7. Fix in `style.css` (append, comment the group) or `inc/orders.php` (strings). Run `php -l` on PHP.
8. Skip contact/policy page content. Log every change in `CHANGELOG.md`, tick `docs/PLAN.md`, update memory.
