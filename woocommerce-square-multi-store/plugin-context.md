# WooCommerce Square Multi-Store — plugin context

Single source of truth for this project. Update it whenever the architecture or
feature set changes.

- **Plugin slug:** `woocommerce-square-multi-store`
- **Text domain:** `woocommerce-square-multi-store`
- **PHP prefix:** `wqms_` / class prefix `WQMS`
- **Version:** 1.5.1
- **Last updated:** 2026-10-27

---

## 1. Purpose

Let one WooCommerce site take card payments for several physical pickup stores,
each of which has its own Square seller account and Square location, through a
single payment method at checkout. WooCommerce owns the cart, customer and
order; Square processes the payment against the correct seller.

## 2. Business requirements

- Several physical pickup stores; currently three, but the number is configurable.
- Each store has its own Square seller account and its own Square location.
- Stores are represented by WooCommerce product categories.
- Customers collect from a store; there is no shipping.
- A cart may not mix products from different stores.
- Customers see one payment method, not one per store.
- The payment must be created against the correct seller account.

Nothing about "three stores" is encoded anywhere. Stores are data.

## 3. Architecture

```
Customer → WooCommerce cart
             ↓
   product → store mapping (product category → store)
             ↓
        store resolver  ──────────────→ blocks checkout if ambiguous or mixed
             ↓
      one resolved store
             ↓
  Square Web Payments SDK (browser) → single-use payment token
             ↓
        WordPress backend
             ↓
  store's OAuth access token (decrypted server-side, renewed if needed)
             ↓
       Square Payments API
             ↓
     WooCommerce order updated
```

The browser never receives an OAuth access token, refresh token, application
secret or encryption key. It receives only the Square application ID and
location ID, which the Web Payments SDK requires and which are public.

**The official WooCommerce Square plugin is not used, extended or depended on.**
This is a dedicated gateway built directly on Square's public APIs via the
WordPress HTTP API. There is no credential switching of any kind.

## 4. File structure

```
woocommerce-square-multi-store/
├── woocommerce-square-multi-store.php   Header, constants, bootstrap, activation hooks,
│                                        HPOS + Blocks compatibility declarations
├── uninstall.php                        Configuration cleanup (keeps order metadata)
├── readme.txt                           User-facing documentation
├── plugin-context.md                    This file
├── wqms-checkout-debug.php              Standalone diagnostic plugin, inactive by default
│                                        (see section 19)
├── includes/
│   ├── class-wqms.php                   Orchestrator + plugin-wide primitives: settings,
│   │                                    encryption, logging, currency, request context
│   ├── class-wqms-store.php             Store model, connections, store resolver,
│   │                                    cart and place-order validation
│   ├── class-wqms-availability.php      Availability taxonomy, per-store product rules,
│   │                                    legacy category migration
│   ├── class-wqms-pricing.php           Per-store prices, the price index table,
│   │                                    catalogue sorting and filtering, order audit
│   ├── class-wqms-hours.php             Per-store opening hours in the store's own timezone
│   ├── class-wqms-locator.php           Postcode dataset, distance, nearest-store search
│   ├── class-wqms-selector.php          Customer's store choice: session, modal, banner,
│   │                                    shortcode, catalogue filtering, cart pruning
│   ├── class-wqms-roles.php             The wqms_store_owner role and per-store order access
│   ├── class-wqms-notifications.php     Store-level order emails and notices
│   ├── class-wqms-square-api.php        All Square HTTP: OAuth, locations, payments, refunds
│   ├── class-wqms-oauth.php             Authorization flow, state, token lifecycle, revocation
│   ├── class-wqms-gateway.php           WC_Payment_Gateway: settings, checkout, payment, refund
│   ├── class-wqms-blocks.php            Blocks checkout payment method registration
│   ├── class-wqms-webhooks.php          Webhook REST endpoint, signature, event handling
│   ├── class-wqms-store-admin.php       Store owner's cut-down admin experience: products
│   │                                    (availability + price) and, now, their own opening
│   │                                    hours (see section 13b)
│   ├── class-wqms-customers.php         Read-only, order-derived store customer list, for
│   │                                    both roles (see section 13b)
│   ├── class-wqms-importer.php          Store-wise product CSV import (see section 21)
│   ├── class-wqms-delivery.php          Delivery mode: store links, switch, buttons (see section 22)
│   ├── class-wqms-auth.php              Email OTP sign-in, registration, marketing consent (section 23)
│   ├── class-wqms-owner-menu.php        Store owner's cut-down wp-admin sidebar (section 25)
│   ├── class-wqms-payment-log.php       Payment attempt log: table, lifecycle, location check, admin tab (section 26)
│   ├── class-wqms-order-status.php      Pickup statuses, preparing-time estimate, order-list actions (section 27)
│   ├── class-wqms-test-mode.php         Test mode: keep every store open (section 28)
│   ├── class-wqms-order-sync.php        Two-way order sync with Square Orders (section 29)
│   ├── class-wqms-square-customers.php  Square customer search/create/link for synced orders (section 32)
│   ├── class-wqms-environment.php       Sandbox/Production markers, switch notice (section 30)
│   ├── class-wqms-order-list.php        Store column and store filter on the orders list (section 31)
│   ├── emails/class-wqms-email-customer-prepared-order.php   "Ready to pick up" email (section 27)
│   └── class-wqms-admin.php             Settings UI, store management, admin actions, notices
└── assets/
    ├── js/square-checkout.js            Classic checkout / order-pay SDK integration
    ├── js/blocks-checkout.js            Blocks checkout payment method (no build step)
    ├── js/store-selector.js             Store modal, prompt and switching
    ├── js/wqms-delivery.js              Pickup/delivery mode switch
    ├── js/wqms-auth.js                  OTP sign-in / registration form (section 23)
    ├── js/admin-payment-logs.js         Payment Logs filter bar (section 26)
    ├── js/admin-order-status.js         Shows the preparing-time field on the order screen (section 27)
    ├── js/wqms-delivery-block.js        Editor registration for the switch block
    ├── js/admin-settings.js             Settings screen tabs, copy buttons, secret reveal
    ├── js/admin-stores.js               Store image picker (media library)
    ├── js/admin-store-cards.js          Store card/section accordion, opening-hours helpers,
    │                                    unsaved-changes hint (see section 11a)
    ├── css/wqms-auth.css                OTP sign-in form
    ├── css/admin.css                    Minimal admin styling
    ├── css/admin-settings.css           Settings screen layout
    ├── css/admin-ui.css                 Hand-written rules for the settings screen (Tailwind's utilities come from its CDN script)
    ├── css/store-selector.css           Selector, banner and modal styling
    └── css/wqms-delivery.css            Mode switch and delivery buttons
```

Twenty-four PHP classes. The store model, its connections and the resolver share one
file because every consumer needs all three together; encryption, settings and
request-context helpers live on the main class as plugin-wide primitives rather
than in a class of their own.

Neither Square SDK is a registered script dependency; both checkout scripts
fetch it themselves. Section 17, decision 16, says why.

## 5. Store selection and product availability

The customer chooses the pickup store; products declare where they are sold.

This replaced an earlier model in which the store was derived from the product's
category. That model could not answer the question "which store does the
customer want?" once the same product was sold at more than one store — the
information simply does not exist in the catalogue. It only exists in the
customer's head, so it has to be asked for.

**Selection** (`WQMS_Selector`) is held in the WooCommerce session, so guests
are supported. Logged-in customers additionally get it remembered in user meta
as a default for their next visit. A `?wqms_store=<id>` link sets it. A guest's
choice is only saved if WooCommerce has issued them its session cookie, and
`set_selected_store()` now asks for it (decision 20). At order
creation it is stamped onto the order as `_wqms_store_id`, and from then on the
order's own record is authoritative.

**Availability** (`WQMS_Availability`) is a taxonomy, `wqms_store_availability`,
whose terms mirror the store registry (slug = store ID, synced automatically).
The rule is inverted from the obvious one:

| Product's terms | Meaning |
|---|---|
| none | sold at every store — the default |
| one or more | sold only at those stores |

So a forgotten tick leaves a product visible everywhere rather than silently
unbuyable, and most products need no attention at all. Variations resolve
through their parent.

Rules enforced at checkout:

| Situation | Result |
|---|---|
| Store selected, all items available there | Allowed |
| No store selected | Blocked (`wqms_no_store_selected`) |
| An item is not sold at the selected store | Blocked (`wqms_items_unavailable`) |
| Selected store is unknown or disabled | Not selectable; treated as no selection |

Validation runs on `woocommerce_check_cart_items` (classic),
`woocommerce_store_api_cart_errors` (Blocks) and
`woocommerce_add_to_cart_validation` (keeps unavailable items out of the cart in
the first place). It is skipped entirely when no store is enabled, so an
unconfigured plugin never blocks an existing shop.

Switching store never removes anything. The customer is told which items the new
store does not sell and decides: keep them and switch back, or remove them with
one action. Checkout stays blocked while the basket is inconsistent, so an order
can never be placed against a store that cannot fulfil it.

The chooser is a modal of store cards: image, radio, name, address, an Open
Now / Closed Now badge and today's hours, with a postcode search beneath that
reorders the cards by distance.

Choosing is **two-step**: picking a card only marks it, and Continue commits it.
Nothing reloads while the customer is comparing options. The prompt can only be
dismissed once a store is chosen; "I'll choose later" defers it for the browsing
session only, so it returns on a later visit rather than being dismissed for
good, and checkout still refuses to proceed without a store.

Each card with configured hours also carries a collapsed "Opening hours" section
(`<details>`) listing the whole week from `WQMS_Hours::get_weekly_hours()` -- the
store's own timezone, split periods joined by commas, "Closed" for shut days. A
store with no hours shows no section. `store-selector.js` ignores clicks inside
`[data-wqms-hours-panel]`; without that guard its card-level click handler would
select the store when the section was opened. The section lives inside the card
(not beside it) because the locator reorders the cards by moving them.

Extra lines can be added to a card through the `wqms_store_choice_details`
filter. Opening status is rendered natively as a badge rather than injected
through that filter, which would show it twice.

Every availability decision funnels through
`WQMS_Availability::is_available()`, filterable via
`wqms_product_is_available_at_store`. Per-store stock, if it is ever needed,
belongs there and nowhere else.

**The Products list's "Pickup stores" column** (`WQMS_Availability::render_column()`)
reads "All stores" for two cases that mean the same thing: no terms at all
(the inverted default above), and terms that happen to name every store
currently configured — which is what accumulates from ticking each store in
one at a time, by hand or via the store-wise CSV importer (section 21),
without ever clearing the product back to "no terms." Both cases are
compared against `WQMS_Store::get_stores()` fresh on every render, so
nothing here counts or names the current stores; a store added or removed
later is picked up automatically. A product whose *only* terms reference
stores that have since been deleted (terms are kept on purpose, see below)
reads "Not available at any store" rather than showing bare leftover slugs.

**The Products list "Pickup Store" filter** (`WQMS_Availability::render_store_filter()`
and `apply_store_filter()`, query argument `wqms_pickup_store` -- not `wqms_store`,
which sets a customer's store on the frontend) lists every configured store,
disabled ones included, straight from the registry; "All stores" is the empty
option, not a record. Picking a store shows the products *sold at* it, using
`get_tax_query()` -- the storefront's own rule -- so products with no terms and
products available at every store appear under every store. The filter is
applied server-side in `pre_get_posts`; an unknown value is ignored rather than
hiding the catalogue. The customer chooser still lists enabled stores only.

Note: the CSV import path and the admin UI have always shared this same
taxonomy through the same narrow setter (`set_store_availability()`), so
this was purely a display gap, not a data or import-logic one.

The store's legacy `category_id` is retained only to drive the one-time
migration tool, and is ignored by routing.

## 5a. Store-wise pricing

Prices live in product meta `_wqms_store_prices`, one entry per store, each with
an optional regular and sale price. Resolution:

| Product's entry for this store | Result |
|---|---|
| absent | WooCommerce's own prices apply unchanged, including any global sale |
| present | the store's regular price applies, and the product is on sale there **only** if the store has its own sale price |

The first rule means a product nobody has touched behaves exactly as before. The
second means a global sale never leaks into a store that has its own pricing.

Resolution is applied through `woocommerce_product_get_price`,
`_get_regular_price`, `_get_sale_price` and `woocommerce_product_is_on_sale`, so
the price is consistent across product pages, listings, search, basket, checkout
and order totals without each of those being handled separately. Reads use the
`edit` context internally, which skips WooCommerce's own value filters and so
cannot recurse.

**Order verification.** A basket is priced for whichever store was selected while
shopping. Before contacting Square, `WQMS_Pricing::audit_order()` re-derives every
line from the store recorded on the order and refuses the payment if they differ.
This closes the gap where a basket priced at one store could be charged through
another — via a second tab, a stale session or a crafted request. It reports
rather than rewrites: silently changing an amount the customer agreed to would be
worse than refusing. Comparison goes through `wc_get_price_excluding_tax()` so
tax-inclusive pricing is handled correctly.

### Price index

`{prefix}wqms_store_price` — the one custom table in the plugin, approved as a
deliberate exception. `wc_product_meta_lookup` holds a single row per product
with nowhere for a second price, so store-aware sorting and price filtering are
impossible without a per-store index.

| Column | Purpose |
|---|---|
| `product_id`, `store_id` | Composite primary key |
| `min_price`, `max_price` | The store's effective price (equal for simple products) |
| `onsale` | Whether the store's own sale price applies |

Rows exist **only** where a product carries store pricing, so an untouched
catalogue costs nothing and the table stays proportional to the prices actually
set. Everything else falls back to WooCommerce's own figures through a LEFT JOIN
and `COALESCE`.

The index is maintained on product save, price change and product deletion, and
can be rebuilt from the settings screen after an import.

**Sorting and filtering** are redirected by rewriting the column references
WooCommerce produces (`posts_clauses`, priority 999) rather than reimplementing
each ordering method. Catalogue sorting, the price filter widget and anything
else built on those same lookup columns are all covered by one hook.

**The Blocks price-range slider** builds its range as raw SQL with no hook of its
own, so the generic `wpdb` `query` filter is used, matched narrowly against that
one statement. This is coupled to WooCommerce's SQL and is written to fail safe:
if the statement changes shape the match simply misses and the default range is
shown. Worth re-checking on major WooCommerce upgrades.

## 5b. Roles and per-store access

Three roles: Administrator, **Store Owner** (`wqms_store_owner`), Customer. The
role is created by this plugin on activation and removed on uninstall. No core
role is modified — see the reasoning in section 13a.

| Capability | Granted | Why |
|---|---|---|
| `read` | yes | wp-admin access |
| `edit_shop_orders` | yes | reach the orders screen |
| `edit_others_shop_orders` | yes | **required**: orders are not authored by the owner, so without it no order opens at all |
| `read_private_shop_orders` | yes | |
| `wqms_manage_own_store` | yes | gates this plugin's own store-owner screens |
| `manage_woocommerce` | **never** | other plugins check it to decide whether to show their screens |
| product, delete and user capabilities | never | |

The broad order capabilities are safe because access is denied per order.

**Enforcement is layered.** The list and search filters keep another store's
orders out of sight; the meta-capability check is what actually stops them being
opened, and it covers the edit screen, order actions, bulk actions and REST at
once. Hiding rows alone would leave the order reachable by URL.

Two things that are easy to get wrong here, both verified by test:

1. WooCommerce translates `edit_shop_order` into `edit_post` at priority 0 under
   HPOS, so a filter matching only the shop-order capability names never fires.
   Both forms are matched, and the subject is resolved with `wc_get_order()`
   rather than assumed to be a post.
2. **A store owner with no assignment is not an administrator.** Treating an
   empty assignment as "unrestricted" hands them every order, because they hold
   `edit_others_shop_orders` with nothing to narrow it. Role membership and
   assignment are therefore separate checks: no assignment means no orders, an
   empty list, and no refunds.

Orders placed before store recording existed carry no `_wqms_store_id`. They are
never attributed by guesswork and stay with the administrator.

**Refunds are the administrator's alone.** WooCommerce's refund endpoint only
checks `edit_shop_orders`, which a store owner holds, so the endpoint is refused
server-side; hiding the button is cosmetic on top of that.

**Migration** from `shop_manager` is opt-in, one user at a time, and requires a
store to be chosen. No user's access changes without an administrator choosing it.

### The store owner's product screen

A dedicated screen (`WQMS_Store_Admin`), not the WooCommerce product editor.
Locking individual fields inside that editor would mean maintaining a list of
everything a store owner must not touch, and any field added later by WooCommerce
or another plugin would default to editable. Here the only writable values are
availability and price for one store, so there is nothing to forget.

The store being edited is taken from the request and then checked against what
the user may actually touch: a store owner is pinned to their own store and
cannot switch by editing the URL; an administrator may switch freely.

Two isolation rules the screen depends on:

- `WQMS_Pricing::set_store_price()` merges one store's entry and leaves the rest
  of the product's pricing alone.
- `WQMS_Availability::set_store_availability()` handles the asymmetry in the
  stored model. "No terms" means every store and cannot also mean no stores, so
  marking a product unavailable at one store rewrites it as an explicit list of
  the remaining stores. Removing the *last* store is refused outright rather than
  emptying the list, which would silently mean the opposite.

### Store notifications

Built on WooCommerce's own mailer, not a separate mail system. The New Order,
Cancelled Order and Failed Order emails gain the store's recipients through
`woocommerce_email_recipient_*`; the two events WooCommerce has no admin email
for — a later status change, and a refund — are sent through the same mailer so
they inherit its styling and settings.

Recipients for a store are its configured notification address, every store
owner assigned to it, and any administrator who has opted in on their profile.
A store owner only ever hears about their own store.

Administrators are **not** subscribed by default: they already receive
WooCommerce's own admin emails, so subscribing everyone would simply duplicate
them. WooCommerce's customer emails are untouched throughout.

The first status transition is deliberately skipped, because the New Order email
already covers an order being placed and sending both would mean two emails for
one event. Each of the three notification types can be switched off in the
plugin settings.

### Opening hours

Every calculation happens in the **store's own timezone**, stored as an
identifier (`Australia/Sydney`), never an offset. Stores here span Sydney and
Adelaide, which differ both by 30 minutes and in whether they observe daylight
saving; identifiers handle both, offsets would not.

| Configuration | Meaning |
|---|---|
| no hours at all | always open — so enabling the feature cannot silently stop a store trading |
| a day with no periods | closed all day |
| two or more periods | split day; closed in the gap |

Opening time is inclusive and closing time exclusive: a store shutting at 18:00
is shut at 18:00.

**Online ordering cut-off.** Ordering stops `ordering_cutoff_minutes` (default 15, 0-180,
filter `wqms_ordering_cutoff_minutes`) before the store's closing time, in the store's own
timezone. The doors stay open: `WQMS_Hours::is_in_hours()` ignores the cut-off,
`is_open()` applies it. Square splits an overnight or all-day period into a part ending
at `24:00` and a part starting at `00:00`; `effective_close()` joins them, so the cut-off
falls at the real closing time, never at midnight. Catering is not subject to it: the
catering form creates its own order (not the cart) and pickup times run up to closing.

### Store closures

Square holds only the regular weekly hours, so a public holiday or an emergency closure
is set on the website, per store (`WQMS_Store` field `closures`, never touched by the
Square sync or the normal store save). Each closure is `id, kind (now|dates), start, end
(0 = until reopened), reason`, as Unix timestamps. Narrow writers: `WQMS_Store::add_closure()`,
`remove_closure()`; read with `get_closures()` (drops ended ones). Managed from a "Store
closures" section under Opening hours, on the admin store card and the store owner's My
Store screen (AJAX, `WQMS_Hours_Admin`, nonce `wqms_hours_admin`, `can_manage_store()`):
"Close store now" (optional reopen time) and "Close on a day or days" (all day, optional
last day), plus the list with Reopen now / Remove.

An active closure makes `WQMS_Hours::is_open()` and `is_in_hours()` false (over the Square
hours, also for a store that keeps no hours); the closed message names the reason and the next
opening; `get_next_opening()` skips closed days and returns the closure's end when it ends
mid-day; the badge reads "Closed (reason) - opens ..."; the catering pickup picker offers no
times in a closure (`WQMS_Catering_Pickup::slots_for_date()`, `today_available()`). Test mode
ignores closures, as it ignores hours. Tests: `php tests/hours-unit-tests.php`.
The closed message (`WQMS_Hours::get_closed_message()`) says only what is true of
the store -- "X is currently closed. We're open again tomorrow at 10:00 am." --
with the day named relative to now in the store's own timezone: *today*,
*tomorrow*, *on Tuesday*, or *next Tuesday* when it reopens a full week away
(a Tuesday-only store asked on a Tuesday evening, where a bare "Tuesday" would
read as today). A store with hours but no opening in the coming week gets the
plain "currently closed and cannot take orders". What the customer can do is added
by the caller -- add-to-cart appends "Please order then, or choose another store",
the cart and checkout path appends its own guidance -- because the same sentence
used to carry that advice itself and read twice on the checkout.

While a store is closed it can still be browsed and chosen, but **orders are
blocked**: at add-to-cart, and again at the cart and checkout through
`wqms_store_closed`. That check lives on the cart path only — refunds, webhooks
and admin work resolve through the order and must keep working out of hours.

`wqms_store_is_open` overrides the result in every case, including when no hours
are configured, so it is a dependable extension point rather than one the default
path skips.

Note that `WC_Cart::add_to_cart()` does not apply
`woocommerce_add_to_cart_validation` itself; its callers do — the AJAX handler,
the form handler and the Store API's `CartController`. The Blocks basket is
therefore covered by the same hook, which was verified rather than assumed.

### Store locator

Searches are answered from a bundled postcode dataset, not a geocoding service:
no API key, no per-request cost, and nothing about a customer's location leaves
the site.

The dataset is **not shipped with the plugin**. An administrator downloads the
free postal-code export from GeoNames and imports the country file from the
settings screen; the locator says plainly that it cannot answer searches until
they do. It is third-party data used under CC BY 4.0 and credited in the locator
output, never presented as the plugin's own.

Postcodes resolve to a **centroid**, so distances are accurate to a few
kilometres — right for "which store is nearest", wrong for navigation, which
this deliberately does not attempt. Distance is great-circle (haversine).

A store's position comes from the coordinates entered against it, falling back to
the centroid of its postcode so an administrator need not look them up. A store
whose position cannot be established is still listed, after the located ones and
without a distance, so a misconfigured store is never hidden from a customer.

The index is stored in an option that is **not autoloaded**: it is only read when
somebody searches.

### The chooser on the cart and checkout

A banner names the chosen store, its address and its opening status, and offers
"Change store". The Blocks checkout exposes no PHP hook inside itself, so the
banner is prepended to the `woocommerce/checkout` and `woocommerce/cart` blocks
as they render; the classic templates use their own hooks. One banner covers both
checkout architectures with no build step and nothing for the site owner to place
by hand.

Changing store reloads the page, which is deliberate: availability, prices and
basket contents all follow the chosen store, and a reload recalculates all three
through WooCommerce's own paths rather than a parallel set of rules.

The prompt can only be dismissed once a store is chosen. Before that, closing it
would leave the customer with nothing selected and a checkout that refuses to
proceed without explaining why.

Changing store at checkout cannot smuggle a price through: the order is stamped
with the store in force when it was created, and `WQMS_Pricing::audit_order()`
re-derives every line from that store before Square is contacted.

## 6. OAuth architecture

Authorization-code flow, one Square seller per store, per environment.

1. Administrator clicks Connect. The handler checks `manage_woocommerce` and a nonce.
2. A 32-byte random state is generated **server-side** and stored in a transient keyed by its SHA-256 hash, holding the store ID, user ID and environment, for 15 minutes.
3. The seller authorizes at Square.
4. Square redirects to `REST /wqms/v1/oauth/callback`.
5. The state is consumed (deleted on first use, valid or not). **The store ID comes from the stored record, never from the URL.**
6. The code is exchanged for tokens; the merchant is identified; locations are fetched.
7. One active location is selected automatically; otherwise the administrator picks one, validated against the list Square returned for that seller.
8. The connection is stored encrypted, scoped to the environment.

Scopes requested (centralised in `WQMS_OAuth::get_scopes()`):
`MERCHANT_PROFILE_READ`, `PAYMENTS_READ`, `PAYMENTS_WRITE`, and, since 1.4.0 for order
sync (section 29), `ORDERS_READ`, `ORDERS_WRITE` and, since 1.5.0 for customer sync (section 32), `CUSTOMERS_READ`, `CUSTOMERS_WRITE`. Stores connected earlier hold tokens
without the two orders scopes and must be reconnected once.

**Token renewal** is proactive: a token within 7 days of expiry, or with an
unknown expiry, is renewed before use, and a twice-daily cron
(`wqms_token_maintenance`) renews across all stores. A replacement refresh
token is adopted when Square returns one. A renewal failure is only fatal once
the current token has actually expired; an authentication failure clears the
credentials and marks the store `reauth_required`. A transient lock prevents
concurrent renewals.

## 7. Payment flow

1. `is_available()` — gateway offered only when the cart (or the order on the order-pay page) resolves to one enabled, connected store whose location currency matches.
2. The browser tokenizes the card with the Web Payments SDK and submits only the token (plus an optional 3-D Secure verification token).
3. `process_payment()`:
   - order exists, is payable, is not already paid (an already-paid order returns success without re-charging);
   - total greater than zero;
   - store resolved **from the order's own items**;
   - store enabled and connected, with a location;
   - currency matches the location's currency;
   - token present and matching the expected shape;
   - access token obtained, renewed if due;
   - amount computed from `$order->get_total()` in the currency's smallest denomination;
   - routing decision written to order meta **before** the API call, so a timed-out request is still reconcilable;
   - `POST /v2/payments` with an idempotency key.
4. `COMPLETED` → `payment_complete()`. `APPROVED`/`PENDING` → on-hold. `FAILED`/`CANCELED` → checkout failure.

**Idempotency**: the key is `sha256(order id | order key | amount | currency |
token)` truncated to 45 characters. Any retry of the same attempt — refresh,
AJAX retry, network timeout — produces the same key, and Square returns the
original payment rather than charging again. A new card token starts a new
attempt.

Nothing about amount, currency, store, seller or location is ever read from the
request.

## 8. Refund flow

`process_refund()` reads `_wqms_square_payment_id`, resolves the store (the
store recorded on the order wins over current category mapping, so refunds stay
with the account that took the payment), renews the token if needed, and calls
`POST /v2/refunds` against the original payment.

- Amount validated: the order's total refunded may not exceed its total.
- Idempotency key derived from the order, payment, amount and existing refund count.
- The WooCommerce refund is only kept when Square accepts it; otherwise a `WP_Error` makes WooCommerce discard it.
- Partial and repeated refunds supported; refund IDs are accumulated in order meta.

## 9. Webhook flow

`REST POST /wqms/v1/webhook`, publicly reachable because Square must reach it.

- Signature: `base64(HMAC-SHA256(notification URL + raw body, signature key))`, compared with `hash_equals()`. Missing or wrong signature → 401.
- The raw body is used, not a re-encoded copy.
- Idempotency: the event ID is claimed in a transient for 7 days; a repeat delivery returns 200 and does nothing.
- `payment.created` / `payment.updated` → order located by `_wqms_square_payment_id`, **and the event's merchant must match the merchant recorded on the order**, so a signed event from another seller cannot move it. Status changes are applied only when they actually change.
- `refund.created` / `refund.updated` → annotates the order; never creates a WooCommerce refund on its own.
- `oauth.authorization.revoked` → the matching store is marked revoked and its credentials cleared. Mapping and order history are kept.

## 10. Security model

| Concern | Control |
|---|---|
| Credential storage | XChaCha20-Poly1305 AEAD; key only in `WQMS_ENCRYPTION_KEY` in wp-config.php; the plugin refuses to store credentials without it and never generates one into the database |
| Credential exposure | Tokens never reach HTML, JS, REST responses, order meta, notes or logs |
| CSRF | Nonces on every admin action; capability `manage_woocommerce` |
| OAuth state | Server-generated, single-use, 15-minute, bound to store + user + environment |
| Payment routing | Derived server-side from the order; request values ignored |
| Amount tampering | Amount and currency taken from the order |
| Location tampering | A selected location is validated against the list Square returns for that seller |
| Webhook spoofing | HMAC signature over the raw body, constant-time comparison |
| Duplicate charges | Deterministic idempotency key + already-paid short-circuit |
| Duplicate webhooks | Event ID claimed in a transient |
| SQL injection | No raw SQL except the prepared transient cleanup in uninstall.php |
| Card data | Never touches the site; collected in Square's iframe |

## 11. Data storage

Two options, no custom table — there is no query pattern a table would serve
better.

- `woocommerce_wqms_square_settings` — the gateway's own settings option: environment, application ID/secret per environment, webhook signature key, logging, title, description. Secrets stored encrypted.
- `wqms_stores` — store records keyed by store ID:

```php
'downtown' => [
    'id', 'name', 'enabled', 'created_at', 'updated_at',

    // Location. Coordinates are optional; the store locator derives them from
    // the postcode when they are absent.
    'address', 'address_2', 'city', 'state', 'postcode', 'country',
    'latitude', 'longitude',

    // Contact and presentation.
    'phone', 'email', 'image_id',

    // Opening hours. 'timezone' is an identifier such as Australia/Sydney, not
    // an offset, so daylight saving is handled per store — NSW observes it and
    // Queensland does not. An empty value falls back to the WordPress site
    // timezone, never the server's.
    //
    // 'hours' is keyed by day slug (mon..sun); each day holds zero or more
    // periods of { open, close } in 24-hour HH:MM. Zero periods means closed
    // all day; two or more express a split day, with the store closed in the
    // gap. A store with NO hours configured at all is treated as always open,
    // so adding this feature never silently stops an existing store trading.
    'timezone', 'hours',

    // 'category_id' is vestigial: read only by the migration tool, shown in the
    // admin only while still set, and ignored by routing.
    'category_id',
    'connections' => [
        'sandbox'    => [ merchant_id, merchant_name, location_id, location_name,
                          currency, country, access_token (encrypted),
                          refresh_token (encrypted), expires_at, status,
                          status_message, connected_at, updated_at ],
        'production' => [ ... ],
    ],
]
```

Connections are keyed by environment, which is what makes sandbox and production
impossible to mix.

Product availability lives in the `wqms_store_availability` taxonomy, not in
product meta: it gives the product screen a native editing UI and keeps
catalogue filtering on an indexed `tax_query` rather than a `meta_query`.

Customer selection: WooCommerce session key `wqms_selected_store`, user meta
`_wqms_preferred_store` (logged-in default only), cookie `wqms_store` (a mirror,
so cached pages can decide whether to prompt — never authoritative).

Transients: `wqms_oauth_*` (state), `wqms_locations_*` (non-sensitive location
display data), `wqms_notices_*` (admin notices), `wqms_evt_*` (webhook
idempotency), `wqms_refresh_lock_*` (renewal lock).

Order meta: `_wqms_store_id`, `_wqms_square_payment_id`,
`_wqms_square_location_id`, `_wqms_square_merchant_id`, `_wqms_payment_status`,
`_wqms_payment_attempt_id`, `_wqms_payment_timestamp`, `_wqms_environment`,
`_wqms_square_refund_ids`, `_wqms_square_refund_status`.

## 11a. Settings screen layout

The gateway settings screen is rendered by `WQMS_Gateway::admin_options()`
overriding WooCommerce's default single form table. **This is presentation only.**
Every field keeps the `name`, hook and save path it already had: the fields are
still produced by `generate_settings_html()`, only the markup around them
changes, so `process_admin_options()` behaves identically.

Nine tabs are **client-side panels over one form**, so a single Save writes
everything exactly as before. Tabs use WordPress `nav-tab-wrapper` with proper
tablist/tab/tabpanel roles and arrow-key navigation.

| Tab | Contents |
|---|---|
| General Settings | Checkout (enable, title, description), Environment, Square Application, Square URLs, Logging |
| Pickup Stores | The store panel, until the dedicated listing screen exists |
| Price Index | Rebuild tool |
| Postcode & Store Locator | Dataset import |
| Notifications | The three notification switches |
| Customer Consent | Where the marketing-consent checkbox is shown (section 23) |
| Shortcodes | Read-only reference of every shortcode the plugin registers |
| Advanced | Category → availability migration, while any store still has one |
| Payment Logs | Every payment attempt (section 26). Only offered to users holding `wqms_view_payment_logs` |

Two details that carry real risk and are covered by test:

1. **Only the active environment's credentials are shown.** The other
   environment's application **ID** is carried through as a hidden field: without
   it, `process_admin_options()` would read a missing field as empty and wipe the
   stored value. Its **secret** needs nothing, because an empty submission
   deliberately keeps what is stored.
2. **The "Show" toggle reveals only what has just been typed.** Secret fields
   render empty and the stored value is never written into the page, so there is
   nothing to expose until an administrator types a new one.

### Pickup store card accordion

Each store card on the Pickup Stores tab is a collapsible accordion —
thumbnail, name, city/state · country and a status pill in the collapsed
header — over the same fields and the same single form. Nothing about this is
new data: the accordion is `hidden`-attribute markup plus
`assets/js/admin-store-cards.js`, so a field the admin never expands still
submits with "Save changes" exactly as before, and the screen degrades to
fully visible sections without JavaScript.

- **The status pill reflects the connection, not just enabled/disabled.**
  A disabled store always reads "Disabled"; an enabled one shows its actual
  connection state (Connected, Location required, Authorization revoked,
  Reauthorization required, Not connected — see `WQMS_Store::status_label()`),
  colour-mapped by `WQMS_Admin::pill_variant()`. Collapsing this to a plain
  Enabled/Disabled binary would hide exactly the case an administrator most
  needs to notice: a store that's enabled but broken.
- **The first store card is expanded by default; the rest start collapsed.**
  A card also opens regardless of position when its connection carries a
  `status_message`, so a problem is never left behind an extra click. A URL
  hash such as `#wqms-store-<id>` — how every admin-post redirect (Connect,
  Test connection, Reload locations, Delete) already returns — is never sent
  to the server, so the matching card is instead expanded and scrolled to by
  JS on load, on top of whichever of the first two rules applied.
- **Each of the six sections carries its own dashicon** (`store`,
  `location-alt`, `format-image`, `clock`, `car`, `money-alt`), passed to
  `section_start()`'s `$icon` argument. The toggle button uses `all: unset`
  plus a `.wqms-settings` prefix to guarantee it beats WordPress/WooCommerce's
  own generic `button` styling — a plain class selector alone was not
  specific enough and the toggles rendered as unstyled native buttons.
- **Opening hours keep both periods.** Each day still offers a second
  (split-shift) period, revealed by "+ Add split shift" and removable again;
  the split-day capability described in section 3 and 5b was never reduced,
  only decluttered behind that control when unused.
- **Opening hours has its own header, not the shared one.** Unlike the other
  five sections, `WQMS_Admin::render_hours_fields()` does not call
  `section_start()`/`section_end()` — its header needs a subtitle and a
  "Copy Monday to all days" action beside the toggle, which the shared
  single-line header has no room for. It still emits the same
  `.wqms-section` / `.wqms-section__toggle` / `aria-expanded` /
  `aria-controls` contract by hand, so `admin-store-cards.js`'s collapse
  logic drives it identically to every other section with no JS of its own.
  The copy button is a sibling of the toggle `<button>`, never nested inside
  it — nesting an interactive element inside a `<button>` is invalid HTML and
  would make the browser's own click handling unpredictable.
- **The per-day switch means "Open", not "Closed".** `data-wqms-hours-open`
  (red when checked) replaced the earlier `data-wqms-hours-closed` amber
  toggle so the control reads positively, with an "Open"/"Closed" text label
  beside it that updates live from translated `data-label-open`/
  `data-label-closed` attributes rather than hardcoded English. It still
  carries no `name` attribute — checking or unchecking it only toggles
  `disabled` on that row's named time inputs (and, now, its split-shift
  add/remove buttons), which is exactly the "leave blank" case
  `WQMS_Store::sanitize_hours()` already treats as closed. No backend change
  was needed for any of this — "Copy Monday to all days" is a client-side
  convenience over the same fields, and the toggle only ever manipulates
  which of the already-named fields are allowed to submit.
- **Red is used only inside Opening hours** (the day toggle, the icon
  circle), and the closing note is a soft amber banner — both scoped to this
  one section's own CSS classes (`.wqms-hours-section__icon`,
  `.wqms-toggle input:checked + .wqms-toggle__track`, `.wqms-hours__note`).
  The rest of the screen keeps WordPress's own blue (`#2271b1`) as its accent;
  this was a deliberate, narrow request, not a site-wide re-theme.
- **The `wqms_store_card_fields` action is still generic.** It is not wrapped
  in a section by `render_store_card()`, since more than one listener could in
  principle hook it; each listener wraps its own output with the now-public
  `WQMS_Admin::section_start()` / `section_end()` if it wants the collapsible
  treatment, labelled for what it actually renders. `WQMS_Delivery` does this
  for its own Delivery fields, which now sit side by side in the two-column
  grid (the `wqms-field--full` modifier that used to stack them was removed),
  with `input[type="url"]` added to the shared width:100% rule so both links
  fill their column — neither of those two fixes is specific to one store;
  both apply to every store's Delivery section.
- **The Square connect/reconnect/test/reload/disconnect actions live inside
  the Square section**, not the card's sticky footer, which only carries the
  "Accept online payments" checkbox, Delete and Save. Both are plain
  nonce-protected links or a `name="save"` submit button, so moving them has
  no effect on behaviour.
- **`WQMS_VERSION` must be bumped on every CSS/JS change to this screen.**
  It is the only cache-busting query string WordPress attaches to these
  assets; with no page-cache or minify plugin installed here, a stale
  admin-settings.css after an edit is a plain browser HTTP cache holding the
  previous `?ver=` URL, not a code bug. This was mistaken for a broken
  redesign more than once before the version bump became routine.

## 12. Admin configuration

One screen: **WooCommerce > Settings > Payments > Square Multi-Store**.

- General: enable, title, description, environment, application ID/secret per environment, webhook signature key, logging.
- Status panel: environment banner, encryption status, credential status, OAuth redirect URL, webhook URL, requested scopes.
- Pickup stores: one card per store showing name, category, enabled, Square account, location, connection status and token status, with Connect / Reconnect / Test connection / Reload locations / Disconnect / Delete.

Store fields are part of WooCommerce's own settings form (no nested forms), so
they save with "Save changes". Actions that leave the page are nonce-protected
links to `admin-post.php`. Secret fields are write-only: the stored value is
never rendered, and an empty submission keeps it.

## 13. Sandbox / production behaviour

The environment setting selects the API base (`connect.squareupsandbox.com` vs
`connect.squareup.com`), the SDK URL (`sandbox.web.squarecdn.com` vs
`web.squarecdn.com`), the application credentials, and the set of store
connections. Because all four move together, a sandbox frontend cannot talk to a
production backend or the reverse. The environment is shown as a banner on the
settings screen and as a notice at checkout in sandbox.

Production requires the administrator to deliberately switch the environment,
enter production credentials, and reconnect every store.

## 13a. Additional multi-store features — build status

A second body of work extends the plugin with store-level business features.
Decisions taken during scoping, and their reasons:

| Decision | Reason |
|---|---|
| **No per-store stock.** Availability only; WooCommerce's global stock is untouched | Client confirmed availability is sufficient. Consequence: one stock pool across stores — if one store sells the last unit, it is gone everywhere |
| **Per-store pricing with its own lookup table** | Sorting and price-range filtering must use the store price. `wc_product_meta_lookup` holds one row per product with nowhere for a second price, so a per-store index is required. Approved as a deliberate exception to the "no unnecessary tables" rule |
| **Per-store regular *and* sale price** | With no store sale price set, the product is not on sale at that store |
| **Dedicated `wqms_store_owner` role**, core roles untouched | Roles are global and persist independently of the plugin. Modifying `shop_manager` would change every existing shop manager's access on activation and risk breaking plugins that rely on `manage_woocommerce` |
| **Per-order access via meta-capability filtering** | Filtering the order list only hides rows. Note: WooCommerce translates `edit_shop_order` to `edit_post` at priority 0, so a filter matching `edit_shop_order` never fires under HPOS — the translated caps must be matched instead, or another store's order can be opened by URL |
| **`edit_others_shop_orders` granted** | Verified: without it a Store Owner cannot open any order at all, since orders are not authored by them. Broad grant, precise per-order denial |
| **Refunds blocked server-side** | The refund endpoint only checks `edit_shop_orders`, which a Store Owner holds. Hiding the UI is not sufficient |
| **Keep-and-warn on store switch** | Items are never removed silently; checkout is blocked until the customer resolves it |
| **Per-store timezone identifiers** | Stores span Sydney and Adelaide, which differ by 30 minutes and by daylight saving |
| **GeoNames AU postcode data (CC-BY)** | Bundled, no external API, no runtime cost. Postcode centroids, so distances are accurate to a few kilometres — right for "nearest store", not navigation. Attribution shown in the locator UI |

Phase status:

| Phase | Status |
|---|---|
| 1. Store data model extension | **Done** |
| 2. Customer store selection — display extensions, keep-and-warn | **Done** |
| 3a. Store-wise pricing — model, resolution, order verification | **Done** |
| 3b. Store-wise pricing — lookup table, sorting, price filtering | **Done** |
| 4a. Store Owner role, order access, refunds, migration | **Done** |
| 4b. Store Owner product screen (own availability and price) | **Done** |
| 5. Store notifications | **Done** |
| 6. Opening hours | **Done** |
| 7. Store locator | **Done** |
| 8. Checkout store chooser | **Done** |
| 9. Payment routing re-validation | Not started |
| 10. Security and regression pass | Not started |

## 13b. Store Owner scope — the rest of it

A third body of work closed the remaining gap between what a Store Owner
could reach and what section 5b/13a always intended them to manage. The
access model decision behind all of it: **wp-admin, restricted — not a
frontend/My Account dashboard.** A Store Owner is staff fulfilling and
pricing orders for one store, not a customer managing their own purchase
history, and every relevant mechanism (`map_meta_cap`, per-store query
filtering, REST permission checks) is a wp-admin/REST concept with no
frontend equivalent. Reusing it, rather than building a second, parallel
access-control surface on the frontend, kept this additive to what already
existed and tested rather than a rebuild.

**A confirmed, pre-existing REST gap was fixed first, independent of
everything else here.** WooCommerce's REST API checks a *single* order's
read access with `current_user_can( 'read_private_shop_orders', $order_id )`
(`wc_rest_check_post_permissions()`), not `read_shop_order`/`read_post` —
and `read_private_shop_orders` was missing from the capability list
`WQMS_Roles::restrict_order_access()` filters. A Store Owner holds it as a
blanket primitive capability, so `GET /wp-json/wc/v3/orders/{id}` returned
**any** store's order in full, bypassing the per-store restriction
entirely, for any store owner who knew or guessed an order ID. One line —
adding that capability to the existing `$order_caps` array — closed it; the
classic edit-screen path was never affected.

**Reused-native-screens review, item by item**, before building anything
new:

| Requirement | Outcome |
|---|---|
| Products | **Stayed on "My Store."** Products are shared across stores; the native editor exposes every field (name, description, images, SKU, stock, tax, shipping) that must stay administrator-only, and a Store Owner's own "Add New Product" would default to sold-at-every-store under the inverted-default rule (section 5). No `edit_products` capability was granted. |
| Orders | **Already exactly this pattern** — proof it works. `edit_shop_orders`/`edit_others_shop_orders` + query filtering + the REST fix above, no new code. |
| Profile | **Already free.** Any logged-in user has `profile.php`; `WQMS_Roles` already extends it with a read-only assigned-store field. |
| Customer-wise orders | **Comes free once Orders is scoped** — WooCommerce's own order-list search box already searches within whatever the list is already filtered to. `WQMS_Customers` links to it directly (see below) rather than re-implementing search. |
| Customers | **Not native** — WooCommerce's Customers report is a React/Analytics screen, and the WordPress Users screen cannot represent a guest checkout at all (no `WP_User` row exists for one). A dedicated screen was the only option that could actually include guests. |
| Hours | **Not native** — no WordPress/WooCommerce screen for this exists at all; always going to be custom regardless of the above. |

**Store Owner opening hours** (`WQMS_Store_Admin`): a second form on "My
Store," directly under the store name, reusing
`WQMS_Admin::render_hours_fields()` verbatim — same markup, same styling,
same JS (collapse, "Copy Monday to all days," split shift, the Open
toggle) as the admin settings screen, so there is exactly one place this
behaviour is implemented. Its own save path,
`WQMS_Store_Admin::handle_save_hours()`, is scoped to only the `hours`
field via a new `WQMS_Store::set_store_hours()` — deliberately **not**
`WQMS_Store::save_store()`, which treats `category_id` and `enabled` as
always-set-from-the-request, defaulting to none/disabled when either is
absent from the payload. The full admin settings form always submits both,
so this never bites there; a caller that only ever submits hours would
silently wipe a store's category mapping and **disable the store** on
every save. `set_store_hours()` follows the same narrow-setter pattern
`WQMS_Pricing::set_store_price()` and
`WQMS_Availability::set_store_availability()` already established for
exactly this reason.

Reusing `render_hours_fields()` off the settings screen meant the
`.wqms-settings`-scoped button reset (decision below) had to also match
`.wqms-store-products` — see decision list below.

**`WQMS_Customers`** — a new, separate top-level screen (`Store
Customers`), gated on the same `wqms_manage_own_store` capability as "My
Store" so one render path serves both roles:

- Built entirely from orders (`wc_get_orders()` filtered on
  `_wqms_store_id`, the same authoritative field `WQMS_Roles` already
  scopes the order list with), **not** from `WP_User` — a guest checkout
  has no user account at all, so this was the only way to include guests as
  the decision required.
- A Store Owner is hard-pinned to their own store server-side
  (`get_context_store()`, mirroring the same pattern already proven in
  `WQMS_Store_Admin`); an Administrator sees every store by default, with
  an optional store filter.
- Every matching order is read once so per-customer order counts and last-
  order dates are correct; only the resulting **customer rows** are
  paginated for display, not the order query itself. Documented as a known
  scaling trade-off rather than adding a caching layer ahead of an actual
  need, consistent with how this plugin already treats similar simple,
  direct queries elsewhere.
- Each customer's order count links to the Orders screen pre-filled with
  their email — `WQMS_Customers::order_search_url()` targets
  `admin.php?page=wc-orders` or `edit.php?post_type=shop_order` depending
  on whether HPOS is active
  (`OrderUtil::custom_orders_table_usage_is_enabled()`), and inherits
  `WQMS_Roles`'s existing store scoping automatically since it's the same
  screen. Read-only throughout: no edit, delete or account-management
  action exists here, by design.

**Opening-hours summary on collapsed store cards**
(`WQMS_Store::format_hours_summary()`): groups consecutive days sharing
identical hours (or identically closed) into ranges — `"All days: 7:00 AM
– 8:00 PM"` when the whole week matches, up to three `"Mon–Fri: … · Sat: …
· Sun: Closed"`-style groups otherwise, en dash and locale-aware AM/PM
throughout. Two edge cases resolved: a store with **no hours configured at
all** reads `"Always open"`, matching the existing rule everywhere else in
this class rather than reading as blank or closed; a week that does not
collapse into three or fewer groups (every day genuinely different) falls
back to a fixed `"Hours vary by day"` rather than growing the collapsed
card to fit up to seven lines — the full breakdown is always one click
away once Opening hours itself is expanded. Rendered as a third line in
the collapsed header, under the location line.

**One CSS/JS decision made reusing `render_hours_fields()` off the
settings screen surfaced:** the hardened button reset from decision 17-era
work (`all: unset` on `.wqms-section__toggle`, qualified with
`.wqms-settings` for specificity — see the accordion notes above) only
matched the settings screen's own wrapper class. Extended to also match
`.wqms-store-products` (the "My Store" wrapper), and
`assets/js/admin-store-cards.js`'s root selector generalised the same way,
so the exact same accordion/collapse behaviour works on both screens
without a second implementation.

**A Store Owner could not reach wp-admin at all until this was found and
fixed.** WooCommerce's own `WC_Admin::prevent_admin_access()` redirects
*every* wp-admin request straight back to the frontend My Account page
unless the current user holds `edit_posts`, `manage_woocommerce` or
`view_admin_dashboard` — regardless of any other capability. The Store
Owner role held none of the three, so "My Store," Store Customers and
Orders were all built and correct, but **completely unreachable**: every
login as a Store Owner bounced immediately back to My Account, before any
of this plugin's own code ever ran. `view_admin_dashboard` was added to
`WQMS_Roles::get_capabilities()` — deliberately the narrowest of the three
fixes: a pure "may open wp-admin" gate-pass with no content-editing
capability of its own, unlike `edit_posts` (would also unlock the native
Posts/Pages screens) or `manage_woocommerce` (ruled out throughout this
document). Because a role's capabilities are stored once in the
`wp_user_roles` option rather than re-read from `get_capabilities()` on
every request, this needed `WQMS_Roles::install_role()`'s reconcile step to
actually take effect on the already-created role — normally automatic on
the next `admin_init` once `maybe_upgrade()` sees a version bump, but the
stored `wqms_version` option was found stuck at 1.0.8 (several versions
behind, meaning no `admin_init` had fired since well before this session's
work began), so it was reconciled directly this once rather than waiting
on it.

**A "Store dashboard" link was added to My Account** for a Store Owner
(`WQMS_Roles::add_my_account_link()` / `point_my_account_link_at_admin()`),
pointing straight at "My Store" in wp-admin. It rides on a fake endpoint
key so WooCommerce's own menu-item plumbing renders it identically to
every other My Account link, with the URL itself overridden to leave My
Account entirely — the admin_url() target is a literal string
(`wqms-store-products`), not a reference to `WQMS_Store_Admin::PAGE`,
since that class only loads inside `is_admin()` and this filter also runs
on the frontend, where the class does not exist.

## 14. Current implementation status

All ten planned phases are implemented:

| Phase | Status |
|---|---|
| 1. Foundation, admin, store configuration, environments | Done |
| 2. OAuth: authorization, callback, storage, renewal, locations | Done |
| 3. Store resolver, category mapping, mixed-cart protection | Done |
| 4. Gateway, Web Payments SDK, token handling, Payments API, idempotency | Done |
| 5. Order/payment lifecycle, metadata, error handling | Done |
| 6. Refunds: full, partial, repeated, idempotent | Done |
| 7. Webhooks: signature, payment events, revocation, idempotency | Done |
| 8. Security hardening: encryption, capabilities, nonces, REST, logging | Done |
| 9. Testing | Automated unit-level coverage done; live Square testing outstanding |
| 10. Documentation | Done |

## 15. Testing status

Twenty-eight assertion suites run against this WordPress 7.1.1 / WooCommerce 11.1.0
install. Each suite builds the stores, products and orders it needs and puts
the registry back afterwards, rather than borrowing whatever the previous suite
left behind, so the result does not depend on the order they run in.
**943 checks, all passing.**

Three of the suites (99 checks) cover the pickup store feature end to end,
because that is what the payment routing rests on:

- **`wqms-pickupstore-test.php` (40)** — store creation, unique IDs, blank-name
  rejection, ID stability across renames; every admin action's nonce and
  capability check and its handling of an unknown store; the connection test
  reporting an error instead of a blank page; enable/disable effects on
  selectability; connection state driving payment readiness; no token or
  ciphertext in the rendered panel; deletion refused while connected and refused
  while orders reference the store; a disabled store still resolving for
  refunds; a clear error for an order whose store is gone; and the settings-link
  fragment that must not blank the screen.
- **`wqms-pickup-routing-test.php` (27)** — with Square stubbed at the HTTP
  layer: the order's store, not the request, choosing the seller, location and
  access token; the amount and currency coming from the order; idempotency keys;
  a paid order never charged twice; refunds returning to the seller that took
  the payment even after the customer selects another store, and still working
  when that store is disabled; and every refusal path — disconnected store,
  missing token, currency mismatch, no store — reaching Square not at all.
- **`wqms-pickup-integrity-test.php` (32)** — store ID sanitisation against
  injection; per-store price indexing; index rows removed when a store is
  deleted so a recreated store cannot inherit them; selection refusing unknown
  and disabled stores and dropping a choice that stops being valid; both AJAX
  endpoints verifying a nonce; and orders keeping their store link across a
  rename.

Four further suites cover the Blocks checkout:

- **`wqms-paymentnotice-test.php` (28)** — the payment section must explain a
  missing pickup store rather than claim there are no payment methods. Checks
  the wording for each of the three reasons, silence when the store resolves
  and everywhere the notice does not belong, the payment/order wording split,
  and the client-side contract.

- **`wqms-blockmount-test.php` (18)** — WooCommerce must still be able to find
  the element it mounts the checkout into. Parses the rendered page and
  queries it with WooCommerce's own mount selector, with a store chosen, with
  none chosen and with no stores configured; checks the attribute is on the
  block wrapper rather than our banner; and checks the fail-safe both ways.

- **`wqms-assets-test.php` (35)** — nothing this plugin puts on the checkout
  may stop the page booting: the Square SDK is never a script dependency, no
  dependency of ours is a remote script, both scripts fetch the SDK themselves,
  the classic script stays off a block checkout, and the public config still
  carries no credentials.
- **`wqms-storeapi-test.php` (18)** — the Blocks cart and checkout must load
  whatever state the pickup store is in, while an order the store cannot fulfil
  is still refused at place-order time with a message naming the way out.

Two suites cover tools that ship beside the plugin rather than in it:

- **`wqms-assign-tool-test.php` (27)** — the tool in section 20: that it
  appends rather than replaces, leaves drafts and non-products alone, is
  idempotent, resolves a store by ID or name, errors loudly on an unknown
  one, and writes nothing without a capability and a nonce.
- **`wqms-debugfile-test.php` (49)** — the tool in section 19: that it produces
  a usable report, that it stays silent unless an administrator loads the
  checkout, and that a credential can never reach the file.

One suite covers the store chooser shortcode:

- **`wqms-dropdown-test.php` (42)** — `[wqms_store_selector]` is a trigger for
  the chooser modal, not a second chooser. Asserts the trigger markup and that
  it carries the modal's own trigger attribute, then the negatives that keep
  it that way: no panel, cards, radios, toggle, second commit path or CSS rule
  restyling the shared card. Also asserts the modal still has its cards,
  original radio group, Continue, status region, warning and keep/remove.

Two further suites cover the settings form itself:

- **`wqms-formpost-test.php` (13)** — renders the real page, serialises every
  control on it as a browser would, and fires WooCommerce's own save action, so
  a field that exists in the markup but not in the handler is caught.
- **`wqms-partialsave-test.php` (25)** — one invalid value must not discard the
  rest of a store's edits. See section 17.

The other suites cover the store-selection model, availability, per-store
pricing and its index, roles and per-store order access, notifications, opening
hours, the store locator, checkout, the settings screen, the store panel, the
customer modal, the save round trip and the original smoke test.

**Not yet exercised, because it needs real Square sandbox accounts:** live
payment creation, declines, live refunds, token renewal against Square, and real
webhook deliveries. The OAuth round trip has been completed successfully in
sandbox. See the checklist in section 18.

## 16. Known limitations

- **Stock is shared across stores.** WooCommerce holds one stock figure per product, so availability is boolean. Per-store stock was left open and hooks in at `wqms_product_is_available_at_store`.
- **A store with orders cannot be deleted.** Deleting it would strand those orders: the refund path resolves the Square account from the store recorded on the order. Disable the store instead, which stops new orders while leaving refunds working.
- **Full-page caching needs configuration.** Catalogue visibility now varies by selected store, so a cache must vary on the `wqms_store` cookie or exclude shop pages, otherwise one store's view can be served to another store's customer.
- - One order is paid by one seller; mixed carts are blocked rather than split.
- The Square location is embedded in the checkout page at load time. If the cart is switched to a different store in another tab, Square may refuse the payment; the customer must reload the checkout and retry. The failure is safe, not a routing hole.
- No currency conversion: the Square location and WooCommerce must agree.
- Digital wallets (Apple Pay, Google Pay, Cash App Pay) are not implemented.
- Delayed capture is not implemented; payments autocomplete.
- Webhook signature verification depends on WordPress seeing the same URL Square signs. A proxy that rewrites the URL breaks it; `wqms_settings['webhook_url_override']` exists for that case.

## 17. Important technical decisions

1. **libsodium, not OpenSSL, for encryption.** This server has `ext/openssl` disabled, so `openssl_encrypt()` does not exist. WordPress bundles `sodium_compat`, which guarantees XChaCha20-Poly1305 AEAD everywhere since WP 5.2, and AEAD is the better choice anyway — it detects tampering rather than silently decrypting garbage.
2. **Options, not a custom table.** Store configuration is a small, wholly-read structure. A table would add migrations and `dbDelta` for no benefit.
3. **Connections keyed by environment inside the store record**, rather than a single connection plus an environment flag. This is what makes sandbox/production mixing structurally impossible instead of merely checked.
4. **REST for the OAuth callback**, not `admin-post.php`. It gives Square a clean redirect URL with no query string to mismatch. Authenticity rests on the single-use server-side state, and the notice recipient comes from that state record rather than from the (possibly unauthenticated) REST request.
5. **Store fields inside WooCommerce's settings form.** Rendering a second `<form>` inside WooCommerce's would be invalid HTML, so store fields save with the page and only navigation actions are links.
6. **The store recorded on the order beats current category mapping** when resolving for refunds and webhooks, so re-categorising a product later cannot send a refund to the wrong seller.
7. **jQuery is used only on the classic checkout**, where WooCommerce's own checkout is driven by jQuery events and already loads it. The Blocks integration and everything else are vanilla JS with no build step.
8. **The Square API version is pinned** in `WQMS_SQUARE_API_VERSION` (currently `2025-01-23`). Verify it against the Square dashboard before going live and re-test payments, refunds and webhooks when changing it.
9. **Redirects never exit on an unsent header.** `admin-post.php` prints nothing of its own, so `wp_redirect(); exit;` turns any failed redirect into a silent blank page — which is exactly what happened on the first staging connection attempt. `WQMS_OAuth::leave_for()` checks the return value and falls back to a meta-refresh page carrying the link and an explanation. The OAuth callback likewise performs a real redirect rather than handing the REST layer a 302 response, since some hosts drop the `Location` header on REST responses.
10. **The customer's store choice is input, not authority.** It arrives from the browser, so every read validates it against the registry of enabled stores, every cart line is re-checked against it at checkout, and it is re-validated at payment time. The merchant ID, location ID, amount and currency remain server-derived. It is the same shape as choosing a shipping method: the customer picks from a server-controlled list, and the server decides what that means.
11. **The first-visit prompt is a modal over a fully-rendered page**, not a redirect or a content gate. The markup is always present and hidden; only JavaScript decides to show it. Crawlers and link previews therefore see the complete page, which a hard interstitial would have cost.
12. **Availability defaults to "everywhere".** The alternative — requiring an explicit tick per store — makes a forgotten tick silently unbuyable, and creates busywork on every product in a catalogue where most items are sold at every store.
13. **The OAuth flow logs each step** (connect requested, sent to Square, callback received, callback finished). Without this, a failure that never reached an error branch produced no log file at all, and WooCommerce's Logs screen lists only sources that have written something — so the absence of the source was itself confusing.

14. **A store saves as much as it validly can.** `WQMS_Store::save_store()` refuses
  the whole record when a value is wrong, which is right for an API but wrong for
  a settings form: a typo in the opening hours silently threw away an image the
  administrator had just picked, with nothing on screen connecting the two. The
  admin screen now checks the groups that can be refused -- hours, email,
  coordinates, timezone -- and leaves any bad one at its stored value so the rest
  of the submission still lands, naming the store and the reason. A missing name
  is still a hard refusal, because there is nothing to fall back to.

15. **Pickup-store problems are never raised as Store API cart errors.**
    Anything added during Store API cart validation becomes an HTTP 409, which
    WooCommerce defines as "the cart changed -- refetch and retry". That
    contract assumes the conflict clears on a refetch. An unchosen, closed or
    wrong-catalogue pickup store never does, and the Blocks checkout has no store
    selector of its own, so the customer was left on a spinner with nothing to
    act on and no message. The blocks now land on
    `woocommerce_store_api_checkout_update_order_from_request`, which fires only
    on the place-order request, so the page loads and the refusal arrives as an
    ordinary checkout error. `WQMS_Selector::filter_is_purchasable()` and
    `WQMS_Store::validate_cart_notice()` stand down inside the Store API for the
    same reason. Availability is unchanged in substance: add-to-cart, place-order
    and `process_payment()` all still enforce it.

16. **The Square Web Payments SDK is fetched by our own scripts, not by
    WordPress.** Registering `https://…squarecdn.com/v1/square.js` as a script
    dependency makes WordPress print it as a blocking `<script src>` in the
    footer, ahead of WooCommerce's own checkout bundle. A CDN that is merely
    slow delays the checkout; one that hangs rather than fails stops every
    script after it from running at all, and the block checkout sits on its
    loading skeleton with no error and every Store API request returning 200.
    Both scripts now load the SDK asynchronously at the moment the card fields
    mount, from the `sdkUrl` in their config, so a blocked CDN costs this
    gateway its card form and nothing else. The classic checkout script is also
    no longer enqueued on a block checkout, where it has nothing to drive.

17. **Nothing may be prepended to a WooCommerce block before its own
    attributes are applied.** `BlockTypesController::add_data_attributes()` runs
    on `render_block` at priority 10 and stamps `data-block-name` onto the
    **first tag** of the rendered content. The checkout script then mounts React
    by searching for
    `.wp-block-woocommerce-checkout[data-block-name="woocommerce/checkout"]`.
    Our banner filter also sat at priority 10 and ran first, so the attribute
    landed on the banner: the banner had the attribute without the class, the
    block had the class without the attribute, the selector matched nothing, and
    the checkout stayed on its loading skeleton permanently — with no console
    error, because nothing threw, and with the cart, the payment registry and
    every script working perfectly. The filter now runs at priority 1000, and
    refuses to prepend at all unless the content already carries
    `data-block-name` for that block. Losing the banner is cosmetic; losing the
    checkout is not. `wqms-blockmount-test.php` asserts the mount point survives,
    using WooCommerce's own selector.

18. **The payment section explains a missing pickup store itself.** This
    gateway is the only one on the site, so whenever the cart has no store the
    Blocks checkout falls back to "There are no payment methods available.
    Please contact us for help placing your order." Nothing has failed and the
    customer can fix it in one click, so that wording is both alarming and a
    dead end. WooCommerce renders it from a hardcoded component with no filter,
    so `store-selector.js` hides it and inserts an informational banner built
    from WooCommerce's own notice classes — no styling of our own, and it
    inherits the checkout's treatment exactly. The text is decided on the
    server by `WQMS_Selector::get_payment_notice()`, which returns an empty
    string unless the reason really is the pickup store: anything else that
    empties the payment methods keeps WooCommerce's own wording, because a real
    fault must not be masked by a friendly note. `get_actionable_message()`
    takes a context so one reason reads correctly in both places — "continue to
    payment" here, "place your order again" when an order is refused. The text
    is set with `textContent`, so a store name cannot inject markup into the
    checkout. Hiding WooCommerce's own notice needs a stylesheet rule as well
    as the `hidden` attribute: that attribute works through a user-agent rule,
    and WooCommerce sets `display: flex` on the notice, which beats it, so both
    messages showed at once. The rule `.wc-block-checkout__no-payment-methods-notice[hidden]`
    is class + attribute and wins on specificity without
    `!important`, and applies only to a notice the script has marked.

    The **classic** checkout needed the same treatment from a different hook:
    `WQMS_Selector::filter_no_payment_methods_message()` on
    `woocommerce_no_available_payment_methods_message` returns the same
    `get_payment_notice()` text (escaped), so a closed store, an unchosen store or
    unsellable items are named instead of "Sorry, it seems that there are no
    available payment methods". Any other cause keeps WooCommerce's wording. This
    was found on staging, where Padstow was closed at the time of testing: the
    gateway was correctly hidden, the checkout simply said nothing about why, and
    it was mistaken for a Square SDK failure.

19. **One chooser, not two.** `[wqms_store_selector]` briefly rendered its own
    panel of store cards. That made a second selection flow over one set of
    data, and it reused `selectStore()` without having anywhere to put what
    that function reports: `setStatus()` and `showWarning()` address elements
    that exist only inside the modal. The happy path reloaded and looked fine,
    but when the chosen store could not fulfil the basket the code un-hid a
    warning inside a dialog nobody could see, skipped the reload, and left the
    customer on a page still showing the old store — while the server had
    already switched it. The shortcode is now only a trigger: it carries
    `data-wqms-store-change`, the modal's existing contract, so picking,
    availability checks, the unavailable-items warning, keep and remove, and
    committing are all inherited. Roughly 250 lines went with the second flow,
    along with the shared-`markPending` cross-highlighting, the radio-group
    collision between choosers, and the legacy `<select>` commit path. Styling a
    shared card for one chooser is what caused the collision in the first place,
    so rules for a chooser belong under its own wrapper — and better still,
    there is now only one chooser to style.

20. **A guest's store choice needs a WooCommerce session *cookie* to survive.**
    WooCommerce saves a session only for a visitor who already has its session
    cookie (`WC_Session_Handler::save_data()` requires `has_session()`), and
    normally issues that cookie when the basket changes. `set_selected_store()`
    wrote the choice to the session and never asked for the cookie, so a
    first-time visitor choosing a store in the popup with an empty basket had it
    discarded at the end of the request. The popup's AJAX succeeded, the mirror
    cookie `wqms_store` was set, and the reload showed no store -- while the script,
    which treats that cookie as "a store is chosen", no longer showed the popup. The
    checkout chooser worked because a basket means the cookie already exists.
    Fixed in `WQMS_Selector`:

    - After writing the session, a **guest** (not a signed-in customer, whose
      session already persists and whose choice is also in user meta) gets
      `$session->set_customer_session_cookie( true )`, the call WooCommerce itself
      makes. Skipped if headers are already sent.
    - `get_selected_store_id()` now ends with a **fallback to the `wqms_store`
      cookie**, because that cookie lasts 30 days and a guest session about two,
      which would otherwise recreate the same "no store, no popup" state two days
      later. The session remains the authority: the cookie is read only when there
      is no valid session store and, for a signed-in customer, no valid remembered
      one; it can never override a valid session choice; and being browser input it
      is accepted only if it names an enabled store right now (a forged, unknown,
      removed or disabled value is ignored). A store taken from it is adopted into
      the session in memory only; the cookie is not turned into a session cookie.
    - Order stamping, payment routing, the cart and the checkout chooser are
      unchanged. An order is still stamped from `get_selected_store_id()` at
      creation, which is the session's store, or the cookie's store only when there
      is no session store -- the store the visitor was shown.

    Verified with real HTTP requests against the site (a new visitor, a returning
    one, a forged cookie, a disabled store, a signed-in customer, a visitor with a
    basket) and in-process checks of order stamping. Side effect to know about: a
    guest who chooses a store now carries a WooCommerce session cookie, which many
    page caches treat as "do not serve a cached page"; the existing advice to vary
    on the `wqms_store` cookie is unchanged.

## 18. Future improvements and remaining work

Before production:

- [ ] Verify `WQMS_SQUARE_API_VERSION` against the current Square API version.
- [ ] Connect three Square **sandbox** seller accounts, one per store, and confirm each store routes to its own seller.
- [ ] Test: successful payment, declined card, invalid token, mixed cart, unmapped product, retry after timeout (no double charge).
- [ ] Test: full refund, partial refund, several partial refunds, refund exceeding the captured amount.
- [ ] Test: expired token renewal, failed renewal, seller revoking authorization.
- [ ] Test: valid webhook, invalid signature, duplicate delivery, payment update, revocation event.
- [ ] Confirm no tokens appear in `WooCommerce > Status > Logs` or page source.
- [ ] Confirm HTTPS and CSP on the production host.
- [x] Checkout renders again under 1.0.3 on staging (see decision 17). Confirmed
      2026-09-23: `is-loading` cleared, 36,614 bytes rendered into the block
      (3,121 while broken), the Square SDK loaded on demand, no errors.
- [ ] Deactivate and delete "WQMS Checkout Debug" and its report file once the
      staging work is finished.

Possible later work, none of it currently required:

- Digital wallets (Apple Pay, Google Pay, Cash App Pay) through the same SDK.
- Delayed capture for stores that want to authorise and capture at pickup.
- A store-level override on individual products for shops that outgrow category mapping.

## 19. Diagnosing a checkout that will not finish loading

`wqms-checkout-debug.php` sits in the plugin root and registers as its own,
separate plugin ("WQMS Checkout Debug"). It ships inactive and is meant to be
activated only while investigating, then switched off again.

While active it records nothing at all unless a logged-in administrator loads
the checkout. It never writes tokens, secrets or customer details: URLs have
their query strings removed, paths are shortened, and everything is passed
through a redaction filter for Square token and ciphertext patterns before it
is saved. The report lands at `wp-content/uploads/wqms-checkout-debug.txt`.

It has two halves. The server half runs on `shutdown` and reports whether the
response completed, a timing mark at each stage of the render with the gap
between them, every outbound HTTP call the server made, every PHP notice or
warning raised, every script in the order the browser will run it (flagging
remote blocking ones), this plugin's state for the current cart, and the
environment. The browser half is printed before any other script, installs
error and rejection handlers, and after ten seconds reports whether the
checkout still carries `is-loading`, which payment methods actually registered,
whether the payment method data reached the browser, what the cart and payment
data stores resolved to, any resource that failed or was slow, and every error
including the ones that never reach the console. It posts that back through an
admin-ajax endpoint gated on `manage_woocommerce` and a nonce, appending to the
same file, and also prints it on screen as a fallback.

**What it found.** A block checkout that stayed on its loading skeleton. The
server half cleared the server: the page built in ~217 ms, made no outbound
calls, raised nothing beyond the harmless `zlib.output_compression` flush
notice, and printed all 63 scripts in the right order with no remote blocking
script. The browser half then cleared everything else: our payment method was
registered, the cart store had resolved, the payment store reported itself
initialised, and there were no errors, failed resources or slow ones — yet the
checkout element still carried `is-loading` and React had rendered nothing.
That combination pointed at the one thing left: no mount point. Our banner had
taken the block's `data-block-name` attribute. See decision 17. Two unrelated
faults were found and fixed on the way — the Store API 409 loop (decision 15)
and the blocking Square SDK (decision 16).

**The classic card form could be left empty by the checkout's own refresh.**
`square-checkout.js` mounts the card at page load, and WooCommerce then replaces
the whole payment area (`updated_checkout`). Square's `attach()` into the
discarded container failed, the refresh event was dropped because the script was
still busy, and nothing re-mounted into the new, empty container -- leaving
"The secure payment form could not be loaded" over a blank box, while the same
steps run by hand later all succeeded. `mountCard()` now re-checks after every
attempt and mounts into whatever container is current, up to three attempts, with
the real error sent to `console.error` (customers still see one message, only
after the last attempt fails) and the stale message cleared on success.
Reproduced and verified with a scripted DOM harness: the old script mounts only
the first container, the new one mounts the replacement.

**The classic checkout never asked Square for a token.** WooCommerce asks a
gateway to act on Place Order with `$form.triggerHandler( 'checkout_place_order_<id>' )`
(`checkout.js`). jQuery's `triggerHandler` runs only the handlers bound on that one
element and **never bubbles**; the script had bound its handler on `document`, so
it was never called, the card was never tokenized, and the order was posted with
an empty `wqms_square_token` -- "Your payment details could not be read". Three
things were wrong and are fixed in `square-checkout.js`:

1. The handler is bound on `form.checkout` itself.
2. After tokenizing, the form is re-submitted. WooCommerce's own `submit` returns
   false for a form carrying the `processing` class, so the `processing` class
   (and the block overlay) are now released *before* the re-submit, or the order
   would hang silently even with the handler firing.
3. The **order-pay** page had no handling at all: WooCommerce only blocks the screen
   on submit there (`submitOrder`) and never asks gateways anything. The
   `form#order_review` submit is now intercepted when a token is still needed, with
   `stopImmediatePropagation` so WooCommerce's handler does not also run for the
   cancelled submit. Nothing is touched when another gateway is chosen or a token
   is already held.

Verified three ways: a scripted model of jQuery/WooCommerce (11 checks), real
jQuery 3.7.1 in a real DOM (a `document`-bound handler runs 0 times under
`triggerHandler`, a form-bound one runs once), and WooCommerce's **actual**
`checkout.js` with this script and a stubbed Square: before the fix the order is
posted with no token on both the checkout and the order-pay page; after it, one
post / one native submit carries the token, and a bad card posts nothing, shows
Square's message and leaves the form usable. **Not yet exercised against real
Square** (live payment, declines, refunds, webhooks): that needs a sandbox run.

Version 1.1.0 of the tool also covers the **classic** checkout: it records the
gateway's `wqmsCheckoutData`, the card container, the SDK script tags and
resource timing, and runs its own SDK / `payments()` / `card()` attempt so the
real error is visible (the gateway script reports every failure as one generic
message). The server report ends with an **Availability checklist** -- one
PASS/FAIL line per condition `WQMS_Gateway::is_available()` tests, plus the
first failing one -- and a site fingerprint, so a working and a non-working site
can be compared line by line.

**Confirmed fixed.** The same browser probe on 1.0.3 reported `is-loading`
cleared, 36,614 bytes rendered into the checkout element where there had been
3,121, and `window.Square` present — which also confirms the on-demand SDK load
of decision 16 working against the live CDN, since the card fields only mount
once the checkout itself renders.


## 20. Assigning products to a store in bulk

`wp-content/plugins/wqms-store-assign-tool.php` is a standalone, single-file
plugin that sits beside this one rather than inside it, and is meant to be
activated, run once, deactivated and deleted. It touches no plugin file and
uses only public APIs: `WQMS_Store::get_stores()` to resolve the store, and
`wp_set_object_terms()` on `wqms_store_availability` to assign it.

**What assigning means here is the thing to understand.** A product carrying no
store terms is available at every store — see section 5. A term does not add a
store so much as restrict the product to the stores named, so assigning an
untagged product to one store takes it off the shelf at every other. The tool
therefore reports a `narrowed` count: how many products would go from "sold
everywhere" to "this store only".

It appends, so a product already sold at one store keeps it. A bare
`?run_store_assign=1` only previews and writes nothing; the confirm link it
offers carries a nonce, so a crafted URL cannot retag a catalogue on an
administrator's behalf. `manage_woocommerce` is required either way. The
default set is published products only.

```php
wqms_assign_products_to_store( 'padstow-store-1' );                    // all published
wqms_assign_products_to_store( 'padstow-store-1', array( 101, 102 ) ); // selected
wqms_assign_products_to_store( 'Padstow Store 1' );                    // by display name
```

```
?run_store_assign=1&store=padstow-store-1
?run_store_assign=1&store=padstow-store-1&products=101,102,103
```

No `replace` mode exists: stripping a product's other stores is not something a
bulk tool should be able to do by accident.

## 21. Importing a product CSV into one pickup store

`WQMS_Importer` imports a standard WooCommerce product CSV against one store.
Its whole purpose is that **a product that already exists is never imported
twice**: it gains the chosen store instead, so the same product can be sold at
Store 1 and Store 2 without a duplicate in the catalogue.

It is admin-only (`is_admin()`), loaded and initialised beside the other admin
classes, and requires `manage_woocommerce` plus WooCommerce's own `import` and
`edit_products`. A store owner therefore cannot reach it.

**It wraps WooCommerce's importer rather than parsing the CSV.** That importer
already has the column-mapping screen, chunked AJAX batches with time and memory
guards, encoding detection, images, attributes and variations — and with "update
existing" off it already refuses to duplicate: a row whose SKU is on the site is
skipped outright. The only thing missing is the store, so two hooks add it:

| Hook | Fires | Used for |
|---|---|---|
| `woocommerce_product_import_before_import` | every row, **before** the skip decision | the existing product gains the store; WooCommerce is about to skip the row and no later hook would see it |
| `woocommerce_product_import_inserted_product_object` | only when a product was created or saved | the new product gains the store |

Per row:

| Row | Result |
|---|---|
| SKU is new | WooCommerce creates the product; it is tagged with the store |
| SKU exists | WooCommerce skips it; the existing product gains the store, and the row's price becomes that store's price |
| No SKU, name matches one product | the row is given that product's ID so WooCommerce skips it too |
| No SKU, name matches several | reported as ambiguous and left alone |
| Variation row | priced for the store; availability follows the parent |

**Name matching has to rewrite the row.** WooCommerce matches by ID and SKU only,
so a row with no SKU whose *name* matches an existing product would be imported
as a duplicate — the one thing this feature exists to prevent. Writing the
matched ID onto the row through `woocommerce_product_importer_parsed_data` makes
WooCommerce recognise it as existing and skip it, exactly as a matching SKU
would. That filter is applied by WooCommerce in two places with two different
shapes — once per row, once over the whole list — so only the single-row form is
acted on.

**An existing product's own fields are never rewritten.** The row's price is
written through `WQMS_Pricing::set_store_price()`, which merges one store's entry
and leaves every other store's pricing and WooCommerce's own price untouched, and
reindexes the product. So importing Store 2's file cannot disturb Store 1.

**The store choice cannot ride in the request.** `dispatch_ajax()` builds its
parameters from a fixed list of POST keys with no filter, so nothing extra
survives the batches. The choice is held in a transient keyed to the user *and*
the uploaded file path; a record that does not match the file being imported is
ignored, so a stale one cannot silently tag an unrelated later import. The
"Done" screen is reached by a URL carrying no file at all, so a second transient
points at the run for the summary, and both are deleted once it is shown.

**The flow** is: Products > Import By Store (also a third `page-title-action`
button beside WooCommerce's own Import and Export, which are added from
JavaScript and so have no PHP hook to sit beside) > choose store, upload, name
matching, delimiter > **preview** > WooCommerce's mapping screen with
`update_existing` forced to 0 > WooCommerce's import > summary.

The preview exists because of the inverted availability rule: a product with no
terms is sold everywhere, so assigning a store to one takes it off the shelf
everywhere else. It counts those rows as **narrowed** before anything is written,
and the summary reports them again. The preview reads the raw columns rather than
the mapping the administrator is about to confirm, so it is advisory; the import
itself uses the mapping and is authoritative. It stops counting at 5,000 rows and
says so.

One thing that looks wrong and is not: WooCommerce lists every matched row on its
own error log as "A product with this SKU already exists". That is it declining
to create a duplicate — the intended path here. Both the preview and the summary
say so in as many words.

## 22. Delivery mode

Delivery is not fulfilled by this site. Each store holds a link to its own
listing on Uber Eats and DoorDash, and `WQMS_Delivery` decides only whether to
show those links, for which store, and where. Nothing in it writes to the
session, the cart, an order or Square.

**Store selection is identical in both modes.** A store is chosen through the
same prompt, with the same availability rules, the same catalogue filtering and
the same cart behaviour. Mode is layered over that, not an alternative to it.
`WQMS_Selector` is untouched; the delivery code only reads from it.

The two links are ordinary store fields, `ubereats_url` and `doordash_url`, so
they are edited on the store card, saved by the same submission and validated by
`WQMS_Store::save_store()` like every other field. Both are optional: an empty
one means the store is not on that platform.

**A link must carry its own scheme.** `esc_url_raw()` will prepend `http://` to
anything, which quietly turns a typo — or a sentence — into a plausible-looking
link that only fails once a customer has clicked it and left the site.
`WQMS_Store::sanitize_delivery_url()` therefore requires `http://` or `https://`
in the submitted value and a host containing a dot, and refuses everything else.
The refusal goes through the existing partial-save path of decision 14, so one
bad link keeps its stored value and the rest of the store's edits still land.

| Situation | Result |
|---|---|
| Both links set | Both buttons |
| One link set | That button only — never a broken one |
| Neither set | "Delivery not available for this store." |
| No store selected | Nothing |
| Product not sold at the selected store | Nothing — the link is the store's whole catalogue on that platform |
| Product out of stock | **Buttons still shown.** Our stock figure describes this site; the platform keeps its own |

### Mode

Held in the WooCommerce session under `wqms_mode`, with a cookie of the same
name as a mirror and `localStorage` as the browser's own memory. **The session is
the only authority.** It has to be: the mode now decides whether this website
will take an order, so it cannot live somewhere the customer can edit. A forged
cookie can render a page in the wrong mode and nothing more; the script corrects
that on load.

The default is pickup wherever there is any doubt -- no session yet, session
storage unavailable, the write to the server failed. Everything this mode does is
to withhold the checkout, so uncertainty lands on the working checkout rather
than a blocked one.

Switching is instant. The class on `<body>` changes immediately and a
nonce-protected `wqms_set_mode` request follows in the background; the visual
switch never waits for it. The buttons are rendered into every page in both
modes and revealed by CSS, so the markup is identical either way and stays safe
behind a full-page cache.

### Withholding the website checkout in delivery mode

A delivery order is placed on the platform, not here, so while delivery mode is
on this site takes no new orders. Hiding the buttons is the courtesy; the server
is what refuses.

| Path | Hook | Result |
|---|---|---|
| Adding to the cart | `woocommerce_add_to_cart_validation` | Refused with a notice |
| Classic cart and checkout | `woocommerce_check_cart_items` | Error notice, checkout blocked |
| Classic place order | `woocommerce_checkout_create_order` | Exception |
| Blocks place order | `woocommerce_store_api_checkout_update_order_from_request` | `RouteException` |

**Nothing is added during Store API cart validation.** That is decision 15 and it
applies here unchanged: an error added there becomes an HTTP 409 which the Blocks
checkout reads as "refetch and retry", and a mode that does not clear on a
refetch leaves the customer on a spinner with no message. `validate_cart()`
stands down inside a Store API request and the place-order hook covers it.

**Hiding is CSS only**, driven by the `wqms-mode-*` body class. Rendering
different markup per mode would mean a page cache could serve the wrong one.
Appearance and authority are therefore independent: the CSS decides what is seen,
the session decides what is allowed, and neither depends on the other being right.

**Paying for an order that already exists is never blocked.** An order placed
before the customer switched is a legitimate pickup order, and stranding it would
be worse than anything this mode prevents. None of the guards run on the
order-pay page: it has no cart, adds nothing to one and creates no order.
WooCommerce's own authorization and payment validation are left alone.

**The cart is never touched.** Switching modes neither clears nor modifies it.
A customer in delivery mode with items in the basket gets a notice on the cart
and checkout explaining that those items are for pickup, that nothing has been
removed, and offering a one-click switch back. On the Blocks cart and checkout
that notice is prepended under decision 17's rules -- priority 1000 and a
`data-block-name` guard -- because prepending any earlier steals the block's
mount point and the checkout never finishes loading.

The switch is `[wqms_delivery_switch]`, also registered as the block
`wqms/delivery-switch` for placing in a block theme's header template part.
Both render through the same method. It is a radio group, not `role="switch"`:
a switch is on or off, this is a choice between two named modes, and a radio
group is what a screen reader announces correctly.

### Where the buttons go

| Place | Hook | Variant |
|---|---|---|
| Shop grid | `woocommerce_after_shop_loop_item`, priority 20 | Compact |
| Product page, classic template | `woocommerce_single_product_summary`, priority 31 | Full |
| Product page, blockified template | `render_block` on `woocommerce/add-to-cart-form` | Full |

This site serves WooCommerce's **blockified** product templates: the theme is a
block theme, no template is customised, and
`BlockTemplateUtils::should_use_blockified_product_grid_templates()` falls back
to `wp_is_block_theme()`. The classic hooks still fire, through WooCommerce's
template compatibility layer — but that layer relocates whatever is left on
`woocommerce_single_product_summary` to a fixed point above the short
description, which is not below the add-to-cart button. So the block is filtered
directly, and the summary callback stands down whenever it sees WooCommerce's own
`woocommerce_template_single_add_to_cart` has been removed from that hook. A
static guard keeps one product from rendering twice.

Filtering the block rather than hooking inside the add-to-cart form is also what
keeps the buttons visible for an out-of-stock product: the block renders nothing
at all in that case, so anything hooked inside it would disappear with it.

### Brand marks

The built-in marks are approximations drawn to each platform's shape and colours,
so the buttons work with nothing to install. Both platforms publish official
"order on" assets and expect those to be used unaltered; pass one through
`wqms_delivery_platform_logo` to swap it in.

### Extension points

`wqms_store_card_fields` (render extra fields inside a store's card — anything
added there must also be handled in `WQMS_Admin::save_stores_from_request()`),
`wqms_delivery_platforms`, `wqms_delivery_links`, `wqms_delivery_platform_logo`,
and the `wqms-delivery-click` DOM event carrying platform, store, URL and mode
for analytics.

### Known limitations

- A page cache must vary on the `wqms_store` cookie, which the catalogue already
  required. The mode itself is safe to cache, since both modes render the same
  markup.
- The checkout restriction is a guard rail, not a security boundary. A forged
  cookie cannot defeat it, but a customer can always switch to pickup and order
  normally -- and should be able to. There is nothing behind it worth defending:
  a pickup order is a valid order. What it prevents is the accident of starting a
  pickup order while shopping for delivery.
- No country gating: Uber Eats and DoorDash are not available everywhere, but a
  store either has a link or it does not, which is the more direct signal.
- No per-product override. Delivery links are a store's whole catalogue on a
  platform, not a per-product destination.

## 23. Passwordless customer sign-in (email OTP) and marketing consent

`WQMS_Auth` (`includes/class-wqms-auth.php`, `assets/js/wqms-auth.js`,
`assets/css/wqms-auth.css`, `templates/myaccount/form-login.php`) adds an email
one-time-code login and registration for ordinary customers. It is an
**additional** way in, not a replacement: the password form sits behind a
"Login with password" link. Nothing in it touches Square, payments, the cart,
store selection or Pickup/Delivery.

**Where it appears.** `woocommerce_locate_template` points the logged-out
`myaccount/form-login.php` at the plugin's template, which renders
`WQMS_Auth::render_form()`; `[wqms_login]` renders the same form anywhere. The
template is only swapped for logged-out visitors. As a consequence WooCommerce's
own registration column on that screen is gone: new customers register through
the code flow.

**Tabs (1.2.0, refined in 1.2.1).** The form is **two tabs** (Sign in, Create
account) and a third view, Forgot password, on one screen, switched client-side
(`wqms-auth.js`; every view is in the page, hidden with the `hidden` attribute):

- **Sign in**: email, emailed code, signed in. "Use password instead" reveals
  WooCommerce's own password form inside this tab, for administrators and store
  owners. A verified email with **no account** signs nobody in: the details step
  (first and last name, mobile, the consent box if enabled) is shown with "We
  couldn't find an account for this email", the account is created, then signed in.
- **Create account**: the same emailed-code flow, then the details. An email that
  already has an account is signed in (no duplicate) with a short message.
- **Forgot password** is *not a tab*. It is hidden until the "Forgot password?" link
  in the Sign in tab's password form is clicked (the only link that opens it; the
  address `#forgot` is ignored), then replaces the tab content on the same page. While
  it is open no tab is highlighted (the first stays keyboard-reachable), "Back to
  sign in" or either tab leaves it, and it returns to the password form the customer
  came from. It is a labelled `role="region"`, not a tab panel. `wqms_auth_forgot` asks WooCommerce for its standard reset
  email through `WC_Shortcode_My_Account::retrieve_password()`, so the email, the key
  and the link to the lost-password endpoint are WooCommerce's own and still work.
  The reply is identical for every address, errors WooCommerce would show are
  cleared, and the same cooldown and per-email / per-IP limits as the codes apply,
  so it can neither reveal accounts nor flood an inbox. With JavaScript off the form
  posts to WooCommerce's own handler with its own nonce, and "Lost your password?"
  still leads to the WooCommerce page.

Sign in and Create account share the server endpoints (`wqms_auth_send` /
`verify` / `register`); the tab only changes wording and the "no account" message.
Markup contract for themes: `.wqms-auth__tabs[role=tablist]` with two
`button.wqms-auth__tab[role=tab][data-wqms-tab=signin|signup]`, `.wqms-auth__messages`,
`section.wqms-auth__panel[role=tabpanel][data-wqms-panel=signin|signup]` and
`section.wqms-auth__panel--forgot[role=region][data-wqms-panel=forgot]`
containing the existing `.wqms-auth__otp`, `__field`, `__button`, `__alt`,
`__check` and `.wqms-auth__password` blocks. A form is initialised once
(`data-wqms-ready`).

**Email verification.** WooCommerce 11 asks an unverified customer to verify their
email (a prompt on My Account > Orders while guest checkout is on). An emailed
code proves the same thing, so after a code sign-in or registration
`WQMS_Auth::mark_email_verified()` asks WooCommerce's own service to mark the user
verified (`EmailVerificationService::mark_verified()`, through
`wc_get_container()`; that class is WooCommerce-internal, so it is called guarded).
WooCommerce stores the verified account email under a user meta key suffixed with
the site's database prefix (`_wc_email_verified_wp` on a `wp_` install), so the key
must never be written by hand. Because the service is internal, our own record
`_wqms_email_verified_by_otp` (the account email at that moment) also drives the
public filter `woocommerce_customer_email_verification_should_show_prompt`, so the
prompt stays off if WooCommerce's internals change; a changed account email makes
it unverified again, as it does in WooCommerce. WooCommerce's password-reset
listener (which also verifies) is untouched. Side effect, and WooCommerce's own
behaviour for any verification: earlier guest orders with the same billing email
are linked to the account (`woocommerce_customer_email_verified` ->
`wc_update_new_customer_past_orders`). Their store stamps, payment records and
store-owner access are unchanged.

**Theme hooks.** The template fires `woocommerce_before_customer_login_form` before
and `woocommerce_after_customer_login_form` after the form (the standard places,
default priority), so a child theme can open and close a wrapper around it. The
form outputs **no visible heading**: the tab list has an accessible name and each
panel is named by its tab, so the theme supplies its own title.
`woocommerce_login_form_end` fires inside the email step's form of the Sign in tab
and of the Create account tab, just above each Continue button, so a theme can put
text there (a terms disclaimer); the password form also still fires it at its end, as
WooCommerce does, so the hook runs three times on the page (once per form) and only
one tab is shown at a time. The code and registration steps do not repeat it. The `[wqms_login]`
shortcode is a separate placement and does not add the My Account wrapper hooks.

**The password panel is WooCommerce's own login form** -- same field names,
`woocommerce-login` nonce and `login` button, posting to WooCommerce's own
handler, with the `woocommerce_login_form*` hooks fired. No password
authentication is reimplemented, so existing customer, Store Owner and
Administrator logins, redirects and the "Store dashboard" link are unchanged.
Staff simply have one extra click.

**Who may sign in by code.** `WQMS_Auth::is_otp_eligible()`: the `customer` role
and none of `manage_woocommerce`, `manage_options`, `wqms_manage_own_store`,
`view_admin_dashboard`, `edit_posts` (and not a network super admin). An inbox
compromise must not equal an Administrator or Store Owner compromise. A
privileged address gets the same reply as everyone else but **no code is sent**,
so there is nothing to verify. Filter: `wqms_auth_user_is_eligible`.

**Flow.** Email -> `wqms_auth_send` -> code emailed -> `wqms_auth_verify`.
A verified existing customer is signed in; a verified unknown address receives a
single-use registration token and then supplies first name, last name, mobile
and the consent box (`wqms_auth_register`). Registration needs the token, so an
email is proven to be the registrant's before an account exists. An address that
became an account in the meantime signs that customer in -- never a duplicate.

**Codes.** 6 digits from `random_int()`; only an HMAC (keyed with `wp_salt`) is
stored, in a transient keyed by a hash of the email; valid 10 minutes; deleted on
first successful use; destroyed after 5 wrong guesses; a wrong guess does not
extend its life. The code exists in plain text only in the email. It is never in
an AJAX response, in JavaScript, or in a log.

**Rate limits** (transients, counted for every address so the limits reveal
nothing): 60 s between codes per email, 5 per email and 20 per IP per hour, and
30 code checks per IP per hour. The IP is `REMOTE_ADDR` only -- forwarding
headers are client-chosen and would let anyone mint a fresh identity. Behind a
reverse proxy this needs `REMOTE_ADDR` restored by the server.

**No enumeration.** The send reply is identical for a customer, a privileged
account and an unknown address, and every send takes at least ~0.6 s whether or
not a mail went out. Verify failures share one message.

**Session.** `wp_set_auth_cookie()` plus the normal `wp_login` action and the
`woocommerce_login_redirect` filter; WordPress and WooCommerce do the rest
(cart merge, last-login hooks). Whether the chosen store survives the login the
way it does for a password login should be confirmed on staging.

**Accounts.** `wc_create_new_customer()` with a random password nobody sees.
First and last name are separate required fields, saved to their own user
fields; `display_name` is "First Last"; mobile goes to `billing_phone`.
WooCommerce's Account details validation is untouched. Only the standard
new-account ("set your password") email is suppressed, by a filter on
`woocommerce_email_enabled_customer_new_account` that exists for the duration of
that one call.

**Mail.** `wp_mail()`. With `WP_DEBUG` on it logs only whether the mail system
accepted the message, and failures via `wp_mail_failed` (the error message, never
its data, which contains the body). There is no bypass. Acceptance by
`wp_mail()` is not proof of inbox delivery: verify on staging with the real
transactional mail setup.

### Marketing consent

`_wqms_marketing_consent` user meta, `1` opted in, `0` opted out, absent for
accounts that never set it (read as opted out). Collected at registration and
editable by the customer in My Account > Account details
(`woocommerce_edit_account_form` / `woocommerce_save_account_details`; a hidden
marker means an unticked box is "opted out", so no other form can clear it by
omission). **It is a stored preference only.** Nothing reads it to send email,
subscribe, notify or trigger an integration; a future integration may.

**Where the checkbox appears is an administrator setting** (Square Multi-Store
settings > Customer Consent). One stored option per place,
`consent_show_<id>` (`yes`/`no`), generated from the single list in
`WQMS_Auth::get_consent_locations()` and merged into the gateway's form fields,
so it saves with the same Save button and a new place is one list entry plus an
`is_consent_shown()` check where it renders (filter `wqms_consent_locations`).
Places today: the **sign-up form** (last step of the email-code form -- login
and sign-up are one form, and existing customers who sign in are never asked,
since asking would silently rewrite their stored choice), **checkout** (classic
checkout only, after the order notes; outside the order-review block, which is
replaced on every refresh and would untick the box), and **My Account
preferences**. All default on. The checkout box is unticked unless a signed-in
customer's saved choice is yes; a hidden marker means a box that was never shown
records nothing and an unticked one is an explicit no. The order keeps its own
copy (`_wqms_marketing_consent` order meta, HPOS-safe) so a guest's choice is not
lost, and a signed-in customer's user meta follows it. A hidden sign-up box can
never opt anyone in: the server ignores a forged `consent` field when the box is
switched off. Blocks checkout is not covered (it needs WooCommerce's additional
checkout fields API). The preference is still collect/store only.

### Known limitations

- The send/verify nonce is rendered into the page, so a fully cached login page
  can serve a stale one; the visitor is told to reload.
- OTP-created accounts have no usable password until the customer uses
  "Lost your password?".


## 24. Shortcode reference

The Shortcodes tab renders from one list, `WQMS_Admin::get_shortcode_reference()`
(tag, description, example; filter `wqms_shortcode_reference`). Registered today:
`[wqms_store_selector]`, `[wqms_delivery_switch]` (also the `wqms/delivery-switch`
block), `[wqms_store_hours]`, `[wqms_store_locator]` and `[wqms_login]`. A listed
tag that WordPress does not know is flagged on the screen. Adding a shortcode to
the plugin means adding its entry there; the check that every registered `wqms_`
tag is listed is part of the test suite.

## 25. Store owner's admin sidebar

`WQMS_Owner_Menu` (admin only) cuts a store owner's wp-admin sidebar to four
entries -- **Orders, Store, Customers, Profile** -- and nothing else: no
Dashboard, no WooCommerce parent or Home submenu, no separators, no stray
plugin menus, and no "Collapse Menu". Administrators and every other role keep
the normal menu; it acts only for a user with the store owner role who does not
also hold `manage_woocommerce` or `manage_options`.

**It changes links, never access.** Nothing here adds or removes a capability.
Removing a menu entry does not stop a user opening the screen by URL: WordPress
still allows it, tested for Orders, Store, Customers, Profile and the Dashboard.
The per-order access filter in `WQMS_Roles` is capability-based and is why another
store's orders stay out of reach; the menu is not a security boundary.

How it works:

- Runs on `admin_menu` at priority 9999, after every plugin has added its
  entries, and removes each top-level entry whose slug is not in the allow-list
  (the Store and Customers pages, `profile.php`). Filter `wqms_owner_menu_allowed`
  lets a slug through; anything a plugin installed later adds is hidden by
  default.
- "My Store" and "Store Customers" are relabelled "Store" and "Customers" in the
  owner's menu only.
- **Orders is a link, not a page.** `add_menu_page()` is given the existing
  WooCommerce Orders URL as its slug and no callback, so no screen is registered
  and WooCommerce's Orders slug, screen, submenu and access checks are untouched
  (`admin.php?page=wc-orders` with HPOS on, `edit.php?post_type=shop_order`
  otherwise). WooCommerce's own parent menu is only hidden.
- **Highlighting.** WordPress would not light up the Orders link on the order
  screens: it re-derives the current parent from the still-present, hidden
  WooCommerce submenu after the `parent_file` filter has run, so the filter cannot
  win. On `woocommerce_page_wc-orders` an inline style gives the link the look of a
  current item instead. Store and Customers highlight natively.
- **"Collapse Menu" is not a menu entry.** WordPress prints it from
  `menu-header.php`, so inline CSS is the only way to hide it.
- The Dashboard is hidden from the menu but still reachable by URL; owners are
  not redirected away from `/wp-admin/`.

Verified against the real menu build for each role: the store owner's sidebar is
exactly the four entries in that order; administrator, shop manager, editor,
customer and subscriber menus are identical with and without the class; an owner
who is also an administrator keeps the full menu.

**Administrators do not see these screens (1.4.1).** `WQMS_Owner_Menu::hide_from_administrators()`
(`admin_menu`, priority 9999) removes **My Store** and **Store Customers** from the sidebar of anyone
with `manage_woocommerce` or `manage_options` who holds `wqms_manage_own_store` -- in practice the
Administrator -- so they have only WooCommerce's and WordPress's own menus. It changes links, not
access: the pages stay registered, the administrator keeps the capability, and both still open by direct
URL (`admin.php?page=wqms-store-products`, `admin.php?page=wqms-store-customers`). **Nothing links to
them for an administrator, by decision:** no settings-page link, no submenu. This supersedes the earlier
statement that one screen is reached by both roles from the menu; the render path is still shared, and the
administrator's store switcher and cross-store customer list work on the URL. Administrators set
per-store availability and price in the product editor and hours on the settings screen. The removal is
skipped for a user who lacks the capability (a shop manager): for them the entries were never added, and
removing a page they cannot access would loosen WordPress's refusal to open it by URL (found in testing).
Orders and Profile were never plugin menus for administrators (Orders is a link added only for store
owners; Profile is WordPress's own), so nothing changed there. Verified by building the real menu per
role: administrator, shop manager and editor sidebars have neither entry; the store owner's four entries
are unchanged; access by URL is unchanged for every role; the settings page does not mention either screen.

## 26. Payment log

`WQMS_Payment_Log` records **every payment attempt** made through the gateway, so a
payment that did not land where it should can be traced instead of going
unnoticed. It observes only: the gateway's behaviour, return values, order
handling and Square calls are unchanged, and every write method swallows its own
failures (verified with the table missing: the payment still completes).

**Storage.** A custom table, `{prefix}wqms_payment_log`, created with `dbDelta`
like the price index, dropped in `uninstall.php`. Order meta only keeps the latest
attempt and an option or transient cannot be filtered or paged in SQL, so a table
is the right fit. Columns: order id and number, store id and name, environment,
expected and returned Square `location_id`, Square payment id, amount, currency,
status, location check, error code, failure reason, created and updated times
(UTC, shown in the site timezone). It holds identifiers, amounts and Square's own
error text. It never holds a card detail, a Web Payments SDK token, an access or
refresh token, a secret or an encryption key, and free text is redacted
(`WQMS_Payment_Log::clean()`: token-shaped strings, markup, 500 characters) before
it is written. The complete Square response is not kept.

**Lifecycle.** A row is created `pending` when an attempt starts, then the *same*
row is updated: the store and its expected location are attached once the store is
resolved; a plugin refusal before Square is contacted (store not connected,
currency mismatch, pricing mismatch, no token, no usable access token, unresolved
store) becomes `failed` with a specific code and reason, not the customer-facing
sentence; a Square error list becomes `failed` for a payment-method or
invalid-request error and `error` for authentication, rate-limit, server or
transport problems, keeping Square's code and detail (for a transport problem the
real cause the API client keeps in the error data, not only its generic wrapper);
a returned payment is verified. An attempt that is already paid is the existing
short-circuit and is not an attempt, so it logs nothing. A later `payment.created`
/ `payment.updated` webhook resolves a row that is still `pending` and never
rewrites a resolved one.

**Statuses**: Pending, Successful, Failed, Location Mismatch, Error. **Location
verification** compares Square's returned `location_id` with the location of the
store the order was charged to, never anything inferred from products, categories
or customers: completed + equal is Successful; a returned location that differs is
Location Mismatch (even while the payment is only authorised); a payment that
cannot yet be confirmed (authorised, or completed with no location) stays Pending
with the check "not yet verified" until a webhook settles it; a `FAILED` /
`CANCELED` payment is Failed with its card error code and detail.

**Access.** The dedicated capability `wqms_view_payment_logs` is granted to the
Administrator role only (on activation and every upgrade; removed on uninstall).
The tab is not offered to anyone else, the render method returns nothing and the
detail view (`wqms_log=<id>`) is not rendered for a user without it, so a store
owner, who cannot even reach the settings screen, has no route in; no REST route
or admin-post/ajax action exists for the log. Store owner access later means
granting the capability to that role.

**Screen** (Payment Logs tab): newest first, 20 per page, filtering and paging in
SQL with prepared statements and indexed columns, never loading the 90 days into
the browser. Search by order number or id and by Square payment id (prefix); filter
by store (from the live store registry), status and a from / to date (the site's own
days). Columns: Date / Time, Order, Store, Amount, Status, Square Payment ID,
Location Check, Failure Reason, View Details. The filter controls carry no `name`
and sit inside WooCommerce's settings form, which a real form cannot be nested in;
`admin-payment-logs.js` turns them into a normal GET request and stops Enter in a
text box from submitting the settings form. There is deliberately **no** delete,
bulk delete or clear control.

**Retention.** Fixed at 90 days, not a setting. A daily WP-Cron event
(`wqms_payment_log_cleanup`, scheduled on `init` if missing and on activation,
cleared on deactivation and uninstall) deletes older rows in batches of 1,000 from
this table only; orders and Square payments are never touched. The Advanced tab
and its migration tool are unchanged.

Verified by a 139-check script that drives the real `process_payment()` with
Square's responses stubbed: matched, mismatched, pending-then-webhook, no location,
declined, timeout, authentication error, `FAILED` payments, refusals before
Square, an unresolved store, the already-paid short-circuit, no secret anywhere in
the table, filters, paging, injection attempts, retention, capability checks and
output escaping. **Not yet exercised against real Square.**

## 27. Pickup order statuses, preparing time, order-list actions

The pickup flow is **Preparing -> Prepared — Ready to Pickup -> Picked Up**
(`WQMS_Order_Status`).

**Names only for two statuses.** `processing` is shown as **Preparing** and
`completed` as **Picked Up** through `wc_order_statuses` (HPOS lists, the status
dropdown, My Account, order notes) and `woocommerce_register_shop_order_post_statuses`
(the legacy list and its counts). Slugs, meta, webhooks, email triggers and payment
handling are untouched: `payment_complete()` still lands on `processing`, and the
Square `COMPLETED` strings in the gateway and webhook are Square's, not an order
status. Nothing in WQMS compared a status label; the only label use is
`wc_get_order_status_name()` in the store notification, which now reads the new
names. WooCommerce text that is hard-coded rather than taken from the status label
is not changed: the wording of its own emails ("is now being processed", "is
complete"), the dashboard's "awaiting processing". Bulk actions and the list quick
actions are relabelled (below).

**The new status `wc-prepared`** ("Prepared — Ready to Pickup") is added through
WooCommerce's own status registration, listed after Preparing, and is counted as
**paid** (`woocommerce_order_is_paid_statuses`, and the legacy reports). That last
part is required, not cosmetic: `is_paid()` is false for an unknown status, and the
payment webhook completes a payment for any order that is not paid, which would
have moved a prepared order back to Preparing. A status another plugin has already
added under that slug keeps that plugin's label. WooCommerce sends no email for it
by itself.

**Email.** `WQMS_Email_Customer_Prepared_Order` ("Order ready for pickup") is a normal
WooCommerce email (settings under WooCommerce > Settings > Emails, templates
`templates/emails/customer-prepared-order.php` and `plain/`, overridable in a theme).
It is sent on any transition into `prepared` through WooCommerce's own
`woocommerce_order_status_prepared_notification` and names the pickup store, address
and phone. Moving on to Picked Up still sends WooCommerce's own completed email; no
existing trigger changed.

**Estimated preparing time.** Order meta `_wqms_prep_minutes` (whole minutes, 1 to
1440). It is optional: it defaults to **30** (filter `wqms_default_prep_minutes`) when
a pickup order enters Preparing and has none, whichever way it gets there (payment, a
webhook, a bulk action, staff), and an existing value is never overwritten. Staff
edit it on the order screen, in a field beside the status that appears while
Preparing is selected (`admin-order-status.js`), saved with the order by
`woocommerce_process_shop_order_meta` after WooCommerce's own nonce and a per-order
`edit_shop_order` check, so a store owner can only change their own store's orders;
anything that is not a whole number in range is ignored. Only orders with a pickup
store (`_wqms_store_id`) are touched. The customer sees it only while the order is
Preparing: on the order confirmation and the order view page, under the status in My
Account > Orders, and in WooCommerce's "processing" customer email. Orders already
in Preparing when this was installed have no estimate and show none until one is
saved. Not covered: the Blocks order-confirmation block.

**Order list.** Bulk actions read "Change status to preparing / picked up" and gain
"Change status to prepared — ready to pickup". Pickup orders get one-click quick
actions: Preparing shows "Mark prepared" and "Mark picked up" (so an early customer
can still be handed their order), Prepared shows "Mark picked up". The quick-action
AJAX is additionally held to a store owner's own store (`guard_mark_status()`):
WooCommerce checks only the broad capability there, so an owner could otherwise
change another store's order by editing the link. **Known gap, not changed here:**
WooCommerce's bulk status change checks only the page-level capability, not each
order, so a store owner can still craft a bulk request for another store's order ids;
this is WooCommerce's behaviour and also applies to the existing bulk actions.

**A store owner's tab counts.** The status tabs ("Preparing (5)") are counted
site-wide by WooCommerce while the list is already limited to the owner's store.
For store owners the counts now go through the same order query the list uses
(`woocommerce_shop_order_list_table_order_count`, and `wp_count_posts` for the legacy
list), so a tab's count equals its rows. Administrators and everyone else keep
WooCommerce's counts.

## 28. Test mode (keep all stores open)

WooCommerce > Settings > Payments > Square Multi-Store > General Settings > Test mode
(`WQMS_Test_Mode`, setting `test_mode_open`, default off). While on, every store counts
as open whatever its hours, including a store with none: it hooks
`wqms_store_is_open` last (priority 99999), so it wins over any other filter, and
`WQMS_Hours::get_status_label()` says "Open (test mode)" instead of naming ignored
hours. It overrides opening hours **only**: a store must still be chosen, and payments,
pricing and availability are unchanged. Turning it off restores normal behaviour with no
side effects.

So it is never left on by accident: an admin notice on every admin screen for users who
can manage WooCommerce, a line in the store banner (classic and Blocks) and above
Place order, for every visitor. Every order placed while it is on gets order meta
`_wqms_test_mode = 1` and an order note, and the WooCommerce log (source `wqms`,
written even when general logging is off) records each flagged order and every
switch on or off with the user id. WooCommerce Analytics cannot filter by custom
order meta, so test orders are found by the flag, the note or the log rather than
excluded from Analytics automatically.

## 29. Square order sync (WooCommerce <-> Square Orders)

`WQMS_Order_Sync` (`includes/class-wqms-order-sync.php`, since 1.4.0) sends a paid pickup
order to the store's own Square location and brings status and preparing-time changes
made in Square back to the website. **Off by default** (General Settings > Square order
sync, setting `order_sync`). It is additive: nothing runs inside `process_payment()`, the
refund path or the existing webhook branches, and every Square call happens in a
background job (Action Scheduler group `wqms`) that cannot fail a payment.

**Unlinked ticket (decision).** The order is created *after* the payment, so Square cannot
link them: the ticket reads Open/Unpaid while the payment shows Completed under
Transactions. Linking would mean creating the order before payment and passing `order_id`
to `create_payment`; that was deliberately not done. Because staff could charge the open
ticket again, every ticket carries `PAID ONLINE` in its `ticket_name` and
`PAID ONLINE – DO NOT CHARGE` in the pickup note.

**Out (WooCommerce -> Square).** `woocommerce_payment_complete` queues `wqms_sync_push_order`
for orders paid through this gateway (`_wqms_store_id` set). It builds the order
(`build_order_payload()`): line items (ex-tax unit price, variation name or "Regular";
a line whose unit price cannot reproduce its total is sent whole at quantity 1), an order
discount, ADDITIVE order-scope taxes from the order's own rates, fees/shipping as service
charges, a PICKUP fulfilment (ASAP, `prep_time_duration` from `_wqms_prep_minutes`, recipient
name/email; a phone is a field only if already `+E.164`, otherwise it goes in the note, since a
phone Square rejects would reject the whole order) and `metadata`. Idempotency key is
`sha256(order id | order key)`; `_wqms_square_order_id` also short-circuits a second run.
If Square's returned total differs from the order's, an order note says so; nothing is rewritten.
Ids and state are stored in `_wqms_square_order_id`, `_wqms_square_order_version`,
`_wqms_square_fulfillment_uid`, `_wqms_square_fulfillment_state`, `_wqms_sync_state`
(pending / retrying / synced / failed / blocked) and `_wqms_sync_error`.

**Marking.** Test-mode orders (`_wqms_test_mode`) are synced and tagged `[TEST]` in the ticket
name and note, with `metadata.wqms_test_mode`. Catering orders (`_wqms_order_type = catering`,
or filter `wqms_square_order_is_catering`) are tagged `[CATERING]` in the ticket name and note
and `metadata.wqms_order_type`. Nothing sets the catering marker yet; it is the hook for that work.
Filter `wqms_square_order_payload` can adjust the payload.

**In (Square -> WooCommerce).** The webhook routes `order.created/updated/fulfillment.updated`
to `WQMS_Order_Sync::handle_order_event()`, which only finds the order by
`_wqms_square_order_id`, checks the event's merchant against the one recorded on the order, and
queues `wqms_sync_pull_order`. The event payload is never trusted for state: the job re-reads the
order from Square. Signature check, merchant check and event-id idempotency are the existing ones.
Mapping: RESERVED -> Preparing (`processing`), PREPARED -> `prepared`, COMPLETED -> Picked Up
(`completed`); PROPOSED, FAILED and unpaid orders change nothing. **Forward only** -- a stale or
out-of-order update cannot undo progress. `pickup_details.prep_time_duration` (ISO 8601, e.g.
`PT1H30M`) becomes `_wqms_prep_minutes` (1-1440) with a note.

**What the customer is told ("Order received" until the store starts it).** The website order is
`processing` from the moment it is paid (that keeps payments, the Square push and the emails
working), so the customer-facing wording is decided separately:
`WQMS_Order_Status::is_awaiting_store( $order )` is true for a `processing` pickup order whose Square
state is empty or `PROPOSED` (New), and the theme then says **Order received** (thank-you headline,
subtitle and progress bar, My Account list and order page). Once the store marks it In progress in
Square (`RESERVED`, kept in `_wqms_square_fulfillment_state` by the pull) it says **Preparing**, then
**Ready for pickup** (`prepared`), then **Picked up** (`completed`). Catering prepay orders have always
worked this way (`WQMS_Catering_Prepay::is_awaiting_store()`, which this delegates to); normal orders
now follow the same rule. Wording only: the real status and the admin names are unchanged. It applies
only while the store is expected to start the order in Square
(`WQMS_Order_Sync::expects_square_start()`: the order is in Square, or sync is on, it is paid through
this gateway and it is under 2 hours old), so with sync off, or for an old order that never reached
Square, the customer still sees "Preparing" rather than being held on "Order received". The
`wqms_order_awaiting_store` filter can override it.

When a customer lands on the order-received page the decision is written to the debug log as
`CUSTOMER_STATUS` ("customer is told Order received/Preparing", with the reason: Square pickup state,
sync on/off, Square order yes/not yet), so a status that looks wrong can be explained from the log.

**Cancellation.** A cancel in Square (order or fulfilment `CANCELED`) sets the order Cancelled
with a note stating the payment was NOT refunded, and remembers the previous status
(`_wqms_pre_cancel_status`, `_wqms_cancelled_by_square`). If Square reactivates the order it is
restored (as Square now shows it, else its previous status) and stock is reduced again. A cancel
made in WooCommerce is never undone by Square. **No refund is ever issued, in WooCommerce or
Square; refunds stay manual.** Square may treat a cancelled fulfilment as final, so a reactivation
may not be possible from the POS; the code handles it if the event arrives. Unverified against a POS.

**Site -> Square status.** Marking an order Prepared or Picked Up in WooCommerce moves the Square
fulfilment forward through the legal steps (PROPOSED -> RESERVED -> PREPARED -> COMPLETED, one
`UpdateOrder` each, using the order's version). Preparing, cancellations and refunds are not pushed.

**Loop safety.** Changes applied from Square set `$applying`, which the outbound hook respects; the
stored order `version` is updated after our own pushes so Square's webhook for them is recognised
as an echo (`version <= stored` is ignored); a per-order lock serialises jobs.

**Emails.** The customer's "ready for pickup" and "order complete" emails are suppressed only when
Square drives a synced order into a status it has already been in (`_wqms_notified_<status>`), so a
cancel/revert cycle does not email twice. Staff changes and every other path behave as before.

**Failure.** Transport errors, 5xx, 429 and token-renewal contention retry at 1m, 5m, 15m, 1h, 4h
and then stop; other 4xx stop as `failed`; a missing orders scope or unusable connection stops as
`blocked` with a note telling the admin to reconnect the store. The order action "Sync order to
Square" (administrators) retries by hand or refreshes from Square. Nothing here changes order
status or payment on failure.

**Setup.** Reconnect each store (new scopes); subscribe the Square application's webhook to
`order.updated` and `order.fulfillment.updated` using the existing notification URL and signature key.

**Testing.** Verified with Square stubbed at the HTTP layer (50 checks: payload, tags, idempotency,
push, pull, prep time, forward-only, cancel/revert, WooCommerce cancel not undone, status push, echo,
retry/give-up/blocked/recover, flag off, other gateways) and signed webhooks (order, payment, refund
events return 200 as before, a bad signature 401). **Not yet exercised against real Square or a real
POS.** Known unknowns: whether the POS lists API-created tickets, tax rounding against Square's own
calculation, fixed-amount service charge phases.

**Timed check (no webhooks).** Setting `order_sync_poll` ("Check Square for changes", off by default)
queues a self-rescheduling Action Scheduler job (`wqms_sync_poll_open`, every 120 s). Each run queues one
`wqms_sync_pull_order` read for up to 25 open (processing/prepared) synced orders from the last 3 days in
the current environment, skipping any already queued. The read is the same one a webhook triggers, so a
version already applied is a no-op. For sites Square cannot reach (local or staging); leave off when
webhooks work.

**Payment note and phone (v1.5.2).** The Square payment note is `Item, Item x 2 - Online Order #n`
(base product names, no variation text, cut at an item boundary within 500 characters; falls back to the
site name when there are no items). `normalize_phone` also accepts a national number typed without its
leading zero and a number that carries its country code without the `+`.

## 30. Sandbox and Production side by side

Both environments' credentials and store connections were always stored together (application ID
and secret per environment in the settings option; each store's tokens, merchant and location under
`connections['sandbox']` / `connections['production']`); connecting one never overwrites the other,
and token renewal covers both. 1.4.1 closes the places that still assumed a single active
environment. Only the environment selected in General Settings is used for payments, refunds and
order sync.

- **Webhook signature keys, one per environment.** Square needs a separate webhook subscription per
  environment, each with its own key. `webhook_signature_key_sandbox` and `_production` (write-only,
  encrypted) replace the single field; `WQMS::get_webhook_signature_key( $environment = null )` returns
  the active environment's key (constants `WQMS_SANDBOX_WEBHOOK_SIGNATURE_KEY` /
  `WQMS_PRODUCTION_WEBHOOK_SIGNATURE_KEY` override). The old single key (`webhook_signature_key`, and
  the `WQMS_WEBHOOK_SIGNATURE_KEY` constant) stays as a **fallback** for an environment with no key of
  its own, and on upgrade it is copied once into the then-active environment's field. A signature is
  verified with the active key only, so the other environment's events are rejected (401) until that
  environment is selected.
- **Refunds never cross environments.** `process_refund()` compares the order's `_wqms_environment` with
  the active one and, on a mismatch, returns an error naming both ("Refund blocked: this order was paid
  in the Square sandbox environment, but the plugin is set to production ..."), adds an order note and
  logs it, **before** any Square call. It is not rerouted. An order with no recorded environment is never
  treated as a mismatch, so older orders behave as before.
- **Webhooks and order events** ignore an order paid in the other environment
  (`WQMS::order_environment_mismatch()`), in `get_order_for_payment()` and `handle_order_event()`.
  Order sync already refuses a mismatched order.
- **Visibility.** `WQMS_Environment`: the order screen states the Square environment (Sandbox: "a test
  payment; no real money moved"); the order list gets a **Square** column with a SANDBOX badge
  (production stays plain); the settings screen has a "Sandbox and Production" card showing, for each,
  whether application credentials and a webhook key are set and every store's connection status. No
  secret is ever shown for the inactive environment.
- **Switching is deliberate.** Choosing Production asks for confirmation (`admin-settings.js`; declining
  restores the selector). A change of environment is written to the WooCommerce log with the user ID
  (even when logging is off) and an admin notice then explains that orders from the other environment are
  left as they were, lists enabled stores not yet connected in the new environment, and counts queued sync
  jobs (those for the other environment's orders stop safely).

Verified with a 37-check script (key per environment and fallback, signature accepted only with the active
key, migration, refunds blocked both ways with no Square call, unrecorded orders unaffected, webhook not
moving the other environment's order, markers, switch record and notice, the settings screen, no secret in
the page). **Not yet exercised against real Square.**

## 31. Store column and store filter on the orders list

`WQMS_Order_List` (1.4.2) adds, for users with `manage_woocommerce` (administrators and shop
managers), a **Store** column straight after the order number and a **store dropdown** in the filter
bar of the WooCommerce orders list, on both the HPOS list and the legacy post-based list. Store owners
get neither: their list is already limited to their own store by `WQMS_Roles`, and the filter argument
is ignored for anyone without the capability, so nothing here widens what any user can see.

The store is the one recorded on the order (`_wqms_store_id`), the same field the per-store order access
uses, never inferred from products. The column shows the store's name, a dash for an order with no store,
and "id (removed)" for a store that has since been deleted. The dropdown (request argument
`wqms_order_store`, distinct from the customer's `wqms_store` and the Products list's `wqms_pickup_store`)
offers All stores, every configured store (disabled ones included, as on the Products list) and **No store**
(orders placed before store recording). The value is validated against the store registry; an unknown or
malformed value is ignored rather than emptying the list. It is applied as a meta query on the order query
(`woocommerce_order_list_table_prepare_items_query_args`, and `pre_get_posts` for the legacy list), merged
with any meta query already present. The status tab counts at the top of the list stay site-wide, as
WooCommerce computes them.

Verified with a 21-check script: column text and position, each filter against real orders (including No
store and a removed store), blank/unknown/injection values ignored, an existing meta query preserved, the
dropdown contents and selected state, and no column, dropdown or filtering for a store owner or customer.

## 32. Linked orders, Square source and customer sync (1.5.0)

**Why linked orders.** The Payments API call has no `order_id`, so Square makes its own order for
every payment: a fully paid order with one unnamed "x 1" line, no fulfilment and the application's
name as Source, which Square completes at once. That is the "Completed / Paid, no product name"
receipt seen in the Dashboard, and no post-payment ticket can change it (a completed order cannot be
edited, and a payment cannot be attached to an order afterwards). With the post-payment ticket of
section 29, a purchase therefore produced two Square orders.

**Linked orders (setting `order_sync_link`, off by default, needs `order_sync`).**
`WQMS_Order_Sync::maybe_create_linked_order()` is called by `WQMS_Gateway::process_payment()` just
before the payment request. It creates the Square order first (product names as ad-hoc lines, no
catalog IDs; PICKUP fulfilment left PROPOSED; `source.name` "Website"; customer when linked), checks
that Square's total equals the amount about to be charged **exactly**, and only then adds its ID (and the
customer's) to the payment as `order_id` / `customer_id`. One paid order then exists in Square,
expected to stay open until its fulfilment is completed (not yet confirmed against Square), so staff
can manage it from the POS. `payment_complete()` finds the order already synced, so no second ticket is
made. Safeguards, none of which touch a card-charging decision:

- **Anything unusable means today's payment.** Order creation failing, timing out (8 s; the buyer is
  waiting), coming back not OPEN, or returning a total that differs: the gateway pays exactly as it always
  did. A created-but-unused order is cancelled (`UpdateOrder` state CANCELED).
- **A definite refusal because of the order** (HTTP 400/404/422 naming the order) cancels the ticket and
  pays once more without it, with a different idempotency key (`...|unlinked`). A card decline, a timeout
  or a server error is **never** retried: those do not show that the card was not charged.
- **Unpaid tickets do not linger.** A job 15 minutes later cancels a linked order whose payment never
  completed, unless the website or the Square order shows a payment (`tenders`), and clears the link so a
  retry makes a fresh ticket (the idempotency key carries an attempt number).
- Meta: `_wqms_square_link_state` (linked / paid / abandoned / cancelled), `_wqms_square_link_attempt`.

**Source.** Every order we create sets `source.name` to **Website** (filter `wqms_square_order_source`),
so the Dashboard's Source column tells a website order from a till one. Test and catering markers stay in
the ticket name, not the source. The receipt Square makes for an *unlinked* payment keeps the application's
name; only linked orders avoid it.

**Customer sync (setting `order_sync_customers`, off by default).** `WQMS_Square_Customers::resolve()`
finds the buyer in the **pickup store's own Square account**: exact email, then exact phone (+E.164,
oldest profile first); if none, creates the customer (idempotency key from seller + email/phone, so
simultaneous orders cannot make two); then links the order via `customer_id` (and the payment, when
linked). IDs are only used for the seller and environment they came from. The ID is stored on the order
(`_wqms_square_customer_id`, `_wqms_square_customer_source` = existing/new), noted on the order and shown
on the order screen. A phone is only ever sent in +E.164 (a national number is expanded with the billing
country's calling code; anything else is dropped, never guessed). **A failure never stops an order**: the
order proceeds with no customer link and says so once. This puts the buyer's name, email and phone in that
seller's directory; it applies to everyone, not only customers who opted in to marketing. Needs
`CUSTOMERS_READ` and `CUSTOMERS_WRITE`, so each store must be reconnected once more.

Verified through the real gateway with Square stubbed (55 checks): linked checkout, existing/new/failed
customer, total mismatch, order creation failing or timing out, a refused order, declined and timed-out
payments, the reconcile job, retry after a decline, nothing changed with the settings off, and the
settings screen. **Not yet exercised against real Square**; to confirm there: a linked paid order stays
OPEN with a PROPOSED fulfilment, `source.name` is shown, the payment accepts `order_id`/`customer_id`,
and tax-bearing orders reproduce Square's total exactly (otherwise they fall back to unlinked).

**Missing orders permission is now visible (1.5.1).** Order sync, linked orders and customer sync all
need the store's token to carry `ORDERS_READ`/`ORDERS_WRITE` (and `CUSTOMERS_*`). A store connected
before those scopes were added holds a token without them, so Square answers `INSUFFICIENT_SCOPES`: the
sync shows "blocked" on the order, and a linked order silently fell back to the unlinked payment, leaving
Square's own unnamed, auto-completed receipt (Source "Sandbox for <app id>") as the only record. Two things
now make that obvious: `WQMS_OAuth::get_granted_scopes()` asks Square which permissions the current token
holds (`POST /oauth2/token/status`, cached 10 minutes, keyed on the token so a reconnection is seen at
once), and the plugin's admin screens warn, naming each connected store and the permissions it lacks, while
sync is on; and when a linked order cannot be created, the WooCommerce order gets a note saying why
(instead of only a log line). **The fix itself is to reconnect the store** (Pickup Stores tab > Reconnect),
which cannot be done from code. Verified with a 9-check script (detection, caching, the warning, the
order note, blocked-not-retried, and recovery after a reconnect).

## 33. Logs tab: payment, order and customer events (1.6.0)

The former Payment Logs tab is now the **Logs** tab (same slug and anchor, `payment-logs`). A **Type**
filter switches between three views; each keeps its own simple filters, with no custom design.

- **Payment**: unchanged. `WQMS_Payment_Log`, always on, 90 days fixed, its own table and capability
  (`wqms_view_payment_logs`, administrators only). There is deliberately no switch for it.
- **Order** and **Customer**: `WQMS_Sync_Log` (`includes/class-wqms-sync-log.php`), table
  `wqms_sync_log` (id, created_at UTC, level, log_type, direction, event, order_id, order_number,
  store_id, reference, message). Filters: order number/ID, store, level (error/warning/info), direction
  (outbound = WooCommerce to Square, inbound = Square to WooCommerce), dates. "Order" also holds status
  push/pull and the order webhooks; "Customer" holds customer search/create/link.

**Settings** (Settings tab, Logging card; Order and Customer events only): `sync_log` (off by default) and
`sync_log_days` (default 30, 1 to 365). The existing "Logging" file log is untouched and kept as a
fallback; the card says to use the Logs tab.

**What is recorded.** Sync attempts (success and failure), order webhooks received/ignored/rejected, the
inbound updates applied, status pushes, linked-order creation, customer matched/created/failed, and
errors. Not page loads. Events are `WQMS_Order_Sync::track()` (which also writes the file log) and
`WQMS_Sync_Log::record()` for customers and webhooks. A rejected webhook is kept once per five minutes so
outsiders cannot flood the table.

**Safety.** While off, `record()` returns at once (one cached setting read). While on, events are held in
memory and written at `shutdown`, so checkout and payment never wait on the database; at most 100 per
request; every method swallows its own failures. Names are never logged. Emails (`j***@domain`) and phone
numbers (`***78`) in free text are masked and tokens/secrets/card tokens are redacted (the Payment Log's
redaction plus these). The table is created with `dbDelta` (repeatable; version option
`wqms_sync_log_db_version`) on activation and on upgrade; a daily cron (`wqms_sync_log_cleanup`) deletes
rows past the retention period even when logging is off; deactivation clears the cron; uninstall drops the
table. "Clear these events" (admin-post, nonce, capability) empties one type.

**Order screen.** The linked Square customer was already shown under the Square sync line
("Square customer: ID (created for this order / existing customer)").

**Testing.** 39 checks (`log-test`): off writes nothing, masking, order/customer/inbound/outbound events
from real push/pull/customer/webhook flows, no name/email/phone in any message, filters and junk values,
retention (30 days, custom, capped, bad value), repeatable install, the tab for all three types; plus 7
checks on the settings fields and tab label. Not viewed in a browser.

**Default preparing time (1.6.0).** Setting `default_prep_minutes` (General Settings tab, "Order preparing
time" card; 1 to 1440, default 30, an empty or out-of-range value means 30). `WQMS_Order_Status::get_default_prep()`
returns it (then the `wqms_default_prep_minutes` filter, as before) and is used when an order enters
Preparing, to prefill the order screen's "Estimated preparing time" field, and for the preparing time sent to
Square when the ticket is created. It applies to new orders only: an order that already has an estimate
(set by staff, or earlier default) keeps it. 17 checks (`prep-test`).

## 34. Catering requests: form and submission (step 1)

`WQMS_Catering` (`includes/class-wqms-catering.php`) adds the `[wqms_catering_form]` shortcode. It lists the simple, in-stock products in the product category with slug `catering` (filter `wqms_catering_category`), keeps an estimated total up to date over AJAX (`wqms_catering_quote`), shows a review popup, then submits (`wqms_catering_submit`).

- Prices, GST and the total are recalculated from the catalogue on every quote and again just before the order is created. If the total differs from the one the customer reviewed, no order is made and the new figures are shown for confirmation.
- A submission creates an **On Hold** order flagged `_wqms_catering = yes` with a reference `CAT-YYYY-NNNN` (`_wqms_catering_ref`, counter option `wqms_catering_sequence`, atomic). No store is assigned, nothing is charged and nothing is sent to Square.
- WooCommerce's standard on-hold and new-order emails are switched off for catering orders only; the catering emails are a later step.
- The deposit notice is "25% required" over $300 (`wqms_catering_deposit_threshold`, `wqms_catering_deposit_percent`) and "A deposit may be required." otherwise. The cancellation policy is a Customizer setting (Catering form > Cancellation policy). Spam protection: nonce, honeypot field, 5 submissions per visitor per hour (`wqms_catering_rate_limit`).
- Normal checkout, existing emails and the Square sync are untouched. Not yet built: store assignment and approval, the catering status and Orders tab, emails, payment, Square push, balance tracking, shop visibility rules.

## 35. Catering requests: store, deposit, payment and emails (steps 2 to 4)

- **Statuses.** WooCommerce's own only (the earlier "Catering Approved" status is gone): On Hold (form submitted) -> Pending Payment (store and deposit saved) -> Preparing (`processing`, deposit paid online or Pay at Store confirmed) -> Prepared -> Picked Up (`completed`), plus Cancelled, Refunded, Failed.
- **Pending Payment (`WQMS_Catering_Admin`).** On a catering order's edit screen the admin assigns a store (`_wqms_store_id`) and sets the deposit (`_wqms_catering_deposit`). A total of $300 or more is always 25% (read-only, a posted value is ignored); under $300 there is no default and the admin must enter one (0 allowed). After the order screen saves (`woocommerce_process_shop_order_meta`, priority 60, after WooCommerce has saved the status) `start_payment()` moves an On Hold order to Pending Payment once both are valid: it locks the deposit, stamps `_wqms_catering_approved_at`, adds a note and fires `wqms_catering_approved`. A catering order's On Hold to Pending store status alert is skipped (`WQMS_Notifications`), because the confirmation email covers it. Nothing happens, and no error is shown, while the store or deposit is missing. An admin can also change the status from On Hold to Pending Payment by hand (`woocommerce_order_status_on-hold_to_pending`, `handle_manual_pending`): with a valid store and deposit that does the same and sends the invoice; without them the order goes back On Hold with a note and an admin notice. Normal orders are never touched. A "Catering" link with a count sits beside the status links on the Orders list.
- **Payments (`WQMS_Catering_Payment`).** Every payment is taken against the one catering order; no second order is ever created. The order keeps a list of its payments (`_wqms_catering_payments`: amount, status completed/pending/failed, method square/cash/card/other, Square payment ID, deposit or balance, time, user, refunded). Its total never changes: paid, remaining and amount due are worked out from the list. Amount due online: the unpaid deposit while Pending Payment, whatever is unpaid while Prepared, otherwise nothing. `woocommerce_order_needs_payment` is filtered so the standard pay page (`?pay_for_order=true&key=`, the "Pay Now" link) works for a catering order exactly when something is due, and the pay page says it is the deposit (or balance), not the total (`before_woocommerce_pay_form`, plus a "Due now" total row). The first completed payment, a payment recorded by staff, or the customer confirming Pay at Store moves Pending Payment to Preparing once (`confirm()`, via `deposit`, `recorded` or `store`), queues the Square ticket and emails the store (Email 3.1). Payments never complete the order: only a payment recorded by staff that clears the balance on a Prepared order moves it to Picked Up. Pay at Store is a button on the order details page (`woocommerce_order_details_before_order_table`) that links to an HMAC-signed URL (`?wqms_pay_store=ID&sig=`), single use because `confirm()` works only from Pending Payment.
- **Gateway (catering orders only, `WQMS_Gateway::process_payment`).** For a catering order the gateway charges the amount due instead of the order total, skips the "already paid" guard (the pay page's `needs_payment()` is the guard: nothing due, no charge) and the store price audit (the form's prices were agreed with the customer), never links the payment to a Square order, adds a note naming the WooCommerce order and catering reference (Square payments have no metadata field), gives each payment its own idempotency key (`part` number), and records the result in the ledger instead of calling `payment_complete()`. An authorised-but-unsettled payment is recorded as pending and settled by the webhook. A decline records nothing. Normal orders take the unchanged path. Refunds on a catering order come from a completed online payment that can cover the amount (`refundable_payment`); a payment taken at the store cannot be refunded through Square.
- **Square (`WQMS_Order_Sync`).** A catering order is syncable whatever it was paid with, and is pushed once, when it is confirmed (Preparing), as a separate Square order: ticket name `[CATERING] #N`, a pickup note saying what is paid and what to collect (not "PAID ONLINE"), and metadata `wqms_total`, `wqms_deposit`, `wqms_paid_amount`, `wqms_remaining_due`, `wqms_payment_state` (unpaid, part_paid, paid_in_full) and `wqms_catering_reference`. After every payment `queue_catering_update()` refreshes the metadata and note (job `wqms_sync_catering_update`). The Square order is never paid or closed by the plugin, so it carries no tender: the money shows as separate Square payments whose note names the WooCommerce order. Webhooks find a catering order by any of its payment IDs (`_wqms_catering_payment_id`) and `WQMS_Catering_Payment::apply_webhook()` settles or fails the matching row.
- **Staff recording a payment.** The catering box on the order screen lists the payments, shows total, paid and owed, and has a form (amount, cash/card/other) processed after the status is saved (`woocommerce_process_shop_order_meta`, priority 61): more than is owed, zero, negative or non-numeric amounts are refused with a notice. Allowed from Pending Payment, Preparing and Prepared.
- **Emails (`WQMS_Catering_Emails` plus five `WC_Email` classes).** Acknowledgement (customer, HTML in the same simple look as the admin email, with a plain text version) and New request (admin) send on `wqms_catering_request_created`. The branded Invoice (customer, **on by default**, switch off under WooCommerce > Settings > Emails) sends once (`_wqms_catering_invoice_sent`) when the order moves to Pending Payment: logo, greeting, order number and catering reference, customer and store details (with ABN), estimated preparation time, Track Your Order link, items, subtotal, GST, total, deposit and remaining amounts, and the two buttons Pay Now (hidden for a deposit of 0) and Pay at Store. Email 3.1 (`WQMS_Email_Catering_Store`, on by default) goes to the store's recipients (`WQMS_Notifications::get_recipients`) once (`_wqms_catering_store_notified`) when the order is confirmed, and says whether the deposit was paid online or will be collected at the store. At Preparing the customer also gets WooCommerce's normal Preparing email. When the order becomes Prepared with a balance owed, the Pay Remaining email (`WQMS_Email_Catering_Balance`, **off by default**, once, `_wqms_catering_balance_sent`) carries a Pay Remaining link and says the balance can also be paid at the counter; while it is enabled the ordinary ready-to-pick-up email is not sent as well. All are editable under WooCommerce > Settings > Emails. Mail failures are logged and never lose the request.
- **Preparing time for catering.** The estimated-preparing-time field on a catering order's screen is shown from the start (even before a store is assigned) and saved before anything can send the invoice (`WQMS_Catering_Admin::save_fields` calls `WQMS_Order_Status::save_prep_field`), so the invoice shows the admin's figure and Square gets it when the order is confirmed. The timer itself (the estimate shown to the customer while Preparing, and Square's prep time) starts only on confirmation. Confirming keeps a time the admin set and otherwise applies the default. The invoice headline reads "Thank you for your order! We've accepted your catering request. Pay the upfront deposit below to confirm it."
- **ABN and logo.** Each store has an ABN field on its card; the fallback is General Settings > Business details (`business_abn`). The logo is the Customizer logo.
- **Workflow buttons** (`class-wqms-catering-actions.php`): the blue "Catering order" bar above the order screen was REMOVED on 2026-11-16 (`render_bar()` deleted). Its Mark Ready for Pickup / Mark Picked Up buttons are gone from the UI; use the status dropdown. Approve and Cancel are in the Catering Details card, Retry Sync in the Square card. The `admin-post` handlers and `buttons_for()` remain. What follows describes the old bar. Administrators got Assign Store & Approve (a dialog with store and deposit) and Cancel; a store owner gets only Mark Ready for Pickup and Mark Picked Up, for their own store's orders. Each button posts to `admin-post.php` (nonce, capability, status check; `perform()` re-checks everything). Cancel always asks first (and warns when a deposit was paid); Mark Picked Up asks when a balance is owed. The status dropdown and the Update-button triggers still work.
- **Preparing transition:** the Square push and the store email (3.1) run from `WQMS_Catering_Payment::on_preparing()` on `woocommerce_order_status_{pending|on-hold}_to_processing`, so every route into Preparing behaves the same. A catering order with no valid store gets an order note and a sync-log entry instead of a silent skip.
- **Deposit of 0:** approving with 0 skips Pending Payment: the order goes straight to Preparing (via = `waived`), with no invoice, and the transition above pushes it and tells the store.
- **Sync failure email:** when an order stops syncing to Square, the site admin is emailed (once an hour per order; filter `wqms_sync_failure_recipient`).
- **Catch-up and logging:** an hourly check (`WQMS_Catering_Payment::catch_up`) queues any Preparing-or-later catering order with a store that was never queued for Square (orders with a failed or blocked sync state are left for a person). The order and customer sync log is now on by default (a stored "off" was switched on once, by `WQMS_Sync_Log::migrate_default`; after that the setting is the site's choice). Catering pushes are logged as `catering_push_queued`, `catering_push_skipped` and `catering_push_caught_up`.
- **Immediate push (2026-11-04).** `on_preparing()` now calls `WQMS_Order_Sync::push_now()`, which sends the order to Square in the same request instead of only queueing an Action Scheduler job. Reason: Action Scheduler's async runner only starts from `is_admin()` requests, at most once per 60 seconds; Pay at Store, the deposit payment and any approval right after an admin page view otherwise waited for WP-Cron (order #7867). Safe to repeat (per-order lock + idempotency key). A retryable failure is scheduled by `handle_failure()`; if nothing handled the attempt, a background job is queued 30 seconds out as a fallback. `queue_catering_update()` also runs inline now. Catering orders only; normal orders are unchanged.
- **Default deposit setting.** `catering_default_deposit` (General Settings > Catering deposit, default 10, 0 = no default). `WQMS_Catering_Admin::suggested_deposit()` pre-fills the approve dialog and the order screen under the threshold (capped at the total). It is only a suggestion: the admin may change it, including to 0, which keeps the waived path (straight to Preparing, pushed to Square, no invoice). Not a hard minimum. 25% at or above the threshold is unchanged.
- **Deposit and balance are standalone payments (2026-11-05).** Square refuses a payment smaller than the order it is attached to (`ORDER_TOTAL_MISMATCH`, seen in the live debug log for order #7875), so the gateway links a catering payment to a Square order **only when the amount equals the whole order total in minor units** (`$link_allowed` in `WQMS_Gateway::process_payment()`); a deposit or balance goes with no `order_id`, carrying the WooCommerce order number as `reference_id` and in the `note`. The one Square order per catering order is pushed at Preparing for the full total, and `queue_catering_update()` keeps its paid / remaining metadata and pickup note current from the plugin ledger, which is the record of what was paid. The catering-only retry on `is_invalid_request()` was removed (the retry reuses the single-use card token); the original `is_order_rejection()` fallback stays for the linked full payment. `catering_payment_link` states why a payment was or was not linked; `catering_payment_result` logs the Square payment's `order_id` and status (answers whether Square makes its own order for a standalone payment); `link_fallback_paid` / `link_fallback_failed` log the second attempt. Square will not show the deposit or balance as payments against the order. Edits after approval do not update the Square ticket (open).
- **Logging.** `WQMS_Order_Sync::trace()` writes catering steps to the Logs tab and the WooCommerce file log (source `wqms-catering-sync`): `catering_preparing`, `push_enqueued`, `push_inline`, `push_job_started`, `push_sending` (location, merchant, metadata count), `sync_error_detail` (code, HTTP status, Square field errors), `context_*`, `catering_uncovered_transition` (a catering order reaching Preparing from a status that does not push), `catering_payment_link`, `catering_link_refused`. **Decision (2026-11-06): Option A.** The Square ticket stays Unpaid (no Partially paid status, no Paid line, no deposit discount); the pickup note and `wqms_*` metadata carry paid and due, and the ledger is the source of truth. A deposit discount was rejected: Square recalculates GST on the discounted amount, so tax and sales reports would not match WooCommerce. When the balance is paid online the note says PAID IN FULL but Square still shows Unpaid, so staff close the ticket by hand.
- Catering order screen (2026-11-06): three cards (Catering Details, Payments, Square Integration) drawn by `WQMS_Catering_Screen` (`includes/class-wqms-catering-screen.php`, `assets/css/admin-catering-screen.css`, `assets/js/admin-catering-screen.js`) as one meta box under the order details, catering orders only. Approve opens the existing store and deposit dialog; Cancel and Retry Sync submit footer forms through the button `form` attribute (forms cannot nest inside the order form). Record Payment is Ajax (`wqms_cat_record_payment`, same `WQMS_Catering_Admin::check_store_payment` and `record_payment` as the Update button) and reloads the page if the payment changed the order status. Retry Sync (`do=retry`) shows only when the sync state is failed or blocked. The deposit input shows only before approval and under the threshold. The old Square rows (`render_order_info`, `render_order_marker`) skip catering orders, and the top button bar no longer holds Approve, Cancel or Retry.
- **Debug log file (2026-11-04).** `includes/class-wqms-debug-log.php` writes `wqms-square-debug.log.php` in the plugin root (first line `<?php exit; ?>` so the browser shows nothing; open it in an editor; 2 MB cap, previous file kept as `wqms-square-debug.1.log.php`; off with `wqms_debug_log_enabled` false; never holds tokens, emails and phones are masked). Written by every step from approval to Square: `ADMIN_SAVE_FIELDS`, `ADMIN_FIELDS_SAVED`, `BUTTON_CLICKED/REFUSED`, `START_PAYMENT(_SKIPPED/_NOT_READY)`, `WAIVE`, `MANUAL_PENDING`, `STATUS_CHANGED` (with the WQMS method that caused it), `SNAPSHOT_AT_PREPARING` (settings, store connection state, hook registration, Action Scheduler and WP-Cron state), `ON_PREPARING_ENTERED/IGNORED`, `CONFIRM(_REFUSED)`, `PAY_AT_STORE_CLICKED/_LINK_INVALID`, plus everything `WQMS_Order_Sync::trace()` and `track()` record. Reading it: the first step that is missing, or that says why it stopped, is the cause.
- **Catering request limits (2026-11-04).** General Settings > "Catering order limits". `catering_test_mode` (yes/no) ignores every limit and shows an admin warning while on. `catering_max_per_visitor_hour` (default 5, the old "Too many requests" limit, by IP + browser; the `wqms_catering_rate_limit` filter still applies), `catering_max_per_customer_day` (by billing email, default 0) and `catering_max_per_day` (whole shop, default 0). 0 = no limit. The day runs from midnight in the site timezone. The two daily limits are counted from real orders (flag `_wqms_catering`, statuses pending, on-hold, processing, prepared, completed, refunded), so cancelling or failing an order frees its slot. Each refusal has its own customer message and a `CATERING_LIMIT_HIT` line in the debug log. Logic: `WQMS_Catering::limit_message()`.
- **Not built yet / open:** Square's order Origin ("Direct"), and showing the deposit or balance as payments on the Square order (Square refuses a part payment against an order; the only documented route is Square Invoices, which was evaluated and rejected). WooCommerce counts Preparing as paid, so its own paid date is set when the order is confirmed, even for Pay at Store.

## 36. Catering products kept off the public site

`WQMS_Catering_Visibility` keeps products in the catering category (and its sub-categories) away from the public. They are reachable only through the catering form.

- **Hidden from lists:** the shop page and other category pages and product search (`woocommerce_product_query`), the `[products]` shortcode (`woocommerce_shortcode_products_query`), the site search and feeds (`pre_get_posts`, main query only), related products, the XML sitemap, and public REST product routes (Store API behind product blocks, `/wp/v2/product`, `/wp/v2/search`; `rest_request_before_callbacks` plus `pre_get_posts` while such a request runs).
- **The catering category itself** is left out of every public category list: `get_terms_args` adds it (and its sub-categories) to `exclude` for `product_cat` queries, which covers the shop page's category tiles, category widgets and blocks, `[product_categories]`, dropdowns, the sitemap and the category REST routes (a category requested by ID answers 404). Queries that name exact terms (include, slug, name), the admin and editors are untouched. Navigation menu items pointing at the catering category or a catering product are dropped (`wp_nav_menu_objects`).
- **Direct URLs:** a catering product's page and the catering category page redirect visitors to the shop page. REST requests for a catering product by ID or slug answer 404. Users who can edit products (admins, shop managers) can still preview.
- **Cart:** catering products cannot be added to the normal cart (`woocommerce_add_to_cart_validation` for the form, AJAX and API handlers, and `woocommerce_add_to_cart_quantity` inside `WC_Cart::add_to_cart()`). The catering form does not use the cart.
- **Links:** `woocommerce_order_item_permalink` returns no link for a catering product on order pages and in emails.
- **Admin:** the Products list gets a "Catering (n)" view beside All | Published | Trash (`?wqms_catering_products=1`).
- **Not affected:** the catering form, `wc_get_products()`, the admin, orders, the authenticated WooCommerce API.
- **Off switch:** `add_filter( 'wqms_catering_hide_from_shop', '__return_false' )` turns off all public hiding. With no catering category it does nothing. The earlier public "View catering items only" link and `[wqms_catering_link]` shortcode were removed.
- The product ID lookup used by the search, feed and REST filters is cached per request and guarded against re-entry (it runs a query that fires the same hook).

## 37. Catering Min and Max quantity

`WQMS_Catering_Products` adds "Catering min quantity" and "Catering max quantity" to the General tab of the product screen, shown only for products in the catering category (they appear when the category is ticked). Stored as product meta `_wqms_catering_min_qty` and `_wqms_catering_max_qty`; empty means no limit. A product saved outside the catering category loses them. Normal shop products never get them.

- 0 still means "not ordering". On the form, + from 0 jumps to Min, - at Min goes back to 0, typing below Min settles to Min when the field is left, and Max is enforced while typing. Limits show beside the price ("Min 10 · Max 50").
- `WQMS_Catering::get_limits()` reads them; a Max below the Min is ignored (and warned about on the product screen). `find_problems()` is used by the live quote (`problems` in the response, blocks the review step) and by the submit handler, which refuses with a message naming the product and creates nothing. A browser-side bypass or a stale form cannot get an order past the limits.
- Limits are set on the product edit screen only (Quick Edit and the CSV importer do not know them).

## 26. Catering invoice PDF

- `includes/class-wqms-catering-invoice.php` builds the PDF with Dompdf and serves it through `admin-post.php?action=wqms_catering_invoice&order=ID&key=ORDER_KEY`.
- Dompdf 3.1.0 (LGPL) is bundled in `lib/dompdf/` (its own `vendor/`, loaded only when a PDF is made). No Composer needed on the server.
- Nothing is stored: the PDF is generated from the order each time, so payment status and the remaining balance are always current. Font cache goes to the system temp directory.
- Who may download: anyone holding the order's key (the link in the approval email; works for guests), or a logged-in user who can edit that order (admin, or the store owner of that store). Anything else gets one generic 404 message.
- Only approved catering orders have an invoice (`WQMS_Catering_Invoice::is_available()`).
- PDF layout: `templates/invoice/catering-invoice-pdf.php`. Email layout: `templates/emails/catering-invoice.php` (HTML) and `plain/catering-invoice.php`.
- Invoice number = the catering ID (falls back to `INV-<order number>`).
- `invoice_data()` gained `invoice_no`, `pdf_url`, `payment_status`, `payment_method` and per-item `unit_ex` / `line_ex` (ex GST). The existing `unit` / `line` keys are unchanged, so the store email and others are unaffected.
- Admin button: Catering Details box on the order screen.

## 27. In-Store Payment QR and marking the Square order paid

- `includes/class-wqms-catering-qr.php`: the "In-Store Payment QR" box on catering orders (admins and store owners who can edit the order). One QR only. It encodes `WQMS_Catering_Payment::pay_now_url()`, the order's own WooCommerce pay page (the same link as the Pay Now email button). The link has no amount: the pay page works it out when opened (`amount_due()`: the upfront payment while owed, then the remaining balance), so a QR can never charge a stale amount.
- States (`WQMS_Catering_QR::state()`): `due` (a positive amount is owed: QR + "Scan to pay upfront payment / remaining balance: $X"), `paid` ("Order is fully paid. No QR code needed."), `unavailable` ("No payment can be taken online yet": On Hold, cancelled, nothing owed online).
- The QR is drawn in the browser by the bundled MIT library `assets/js/vendor/qrcode.js` (qrcode-generator 1.4.4). The link goes to no outside service and is never logged. Refresh = AJAX (`wqms_instore_qr`, nonce per order, `edit_shop_order` check).
- No login is needed to pay a catering order from its link (QR, email Pay Now, Pay Remaining): `WQMS_Catering_Payment::filter_pay_for_order_cap()` grants WooCommerce's `pay_for_order` permission only while the visitor is on that catering order's own pay page with its correct key (also when logged in as someone else). A wrong or missing key, another order, or an ordinary order is unaffected. WooCommerce's pay-form submit already needs only the key and form token. The "verify your email" step on that same pay page (shown once an order is over 10 minutes old to a visitor WooCommerce cannot identify) is also skipped for a catering order's pay page with its correct key: `WQMS_Catering_Payment::filter_email_verification()` on `woocommerce_order_email_verification_required`, context `order-pay` only. Both filters share `is_keyed_pay_page()`. The thank-you page may still ask a logged-out customer to log in to see the details; the payment is unaffected.
- Square: `maybe_mark_catering_paid()` (class-wqms-order-sync.php) marks the order Paid once it is paid in full here. Mixed payments (deposit online + balance at the store): a discount "Upfront payment already received" + an EXTERNAL payment (AUD cash must be multiples of 5c, so it is not sent as CASH). All payments online (deposit + balance by link/QR): `mark_paid_all_online()` adds a 100% discount "Paid in full online (see Square payments)" and calls Square's pay-order with no payments. Either path undoes its discount and leaves an order note if Square refuses a step. Every step is written to `wqms-square-debug.log.php` as MARK_PAID.

## 28. Preparation time and the timer: removed

The estimated preparing time and the customer countdown were removed everywhere. Anything above that describes them (the `_wqms_prep_minutes` estimate, the `default_prep_minutes` setting, `prep_time_duration`, the Preparation Time cards) is history.

- **Admin:** no Preparation Time card on catering or normal orders, no "Order preparing time" settings card, no `default_prep_minutes` setting, no `admin-order-status.js`.
- **Square:** `prep_time_duration` is no longer sent, and a preparing time set in Square is no longer read back (`parse_duration_minutes()` is gone). Pickup orders are `schedule_type: ASAP` with the note and recipient only.
- **Customer:** no estimate on the order view, My Account orders list, "being processed" email or catering invoice (HTML, plain text, PDF). The invoice keeps "Your store will confirm your pickup time with you." The thank-you page (child theme) shows status text and the 4-step bar only; the delayed phases went with the timer.
- **Kept:** the Preparing / Prepared / Picked Up statuses, their emails, status sync both ways, and old `_wqms_prep_minutes` meta on existing orders (nothing reads it, no cleanup was run).

## 38. Catering prepay flow (in progress, started 2026-12-02)

A second catering journey, built in phases and **off by default**. Original journey: form -> On Hold -> admin assigns store and deposit -> invoice email -> customer pays. Prepay journey: the customer picks the pickup store on the form, pays the upfront amount straight away, and the order is managed from Square (no admin approval, no store assignment, nothing to do in WP admin). Everything is catering only; normal checkout and its Square sync are untouched.

- **Phase 0 (done): foundation.** `WQMS_Catering_Prepay` (`includes/class-wqms-catering-prepay.php`) holds the setting `catering_prepay_enabled` (General Settings > "Catering prepay flow", default no) and the order marker `_wqms_prepay`. `is_prepay_order()` goes by the marker, not the setting, so switching the setting off never changes an order already made. Orders made under the original journey keep the original journey. Built as a module inside this plugin, not a separate plugin (it can be moved out later: it only talks to the rest through the hooks below).
- **Phase 1 (done): the form's Pickup store field.** With the switch on, `[wqms_catering_form]` (printed by the child theme's "Manoush Enquiry Form" Elementor widget, which just runs the shortcode) gets a "Pickup store" field under the customer details: a hidden `store` input, the chosen store's name and address, and a Choose store / Change store button. **The store is chosen in the site's own store popup** (the first-visit "Where would you like to collect your order?" prompt rendered by `WQMS_Selector::render_modal()`, with its cards, opening hours and postcode search), reused through a new "catering mode" in `assets/js/store-selector.js`: `window.WQMSStoreChooser.open({ allowed, selected, title, intro, onSelect })`. In that mode only the `allowed` stores are listed (enabled and connected to Square, `WQMS_Catering_Prepay::eligible_stores()`, filter `wqms_catering_pickup_stores`), "I'll choose later" is hidden, closing is always allowed, the postcode search ignores stores that are not allowed, and **Continue hands the store to the form instead of switching the site's store**: no `wqms_select_store` request, no session change, no basket check and no reload, so nothing the customer typed is lost. The popup returns to normal when it closes, and normal use (landing prompt, cart/checkout "Change store") is unchanged. The customer's current site store, if it can take catering orders (or the only eligible store), starts chosen. The quote gains a `prepay` block (upfront = `WQMS_Catering::deposit_percent()` of the total, 25% by default, no $300 threshold; remaining; formatted) via the `wqms_catering_quote` filter. The review popup shows the pickup store, "Upfront payment now (25%)" and "Remaining, paid at pickup" and a prepay note; its button reads "Continue to payment". The server refuses a submission without a valid store (`wqms_no_store`), and `prepare_order()` puts the marker `_wqms_prepay=yes` and the chosen store in `_wqms_prepay_store` on the new order. The chosen store waits there until Phase 2 moves it. `wqms-catering.js` and `store-selector.js` are cache-busted by file time like the CSS. (An earlier version of this phase drew its own store cards and postcode box inside the form; that was replaced by the popup and its code removed, including the `wqms_catering_stores` AJAX action.)
- **Phase 2 (done): no admin approval.** `WQMS_Catering_Prepay::start_payment()` runs on `wqms_catering_request_created` at priority 5 (before the request emails at 10) for a prepay order: it sets `_wqms_store_id` from `_wqms_prepay_store`, locks `_wqms_catering_deposit` (= `upfront_amount()`), stamps `_wqms_catering_approved_at`, then `update_status('pending')`. The approved stamp is set first, so `WQMS_Catering_Admin::handle_manual_pending()` (the on-hold-to-pending hook) leaves it alone; `WQMS_Notifications` already skips the store alert for a catering order moving to pending. That state (Pending Payment, approved stamp, deposit) is exactly what `WQMS_Catering_Payment::amount_due()` needs, so the standard pay page charges the upfront amount with no other change. `wqms_catering_approved` is NOT fired and no invoice is sent (that is the approval journey); the action `wqms_catering_prepay_started` fires instead. The submit response gains `pay_url` (the order's pay page, `pay_now_url()`), and `wqms-catering.js` goes there ("Taking you to payment…") instead of showing the request-received screen. The acknowledgement and admin "new request" emails are skipped for a started prepay order (`wqms_catering_send_request_emails` filter); the admin email moves to after payment in Phase 4. **Fallback:** if the chosen store is missing or not connected, or there is no upfront amount, the order stays On Hold with a note, gets the usual acknowledgement and admin emails, and follows the approval journey (`is_started()` is false, no `pay_url`). A submission whose total gives no upfront amount is refused. **Pay at Store** is not offered for a prepay order (`render_choices()`), and an old or shared link is refused (`handle_pay_at_store()`): the upfront amount is always paid online. Verified on the local site with test orders (since deleted): switch on goes to Pending Payment with no emails; unstarted falls back with both emails; switch off is exactly the old journey.
- **Phase 3 (done): unpaid orders and the pay page.** Settings (General Settings > "Catering prepay flow"): `catering_prepay_reminder_minutes` (default 60) and `catering_prepay_cancel_minutes` (default 1440); 0 turns either off; filters `wqms_catering_prepay_reminder_minutes` / `wqms_catering_prepay_cancel_minutes` can override them. A WP-Cron event `wqms_prepay_sweep` runs every ten minutes (custom schedule `wqms_ten_minutes`; cleared on deactivation) and calls `WQMS_Catering_Prepay::process_unpaid()` on up to 50 Pending Payment prepay orders that have the started stamp. Age is counted from `_wqms_catering_approved_at`. **Cancel first:** at or past the cancel time the order is set to Cancelled (meta `_wqms_prepay_expired`, note "The upfront payment was not made within 1 day..."). **Otherwise remind once:** at or past the reminder time, and only while the reminder time is earlier than the cancel time, the new email `WQMS_Email_Catering_Prepay_Reminder` (on by default, editable under WooCommerce > Settings > Emails; templates `catering-prepay-reminder.php` HTML and plain) is sent with the pay link, the upfront amount, the pickup store and the cancel deadline (meta `_wqms_prepay_reminded` makes it once). An order with a completed or still-pending payment row is never touched; a failed or cancelled attempt does not count as a payment, so such an order still expires. Cancelling an unpaid order sends **no** "Order cancelled" email: WooCommerce's own admin email (which this plugin extends with the store's addresses) is switched off for orders carrying `_wqms_prepay_expired` (`woocommerce_email_enabled_cancelled_order`), because the store never knew about the order. The sweep runs whatever the switch says, so orders already started are always looked after. It only ever touches orders with the `_wqms_prepay` marker. **Retrying a declined card:** unchanged and verified by reading the gateway: a decline records nothing and leaves the order Pending Payment, so the same pay link works again. **WooCommerce's own unpaid-order cancel does not touch these orders:** it cancels only orders created via `checkout` or `store-api`, and these are `wqms-catering`. **Wording:** the pay-page notice (filter `wqms_catering_pay_notice`, added in `render_pay_notice()`) reads "Pay the upfront payment of $X to confirm your catering order. The remaining $Y is paid when you collect your order. Please pay by <date>, or the request will be cancelled." while the upfront payment is due (the later balance keeps the standard wording); the order page button reads "Pay upfront payment $X"; the child theme's pay button (`inc/checkout.php`) reads "Pay upfront $X" (and "Pay remaining $X" later). Not done in this phase: an email telling the customer their request was cancelled (Phase 4 can add it).
- **Phase 4, part 1 (done): the "order confirmed" email.** Found while testing Phase 3 on staging: after paying the upfront amount the customer reached the order-received page (status Preparing) but got **no email**. Cause: the original journey's customer email was the invoice sent at approval, WooCommerce's own "order received/processing" email is switched off for catering orders (`WQMS_Catering::filter_default_email`), and the prepay journey sends no invoice, so nothing was left to send. Fix: new email `WQMS_Email_Catering_Prepay_Confirmed` (id `wqms_catering_prepay_confirmed`, on by default, editable under WooCommerce > Settings > Emails; HTML `templates/emails/catering-prepay-confirmed.php` in the invoice's look, plain text alongside). It is sent **once** (meta `_wqms_prepay_confirmed_sent`) by `WQMS_Catering_Prepay::on_confirmed()` on `woocommerce_order_status_pending_to_processing` at priority 30 (after the Square push and store email at 20 and the balance email at 25), for prepay orders only, so it follows every route into Preparing and never delays the payment. Content: "Thank you. We have received your upfront payment of $X, so your catering order is confirmed"; an **Order status** box (the live status name, "Preparing", and "<store> is preparing your order. We will email you as soon as it is ready for pickup."); **What happens next** (store prepares and may contact them about pickup time; an email when ready; collect and pay the remaining $R at the store by card, cash or QR code, or pay it online first); buttons Track Order, "Pay remaining $R online" (the order's pay link, shown while a balance is owed) and the invoice PDF link; pickup store and billing details; the order summary with the upfront payment (date and method) and the remaining balance. The older "Pay Remaining" email (`WQMS_Email_Catering_Balance`, off by default) is no longer sent for a prepay order when the deposit is paid, because this email carries that link (`on_deposit_paid()`). The original approval journey sends no new email. Also fixed an existing bug: the debug line at the end of `WQMS_Catering_Payment::after_payment()` used undefined variables (`$method`, `$amount`, `$status`) and raised three PHP warnings on every catering payment.
- **Phase 4, part 2 (done): the "paid in full" email, and email/form spacing.** When the remaining balance is received the customer now gets `WQMS_Email_Catering_Prepay_Paid` (id `wqms_catering_prepay_paid`, on by default, editable under WooCommerce > Settings > Emails; HTML `templates/emails/catering-prepay-paid.php`, plain text alongside). It is sent **once** (meta `_wqms_prepay_paid_sent`) by `WQMS_Catering_Prepay::on_paid_in_full()` on the new additive action `wqms_catering_paid_in_full` (fired once from `WQMS_Catering_Payment::after_payment()` when the payments first cover the order total, after any counter hand-over so the status shown is the one the customer sees). It fires for a prepay order only and only when the payment that completed it was a *balance* payment, whoever took it (website pay link, staff recording cash/card at the store, Square). Content: "We have received your remaining payment of $R. Your total of $T has now been received in full"; **Payment status: Paid in full**; **Order status** (Preparing, Ready for pickup or Picked Up) with a sentence for that status; Track Order and Download receipt (PDF) buttons; pickup store and billing details; the order summary listing every payment (label, method, date, amount), Total Paid and Balance Due $0.00. The original approval journey sends nothing new. Also: email buttons now have proper padding and spacing (and the PDF link its own line), the confirmed email's upfront row reads "(received, online)" instead of nested brackets, and on the catering form the Pickup store block has space between its heading, hint and card (and below it), stacking the Change store button full width on phones.
- **Phase 6, first part (done): the store takes the balance and hands the order over in Square.** The store manages a prepay order in Square (In progress, Ready, Picked up) and takes the remaining balance at the counter by any means. When the order is next read from Square, `WQMS_Catering_Prepay::on_square_update()` (on the new additive action `wqms_square_order_before_apply`, fired at the start of `WQMS_Order_Sync::apply_square_order()`, before the status is applied) records the remaining balance as paid at the store only when Square shows the pickup fulfilment (or the order) **COMPLETED** (Picked Up). **Nothing before Picked Up records it** (fixed after a staging report: an order that was only Ready, or that already had a payment on its Square ticket, was recorded as paid in full too early); a payment the store has already taken on the ticket is read at Picked Up for its method and amount. The optional "settle when Ready" setting is the only other trigger, and it is off by default. It runs only for a prepay order in Preparing, Prepared or Picked Up that still owes a balance, so it never acts twice; a payment id already in the list is never added again. The balance is recorded as the website knows it (`WQMS_Catering_Payment::record_payment`, kind balance, method card/cash from the Square payment type, otherwise "other, at the store"); if the Square ticket was charged a different amount, a note says so. Because it runs **before** the status change, the order is already paid in full when it becomes Picked Up. The usual steps then follow by themselves: paid-in-full stamp and date paid, the Square ticket closed as paid if it is not yet (`maybe_mark_catering_paid()`; a ticket the store already paid is left alone), and the customer email. **One final email, only at pickup:** no "paid in full" email is sent from the Square path (`$handing_over` is always set while recording). The customer's final email is the Picked Up email (`customer-completed-order.php`, HTML and plain, now with a "Your catering order is paid in full" block listing each payment and the total paid for prepay orders), sent only when the status moves to Picked Up, which happens after the balance is recorded and the Square ticket is marked paid. If the store takes the payment in Square but has not yet marked the order Picked Up, the balance is recorded but the customer is told nothing yet. (The "paid in full" email of Phase 4 part 2 is still sent when the customer pays the balance themselves online.) A cancelled Square order, a ticket with only part paid, and an order that is only Reserved or Prepared change nothing here. The original approval journey and normal orders are untouched. **Not yet verified against live Square:** the local site has no usable Square credentials, so this was tested by handing `apply_square_order()` made-up Square orders (every case above); the Square side (closing the ticket as paid) is the existing, earlier-tested code. Square's documentation says a pickup cannot be set to COMPLETED until the order is paid (see the next paragraph for how that is handled).
- **Phase 4, part 3 (done): the remaining emails.** (1) **Admin email** `WQMS_Email_Catering_Prepay_Admin` (id `wqms_catering_prepay_admin`, recipient defaults to the site admin address and is editable under WooCommerce > Settings > Emails): sent once (meta `_wqms_prepay_admin_sent`) from `on_confirmed()` when the upfront payment confirms the order; information only ("nothing needs approving: the store manages it from Square") with the customer, store, items, total, upfront paid and remaining. It replaces the original "new catering request" email, which stays suppressed for prepay orders (it says the request is waiting for review) and is unchanged for the original journey. (2) **Ready for pickup email** (`customer-prepared-order.php`, HTML and plain): for a prepay order that still owes a balance the wording says to pay it at the counter (card, cash or QR code) or online now, with the existing remaining-balance table and Pay Remaining button; for one already paid in full it says "Your order is paid in full. There is nothing left to pay: just collect it." and shows no pay button. The original journey's wording is unchanged. (3) **Store email** (`catering-store.php`, HTML and plain): for a prepay order it adds "Manage this order in Square: set it to In progress, Ready and Picked up there, and take the remaining payment at the counter. The website follows automatically." (4) **Request cancelled email** `WQMS_Email_Catering_Prepay_Cancelled` (id `wqms_catering_prepay_cancelled`, on by default, editable): sent once (meta `_wqms_prepay_cancelled_sent`) to the customer when the unpaid-order check cancels a request (`process_unpaid()`), saying nothing was charged, how long the request waited, the items, store and total, and inviting a new request. It is sent only for a request cancelled by that check (it requires `_wqms_prepay_expired`), never for a person's cancellation; WooCommerce's own cancelled email stays off for these orders. (5) The Picked Up email was reviewed in Phase 6 (it carries the paid-in-full block for prepay orders). Note: the subject of WooCommerce's own completed-order email ("Your order from ... is on its way!") is a WooCommerce setting (WooCommerce > Settings > Emails > Completed order), not this plugin's; it reads oddly for a pickup order and can be edited there. Phase 4 is complete.
- **Marking the Square order paid from the website (prepay orders), and the "settle when Ready" fallback.** Square's docs (pay-for-orders, create-payment, update-orders, fulfillments): an outside (EXTERNAL or CASH) payment recorded against an order is settled with PayOrder (record it with `autocomplete` false so it is APPROVED, then PayOrder with its ID); the payment must equal the order total; PayOrder does not complete an order that has a fulfilment (the order stays OPEN until the store sets the pickup to COMPLETED); and **a pickup cannot be set to COMPLETED until the order is paid**. The original single call in `maybe_mark_catering_paid()` (an EXTERNAL payment with `autocomplete` true and no PayOrder) is not what the docs describe, and has not been verified against live Square from this site (no credentials locally). So for a **prepay order only** (`WQMS_Catering_Prepay::is_prepay_order()`), `maybe_mark_catering_paid()` now follows the documented order: EXTERNAL payment with `autocomplete` false, then `WQMS_Square_API::pay_order()` with that payment ID, then it re-reads the Square order and, if Square does not show it paid (payments present, nothing due), leaves an order note. If PayOrder is refused it first checks whether Square settled the order anyway; if not it cancels the approved payment (new `WQMS_Square_API::cancel_payment()`), removes the upfront-credit discount and leaves a note, so nothing is left half done. **Every other catering order keeps the original single call exactly as before.** Tested against a fake Square that follows the documented rules (`phase5-fake-square.php`): documented route works, a refused PayOrder is undone cleanly, the original journey makes the same single call as before. **Optional fallback setting** `catering_prepay_settle_at_ready` (WooCommerce > Settings > Payments > Square Multi-Store > General Settings, "Settle Square when the order is Ready", default off): for the case where Square will not let the store mark an unpaid order Picked Up. When on, `on_square_update()` also acts when Square shows the pickup PREPARED (Ready): the remaining balance is recorded here, the Square order is settled, and the store can then mark it Picked Up. The order is flagged `_wqms_prepay_settled_early`, so the Ready for pickup email still says "Please pay the remaining $X at the counter when you collect your order" instead of "paid in full"; the final Picked Up email says paid in full. Trade-off: Square shows the order Paid before the balance is collected, and the store must collect it at the counter and must not also ring it up in Square (the Square payment recorded here is a record, not a charge, so ringing it up again would count it twice in Square's reports). The website's thank-you and My Account pages still show the order as paid from Ready in this mode (Phase 8).
- **Phase 7 and Phase 8 decisions.** Phase 7 (cancellations, refunds, edge cases) is **not built, by decision**: Square handles cancellations and refunds. The plugin follows a cancellation made in Square (the order becomes Cancelled with a note that nothing was refunded), does not send a website cancellation to Square, and only notes refund events. Phase 8 (done, child theme only, see the child theme's theme-context.md): the thank-you page and My Account order view say "Upfront paid" with the balance due at pickup while a balance is owed (and "Paid in full" afterwards), and the status text names the upfront amount and the remaining amount. Not built, by decision: a Pay remaining online button on the thank-you page, and a balance line in the My Account orders list.
- **Catering admin screen for a prepay order (read-only).** For an order on the prepay journey the order screen's Catering Details card shows the store the customer chose ("Pickup Store", a read-only box, no dropdown), and has no Approve or Cancel button; the Payments card has no "Record a payment taken at the store" form. Everything else stays: Download Invoice, totals, upfront deposit, paid, remaining, payment history, the Square Integration card (with Retry Sync when a sync failed) and the In-Store Payment QR. It is enforced on the server too: `WQMS_Catering_Actions::buttons_for()` offers no approve or cancel for a prepay order, `WQMS_Catering_Screen::ajax_record()` and `WQMS_Catering_Admin::process_record_payment()` refuse to record by hand, and `save_fields()` never changes a prepay order's store. The original journey's screen (store dropdown, Approve, Cancel, Record Payment) is unchanged. The order status box in WooCommerce still lets an administrator change the status by hand.
- **Catering pickup date and time (every catering order).** `WQMS_Catering_Pickup` (`includes/class-wqms-catering-pickup.php`) adds a required "Pickup date and time" to the catering form (date input and a time list; the list is filled from the server by the admin-ajax action `wqms_catering_pickup_slots`, so the script never works out opening hours itself). Rules, each changeable with a filter: at least 24 hours' notice (`wqms_catering_pickup_notice_hours`), 30-minute times (`..._slot_minutes`), up to 90 days ahead (`..._max_days`), within the chosen store's opening hours in the store's timezone when a store is chosen (prepay journey) and an 08:00 to 18:00 window otherwise or when a store keeps no hours (`..._default_window`). It hooks the form with additive hooks (`wqms_catering_form_after_details`, `_script_data`, `_submit_checks`, `_order_prepare`) and only adds values: order meta `_wqms_pickup_at` (Unix time) and `_wqms_pickup_tz`; payments, totals and statuses are untouched, and an order without the meta behaves as before. The form shows it as ONE field that opens a themed calendar and a list of the times on the chosen day (the browser's own date-time popup is not used, because it cannot be styled or limited to opening hours); only times the server offers can be chosen, and the value is kept in a hidden field as `YYYY-MM-DDTHH:MM`. **All pickup times are Australian time:** the chosen store's timezone, else `Australia/Sydney` (`wqms_catering_pickup_default_timezone`), never the site's or the visitor's device timezone (the calendar's "today", the earliest day and the AEDT/AEST note all come from the server). Square gets the same instant as UTC. When the store changes the chosen time is checked against that store's hours and cleared, with a message, if it is no longer offered. It shows on the invoice PDF (a "Pickup store" row with the store name and address, and a "Pickup date & time" row (Australian time, no timezone label on the invoice); an order without a pickup keeps the old line), the prepay confirmed email, the admin and store emails, the original approval invoice email, the order screen (read-only "Pickup"), and, in the child theme, the first row of the thank-you and My Account order summary. **Square:** the main ticket's pickup is sent as `schedule_type` SCHEDULED, `pickup_at` (UTC, RFC 3339) and `prep_time_duration` PT24H (`..._prep_hours`), and the pickup note starts with "PICKUP <date and time> <AEDT/AEST>" (the timezone is written out because Square shows its own pickup field in the timezone of the screen looking at it, so a screen set to India time shows IST for the same moment; the note is always the store's clock time). If Square answers a scheduled pickup with a 400 that names the pickup, schedule or fulfilment, the order is sent once more as a normal (ASAP) pickup with a note on the order, so a pickup date can never stop an order reaching Square. The old part-payment ticket is never scheduled. **Reminder:** the email `WQMS_Email_Catering_Pickup_Reminder` (id `wqms_catering_pickup_reminder`, on by default, editable) is sent once, 12 hours before pickup, by a ten-minute WP-Cron job (`wqms_pickup_reminders`), only for orders in Preparing or Prepared that have a pickup time. Not verified against live Square: that the scheduled order shows in the store's Square app and moves through In progress, Ready and Picked up as before (Square says orders with a fulfilment show in its apps only once paid, and a scheduled order waits out its prep time before it is Active).
- **"Order received" until the store starts the order (customer-facing only).** After the upfront payment a prepay order is `processing` (Preparing) in WooCommerce, which keeps payments, the Square push and the emails exactly as before, but the customer is told "Order received" until Square's pickup state moves from New (PROPOSED) to In progress (RESERVED). `WQMS_Catering_Prepay::is_awaiting_store( $order )` is true for a prepay order that is `processing` while the stored Square pickup state (`_wqms_square_fulfillment_state`) is empty or PROPOSED; `customer_status_label()` gives the wording. Used by the confirmed and paid-in-full emails (status line and sentence), the child theme (`manoush_cat_awaiting_store()`: the Order Received page headline, subtitle and progress bar, the My Account order status, and the status sentence) and the admin Square card, which now has a "Square pickup status" row (New, In progress, Ready, Picked up). Once the store marks In progress the pull sync leaves the status `processing` and the wording becomes Preparing; Ready and Picked up work as before, and a store that goes straight from New to Ready skips Preparing. The original approval journey and normal orders are unchanged. No email is sent when the store starts preparing.
- **Status of the switch:** Phases 0-2 make the new journey work end to end in the sandbox (form, store, pay page, existing payment, Preparing, Square push). Do not switch it on for live customers before Phase 3 (abandoned orders) and Phase 4 (emails after payment).
- **New hooks (all no-ops until a later phase uses them):** `wqms_catering_form_after_details` (action, extra form fields), `wqms_catering_script_data` (filter, data for `wqms-catering.js`), `wqms_catering_submit_checks` (filter, return a `WP_Error` to refuse a submission), `wqms_catering_order_prepare` (action, before the order's first save), `wqms_catering_submit_response` (filter, what the form script receives), `wqms_catering_send_request_emails` and `wqms_catering_send_invoice` (filters, default true), `wqms_square_order_applied` (action, after a Square order's state is applied to a website order). Added in Phase 1: `wqms_catering_quote` (filter on the result of `WQMS_Catering::quote()`) and `wqms_catering_pickup_stores`. Added in Phase 2: `wqms_catering_prepay_started` (action). Added in Phase 3: `wqms_catering_pay_notice` (filter) and the two minutes filters above. Filter `wqms_catering_prepay_enabled` can force the switch.
- **Planned phases:** 1 form store choice and nearest-store lookup; 2 order creation without approval, redirect to the pay page; 3 pay page and unpaid-order reminder/cancel; 4 emails; 5 Square ticket created at the remaining amount (an "Upfront payment received" discount); 6 Square payments and status read back into WooCommerce; 7 cancellations, refunds, edge cases; 8 child-theme wording; 9 testing and rollout.
- **Open before phases 5 and 6:** where store staff view the unpaid Square ticket and whether they can take payment on it (Square staff say API orders may not show in POS until paid), and whether the lower GST on a discounted ticket is acceptable.
- **Minimum catering order: $300 (incl. GST).** `WQMS_Catering::MIN_ORDER_TOTAL` (300), read through `WQMS_Catering::min_order_total()` (filter `wqms_catering_min_order_total`; 0 removes the rule). `WQMS_Catering::quote()` now returns a `minimum` block (`amount`, `amount_fmt`, `short`, `short_fmt`, `met`) and, for a basket with items under the minimum, adds a message to `problems` ("The minimum catering order is $300.00 (including GST). Please add $X more to your order."). Because `problems` already blocks the review step in the browser and `handle_ajax_submit()` on the server, an order under $300 cannot be placed, in either journey. The form shows a note under the estimated total (`[data-minimum]`, an icon plus text plus a progress bar) **only while the basket is under the minimum**: calm (cream, "The minimum catering order is $300.00 (including GST).") while nothing is chosen, a red warning with a progress bar ("Add $X more to reach the $300.00 minimum catering order (including GST).") once items are in, and hidden once the total reaches $300. Clicking Review under the minimum (checked before the name, phone and pickup checks) does not repeat the message in the error box: the note shakes, scrolls into view and takes focus (`flashMinimum()`). The quote's `minimum` block also carries `percent` and `message`; the JS drops that message from the error box. The 25% upfront rule is unchanged (`deposit_percent()`); every catering order is now at least $300, so the upfront amount is always 25% of the total. An empty basket gets no minimum message (the "choose at least one item" check covers it). The original admin-assigned deposit below the threshold (`deposit_threshold()`) is left in place for older orders but is no longer reachable from the form.
- **"Today" pickup.** (A three-card form layout was tried and rolled back at the owner's request: the form keeps its original layout, with separate Pickup store and Pickup date and time headings.) The pickup calendar offers today (no 24-hour notice) while the store still has opening time left (`WQMS_Catering_Pickup::today_available()`); choosing it needs no time. The hidden value is then just `YYYY-MM-DD` (10 characters) and the form posts `pickup_date` with an empty `pickup_time`. `read_posted()` returns a third item, the day, and only accepts a time-less date when it is today in the store timezone and the store is still open. The order stores `_wqms_pickup_day` (`META_DAY`) and no `_wqms_pickup_at`; `WQMS_Catering_Pickup::get_day()` reads it and `label()` gives "Friday, 4 December 2026 (as soon as possible)" for the invoice, emails, order screens and the theme. With no timestamp, Square gets an ASAP pickup with the label in its note (no scheduled time) and no pickup reminder is sent. Any other day still needs a time at least 24 hours ahead. `ajax_slots()` also returns `today_ok` and `day_only`. A note (`[data-pickup-note]`) under the field explains a today pickup. The minimum-order note is orange (`#ca711e`, text a darker shade for contrast).
- **Compact pickup row, optional pickup, one-line minimum note.** The pickup store and the pickup date/time sit side by side (`WQMS_Catering_Pickup::open_row()` / `close_row()` on `wqms_catering_form_after_details` at priorities 5 and 30), in the same two columns as the details above, with small labels instead of big headings (stacks under 700px). The pickup date and time is **optional**: with nothing chosen `read_posted()` returns no error and no pickup is saved, so the order behaves as one made before the field existed (Square ASAP, no reminder, the invoice says the store will confirm the time); a date without a time (other than today), or a time without a date, is still refused. The "All times are Australian time" text is gone from the form (the business and Square are both Australian), and the today note is just "Your order will be ready as soon as possible, and the store will confirm the time with you." The minimum-order note is one line ("Add $X more to reach the $300.00 minimum" plus "(incl. GST)", which is hidden under 480px); the longer sentence is kept only for the server refusal.
- **Pickup store design.** The label "Pickup store *", then one white card with a thin border (`--wqms-line`), rounded corners, the store name in bold, the address on one line cut with an ellipsis (full address in the tooltip) and a chevron on the right (`.wqms-catering__store-summary`, a `div role="button"` that is itself the `[data-store-choose]` control). There is no separate button: clicking the card, or Enter / Space on it, opens the site's store chooser. With no store chosen the card shows "Choose a pickup store" (`.is-empty`). The card and the date field sit in one two-column row (`.wqms-catering__pickup-grid`, opened and closed by `WQMS_Catering_Pickup::open_row()` / `close_row()`). The helper `WQMS_Catering_Prepay::chosen_store_id()` picks the store that starts chosen. The form CSS (`assets/css/wqms-catering.css`) was tidied: each rule for the store card, the pickup row, the date field helpers and the minimum note now exists once, with no override copies.
- **Date field, item list and speed.** The date field is labelled "Schedule your catering order (optional)" and starts on today (no time) while the store is open: the page fills it from `data-today-ok` straight away, then the store's own answer (`ajax_slots()`: `today_ok`, `day_only`) confirms or clears it. The calendar has a Today button (`[data-pickup-today]`) and today can always be clicked; when the store has no opening time left today (store hours in Australian time, so a 11:20 pm visit is closed) the times panel says "The store is closed for the rest of today. Please choose another day." and nothing is chosen. The help line under the field is gone. In the item list, products with a minimum of 12 show a "Dozen" badge after the title (`wqms-catering__badge`), a chosen item is outlined, and a Remove link (`[data-remove]`) puts it back to 0. **Speed:** the page now totals the basket itself from each item's unit price (`data-unit-inc`, long precision; `estimate()` in the form script, checked equal to the server price for 130 baskets), so the total and the minimum note change at once; the server's quote (`wqms_catering_quote`) is fetched quietly 700 ms after the last change (an older answer is dropped by bumping `seq`) and on Review, and remains the price the order is made at. The script data now carries `minOrder` and `money` (symbol, decimals, separators, format). The Pickup store label is a real `<label>` so it is styled like the other labels.
- **Pickup date and Test mode.** The plugin's Test mode setting ("keep all stores open", `WQMS_Test_Mode::is_on()`) now also drives the pickup date. While it is on, `WQMS_Catering_Pickup::periods()` treats every store as open all day on every day (00:00 to 24:00, so Today is always offered and every 30-minute slot is listed) and `slots_for_date()` drops the 24-hour notice, so a tester can book tomorrow at any hour of the evening too. Switch it off and the live rules apply again with no other change: the store's own opening hours (Australian time), Today only while the store still has opening time left, and other days at least 24 hours ahead. Note for live mode: late in the evening the 24-hour notice pushes the earliest time past closing, so the next day can have no valid time (at 11:44 pm on a Friday, Saturday has none because Saturday 11:44 pm is after closing) and the first bookable day is the one after.
- **Review popup design.** The "Review Your Catering Order" popup is laid out as designed: a wide dialog (max 1100px) with the title and sub line, two cards, the notice and the two buttons. **Your Details** (label and value rows with dividers, Edit link) and **Catering Items** (table with Item, Price, Quantity, Total, then Subtotal, GST, the Estimated Total as a green band across the card, Upfront payment now and Remaining) sit side by side from 1024px (`.wqms-catering__review`); from 768 to 1023px the two sections stack; below 768px they are single-column compact cards (no price column or table header, smaller type, the two buttons side by side). The notice has an icon (`.wqms-catering__notice` holds an svg and the `[data-deposit]` text). The product cell is a small wrapper (`.wqms-catering__product`, image and name) so the table stays a real table. Only markup and styles changed: the review data, the quote and the submit flow are untouched. The popup CSS (modal block in `assets/css/wqms-catering.css`) was rewritten in place, with no override copies.
- **Review popup fit.** On desktop the dialog is wider (max 1240px) and tighter (smaller row, thumbnail and total-band spacing; a further tightening under 920px of window height), so it needs about 745px of height and shows whole, without scrolling, in a window taller than that (it scrolls inside the dialog in a shorter one). On phones the footer buttons never wrap their text: the two share one row from 360 to 480px (13px type under 481px), and the footer wraps to two rows (one line each) only on a 320px screen.
- **Item list design.** A redesign of the "Select Catering Items" cards (bigger titles, a pill stepper, a larger total card) was tried and rolled back at the owner's request: the item list keeps its earlier look (56px photo, 74px cards, 16px bold-ish titles, the square stepper). The Dozen badge, the Remove link and the selected-item outline from earlier stay.
- **Quantity stepper.** A small cream pill, 80 x 28px (rounded 8px, 1px olive outline, thin olive dividers) with a bold olive-dark minus and plus and the number at 13px bold. The site theme styles every number field (`panpie/assets/css/default.css`) and the child theme forces a 44px minimum height on `.wqms-catering__step` and `.wqms-catering__form input[type="number"]` (`panpie-child/custom-design.css`, for tap targets), which had drawn a white rounded box around the number. The stepper rules in `assets/css/wqms-catering.css` therefore use `!important` for the sizes and the field reset, so the pill stays small whatever the theme says (the theme files are untouched). To keep it easy to tap, each button has an invisible `::after` layer (44px tall, 32px wide) as the touch area. The same size is used on phones.
- **Square receipt on catering orders.** A normal order shows Square's "Receipt" line because, with "Link Square order to payment" on, the website makes the Square order first and pays against it, so the order and its payment are one record. A catering upfront payment is smaller than the order total and Square refuses a part payment against an order (ORDER_TOTAL_MISMATCH), so it is a standalone Square payment and the catering ticket has no payment of its own, hence no Receipt line (the earlier fix of a small Square order per payment was switched off because it left two Square orders per catering order). Now the receipt Square makes for each website card payment (`receipt_number`, `receipt_url` in the CreatePayment answer) is kept on the payment row (`receipt`, `receipt_url`, passed as the new 7th argument of `WQMS_Catering_Payment::record_payment()`), written into the WooCommerce order note for that payment ("Square receipt: wHEa (link)"), put in the Square ticket's pickup note ("SQUARE RECEIPT wHEa." or "SQUARE RECEIPTS a, b." after the paid line, refreshed whenever the figures update) and shown with a link in the admin payment history. `WQMS_Catering_Payment::receipt_numbers()` lists them. Store and admin only: the customer emails are unchanged. Limits: payments made before this change have no stored receipt (not back-filled); a balance the store takes at the counter has its receipt in Square only; the Square "Receipt" row itself cannot be created on a catering ticket without changing how payments are made (options were an extra Square order per payment, or recording a payment against the ticket when it is closed).
- **A Square receipt for every online catering payment (receipt orders).** Decided with the owner: each website payment of a catering order (the upfront payment, and the balance paid from the email link or the pay page) gets a **new** receipt in Square; a receipt is never updated. This is done with a small Square order made for each payment and paid against (`WQMS_Order_Sync::create_payment_order()`, which already existed and was switched off in the "single Square order per catering order" change). It is now **on by default**: setting "Receipt for each catering payment" (`catering_payment_receipts`, default yes, in the Square order sync card; helper `WQMS_Order_Sync::catering_receipts_enabled()`; it also needs "Link Square order to payment"), and the gateway filter `wqms_catering_payment_creates_order` now defaults to true. The receipt order (`build_payment_order_payload()`) has one line named for the catering order and the payment: "Catering order #8131: upfront payment (25% of the order)", "balance payment" or "balance payment, paid in full" (ticket names "[CATERING] #8131 UPFRONT", "BALANCE" or "PAID IN FULL"), the line is the payment amount with the order's GST as an **INCLUSIVE** order tax at the order's own rate and label (so Square's total stays exactly the payment and the receipt shows the GST included; `inclusive_taxes()`), a note with the order total (includes GST), what is paid so far, what remains, the customer and the items, and the customer's name, phone and email as a pickup that is moved to Picked Up at once (`complete_payment_order()`), so it never joins the store's queue. The catering ticket (one per order, full total) is unchanged and still closed as paid at pickup. If Square refuses the receipt order, or the setting is off, the payment is made on its own as before (a trace line says so) and no receipt order exists. The earlier note that lists the receipt numbers in the catering ticket's pickup note and the order notes stays (the number comes from the payment's `receipt_number`). Trade-off accepted: two or three Square orders per catering order (the ticket, the upfront receipt order, the balance receipt order).
- **Receipt orders switched OFF again (2026-12-08, owner report).** After the receipt-order change of 2026-12-05 a catering order paid upfront showed in the Square app as an already **Completed, paid** order (the small receipt order made for the payment and closed by `complete_payment_order()`), so it looked like a normal order and the real catering ticket sat beside it. The catering flow must be as it was on 2026-12-07: ONE Square ticket per catering order (full total, open, unpaid until the store hands the order over) and the upfront payment a **standalone** Square payment. `WQMS_Order_Sync::catering_receipts_enabled()` is now `is_link_enabled()` AND the filter `wqms_catering_receipts_enabled` (default **false**); the setting `catering_payment_receipts` and its settings-screen row were removed (a value already saved is ignored). The receipt number Square returns for each payment is still saved on the payment row and shown in the ticket name, pickup note, order notes and payment history (that needs no second Square order). `create_payment_order()`, `build_payment_order_payload()`, `complete_payment_order()` and unit tests T18 to T20 stay for later; the tests switch the filter on.
- **Receipt number on the catering ticket (feasibility).** Square's own "Receipt" line cannot be written to the catering ticket: `receipt_number` and `receipt_url` are read-only fields of a Square payment, filled only when the payment is COMPLETED; the order's Receipt row only comes from a payment made against that order; the upfront payment is smaller than the whole-order ticket, so it cannot be made against it; and the workaround of making the ticket equal to the upfront amount, paying it, then restoring the lines is blocked because Square does not allow changing line items on an order with finalized tenders. What is done instead, so the store can match the customer's receipt to the ticket and take the balance: the receipt number of the upfront payment is in the **ticket name** ("[CATERING] #8131 RCPT au7t", `WQMS_Order_Sync::catering_ticket_name()`, at most 30 characters, a shorter "CAT TEST #8131 RCPT au7t" label when needed, set when the ticket is made and refreshed with each update), in the ticket's pickup note ("SQUARE RECEIPT au7t"), in the WooCommerce order notes and the admin payment history, and as the real Receipt line of the receipt order made for each payment.
- **Opening hours from Square, ordering cut-off (hours project).** Square is the only source of a connected store's opening hours: there is no Manual option and no editable hours table (the owner asked for these to go). Stores connected to Square follow their Square location; a store that has not been synced yet keeps whatever hours it already had until its first sync.
  - **Data (store record):** `hours_synced_at`, `hours_sync_error`, `timezone_from_square`. Narrow setters in `WQMS_Store`: `apply_synced_hours()`, `record_hours_sync_error()`. (Closures set on the website are a separate field, `closures` -- see "Store closures" under Opening hours. The older `closure` / `closed_dates` keys are not used; copies still saved on old store records are inert.) `WQMS_Store::hours_locked()` is true once a store has had its first sync; from then on `save_store()` and `set_store_hours()` refuse form input for hours, and a timezone that came from Square is also never written from a form (the admin save drops hours and that timezone from the payload). A closing time may be `24:00` (midnight). A location timezone of UTC is ignored (`is_square_timezone_usable()`: Square gives UTC when none was set, as the sandbox always does), so the store keeps its own timezone.
  - **Sync (`WQMS_Hours_Sync`):** `GET /v2/locations/{id}` (MERCHANT_PROFILE_READ, already requested). `parse_location()` turns `business_hours.periods[]` (MON..SUN, "HH:MM" or "HH:MM:SS") into the plugin's hours: end "00:00" becomes 24:00, equal start and end is a whole day, an overnight period is split across two days, overlapping periods are joined, bad ones skipped. `sync_store()` keeps the old hours and records `hours_sync_error` when Square cannot be read, sends no hours, or the location is INACTIVE (a store with no hours counts as always open, so hours are never wiped). Refresh: on connect (`wqms_location_assigned`), the `location.created/updated` webhook (re-reads the location: the notice carries no hours), a visit to the front end (`maybe_refresh_on_visit()` on the `wp` hook, before the page is built, so the page the visitor gets already has the new hours: throttled to one check every 10 s by the `wqms_hours_visit_gate` transient; `refresh_if_due()` re-reads any connected store whose hours are more than `MAX_AGE` = 30 s old, with a 4 s Square timeout (`VISIT_TIMEOUT`); a store marks itself as tried first so concurrent visitors do not both ask Square, and after a failed read it is left alone for `RETRY_AFTER_FAILURE` = 5 min; `is_due()` is the one rule), the admin and store-owner hours screen (`render_status_box()` calls `refresh_if_due()` on load, not in AJAX), the cron `wqms_hours_sync` every five minutes (`wqms_five_minutes`, a backup for a site nobody visits), and "Sync now" (optional: it only forces a check at once). `apply_synced_hours()` fires `wqms_store_saved` only when the hours, the timezone or the first-sync state really changed, since most reads find nothing new. `location_id_from_event()` reads the location from `location_id`, `data.id` or `data.object.location.id`. A change made in Square therefore reaches the website by the webhook within seconds, or at the next page load after at most about 30 seconds; an already-open page shows it when it is reloaded. Square holds only the weekly hours, so holiday or one-off closures still use Store closures. Limit: a full-page cache in front of PHP would serve pages without running this hook.
  - **Admin (`WQMS_Hours_Admin`, `assets/js/admin-hours.js`):** a store's Opening hours section (admin card and the store owner screen) shows the week as a read-only list written the way Square writes it ("7:00 AM–12:00 PM"), when it was last copied, "Sync now" and "Preview Square hours" (administrator; the preview lists the hours only, no JSON or technical detail). By AJAX (`wqms_hours_sync_now`, `wqms_hours_preview`, nonce `wqms_hours_admin`). The webhook subscription must include `location.updated` in the Square developer dashboard.
  - **Rules (`WQMS_Hours`):** `is_open()` is the ordering gate and is also false inside the cut-off (setting `ordering_cutoff_minutes`, default 15, 0 to 180; `get_cutoff_minutes()`); `is_in_hours()` ignores the cut-off. The status label reads "Open until 5:00 pm · last online orders 4:45 pm", "Online ordering has closed for now" or "Closed — opens at 7:00 am". Test mode and the `wqms_store_is_open` filter still have the last word. Catering pickup keeps the closing time (no cut-off); pickup times follow the store's hours, and all hours are ignored in Test mode.
  - **Square limits:** only the regular weekly business hours of the location are in the API (no public-holiday or special hours, no Square Online pickup or delivery hours, no "paused" state), so a holiday or a sudden closure is set on the website instead (Store closures, which sit on top of the Square hours and are never overwritten by the sync).

## 39. Square accounts: one business, one application (phases 1 and 2, 2026-12-07)

Before this the whole site had one Square application (app ID, secret, webhook key) per environment. A client with several Square businesses needs one application per business, so credentials now belong to a **Square account** and a store belongs to an account.

- `includes/class-wqms-account.php` (`WQMS_Account`): the registry (option `wqms_accounts`, not autoloaded) and the lookup. `WQMS_Account::for_store( $store, $env )` returns `account_id`, `name`, `app_id`, `app_secret`, `webhook_key` (decrypted: never log or send to a browser). `save_account`, `delete_account`, `set_store_account`, `has_credentials`, `any_app_id`, `find_by_app_id`, `get_stores_for_account`.
- There is **no built-in or default account** (removed 2026-12-07). Every account is the same kind of record in `wqms_accounts`, with its credentials stored per environment (secret and webhook key encrypted). A store with no account (or one that no longer exists) has `get_store_account_id()` of an empty string, `for_store()` returns empty credentials, and Connect, the checkout card form and the health panel say plainly that no account is chosen. See "Default account removed" below.
- Any other account stores its own credentials per environment; the secret and webhook key are encrypted with `WQMS::encrypt()`. An application ID can belong to only one account per environment. An account cannot be deleted while stores use it, and a store cannot be moved to another account while it holds tokens (a token only works with the application that issued it): disconnect, move, connect.
- A store connection records `app_id`, the application that issued its tokens. Empty means unknown (connections made before accounts): those behave as before, and the field is filled in by the next successful renewal. `WQMS_OAuth::token_matches_application()` is false only when both are known and differ; then renewal is skipped with the plain message "made with a different Square application, reconnect the store" instead of a doomed call to Square, the store keeps its tokens and status, and a still-valid token keeps working until it expires.
- Wired through the store's account: the authorize URL (`client_id`), the OAuth state (records the account; the callback refuses a store moved meanwhile), code exchange, token renewal, revoke on disconnect, and the checkout card form's `appId` and the gateway's availability checks. `WQMS_Square_API::oauth_token/exchange_code/refresh_token/revoke_token` take optional credentials; with none they use the site-wide ones as before.
- **Phase 4, the screens (2026-12-07).** `includes/class-wqms-accounts-admin.php` (`WQMS_Accounts_Admin`), `assets/js/admin-accounts.js`, styles at the end of `admin-settings.css`.
  - A **Square Accounts** tab right after General Settings: a card per account (status for the active mode, application ID, its stores, sandbox and production credential state, webhook key saved or not, when a genuine webhook last arrived, stores connected), an Add card, and an inline editor (name; Sandbox/Production toggle; application ID, secret, webhook key) beside a panel of what to set in Square (redirect URL, webhook URL with Copy, the events to subscribe to, the requested permissions).
  - The settings page is one WooCommerce form with one Save, so nothing here posts with it: editor fields have no `name` (and carry `wc-settings-prevent-change-event`, so WooCommerce does not warn about unsaved changes), and everything goes by AJAX (`wqms_account_save`, `_delete`, `_check`, `wqms_store_account`) with the nonce `wqms_accounts_admin` and the `manage_woocommerce` capability. Saved secrets are never written back into the page: the field shows "Saved. Leave blank to keep it." and a blank submit keeps them. Enter in an editor field saves the account instead of submitting the WooCommerce form.
  - **Check setup** reports only what can be known: credentials complete, whether the application ID looks like it belongs to the mode (Sandbox IDs begin `sandbox-`; a hint, never a refusal), webhook key saved, last webhook, and for each connected store what Square says about its token (permissions granted and missing, or the HTTP status and code it refused with, or a token issued by another application). Square documents no way to test an application ID and secret on their own (its docs do not say how the token endpoint answers a wrong secret), so a store's live connection is the proof and nothing is guessed.
  - Each store card has a **Square account** chooser (saved at once, refused while the store holds tokens). The old read-only line is now labelled **Connected seller**. A store whose account has no credentials for the mode is warned on its card.
  - **Webhooks use one URL for every account.** `verify_signature()` accepts a notification signed with any account's key for the active mode (`WQMS_Account::webhook_keys()`), and records which account it was (`note_webhook()`, a transient written at most once a minute). This replaced the per-account URL idea: each Square application subscribes to the same URL and signs with its own key. `WQMS_Webhooks::get_events()` lists the events to subscribe to (keep in step with `handle_webhook()`).
  - The standing configuration warnings (no application, no webhook key) now ask whether any account satisfies them.
- **Phase 6, connection health (2026-12-07).** `includes/class-wqms-health.php` (`WQMS_Health`), styles at the end of `admin-settings.css`, handler in `admin-accounts.js`.
  - `WQMS_Health::get_report( $store, $live )` builds a report for the active mode: rows for the Square application of the store's account, the connection state, the token (and whether it was issued by the application the account uses now), permissions, the Square location, opening hours, the account's last webhook, and a shared-location warning; plus a level (ok / warn / bad), a headline, and "what to do first" (the first bad row, else the first warning). `render_panel()` draws it inside each store card's Square section.
  - Most rows come from what is stored, so the panel is drawn on every page load **without calling Square**. Permissions and location need Square, so they run only from the **Check connection** button (AJAX `wqms_store_health`, same nonce and capability as the accounts screen). A live check deletes the 10-minute permissions cache first, so it is never answered from it.
  - Square's own refusal is shown, not the generic "Square rejected the request": the location row reuses `WQMS_Hours_Sync::fetch_location()`, which already turns a refusal into HTTP status, Square's code and what to do (reconnect, choose the location again, wait).
  - Read-only: it changes no connection, token or store.
  - The stores tab itself already asked Square for the location list when a connected store's location chooser had no cached list; that is older behaviour and is not part of the panel.
  - Rollout, a staging checklist and a message-to-action table are in `docs/SQUARE-ACCOUNTS-ROLLOUT.md`.
- **Layout follows the mockups in `docs/mockups/` (2026-12-07).** `square-accounts-mockup-all.png` is the reference.
  - Accounts tab: intro line, summary row ("N Square accounts · Site mode" and the Add button), a two-column grid of cards (name and status pill, shortened App ID, store chips, Production credentials / Sandbox credentials / Webhook / Stores rows with pills, then Edit, Health check, Copy URLs; an unfinished account gets a primary Finish setup), and a dashed Add card that is itself the button (keyboard works).
  - Add / Edit opens as its own view (the rest of the list steps aside, class `is-editing-any`): the form card (name, a joined Sandbox | Production control, application ID, secret, webhook key, Save account, Cancel, Delete account) beside the "Set these in Square" card (numbered steps: redirect URL, webhook URL with Copy, events with ticks; permissions grouped by purpose by `get_scope_groups()`, with any ungrouped permission shown under "Other permissions"). The mockup's "Test credentials" button is **Health check** on the card, and its note that new features appear automatically is worded for what exists: a store missing a permission shows it in its Connection health panel.
  - Store card, Square section: a three-step strip (Square account, Connect, Location; the first step not done is highlighted) over the form on the left and the Connection health panel on the right (stacked below 1100px).
  - **Admin assets are versioned by file time** (`WQMS_Admin::asset_version()`), not the plugin version. Before, a deploy that kept `WQMS_VERSION` was served from the browser's or host's cache, which showed new markup with old styles (the account cards appeared unstyled on staging). If it ever looks unstyled after a deploy, that is the first thing to check.
- **Default account removed (2026-12-07).**
  - Before this, credentials lived in two places: the gateway settings (the "default" application, used by every store with no account) and the accounts. Now they live only in accounts.
  - **One-time conversion** (`WQMS_Account::maybe_migrate()` on `init` priority 4, recorded in the autoloaded option `wqms_accounts_migrated`): the application ID, secret and webhook key for each environment that were in the gateway settings (or given as `WQMS_*_APP_ID`, `_APP_SECRET`, `_WEBHOOK_SIGNATURE_KEY` constants in wp-config.php, encrypted on the way in, or the single pre-1.4 `webhook_signature_key`) become an ordinary account. It is named as the old built-in account had been renamed, else "Demo developer account". Ciphertext stored in the settings is copied as it is, so the conversion needs no key. Every store with no account is given it. If an account with the same application ID already exists it is used instead of adding a twin. Nothing is deleted: the old settings stay in the database, unused, so an older plugin version still finds them (a later cleanup can remove them).
  - The application and webhook fields and the old status panel are no longer part of the gateway settings form (`init_form_fields()`). WooCommerce only rewrites the fields a form lists, so saving the form leaves the old values alone. `WQMS::get_app_id()`, `get_app_secret()`, `get_webhook_signature_key()` and `has_app_credentials()` were removed; `WQMS_Square_API::oauth_token()` and `revoke_token()` send nothing without an account's credentials.
  - General Settings keeps the Environment (Sandbox or Production, a site mode), and has a short card pointing to Square Accounts. The "Sandbox and Production" table counts accounts with credentials per environment.
  - A new store is given the only account when there is exactly one; with several, or none, you choose. The store chooser starts on "Choose a Square account", and a connected store still cannot be moved without disconnecting.
  - **Name suggestion:** `WQMS_Account::suggested_name()` returns the business name Square gave for the sellers connected through an account, when there is exactly one such name and it differs from the account's. The card then offers "Use this name" (`wqms_account_rename`, which sends only the name). An account serving several sellers (a demo application with several test sellers) gets no suggestion. Keys and secrets cannot give the name: they identify the application only, and the business is known only after a seller authorises.
- **Tailwind admin UI (2026-12-07).** Every tab of the settings page (General Settings, Square Accounts, Pickup Stores, Price Index, Postcode & Store Locator, Notifications, Customer Consent, Shortcodes, Advanced, Logs) is styled with Tailwind; the store owner's "My Store" screen keeps the older CSS (`.wqms-card`, `.wqms-card__body`, the section and opening-hours rules in `admin-settings.css`).
  - **How Tailwind is delivered (changed 2026-12-07: no build step, no Node).** The utility classes are written in the browser by Tailwind's Play CDN script, pinned to 3.4.17 (`WQMS_Admin::TAILWIND_SCRIPT`, overridable with the `wqms_tailwind_script_url` filter, for example to serve a copy from this site). It is loaded **only on this plugin's settings screen**, by `assets/js/admin-ui-tailwind.js` (enqueued from `WQMS_Admin::enqueue_tailwind()`), which holds the Tailwind settings: prefix `tw-`, preflight (the reset) off, every utility scoped under `.wqms-ui` (the wrapper `render_settings_page()` puts on the page), and the brand/ink colours and shadows. The hand-written rules (form-table skin, tables, status boxes, editing visibility, logs, `.wqms-tw` base) are plain CSS in `assets/css/admin-ui.css`; edit and reload, nothing to build. `package.json`, `tailwind.config.js`, `assets/src/` and `node_modules` were removed.
  - **Three things that must stay as they are.** (1) The settings must be set on `window.tailwind.config` **after** Tailwind's script has run (the loader does it in the script's `load` handler): set earlier they are ignored and Tailwind applies its reset to the whole of wp-admin. (2) The script is added by the loader as an **async** script, not printed by WordPress: a printed tag, even deferred, holds back "DOM ready", which the tabs, the editors and jQuery wait for, so a slow or blocked CDN would freeze the page. (3) `data-tw-pending` on the wrapper keeps the page invisible until a Tailwind utility is really applied (so it never flashes unstyled); `admin-ui.css` reveals it by itself after 3 seconds even if no script runs.
  - **If the CDN cannot be reached** (blocked network, firewall, ad blocker, outage): after about 2.4 seconds the page is shown anyway with a notice, the screen looks plain but every button and field works (`data-tw-failed` keeps the icons icon-sized). If the script arrives later it styles the page and the notice goes. Tailwind's CDN sends no CORS header, so a Subresource Integrity hash cannot be used; the version pin is the only protection. The script runs in wp-admin, so for stricter hosting serve a copy through the filter.
  - **Checked 2026-12-07 against the previous built CSS:** 17 screens (every tab, both editors, Add forms, Production variants), about 4,100 elements each: no size or position changed; the only difference is the neutral status pill's ring colour, 1/255. The in-page self-test passes 23/23, also with the CDN blocked.
  - Shared class strings, status pills and icons are in `WQMS_UI` (`includes/class-wqms-ui.php`). Classes are still written out in full, which keeps them searchable (the CDN would also pick up a class built at run time).
  - **Accounts screen.** List of cards plus a heading, a status strip and an Add card; the editor replaces the list while open (`is-editing-any` on `[data-wqms-accounts]`, rules in `admin-ui.css`: `[data-wqms-list-only]` and `[data-wqms-card-only]` are hidden while editing). A **Back to Square accounts** button (`data-wqms-account-back`) asks first if something was typed (`data-dirty`); Cancel does not. The browser's Back button closes the editor too (`history.pushState`, no hash, so the tab logic in `admin-settings.js` is untouched). The old `.wqms-account*` classes are gone (`data-wqms-account-new` and `data-wqms-account-square` replace `.wqms-account--new` and `.wqms-account__square`); `.wqms-account__results`, `__mark` and `__warn` are still used by the Check setup output, the health panel and the store card.
  - **Pickup Stores screen.** `WQMS_Admin::render_stores_panel()` draws a status strip and a grid of summary cards (`render_store_summary()`: photo, name, ID, place, hours, account, Connect/Edit). `render_store_editor()` holds everything that used to be in the accordion body: the editors are hidden, never removed, so every store's fields still post with the one Save. `assets/js/admin-stores-view.js` shows the grid or one editor (`data-wqms-store-edit`, `-add`, `-back`; `#wqms-store-<id>` links from Connect and Test connection open that editor; the browser Back button closes it). What was typed stays in the page when going back to the grid. The new-store editor still posts `wqms_new_store[...]`. The photo area keeps `data-wqms-thumb`, which the image picker (`admin-stores.js`) updates.
  - **Removed.** The accordion code in `admin-store-cards.js` (card toggle, add-store toggle, `expandFromHash`) and about 740 lines of CSS for the old account and store-card markup. The sections inside the store editor (`section_start()`, `render_hours_fields()`, the Delivery section) still use the old classes and are restyled by `.wqms-ui .wqms-store ...` rules in `admin-ui.css`.
  - **Page shell.** `WQMS_Admin::render_settings_page()` draws a header with status chips (mode, encryption, accounts), the Production notice, underline tabs (the active tab is styled by `aria-selected`, which `admin-settings.js` already sets), the panels, and a footer with the version and help links. The right-hand sidebar is gone, so every tab uses the full width.
  - **Cards and fields.** `WQMS_UI::card_open()` / `card_close()` (used by `open_card()`, the panels and the Logs tab) wrap every tab's content. WooCommerce's own field rows (`render_fields()` form tables) cannot take classes, so `.wqms-card-body .form-table` is skinned in `assets/css/admin-ui.css` as a label column and a field column; so are `table.widefat` (shortcodes, the Sandbox/Production table, the logs), the legacy `.wqms-pill*` (health panel), the logs filters, paging and `.wqms-log-status*`, and WooCommerce's Save button (`.wqms-settings ~ p.submit`).
  - **Production notice.** While the site is in Production, every tab shows a highlighted notice ("You are on the Production environment") listing what is still missing there: an account without a complete Production application ID and secret, an account without a Production webhook key, an enabled store not connected in Production (`WQMS_Admin::production_gaps()`). In the account editor, the Sandbox/Production switch shows a matching note; the Production one lists which of the three fields are still empty (typed now, or already saved: `data-saved`, read by `refreshEnvNote()` in `admin-accounts.js`).
  - **Grids** are 1, 2, 3 columns and 4 from a 1400px viewport (`min-[1400px]:tw-grid-cols-4`) for both the account and the store cards.
  - **Cleanup.** `admin-settings.css` went from 1855 to about 640 lines: what is left is what the My Store screen and the store editor sections still use. Removed with it: `render_copy_field()`, `render_settings_sidebar()`, the editable-hours CSS (the hours are read-only now), and the old header, tab and sidebar rules.
- Not done yet: the capability registry that builds the permission and event lists (phase 5). Until then the permission list is `WQMS_OAuth::get_scopes()` and the event list is `WQMS_Webhooks::get_events()`.
- **Known conflict outside this plugin (found 2026-12-07):** the child theme's Order Reviews post type (`inc/order-reviews/class-manoush-or-post-type.php`) registers its capabilities all as `manage_woocommerce` with `map_meta_cap => true`. WordPress then treats `manage_woocommerce` itself as that post type's meta capability and answers no for everyone, administrators included, which locks admins out of WooCommerce screens and this plugin's settings. Give that post type capabilities of its own (for example `manage_order_reviews`, granted to the administrator and shop manager roles).

**Catering payment rule (changed 2026-12-10).** There is no minimum catering order any more: `WQMS_Catering::MIN_ORDER_TOTAL` is 0 (the `wqms_catering_min_order_total` filter can bring one back; its note and progress bar then show again). In the prepay journey `WQMS_Catering_Prepay::upfront_amount()` is the WHOLE total when the order total (incl. GST) is under `WQMS_Catering::deposit_threshold()` ($300), and the deposit percentage (25%) from $300 up; `pays_in_full()` and `is_full_payment_order()` say which. An order under $300 therefore pays everything online at the first step: no upfront share, no balance at pickup, no `Pay Remaining` email or link. The quote carries `prepay.full`; the form shows a live "pay now" line under the total (`[data-paynow]`, prepay only) and the Review step shows one row (`Payment now (the full amount)`) instead of upfront + remaining. The pay-page notice, the pay button, the confirmed / reminder / admin emails, the payment note, the Square receipt order (`PAID IN FULL`) and the theme's summary row (`Payment`) use full-payment wording when nothing remains. Orders from $300 up, the Square sync, the original (approval) journey and everything else are unchanged. Tests: T21 and T22 in `tests/order-sync-unit-tests.php`. **Review step (changed 2026-12-10):** the live "pay now" line under the total was removed. In the review pop-up, an order from the threshold up shows a consent checkbox (the upfront amount, percent and remaining are in its text) instead of the amber note, and "Continue to payment" does nothing but show an error until it is ticked; the server also refuses such a submission without `consent` (`WQMS_Catering_Prepay::consent_required()`, check in `filter_submit_checks`, skipped when the total moved since the review) and records `_wqms_prepay_consent` (JSON: time, upfront, total). Under the threshold there is no consent and the full-payment note stays as before.

## Square Invoice Lab (catering invoices, proof of concept)

Sandbox-only test tool for the planned catering balance invoices (Square Invoices API). Off unless `WQMS_INVOICE_LAB` is true in wp-config.php; not connected to checkout, orders or emails. Invoice permissions (`INVOICES_READ/WRITE`) are requested only while it is on and are NOT part of `WQMS_OAuth::get_scopes()` (that list drives the health check). Not the same as `WQMS_Catering_Invoice` (the customer PDF). See `docs/SQUARE-INVOICE-LAB.md`; tests `tests/invoice-lab-unit-tests.php` (L01-L11).

## Catering invoices: foundation (Phase 2)

`WQMS_Square_Invoice` (`includes/class-wqms-square-invoice.php`) holds what the catering-invoice work builds on, and does nothing to any order yet. The switch is the gateway setting `catering_square_invoices` (WooCommerce > Settings > Payments > Square Multi-Store, next to Square order sync), default **no**, and it needs Square order sync. Each store has its own switch (`catering_invoices` on the store record, a checkbox on the store card that shows only while the site-wide setting is on). `skip_reason()` / `should_invoice()` decide which orders get an invoice: a catering order, at a store that has it on, that still owes a balance (`WQMS_Catering_Payment::remaining() > 0`) and has no invoice yet; orders paid in full online and normal orders never. The invoice's id, number, version, status and link are kept in order meta (`_wqms_sq_invoice_*`). The two invoice permissions are requested when a store connects only while the switch is on (`WQMS_OAuth::authorization_scopes()`), are not in `get_scopes()`, and the Health check shows an "Invoice permissions" row for a store that has invoices on. The eight `invoice.*` webhook events are listed to subscribe to only while on; `handle_event()` logs them and applies nothing. Tests T25 to T31. Report: `docs/SQUARE-INVOICE-POC-REPORT.md`.

## Catering invoices: creating the invoice (Phase 3)

A catering order that owes a balance gets its Square invoice from a background job (`WQMS_Square_Invoice::HOOK_CREATE`, queued by `maybe_queue()` from `WQMS_Order_Sync::do_push()` right after the order reaches Square, and by the order action "Create Square invoice"). `run_create()` takes a per-order lock, then `do_create()`: checks the order still qualifies; needs the Square order id (else stops with a message); needs the store's invoice permissions (`missing_scopes`); reads the Square order (must be OPEN with no tenders); finds or creates the Square customer by billing email (own meta `_wqms_sq_invoice_customer`, else the sync's customer meta; no email = stop, before anything in Square is changed); adds the deposit to the Square order as the discount line `wqms-deposit-credit` ("Deposit paid online (#N)") so the order total equals the balance (Square taxes after discounts, so the amount is corrected iteratively like the existing mark-paid step; a total more than 5 minor units off removes the line and fails); creates one invoice with a single BALANCE request (SHARE_MANUALLY, due = pickup day, number `WC-<order number>`, card only, description with pickup/store/amounts) and publishes it. Idempotent: fixed keys, a DRAFT left by a failed publish is published on the next run. Failures: `fail()` retries 5xx/network errors on `WQMS_Order_Sync::RETRY_DELAYS`; anything else (and missing scopes) goes to `_wqms_sq_invoice_error`, one order note, the Sync Log, and the card row on the order screen shows "Failed" with the reason. `maybe_mark_catering_paid()` now returns early for an order with an invoice (an app may not pay an invoiced order). Nothing changes for normal orders or while the setting is off. NOT yet done: payment coming back from Square (Phase 5), cancel/modify handling and a guard against our own cancellation cancelling the WooCommerce order (Phase 6). Tests T32 to T39.

## Catering invoices: the payment coming back (Phase 5)

**Reading the invoice.** An `invoice.*` webhook notice (all eight events) only says "something changed": `handle_event()` finds the order by invoice id (`find_order()`, only for that order's own seller, matched with the store connection's merchant id), logs it and queues `WQMS_Square_Invoice::HOOK_SYNC` (`queue_sync()`). `run_sync()` (lock `invoicesync_<id>`, retries on `RETRY_DELAYS`, one note when it gives up) reads the invoice from Square, never trusting the notice, and `apply()` stores the status (a note on each change except Draft/Unpaid) and takes in new money. Safety net: a 15-minute cron (`HOOK_POLL`, schedule `wqms_fifteen_minutes`, scheduled only while the feature is on) queues a read for the newest 50 orders whose invoice is Unpaid/Partially paid; order action "Refresh Square invoice" does the same on demand.

**Recording the money.** The invoice's completed amount (`payment_requests[].total_completed_amount_money`; for "Mark as paid" with no figure, the invoice's own total) minus what is already in `_wqms_sq_invoice_recorded` is new. That figure is saved first (so a failure can never double-record), then `take_in_payment()` records it through the existing `WQMS_Catering_Payment::record_payment()` (balance, not manual), so the usual follow-ups run (note, paid-in-full stamp, `wqms_catering_paid_in_full`, the prepay "paid" email). The payments come from the Square order's tenders (payment id, receipt number and link from `GET /v2/payments`): CASH = cash, CARD tapped/swiped/chip = card at the store, other card/wallet = online; if the tenders do not add up to the new money it is one "other" payment with no id. Never more than the website owes (a few cents of rounding is absorbed silently, more is noted); nothing is added when the website already shows nothing owed. The website order's status is not changed by a payment (staff hand the order over as before). The plugin never creates a payment in Square.

**One link for "pay the remaining balance".** The customer's emails are sent before the invoice exists, so `WQMS_Catering_Payment::pay_now_url()` returns, for an order that gets or has an invoice (feature on, Preparing/Ready, balance owed), `WQMS_Square_Invoice::balance_url()`: a signed link `home_url('/?wqms_balance=<id>&sig=...')`. `maybe_redirect()` (template_redirect) sends it to the invoice's payment page once there is a live one (host must be squareup.com / squareupsandbox.com / square.link, filter `wqms_invoice_allowed_hosts`), otherwise to the website pay page (or the order page when nothing is owed). Every consumer of `pay_now_url()` (emails, order page button, in-store QR) therefore follows it with no change. While the balance is on a live invoice (`awaiting_invoice_payment()`: invoice Unpaid/Partially paid with a real payment page, order not Pending, balance owed) the website's pay page has nothing to pay (`amount_due()` is 0 and old pay-page links redirect to the invoice) and "Record a payment taken at the store" is hidden/refused (`check_store_payment()`), with a pointer to Square. A cancelled/failed invoice gives the website pay page back.

**Pickup.** `WQMS_Catering_Prepay::on_square_update()` no longer records the balance as "paid at the store" for an order with an unpaid invoice (it queues a read of the invoice instead): the payment must come through the invoice. The completion ("picked up") email templates (HTML and plain) now show the "paid in full" block for an order that has an invoice as well as for prepay orders. Tests T40 to T47.

## Catering invoices: when the order changes (Phase 6)

**Cancelled order -> cancelled invoice.** The plugin never sent cancellations to Square before. `WQMS_Square_Invoice::on_status_changed()` (priority 30 on `woocommerce_order_status_changed`) queues `HOOK_CANCEL` when an invoiced catering order becomes Cancelled, Refunded or Failed (not if its invoice is already Cancelled/Paid). `run_cancel()` (lock, retries, one note via `note_once()`) calls `retire_in_square()`: draft = DeleteInvoice, live = CancelInvoice with the invoice's version (Square then cancels the invoice's order; if it is still OPEN it is cancelled too via the now-public `WQMS_Order_Sync::cancel_square_order()`). An invoice with a payment on it is never cancelled: the payment is taken in (`apply()`) and a note says to refund in Square. An invoice that Square already cancelled (that is why the order is cancelled, through the existing mirror) gets no call and no note.

**Order changed -> replacement.** `on_order_saved()` (`woocommerce_update_order`, light: meta reads first) queues `HOOK_REISSUE` when an unpaid (Draft/Unpaid) invoice's amount (`_wqms_sq_invoice_amount`) differs from what the order still owes by more than `CHANGE_TOLERANCE` (10 minor units), or `HOOK_CANCEL` when nothing is owed any more. Square cannot edit a published invoice's lines, so `do_reissue()` (also the order actions "Re-issue Square invoice" (manual) and, on a cancelled invoice, "Create Square invoice"): re-reads the invoice (a payment on it = stop, note), writes the old invoice and Square order into `_wqms_sq_invoice_retire` and the invoice history `_wqms_sq_invoice_history`, clears the order's invoice meta, then `WQMS_Order_Sync::replace_square_order()` makes the order let go of the old Square order id and bumps `_wqms_square_generation`. **That is the own-cancel guard:** the Square-to-website cancel mirror finds orders by Square order id, so Square's "the old order was cancelled" notice matches no website order and cannot cancel it. Only then is the old invoice/order cancelled in Square (retried until it works; a refusal is said on the order and the new invoice is made anyway). Finally `WQMS_Order_Sync::queue_push()` makes a new Square order (idempotency key gets `g<generation>` only when generation > 0, so ordinary orders keep their key) and the usual create job makes the new invoice, numbered `WC-<n>-<generation+1>` so it cannot clash. Limit `MAX_REISSUES` = 5 per order. A cancelled order put back on (`cancelled` -> processing/prepared/on-hold) with a cancelled invoice and a balance gets a replacement. Not handled: refunds of an invoice payment from WooCommerce are left to the existing refund code (unverified against real Square). Tests T48 to T52.

## Catering invoices: existing orders, the admin page, several stores (Phase 7)

`WQMS_Invoice_Admin` (`includes/class-wqms-invoice-admin.php`) adds **WooCommerce > Square invoices** (capability `manage_woocommerce`), registered only while catering invoices are on. It shows (1) per store: invoices on/off, connected, ready (or which of INVOICES_READ/INVOICES_WRITE are missing, "reconnect"), counts per invoice status (Unpaid, Partially paid, Paid, Canceled) and how many open orders wait for an invoice; (2) the open orders waiting for an invoice and the button **Create invoices for these orders** (`backfill()`, 25 per click, one job every 5 seconds via `maybe_queue($id, $delay)`); (3) **Needs attention**: orders carrying `_wqms_sq_invoice_error`, with the reason; (4) the latest 50 invoices with a link to each payment page; and **Check unpaid invoices now** (`WQMS_Square_Invoice::poll()`). `waiting()` = catering orders in Preparing or Ready (`processing`, `prepared`) with no invoice meta for which `should_invoice()` is true; those already in Square are waiting, those not in Square yet are only counted (they get their invoice from `do_push()` once sent; requests on hold or still unpaid are never invoiced). `backfill()` skips (and counts as blocked) orders of a store that is not ready (`store_ready()`: on, connected, invoice permissions) so they do not fail one by one. New orders need none of this: `do_push()` queues theirs. Several stores: every call already takes its token, location and seller from the order's own store (`WQMS_Order_Sync::get_context()`); nothing is shared between stores, and a notice from one seller never matches another seller's invoice (`find_order()`). The test harness can now present a second store (own seller, location, token). Tests T53 to T55.

## Catering invoices: rollout and final checks (Phase 8)

No code changed in Phase 8. `docs/CATERING-SQUARE-INVOICES-ROLLOUT.md` is the operating guide: per-store set-up order (master switch `catering_square_invoices` first, because the invoice permissions are requested at connect time only while it is on; then the store's own `catering_invoices` switch; then reconnect and approve; Check connection; subscribe the eight `invoice.*` events), a 14-step staging checklist, wording for store managers (record the balance in Square, do not cancel the invoice unless the order should be cancelled, do not edit amounts), error messages and what to do, and rollback. Rollback behaviour worth remembering: a store's own switch off stops only new invoices (existing ones are still followed); the master switch off stops all invoice handling including following open invoices and the invoice link on "Pay remaining", so open invoices must be paid or cancelled first. Final regression 2026-12-14: order-sync 55 passed / 492 checks, invoice-lab 12 / 66, hours tests all passed, `php -l` clean, local home/login/catering/cart/checkout load without PHP errors.

**Fix after first staging test (2026-12-14):** the invoice job queued by `do_push()` waits for Action Scheduler's runner, which on this site only starts from admin requests or WP-Cron, so a customer's order reached Square (pushed inline by `WQMS_Order_Sync::push_now()`) but no invoice appeared. `push_now()` now calls `WQMS_Square_Invoice::create_now()` right after a successful push, so the invoice is made in the same request; the job queued by the push later finds the invoice and does nothing. Test T56.

**Same idea for payment coming back (2026-12-15):** `WQMS_Square_Invoice::handle_event()` now calls `run_sync()` in the webhook request instead of queuing the job (the order is read from Square, never from the notice; a retryable failure is scheduled by `fail_sync()`; the 15-minute poll is the safety net). Test T57 follows the full journey (confirm deposit, Preparing, push, invoice, cash at the counter, webhook, Picked up, final email); T31 and T43 now check the read happens in the request.

**Found on staging (2026-12-15), order 8283:** Square refused the Square customer with INVALID_PHONE_NUMBER (a number can look like +E.164 yet be invalid). `WQMS_Square_Invoice::customer_id()` now retries once without the phone (email kept, own idempotency key) when the error is about a phone. Test T58.

## Catering invoices: the split design (2026-12-15)

**Why.** Square lists an order with a pickup in Orders only once it is fully paid, so an invoiced balance kept the ticket unlisted and the store could not move it through In progress, Ready and Picked up in Square. The Invoice Lab experiment "Split" (sandbox, run by the user) proved the answer: a pickup ticket paid in full by an outside payment IS listed in Orders (shown Ready and Paid, with "Mark as..."), and a separate invoice order for the balance is in Invoices.

**How it works now** (`WQMS_Square_Invoice::do_create`, for an order the website has taken a deposit on, `is_split()`): (1) customer; (2) `settle_ticket()`: the ticket gets the discount line `wqms-balance-due` ("Balance due at pickup, see invoice WC-n", amount worked out iteratively by `apply_deposit_credit()` so the ticket totals the deposit), then an EXTERNAL payment of the ticket total (`autocomplete` false, fixed idempotency key) and PayOrder; written to `_wqms_sq_ticket_settled`; (3) `balance_order()`: a second Square order from `build_order_payload()` without the pickup (reference `<n>-balance`, metadata role `catering_balance`, own idempotency key with the generation), its id kept in `_wqms_sq_invoice_order`, then the deposit discount `wqms-deposit-credit` so it totals the balance; (4) the invoice (BALANCE request, `WC-<n>`) on the balance order, then publish. Each step can be repeated. `invoice_order_id()` is the Square order the invoice is on (the balance order, or the ticket for an order invoiced before this change or with no deposit: `is_split()` false keeps the old single-order behaviour). Cancel and re-issue work on the balance order only (`retire['split']`; the paid ticket is left alone and no new push is queued); cancelling an invoice in Square cancels only the balance order, which matches no website order, so it no longer cancels the website order. A pickup marked Completed in Square while the invoice is unpaid is allowed by Square (the ticket is paid): `on_completed()` leaves a note and a Sync Log warning; the store email (`store_instruction()`) tells the store to take the balance on the invoice before marking Picked up. Status flow is unchanged and already built: Square pickup RESERVED/PREPARED/COMPLETED on the ticket -> website Preparing/Prepared/Completed (`apply_square_order`). Costs: items are counted twice in Square item reports (net sales and GST stay right), and a changed order total after the ticket is settled replaces the invoice only (the ticket keeps its original items). Tests T32, T36, T40, T48, T49, T51, T52, T57, T59, T60; lab scenario `split` and L13.

## Catering invoices: Picked up before the balance is paid (2026-12-15)

Square cannot be stopped from marking the (paid) ticket Picked up while the balance invoice is unpaid, and a webhook cannot veto a change. So the website protects itself. `WQMS_Order_Sync::apply_active_state` asks the filter `wqms_square_hold_completion` before completing an order from a COMPLETED pickup; `WQMS_Square_Invoice::hold_completion` says yes while `awaiting_invoice_payment()`. A held order stays in its status, gets `META_HELD` (`_wqms_sq_pickup_held`), a note, a Sync Log warning (`invoice_unpaid_at_pickup`) and ONE email (`META_ALERTED`) to the store's recipients plus the admin: `WQMS_Email_Catering_Unpaid_Pickup` (templates `catering-unpaid-pickup.php`, html and plain; same layout as the store email, no wp-admin link; switchable and editable under WooCommerce > Settings > Emails; recipients filter `wqms_invoice_unpaid_pickup_recipients`), sent through `WQMS_Catering_Emails::send_unpaid_pickup()`. When nothing is owed (`wqms_catering_paid_in_full` at priority 20, and the end of `WQMS_Square_Invoice::apply`) `release_held()` completes it through `WQMS_Order_Sync::complete_held()` (same once-only email rules as a Square completion); `WQMS_Catering_Prepay::on_paid_in_full` skips its own paid-in-full email while held so the Picked Up email is the only one. Orders without a live invoice are never held. Test T61. Invoice Lab experiment `revert` (L14) answers whether Square lets a Picked up be put back (not built; depends on the answer).

**Ticket wording (2026-12-15).** Square files any credit under its own "Discount" heading, which cannot be renamed, and the credit line is what makes the ticket total the deposit (so it is listed in Orders as paid). So the line is now named "Not a discount: balance due at pickup, see invoice WC-n" (`settle_ticket`), and the pickup note carries "COLLECT $x AT PICKUP ON SQUARE INVOICE WC-n" (`WQMS_Square_Invoice::pickup_note_hint()`, used by `WQMS_Order_Sync::catering_note`). The unpaid-pickup email now uses the same full-HTML layout as the other catering emails (brand logo from `WQMS_Catering_Emails::get_logo_url()`, name only as a fallback). Test T62; T61 checks the logo.

**Ticket wording, revised (2026-12-15).** The credit line on the ticket is now sent with NO name (`apply_deposit_credit(..., '')` omits `name`); if Square refuses that, `settle_ticket` retries once with "Balance due at pickup" (T63). The balance moved into the pickup note as its own paragraph: `catering_note()` = "[CATERING] <pickup>. PAID $x. <receipt> Website order n." + "\n\n" + "COLLECT $y AT PICKUP ON SQUARE INVOICE WC-n." Square has ONE note per pickup (the block between the grey lines), so a separate paragraph is the only way to a "separate note"; whether Square's Dashboard keeps the blank line is not verified. How an unnamed discount is drawn in the Dashboard is also not verified.
