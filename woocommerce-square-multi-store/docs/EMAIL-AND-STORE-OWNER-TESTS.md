# Manual test checklist: emails, Square order note, store-owner screen

Check each email in a mail log (WP Mail Logging or a test inbox). Use the Square sandbox.
Turn on **WooCommerce > Settings > Emails > Catering order ready: pay remaining balance** before the
catering paths (it is off by default).

## A. Normal order

| # | Step | Expect |
|---|------|--------|
| A1 | Place an order with a customer note ("no nuts"). | Confirmation email has the item table with **Subtotal, GST, Total** rows. |
| A2 | Look at the Square ticket (POS). | Pickup note: `PAID ONLINE – DO NOT CHARGE. Website order N. CUSTOMER NOTE: no nuts`. |
| A3 | Place an order with a 600-character note. | Square accepts it. Note is cut at 500 characters, the "PAID ONLINE" text stays whole. |
| A4 | Mark the order **Prepared**. | Short email: "ready for pickup from [Store]" plus store address/phone. **No** item table, no customer details. |
| A5 | Mark the order **Completed** (picked up). | Short thank-you. **No** item table. |

## B. Catering, deposit paid online

| # | Step | Expect |
|---|------|--------|
| B1 | Customer submits the catering form. | Customer: thank-you with reference, no invoice. Admin: Order ID, reference, customer name **and email**. |
| B2 | Admin assigns a store, sets the upfront payment, clicks **Approve**. | Customer: "Your catering order is approved." with store name/address/phone/email/ABN, full invoice (items, Subtotal, GST, Total, Upfront, Remaining) and payment links. Sent once. |
| B3 | Customer pays the upfront payment online. | Order moves to Preparing. Customer: **balance email**, with a message, the remaining amount and a **Pay Remaining** button. No Total/Paid table, no items. **No** WooCommerce "order received" email. Store email and Square ticket as before. |
| B4 | Open the Pay Remaining link. | Pay page charges exactly the remaining amount. After paying, nothing is owed. |
| B5 | Mark the order **Prepared**. | Customer: "ready for pickup from [Store]". If money is still owed: Total / Paid so far / Remaining and a Pay Remaining link. If fully paid: no remaining amount. No item table. |
| B6 | Mark **Completed**. | Short thank-you only. |

## C. Catering, pay at store

| # | Step | Expect |
|---|------|--------|
| C1 | Repeat B1 and B2. | Same as B1 and B2. |
| C2 | Customer clicks **Confirm: I will pay at the store**. | Order moves to Preparing. **No balance email.** No WooCommerce "order received" email. |
| C3 | Mark **Prepared**. | Ready-for-pickup email with the remaining summary (nothing paid yet). |
| C4 | Mark **Completed**. | Short thank-you only. |

Also check: a deposit waived by staff and a deposit recorded by staff send **no** balance email.

## D. Store owner screen (My Store > Products)

| # | Step | Expect |
|---|------|--------|
| D1 | Log in as a store owner. | The list has **no price columns**, only Product, Price, **Available for customers to order**. |
| D2 | In the admin, restrict a product to another store only. | That product is **not** on this owner's list. |
| D3 | Untick **Available** on a product and save. It must stay unticked after the page reloads. | Product is no longer sold at the store but stays on the list, unticked, so it can be ticked again. |
| D4 | Tick it again and save. | Sold again. |
| D5 | Post a hidden product ID by hand (browser dev tools) with `wqms_product[ID][available]=1`. | Ignored. Availability unchanged. |
| D6 | Post `wqms_product[ID][regular]=1` for a visible product. | Price unchanged. |

Not covered here: prices a store already has keep applying on the shop until an administrator clears them.

## E. Catering approval email and invoice PDF

Use a catering order that has been approved by an admin (status Pending payment).

| # | Step | Expect |
|---|------|--------|
| E1 | Approve a catering order. | One approval email. Logo, green rule, "Your Catering Order is Approved!", order number and catering ID, **Pay Upfront Payment**, **Track Order**, **Download invoice (PDF)**, store and billing details, plain order table (items ex GST, Subtotal, GST, Order Total, Upfront Payment, Remaining Balance). No images of products, cards or decoration. |
| E2 | Approve the same order again / re-save. | No second approval email (sent once, as before). |
| E3 | Click **Download invoice (PDF)** in the email while logged out. | A one-page PDF downloads: Invoice No (catering ID), Order No, date, store (with ABN if set), Bill to, items, totals, payment status and method. Item totals add up to the subtotal. |
| E4 | Change the `key` in that link, or the `order` number. | "This invoice is not available." (404). Nothing about the order is shown. |
| E5 | Admin: open the catering order. | A **Download Invoice (PDF)** button is in the Catering Details box. It downloads the same PDF without needing a key. |
| E6 | Open a catering order that is **not** approved yet. | No download button. Its invoice link (if guessed) says "not available". |
| E7 | Pay the upfront payment online, then download the PDF again. | Payment status shows "Upfront payment received", method "Online (card)", and the remaining balance is the true amount left. |
| E8 | Choose **Pay at store** and download the PDF. | Status "To be paid at the store", method "Pay at store". |
| E9 | Store with no ABN / phone set. | Those lines are simply left out. No blank labels. |
| E10 | Plain-text version of the approval email (WooCommerce > Emails > Catering invoice > Plain text). | Has the same details plus the "Download invoice (PDF)" link. |
| E11 | Store-owner login, open one of their store's catering orders. | They can download the PDF. They cannot download an order of another store. |
| E12 | Normal (non-catering) orders. | No invoice button, and the normal confirmation email is unchanged. |

Known limits: the PDF always shows the order as it is now (it is built when opened, nothing is stored). The logo must be a PNG or JPG; an SVG logo is replaced by the site name in the PDF. A pickup date/time is not captured for catering orders, so the PDF and email show the estimated preparation time.

## F. In-Store Payment QR and Square "Paid"

| # | Do this | Expect |
|---|---|---|
| F1 | Open an approved catering order (Pending Payment, deposit owed). | "In-Store Payment QR" box: QR and "Scan to pay upfront payment: $X". |
| F2 | Scan it with a phone (guest order). | Opens the order's pay page for exactly that amount. No login. |
| F3 | Same, order belonging to a registered customer, phone not logged in (and again logged in as a different account). | Opens the pay page directly: no login form, no "cannot be paid for". A wrong or missing key still fails. |
| F3b | Scan the QR (or use the email Pay Now link) for a catering order placed more than 10 minutes ago, as a visitor who is not logged in. | Lands on the pay page with the Square card fields. No "verify your email" prompt. An ordinary order's pay page still asks. |
| F4 | Pay the upfront payment, reload the order. | Box says "Scan to pay remaining balance: $X" (the true amount left). |
| F5 | Click Refresh after recording a payment in the Payments box. | Label and QR update without reloading. |
| F6 | Order On Hold, cancelled, or Pending with no deposit. | "No payment can be taken online yet." and no QR. |
| F7 | Fully paid order. | "Order is fully paid. No QR code needed." and no QR. |
| F8 | Store owner login, own store's order / another store's order. | Sees the box on their own; cannot open the other's order at all. |
| F9 | Pay the balance by scanning the QR (all payments online). | The Square order becomes Paid; it shows a 100% discount "Paid in full online". Debug log has MARK_PAID lines ending DONE. |
| F10 | Pay the balance in cash (Record Payment) after an online deposit. | The Square order becomes Paid, with the discount "Upfront payment already received" and an external payment for the cash. |

Known limits: the pay-order step for an all-online payment is new and not yet confirmed against Square; if Square refuses it the order stays Unpaid and the order note and MARK_PAID log give the reason.
