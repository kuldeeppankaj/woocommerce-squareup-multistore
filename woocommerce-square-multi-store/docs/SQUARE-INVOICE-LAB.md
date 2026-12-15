# Square Invoice Lab (catering balance invoices: proof of concept)

Phase 0 and Phase 1 of the "catering orders through the Square Invoices API" work. Nothing here touches checkout,
WooCommerce orders or emails. Normal and catering orders behave exactly as before.

## Decisions taken (client call, 2026-12-14)
- Square sends nothing to the customer (delivery method SHARE_MANUALLY, reminders off). WooCommerce emails stay.
- An invoice is made only when a balance is owed: catering orders from the deposit threshold ($300) up. Orders under
  the threshold are paid in full online and get no invoice. Their completion email says the order is paid.
- Every store is a separate Square account (own OAuth token). The number of stores can grow.
- Square is where the balance is taken when an invoice exists. DECIDED (2026-12-14, "option B"): the "pay remaining
  amount" button in the customer email points to the invoice's Square payment page (`public_url`), not to the
  WooCommerce pay page, for orders that have an invoice. The customer pays on Square; Square's `invoice.payment_made`
  webhook then records the payment in WooCommerce. Square does not let an app mark an invoice paid, so a payment made
  on the WooCommerce pay page would leave the invoice unpaid; that is why the button moves. Orders with no invoice
  (under the threshold, or an invoice that could not be made) keep today's WooCommerce pay page.
- Deposit design: Option B (invoice only the balance, the deposit shown as a discount line) is the design to confirm in
  the sandbox. Option A (full total, deposit + balance requests) stays as the fallback.

## What was added
| File | What |
|---|---|
| `includes/class-wqms-invoice-lab.php` | The test tool (WooCommerce > Square Invoice Lab). Off unless `WQMS_INVOICE_LAB` is true. Sandbox only. |
| `includes/class-wqms-square-api.php` | create/get/publish/cancel/delete/search invoice calls (unused by checkout). |
| `includes/class-wqms-oauth.php` | `invoice_scopes()` and `authorization_scopes()`: INVOICES_READ/WRITE are requested only when the tool is on. `get_scopes()` (and so the health check) is unchanged. |
| `includes/class-wqms.php` | loads the tool. |
| `tests/invoice-lab-unit-tests.php` | L01-L11 against a simulated Square. |

## Phase 0: what is needed before the real run
1. A Square Developer application with a Sandbox test account per store to test (at least two, to test separate accounts).
2. In each sandbox account: subscribe to Invoices Plus only if installments or custom fields will be tested (not needed
   for deposit + balance).
3. In `wp-config.php` add `define( 'WQMS_INVOICE_LAB', true );`, set the plugin to **Sandbox**, then press **Reconnect**
   on the sandbox store so Square grants the two invoice permissions.
4. Open WooCommerce > Square Invoice Lab > "Check". It must show the invoice permissions and an ACTIVE location.

## Phase 1: the experiments (run in this order)
1. Check. 2. Option A (full total, deposit + balance). 3. Option B (balance only, deposit as a discount line).
4. Existing payment (a card payment on the order before invoicing). 5. Record the deposit by API (expected: refused).
6. Edit after publishing. 7. Cancel.
Then do the Dashboard checks listed on the page (filters, search, recording a cash payment, POS, drafts).
Copy the results into the POC report. Remove the constant afterwards.

## Open questions the lab answers
- Can an order that already has a payment be invoiced? (experiment 4)
- Can the deposit be recorded on an invoice by API? (experiment 5; the docs say no)
- Do metadata and pickup changes still work on an invoiced order? (experiment 6; the plugin does this today)
- Which Dashboard filters and searches exist, and does a draft show? (by hand)
- Can the balance be taken by card at the till? (by hand, POS)
- Accounting: with Option B the order total is the balance, so Square sales reports show the discounted sale and the
  deposit as a separate payment. The client should confirm that is acceptable.

## Experiment "Split" (added 2026-12-15)

Question it answers: can the store manage a catering order's pickup status (In progress, Ready, Picked up) in Square's Orders list AND have the balance as a Square invoice? Square lists an order with a pickup only once it is fully paid, so an order that is invoiced for its balance stays unlisted until the balance is paid. The experiment tries two Square orders instead: (1) the pickup ticket, with the full items and the balance taken off as a discount line, so it totals the deposit; the deposit is recorded as an outside payment (not completed), then PayOrder; the pickup is moved to In progress and Ready; (2) a balance order with no pickup (same items, the deposit as a discount line) and its invoice for the balance. Run it in Sandbox, then look in Square: Payments & invoices > Orders (is the ticket listed? can its pickup status be changed there?) and Invoices (is the balance invoice there?). Test L13 covers the tool; only Square can answer the question.

### Revert

Question it answers: when the manager marks Picked up before the balance is paid, can the plugin put the pickup back to Ready inside Square? The experiment makes a paid pickup ticket, moves it In progress, Ready and Picked up, then tries to move it back to Ready and to In progress. The last line ("ANSWER") says YES or NO. A NO means Square keeps Picked up final: the plugin then only holds the website order open and emails the store (built). Test L14 covers the tool; only Square can answer the question.

