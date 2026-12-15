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
    order-reviews/           Order Reviews module: customers review an order, admin moderates,
                             approved ones show in an Elementor widget (section 12)
  assets/
    typography.css           Barlow (headings) + Inter (body)
    checkout.css             Checkout, order summary, Pay Now page, logged-out pay sign-in
    checkout-loader.css      Checkout loader: the site logo flips instead of WooCommerce's grey spinner
    product-tags.css         Product tag chips on the cards and the "Filter by" row
    my-account.css           Whole logged-in My Account redesign + login-page bits
    my-account.js            Mobile Account drawer
    thankyou.css             Order Received page
    catering.css             Catering tag and the pay box
    botanical.svg            Decorative graphic
  woocommerce/               Template overrides (section 5)
  template-parts/header/     header-top-1.php, mobile-menu.php (parent overrides)
  wc-template-parts/         content-shop-header/top/footer.php (parent overrides)
  widget-elementor/          11 custom Elementor widgets + CSS/JS (section 7)
  widget-elementor-reviews/  Review Cards widget (static, hand-entered). Its CSS and slider script are
                             also used by the Approved Order Reviews widget (section 12)
  login-design.html          Static mock-up of the login page. NOT loaded by the site
  screenshot.jpg             Theme screenshot
```

## 3. How it loads

`functions.php` requires, in order: the Elementor widgets, `inc/thankyou.php`, `inc/my-account.php`, `inc/catering.php`, `inc/checkout.php`, `inc/order-reviews/order-reviews.php`, `inc/product-tags.php`, and (at the very end) `dev-dependencies.php`.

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
- **`assets/checkout-loader.css`** (enqueued by `inc/checkout.php`, checkout page only, not Order Received): restyles WooCommerce's `.blockUI.blockOverlay`. Placing the order = full-screen veil, the flipping logo and "Placing your order…"; refreshing totals or payment methods = a soft veil and a smaller flipping logo on that box. The logo is Theme Options > logo (falls back to the Customizer logo; with none, the default spinner stays) and is passed in as the CSS variable `--manoush-loader-logo`. Reduced-motion users get a pulse instead of a flip.
- **`assets/my-account.css`:** account hero, sidebar card, dashboard cards, Orders table, order detail (view-order), notices, mobile bottom bar and drawer.
- **`assets/thankyou.css`:** Order Received cards, status text, 4-step progress bar.

## 5. WooCommerce template overrides (`woocommerce/`)

| File | What changed |
|---|---|
| `checkout/form-checkout.php` | Core 9.4.0 copy. The right column is wrapped in `.manoush-checkout-side`, with the payment block printed there after the order review. Hooks and fields unchanged. |
| `checkout/review-order.php` | Order summary table: items listed **without GST**, "Price (ex GST)", per-unit price under quantities, rows Subtotal (ex GST), coupon/discount, GST row(s), Total (incl. GST). |
| `checkout/thankyou.php` | Custom Order Received page for pickup orders: meta row, status text, 4-step bar (Order received, Preparing, Ready for pickup, Completed), Order details card, Payment method card, Billing details card. Uses the GST helpers from `inc/checkout.php`. Fires the plugin's pay box for pending catering orders. |
| `checkout/form-pay.php` | Pay Now page: notice bar, "Order Summary" card headed with the order number ("Order #8100") only for a catering deposit or remaining-balance payment (the "Pay remaining ... online" email link) and not on any other order's pay page, with Subtotal, GST row, Total, Due now; WooCommerce 10.9.0 base. |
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
- **Button text:** "Pay $4.40" for the card method; "Pay for Order" on the order-pay page. For a catering order made through the plugin's prepay flow (`WQMS_Catering_Prepay::is_prepay_order()`), the order-pay button names what is being paid: "Pay upfront $X" while the upfront payment is due, "Pay remaining $X" for the later balance (the amount comes from `WQMS_Catering_Payment::amount_due()`, guarded so the theme works without the plugin).
- **Coupon changes:** the "Have a coupon?" link is removed from checkout (the field is on the cart, hook removed on `wp`). The cart's coupon button reads "Apply" instead of "Apply coupon" (`gettext` filter, cart only).
- **Cart totals read like checkout** (only while the cart totals box is printing, so the mini-cart keeps WooCommerce's figures): coupon row labelled **Discount** (cart and checkout), Subtotal (ex GST), discount without GST, a **GST** row, Total without the "(includes $x Tax)" note.
- **Placed-order GST helpers**, used by the Order Received page and My Account order detail: `manoush_order_splits_gst()`, `manoush_order_line_total_html()`, `manoush_order_totals_with_gst()`. They show lines and subtotal without GST, then Discount, GST, Total, so the rows add up. They do nothing when prices are shown without tax, when there is no tax, or when the order has shipping or fees.
- **Fonts:** enqueues Google Fonts and `typography.css`. Enqueues `checkout.css` on checkout pages.

### `inc/my-account.php`

Helpers for the redesigned account: page detection (`manoush_acc_is_page`), current endpoint, active menu item (a single order counts as Orders), hero copy, breadcrumbs, dashboard card text and icons, inline SVG icons, an allow-list so the confirm-email notice keeps its SVG, the Orders status cell (icon, status, pickup estimate), body class `manoush-account-page`, asset enqueue, and the **mobile bottom bar and full-screen Account drawer** (printed in the footer, hidden on desktop).

### `inc/thankyou.php`

Order Received logic. The custom layout is used only for orders that have a store (`_wqms_store_id`) in status pending, on-hold, processing, prepared or completed. The status text (`manoush_ty_status_copy()`: Awaiting confirmation, Preparing, Ready for pickup, Picked up) and the 4-step bar come from here. There is no countdown, estimate or delay message: preparation time was removed from the whole site (see the plugin's plugin-context.md, section 28). The page reads the **WooCommerce order status**, so a status change anywhere (admin, Square, buttons) shows to the customer after a refresh.

### `inc/catering.php`

Catering orders on the theme side: `manoush_cat_is_catering()` (asks the plugin), the "Catering" tag next to the order number, and summary rows (Subtotal, GST, Total and, once something is paid, Upfront paid and Remaining). Every plugin call is guarded so the theme works if the plugin is off. **Order received until the store starts it:** `manoush_cat_awaiting_store()` now asks the plugin's `WQMS_Order_Status::is_awaiting_store()`, so a normal pickup order (not only a catering prepay one) reads "Order received" on the thank-you page (headline, subtitle, progress bar) and in My Account until the store marks it In progress in Square, then Preparing, Ready for pickup, Picked up; wording only. **Payment wording (catering orders that have had something paid):** `manoush_cat_pay_state()` says where the payments stand (state `upfront` while a balance is still to be paid at the store, `full` once everything is paid; null for other orders and for orders with nothing paid yet, which keep their usual wording), `manoush_cat_status_sentence()` builds the sentence used for the thank-you subtitle and status text ("We've received your upfront payment of $X and your order is being prepared. The remaining $Y is paid when you collect it.", and for a Ready order "Please collect it and pay the remaining $Y at the store."), and `manoush_cat_plain_price()` is a price as plain text. On the Order Received page and the My Account order view the Payment method card shows an "Upfront paid" badge with "$Y due at pickup" while a balance is owed, "Paid in full" once nothing is owed, and the old "Paid" / "Pending" for every other order. An order the plugin settled early (meta `_wqms_prepay_settled_early`, the "settle when Ready" setting) counts as still owing its balance until it is Picked Up, and the summary table's Remaining payment row agrees. `inc/thankyou.php` gained `manoush_ty_subtitle()` (the line under the title; the template now calls it). Styles for the badge and the due line are at the end of `assets/catering.css`. **Pickup date and time:** `manoush_cat_summary_rows()` puts a "Pickup" row first in the order summary (Order Received and My Account order view) when the order has a booked pickup (`WQMS_Catering_Pickup::label()`); orders without one are unchanged. **"Order received" stage:** `manoush_cat_awaiting_store()` is true for a paid prepay catering order the store has not started yet (WooCommerce status Preparing, Square pickup state New). Then the Order Received page headline, subtitle and status sentence say "Order received", the progress bar stays on "Order received", and the My Account status reads "Order received" (`manoush_ty_status_copy`, `manoush_ty_subtitle`, `manoush_ty_get_steps`, `manoush_cat_status_sentence`, `manoush_acc_order_status_html`). It becomes "Preparing" when the store marks the order In progress in Square.

## 7. Elementor widgets (`widget-elementor/`)

Loaded only when Elementor is active, under a "Manoush & Co" category in the panel. One shared stylesheet and script. Classes extend `class-manoush-widget-base.php`.

Banner, Intro, Occasions, Packages (Products), Why Us, Steps, Enquiry Form, Reviews, FAQs, Stores, Call to Action.

The review widgets are separate modules: **Review Cards** (`widget-elementor-reviews/`, hand-entered reviews) and **Approved Order Reviews** (`inc/order-reviews/widget/`, real customer reviews). See section 12.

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
- **Emails, Square sync and store-owner screens** live in the plugin, not here. The theme does not change them. (The two Order Review emails are the theme's own, see section 12.)
- **Order Reviews read** (read-only, nothing in the plugin is changed): the WooCommerce `completed` status (the plugin calls it Picked Up; for catering it is set when the final payment is recorded, so Picked Up means fully paid), `manoush_cat_is_catering()` for the Catering tag, and the order meta `_wqms_pickup_at` (catering pickup time, a Unix timestamp) for the age rule of review requests.

## 12. Order Reviews (`inc/order-reviews/`)

Customers review an **order** (not a product). A review starts Pending; an admin approves or rejects it; only Approved reviews appear on the website, in an Elementor slider. Theme-only: no plugin file is touched. Added 2026-12 in six phases. The logic was tested from the command line and over HTTP on the local site; nothing was looked at in a browser, so styling is unchecked.

### The journey

1. An order becomes **Picked Up** (`completed`). If sending is on (WooCommerce > Review Settings), a request email is queued in Action Scheduler and sent after the delay.
2. The email links to `/rate-order/?order=ID&key=ORDER_KEY`. A logged-in owner can also open `/rate-order/?order=ID` from My Account. Same page for guests and customers.
3. The customer picks 1 to 5 stars and writes one comment. The review is saved as **Pending** and the admin gets an email.
4. The admin approves or rejects it under **WooCommerce > Order Reviews**.
5. The **Approved Order Reviews** Elementor widget shows approved ones, with a "Catering" tag on catering orders.

### Files

| File | Job |
|---|---|
| `order-reviews.php` | Loader. Defines `MANOUSH_OR_DIR`, requires the classes, calls each `init()`. |
| `class-manoush-or-review.php` | **Data layer.** `create()`, `get_for_order()`, `can_review()`, `set_status()`, `approved()` (cached query for the widget), `display_name()`, `stars()`. Everything else goes through here. |
| `class-manoush-or-post-type.php` | Post type `manoush_review`, the **Rejected** status, cache-version bump, clears the order pointer when a review is deleted. |
| `class-manoush-or-admin.php` | The admin list (tabs, columns, Approve / Reject / Mark pending, bulk actions, pending badge) and the Moderation box on the edit screen. |
| `class-manoush-or-settings.php` | WooCommerce > Review Settings (option `manoush_or_settings`). |
| `class-manoush-or-request.php` | Schedules and sends the request email, sends the admin email, adds the "Send review request to customer" order action. Registers both WooCommerce emails. |
| `emails/`, `templates/emails/` | The two `WC_Email` classes and their HTML and plain-text templates. A copy in `your-theme/woocommerce/emails/` overrides a template. |
| `class-manoush-or-form.php` | The `/rate-order/` page: shortcode `[manoush_rate_order]`, access rules, form, submit handling, anti-spam. |
| `class-manoush-or-account.php` | The "Rate order" button in the My Account orders list and the review card on the order page and Order Received page. |
| `class-manoush-or-link.php` | **The review email link and the page it opens (phase 3).** `url( $order, $rating )` builds `<order-received URL with key>&mor=1[&rating=N]#review`. `request_order()` says whether the current request is a valid review link (Order Received page, marker `mor=1`, order key matches, order Picked Up). For such a link only, it hooks WooCommerce's `woocommerce_order_received_verify_known_shoppers` (login prompt) and `woocommerce_order_email_verification_required` (guest email check, this order and the `order-received` context only) to skip them. `is_limited_view()` is true when the visitor is NOT the signed-in owner: `thankyou.php` then prints `limited_html()` (the review form + order number and items + a "View your order details" link) and nothing else, so no email, phone, billing address, totals or payment method is shown and the gateway/analytics `woocommerce_thankyou*` hooks do not run again. A signed-in owner gets the full page. Also: saves/restores the cart around WooCommerce's `wc_empty_cart()` (a customer shopping again does not lose their cart), sends no-cache + `Referrer-Policy: same-origin` for the view, and sets the store plugin's own `wqmsStorePromptDeferred` sessionStorage flag for the page load only (cleared on `load`) so the "Where would you like to collect your order?" pop-up does not cover the form. Opening the link saves nothing: `?rating=N` only pre-selects a star. |
| `class-manoush-or-compact.php` | **The compact review form and its pop-up (phase 1 of the review flow change).** `form_html()` (stars first, optional comment, one screen, no scrolling), `done_html()` (thank-you state), `reviewed_chip()` (stars + "Reviewed" in the orders list), `inline( $order )` (the section put on the Order Received page and the order page: the form when the order is Picked Up and not reviewed, the customer's own review once it has one, nothing otherwise; `<section class="mor-inline" id="review">`, with the order key in the form unless the viewer is the signed-in owner), and two AJAX endpoints: `manoush_or_form` (hands out the form for an order, or "already reviewed") and `manoush_or_submit` (saves the review through `Manoush_OR_Form::process_submission()`, so every old protection still applies: order key / ownership, form token, speed check, spam trap, attempts per order, one review per order, moderation). Enqueues its CSS/JS on the My Account pages and the Order Received page. |
| `class-manoush-or-shortcode.php` | `[manoush_order_reviews]`: the same approved-reviews cards and slider for any page (normal editor, Elementor Shortcode widget, templates). Attributes: limit, type, min_rating, orderby, layout, columns, autoplay, speed, arrows, dots, tag, verified, date, empty. |
| `class-manoush-or-product-sync.php` | **Order review to product reviews (new approach, phase 1, 2026-12-10).** When an order review is Approved, one standard WooCommerce product review (comment type `review`, meta `rating`, `verified`, `_manoush_review_id`, `_manoush_order_id`) is created for each product in the order (a variation counts under its parent; refunded lines, deleted products and products the administrator unticked are skipped), so WooCommerce works out the star average, review count and 5-to-1 spread itself. Pending / Rejected / trashed / deleted removes the copies again; editing the stars or text updates them; `woocommerce_order_refunded` re-checks the order. `sync( $review_id )` is idempotent. Review post meta: `_applied_comments` (product => comment), `_excluded_products`. Admin: a "Products this review applies to" tick-list on the review edit screen, a copy removed or un-approved by hand under Products > Reviews stays out, and a "Re-apply all approved reviews to products" button above the Order Reviews list (use it once after going live). Only the display name is copied (no email or IP). Stars-only reviews count towards the rating (the product page list will show only the ones with text). Nothing here touches an order, payment or status. The product page display is in `class-manoush-or-product-page.php` (next row). Tests: `php tests/order-review-products-unit-tests.php` (development copy only: it makes pending test orders and removes them). |
| `class-manoush-or-product-page.php` | **The product page (new approach, phase 2, 2026-12-10).** A rating badge under the price (`woocommerce_single_product_summary` 11: "4.4 star, 22.4K Customer Ratings"; the theme's own rating line is removed on product pages) and a "Customer Reviews" block (`woocommerce_after_single_product_summary` 12, before upsells and related): average, 5-to-1 star bars, and the written reviews (name as "Jessica D.", stars, date, text; stars-only reviews count but are not listed), four per page with "View all reviews" (a real link to `?mor_page=2#reviews`, upgraded by `assets/product-reviews.js` to an in-place load through the public read-only AJAX action `manoush_or_product_reviews`). Shown only when the product has ratings; WooCommerce adds the Google `aggregateRating` markup by itself. **No "Write a Review" button or form:** the default review tab is removed and `comments_open` is false for products on the front end (admin untouched), so a review can only come from an order. Catering-only products have no product page (they redirect to the shop), so their reviews have nowhere to show. Menu cards are unchanged (the parent theme hides loop ratings). Assets: `assets/product-reviews.css` / `.js`. A review now keeps the day it was written (`Manoush_OR_Review::create()` sets `post_date` and `post_date_gmt`), so approving it later does not stamp the approval day. | **Rating badge on product cards (new approach, phase A, 2026-12-10):** `Manoush_OR_Product_Page::card_badge( $product )` prints a link "4.5 star (3.2K Reviews)" (to the product's `#reviews`) on the photo's top-left corner, only for products that have ratings. It is printed by the card templates `woocommerce/custom/product-block/block-panpiestyle4.php` (shop, category, search, Related Products slider; the child override of the parent's card) and `elementor-custom/views/woo-layout-3.php` (home page grid; this file is in the namespace `radiustheme\Panpie_Core`, so it calls `\Manoush_OR_Product_Page` with a leading backslash). Styles: `assets/card-badge.css`, loaded on every front-end page. On narrow screens the word "Reviews" is hidden. The unused layout-1 card (`block-panpiestyle.php`) is not changed. Popularity ordering (phase B) is not built.
| `class-manoush-or-popularity.php` | **Most popular products first (new approach, phase B, 2026-12-10).** Every product gets a score in post meta `_manoush_popularity`: `0.6 * sales + 0.4 * rating`. Sales = number of orders that contained the product in the last N days (setting, 90 by default), counting only Processing / Prepared / Completed orders and leaving catering orders out (`_wqms_catering`), on a log scale against the best seller. Rating = a Bayesian average (prior 4.0 worth 3 reviews) times a confidence `n / (n + 3)`, so one 5-star review is worth little and many good reviews are worth a lot. Weights and constants: filter `manoush_or_popularity_params`. The score is stored, not computed per page view: it is recalculated daily (cron `manoush_or_pop_daily`), about two minutes after an order moves into or out of the paid statuses or a review is approved (`manoush_or_product_ratings_changed`, one debounced cron run), the first time after deployment, and from **WooCommerce > Review Settings > Recalculate now** (which also lists the top ten with their numbers). **Ordering** (setting "Most popular first", on by default): `woocommerce_product_query` marks the main shop and category queries when the sort is the default or `popularity` (not search, not the other sorts); `posts_clauses` then orders by score DESC, menu order, title, ID, with unscored products as 0. The sort dropdown's "Default sorting" is renamed "Most popular first" and the duplicate "Sort by popularity" (WooCommerce's units-sold, which counts catering bulk orders) is removed. **Related Products:** `woocommerce_product_related_posts_query` adds the same ordering and `woocommerce_product_related_posts_shuffle` stops the shuffle, so the best related products come first. Shortcode and Elementor product widgets (home page) keep their own order. Tests: P18 to P24. |
| `class-manoush-or-compact.php` (restyled, new approach phase 3, 2026-12-10) | The review form and its thank-you state follow the mockups: the photo of the order's first item on the left (a small star drawing when no item has a photo, "+N more items" tag), and on the right "How was your experience?" (no sub line and no "Order #… · items" line any more), five olive stars with the word under them, the comment box with a live "0 / 250" counter inside it, "Cancel" and "Submit Review" at the right, and a note that approved reviews also show on the products in the order. One markup is used inline (thank-you page, order page, standalone page, email link) and in the pop-up. The card picks two columns or stacked from its own width (container query, `.mor-c` is `container-type: inline-size`, threshold 720px; photo 340px wide at 16:10, centred beside the form; the card is about 350px tall; stars and their word share one row; the comment box is 86px high). Cancel closes the pop-up, or clears the form on a page; it is shown only with JavaScript (`html.mor-js`). All protections, field names and the AJAX endpoints are unchanged; stars are now olive (matching the product page). The pop-up is 800px wide (bottom sheet on phones). Photo upload is not built (phase 4). **Placement:** on the thank-you page (`woocommerce/checkout/thankyou.php`) and the order page (`woocommerce/myaccount/view-order.php`) on the thank-you page, once the order is Completed (picked up) the review card REPLACES the status panel and progress bar (between the order summary row and the order cards), the heading becomes "Thank you, your order has been delivered!". The heading follows the stage at every step (`manoush_ty_title()` in `inc/thankyou.php`, filter `manoush_ty_title`): pending / on-hold "Thanks, we are confirming your order!", received (catering, store not started) "Thanks, your order has been received!", processing "Thanks, your order is being prepared!", prepared "Your order is ready for pickup!", completed "Thank you, your order has been delivered!" and the line under it "Thanks for ordering with us. We'd love to hear how it was."; before that the usual heading, status and progress bar show. On the order page (view-order) the card stays BELOW the order cards; the old "Rate Your Order" button that opened another page is gone from those pages (it stays only in the My Account orders list, where it opens the pop-up). |
| `widget/` | The Elementor widget (`class-manoush-or-widget.php`), its loader and its small stylesheet. |
| `assets/` | `rate-order.css/js` (the standalone page form), `review-card.css` (the account/thank-you card), `review-compact.css/js` (the compact form and the pop-up: a native `<dialog>`, opened from the `a.manoush_rate` link in the orders list; any `form[data-mor-form]` is sent by AJAX and replaced in place; without JavaScript the link and the form fall back to the `/rate-order/` page). |

**Review flow (changed, in phases).** The comment is now **optional** (stars are required; `Manoush_OR_Review::create()` has no minimum, `MAX_COMMENT` 250 stays). A stars-only review counts but is never shown on the website: `approved()` filters empty text out, so the widget and the shortcode are unchanged. Phase 1 (done): compact form + pop-up on the orders list + the "Reviewed" chip. Phase 2 (done): the same form inline on the Order Received page (under the order progress panel) and the order page; the "Rate Your Order" button under Billing details and the invite card are no longer printed there (`Manoush_OR_Account::rate_button()` and `card()` stay in the class, unused by these pages). Phase 3 (done): the review email has five tappable stars plus the Rate Your Order button, all opening the Order Received page with the form (see `class-manoush-or-link.php`); registered customers and guests are not asked to log in or verify their email for that link; the standalone `/rate-order/` page now shows the same compact form (and still takes the plain post without JavaScript, with its messages). Not built (phase 4, not approved): private routing of low ratings, a Google review button, a reminder email. Old note, now done: the email's tappable stars and the link going to the Order Received page, and a redesigned fallback page. Tests: `php tests/order-reviews-unit-tests.php` (development copy of the site only: it adds and removes test reviews).

Template edits outside this folder: `woocommerce/myaccount/view-order.php` (inline review section; the duplicate "Rate order" button is filtered out), `woocommerce/checkout/thankyou.php` (inline review section in both the custom and the default layout). One shared script edit: `widget-elementor-reviews/assets/review-cards.js` (new optional data attributes; defaults keep the old behaviour).

### Data

- **Post type** `manoush_review`, not WordPress comments (comments are switched off site-wide in `functions.php`). Only users with `manage_woocommerce` can see or edit; "Add New" is blocked.
- **Statuses:** Pending = `pending`, Approved = `publish`, Rejected = `rejected` (custom).
- **Capabilities (do not change `map_meta_cap`):** every capability of the post type is mapped to `manage_woocommerce`, and `map_meta_cap` MUST stay `false` in `class-manoush-or-post-type.php`. With `true`, WordPress treats `manage_woocommerce` as the post type's own meta capability and then answers `current_user_can( 'manage_woocommerce' )` with **no for everyone, administrators included**. WooCommerce > Settings and Status, the plugin's settings and the WooCommerce Status widget disappear and `wc-settings` says "Sorry, you are not allowed to access this page". This happened on staging in 2026-12 and was reproduced locally. Nothing is written to the database, so the fix is only the file; the menus return on the next page load. If a capability check is ever added here, test it as an administrator, a customer and a logged-out visitor.
- **Post meta:** `_order_id`, `_rating` (1 to 5), `_order_type` (`normal` or `catering`), `_user_id` (0 for guests), `_customer_name` (first name and last initial), `_moderated_by`, `_moderated_at`. The review text is the post content (5 to 250 characters, `Manoush_OR_Review::MAX_COMMENT`).
- **Order meta:** `_manoush_review_id` (pointer to the review; display relies on it), `_manoush_review_request_sent` (timestamp; one request per order).
- **One review per order.** `create()` checks by pointer and by order ID, and a lowest-ID tie-break removes a duplicate made by a double submit.
- **Trashing** a review frees the order to be reviewed again. Restoring it from the bin afterwards could leave two reviews on one order; delete the extra one.

### Rules worth knowing

- **Who may review:** anyone with the order key in the link, or the logged-in owner. Everyone else gets one generic "link is not valid" message. The order must be Picked Up.
- **A rejected review looks the same to the customer as an approved one** ("Thanks for your review"); only Pending says "Under review". A rejection is never revealed.
- **Request emails** are **off by default**. Settings: master switch, delay in hours (0 = next queue run), skip orders older than N days (default 14), include catering. The age is measured from the catering pickup time (`_wqms_pickup_at`) when there is one, otherwise from the date placed, so catering booked weeks ahead still gets asked. Only a status change to Picked Up queues a request: orders already Picked Up are not asked later. The order action "Send review request to customer" ignores all of these.
- **Email wording** (subject, heading, extra text, admin recipient) is edited under WooCommerce > Settings > Emails: "Order review request" and "New order review".
- **The review page** is a real page (slug `rate-order`, option `manoush_or_page_id`) created on the first admin load and recreated if deleted. It is never cached, marked `noindex`, left out of the sitemap, and sends `Referrer-Policy: same-origin` so the key in the URL is not passed to other sites. Do not add it to a menu or share its URL with a key in it.
- **Anti-spam:** nonce, hidden honeypot field (a bot that fills it sees a fake success and nothing is saved), signed timestamp (faster than 3 seconds, forged or older than 24 hours is refused), and at most 10 attempts per hour **per order**. Per order, not per IP, because behind a proxy or CDN every visitor can share one IP.
- **Cost on the orders list:** account pages do not search for a review by order ID (`get_for_order( $order, false )`); only `create()` does the deeper search.

### The Elementor widget "Approved Order Reviews"

Group "Manoush & Co". Reuses the markup, CSS and slider script of Review Cards (handle `manoush-review-cards`), so it only registers if `widget-elementor-reviews/` is loaded. Settings:

- **Content:** number of reviews, show from (all / normal / catering), minimum rating, order (newest / highest rated), star rating, Catering tag and its text, "Verified order" label and its text, date, message when empty.
- **Layout:** slider or grid, cards per row (responsive), space between cards (responsive), alignment (responsive).
- **Slider:** autoplay, time per slide, pause on hover, loop arrows, arrows, dots.
- **Icons:** rating icon, previous and next arrow icons (Elementor icon picker; empty = built-in).
- **Heading:** small title (default "Reviews"), heading ("What Our Customers Say"), heading tag, optional description, alignment; styled in Style > Heading. Rendered by `Manoush_OR_Shortcode::heading_html()` so the shortcode (`eyebrow`, `heading`, `description`) matches. Empty texts leave no block.
- **Top-right pill** (same soft pill as the Google / Uber Eats badges on Review Cards): only on catering reviews, text editable (default Catering). Other orders get no pill. "Verified order" is off by default so the cards match the Review Cards design.
- **Use anywhere (shortcode):** a note in the panel showing `[manoush_order_reviews]` and its options, for pages not built with Elementor. The shortcode uses the standard look; the Style tab applies to the widget only.
- **Style:** cards (background, border, radius, padding, shadow), text (name, verified/date, review: typography and colour), stars (size, space, filled and empty colour), Catering tag, arrows (size, icon size, radius, spacing, normal and hover colours), dots.

The shortcode `[manoush_order_reviews]` renders the same cards for places Elementor is not used; it registers the shared CSS and script itself when Elementor has not. The cache version is `microtime`, not `time()`: with whole seconds, two changes in one second left a stale cached list for 12 hours.

Reviews come from `Manoush_OR_Review::approved()`, cached in a transient keyed by the settings and by the option `manoush_or_cache_version`. That option is bumped whenever an approved review is added, edited, rejected, un-approved, trashed or deleted, so a moderation change shows at once. Old transients expire after 12 hours. Elementor 4 skips most style controls on the public frontend; they load in the editor and when CSS is generated, so testing the widget's controls from a plain page request shows them missing.

### Deploying

1. Copy the theme. Visit any wp-admin page once: that creates the **Rate your order** page. Check it opens at `/rate-order/` and that no older page with that slug holds different content.
2. WooCommerce > Review Settings: set the delay and age, then **tick "Ask customers for a review"** when ready. It is off until then.
3. Check WooCommerce > Settings > Emails: both review emails are enabled; adjust the wording.
4. Make sure Action Scheduler runs (WP-Cron or a real cron). Requests are queued there and arrive late if it does not.
5. Add the **Approved Order Reviews** widget to the pages you want, and set its style. It shows nothing to visitors until at least one review is approved (set "message when empty" if you want text).
6. Test once with a real order: mark it Picked Up, use "Send review request to customer", submit a review, approve it.

### Not done

- Reviews cannot be edited or withdrawn by the customer.
- No reply from the store to a review.
- No review schema (structured data) is output. The `review-schema` plugins are installed but were not touched.
- No automated test suite in the theme (the theme is not under git). The checks were run as throwaway scripts.

## 13. Product tags (`inc/product-tags.php`, `assets/product-tags.css`)

Uses WooCommerce's own product tags (Products > Tags; the Tags box and Bulk edit on the product list). No new data. A tagged product (for example Cheese, Sujuk, Veg) gets three things, all additive:

- **Chips on the cards** (`woocommerce/custom/product-block/block-panpiestyle4.php`, after the title): at most 3 per card, alphabetical, each a link to the tag page. Only on shop, menu, tag, category and search pages (`Manoush_Product_Tags::is_listing()`), so Elementor product widgets elsewhere are unchanged.
- **"Filter by" row** (`wc-template-parts/content-shop-top.php`, below the sort bar): every tag that a product in the current list has, with a count. Each chip is a plain link to that tag's page, so store availability, hidden catering items, sorting and pagination all apply by themselves (the menu is paginated, so a hide-the-cards filter would only cover one page). The active tag is highlighted with a "Clear filter" link. The list is built by re-running the page's own query without paging or the tag restriction (`tags_in_list()`); it forces `post_type` to product and `nopaging` on, because the copied query vars otherwise give `LIMIT 0, -1` or fall back to posts.
- **Search**: a search word also matches a product's tag name (`posts_search` filter, frontend only). It adds `OR a tag has a name like the word` next to WordPress's content test, per word; excluded words (-word) and wp-admin searches are left alone, and if the clause is not in the expected shape the search is untouched. Works for the header search (`?s=`) and `post_type=product` searches. WordPress caches query results per request: tag changes made in the same request as a search will not show until the next one.

Nothing is shown if no product has a tag. Tag first-pass suggestions (from product titles) are in `product-tags/` next to wp-config.php: `product-tags-review.csv` to review, `product-tags-import.csv` (columns ID, Tags) for WooCommerce > Products > Import with "Update existing products" ticked.
