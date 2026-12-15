# Catering orders through Square Invoices: proof-of-concept report

Date: 14 December 2026. Tested in the Square Sandbox (account "Padstow - Alma Road", Australia, AUD) with the
Square Invoice Lab built into the plugin. No live data, no WooCommerce order and no customer email was involved.

## Result: GO
Catering orders that owe a balance can be given a Square invoice. Store managers then find them in Square under
Payments and invoices > Invoices, with the amount still owed. This solves the original problem (unpaid catering orders
are not visible in Square's Orders list).

## How it will work
1. A customer places a catering order of $300 or more and pays the 25% deposit on the website, as today.
2. The plugin sends the order to Square as today, but the Square order lists all the items and a discount line
   "Deposit paid online", so its total is the balance still owed.
3. The plugin creates and publishes a Square invoice for that balance. Square sends nothing to the customer.
4. The manager finds the invoice in Square (list, search, customer page), and collects the balance when the customer
   collects the order ("Take a payment" by card, or "Mark as paid" for cash or other).
5. Square tells the plugin the invoice is paid; WooCommerce records the payment and completes the order. The customer's
   completion email says the order is paid.
6. Orders under $300 are paid in full online and get no invoice. Normal orders are not changed at all.

## What the sandbox proved
| Question | Answer |
|---|---|
| Can an invoice be created and published for a catering order, silently? | Yes. Nothing is emailed. |
| Does the manager see it in Square? | Yes, in Invoices at once, status Unpaid with a due date; also on the customer's page ("Outstanding"). |
| Does it show the items, GST, customer, pickup date, amount owed? | Yes. |
| Can the deposit be recorded on the invoice by the plugin? | No. Square refuses ("owned by another application"). |
| Can the deposit sit on the Square order as a payment? | No. Square needs a payment on an order to equal the whole order total. |
| Option A (invoice the full total with a deposit line) | Works, but the deposit line stays "Unpaid" in Square although the customer paid it online. Rejected. |
| Option B (invoice the balance only, deposit shown as a discount) | Works and shows the right amount owed. Chosen. |
| Can the plugin still update the order's notes and pickup after the invoice exists? | Yes (metadata and pickup time accepted). |
| What happens when an invoice is cancelled? | The invoice and its Square order and pickup are cancelled. |
| Can items be changed after publishing? | Square's documentation says no (cancel and recreate). The sandbox test of this was inconclusive because of a test fault, now fixed; to be confirmed. |

## Points the client must know or confirm
1. **GST on the invoice.** On Option B the invoice shows GST included on the balance only (for a $450 order, $30.68
   instead of $40.91). The customer's full tax invoice remains the WooCommerce PDF. Confirm with the accountant.
2. **Sales reports in Square.** The Square order is the balance, so Square's sales reports show the discounted sale,
   and the deposit appears only as its own payment.
3. **Balance paid on the website.** The "pay remaining amount" button in the customer email will open the invoice's
   Square payment page (Square cannot be told by the plugin that an invoice was paid elsewhere). Orders with no
   invoice keep the WooCommerce pay page.
4. **The WooCommerce "record store payment" box** is not used for an order that has an invoice: the balance is
   recorded in Square, and WooCommerce follows.
5. **Each store reconnects once** so Square grants the invoice permissions (separate Square accounts, so this is per store).
6. **Cancelling an invoice cancels the Square order.** Changing an order's items means cancelling the invoice and creating
   a new one. The plugin must not treat its own cancellation as a customer cancellation.

## Not yet tested (to be done in the build phases)
- Invoice paid in Square and the notification back to WooCommerce (needs a staging site Square can reach).
- Square's invoice search by number and customer name, the filter list, and the Orders list.
- Card payment at the till from the invoice (Point of Sale).
- A second store's account (separate token): expected to behave the same.
