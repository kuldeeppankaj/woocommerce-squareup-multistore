=== WooCommerce Square Multi-Store ===
Contributors: dotsquares
Tags: woocommerce, square, payment gateway, multi-store, pickup
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 7.4
WC requires at least: 8.2
WC tested up to: 11.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Route each WooCommerce order to the Square seller account and location of the pickup store its products belong to.

== Description ==

A shop with several physical pickup stores usually has a separate Square seller
account per store. WooCommerce Square Multi-Store lets one WooCommerce site take
card payments for all of them through a single payment method at checkout.

Each pickup store maps one WooCommerce product category to one Square seller
account (connected over OAuth) and one Square location. When a customer pays,
the plugin works out which store the order belongs to from the products in the
order, loads that seller's credentials on the server, and creates the payment
against that seller's Square account.

Customers see one payment method. They never see which Square account is used.

= What it does =

* One WooCommerce payment method, many Square seller accounts.
* Square OAuth per store, with automatic token renewal.
* Square Web Payments SDK for card entry, so card data never reaches this site.
* Server-side store resolution: the browser cannot choose the seller, location or amount.
* Mixed-store carts blocked, on both the classic and the Blocks checkout.
* WooCommerce refunds, including partial and repeated refunds, issued against the original payment.
* Square webhooks with signature verification and duplicate-delivery protection.
* Separate sandbox and production configuration that cannot be mixed.
* OAuth tokens and application secrets encrypted at rest.

= What it deliberately does not do =

* No product, inventory, catalog, customer or Square POS synchronisation.
* No shipping or tax handling — WooCommerce remains responsible for those.
* No currency conversion.
* No splitting of a cart into several orders or payments.

== Requirements ==

* WordPress 6.4 or newer
* WooCommerce 8.2 or newer
* PHP 7.4 or newer
* HTTPS in production — the Square Web Payments SDK requires a secure context
* A Square developer account with an application created at https://developer.squareup.com/

== Installation ==

1. Copy the plugin folder to `wp-content/plugins/woocommerce-square-multi-store`.
2. Add an encryption key to `wp-config.php` (see Security below) — do this before connecting any Square account.
3. Activate the plugin through the Plugins screen.
4. Go to WooCommerce > Settings > Payments > Square Multi-Store.

== Configuration ==

= 1. Encryption key =

Add a random secret of at least 32 characters to `wp-config.php`, above the
"stop editing" line:

`define( 'WQMS_ENCRYPTION_KEY', 'a-long-random-secret-of-at-least-32-characters' );`

OAuth tokens and application secrets are encrypted with this key. The key is
never stored in the database, and the plugin refuses to store credentials
without it. Generate one with `wp_generate_password( 64, true, true )` or any
password generator.

Changing or losing this key makes stored credentials unreadable. Every store
then has to be reconnected. Back it up with your other deployment secrets.

Optionally, the most sensitive values can also come from `wp-config.php`
instead of the database:

`define( 'WQMS_SANDBOX_APP_ID', '...' );`
`define( 'WQMS_SANDBOX_APP_SECRET', '...' );`
`define( 'WQMS_PRODUCTION_APP_ID', '...' );`
`define( 'WQMS_PRODUCTION_APP_SECRET', '...' );`
`define( 'WQMS_WEBHOOK_SIGNATURE_KEY', '...' );`

When a constant is defined it takes precedence and the database value is ignored.

= 2. Square application =

In the Square Developer Dashboard, create an application, then:

* Copy the Application ID and Application Secret for the environment you are configuring.
* Under OAuth, set the Redirect URL to the "OAuth redirect URL" shown on the plugin settings screen. It must match exactly.
* Create a webhook subscription pointing at the "Webhook URL" shown on the settings screen, and copy its signature key.

Subscribe the webhook to at least these events:

* `payment.created`
* `payment.updated`
* `refund.updated`
* `oauth.authorization.revoked`

= 3. Plugin settings =

In WooCommerce > Settings > Payments > Square Multi-Store:

1. Choose the Environment (Sandbox while testing).
2. Enter the Application ID and Application Secret for that environment.
3. Enter the Webhook signature key.
4. Enable logging while you are setting things up.
5. Save changes.

Sandbox and production credentials, connections and locations are stored
separately. Switching the environment never reuses the other environment's
credentials.

= 4. Product availability =

Product categories are yours to organise however you like — they no longer
determine the store. Instead:

* Customers choose their pickup store. First-time visitors are asked as soon as they arrive.
* Each product records which stores sell it, in the "Pickup store availability" box on the product screen.

A product is **sold at every store by default**. Only set specific stores when an
item is genuinely not available everywhere. That way a product you forget to
configure stays on sale rather than silently disappearing.

Place the store chooser in your header with the shortcode:

`[wqms_store_selector]`

In a block theme, add it through a Shortcode block in the header template. You
can also link straight to a store with `?wqms_store=<store-id>`.

If a customer switches store, any basket items the new store does not sell are
removed and the customer is told which.

= Migrating from store-wise categories =

Earlier versions identified the store from a product category. If you set that
up, open the settings screen and use **Convert category mapping to product
availability**. It reads each store's old category and marks the products in it
as available at that store.

Preview it first. It only adds availability — it never removes availability,
deletes products or changes categories, and it is safe to run twice.
Reorganising products into shared categories afterwards is a manual step.

= 5. Pickup stores =

On the same settings screen, under "Pickup stores":

1. Under "Add a pickup store", enter a store name and its location (the address customers collect from), then Save changes.
2. Click "Connect to Square" on the new store. You are sent to Square to sign in as that store's seller and approve access.
3. After returning, choose the Square location the store takes payments at, and Save changes.
4. Tick "Accept online payments for this pickup store" and Save changes.

Repeat for each store. Each store can be connected to a different Square seller
account. There is no limit on the number of stores.

= 6. Go live =

1. Switch Environment to Production and enter the production Application ID and Secret.
2. Add the production Redirect URL and webhook subscription to the production side of your Square application.
3. Reconnect every store — production connections are separate from sandbox ones.
4. Select each store's production Square location.
5. Confirm the site is served over HTTPS.

== Payment flow ==

1. The customer chooses a pickup store, and the cart is checked: every item must be sold at that store.
2. The Square Web Payments SDK renders the card form. Card details are entered inside Square's iframe and never reach this site.
3. On submit, the SDK returns a single-use payment token. Only that token is sent to WordPress.
4. WordPress resolves the store again from the order's own products, ignoring anything the browser said.
5. It loads that store's Square credentials, renewing the access token if needed.
6. It calculates the amount from the WooCommerce order and creates the payment through the Square Payments API with an idempotency key.
7. On success the order is marked paid and the customer is sent to the order-received page.

== Refunds ==

Refund from the WooCommerce order screen as usual, using "Refund via Square
Multi-Store". The refund is sent to the Square account that took the original
payment, against the original payment ID. Partial refunds and several refunds
against one order are supported. The WooCommerce refund is only kept if Square
accepts it.

== Webhooks ==

Square calls the webhook URL shown on the settings screen. Each notification is
verified against the webhook signature key using an HMAC over the exact
notification URL and the raw request body, compared in constant time. Unsigned
or wrongly signed requests are rejected.

Events are processed once: a repeated delivery of the same event is
acknowledged and ignored, so notes, status changes and refunds are never
duplicated.

If a seller revokes access in Square, the matching store is marked as needing
reconnection and its unusable credentials are cleared. The store mapping and all
past order data are kept.

== Security ==

* OAuth access tokens, refresh tokens and application secrets are encrypted at rest with XChaCha20-Poly1305 authenticated encryption.
* The encryption key lives only in `wp-config.php`, never in the database.
* The browser receives only the Square application ID and location ID, both of which are public values the SDK requires.
* Store, seller, location, amount and currency are always derived from the WooCommerce order on the server.
* All admin actions require the `manage_woocommerce` capability and a valid nonce.
* The OAuth state is generated on the server, single-use, time-limited and bound to a store and user. The store is never read from the returned URL.
* Tokens, secrets, keys, card data and raw API payloads are never written to the log.

= Content Security Policy =

If your site sends a Content-Security-Policy header, the Square Web Payments
SDK needs these origins. The plugin does not modify your CSP.

Production:

* `script-src https://web.squarecdn.com https://js.squareup.com`
* `connect-src https://connect.squareup.com https://pci-connect.squareup.com`
* `frame-src https://web.squarecdn.com https://connect.squareup.com`
* `img-src https://d1g145x70srn7h.cloudfront.net`
* `style-src https://web.squarecdn.com`
* `font-src https://d1g145x70srn7h.cloudfront.net`

Sandbox uses the equivalent `sandbox.web.squarecdn.com`, `js.squareupsandbox.com`,
`connect.squareupsandbox.com` and `pci-connect.squareupsandbox.com` origins.

Check Square's current documentation before deploying, as these origins change.

== Troubleshooting ==

Products disappear from the shop after choosing a store
* That is the filter working: the catalogue shows only what the chosen store sells. Products with no availability set are shown at every store.
* If a page cache is in use, configure it to vary on the wqms_store cookie, or exclude shop pages. Otherwise one store's view can be served to another store's customer.

The payment method does not appear at checkout
* The customer must have chosen a store, and every basket item must be sold there.
* The chosen store must be enabled and connected.
* Check the store shows "Connected" and has a Square location.
* Check the Square location's currency matches the WooCommerce currency.
* In production, the site must be served over HTTPS.

Connecting a store in sandbox shows a blank Square page
* Square requires the seller test account to be launched from the Developer Console before the sandbox OAuth flow will start. Open Sandbox > Test accounts, launch the test account's dashboard in the same browser, then click Connect to Square.
* Square reports this as an error rendered only by JavaScript, so the page looks empty. The underlying response is HTTP 400.
* Authorize each seller in a separate browser profile or private window, so the previous seller's session is not reused for the next store.

"The Square authorization link has expired or is invalid"
* The OAuth state lasts 15 minutes and can only be used once. Start the connection again.
* Confirm the Redirect URL in Square matches the one on the settings screen exactly.

Webhooks are rejected
* The webhook signature key must match the subscription you created.
* Square signs using the exact notification URL. If a proxy or load balancer changes the URL WordPress sees, the signature will not match.

Token renewal fails
* Use "Test connection" on the store. If Square rejects the stored credentials, reconnect the store.

Enable logging and look under WooCommerce > Status > Logs, source
`woocommerce-square-multi-store`.

== Known limitations ==

* One order is paid by one Square seller. Mixed-store carts are blocked rather than split.
* The Square location is embedded in the checkout page when it loads. If the cart is changed to a different store in another browser tab, the payment may be refused by Square and must be retried on a reloaded checkout.
* Currency is not converted. The Square location and the WooCommerce store must use the same currency.
* Digital wallets (Apple Pay, Google Pay, Cash App Pay) are not implemented; card payments only.
* Delayed capture is not implemented; payments are captured immediately.

== Uninstall ==

Deleting the plugin removes its settings, the pickup store configuration, and
its transients and scheduled task.

It deliberately does not remove the Square payment metadata recorded on past
orders, because that is what links a WooCommerce order to the Square payment
that settled it. Removing it would make historical reconciliation and refunds
impossible. Orders, products, customers and everything held in Square are
untouched.

Deactivating the plugin leaves all configuration in place and never revokes a
seller's authorization.

== Changelog ==

= 1.0.0 =
* Initial release.
