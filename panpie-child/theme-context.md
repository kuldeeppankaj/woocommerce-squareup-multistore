# Panpie Child Theme: Context (Manoush & Co)

What the child theme `panpie-child` customises, where each piece lives, and the rules to follow when changing it. Written 2026-11-12 from reading the code. Nothing here was run in a browser.

## 1. Overview

- **Site:** Manoush & Co, a WooCommerce pickup-ordering site (food, with a catering form). Orders are collected at a chosen store.
- **Parent theme:** `panpie` (RadiusTheme). It is read-only: never edit it. Overrides go in this child theme.
- **Child theme:** `panpie-child`. It is **not under git**. Changes are not versioned, so keep copies of anything important.
- **Main plugin:** *WooCommerce Square Multi-Store* (WQMS, its own git repo, branch `feature/square-woocommerce-sync`). The theme leans on it for stores, store owners, the sign-in form, catering orders, Square payments and order statuses. See section 11.
- **Other dependencies:** WooCommerce (11.x, HPOS on), Elementor (for the custom widgets), Square payments through WQMS.
- **Text domain used in new strings:** `panpie`.

## 2. Folder map

```
panpie-child/
  style.css                  Theme header + older styles (shop, login, checkout cards, dropdowns)
  custom-design.css          The design layer: tokens, home, shop, cart, mini-cart, PDP (loads last)
  functions.php              Enqueues, WooCommerce tweaks, header account menu, login layout,
                             customizer settings, disclaimers, popups
  main.js                    Header account dropdown + login tabs
  dev-dependencies.php       One-off admin tools (see section 9). Included by functions.php
  inc/
    catering.php             "Catering" tag and summary rows
    checkout.php             Payment heading/button text, coupon changes, GST helpers for orders
    my-account.php           My Account helpers, body class, mobile bottom bar + drawer
    thankyou.php             Order Received status text, steps, assets
  assets/
    typography.css           Barlow (headings) + Inter (body)
    checkout.css             Checkout, order summary, Pay Now page, logged-out pay sign-in
    my-account.css           Whole logged-in My Account redesign + login-page bits
    my-account.js            Mobile Account drawer
    thankyou.css             Order Received page
    catering.css             Catering tag and the pay box
    botanical.svg            Decorative graphic
  woocommerce/               Template overrides (section 5)
  template-parts/header/     header-top-1.php, mobile-menu.php (parent overrides)
  wc-template-parts/         content-shop-header/top/footer.php (parent overrides)
  widget-elementor/          11 custom Elementor widgets + CSS/JS (section 7)
  login-design.html          Static mock-up of the login page. NOT loaded by the site
  screenshot.jpg             Theme screenshot
```

## 3. How it loads

`functions.php` requires, in order: the Elementor widgets, `inc/thankyou.php`, `inc/my-account.php`, `inc/catering.php`, `inc/checkout.php`, and (at the very end) `dev-dependencies.php`.

Stylesheets, in the order they win:

| Order | File | How |
|---|---|---|
| 1 | Parent `style.css` | `panpie-parent-style` |
| 2 | Child `style.css` | `panpie-child-style`, priority 18 |
| 3 | `assets/typography.css` | via `inc/checkout.php`, priority 10000 (after Elementor and plugins) |
| 4 | `custom-design.css` | `manoush-custom-design`, priority 9999 |
| 5 | Page CSS | `checkout.css` (checkout pages), `my-account.css` + `my-account.js` (logged-in account pages), `thankyou.css/.js` (Order Received), `catering.css` (account and order-received pages), `widget-elementor.css/.js` |

**Cache busting:** `style.css`, `custom-design.css`, `checkout.css`, `my-account.css` and the others use `filemtime()` as the version, so a saved file is picked up on the next load. After deploying to a server, a page cache or CDN may still hold the old file.

Also removed on the front end: Select2 / selectWoo, the emoji and classic-theme styles, and WordPress global styles.

## 4. Design system

- **Tokens** are in `custom-design.css` (`:root`): `--md-olive #62652b`, `--md-brand #6b6e2d`, `--md-brand-text #5d6026`, `--md-olive-dark #4b4e20`, `--md-olive-soft #eef0dc`, `--md-cream #f5f1e8`, `--md-line #e4dfd1`, `--md-ink #1a1a1a`, `--md-muted #5c5c52`, radius `14px` / `10px`, shadows, easing. Newer pages also use the page-level values `#7a7d36` (olive), `#101c3a` (heading navy), `#f5f2ea` (cream), `#ded8c8` (card border).
- **Fonts:** Barlow for headings, Inter for body text, loaded from Google Fonts.
- **Look:** warm bakery/editorial: cream backgrounds, olive accents, rounded cards (12 to 16px), small caps labels, thin olive-tinted borders.
- **Specificity pattern:** the parent theme is heavy. Rules here use `body[class]` or `div#order_review` prefixes (and `!important` where the parent uses it) to win. The parent also paints its buttons with `::before`/`::after` fill layers and uppercases button text; to restyle a button, hide those layers and set `text-transform: none`.
- **Rule of thumb in the files:** `custom-design.css` says "do not edit `style.css` for visual tweaks; add them here". Page-specific CSS goes in the page's own file under `assets/`.

### What each stylesheet holds

- **`style.css`:** shop page, mobile menu, login page (split layout, tabs, passwordless panels, reset form), dropdowns, checkout "order review" card styles, store disclaimer (`.wqms-cart-disclaimer`), classic checkout two-column grid, catering form tweaks, shop layout 4 card tweaks.
- **`custom-design.css`:** tokens, global polish, home (menu grid, cards, filter pills, buttons, colour contrast, footer, "design layer v2"), inner-page banners and rhythm, sorting/sidebar/pagination, single product (PDP) and related-products layout, cart (cards, totals, coupon field), header mini-cart and its position, touch-screen add-to-cart, motion preferences, phone top bar rules.
- **`assets/checkout.css`:** checkout order summary footer rows, payment section, Pay Now (order-pay) page and its logged-out sign-in layout, coupon toggle hidden.
- **`assets/my-account.css`:** account hero, sidebar card, dashboard cards, Orders table, order detail (view-order), notices, mobile bottom bar and drawer.
- **`assets/thankyou.css`:** Order Received cards, status text, 4-step progress bar.

## 5. WooCommerce template overrides (`woocommerce/`)

| File | What changed |
|---|---|
| `checkout/form-checkout.php` | Core 9.4.0 copy. The right column is wrapped in `.manoush-checkout-side`, with the payment block printed there after the order review. Hooks and fields unchanged. |
| `checkout/review-order.php` | Order summary table: items listed **without GST**, "Price (ex GST)", per-unit price under quantities, rows Subtotal (ex GST), coupon/discount, GST row(s), Total (incl. GST). |
| `checkout/thankyou.php` | Custom Order Received page for pickup orders: meta row, status text, 4-step bar (Order received, Preparing, Ready for pickup, Completed), Order details card, Payment method card, Billing details card. Uses the GST helpers from `inc/checkout.php`. Fires the plugin's pay box for pending catering orders. |
| `checkout/form-pay.php` | Pay Now page: notice bar, "Order Summary" card with Subtotal, GST row, Total, Due now; WooCommerce 10.9.0 base. |
| `global/form-login.php` | When the pay link is opened logged out and WQMS is active, shows the same WQMS sign-in as My Account, then returns. Otherwise includes WooCommerce's own file. |
| `myaccount/my-account.php` | Wrapper: hero (title, subtitle, breadcrumbs) + navigation and content columns. |
| `myaccount/navigation.php` | Sidebar card from WooCommerce's own menu items (so plugin items such as "My Store" still appear). |
| `myaccount/dashboard.php` | Greeting + cards linking to each account section. |
| `myaccount/orders.php` | Orders table: status cell with icon and estimate, "(N items)" total, only **Pay** and **View** actions (Cancel removed). |
| `myaccount/view-order.php` | Order detail redesign: status pill, items table with GST split, customer card, plugin additions (catering pay box, estimate). |
| `myaccount/form-edit-account.php` | Account details form with the same field names, nonce and hooks as core (so plugin additions such as a consent checkbox keep working) and its own show/hide button on the password fields. |
| `myaccount/form-login.php` | Pass-through: the theme wraps the WQMS sign-in (see section 6). |
| `notices/notice.php` | Same as core except the "Confirm your email address" prompt on Orders is shown as a designed card. |
| `single-product/related.php` | Wraps the related slider in `.manoush-related-products` so it sits below the product, not beside the photo. |
| `custom/product-block/block-panpiestyle.php` | Product card block used by the shop/home grids (parent override). |

## 6. PHP customisations

### `functions.php`

- **Assets:** child + parent styles, `main.js`, the custom design layer; removes Select2, emoji and global styles.
- **Admin:** "Move to Draft" bulk action for posts and pages; comments, pings and the Comments menu disabled site-wide; an "Events" post type and unwanted parent post types removed.
- **Checkout fields:** the billing address fields (address, city, postcode, state) are hidden for every country, and phone is required (applies to the block checkout locale).
- **My Account:** the **Addresses** tab and endpoint are removed (the endpoint redirects).
- **Shortcode `[wqms_account_menu]`:** the header account dropdown. Guests get Login/Register, customers get My Account links, **store owners** (capability `wqms_manage_own_store` or role `wqms_store_owner`, and not an admin) get My Store and Store Customers first, admins see the customer menu. Helper `wqms_get_owner_orders_url()` is HPOS-aware.
- **Body classes:** `manoush-login-page` on logged-out My Account pages and on the pay page when logged out; `manoush-lost-password-page` on lost-password.
- **Login redirect:** after signing in from a pay link, return to that pay page instead of My Account (`woocommerce_login_redirect`, priority 20).
- **Login layout:** `manoush_login_wrap_open` (priority 1) and `manoush_login_wrap_close` (priority 100) wrap the WQMS sign-in in a split screen with a subtitle and a right-hand image.
- **Customizer** (Appearance > Customize):
  - *Login Page:* `manoush_login_image` (right-side image), `manoush_login_subtitle`.
  - *Disclaimers:* `manoush_login_disclaimer`, `manoush_checkout_disclaimer`.
- **Disclaimers:** login page (`woocommerce_login_form_end`), checkout (`woocommerce_review_order_before_submit`), product page (`.wqms-product-disclaimer`, priority 29), cart (`.wqms-cart-disclaimer`, before the checkout button).
- **Footer extras:** a dismissible catering disclaimer popup on the page with slug `catering` (reappears on every load); floating Call Now and Email buttons on the Contact page.

### `inc/checkout.php`

- **Payment heading:** the card gateway (`wqms_square`) is titled "Pay with Card".
- **Button text:** "Pay $4.40" for the card method; "Pay for Order" on the order-pay page.
- **Coupon changes:** the "Have a coupon?" link is removed from checkout (the field is on the cart, hook removed on `wp`). The cart's coupon button reads "Apply" instead of "Apply coupon" (`gettext` filter, cart only).
- **Cart totals read like checkout** (only while the cart totals box is printing, so the mini-cart keeps WooCommerce's figures): coupon row labelled **Discount** (cart and checkout), Subtotal (ex GST), discount without GST, a **GST** row, Total without the "(includes $x Tax)" note.
- **Placed-order GST helpers**, used by the Order Received page and My Account order detail: `manoush_order_splits_gst()`, `manoush_order_line_total_html()`, `manoush_order_totals_with_gst()`. They show lines and subtotal without GST, then Discount, GST, Total, so the rows add up. They do nothing when prices are shown without tax, when there is no tax, or when the order has shipping or fees.
- **Fonts:** enqueues Google Fonts and `typography.css`. Enqueues `checkout.css` on checkout pages.

### `inc/my-account.php`

Helpers for the redesigned account: page detection (`manoush_acc_is_page`), current endpoint, active menu item (a single order counts as Orders), hero copy, breadcrumbs, dashboard card text and icons, inline SVG icons, an allow-list so the confirm-email notice keeps its SVG, the Orders status cell (icon, status, pickup estimate), body class `manoush-account-page`, asset enqueue, and the **mobile bottom bar and full-screen Account drawer** (printed in the footer, hidden on desktop).

### `inc/thankyou.php`

Order Received logic. The custom layout is used only for orders that have a store (`_wqms_store_id`) in status pending, on-hold, processing, prepared or completed. The status text (`manoush_ty_status_copy()`: Awaiting confirmation, Preparing, Ready for pickup, Picked up) and the 4-step bar come from here. There is no countdown, estimate or delay message: preparation time was removed from the whole site (see the plugin's plugin-context.md, section 28). The page reads the **WooCommerce order status**, so a status change anywhere (admin, Square, buttons) shows to the customer after a refresh.

### `inc/catering.php`

Catering orders on the theme side: `manoush_cat_is_catering()` (asks the plugin), the "Catering" tag next to the order number, and summary rows (Subtotal, GST, Total and, once something is paid, Upfront paid and Remaining). Every plugin call is guarded so the theme works if the plugin is off.

## 7. Elementor widgets (`widget-elementor/`)

Loaded only when Elementor is active, under a "Manoush & Co" category in the panel. One shared stylesheet and script. Classes extend `class-manoush-widget-base.php`.

Banner, Intro, Occasions, Packages (Products), Why Us, Steps, Enquiry Form, Reviews, FAQs, Stores, Call to Action.

## 8. JavaScript

- **`main.js`:** header account dropdown (open/close, click-outside, Escape, arrow keys, logged-in state), and the login page tabs (`.manoush-login__tabs`).
- **`assets/my-account.js`:** the mobile Account drawer (focus trap, close on desktop width).

## 9. One-off admin tools (`dev-dependencies.php`)

Always included. Each acts only when its URL flag is present and the user is an admin. **Treat as dangerous and remove when no longer needed.**

| URL flag | Does |
|---|---|
| `?wqms_set_placeholder=1&attachment_id=ID` (`&dry_run=1`, `&limit=N`) | Sets a placeholder featured image on products without one |
| `?extract_all_skus` | Lists all SKUs |
| `?extract_all_product_links` | Lists all product links |
| `?delete-products=dry` / `=live` | Bulk-deletes products and categories (except excluded categories). **Live deletes data.** |
| `?wqms_assign_all=1` (`&dry=1`) | Makes every product available at every store |

## 10. Conventions and gotchas

- **Never edit the parent theme.** Copy a template here to override it.
- **Line endings:** several files use CRLF (the theme's CSS/PHP edited on Windows). Keep the file's existing style when editing by script.
- **CSS edits:** add them to `custom-design.css` or the page's file under `assets/`, using the `body[class]` / `div#order_review` prefixes. If a rule seems ignored, check for a parent rule with an `#id` or `!important`.
- **Nothing is checked in a browser by default.** Verify visually after each change; mobile (about 767px and below) and tablet rules exist in most files.
- **No git here.** The plugin has git; the theme does not.
- **Prices:** product prices are stored without GST; the site shows prices with GST, and the order pages split GST out as described above.
- **Cart is the classic cart** (`table.cart`, `td.actions .coupon`); the checkout customisations target the classic checkout form too. Block-based cart or checkout pages would not pick these up.
- **Static mock-up:** `login-design.html` is only a reference for the login design.

## 11. Coupling with the WQMS plugin

The theme depends on these plugin pieces. Change them together.

- **Order meta:** `_wqms_store_id` (decides the custom Order Received layout), catering reference and flags via `WQMS_Catering::is_catering_order()`.
- **Statuses:** the plugin adds **Prepared** (`wc-prepared`) and relabels *Processing* as **Preparing** and *Completed* as **Picked Up**. The progress bar keys off these.
- **Sign-in:** `WQMS_Auth::render_form()` is the My Account login and the pay-link login.
- **Header menu:** capability `wqms_manage_own_store`, role `wqms_store_owner`.
- **Emails, Square sync and store-owner screens** live in the plugin, not here. The theme does not change them.
