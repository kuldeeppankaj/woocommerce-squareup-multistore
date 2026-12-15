# Catering orders as Square invoices: set-up, testing on staging, going live

**What it does.** A catering order that still owes a balance (25% paid online at checkout, order total of $300 or more) appears in Square as **two records**:

- **The pickup ticket**, in **Payments and invoices > Orders**. It is already paid by the website deposit (the balance is shown as the discount line "Balance due at pickup, see invoice WC-N"). The store moves it through **In progress, Ready and Picked up there**, and the website follows by itself (the customer is emailed as before).
- **The balance invoice** `WC-N`, in **Payments and invoices > Invoices**. It shows the balance only (the deposit appears as the line "Deposit paid online (#N)"). The store takes the remaining payment on this invoice, by any method. Square sends the customer nothing. The customer's "Pay remaining" button opens the invoice's Square payment page.

When the balance is paid (online, or at the counter), the website order is brought up to date and the completion email says "paid in full". Nobody has to change a status in WordPress.

**What it never does.** Normal (non-catering) orders are never touched. Catering orders paid in full online (under $300) get no invoice. Nothing is sent to Square from a page load; everything happens in background jobs.

Allow about 20 minutes per store, plus the staging check once.

## 1. Before you start

- Catering orders already reach Square (**Square order sync** is on and the store is connected). Invoices need it.
- Square accounts are set up as in `SQUARE-ACCOUNTS-ROLLOUT.md` (one application per Square business; webhooks subscribed).
- You can sign in to **each** store's Square business. The seller must approve two new permissions, so each store is reconnected once.
- Decide the first store to switch on. Switch stores on one at a time.

## 2. Turn it on (per store)

1. **WooCommerce > Settings > Payments > Square Multi-Store > General Settings** (next to Square order sync): tick **Square invoices for catering**. Save. This is the site-wide master switch; on its own it changes nothing, because each store also has its own switch.
2. **Pickup Stores >** the store **> Square** section: tick **Catering invoices** for this store. Save.
3. On the same card press **Disconnect**, then **Connect to Square**, signed in as that store's business, and **approve every permission** (the two new ones are *Read invoices* and *Write invoices*). Reconnecting only asks for them while the switch is on, which is why the switch comes first.
4. Press **Check connection**. The health panel must show **Invoice permissions** green. If it is red, the seller did not approve them: reconnect and approve.
5. **Webhooks.** In the Square Developer Console, for that business's application, open **Webhooks > Subscriptions** and tick the eight invoice events: `invoice.created`, `invoice.published`, `invoice.updated`, `invoice.payment_made`, `invoice.scheduled_charge_failed`, `invoice.canceled`, `invoice.refunded`, `invoice.deleted`. (The account's editor in Square Accounts lists the events to tick; they show only while the switch is on.) Without them nothing breaks: the plugin also asks Square about unpaid invoices every 15 minutes.
6. Open **WooCommerce > Square invoices**. The store must say **Ready**.

## 3. Staging checklist

Use test catering orders (Sandbox first if you have a test business, then a real one with a tiny order).

| # | Do this | Expected |
|---|---|---|
| 1 | Place a catering order of $300 or more and pay the 25% deposit | Order is Processing; the order screen shows the deposit and the balance owed. |
| 2 | Nothing to do: paying the deposit makes the order **Preparing** and sends it to Square by itself (if you add an order by hand, move it to Preparing) | Within seconds the order has a **Square invoice** row (Unpaid) and order notes; in Square, **Orders** lists the ticket as paid with an unnamed credit under Square's own "Discount" heading (the pickup note, last paragraph, says "COLLECT $x AT PICKUP ON SQUARE INVOICE WC-<n>"), and **Invoices** shows `WC-<order number>` for the balance, due on the pickup date, with the line "Deposit paid online". |
| 2b | In Square Orders, set the ticket to **In progress**, then **Ready** | The website order stays Preparing, then becomes Ready for pickup (the customer gets the Ready email). The balance is still owed. |
| 2c | (Optional) Mark the order **Picked up** in Square BEFORE paying the invoice | The website order stays as it is (not Completed, no completion email), a note says the balance is owed, and the store and admin get one email (WooCommerce > Settings > Emails > "Catering order picked up, balance unpaid (store)"). Then take the balance on the invoice: the order completes by itself and the customer gets the paid-in-full email. |
| 3 | Check the customer's inbox | Nothing from Square. |
| 4 | Press **Pay remaining** (customer view or email link) | Opens the invoice's Square page; pay with a test card. |
| 5 | Square's payment notice updates the order within seconds; if it does not, press **Check unpaid invoices now** | The order shows the balance paid, the invoice row says Paid, the completion email says paid in full. |
| 6 | Second order: instead, in Square open the invoice and **record a payment** (cash) | Same result as 5; the payment is shown as cash. |
| 7 | Third order: cancel the order in WooCommerce | The invoice and its balance order are cancelled in Square (a note says so). The paid pickup ticket stays in Square for the store to cancel and refund. |
| 8 | Fourth order: edit the order so the total changes (add a line) before the balance is paid | The old invoice is replaced by a new one for the new balance (`WC-<n>-2`); the old pay link goes to the new invoice. |
| 9 | Fifth order: cancel the invoice in Square | Only the invoice (and its balance order) is cancelled; the website order and the ticket are not. "Create Square invoice" on the order makes a new one. |
| 10 | A catering order under $300 paid in full | No invoice. |
| 11 | A normal order | No invoice, nothing changed. |
| 12 | Open WooCommerce > Square invoices | Counts per status match; nothing under "Needs attention". |
| 13 | Orders that were already Preparing/Ready before you switched it on | Listed under "Open orders waiting for an invoice"; press **Create invoices for these orders**. They get invoices 25 at a time. |
| 14 | Second store (if on): repeat 1 to 5 | Its invoice appears in **its own** Square business, never the other's. |

## 4. Going live

1. Upload the plugin files and restart PHP / clear opcache (a stale copy on the server is the most common reason a fix "doesn't work").
2. Do section 2 for **one** live store. Place one real small catering order or use an existing one and follow it through checklist 2 to 5.
3. Watch **WooCommerce > Square invoices** and **Sync Log** for a day. Then repeat for the next store.
4. Tell the store managers (below).

### What to tell store managers

- A catering order that still owes a balance appears in Square under **Payments and invoices > Invoices** as `WC-<order number>`, due on the pickup date.
- To take the balance at the counter, **record the payment on the invoice in Square** (cash, card on the terminal or other). Do not ring the order up as a separate sale, and do not record it on the website as well: the website updates itself.
- **Do not cancel the invoice unless you want the order cancelled.** Cancelling the invoice in Square cancels the website order.
- Do not edit the invoice's amounts in Square. If the order must change, change it on the website order; the invoice is replaced automatically.
- The customer receives nothing from Square.

## 5. What each message means

| What you see | Meaning | What to do |
|---|---|---|
| Square invoices page: store **Not ready**, "needs INVOICES_READ / INVOICES_WRITE" | The seller did not approve the invoice permissions, or the store connected before the switch was on. | Reconnect the store and approve everything. |
| Order row **Failed**: "no email address" | The invoice needs the customer's email to attach the invoice to a Square customer. | Add the billing email on the order, then **Create Square invoice** (order action). |
| Failed: "not in Square yet" / no Square order id | The order has not been sent to Square. | Move it to Preparing, or use the order action **Send to Square**; the invoice follows. |
| Failed: INVALID_PHONE_NUMBER | Square refused the phone on the order (found on staging, order 8283). Fixed: the customer is now made without the phone. | Update the plugin, then **Create Square invoice** on the order. |
| Failed: Square HTTP 401 | Token revoked or expired. | Reconnect the store. |
| Failed: HTTP 403 / INSUFFICIENT_SCOPES | Missing invoice permission. | Reconnect and approve. |
| Failed: the Square order is not open / already has a payment | The order was already settled in Square (for example the old "mark paid" step or a counter sale). | Check Square; if the balance is truly paid, nothing more is needed. |
| Failed: total differs from the balance | Tax rounding could not be reconciled (more than 5 cents). | Note the order and send the details to the developer. |
| Note "cancelled the invoice because the order changed" | The order total changed, so the invoice was replaced. | Nothing. |
| Order is in Square but has no invoice and no "Failed" row | The order reached Square before the invoice switches (site-wide and store) were on and the store was reconnected, or an older plugin copy is running. | Check both switches, reconnect, restart PHP, then use order action **Create Square invoice** or the batch button on WooCommerce > Square invoices. The order's log (Sync Log) says "No Square invoice: ..." with the reason. |
| Invoice stuck **Unpaid** though the customer paid | The webhook did not arrive. | **Check unpaid invoices now** on the Square invoices page, or order action **Refresh Square invoice**. The 15-minute check also catches it. |

## 6. Turning it off, and rolling back

- **Stop invoicing for one store:** untick **Catering invoices** on that store's card. New orders get no invoice. Invoices that already exist keep being followed (payments, cancellation, replacement), so nothing is left dangling.
- **Master switch off (site-wide):** all invoice handling stops, including following existing invoices and the invoice link for "Pay remaining" (it goes back to the normal website payment page). Before doing this, **let every open invoice be paid or cancel it in Square**, otherwise a customer could pay twice (once on the website, once on the invoice). Use WooCommerce > Square invoices, "Latest invoices", to see what is still Unpaid.
- Nothing in the data is deleted when switching off. Switching on again resumes where it left off.
- The permissions already granted to Square stay granted; revoking them is done in Square.

## 7. Known limits (explained to the client)

- Square cannot be stopped from marking a pickup Picked up while the invoice is unpaid (the ticket is paid there). The website holds the order open and emails the store instead; it completes by itself once the balance is paid. The "Revert" experiment in the Invoice Lab shows whether Square allows putting a Picked up back.
- One invoice per order and no changes to items after publishing: a changed order means cancel and recreate (automatic here; it gets the number `WC-<n>-2` and so on, at most 5 times by itself).
- A Square invoice cannot be partly paid by the plugin: the whole balance is one request. Partial payments recorded in Square by the manager are followed; the order shows what is still owed.
- The same items appear on both Square orders (ticket and balance order), so Square's item reports count them twice; net sales and GST add up correctly (the ticket carries the tax on the deposit, the invoice the tax on the balance).
- If the order total changes after the ticket was settled, the invoice is replaced for the new balance but the ticket keeps its original items: edit it in Square if that matters.
- Square's custom fields and instalment plans need a paid Square Invoices Plus subscription and are not used.
- Square reports show the sale net of the deposit credit on the invoice order (Option B, agreed). Open for the client to confirm: how GST appears on a balance-only invoice.

## 8. Final checks run on 2026-12-14

| Check | Result |
|---|---|
| `php tests/order-sync-unit-tests.php` | 55 passed, 0 failed, 492 checks (T25 to T55 cover invoices) |
| `php tests/invoice-lab-unit-tests.php` | 12 passed, 66 checks |
| `php tests/hours-unit-tests.php` | all passed |
| `php -l` on every plugin file | clean |
| Local pages (home, login, catering, cart, checkout) | load, no PHP errors |

Not tested against live Square from this environment: cancelling or deleting an invoice, refunds of invoice payments, webhook delivery, and a real second store. Checklist 7, 9, 13 and 14 above cover exactly these on staging.
