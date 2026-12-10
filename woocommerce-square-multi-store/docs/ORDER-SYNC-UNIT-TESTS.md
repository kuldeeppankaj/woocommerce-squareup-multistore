# Order sync unit tests: WooCommerce order → Square

Covers normal pickup orders and catering orders. 20 tests, 171 checks, in
[`tests/order-sync-unit-tests.php`](../tests/order-sync-unit-tests.php).

## 1. What these tests are for

The plugin sends a paid website order to the store's own Square account and applies what Square sends back
(`WQMS_Order_Sync`). A mistake there can mean a missing ticket at the till, a wrong amount on the ticket, a
duplicate order in Square, or a customer shown the wrong status. These tests check, without a real Square, that:

- the order sent to Square has the right content (items, prices, tax, discount, pickup, notes, identifiers);
- the website records the Square order correctly, and never sends it twice;
- Square refusing, timing out or rejecting the token is handled safely;
- Square's status changes (In progress, Ready, Picked up, Cancelled) are applied to the website order, forward only;
- catering orders carry the right money figures, ticket name, receipt numbers and booked pickup time.

## 2. How to run

From the plugin folder, using the site's PHP (Laragon: `php` is on the path in its terminal):

```
php tests/order-sync-unit-tests.php            # all 20 tests
php tests/order-sync-unit-tests.php T11        # one test (several: T11 T12)
php tests/order-sync-unit-tests.php -v         # also list every individual check that passed
```

Optional environment variables, only if the defaults do not suit: `WQMS_WP_LOAD` (path to `wp-load.php`,
default: the site root above the plugin) and `WQMS_HOST` (site host, default `manoshandco.test`).

The output is one line per test (`PASS`, `FAIL` or `SKIP`) and a summary. A failing check prints what was expected
and what was found. The exit code is `0` when everything passes and `1` otherwise, so it can be used in a script or
a CI job.

The folder is not part of the deployment zips. If the plugin is uploaded by hand, leave `tests/` out of the upload.

## 3. How it works (and why it is safe)

| Piece | What the test does |
|---|---|
| **Square** | Every request to `connect.squareup*.com` is answered by a fake inside the test file (`pre_http_request`). Nothing real is called and no credentials are used. The fake keeps its own orders, so create, read and update behave like Square. A test can make the next call fail (400, 401, 403, 500). |
| **Store** | A fake connected store (sandbox) with a fake token replaces the site's stores for the run only, through a filter. Nothing is saved to the database. |
| **Encryption key** | The plugin stores tokens encrypted, so a site with no `WQMS_ENCRYPTION_KEY` (a fresh local site) gets a throwaway key for this run only. A site that has its own key keeps it. The throwaway key is never saved. |
| **Settings** | Order sync, linked orders and receipt orders are switched on for the run through a filter. The saved settings are untouched. |
| **Orders** | Real WooCommerce orders are created for each test, then deleted at the end, together with any background job a test queued. |
| **Email** | Switched off for the run (`pre_wp_mail`). Nothing is sent. |
| **Command line only** | The file does nothing when opened in a browser. |

The tests call the plugin's real code (`build_order_payload()`, `run_push()`, `run_pull()`,
`create_payment_order()` and so on). Only the network and the settings are replaced.

## 4. The 20 tests

### Normal pickup orders

| ID | What it proves | Main checks |
|---|---|---|
| **T01** | Which orders go to Square, and which are queued. | Square-gateway order with a store: expected in Square. Not synced: no store, paid another way, older than 3 hours, sync off. Already in Square: still followed with sync off. Queue sets state `pending` only for an eligible, unsent order while sync is on. |
| **T02** | The Square order carries the right identifiers. | Location, `reference_id` = website order number, ticket name `#N PAID ONLINE` (30 characters at most), source "Website", metadata (type, paid online, order id, store), at most 10 metadata entries. |
| **T03** | Line items. | One Square line per website line, quantity, price in cents and currency, "Regular" variation. An uneven unit price (3 cookies for 10.00) is sent as one whole line, so Square's total stays exact. |
| **T04** | Discounts. | Sent ex-tax as a fixed order-level amount; no discount block when there is none. |
| **T05** | Tax. | The order's own rate goes as additive tax named GST. A tax line with no rate has the rate worked out (10%). No tax lines, no tax block. |
| **T06** | Fees and shipping. | Sent as untaxed service charges at the total phase, in cents. Zero ones are left out. |
| **T07** | Pickup details and the customer as recipient. | Pickup left New (`PROPOSED`) for the store to start; ASAP; name, email; a local phone becomes `+61…`; an unreadable phone is not sent as a field (it would reject the whole order) and goes in the note. |
| **T08** | The customer's own note. | Added to the pickup note with tags removed; a very long note is cut so the whole note is 500 characters or fewer, with the fixed text kept whole. |
| **T09** | Test-mode orders. | `[TEST]` in the ticket name (still 30 or fewer), test marker in the metadata and the note; a real order has none of these. |
| **T10** | Idempotency and the payload filter. | Same order gives the same key (a retry cannot make a second Square order), different orders give different keys, at most 45 characters. The `wqms_square_order_payload` filter changes what is sent. |
| **T11** | Sending an order, end to end (fake Square). | One CreateOrder call with the store's token, the idempotency key and the built order. Saved on the website: Square order id, version, state `PROPOSED`, fulfilment id, sync state `synced`, an order note. Website status untouched. Running it again sends nothing. |
| **T12** | Failures. | 400: state `failed`, reason saved, no Square id, "will not be retried" note. 500: state `retrying`. 401: `blocked` with a "reconnect this store" note. Missing permission (403): `blocked`. Store no longer exists: Square is never called. |
| **T13** | Square drives the website status. | In progress keeps Preparing; Ready becomes Ready for pickup; Picked up becomes Completed. A later but older state never moves an order backwards; an already-applied version is ignored as an echo; New in Square changes nothing. |
| **T14** | Cancelling in Square. | The website order is cancelled and marked as cancelled by Square, the note says nothing was refunded, no refund is created. Reactivated in Square: restored to Preparing. An order cancelled on the website is never reopened by Square. |

### Catering orders

| ID | What it proves | Main checks |
|---|---|---|
| **T15** | Catering eligibility and the money figures. | Synced even when paid another way, but not without a store. Metadata: type catering, not "paid online", total, deposit, paid, remaining, payment state (`unpaid`, `part_paid`, `paid_in_full`), within 10 entries. Only completed payments count; pending and failed do not. A repeated receipt number is listed once; two receipts keep their order. |
| **T16** | Catering ticket name. | `[CATERING] #N`, plus ` RCPT wHEa` once there is a receipt, never over 30 characters, `[TEST]` added in test mode. A long order number shortens the label but keeps the receipt number whole at the end. |
| **T17** | Catering pickup note and booked time. | Starts `[CATERING]`; says what is paid and what to collect at pickup; lists the Square receipt(s); names the website order; 500 characters or fewer. Fully paid says PAID IN FULL and asks for nothing at pickup. A booked pickup is sent as `SCHEDULED` with the UTC time and a 24-hour preparation time; not booked is ASAP. |
| **T18** | The Square receipt order made for each payment. | Upfront: ticket `[CATERING] #N UPFRONT`, reference `N-UPFRONT`, one line for exactly the amount paid ("upfront payment (50% of the order)"), GST as inclusive tax so the total stays the payment, metadata (kind, remaining), customer as pickup recipient, explanatory note within 500 characters. A balance that clears the order: `PAID IN FULL`, nothing remaining. A part balance: `BALANCE` with the right remainder. |
| **T19** | Creating that Square order. | Success: returns the Square id, one call for the right amount, the website remembers which Square order belongs to the payment, an order note. A total that is not exactly the payment: not used and the unused Square order is cancelled. Square refuses or is down: returns empty so the payment is made without it, nothing recorded, nothing thrown. Receipt setting off, linking off, or an amount of zero: Square is not called at all. |
| **T20** | Square refusing the booked time. | The first request is scheduled; Square refuses it naming the pickup; the order is sent again as an ASAP pickup with a different idempotency key and still carries the receipt in its ticket name. The order ends up in Square, with a note for staff. A refusal that is not about the pickup (for example the currency) is not resent and is recorded as failed. |
| **T21** | No minimum order; under $300 pays everything online. | The minimum order is 0. Totals under $300 are paid in full online (upfront = the whole total); from $300 the 25% upfront share applies ($300 is 25%, $75). The quote carries a `full` flag and a small basket has no minimum problem. |
| **T22** | A prepay order under $300 paid by one full payment. | The pay page asks for the whole total, with "full amount" wording and a plain "Pay $110.00" button; the Square receipt order is named PAID IN FULL / payment in full; after the payment the order is Preparing, nothing remains, it is stamped paid in full, no balance email goes out and the Square note says PAID IN FULL. A $440 order keeps the 25% upfront wording and a balance. |
| **T23** | The consent to the upfront payment (prepay journey). | Asked for only from $300 up ($299.99 no, $300 yes) and never when prepay is off; the server refuses a submission from $300 up without the tick (missing or 0), accepts it with the tick, never asks under $300, and does not refuse when the total moved since the review (the form re-shows the review with a fresh box instead). |
| **T24** | The catering pay page and order page wording and layout. | The amount row reads "Upfront payment:" when part of the order is paid now, is left out when it is the whole order (under $300), and the later balance keeps "Due now:"; on the thank-you / order page a fully paid under-$300 order has a Payment row and no "Remaining payment" row (from $300 it stays); the pay-page note is printed between the order summary and the payment section, finding its order from the pay-page URL, with the upfront wording from $300 up and the full-amount wording under it. |

## 5. What these tests do not cover

They check the plugin's logic against a simulated Square. They do not prove behaviour against the real Square:

- **A real Square sandbox or production account.** Field rules, rounding and tax totals can differ. A sandbox run
  of one normal and one catering order is still needed before relying on a change.
- **Taking the payment** (`WQMS_Gateway::process_payment`, card declines, linked-order payment fallbacks).
- **Website → Square status pushes** (`maybe_queue_status_push` / `do_status_push`) and marking a paid catering
  order closed in Square (`maybe_mark_catering_paid`).
- **Square's webhooks and the polling job** (they only call `run_pull`, which T13 and T14 cover).
- **Square customer sync**, which is off in these tests.
- **Background job running** (Action Scheduler or WP-Cron): jobs are called directly.
- **Refunds** (never sent to Square by design).
- **What the customer sees** (thank-you page, My Account, emails). Those have their own checks.

## 6. Adding or changing a test

- Each test is `test( 'T21', 'what it proves', function () { … } );` in the order-sync section of the file. Use
  `check( 'what is being checked', $condition, $value_to_show_if_it_fails )`.
- Build orders with `make_order()` (normal) or `make_catering()` (catering, with `payments` and `pickup_at`).
  Read the Square request with `fake_calls( 'POST /v2/orders' )`. Make a call fail with `fake_error()`.
- Put a test that needs the fake store behind the `fake_store_ready()` check, as T11 to T14, T19 and T20 do.
- When the payload changes on purpose (a new field, a new wording), update the matching test in the same change.
  A failing test then means "the behaviour moved", and the failure message shows what it found.

## 7. Record of the first run

Run on the local site on 2026-12-10 with Square simulated: 24 passed, 0 failed, 0 skipped, 228 checks (T21 to T24 are the catering payment rule: no minimum, under $300 paid in full, consent to the upfront payment from $300, pay page wording).
The tests created and deleted 60 temporary orders. No run against staging or a real Square has been made.
