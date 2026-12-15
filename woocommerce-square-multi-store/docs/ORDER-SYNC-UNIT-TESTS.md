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
| **T25** | Catering invoices switch. | The setting exists, defaults to no, is part of the gateway settings, and needs Square order sync; a catering order gets no invoice while it is off. |
| **T26** | Which orders get an invoice. | Only a catering order that still owes a balance, at a store that has invoices on: deposit paid and balance owed yes; paid in full online no ("nothing owed"); no deposit at all yes; a pending payment does not count as paid; a normal order never; no store, store off, or already invoiced no; every reason has a sentence. |
| **T27** | What an order remembers. | Invoice id, number, version, status and link are stored on the order; an old error is cleared; status labels read as words. |
| **T28** | The per-store switch. | A new store has it off; a save that does not mention it leaves it as it was; a save that sends it ticked or unticked changes it (no database write in the test). |
| **T29** | Invoice permissions at connection time. | Asked for only while catering invoices are on; the usual permission list (and so the health check) never contains them. |
| **T30** | Store ready. | Ready only when on and Square reports both invoice permissions granted; missing ones are named; when Square cannot be asked the answer is "unknown" and the store is not ready. |
| **T31** | Invoice webhook events. | Listed to subscribe to only while on (eight events); an invoice event is acknowledged and logged but changes no order (status, payments, stored invoice status) and sends nothing to Square. |
| **T32** | Creating the invoice (happy path). | A "Deposit paid online" discount line makes the Square order total the balance (within a few cents of 82.50 on a 110.00 order); one invoice with a single BALANCE request, SHARE_MANUALLY (Square sends nothing), due on the pickup day, number WC-<order number>, the buyer as customer; published once; no payment made in Square; the order keeps id, number, status, link, balance and gets a note; the WooCommerce order is unchanged; a repeat run changes nothing. |
| **T33** | Orders that get no invoice. | Feature off, a normal order, an order paid in full online, a store with invoices off: Square's order is never changed and nothing is recorded. |
| **T34** | Failures. | Square refuses (400): reason and one note kept, retry works later and clears the error; Square down (500): a retry is queued, no failure note yet; missing invoice permissions: named, Square untouched; order not in Square yet; Square order not open; no customer email (stops before Square's order is touched); a total that cannot be matched: no invoice and the deposit line is taken off again. |
| **T35** | Resuming a draft. | A publish that failed leaves a draft; the next run publishes it with no second invoice, no second discount line and one success note. |
| **T36** | Existing "mark paid" step. | For an invoiced order the step sends nothing to Square and marks nothing; for an order without an invoice it still runs as before. |
| **T37** | When the job is queued. | Sending a catering order to Square queues the invoice job only when it should get one (not for normal orders, orders paid in full, or while the feature is off). |
| **T38** | Order action. | "Create Square invoice" is offered on catering orders only while on; running it clears an old error and queues the job, or leaves a note saying why nothing was made. |
| **T39** | Builders. | Due date (pickup day in the pickup's timezone, never before today), invoice number, description text (order, store, total, deposit, balance). |
| **T40** | Invoice paid online (Phase 5). | One balance payment is added with Square's payment id and receipt, method "online"; nothing is owed; the order is stamped paid in full; notes say so; status of the website order is not changed; reading the invoice again adds nothing; the plugin makes no payment in Square. |
| **T41** | Paid at the store. | Cash tender is recorded as cash, a tapped card as card at the store (with its payment id), and "Mark as paid" with no payment detail as one "other" payment for the balance. |
| **T42** | Never more than is owed. | A few cents over is recorded as exactly what was owed (no worry raised); a real difference records only what is owed and a note says Square took more; part paid then fully paid adds only the new part; a balance the website already shows paid is not added twice. |
| **T43** | Invoice notices. | A notice is matched to its order by invoice id and only for that order's own seller; the right notice queues a read; the notice's own words are never trusted (Square's invoice is read); a failing read is retried or noted once; feature off does nothing. |
| **T44** | The "pay remaining" link. | Off: exactly as before. On: one stable link that leads to the website pay page before the invoice exists and to the invoice's payment page after; the website pay page has nothing to pay while the invoice is live; recording by hand is refused with a pointer to Square; a payment page that is not on Square's host (or a look-alike) is never followed; a cancelled invoice gives the website pay page back; once paid there is no link. |
| **T45** | Pickup and the completion email. | Picked up in Square with the invoice unpaid does NOT record the balance as paid; the completion email says "paid in full" with each payment only after the invoice is paid; a catering order with no invoice and no prepay journey is unchanged. |
| **T46** | Safety-net check. | Asks about unpaid invoices only (not paid ones, not orders with no invoice), only while on; the fifteen-minute schedule is added and removed with the switch. |
| **T47** | Following the link. | A signed link redirects to where the balance is paid; forged or unsigned goes nowhere; the website's old pay-page link for an invoiced balance goes to the invoice (wrong key: nothing given away); off: does nothing. |
| **T48** | Cancelling the order (Phase 6). | A cancelled order's live invoice is cancelled in Square (Square cancels its order with it), recorded with a note, the website order stays cancelled, and a repeat cancels nothing twice; an invoice Square already cancelled gets no call and no note; a paid invoice is never cancelled (the payment is taken in and a note says to refund in Square); normal orders and orders with no invoice queue nothing. |
| **T49** | The order changes. | Saving with no change queues nothing; a changed total queues a replacement; the replacement cancels the old invoice and its Square order, lets the website order go of the old Square order first, and Square's "old order cancelled" notice then does NOT cancel the website order; a new Square order (new idempotency key, 165.00) and a new invoice (137.50, number WC-n-2) follow; the old invoice stays in the order's history; paying the new one is taken in. |
| **T50** | Limits. | An invoice with a payment on it is never replaced (payment taken in, note says to adjust in Square); after five replacements it stops by itself and says so; an unchanged balance does nothing; a balance that fell to nothing queues a cancel instead, and a manual replacement says nothing is owed. |
| **T51** | Failures while cancelling or replacing. | Square down: retried, no note yet; refused: one note however often it is tried; the old invoice cannot be cancelled during a replacement: the order says to cancel it by hand and the new one is made anyway; interrupted half way: the order remembers what is left to cancel and the next attempt finishes without detaching a second time. |
| **T52** | Coming back and actions. | A cancelled order put back on queues a replacement and ends with a new "-2" invoice; ordinary orders keep exactly their old idempotency key; the order actions (Create, Refresh, Re-issue) appear only where they apply; "Create Square invoice" on a cancelled invoice means a replacement. |
| **T56** | The invoice is made in the same request as the push. | A catering order that owes a balance, sent to Square with the same-request push, already has its invoice (Unpaid, one made, one published) without any queued job running; the job queued by the push afterwards changes nothing; an order paid in full online is sent but gets no invoice; with invoices off the order is sent and nothing is invoiced. |
| **T57** | The whole catering journey. | Deposit paid (pending order with the payment on it) and confirmed by the real route: the order becomes Preparing, is sent to Square and gets its invoice by itself (invoice number `WC-<n>`, title names the order, balance only, deposit as a credit line, Square emails nobody, the pay link is the invoice page); the manager takes the balance in cash on the invoice in Square, the invoice webhook updates the order in the same request (invoice Paid, cash payment on the order, paid in full, nothing made in Square by the website); marked Picked up in Square, nothing is recorded twice and the final email says paid in full. |
| **T58** | A phone number Square refuses. | Square answers INVALID_PHONE_NUMBER when the customer is made: it is asked again without the phone (email kept) and the invoice is made; any other customer error is reported on the order and not retried. |
| **T59** | Split: every step can be repeated. | PayOrder down while settling the ticket: no invoice yet, a second attempt is scheduled, and it then settles the ticket once and makes the invoice; the invoice step failing after the ticket is settled: the retry makes the invoice on the same balance order with no second payment or order; a ticket already settled by an earlier run is recognised; a refused ticket payment is reported and nothing is invoiced; an order with no deposit keeps its invoice on the ticket. |
| **T60** | Store guidance and pickup warning. | The new-order email text names the invoice, the amount owed and where to find the order and the invoice in Square, and is empty for an order with no invoice or a paid one; an order picked up with its invoice unpaid gets a note saying how much is owed; none when the invoice is paid. |
| **T61** | Picked up in Square before the balance is paid. | The website order is held (not completed, no completion email), a note says how much is owed, the store and admin get one proper WooCommerce email (shop header and footer, order details, items, totals, steps; no admin link; amounts as plain dollars), not repeated when Square repeats the notice; paying the invoice completes the order by itself with a note and the hold is cleared; a normal order picked up in Square completes as before. |
| **T62** | Where the balance is named in Square. | The pickup note ends with a paragraph of its own, "COLLECT $x AT PICKUP ON SQUARE INVOICE WC-n" (only while the order will be or is invoiced; never when paid in full or invoices are off); the credit line on the ticket carries no wording. |
| **T63** | Square refuses an unnamed credit line. | It is made again with the short name "Balance due at pickup" and the invoice still goes ahead. |
| **T53** | Existing orders (Phase 7). | Preparing and Ready catering orders that are in Square, owe a balance and have no invoice are "waiting", oldest first; picked-up orders, requests on hold, orders paid in full, normal orders, and orders that already have an invoice are not; an order not in Square yet is counted separately; a batch queues only its size and says how many are left; a store without the invoice permissions is left alone and counted as blocked; the job then makes the invoice for the balance and changes nothing else on the order. |
| **T54** | The invoices page. | The overview lists every store with on/off, connected, ready (or the permissions it lacks), counts per invoice status and orders waiting; failed orders appear under "needs attention" with the reason; the page draws the stores, waiting orders, the batch button and the latest invoices; with no permission it draws nothing; the menu entry exists only while the feature is on. |
| **T55** | Two stores. | A second store with its own seller, location and token: its order, customer, invoice and publish calls carry its own token and location, never the other store's; a notice from one seller finds only that seller's invoice and queues nothing for the other's; reading and payment use the right token and leave the other store's order alone; a store with invoices off gets none; a batch skips a store that is not ready; the overview keeps counts apart. |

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

## 7. Record of the first run (updated 2026-12-14: T25 to T55 added, catering invoices)

Run on the local site on 2026-12-10 with Square simulated: 24 passed, 0 failed, 0 skipped, 228 checks (T21 to T24 are the catering payment rule: no minimum, under $300 paid in full, consent to the upfront payment from $300, pay page wording).
The tests created and deleted 60 temporary orders. No run against staging or a real Square has been made.

Run on 2026-12-14: 31 passed, 0 failed, 0 skipped, 271 checks (T25 to T31 are the catering-invoice foundation). Nothing was sent to a real Square.

Run on 2026-12-14 after Phase 3: 39 passed, 0 failed, 0 skipped, 334 checks (T32 to T39 are the invoice job). The invoice-lab suite also passes (12 tests, 66 checks). Nothing was sent to a real Square.

Run on 2026-12-14 after Phase 5: 47 passed, 0 failed, 0 skipped, 398 checks (T40 to T47 are the payment coming back from the invoice). The invoice-lab suite also passes (12 tests, 66 checks). Nothing was sent to a real Square.

Run on 2026-12-14 after Phase 6: 52 passed, 0 failed, 0 skipped, 452 checks (T48 to T52 are cancelling and replacing invoices). The invoice-lab suite also passes (12 tests, 66 checks). Nothing was sent to a real Square.

Run on 2026-12-14 after Phase 7: 55 passed, 0 failed, 0 skipped, 492 checks (T53 to T55 are existing orders, the invoices page and two stores). The invoice-lab suite also passes (12 tests, 66 checks). Nothing was sent to a real Square.

Run on 2026-12-14 after the same-request fix: 56 passed, 0 failed, 0 skipped, 500 checks.

Run on 2026-12-15 after the webhook now reads the invoice in the same request (T31 and T43 updated) and the whole-journey test T57: 57 passed, 0 failed, 0 skipped, 513 checks.

Run on 2026-12-15 after the phone fix (T58): 58 passed, 0 failed, 0 skipped.

**Design change, 2026-12-15 (split).** The invoice is no longer on the pickup ticket. The ticket is settled by the website deposit (the balance shown as a discount line "Balance due at pickup, see invoice WC-n", an outside payment, PayOrder) so Square lists it in Orders and the store moves it through In progress, Ready and Picked up there; the invoice is on a separate balance order (the same items, the deposit as a discount line, no pickup). Tests T32, T36, T40, T48, T49, T51, T52 and T57 were rewritten for it (rows above that describe "the Square order" now mean the balance order for the invoice, the ticket for the deposit). Run after the change: 60 passed, 0 failed, 0 skipped, 542 checks; invoice lab 13 passed, 77 checks. **Picked up too early (T61, L14):** run after: 63 passed, 0 failed, 0 skipped, 567 checks; invoice lab 14 passed, 82 checks.
