# Catering prepay flow: testing and rollout (Phase 9)

Written for: the developer and QA person who will test on staging and switch the new catering journey on for the live site.

**The new journey in one line.** The customer picks a pickup store on the catering form, pays the 25% upfront amount, the order goes to Preparing and into the store's Square, the store moves it through In progress, Ready and Picked up in Square, the balance is taken at the counter, and when Square says Picked up the website records the balance, closes the Square ticket and sends the final email. No one in WP admin does anything.

**Two things nobody has tested yet against a real Square account** (the local site has no Square credentials, so these were only checked against a simulated Square that follows Square's published rules):

1. Whether Square lets the store mark a ticket **Picked up while it is unpaid** (the customer has paid only the upfront amount).
2. Whether the website's way of marking the Square ticket paid (an outside payment, then PayOrder) really leaves the ticket showing **Paid**.

Part 4 of this checklist answers both. Do not go live before it.

---

## 1. Before the first test

- [ ] Back up the plugin and the child theme on staging (copy both folders).
- [ ] Deploy the plugin zip into `wp-content/plugins/` and the theme zip into `wp-content/themes/`. If staging lacks the in-store QR feature, also copy `includes/class-wqms-catering-qr.php`, `assets/js/admin-instore-qr.js` and `assets/js/vendor/`. Do not copy `wqms-square-debug.log.php`.
- [ ] Clear every cache (page cache, CDN, Elementor CSS).
- [ ] Staging runs against the **Square sandbox** or a real test location. Each pickup store is connected under the plugin's store settings. A store connected before the order-sync work must be **reconnected once** so Square grants the permissions the plugin needs (`PAYMENTS_WRITE`, `ORDERS_READ`, `ORDERS_WRITE`).
- [ ] Under WooCommerce > Settings > Payments > Square Multi-Store, switch on **Square order sync**.
- [ ] In the Square Developer dashboard, subscribe the webhook URL shown on that settings page to: `payment.created`, `payment.updated`, `refund.updated`, `oauth.authorization.revoked`, `order.updated`, `order.fulfillment.updated`. Square signs each notice with that exact URL, so copy it exactly (https, no trailing changes).
- [ ] If Square cannot reach staging (a local site, or one behind a password), switch on **Check Square for changes** instead. It looks at Square every couple of minutes, so allow that delay in every Square-to-website step below.
- [ ] Use a test customer email you can read. Check the From name and address in WooCommerce > Settings > Emails.
- [ ] For quick tests, set the reminder to 5 minutes and the cancel time to 15 (see test 4). Put the real values back before go-live.

## 2. Switch on, in this order

1. Square order sync on (already done above).
2. WooCommerce > Settings > Payments > Square Multi-Store > General Settings > **Catering prepay flow** on.
3. Leave **Settle Square when the order is Ready** off. It is for part 4 only.
4. Check WooCommerce > Settings > Emails: the five catering prepay emails exist (reminder, confirmed, paid in full, cancelled, new order for admin). The admin one goes to the site admin email unless you change its recipient.

## 3. Test orders, in order

Run each on a phone and a desktop where the page is customer-facing. Delete or cancel the test orders afterwards.

| # | Do this | You should see |
|---|---------|----------------|
| 1 | Open the catering form | A pickup store choice is shown, with space between the heading, the text and the store cards, and a sensible layout on mobile. Submitting without a store is refused. |
| 2 | Pick a store, submit | The customer goes straight to the pay page. No approval wait, no "request received" email. Order is Pending payment, the pay button says "Pay upfront $X". |
| 3 | Pay the upfront amount with a test card | Order moves to **Preparing**. Customer gets the **confirmed** email (upfront paid, balance due at pickup). The store and admin get their emails. The store's email has the "Manage this order in Square" note. The thank-you page says "Upfront paid" and "$Y due at pickup". The order appears in that store's Square location. |
| 4 | Start an order, do not pay | After the reminder time the customer gets the **reminder** with the pay link. After the cancel time the order is Cancelled and the customer gets the **cancelled** email. The check runs every ten minutes through WP-Cron, so allow up to ten extra minutes. A reminder is only sent while the cancel time is later than the reminder time. |
| 5 | In Square, move the order to In progress | The order stays Preparing on the website (In progress is a Square-side step). Check the order's Square card and the sync log for the update. Note whether any customer email goes out, and tell me if one does. |
| 6 | In Square, move the order to Ready | Website order becomes **Prepared**. The customer's Ready email says to pay the remaining amount at the counter by card, cash or QR code. |
| 7 | Pay the balance at the counter, then mark Picked up in Square | See part 4 for the outcomes. |
| 8 | Pay the upfront amount twice (open the pay link in two tabs, or refresh the thank-you page) | One charge only, one confirmed email, no duplicate Square ticket. |
| 9 | Open the pay link of a cancelled order | It cannot be paid. |

### Order received, then Preparing (prepay orders)

| # | Do this | You should see |
|---|---------|----------------|
| S1 | Pay the upfront amount | Thank-you page, My Account and the confirmation email say **Order received** (progress bar on "Order received"). The order is Preparing in WP admin, and the Square card there shows "Square pickup status: New". |
| S2 | In Square, move the order to **In progress** | The website follows. The customer-facing wording changes to **Preparing**. |
| S3 | Move it to **Ready**, then **Picked up** | Ready for pickup, then Picked up, as before. |
| S4 | A store that goes straight from New to Ready | Order received, then Ready (no Preparing step). |

### Pickup date and time (every catering order)

| # | Do this | You should see |
|---|---------|----------------|
| P1 | Open the catering form | A required "Pickup date and time" field. Clicking it opens a calendar (days before the earliest bookable day are greyed out) and "All times are Australian time (AEDT)" is shown under it. |
| P2 | Pick a day, then a time | The times on that day are listed in 30-minute steps, inside the chosen store's opening hours and none sooner than 24 hours from now (Australian time). A closed day says the store has no pickup times that day. The field then reads for example "Wed, Dec 9, 2026 · 1:00 pm". Changing the store re-checks the chosen time and clears it, with a message, if that store is closed then. Test from a phone and from a device set to a non-Australian timezone: the times are still Australian. |
| P3 | Submit without a date or time | A clear message and no order is created. |
| P4 | Submit a valid pickup | The review step lists the pickup. The order stores it. The invoice PDF shows it and the pickup store. The confirmed, store and admin emails show it. The admin order screen shows "Pickup" (read-only). The thank-you page and My Account order show a "Pickup" row. |
| P5 | Look at the Square ticket | Pickup is scheduled for that date and time and the note reads PICKUP, the date, the time and the store timezone (for example "PICKUP FRI 11 DEC 2026 AT 1:00 AM AEDT"). Square's own pickup field is shown in the timezone of the screen that is looking at it (a laptop set to India time shows IST for the same moment); the note is always the store's time. Check it appears in the store's Square app and moves through In progress, Ready and Picked up as before. If Square refused the schedule, the order note says it was sent as a normal pickup. |
| P6 | Wait until 12 hours before pickup (or set the pickup time of a paid test order to 11 hours ahead) | One reminder email to the customer, with the date, time, store and balance due. No second reminder. None for unpaid, cancelled or picked-up orders. |
| P7 | An order made before this feature | No pickup shown anywhere; the invoice keeps its old "your store will confirm your pickup time" line. |

### Regression (the old behaviour must be untouched)

- [ ] A normal (non-catering) order: pay, status changes, Square sync, emails. Same as before.
- [ ] With **Catering prepay flow** switched off, a new catering order uses the old approval journey (request, admin approval, store assignment, invoice and pay link).
- [ ] A catering order that was already waiting for approval before the switch-on is still handled by the old journey.
- [ ] Orders list: the Order Type column, Normal Orders filter and Direct origin for catering still work.
- [ ] In-store QR for catering still works (if used).

## 4. The Square decision test (the important one)

Use a fresh prepay order, paid upfront. In the Square app or dashboard, take it to Ready. Then try to mark it **Picked up without paying anything in Square**, as the store would.

| What happens in Square | What it means | What to do |
|------------------------|---------------|------------|
| **A. Square allows Picked up.** Within a minute or two the website order becomes **Completed**, shows the balance as paid (method card, cash or other, with a note), and the Square ticket shows **Paid** with the balance as an outside payment. The customer gets one final email saying the order is **paid in full**, and no earlier paid-in-full email. | The journey works as designed. | Keep **Settle Square when the order is Ready** off. Go to part 5. |
| **B. Square refuses** ("order must be paid" or the button is disabled). | Square will not complete a pickup on an unpaid ticket. | Switch **Settle Square when the order is Ready** on and repeat the test with a new order. Now when the store marks Ready, the website records the balance and marks the ticket paid, so Picked up is allowed. The Ready email then tells the customer to pay the remaining amount at the counter. **Tell the store:** Square will show the order as Paid before the balance is collected. They collect the balance at the counter and must **not** also ring it up in Square, or sales reports will double count. |
| **C. Square allows Picked up, but the website does not change** (stays Prepared, or becomes Completed with the balance still owed). | The notice from Square did not arrive, or the website could not write to the ticket. | Check the Square webhook log for failed deliveries and the order's notes and the sync log. Check the store is reconnected with the permissions above. On staging without webhooks, switch on **Check Square for changes**. |
| **D. Website shows Completed and paid, but the Square ticket is not marked Paid.** | The outside payment plus PayOrder sequence did not settle the ticket. The order gets a note saying so. | Send me the order note, the catering log and the Square order id. This is the second unverified point. The "Settle Square when the order is Ready" setting uses the same mark-paid step, so it will not fix this. The step itself would need adjusting. |

Also in this part:

- [ ] Take one order **Picked up** with cash and one with card at the counter. The method on the website's balance row should match (card, cash or other).
- [ ] Mark one ticket Picked up where the amount paid in Square differs from the balance. The website records the balance owed and adds a note about the difference.
- [ ] Final email check: it arrives only after Picked up, never earlier, and only once.

## 5. Email review

For each email (confirmed, reminder, paid in full, cancelled, admin, store, Ready, final Picked up):

- [ ] Opens correctly in Gmail and Outlook and on a phone: buttons readable, spacing and padding fine.
- [ ] Amounts are right: upfront, remaining, total.
- [ ] The plain-text version reads properly.
- [ ] No email is sent twice for one event.

Note: the final customer email subject ("Your order from Manoush & Co is on its way!") is a WooCommerce setting. Change it under WooCommerce > Settings > Emails > Completed order if it should say Picked up.

## 6. Go live

1. [ ] Staging passes parts 3, 4 and 5. The setting for part 4 (off or on) is decided.
2. [ ] Back up the live plugin and theme folders and the database.
3. [ ] Deploy the same two zips. Clear caches.
4. [ ] Live stores are connected to Square **production** and reconnected if their permissions are old. In the Square Developer dashboard, the **production** webhook subscription has the six events above.
5. [ ] Set the live reminder and cancel times (defaults: 60 minutes and 1440 minutes).
6. [ ] Switch on **Square order sync** if not already on. Switch on **Catering prepay flow**. Switch on **Settle Square when the order is Ready** only if staging showed outcome B.
7. [ ] Place one real, small catering order with a real card, run it to Picked up, and check the Square ticket and the emails. Refund through Square afterwards. The website only notes refund events; it does not refund or send refunds to Square.
8. [ ] Brief the store staff (below) before the first real order.
9. [ ] For the first few days, check each morning: unpaid catering orders, orders stuck in Prepared (store forgot Picked up), the sync log and the catering log for errors.

**Brief for store staff:**
- A catering order appears in your Square once the customer has paid the upfront amount.
- Move it In progress, then Ready.
- Collect the remaining balance at the counter (card, cash or QR).
- Only then mark it **Picked up**. That closes the order and sends the customer their final email.
- If your Square shows the order as already Paid at Ready, the balance is still due from the customer. Collect it, but do not ring it up in Square again.
- To cancel or refund an order, do it in Square. The website follows a cancellation and notes it; it does not refund.

## 7. Switch off, if something goes wrong

- Turn **Catering prepay flow** off. New catering orders go back to the approval journey immediately.
- Orders already started on the prepay flow keep their own behaviour (each order is marked), including the reminder and auto-cancel sweep for unpaid ones. They need no manual action, but check them by hand if you want to stop that.
- To stop all Square-to-website changes, turn **Square order sync** off. That also stops the normal journey's Square sync.
- To go back to the old files, restore the backups from step 2 of part 6.

## 8. Not built, by decision (so nobody tests for it)

- Cancellation and refund handling beyond following a cancellation made in Square.
- A "Pay remaining online" button on the thank-you page, and a balance line in the My Account orders list.
- A Square ticket for the remaining amount at the time of the upfront payment (Phase 5). The balance is recorded when the store marks Picked up, or at Ready if the fallback setting is on.

## 9. Edge cases to watch

- The store marks Picked up before collecting the balance (human error): the website records the balance as paid. Recover at the counter or through Square.
- The store forgets Picked up: the order stays Prepared and the customer never gets the final email. Check the Prepared list daily.
- Square webhook failures: the website is slow to follow Square. The optional timed check covers this.
- The store cancels in Square after the customer paid upfront: the website order is cancelled with a note, nothing is refunded. The store refunds in Square. The customer is not emailed. Say if you want a cancellation email here.

## Phase 10: a Square receipt for every online catering payment

Needs "Square order sync" and "Link Square order to payment" on, and "Receipt for each catering payment" on (it is on by default).

| # | Do | Expect |
|---|----|--------|
| R1 | Place a catering order and pay the upfront amount with a test card. | In Square, a new completed and paid order "[CATERING] #N UPFRONT" for the upfront amount, with a **Receipt** number (like au7t), the customer's name, phone and email, a line "Catering order #N: upfront payment (25% of the order)" and the GST included. The WooCommerce order note says "Square receipt: xxxx (link)". |
| R2 | Look at the catering ticket (the one the store prepares). | Unchanged: the full order, status New. Its note ends with "SQUARE RECEIPT xxxx". |
| R3 | Pay the remaining balance from the email link. | A second new order "[CATERING] #N PAID IN FULL" with its own new Receipt number, the line "balance payment, paid in full" and the GST included. The first receipt is not changed. The ticket's note now lists both receipts. |
| R4 | Switch "Receipt for each catering payment" off and pay another upfront. | The payment is made as before: no receipt order. |
| R5 | In Square, check the three orders. | The two receipt orders are Completed (not in the store's queue); only the ticket is in the queue. Their amounts equal the card payments and the GST on the two receipts adds up to the order's GST. |

If a receipt order is missing, open WooCommerce > Square Multi-Store > logs and look for "payment_order_skipped": Square refused the order and the payment went through without it.

## Phase 11: opening hours from Square, ordering cut-off, temporary closure

Before you start: in the Square developer dashboard, make sure the webhook subscription includes **location.updated** (and location.created). Deploy the plugin zip. There is no manual option: every store connected to Square follows its Square location.

| # | Do | Expect |
|---|----|--------|
| H1 | WooCommerce > Square Multi-Store > a store card > Opening hours. Press **Sync now** (or just open the screen again: it checks Square by itself when the hours are more than half a minute old). | The week is listed read-only, written like Square ("7:00 AM–8:00 PM"), with "Last checked with Square on ...". There is no hours table, no Manual option and no JSON. |
| H2 | Press **Preview Square hours**. | The hours Square holds for the location, in the same format, and nothing is changed on the website. |
| H3 | Edit the location's hours in Square (Account & Settings, Business, Locations) and compare. | Without pressing Sync now: within moments (webhook), or on the next page load after about half a minute (the website checks Square when it is opened), the website lists the same hours as Square. Reload the page to see it. The store owner's own screen shows them read-only. |
| H4 | Make Square return no hours for a location, then Sync now. | A warning: Square has no hours; the website keeps the hours it had. |
| H5 | Set "Stop online ordering before closing" to 15. At 15 minutes before a store closes, try to add to the basket. | Blocked with "has stopped taking online orders for now"; the store popup reads "Online ordering has closed for now, store open until ...". Earlier, it reads "Open until 5:00 pm, last online orders 4:45 pm". |
| H6 | As the store owner (My Store > Opening hours), press **Closed for 1 hour**. | The popup says "Temporarily closed, back ..."; add to basket is blocked; Today disappears from the catering pickup calendar for that store. **Reopen now** puts it back at once. |
| H7 | Add a closed date for tomorrow. | Tomorrow shows "Closed today" when it arrives; the catering calendar has no times that day; the store's next opening skips it. |
| H8 | Turn on Test mode. | Every store counts as open again (ordering, labels and catering pickup), whatever the cut-off, closure or closed dates say. |

If the website's hours differ from the Square screen you are looking at: press Sync now. If they still differ, the screen is probably Square Online's own hours, which are separate from the location's business hours and are not available through Square's API.
