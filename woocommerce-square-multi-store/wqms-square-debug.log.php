<?php exit; // WQMS debug log. Do not remove this line; it keeps the log private. ?>
2026-12-15 10:32:05 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13366 made for order 13366. (square ref INV25)
2026-12-15 10:32:06 UTC [frontend] order=13367 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:06 UTC [frontend] order=13367 PUSH_JOB_STARTED INFO Order 13367 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:06 UTC [frontend] order=13367 PUSH_SENDING INFO Order 13367 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13367 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:06 UTC [frontend] ORDER_CREATED INFO Order 13367 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:32:06 UTC [frontend] order=13367 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:06 UTC [frontend] order=13367 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:06 UTC [frontend] order=13367 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:06 UTC [frontend] order=13367 INVOICE_QUEUED INFO Order 13367 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:06 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13367 made for order 13367. (square ref INV26)
2026-12-15 10:32:06 UTC [frontend] order=13368 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:06 UTC [frontend] order=13368 PUSH_JOB_STARTED INFO Order 13368 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:06 UTC [frontend] order=13368 PUSH_SENDING INFO Order 13368 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13368 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:06 UTC [frontend] ORDER_CREATED INFO Order 13368 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:32:06 UTC [frontend] order=13368 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:06 UTC [frontend] order=13368 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:06 UTC [frontend] order=13368 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:06 UTC [frontend] order=13368 INVOICE_QUEUED INFO Order 13368 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:06 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13368 made for order 13368. (square ref INV27)
2026-12-15 10:32:06 UTC [frontend] INVOICE_CANCELLED INFO Square invoice WC-13368 cancelled for order 13368. (square ref INV27)
2026-12-15 10:32:07 UTC [frontend] order=13369 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:07 UTC [frontend] order=13369 PUSH_JOB_STARTED INFO Order 13369 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:07 UTC [frontend] order=13369 PUSH_SENDING INFO Order 13369 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13369 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:07 UTC [frontend] ORDER_CREATED INFO Order 13369 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:32:07 UTC [frontend] order=13369 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:07 UTC [frontend] order=13369 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:07 UTC [frontend] order=13369 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:07 UTC [frontend] order=13369 INVOICE_QUEUED INFO Order 13369 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:07 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13369 made for order 13369. (square ref INV28)
2026-12-15 10:32:07 UTC [frontend] order=13369 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 10:32:07 UTC [frontend] order=13369 INVOICE_LIFECYCLE_ERROR ERROR Order 13369 (store "test-store", environment "sandbox", status "cancelled"): Could not cancel the invoice, attempt 1, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try later.]
2026-12-15 10:32:07 UTC [frontend] INVOICE_CANCELLED INFO Square invoice WC-13369 cancelled for order 13369. (square ref INV28)
2026-12-15 10:32:08 UTC [frontend] order=13370 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:08 UTC [frontend] order=13370 PUSH_JOB_STARTED INFO Order 13370 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:08 UTC [frontend] order=13370 PUSH_SENDING INFO Order 13370 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13370 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:08 UTC [frontend] ORDER_CREATED INFO Order 13370 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:32:08 UTC [frontend] order=13370 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:08 UTC [frontend] order=13370 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:08 UTC [frontend] order=13370 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:08 UTC [frontend] order=13370 INVOICE_QUEUED INFO Order 13370 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:08 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13370 made for order 13370. (square ref INV29)
2026-12-15 10:32:08 UTC [frontend] order=13370 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 10:32:08 UTC [frontend] order=13370 INVOICE_LIFECYCLE_ERROR ERROR Order 13370 (store "test-store", environment "sandbox", status "cancelled"): Could not cancel the invoice, attempt 1, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=Not allowed.]
2026-12-15 10:32:08 UTC [frontend] order=13370 INVOICE_LIFECYCLE_ERROR ERROR Order 13370 (store "test-store", environment "sandbox", status "cancelled"): Could not cancel the invoice, attempt 1, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=Not allowed.]
2026-12-15 10:32:08 UTC [frontend] order=13371 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:08 UTC [frontend] order=13371 PUSH_JOB_STARTED INFO Order 13371 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:08 UTC [frontend] order=13371 PUSH_SENDING INFO Order 13371 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13371 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:08 UTC [frontend] ORDER_CREATED INFO Order 13371 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:32:08 UTC [frontend] order=13371 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:08 UTC [frontend] order=13371 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:08 UTC [frontend] order=13371 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:08 UTC [frontend] order=13371 INVOICE_QUEUED INFO Order 13371 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:09 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13371 made for order 13371. (square ref INV30)
2026-12-15 10:32:09 UTC [frontend] order=13371 INVOICE_QUEUED INFO Order 13371 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:09 UTC [frontend] order=13372 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:09 UTC [frontend] order=13372 PUSH_JOB_STARTED INFO Order 13372 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:09 UTC [frontend] order=13372 PUSH_SENDING INFO Order 13372 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13372 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:09 UTC [frontend] ORDER_CREATED INFO Order 13372 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:32:09 UTC [frontend] order=13372 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:09 UTC [frontend] order=13372 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:09 UTC [frontend] order=13372 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:09 UTC [frontend] order=13372 INVOICE_QUEUED INFO Order 13372 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:09 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13372 made for order 13372. (square ref INV31)
2026-12-15 10:32:09 UTC [frontend] order=13372 INVOICE_QUEUED INFO Order 13372 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:10 UTC [frontend] order=13373 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:10 UTC [frontend] order=13373 PUSH_JOB_STARTED INFO Order 13373 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:10 UTC [frontend] order=13373 PUSH_SENDING INFO Order 13373 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13373 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:10 UTC [frontend] ORDER_CREATED INFO Order 13373 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:32:10 UTC [frontend] order=13373 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:10 UTC [frontend] order=13373 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:10 UTC [frontend] order=13373 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:10 UTC [frontend] order=13373 INVOICE_QUEUED INFO Order 13373 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:10 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13373 made for order 13373. (square ref INV32)
2026-12-15 10:32:10 UTC [frontend] order=13373 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 10:32:10 UTC [frontend] INVOICE_CANCELLED INFO Square invoice WC-13373 cancelled for order 13373. (square ref INV32)
2026-12-15 10:32:10 UTC [frontend] order=13373 STATUS_CHANGED Status "cancelled" -> "processing" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 10:32:10 UTC [frontend] order=13373 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 10:32 UTC | deposit_meta="27.50" approved_at="1797330730" via="" | sync_state="synced" square_order_id="SQ1" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 10:32:10 UTC [frontend] order=13373 CATERING_UNCOVERED_TRANSITION WARNING Order 13373 (store "test-store", environment "sandbox", status "processing"): Moved from "cancelled" to Preparing. Only Pending Payment or On Hold trigger the Square push, so this order was NOT sent to Square. Use "Send to Square".
2026-12-15 10:32:10 UTC [frontend] order=13373 INVOICE_QUEUED INFO Order 13373 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:10 UTC [frontend] order=13373 PUSH_JOB_STARTED INFO Order 13373 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:10 UTC [frontend] order=13373 PUSH_JOB_SKIPPED WARNING Order 13373 (store "test-store", environment "sandbox", status "processing"): Square push job did nothing: order sync on=yes, order found=yes, syncable=yes, already in Square=yes.
2026-12-15 10:32:10 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13373-2 made for order 13373. (square ref INV33)
2026-12-15 10:32:11 UTC [frontend] order=13376 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:11 UTC [frontend] order=13376 PUSH_INLINE INFO Order 13376 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 10:32:11 UTC [frontend] order=13376 PUSH_JOB_STARTED INFO Order 13376 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:11 UTC [frontend] order=13376 PUSH_SENDING INFO Order 13376 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13376 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:11 UTC [frontend] ORDER_CREATED INFO Order 13376 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:32:11 UTC [frontend] order=13376 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:11 UTC [frontend] order=13376 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:11 UTC [frontend] order=13376 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:11 UTC [frontend] order=13376 INVOICE_QUEUED INFO Order 13376 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:11 UTC [frontend] order=13376 INVOICE_INLINE INFO Order 13376 (store "test-store", environment "sandbox", status "processing"): Making the Square invoice now, in the same request.
2026-12-15 10:32:11 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13376 made for order 13376. (square ref INV34)
2026-12-15 10:32:11 UTC [frontend] order=13376 INVOICE_JOB_SKIPPED INFO Order 13376 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: The order already has a Square invoice.
2026-12-15 10:32:12 UTC [frontend] order=13377 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:12 UTC [frontend] order=13377 PUSH_INLINE INFO Order 13377 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 10:32:12 UTC [frontend] order=13377 PUSH_JOB_STARTED INFO Order 13377 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:12 UTC [frontend] order=13377 PUSH_SENDING INFO Order 13377 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13377 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:12 UTC [frontend] ORDER_CREATED INFO Order 13377 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:32:12 UTC [frontend] order=13377 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:12 UTC [frontend] order=13377 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 10:32:12 UTC [frontend] order=13377 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 10:32:12 UTC [frontend] order=13377 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 10:32:12 UTC [frontend] order=13377 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 10:32:12 UTC [frontend] order=13377 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 10:32:12 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13377 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ1)
2026-12-15 10:32:12 UTC [frontend] order=13377 INVOICE_SKIPPED INFO Order 13377 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 10:32:12 UTC [frontend] order=13378 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:12 UTC [frontend] order=13378 PUSH_INLINE INFO Order 13378 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 10:32:12 UTC [frontend] order=13378 PUSH_JOB_STARTED INFO Order 13378 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:12 UTC [frontend] order=13378 PUSH_SENDING INFO Order 13378 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13378 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:12 UTC [frontend] ORDER_CREATED INFO Order 13378 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:32:12 UTC [frontend] order=13378 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:12 UTC [frontend] order=13378 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:12 UTC [frontend] order=13378 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:12 UTC [frontend] order=13379 CONFIRM Confirming via "deposit": moving Pending Payment to Preparing.
2026-12-15 10:32:13 UTC [frontend] order=13379 ON_PREPARING_ENTERED The Preparing hook ran for this catering order.
2026-12-15 10:32:13 UTC [frontend] order=13379 CATERING_PREPARING INFO Order 13379 (store "test-store", environment "sandbox", status "processing"): Catering order reached Preparing (confirmed via "deposit"). Order sync on: yes. Store found: yes.
2026-12-15 10:32:13 UTC [frontend] order=13379 PUSH_INLINE INFO Order 13379 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 10:32:13 UTC [frontend] order=13379 PUSH_JOB_STARTED INFO Order 13379 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:13 UTC [frontend] order=13379 PUSH_SENDING INFO Order 13379 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13379 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:13 UTC [frontend] ORDER_CREATED INFO Order 13379 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:32:13 UTC [frontend] order=13379 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:13 UTC [frontend] order=13379 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:13 UTC [frontend] order=13379 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:13 UTC [frontend] order=13379 INVOICE_QUEUED INFO Order 13379 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:13 UTC [frontend] order=13379 INVOICE_INLINE INFO Order 13379 (store "test-store", environment "sandbox", status "processing"): Making the Square invoice now, in the same request.
2026-12-15 10:32:13 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13379 made for order 13379. (square ref INV35)
2026-12-15 10:32:13 UTC [frontend] order=13379 STATUS_CHANGED Status "pending" -> "processing" (caused by WQMS_Catering_Payment::confirm).
2026-12-15 10:32:13 UTC [frontend] order=13379 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 10:32 UTC | deposit_meta="27.50" approved_at="1797330732" via="deposit" | sync_state="synced" square_order_id="SQ1" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 10:32:13 UTC [frontend] order=13379 PULL_NO_CHANGE Square shows the pickup as "RESERVED" and the order is "processing": it is already there or further on, so nothing changed.
2026-12-15 10:32:13 UTC [frontend] order=13379 STATUS_CHANGED Status "processing" -> "prepared" (caused by WQMS_Order_Sync::apply_active_state).
2026-12-15 10:32:13 UTC [frontend] order=13379 MARK_PAID record_payment: cash 82.5 recorded (status completed); sending the update to Square.
2026-12-15 10:32:13 UTC [frontend] order=13379 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 10:32:13 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13379. (square ref SQ1)
2026-12-15 10:32:13 UTC [frontend] order=13379 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 10:32:13 UTC [frontend] order=13379 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 10:32:13 UTC [frontend] order=13379 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 10:32:13 UTC [frontend] order=13379 STATUS_CHANGED Status "prepared" -> "completed" (caused by WQMS_Order_Sync::apply_active_state).
2026-12-15 10:32:14 UTC [frontend] order=13380 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:14 UTC [frontend] order=13380 PUSH_JOB_STARTED INFO Order 13380 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:14 UTC [frontend] order=13380 PUSH_SENDING INFO Order 13380 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13380 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:14 UTC [frontend] ORDER_CREATED INFO Order 13380 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:32:14 UTC [frontend] order=13380 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:14 UTC [frontend] order=13380 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:14 UTC [frontend] order=13380 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:14 UTC [frontend] order=13380 INVOICE_QUEUED INFO Order 13380 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:14 UTC [frontend] order=13380 INVOICE_CUSTOMER_NO_PHONE INFO Order 13380 (store "test-store", environment "sandbox", status "processing"): Square did not accept the phone number on the order, so the Square customer is made without it (the invoice goes by email).
2026-12-15 10:32:14 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13380 made for order 13380. (square ref INV36)
2026-12-15 10:32:14 UTC [frontend] order=13381 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:14 UTC [frontend] order=13381 PUSH_JOB_STARTED INFO Order 13381 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:14 UTC [frontend] order=13381 PUSH_SENDING INFO Order 13381 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13381 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:14 UTC [frontend] ORDER_CREATED INFO Order 13381 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:32:14 UTC [frontend] order=13381 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:14 UTC [frontend] order=13381 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:14 UTC [frontend] order=13381 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:14 UTC [frontend] order=13381 INVOICE_QUEUED INFO Order 13381 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:14 UTC [frontend] order=13381 INVOICE_ERROR_DETAIL ERROR Order 13381 (store "test-store", environment "sandbox", status "processing"): Invoice step "find the customer in Square" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/INVALID_EMAIL_ADDRESS detail=Bad email.]
2026-12-15 10:32:14 UTC [frontend] INVOICE_FAILED ERROR Square invoice (find the customer in Square) for order 13381 stopped (fail): INVALID_REQUEST_ERROR/INVALID_EMAIL_ADDRESS Bad email.
2026-12-15 10:32:15 UTC [frontend] order=13382 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:15 UTC [frontend] order=13382 PUSH_JOB_STARTED INFO Order 13382 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:15 UTC [frontend] order=13382 PUSH_SENDING INFO Order 13382 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13382 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:15 UTC [frontend] ORDER_CREATED INFO Order 13382 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:32:15 UTC [frontend] order=13382 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:15 UTC [frontend] order=13382 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:15 UTC [frontend] order=13382 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:15 UTC [frontend] order=13382 INVOICE_QUEUED INFO Order 13382 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:15 UTC [frontend] order=13382 INVOICE_ERROR_DETAIL ERROR Order 13382 (store "test-store", environment "sandbox", status "processing"): Invoice step "settle the pickup ticket" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try later.]
2026-12-15 10:32:15 UTC [frontend] INVOICE_RETRY WARNING Square invoice (settle the pickup ticket) for order 13382 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Try later.
2026-12-15 10:32:15 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13382 made for order 13382. (square ref INV37)
2026-12-15 10:32:15 UTC [frontend] order=13383 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:15 UTC [frontend] order=13383 PUSH_JOB_STARTED INFO Order 13383 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:15 UTC [frontend] order=13383 PUSH_SENDING INFO Order 13383 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13383 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:15 UTC [frontend] ORDER_CREATED INFO Order 13383 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:32:15 UTC [frontend] order=13383 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:15 UTC [frontend] order=13383 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:15 UTC [frontend] order=13383 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:15 UTC [frontend] order=13383 INVOICE_QUEUED INFO Order 13383 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:15 UTC [frontend] order=13383 INVOICE_ERROR_DETAIL ERROR Order 13383 (store "test-store", environment "sandbox", status "processing"): Invoice step "create the invoice" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try later.]
2026-12-15 10:32:15 UTC [frontend] INVOICE_RETRY WARNING Square invoice (create the invoice) for order 13383 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Try later.
2026-12-15 10:32:15 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13383 made for order 13383. (square ref INV38)
2026-12-15 10:32:16 UTC [frontend] order=13384 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:16 UTC [frontend] order=13384 PUSH_JOB_STARTED INFO Order 13384 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:16 UTC [frontend] order=13384 PUSH_SENDING INFO Order 13384 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13384 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:16 UTC [frontend] ORDER_CREATED INFO Order 13384 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:32:16 UTC [frontend] order=13384 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:16 UTC [frontend] order=13384 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:16 UTC [frontend] order=13384 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:16 UTC [frontend] order=13384 INVOICE_QUEUED INFO Order 13384 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:16 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13384 made for order 13384. (square ref INV39)
2026-12-15 10:32:16 UTC [frontend] order=13385 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:16 UTC [frontend] order=13385 PUSH_JOB_STARTED INFO Order 13385 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:16 UTC [frontend] order=13385 PUSH_SENDING INFO Order 13385 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13385 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:16 UTC [frontend] ORDER_CREATED INFO Order 13385 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:32:16 UTC [frontend] order=13385 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:16 UTC [frontend] order=13385 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:16 UTC [frontend] order=13385 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:16 UTC [frontend] order=13385 INVOICE_QUEUED INFO Order 13385 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:16 UTC [frontend] order=13385 INVOICE_ERROR_DETAIL ERROR Order 13385 (store "test-store", environment "sandbox", status "processing"): Invoice step "settle the pickup ticket" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/ORDER_TOTAL_MISMATCH detail=No.]
2026-12-15 10:32:17 UTC [frontend] INVOICE_FAILED ERROR Square invoice (settle the pickup ticket) for order 13385 stopped (fail): INVALID_REQUEST_ERROR/ORDER_TOTAL_MISMATCH No.
2026-12-15 10:32:17 UTC [frontend] order=13386 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:17 UTC [frontend] order=13386 PUSH_JOB_STARTED INFO Order 13386 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:17 UTC [frontend] order=13386 PUSH_SENDING INFO Order 13386 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13386", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:17 UTC [frontend] ORDER_CREATED INFO Order 13386 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:32:17 UTC [frontend] order=13386 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:17 UTC [frontend] order=13386 MARK_PAID mark_paid: start. Order total 110.00, paid 0, remaining 110, already marked: no. Payments: none.
2026-12-15 10:32:17 UTC [frontend] order=13386 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:17 UTC [frontend] order=13386 INVOICE_QUEUED INFO Order 13386 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:17 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13386 made for order 13386. (square ref INV40)
2026-12-15 10:32:17 UTC [frontend] order=13387 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:17 UTC [frontend] order=13387 PUSH_JOB_STARTED INFO Order 13387 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:17 UTC [frontend] order=13387 PUSH_SENDING INFO Order 13387 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13387 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:17 UTC [frontend] ORDER_CREATED INFO Order 13387 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:32:17 UTC [frontend] order=13387 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:17 UTC [frontend] order=13387 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:17 UTC [frontend] order=13387 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:17 UTC [frontend] order=13387 INVOICE_QUEUED INFO Order 13387 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:18 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13387 made for order 13387. (square ref INV41)
2026-12-15 10:32:18 UTC [frontend] INVOICE_UNPAID_AT_PICKUP WARNING Order 13387 was picked up with its Square invoice still unpaid.
2026-12-15 10:32:18 UTC [frontend] order=13387 STATUS_CHANGED Status "processing" -> "completed" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 10:32:18 UTC [frontend] order=13389 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:18 UTC [frontend] order=13389 PUSH_JOB_STARTED INFO Order 13389 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:18 UTC [frontend] order=13389 PUSH_SENDING INFO Order 13389 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13389 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:18 UTC [frontend] ORDER_CREATED INFO Order 13389 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:32:18 UTC [frontend] order=13389 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:18 UTC [frontend] order=13389 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:18 UTC [frontend] order=13389 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:18 UTC [frontend] order=13389 INVOICE_QUEUED INFO Order 13389 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:18 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13389 made for order 13389. (square ref INV42)
2026-12-15 10:32:18 UTC [frontend] order=13389 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 10:32:18 UTC [frontend] order=13389 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 10:32:18 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13389. (square ref SQ1)
2026-12-15 10:32:18 UTC [frontend] order=13389 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 10:32:18 UTC [frontend] order=13389 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 10:32:18 UTC [frontend] order=13389 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 10:32:19 UTC [frontend] order=13389 STATUS_CHANGED Status "processing" -> "completed" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 10:32:19 UTC [frontend] order=13390 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:19 UTC [frontend] order=13390 PUSH_JOB_STARTED INFO Order 13390 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:19 UTC [frontend] order=13390 PUSH_SENDING INFO Order 13390 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13390 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:19 UTC [frontend] ORDER_CREATED INFO Order 13390 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:32:19 UTC [frontend] order=13390 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:19 UTC [frontend] order=13390 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:19 UTC [frontend] order=13390 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:19 UTC [frontend] order=13390 INVOICE_QUEUED INFO Order 13390 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:19 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13390 made for order 13390. (square ref INV43)
2026-12-15 10:32:19 UTC [frontend] order=13390 PULL_NO_CHANGE Square shows the pickup as "COMPLETED" but the order still owes a balance, so it stays "processing" until that is paid.
2026-12-15 10:32:19 UTC [frontend] INVOICE_UNPAID_AT_PICKUP WARNING Order 13390 was marked Picked up in Square with its invoice unpaid: held, not completed.
2026-12-15 10:32:19 UTC [frontend] order=13390 PULL_NO_CHANGE Square shows the pickup as "COMPLETED" but the order still owes a balance, so it stays "processing" until that is paid.
2026-12-15 10:32:19 UTC [frontend] INVOICE_UNPAID_AT_PICKUP WARNING Order 13390 was marked Picked up in Square with its invoice unpaid: held, not completed.
2026-12-15 10:32:19 UTC [frontend] order=13390 PULL_NO_CHANGE Square shows the pickup as "COMPLETED" but the order still owes a balance, so it stays "processing" until that is paid.
2026-12-15 10:32:19 UTC [frontend] INVOICE_UNPAID_AT_PICKUP WARNING Order 13390 was marked Picked up in Square with its invoice unpaid: held, not completed.
2026-12-15 10:32:19 UTC [frontend] order=13390 STATUS_CHANGED Status "processing" -> "completed" (caused by WQMS_Order_Sync::complete_held).
2026-12-15 10:32:19 UTC [frontend] order=13390 MARK_PAID record_payment: cash 82.5 recorded (status completed); sending the update to Square.
2026-12-15 10:32:19 UTC [frontend] order=13390 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 10:32:19 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13390. (square ref SQ1)
2026-12-15 10:32:19 UTC [frontend] order=13390 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 10:32:19 UTC [frontend] order=13390 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 10:32:19 UTC [frontend] order=13390 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 10:32:20 UTC [frontend] order=13391 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:20 UTC [frontend] order=13392 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:20 UTC [frontend] order=13392 PUSH_JOB_STARTED INFO Order 13392 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:20 UTC [frontend] order=13392 PUSH_SENDING INFO Order 13392 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13392 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:20 UTC [frontend] ORDER_CREATED INFO Order 13392 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:32:20 UTC [frontend] order=13392 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:20 UTC [frontend] order=13392 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:20 UTC [frontend] order=13392 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:21 UTC [frontend] order=13393 PUSH_JOB_STARTED INFO Order 13393 (store "test-store", environment "sandbox", status "prepared"): Square push job started (attempt 1).
2026-12-15 10:32:21 UTC [frontend] order=13393 PUSH_SENDING INFO Order 13393 (store "test-store", environment "sandbox", status "prepared"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13393 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:21 UTC [frontend] ORDER_CREATED INFO Order 13393 sent to Square as SQ2. (square ref SQ2)
2026-12-15 10:32:21 UTC [frontend] order=13393 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:21 UTC [frontend] order=13393 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:21 UTC [frontend] order=13393 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:21 UTC [frontend] order=13394 PUSH_JOB_STARTED INFO Order 13394 (store "test-store", environment "sandbox", status "completed"): Square push job started (attempt 1).
2026-12-15 10:32:21 UTC [frontend] order=13394 PUSH_SENDING INFO Order 13394 (store "test-store", environment "sandbox", status "completed"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13394 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:21 UTC [frontend] ORDER_CREATED INFO Order 13394 sent to Square as SQ3. (square ref SQ3)
2026-12-15 10:32:21 UTC [frontend] order=13394 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:21 UTC [frontend] order=13394 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:21 UTC [frontend] order=13394 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:21 UTC [frontend] order=13395 PUSH_JOB_STARTED INFO Order 13395 (store "test-store", environment "sandbox", status "on-hold"): Square push job started (attempt 1).
2026-12-15 10:32:21 UTC [frontend] order=13395 PUSH_SENDING INFO Order 13395 (store "test-store", environment "sandbox", status "on-hold"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13395 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:21 UTC [frontend] ORDER_CREATED INFO Order 13395 sent to Square as SQ4. (square ref SQ4)
2026-12-15 10:32:21 UTC [frontend] order=13395 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:22 UTC [frontend] order=13395 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:22 UTC [frontend] order=13395 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:22 UTC [frontend] order=13396 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:22 UTC [frontend] order=13397 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:22 UTC [frontend] order=13397 PUSH_JOB_STARTED INFO Order 13397 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:22 UTC [frontend] order=13397 PUSH_SENDING INFO Order 13397 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13397 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:22 UTC [frontend] ORDER_CREATED INFO Order 13397 sent to Square as SQ5. (square ref SQ5)
2026-12-15 10:32:22 UTC [frontend] order=13397 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:22 UTC [frontend] order=13397 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 10:32:22 UTC [frontend] order=13397 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 10:32:22 UTC [frontend] order=13397 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 10:32:22 UTC [frontend] order=13397 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 10:32:22 UTC [frontend] order=13397 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 10:32:22 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13397 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ5)
2026-12-15 10:32:23 UTC [frontend] order=13398 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:23 UTC [frontend] order=13398 PUSH_SENDING INFO Order 13398 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13398 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 10:32:23 UTC [frontend] ORDER_CREATED INFO Order 13398 sent to Square as SQ6. (square ref SQ6)
2026-12-15 10:32:23 UTC [frontend] order=13307 INVOICE_QUEUED INFO Order 13307 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:23 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13392 made for order 13392. (square ref INV44)
2026-12-15 10:32:24 UTC [frontend] order=13399 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:24 UTC [frontend] order=13399 PUSH_JOB_STARTED INFO Order 13399 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:24 UTC [frontend] order=13399 PUSH_SENDING INFO Order 13399 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13399 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:24 UTC [frontend] ORDER_CREATED INFO Order 13399 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:32:24 UTC [frontend] order=13399 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:24 UTC [frontend] order=13399 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:24 UTC [frontend] order=13399 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:24 UTC [frontend] order=13399 INVOICE_QUEUED INFO Order 13399 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:24 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13399 made for order 13399. (square ref INV45)
2026-12-15 10:32:24 UTC [frontend] order=13400 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:24 UTC [frontend] order=13400 PUSH_JOB_STARTED INFO Order 13400 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:24 UTC [frontend] order=13400 PUSH_SENDING INFO Order 13400 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13400 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:24 UTC [frontend] ORDER_CREATED INFO Order 13400 sent to Square as SQ5. (square ref SQ5)
2026-12-15 10:32:24 UTC [frontend] order=13400 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:24 UTC [frontend] order=13400 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:24 UTC [frontend] order=13400 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:24 UTC [frontend] order=13400 INVOICE_QUEUED INFO Order 13400 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:25 UTC [frontend] order=13401 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:25 UTC [frontend] order=13401 PUSH_JOB_STARTED INFO Order 13401 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:25 UTC [frontend] order=13401 PUSH_SENDING INFO Order 13401 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13401 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:25 UTC [frontend] ORDER_CREATED INFO Order 13401 sent to Square as SQ6. (square ref SQ6)
2026-12-15 10:32:25 UTC [frontend] order=13401 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:25 UTC [frontend] order=13401 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:25 UTC [frontend] order=13401 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:25 UTC [frontend] order=13401 INVOICE_QUEUED INFO Order 13401 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:25 UTC [frontend] order=13402 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:26 UTC [frontend] order=13402 PUSH_JOB_STARTED INFO Order 13402 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:26 UTC [frontend] order=13402 PUSH_SENDING INFO Order 13402 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13402 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:26 UTC [frontend] ORDER_CREATED INFO Order 13402 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:32:26 UTC [frontend] order=13402 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:26 UTC [frontend] order=13402 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:26 UTC [frontend] order=13402 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:26 UTC [frontend] order=13402 INVOICE_QUEUED INFO Order 13402 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:26 UTC [frontend] order=13403 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:26 UTC [frontend] order=13403 PUSH_JOB_STARTED INFO Order 13403 (store "test-store-b", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:26 UTC [frontend] order=13403 PUSH_SENDING INFO Order 13403 (store "test-store-b", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-B, merchant=MERCHANT-B, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13403 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:26 UTC [frontend] ORDER_CREATED INFO Order 13403 sent to Square as SQ2. (square ref SQ2)
2026-12-15 10:32:26 UTC [frontend] order=13403 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:26 UTC [frontend] order=13403 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:26 UTC [frontend] order=13403 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:26 UTC [frontend] order=13403 INVOICE_QUEUED INFO Order 13403 (store "test-store-b", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:26 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13402 made for order 13402. (square ref INV46)
2026-12-15 10:32:26 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13403 made for order 13403. (square ref INV47)
2026-12-15 10:32:26 UTC [frontend] order=13403 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 10:32:27 UTC [frontend] order=13403 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 10:32:27 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13403. (square ref SQ2)
2026-12-15 10:32:27 UTC [frontend] order=13403 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 10:32:27 UTC [frontend] order=13403 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 10:32:27 UTC [frontend] order=13403 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 10:32:27 UTC [frontend] order=13404 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:27 UTC [frontend] order=13404 PUSH_JOB_STARTED INFO Order 13404 (store "test-store-b", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:27 UTC [frontend] order=13404 PUSH_SENDING INFO Order 13404 (store "test-store-b", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-B, merchant=MERCHANT-B, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13404 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:27 UTC [frontend] ORDER_CREATED INFO Order 13404 sent to Square as SQ9. (square ref SQ9)
2026-12-15 10:32:27 UTC [frontend] order=13404 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:27 UTC [frontend] order=13404 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:27 UTC [frontend] order=13404 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:27 UTC [frontend] order=13404 INVOICE_SKIPPED INFO Order 13404 (store "test-store-b", environment "sandbox", status "processing"): No Square invoice: Invoices are not switched on for this order's store.
2026-12-15 10:32:28 UTC [frontend] order=13405 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:28 UTC [frontend] order=13405 PUSH_JOB_STARTED INFO Order 13405 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:28 UTC [frontend] order=13405 PUSH_SENDING INFO Order 13405 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13405 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:28 UTC [frontend] ORDER_CREATED INFO Order 13405 sent to Square as SQ10. (square ref SQ10)
2026-12-15 10:32:28 UTC [frontend] order=13405 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:28 UTC [frontend] order=13405 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:28 UTC [frontend] order=13405 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:28 UTC [frontend] order=13405 INVOICE_QUEUED INFO Order 13405 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:29 UTC [frontend] order=13406 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:32:29 UTC [frontend] order=13406 PUSH_JOB_STARTED INFO Order 13406 (store "test-store-b", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:32:29 UTC [frontend] order=13406 PUSH_SENDING INFO Order 13406 (store "test-store-b", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-B, merchant=MERCHANT-B, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13406 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:32:29 UTC [frontend] ORDER_CREATED INFO Order 13406 sent to Square as SQ11. (square ref SQ11)
2026-12-15 10:32:29 UTC [frontend] order=13406 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:32:29 UTC [frontend] order=13406 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:32:29 UTC [frontend] order=13406 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:32:29 UTC [frontend] order=13406 INVOICE_QUEUED INFO Order 13406 (store "test-store-b", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:29 UTC [frontend] order=13307 INVOICE_QUEUED INFO Order 13307 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:29 UTC [frontend] order=13319 INVOICE_QUEUED INFO Order 13319 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:29 UTC [frontend] order=13322 INVOICE_QUEUED INFO Order 13322 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:29 UTC [frontend] order=13324 INVOICE_QUEUED INFO Order 13324 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:29 UTC [frontend] order=13325 INVOICE_QUEUED INFO Order 13325 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:29 UTC [frontend] order=13327 INVOICE_QUEUED INFO Order 13327 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:29 UTC [frontend] order=13328 INVOICE_QUEUED INFO Order 13328 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:29 UTC [frontend] order=13329 INVOICE_QUEUED INFO Order 13329 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:29 UTC [frontend] order=13333 INVOICE_QUEUED INFO Order 13333 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:29 UTC [frontend] order=13336 INVOICE_QUEUED INFO Order 13336 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:29 UTC [frontend] order=13350 INVOICE_QUEUED INFO Order 13350 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:29 UTC [frontend] order=13371 INVOICE_QUEUED INFO Order 13371 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:29 UTC [frontend] order=13372 INVOICE_QUEUED INFO Order 13372 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:29 UTC [frontend] order=13378 INVOICE_QUEUED INFO Order 13378 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:29 UTC [frontend] order=13381 INVOICE_QUEUED INFO Order 13381 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:29 UTC [frontend] order=13385 INVOICE_QUEUED INFO Order 13385 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:29 UTC [frontend] order=13400 INVOICE_QUEUED INFO Order 13400 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:29 UTC [frontend] order=13401 INVOICE_QUEUED INFO Order 13401 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:32:29 UTC [frontend] order=13405 INVOICE_QUEUED INFO Order 13405 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
--- request FRONTEND / | pid 16996 | user 0 | plugin 1.6.0 | wp 7.2 | wc 11.2.3 | php 8.3.30 ---
2026-12-15 10:33:01 UTC [frontend] order=13434 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:01 UTC [frontend] order=13434 PUSH_SENDING INFO Order 13434 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13434 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 10:33:01 UTC [frontend] ORDER_CREATED INFO Order 13434 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:01 UTC [frontend] order=13435 PUSH_SENDING INFO Order 13435 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13435 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 10:33:01 UTC [frontend] order=13435 SYNC_ERROR_DETAIL ERROR Order 13435 (store "test-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=The order is not valid.]
2026-12-15 10:33:01 UTC [frontend] SYNC_FAILED ERROR Square order sync (create) for order 13435 stopped (failed): INVALID_REQUEST_ERROR/BAD_REQUEST The order is not valid.
2026-12-15 10:33:01 UTC [frontend] order=13436 PUSH_SENDING INFO Order 13436 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13436 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 10:33:01 UTC [frontend] order=13436 SYNC_ERROR_DETAIL ERROR Order 13436 (store "test-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try again later.]
2026-12-15 10:33:01 UTC [frontend] SYNC_RETRY WARNING Square order sync (create) for order 13436 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Try again later.
2026-12-15 10:33:01 UTC [frontend] order=13437 PUSH_SENDING INFO Order 13437 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13437 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 10:33:01 UTC [frontend] order=13437 SYNC_ERROR_DETAIL ERROR Order 13437 (store "test-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=blocked. code=wqms_api_error http=401 message=Square rejected the request. square_errors=[AUTHENTICATION_ERROR/UNAUTHORIZED detail=The token is not valid.]
2026-12-15 10:33:01 UTC [frontend] SYNC_FAILED ERROR Square order sync (create) for order 13437 stopped (blocked): AUTHENTICATION_ERROR/UNAUTHORIZED The token is not valid.
2026-12-15 10:33:02 UTC [frontend] order=13438 PUSH_SENDING INFO Order 13438 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13438 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 10:33:02 UTC [frontend] order=13438 SYNC_ERROR_DETAIL ERROR Order 13438 (store "test-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=blocked. code=wqms_api_error http=403 message=Square rejected the request. square_errors=[AUTHORIZATION_ERROR/INSUFFICIENT_SCOPES detail=Missing ORDERS_WRITE.]
2026-12-15 10:33:02 UTC [frontend] SYNC_FAILED ERROR Square order sync (create) for order 13438 stopped (blocked): AUTHORIZATION_ERROR/INSUFFICIENT_SCOPES Missing ORDERS_WRITE.
2026-12-15 10:33:02 UTC [frontend] order=13439 CONTEXT_NO_STORE ERROR Order 13439 (store "removed-store", environment "sandbox", status "pending"): Blocked before calling Square: the store id on the order does not match any store.
2026-12-15 10:33:02 UTC [frontend] order=13439 SYNC_ERROR_DETAIL ERROR Order 13439 (store "removed-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=fail. code=wqms_sync_no_store http=n/a message=The order's pickup store no longer exists. square_errors=[]
2026-12-15 10:33:02 UTC [frontend] SYNC_FAILED ERROR Square order sync (create) for order 13439 stopped (failed): The order's pickup store no longer exists.
2026-12-15 10:33:02 UTC [frontend] order=13440 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:02 UTC [frontend] order=13440 PULL_NO_CHANGE Square shows the pickup as "RESERVED" and the order is "processing": it is already there or further on, so nothing changed.
2026-12-15 10:33:03 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13440 (version 2). (square ref SQP)
2026-12-15 10:33:03 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13440 (version 3). (square ref SQP)
2026-12-15 10:33:03 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13440 (version 4). (square ref SQP)
2026-12-15 10:33:03 UTC [frontend] order=13440 PULL_NO_CHANGE Square shows the pickup as "RESERVED" and the order is "completed": it is already there or further on, so nothing changed.
2026-12-15 10:33:03 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13440 (version 5). (square ref SQP)
2026-12-15 10:33:03 UTC [frontend] order=13440 PULL_STALE Square order version 5 is not newer than the one already applied (5): nothing to do.
2026-12-15 10:33:03 UTC [frontend] order=13441 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:03 UTC [frontend] order=13441 PULL_NO_CHANGE Square shows the pickup as "PROPOSED" and the order is "processing" (paid: yes): no status change made.
2026-12-15 10:33:03 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13441 (version 2). (square ref SQN)
2026-12-15 10:33:04 UTC [frontend] order=13442 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:04 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13442 (version 2). (square ref SQC)
2026-12-15 10:33:04 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13442 (version 3). (square ref SQC)
2026-12-15 10:33:04 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13443 (version 2). (square ref SQW)
2026-12-15 10:33:07 UTC [frontend] PAYMENT_ORDER_CREATED INFO Square order created for a catering payment of order 13458. (square ref SQ1)
2026-12-15 10:33:07 UTC [frontend] PAYMENT_ORDER_SKIPPED WARNING Square order for the catering payment of order 13460 not created; paying without it: INVALID_REQUEST_ERROR/BAD_REQUEST Not valid.
2026-12-15 10:33:07 UTC [frontend] PAYMENT_ORDER_SKIPPED WARNING Square order for the catering payment of order 13461 not created; paying without it: API_ERROR/INTERNAL_SERVER_ERROR Down.
2026-12-15 10:33:08 UTC [frontend] order=13465 PUSH_JOB_STARTED INFO Order 13465 (store "test-store", environment "sandbox", status "pending"): Square push job started (attempt 1).
2026-12-15 10:33:08 UTC [frontend] order=13465 PUSH_SENDING INFO Order 13465 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13465 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:08 UTC [frontend] order=13465 PUSH_SCHEDULE_REFUSED WARNING Order 13465 (store "test-store", environment "sandbox", status "pending"): Square refused the scheduled pickup: code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=pickup_at must be later than the preparation time.] Sending the order again without the schedule.
2026-12-15 10:33:08 UTC [frontend] ORDER_CREATED INFO Order 13465 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:08 UTC [frontend] order=13465 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:08 UTC [frontend] order=13465 MARK_PAID mark_paid: start. Order total 110.00, paid 55, remaining 55, already marked: no. Payments: deposit square 55 (completed).
2026-12-15 10:33:08 UTC [frontend] order=13465 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:08 UTC [frontend] order=13466 PUSH_JOB_STARTED INFO Order 13466 (store "test-store", environment "sandbox", status "pending"): Square push job started (attempt 1).
2026-12-15 10:33:08 UTC [frontend] order=13466 PUSH_SENDING INFO Order 13466 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13466", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:08 UTC [frontend] order=13466 SYNC_ERROR_DETAIL ERROR Order 13466 (store "test-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=The currency is not supported.]
2026-12-15 10:33:08 UTC [frontend] SYNC_FAILED ERROR Square order sync (create) for order 13466 stopped (failed): INVALID_REQUEST_ERROR/BAD_REQUEST The currency is not supported.
2026-12-15 10:33:08 UTC [frontend] order=13467 CONFIRM Confirming via "deposit": moving Pending Payment to Preparing.
2026-12-15 10:33:09 UTC [frontend] order=13467 ON_PREPARING_ENTERED The Preparing hook ran for this catering order.
2026-12-15 10:33:09 UTC [frontend] order=13467 CATERING_PREPARING INFO Order 13467 (store "test-store", environment "sandbox", status "processing"): Catering order reached Preparing (confirmed via "deposit"). Order sync on: yes. Store found: yes.
2026-12-15 10:33:09 UTC [frontend] order=13467 PUSH_INLINE INFO Order 13467 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 10:33:09 UTC [frontend] order=13467 PUSH_JOB_STARTED INFO Order 13467 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:09 UTC [frontend] order=13467 PUSH_SENDING INFO Order 13467 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13467 RCPT RFULL", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:09 UTC [frontend] ORDER_CREATED INFO Order 13467 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:09 UTC [frontend] ORDER_TOTAL_DIFFERS WARNING Square ticket total differs for order ***00 vs 11000).
2026-12-15 10:33:09 UTC [frontend] order=13467 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:09 UTC [frontend] order=13467 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 10:33:09 UTC [frontend] order=13467 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 10:33:09 UTC [frontend] order=13467 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=10000, tenders=0.
2026-12-15 10:33:09 UTC [frontend] order=13467 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 10000 (needs to be 0).
2026-12-15 10:33:09 UTC [frontend] order=13467 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 10:33:09 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13467 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ1)
2026-12-15 10:33:09 UTC [frontend] order=13467 STATUS_CHANGED Status "pending" -> "processing" (caused by WQMS_Catering_Payment::confirm).
2026-12-15 10:33:09 UTC [frontend] order=13467 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 10:33 UTC | deposit_meta="110.00" approved_at="1797330788" via="deposit" | sync_state="synced" square_order_id="SQ1" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 10:33:09 UTC [frontend] order=13467 MARK_PAID record_payment: square 110 recorded (status completed); sending the update to Square.
2026-12-15 10:33:09 UTC [frontend] order=13467 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 10:33:09 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13467. (square ref SQ1)
2026-12-15 10:33:09 UTC [frontend] order=13467 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 10:33:09 UTC [frontend] order=13467 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 10:33:09 UTC [frontend] order=13467 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 10:33:09 UTC [frontend] order=13467 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=5, total=10000, tenders=0.
2026-12-15 10:33:09 UTC [frontend] order=13467 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 10000 (needs to be 0).
2026-12-15 10:33:09 UTC [frontend] order=13467 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 10:33:09 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13467 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ1)
2026-12-15 10:33:09 UTC [frontend] order=13470 CONFIRM Confirming via "deposit": moving Pending Payment to Preparing.
2026-12-15 10:33:10 UTC [frontend] order=13470 ON_PREPARING_ENTERED The Preparing hook ran for this catering order.
2026-12-15 10:33:10 UTC [frontend] order=13470 CATERING_PREPARING INFO Order 13470 (store "test-store", environment "sandbox", status "processing"): Catering order reached Preparing (confirmed via "deposit"). Order sync on: yes. Store found: yes.
2026-12-15 10:33:10 UTC [frontend] order=13470 PUSH_INLINE INFO Order 13470 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 10:33:10 UTC [frontend] order=13470 PUSH_JOB_STARTED INFO Order 13470 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:10 UTC [frontend] order=13470 PUSH_SENDING INFO Order 13470 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13470", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:10 UTC [frontend] ORDER_CREATED INFO Order 13470 sent to Square as SQ2. (square ref SQ2)
2026-12-15 10:33:10 UTC [frontend] ORDER_TOTAL_DIFFERS WARNING Square ticket total differs for order ***00 vs 11000).
2026-12-15 10:33:10 UTC [frontend] order=13470 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:10 UTC [frontend] order=13470 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:10 UTC [frontend] order=13470 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:10 UTC [frontend] order=13470 STATUS_CHANGED Status "pending" -> "processing" (caused by WQMS_Catering_Payment::confirm).
2026-12-15 10:33:10 UTC [frontend] order=13470 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 10:33 UTC | deposit_meta="27.50" approved_at="1797330789" via="deposit" | sync_state="synced" square_order_id="SQ2" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 10:33:10 UTC [frontend] order=13470 MARK_PAID record_payment: square 27.5 recorded (status completed); sending the update to Square.
2026-12-15 10:33:10 UTC [frontend] order=13470 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 10:33:10 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13470. (square ref SQ2)
2026-12-15 10:33:10 UTC [frontend] order=13470 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 10:33:10 UTC [frontend] order=13470 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:10 UTC [frontend] order=13470 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:10 UTC [frontend] order=13469 CONFIRM Confirming via "deposit": moving Pending Payment to Preparing.
2026-12-15 10:33:10 UTC [frontend] order=13469 ON_PREPARING_ENTERED The Preparing hook ran for this catering order.
2026-12-15 10:33:10 UTC [frontend] order=13469 CATERING_PREPARING INFO Order 13469 (store "test-store", environment "sandbox", status "processing"): Catering order reached Preparing (confirmed via "deposit"). Order sync on: yes. Store found: yes.
2026-12-15 10:33:10 UTC [frontend] order=13469 PUSH_INLINE INFO Order 13469 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 10:33:10 UTC [frontend] order=13469 PUSH_JOB_STARTED INFO Order 13469 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:10 UTC [frontend] order=13469 PUSH_SENDING INFO Order 13469 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13469", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:10 UTC [frontend] ORDER_CREATED INFO Order 13469 sent to Square as SQ3. (square ref SQ3)
2026-12-15 10:33:10 UTC [frontend] ORDER_TOTAL_DIFFERS WARNING Square ticket total differs for order ***00 vs 11000).
2026-12-15 10:33:10 UTC [frontend] order=13469 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:10 UTC [frontend] order=13469 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 10:33:10 UTC [frontend] order=13469 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 10:33:10 UTC [frontend] order=13469 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=10000, tenders=0.
2026-12-15 10:33:10 UTC [frontend] order=13469 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 10000 (needs to be 0).
2026-12-15 10:33:10 UTC [frontend] order=13469 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 10:33:10 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13469 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ3)
2026-12-15 10:33:10 UTC [frontend] order=13469 STATUS_CHANGED Status "pending" -> "processing" (caused by WQMS_Catering_Payment::confirm).
2026-12-15 10:33:10 UTC [frontend] order=13469 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 10:33 UTC | deposit_meta="110.00" approved_at="1797330789" via="deposit" | sync_state="synced" square_order_id="SQ3" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 10:33:10 UTC [frontend] order=13469 MARK_PAID record_payment: square 110 recorded (status completed); sending the update to Square.
2026-12-15 10:33:10 UTC [frontend] order=13469 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 10:33:10 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13469. (square ref SQ3)
2026-12-15 10:33:10 UTC [frontend] order=13469 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 10:33:10 UTC [frontend] order=13469 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 10:33:10 UTC [frontend] order=13469 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 10:33:11 UTC [frontend] order=13469 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=5, total=10000, tenders=0.
2026-12-15 10:33:11 UTC [frontend] order=13469 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 10000 (needs to be 0).
2026-12-15 10:33:11 UTC [frontend] order=13469 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 10:33:11 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13469 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ3)
2026-12-15 10:33:12 UTC [frontend] order=13480 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:12 UTC [frontend] order=13480 INVOICE_SYNC_ERROR ERROR Order 13480 (store "test-store", environment "sandbox", status "processing"): Reading the Square invoice, attempt 1, decision=fail. code=wqms_api_error http=404 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/NOT_FOUND detail=Not handled by the fake Square: GET /v2/invoices/inv0-ABC]
2026-12-15 10:33:12 UTC [frontend] INVOICE_SYNC_FAILED ERROR Reading the Square invoice for order 13480 stopped: INVALID_REQUEST_ERROR/NOT_FOUND Not handled by the fake Square: GET /v2/invoices/inv0-ABC
2026-12-15 10:33:12 UTC [frontend] order=13480 INVOICE_SYNC_ERROR ERROR Order 13480 (store "test-store", environment "sandbox", status "processing"): Reading the Square invoice, attempt 1, decision=fail. code=wqms_api_error http=404 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/NOT_FOUND detail=Not handled by the fake Square: GET /v2/invoices/inv0-ABC]
2026-12-15 10:33:12 UTC [frontend] INVOICE_SYNC_FAILED ERROR Reading the Square invoice for order 13480 stopped: INVALID_REQUEST_ERROR/NOT_FOUND Not handled by the fake Square: GET /v2/invoices/inv0-ABC
2026-12-15 10:33:12 UTC [frontend] order=13481 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:13 UTC [frontend] order=13481 PUSH_JOB_STARTED INFO Order 13481 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:13 UTC [frontend] order=13481 PUSH_SENDING INFO Order 13481 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13481 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:13 UTC [frontend] ORDER_CREATED INFO Order 13481 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:13 UTC [frontend] order=13481 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:13 UTC [frontend] order=13481 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:13 UTC [frontend] order=13481 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:13 UTC [frontend] order=13481 INVOICE_QUEUED INFO Order 13481 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:13 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13481 made for order 13481. (square ref INV1)
2026-12-15 10:33:13 UTC [frontend] order=13481 INVOICE_JOB_SKIPPED INFO Order 13481 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: The order already has a Square invoice.
2026-12-15 10:33:13 UTC [frontend] order=13482 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:13 UTC [frontend] order=13482 PUSH_JOB_STARTED INFO Order 13482 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:13 UTC [frontend] order=13482 PUSH_SENDING INFO Order 13482 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13482 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:13 UTC [frontend] ORDER_CREATED INFO Order 13482 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:13 UTC [frontend] order=13482 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:13 UTC [frontend] order=13482 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:13 UTC [frontend] order=13482 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:13 UTC [frontend] order=13482 INVOICE_JOB_SKIPPED INFO Order 13482 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: Square invoices for catering are switched off.
2026-12-15 10:33:14 UTC [frontend] order=13483 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:14 UTC [frontend] order=13483 PUSH_SENDING INFO Order 13483 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13483 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 10:33:14 UTC [frontend] ORDER_CREATED INFO Order 13483 sent to Square as SQ2. (square ref SQ2)
2026-12-15 10:33:14 UTC [frontend] order=13484 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:14 UTC [frontend] order=13484 PUSH_JOB_STARTED INFO Order 13484 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:14 UTC [frontend] order=13484 PUSH_SENDING INFO Order 13484 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13484 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:14 UTC [frontend] ORDER_CREATED INFO Order 13484 sent to Square as SQ3. (square ref SQ3)
2026-12-15 10:33:14 UTC [frontend] order=13484 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:14 UTC [frontend] order=13484 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 10:33:14 UTC [frontend] order=13484 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 10:33:14 UTC [frontend] order=13484 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 10:33:14 UTC [frontend] order=13484 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 10:33:14 UTC [frontend] order=13484 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 10:33:14 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13484 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ3)
2026-12-15 10:33:14 UTC [frontend] order=13484 INVOICE_SKIPPED INFO Order 13484 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 10:33:14 UTC [frontend] order=13484 INVOICE_JOB_SKIPPED INFO Order 13484 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: Nothing is owed, so no invoice is needed.
2026-12-15 10:33:14 UTC [frontend] order=13485 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:14 UTC [frontend] order=13485 PUSH_JOB_STARTED INFO Order 13485 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:14 UTC [frontend] order=13485 PUSH_SENDING INFO Order 13485 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13485 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:14 UTC [frontend] ORDER_CREATED INFO Order 13485 sent to Square as SQ4. (square ref SQ4)
2026-12-15 10:33:14 UTC [frontend] order=13485 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:14 UTC [frontend] order=13485 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:14 UTC [frontend] order=13485 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:15 UTC [frontend] order=13485 INVOICE_SKIPPED INFO Order 13485 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Invoices are not switched on for this order's store.
2026-12-15 10:33:15 UTC [frontend] order=13485 INVOICE_JOB_SKIPPED INFO Order 13485 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: Invoices are not switched on for this order's store.
2026-12-15 10:33:15 UTC [frontend] order=13486 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:15 UTC [frontend] order=13486 PUSH_JOB_STARTED INFO Order 13486 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:15 UTC [frontend] order=13486 PUSH_SENDING INFO Order 13486 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13486 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:15 UTC [frontend] ORDER_CREATED INFO Order 13486 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:15 UTC [frontend] order=13486 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:15 UTC [frontend] order=13486 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:15 UTC [frontend] order=13486 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:15 UTC [frontend] order=13486 INVOICE_QUEUED INFO Order 13486 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:15 UTC [frontend] order=13486 INVOICE_ERROR_DETAIL ERROR Order 13486 (store "test-store", environment "sandbox", status "processing"): Invoice step "create the invoice" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=The invoice is not valid.]
2026-12-15 10:33:15 UTC [frontend] INVOICE_FAILED ERROR Square invoice (create the invoice) for order 13486 stopped (fail): INVALID_REQUEST_ERROR/BAD_REQUEST The invoice is not valid.
2026-12-15 10:33:15 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13486 made for order 13486. (square ref INV2)
2026-12-15 10:33:16 UTC [frontend] order=13487 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:16 UTC [frontend] order=13487 PUSH_JOB_STARTED INFO Order 13487 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:16 UTC [frontend] order=13487 PUSH_SENDING INFO Order 13487 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13487 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:16 UTC [frontend] ORDER_CREATED INFO Order 13487 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:16 UTC [frontend] order=13487 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:16 UTC [frontend] order=13487 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:16 UTC [frontend] order=13487 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:16 UTC [frontend] order=13487 INVOICE_QUEUED INFO Order 13487 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:16 UTC [frontend] order=13487 INVOICE_ERROR_DETAIL ERROR Order 13487 (store "test-store", environment "sandbox", status "processing"): Invoice step "create the invoice" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try again later.]
2026-12-15 10:33:16 UTC [frontend] INVOICE_RETRY WARNING Square invoice (create the invoice) for order 13487 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Try again later.
2026-12-15 10:33:16 UTC [frontend] order=13488 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:16 UTC [frontend] order=13488 PUSH_JOB_STARTED INFO Order 13488 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:16 UTC [frontend] order=13488 PUSH_SENDING INFO Order 13488 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13488 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:16 UTC [frontend] ORDER_CREATED INFO Order 13488 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:16 UTC [frontend] order=13488 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:16 UTC [frontend] order=13488 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:16 UTC [frontend] order=13488 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:16 UTC [frontend] order=13488 INVOICE_QUEUED INFO Order 13488 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:16 UTC [frontend] INVOICE_FAILED ERROR Square invoice (invoice) for order 13488 stopped (blocked): Square has not granted this store: INVOICES_READ, INVOICES_WRITE. Reconnect the store to Square and approve every permission, then try again.
2026-12-15 10:33:17 UTC [frontend] order=13489 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:17 UTC [frontend] INVOICE_FAILED ERROR Square invoice (invoice) for order 13489 stopped (blocked): the order is not in Square yet. Send it to Square first ("Sync order to Square"), then create the invoice.
2026-12-15 10:33:17 UTC [frontend] order=13490 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:17 UTC [frontend] order=13490 PUSH_JOB_STARTED INFO Order 13490 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:17 UTC [frontend] order=13490 PUSH_SENDING INFO Order 13490 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13490 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:17 UTC [frontend] ORDER_CREATED INFO Order 13490 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:17 UTC [frontend] order=13490 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:17 UTC [frontend] order=13490 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:17 UTC [frontend] order=13490 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:17 UTC [frontend] order=13490 INVOICE_QUEUED INFO Order 13490 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:18 UTC [frontend] INVOICE_FAILED ERROR Square invoice (invoice) for order 13490 stopped (blocked): the Square order is not open, or already has a payment on it, so it cannot be invoiced.
2026-12-15 10:33:22 UTC [frontend] order=13491 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:23 UTC [frontend] order=13491 PUSH_JOB_STARTED INFO Order 13491 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:23 UTC [frontend] order=13491 PUSH_SENDING INFO Order 13491 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13491 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:24 UTC [frontend] ORDER_CREATED INFO Order 13491 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:24 UTC [frontend] order=13491 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:24 UTC [frontend] order=13491 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:24 UTC [frontend] order=13491 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:24 UTC [frontend] order=13491 INVOICE_QUEUED INFO Order 13491 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:25 UTC [frontend] order=13491 INVOICE_ERROR_DETAIL ERROR Order 13491 (store "test-store", environment "sandbox", status "processing"): Invoice step "find the customer in Square" attempt 1 failed, decision=fail. code=wqms_invoice_customer http=422 message=The order has no email address, which Square needs for an invoice. square_errors=[]
2026-12-15 10:33:26 UTC [frontend] INVOICE_FAILED ERROR Square invoice (find the customer in Square) for order 13491 stopped (fail): The order has no email address, which Square needs for an invoice.
2026-12-15 10:33:29 UTC [frontend] order=13492 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:29 UTC [frontend] order=13492 PUSH_JOB_STARTED INFO Order 13492 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:30 UTC [frontend] order=13492 PUSH_SENDING INFO Order 13492 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13492 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:30 UTC [frontend] ORDER_CREATED INFO Order 13492 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:30 UTC [frontend] order=13492 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:30 UTC [frontend] order=13492 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:30 UTC [frontend] order=13492 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:30 UTC [frontend] order=13492 INVOICE_QUEUED INFO Order 13492 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:30 UTC [frontend] order=13492 INVOICE_ERROR_DETAIL ERROR Order 13492 (store "test-store", environment "sandbox", status "processing"): Invoice step "settle the pickup ticket" attempt 1 failed, decision=fail. code=wqms_invoice_total http=422 message=The Square order could not be made to total what is still owed, so no invoice was made. square_errors=[]
2026-12-15 10:33:30 UTC [frontend] INVOICE_FAILED ERROR Square invoice (settle the pickup ticket) for order 13492 stopped (fail): The Square order could not be made to total what is still owed, so no invoice was made.
2026-12-15 10:33:30 UTC [frontend] order=13493 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:30 UTC [frontend] order=13493 PUSH_JOB_STARTED INFO Order 13493 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:30 UTC [frontend] order=13493 PUSH_SENDING INFO Order 13493 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13493 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:30 UTC [frontend] ORDER_CREATED INFO Order 13493 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:30 UTC [frontend] order=13493 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:30 UTC [frontend] order=13493 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:30 UTC [frontend] order=13493 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:30 UTC [frontend] order=13493 INVOICE_QUEUED INFO Order 13493 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:30 UTC [frontend] order=13493 INVOICE_ERROR_DETAIL ERROR Order 13493 (store "test-store", environment "sandbox", status "processing"): Invoice step "publish the invoice" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Square is busy.]
2026-12-15 10:33:30 UTC [frontend] INVOICE_RETRY WARNING Square invoice (publish the invoice) for order 13493 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Square is busy.
2026-12-15 10:33:30 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13493 made for order 13493. (square ref INV3)
2026-12-15 10:33:31 UTC [frontend] order=13494 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:31 UTC [frontend] order=13494 PUSH_JOB_STARTED INFO Order 13494 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:31 UTC [frontend] order=13494 PUSH_SENDING INFO Order 13494 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13494 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:31 UTC [frontend] ORDER_CREATED INFO Order 13494 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:31 UTC [frontend] order=13494 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:31 UTC [frontend] order=13494 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:31 UTC [frontend] order=13494 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:31 UTC [frontend] order=13494 INVOICE_QUEUED INFO Order 13494 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:31 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13494 made for order 13494. (square ref INV4)
2026-12-15 10:33:31 UTC [frontend] order=13494 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 10:33:31 UTC [frontend] order=13494 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 10:33:31 UTC [frontend] order=13495 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:31 UTC [frontend] order=13495 PUSH_JOB_STARTED INFO Order 13495 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:31 UTC [frontend] order=13495 PUSH_SENDING INFO Order 13495 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13495 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:31 UTC [frontend] ORDER_CREATED INFO Order 13495 sent to Square as SQ5. (square ref SQ5)
2026-12-15 10:33:31 UTC [frontend] order=13495 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:31 UTC [frontend] order=13495 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 10:33:31 UTC [frontend] order=13495 MARK_PAID mark_paid: money taken in Square online 27.5; recorded at the store via cash; to record in Square: 8250 minor units.
2026-12-15 10:33:31 UTC [frontend] order=13495 MARK_PAID mark_paid: Square order SQ5 read: ok; state=OPEN, version=1, total=11000, tenders=0, discounts=0.
2026-12-15 10:33:31 UTC [frontend] order=13495 MARK_PAID mark_paid: discount try 1: asked for 2750 off, Square total is now 7975 (wanted 8250).
2026-12-15 10:33:31 UTC [frontend] order=13495 MARK_PAID mark_paid: discount try 2: asked for 2500 off, Square total is now 8250 (wanted 8250).
2026-12-15 10:33:31 UTC [frontend] order=13495 MARK_PAID mark_paid: creating a EXTERNAL payment of 8250 against Square order SQ5.
2026-12-15 10:33:31 UTC [frontend] order=13495 MARK_PAID mark_paid: Square payment answer: ok, payment EXT6, status COMPLETED
2026-12-15 10:33:31 UTC [frontend] CATERING_MARKED_PAID INFO Order 13495 marked paid in Square. (square ref SQ5)
2026-12-15 10:33:31 UTC [frontend] order=13495 MARK_PAID mark_paid: DONE, the order is marked paid in Square.
2026-12-15 10:33:31 UTC [frontend] order=13495 INVOICE_SKIPPED INFO Order 13495 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 10:33:32 UTC [frontend] order=13496 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:32 UTC [frontend] order=13496 PUSH_JOB_STARTED INFO Order 13496 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:32 UTC [frontend] order=13496 PUSH_SENDING INFO Order 13496 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13496 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:32 UTC [frontend] ORDER_CREATED INFO Order 13496 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:32 UTC [frontend] order=13496 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:32 UTC [frontend] order=13496 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:32 UTC [frontend] order=13496 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:32 UTC [frontend] order=13496 INVOICE_QUEUED INFO Order 13496 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:32 UTC [frontend] order=13497 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:32 UTC [frontend] order=13497 PUSH_SENDING INFO Order 13497 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13497 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 10:33:32 UTC [frontend] ORDER_CREATED INFO Order 13497 sent to Square as SQ2. (square ref SQ2)
2026-12-15 10:33:33 UTC [frontend] order=13498 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:33 UTC [frontend] order=13498 PUSH_JOB_STARTED INFO Order 13498 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:33 UTC [frontend] order=13498 PUSH_SENDING INFO Order 13498 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13498 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:33 UTC [frontend] ORDER_CREATED INFO Order 13498 sent to Square as SQ3. (square ref SQ3)
2026-12-15 10:33:33 UTC [frontend] order=13498 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:33 UTC [frontend] order=13498 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 10:33:33 UTC [frontend] order=13498 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 10:33:33 UTC [frontend] order=13498 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 10:33:33 UTC [frontend] order=13498 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 10:33:33 UTC [frontend] order=13498 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 10:33:33 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13498 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ3)
2026-12-15 10:33:33 UTC [frontend] order=13498 INVOICE_SKIPPED INFO Order 13498 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 10:33:33 UTC [frontend] order=13499 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:33 UTC [frontend] order=13499 PUSH_JOB_STARTED INFO Order 13499 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:33 UTC [frontend] order=13499 PUSH_SENDING INFO Order 13499 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13499 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:33 UTC [frontend] ORDER_CREATED INFO Order 13499 sent to Square as SQ4. (square ref SQ4)
2026-12-15 10:33:33 UTC [frontend] order=13499 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:33 UTC [frontend] order=13499 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:33 UTC [frontend] order=13499 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:33 UTC [frontend] order=13500 INVOICE_QUEUED INFO Order 13500 (store "test-store", environment "sandbox", status "pending"): Square invoice queued.
2026-12-15 10:33:34 UTC [frontend] order=13504 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:34 UTC [frontend] order=13504 PUSH_JOB_STARTED INFO Order 13504 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:34 UTC [frontend] order=13504 PUSH_SENDING INFO Order 13504 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13504 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:34 UTC [frontend] ORDER_CREATED INFO Order 13504 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:34 UTC [frontend] order=13504 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:34 UTC [frontend] order=13504 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:34 UTC [frontend] order=13504 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:34 UTC [frontend] order=13504 INVOICE_QUEUED INFO Order 13504 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:34 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13504 made for order 13504. (square ref INV5)
2026-12-15 10:33:34 UTC [frontend] order=13504 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 10:33:34 UTC [frontend] order=13504 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 10:33:34 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13504. (square ref SQ1)
2026-12-15 10:33:34 UTC [frontend] order=13504 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 10:33:34 UTC [frontend] order=13504 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 10:33:34 UTC [frontend] order=13504 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 10:33:35 UTC [frontend] order=13505 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:35 UTC [frontend] order=13505 PUSH_JOB_STARTED INFO Order 13505 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:35 UTC [frontend] order=13505 PUSH_SENDING INFO Order 13505 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13505 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:35 UTC [frontend] ORDER_CREATED INFO Order 13505 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:35 UTC [frontend] order=13505 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:35 UTC [frontend] order=13505 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:35 UTC [frontend] order=13505 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:35 UTC [frontend] order=13505 INVOICE_QUEUED INFO Order 13505 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:35 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13505 made for order 13505. (square ref INV6)
2026-12-15 10:33:35 UTC [frontend] order=13505 MARK_PAID record_payment: cash 82.5 recorded (status completed); sending the update to Square.
2026-12-15 10:33:35 UTC [frontend] order=13505 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 10:33:35 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13505. (square ref SQ1)
2026-12-15 10:33:35 UTC [frontend] order=13505 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 10:33:35 UTC [frontend] order=13505 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 10:33:35 UTC [frontend] order=13505 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 10:33:35 UTC [frontend] order=13506 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:35 UTC [frontend] order=13506 PUSH_JOB_STARTED INFO Order 13506 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:35 UTC [frontend] order=13506 PUSH_SENDING INFO Order 13506 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13506 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:35 UTC [frontend] ORDER_CREATED INFO Order 13506 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:35 UTC [frontend] order=13506 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:35 UTC [frontend] order=13506 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:35 UTC [frontend] order=13506 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:35 UTC [frontend] order=13506 INVOICE_QUEUED INFO Order 13506 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:36 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13506 made for order 13506. (square ref INV7)
2026-12-15 10:33:36 UTC [frontend] order=13506 MARK_PAID record_payment: card 82.5 recorded (status completed); sending the update to Square.
2026-12-15 10:33:36 UTC [frontend] order=13506 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 10:33:36 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13506. (square ref SQ1)
2026-12-15 10:33:36 UTC [frontend] order=13506 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 10:33:36 UTC [frontend] order=13506 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance card 82.5 (completed).
2026-12-15 10:33:36 UTC [frontend] order=13506 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 10:33:36 UTC [frontend] order=13507 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:36 UTC [frontend] order=13507 PUSH_JOB_STARTED INFO Order 13507 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:36 UTC [frontend] order=13507 PUSH_SENDING INFO Order 13507 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13507 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:36 UTC [frontend] ORDER_CREATED INFO Order 13507 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:36 UTC [frontend] order=13507 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:36 UTC [frontend] order=13507 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:36 UTC [frontend] order=13507 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:36 UTC [frontend] order=13507 INVOICE_QUEUED INFO Order 13507 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:36 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13507 made for order 13507. (square ref INV8)
2026-12-15 10:33:36 UTC [frontend] order=13507 MARK_PAID record_payment: other 82.5 recorded (status completed); sending the update to Square.
2026-12-15 10:33:36 UTC [frontend] order=13507 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 10:33:36 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13507. (square ref SQ1)
2026-12-15 10:33:36 UTC [frontend] order=13507 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 10:33:36 UTC [frontend] order=13507 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance other 82.5 (completed).
2026-12-15 10:33:36 UTC [frontend] order=13507 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 10:33:37 UTC [frontend] order=13508 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:37 UTC [frontend] order=13508 PUSH_JOB_STARTED INFO Order 13508 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:37 UTC [frontend] order=13508 PUSH_SENDING INFO Order 13508 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13508 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:37 UTC [frontend] ORDER_CREATED INFO Order 13508 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:37 UTC [frontend] order=13508 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:37 UTC [frontend] order=13508 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:37 UTC [frontend] order=13508 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:37 UTC [frontend] order=13508 INVOICE_QUEUED INFO Order 13508 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:37 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13508 made for order 13508. (square ref INV9)
2026-12-15 10:33:37 UTC [frontend] order=13508 MARK_PAID record_payment: other 82.5 recorded (status completed); sending the update to Square.
2026-12-15 10:33:37 UTC [frontend] order=13508 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 10:33:37 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13508. (square ref SQ1)
2026-12-15 10:33:37 UTC [frontend] order=13508 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 10:33:37 UTC [frontend] order=13508 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance other 82.5 (completed).
2026-12-15 10:33:37 UTC [frontend] order=13508 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 10:33:38 UTC [frontend] order=13509 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:38 UTC [frontend] order=13509 PUSH_JOB_STARTED INFO Order 13509 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:38 UTC [frontend] order=13509 PUSH_SENDING INFO Order 13509 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13509 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:38 UTC [frontend] ORDER_CREATED INFO Order 13509 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:38 UTC [frontend] order=13509 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:38 UTC [frontend] order=13509 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:38 UTC [frontend] order=13509 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:38 UTC [frontend] order=13509 INVOICE_QUEUED INFO Order 13509 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:38 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13509 made for order 13509. (square ref INV10)
2026-12-15 10:33:38 UTC [frontend] order=13509 MARK_PAID record_payment: other 82.5 recorded (status completed); sending the update to Square.
2026-12-15 10:33:38 UTC [frontend] order=13509 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 10:33:38 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13509. (square ref SQ1)
2026-12-15 10:33:38 UTC [frontend] order=13509 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 10:33:38 UTC [frontend] order=13509 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance other 82.5 (completed).
2026-12-15 10:33:38 UTC [frontend] order=13509 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 10:33:38 UTC [frontend] order=13510 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:38 UTC [frontend] order=13510 PUSH_JOB_STARTED INFO Order 13510 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:38 UTC [frontend] order=13510 PUSH_SENDING INFO Order 13510 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13510 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:38 UTC [frontend] ORDER_CREATED INFO Order 13510 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:38 UTC [frontend] order=13510 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:38 UTC [frontend] order=13510 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:38 UTC [frontend] order=13510 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:38 UTC [frontend] order=13510 INVOICE_QUEUED INFO Order 13510 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:38 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13510 made for order 13510. (square ref INV11)
2026-12-15 10:33:38 UTC [frontend] order=13510 MARK_PAID record_payment: other 40 recorded (status completed); sending the update to Square.
2026-12-15 10:33:38 UTC [frontend] order=13510 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 10:33:38 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13510. (square ref SQ1)
2026-12-15 10:33:38 UTC [frontend] order=13510 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 10:33:39 UTC [frontend] order=13510 MARK_PAID mark_paid: start. Order total 110.00, paid 67.5, remaining 42.5, already marked: no. Payments: deposit square 27.5 (completed); balance other 40 (completed).
2026-12-15 10:33:39 UTC [frontend] order=13510 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 10:33:39 UTC [frontend] order=13510 MARK_PAID record_payment: other 42.5 recorded (status completed); sending the update to Square.
2026-12-15 10:33:39 UTC [frontend] order=13510 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 10:33:39 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13510. (square ref SQ1)
2026-12-15 10:33:39 UTC [frontend] order=13510 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 10:33:39 UTC [frontend] order=13510 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance other 40 (completed); balance other 42.5 (completed).
2026-12-15 10:33:39 UTC [frontend] order=13510 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 10:33:39 UTC [frontend] order=13511 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:39 UTC [frontend] order=13511 PUSH_JOB_STARTED INFO Order 13511 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:39 UTC [frontend] order=13511 PUSH_SENDING INFO Order 13511 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13511 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:39 UTC [frontend] ORDER_CREATED INFO Order 13511 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:39 UTC [frontend] order=13511 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:39 UTC [frontend] order=13511 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:39 UTC [frontend] order=13511 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:39 UTC [frontend] order=13511 INVOICE_QUEUED INFO Order 13511 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:39 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13511 made for order 13511. (square ref INV12)
2026-12-15 10:33:40 UTC [frontend] order=13512 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:40 UTC [frontend] order=13512 PUSH_JOB_STARTED INFO Order 13512 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:40 UTC [frontend] order=13512 PUSH_SENDING INFO Order 13512 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13512 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:40 UTC [frontend] ORDER_CREATED INFO Order 13512 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:40 UTC [frontend] order=13512 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:40 UTC [frontend] order=13512 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:40 UTC [frontend] order=13512 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:40 UTC [frontend] order=13512 INVOICE_QUEUED INFO Order 13512 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:40 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13512 made for order 13512. (square ref INV13)
2026-12-15 10:33:40 UTC [frontend] order=13512 INVOICE_SYNC_ERROR ERROR Order 13512 (store "test-store", environment "sandbox", status "processing"): Reading the Square invoice, attempt 1, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try later.]
2026-12-15 10:33:40 UTC [frontend] order=13512 INVOICE_SYNC_ERROR ERROR Order 13512 (store "test-store", environment "sandbox", status "processing"): Reading the Square invoice, attempt 1, decision=fail. code=wqms_api_error http=404 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/NOT_FOUND detail=No such invoice.]
2026-12-15 10:33:40 UTC [frontend] INVOICE_SYNC_FAILED ERROR Reading the Square invoice for order 13512 stopped: INVALID_REQUEST_ERROR/NOT_FOUND No such invoice.
2026-12-15 10:33:40 UTC [frontend] order=13513 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:40 UTC [frontend] order=13513 PUSH_JOB_STARTED INFO Order 13513 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:40 UTC [frontend] order=13513 PUSH_SENDING INFO Order 13513 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13513 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:40 UTC [frontend] ORDER_CREATED INFO Order 13513 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:40 UTC [frontend] order=13513 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:40 UTC [frontend] order=13513 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:40 UTC [frontend] order=13513 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:41 UTC [frontend] order=13514 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:41 UTC [frontend] order=13514 PUSH_JOB_STARTED INFO Order 13514 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:41 UTC [frontend] order=13514 PUSH_SENDING INFO Order 13514 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13514 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:41 UTC [frontend] ORDER_CREATED INFO Order 13514 sent to Square as SQ2. (square ref SQ2)
2026-12-15 10:33:41 UTC [frontend] order=13514 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:41 UTC [frontend] order=13514 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:41 UTC [frontend] order=13514 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:41 UTC [frontend] order=13514 INVOICE_QUEUED INFO Order 13514 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:41 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13514 made for order 13514. (square ref INV14)
2026-12-15 10:33:41 UTC [frontend] order=13514 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 10:33:41 UTC [frontend] order=13514 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 10:33:41 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13514. (square ref SQ2)
2026-12-15 10:33:41 UTC [frontend] order=13514 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 10:33:41 UTC [frontend] order=13514 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 10:33:41 UTC [frontend] order=13514 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 10:33:42 UTC [frontend] order=13516 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:42 UTC [frontend] order=13516 PUSH_JOB_STARTED INFO Order 13516 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:42 UTC [frontend] order=13516 PUSH_SENDING INFO Order 13516 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13516 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:42 UTC [frontend] ORDER_CREATED INFO Order 13516 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:42 UTC [frontend] order=13516 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:42 UTC [frontend] order=13516 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:42 UTC [frontend] order=13516 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:42 UTC [frontend] order=13516 INVOICE_QUEUED INFO Order 13516 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:42 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13516 made for order 13516. (square ref INV15)
2026-12-15 10:33:42 UTC [frontend] order=13516 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 10:33:42 UTC [frontend] order=13516 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 10:33:42 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13516. (square ref SQ1)
2026-12-15 10:33:42 UTC [frontend] order=13516 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 10:33:42 UTC [frontend] order=13516 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 10:33:42 UTC [frontend] order=13516 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 10:33:43 UTC [frontend] order=13518 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:43 UTC [frontend] order=13518 PUSH_JOB_STARTED INFO Order 13518 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:43 UTC [frontend] order=13518 PUSH_SENDING INFO Order 13518 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13518 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:43 UTC [frontend] ORDER_CREATED INFO Order 13518 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:43 UTC [frontend] order=13518 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:43 UTC [frontend] order=13518 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:43 UTC [frontend] order=13518 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:43 UTC [frontend] order=13518 INVOICE_QUEUED INFO Order 13518 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:43 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13518 made for order 13518. (square ref INV16)
2026-12-15 10:33:43 UTC [frontend] order=13519 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:43 UTC [frontend] order=13519 PUSH_JOB_STARTED INFO Order 13519 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:43 UTC [frontend] order=13519 PUSH_SENDING INFO Order 13519 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13519 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:43 UTC [frontend] ORDER_CREATED INFO Order 13519 sent to Square as SQ5. (square ref SQ5)
2026-12-15 10:33:43 UTC [frontend] order=13519 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:43 UTC [frontend] order=13519 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:43 UTC [frontend] order=13519 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:43 UTC [frontend] order=13519 INVOICE_QUEUED INFO Order 13519 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:43 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13519 made for order 13519. (square ref INV17)
2026-12-15 10:33:43 UTC [frontend] order=13519 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 10:33:43 UTC [frontend] order=13519 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 10:33:43 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13519. (square ref SQ5)
2026-12-15 10:33:43 UTC [frontend] order=13519 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 10:33:43 UTC [frontend] order=13519 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 10:33:43 UTC [frontend] order=13519 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 10:33:44 UTC [frontend] order=13520 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:44 UTC [frontend] order=13520 PUSH_JOB_STARTED INFO Order 13520 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:44 UTC [frontend] order=13520 PUSH_SENDING INFO Order 13520 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13520 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:44 UTC [frontend] ORDER_CREATED INFO Order 13520 sent to Square as SQ9. (square ref SQ9)
2026-12-15 10:33:44 UTC [frontend] order=13520 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:44 UTC [frontend] order=13520 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 10:33:44 UTC [frontend] order=13520 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 10:33:44 UTC [frontend] order=13520 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 10:33:44 UTC [frontend] order=13520 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 10:33:44 UTC [frontend] order=13520 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 10:33:44 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13520 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ9)
2026-12-15 10:33:44 UTC [frontend] order=13520 INVOICE_SKIPPED INFO Order 13520 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 10:33:44 UTC [frontend] order=13521 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:44 UTC [frontend] order=13521 PUSH_JOB_STARTED INFO Order 13521 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:44 UTC [frontend] order=13521 PUSH_SENDING INFO Order 13521 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13521 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:44 UTC [frontend] ORDER_CREATED INFO Order 13521 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:44 UTC [frontend] order=13521 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:44 UTC [frontend] order=13521 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:44 UTC [frontend] order=13521 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:45 UTC [frontend] order=13521 INVOICE_QUEUED INFO Order 13521 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:45 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13521 made for order 13521. (square ref INV18)
2026-12-15 10:33:45 UTC [frontend] order=13522 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:45 UTC [frontend] order=13522 PUSH_JOB_STARTED INFO Order 13522 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:45 UTC [frontend] order=13522 PUSH_SENDING INFO Order 13522 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13522 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:45 UTC [frontend] ORDER_CREATED INFO Order 13522 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:45 UTC [frontend] order=13522 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:45 UTC [frontend] order=13522 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:45 UTC [frontend] order=13522 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:45 UTC [frontend] order=13522 INVOICE_QUEUED INFO Order 13522 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:45 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13522 made for order 13522. (square ref INV19)
2026-12-15 10:33:45 UTC [frontend] order=13522 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 10:33:45 UTC [frontend] INVOICE_CANCELLED INFO Square invoice WC-13522 cancelled for order 13522. (square ref INV19)
2026-12-15 10:33:46 UTC [frontend] order=13523 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:46 UTC [frontend] order=13523 PUSH_JOB_STARTED INFO Order 13523 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:46 UTC [frontend] order=13523 PUSH_SENDING INFO Order 13523 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13523 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:46 UTC [frontend] ORDER_CREATED INFO Order 13523 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:46 UTC [frontend] order=13523 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:46 UTC [frontend] order=13523 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:46 UTC [frontend] order=13523 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:46 UTC [frontend] order=13523 INVOICE_QUEUED INFO Order 13523 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:46 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13523 made for order 13523. (square ref INV20)
2026-12-15 10:33:46 UTC [frontend] order=13523 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 10:33:46 UTC [frontend] order=13524 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:46 UTC [frontend] order=13524 PUSH_JOB_STARTED INFO Order 13524 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:46 UTC [frontend] order=13524 PUSH_SENDING INFO Order 13524 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13524 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:46 UTC [frontend] ORDER_CREATED INFO Order 13524 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:46 UTC [frontend] order=13524 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:46 UTC [frontend] order=13524 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:46 UTC [frontend] order=13524 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:46 UTC [frontend] order=13524 INVOICE_QUEUED INFO Order 13524 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:47 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13524 made for order 13524. (square ref INV21)
2026-12-15 10:33:47 UTC [frontend] order=13524 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 10:33:47 UTC [frontend] order=13524 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 10:33:47 UTC [frontend] order=13524 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 10:33:47 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13524. (square ref SQ1)
2026-12-15 10:33:47 UTC [frontend] order=13524 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 10:33:47 UTC [frontend] order=13524 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 10:33:47 UTC [frontend] order=13524 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 10:33:47 UTC [frontend] order=13525 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:48 UTC [frontend] order=13526 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:48 UTC [frontend] order=13526 PUSH_JOB_STARTED INFO Order 13526 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:48 UTC [frontend] order=13526 PUSH_SENDING INFO Order 13526 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13526 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:48 UTC [frontend] ORDER_CREATED INFO Order 13526 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:48 UTC [frontend] order=13526 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:48 UTC [frontend] order=13526 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 10:33:48 UTC [frontend] order=13526 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 10:33:48 UTC [frontend] order=13526 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 10:33:48 UTC [frontend] order=13526 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 10:33:48 UTC [frontend] order=13526 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 10:33:48 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13526 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ1)
2026-12-15 10:33:48 UTC [frontend] order=13526 INVOICE_SKIPPED INFO Order 13526 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 10:33:48 UTC [frontend] order=13526 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 10:33:48 UTC [frontend] order=13527 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:48 UTC [frontend] order=13527 PUSH_JOB_STARTED INFO Order 13527 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:48 UTC [frontend] order=13527 PUSH_SENDING INFO Order 13527 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13527 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:49 UTC [frontend] ORDER_CREATED INFO Order 13527 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:49 UTC [frontend] order=13527 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:49 UTC [frontend] order=13527 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:49 UTC [frontend] order=13527 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:49 UTC [frontend] order=13527 INVOICE_QUEUED INFO Order 13527 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:49 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13527 made for order 13527. (square ref INV22)
2026-12-15 10:33:49 UTC [frontend] order=13527 INVOICE_QUEUED INFO Order 13527 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:49 UTC [frontend] WEBHOOK_RECEIVED INFO Order event received for order 13498; reading it from Square. (square ref SQ3)
2026-12-15 10:33:49 UTC [frontend] order=13498 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WQMS_Order_Sync::apply_cancellation).
2026-12-15 10:33:49 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13498 (version 4). (square ref SQ3)
2026-12-15 10:33:49 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13527-2 made for order 13527. (square ref INV23)
2026-12-15 10:33:49 UTC [frontend] order=13527 MARK_PAID record_payment: square 137.5 recorded (status completed); sending the update to Square.
2026-12-15 10:33:49 UTC [frontend] order=13527 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 10:33:49 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13527. (square ref SQ1)
2026-12-15 10:33:49 UTC [frontend] order=13527 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 10:33:49 UTC [frontend] order=13527 MARK_PAID mark_paid: start. Order total 165.00, paid 165, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 137.5 (completed).
2026-12-15 10:33:49 UTC [frontend] order=13527 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 10:33:50 UTC [frontend] order=13528 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:50 UTC [frontend] order=13528 PUSH_JOB_STARTED INFO Order 13528 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:50 UTC [frontend] order=13528 PUSH_SENDING INFO Order 13528 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13528 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:50 UTC [frontend] ORDER_CREATED INFO Order 13528 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:50 UTC [frontend] order=13528 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:50 UTC [frontend] order=13528 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:50 UTC [frontend] order=13528 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:50 UTC [frontend] order=13528 INVOICE_QUEUED INFO Order 13528 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:50 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13528 made for order 13528. (square ref INV24)
2026-12-15 10:33:50 UTC [frontend] order=13528 MARK_PAID record_payment: other 40 recorded (status completed); sending the update to Square.
2026-12-15 10:33:50 UTC [frontend] order=13528 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 10:33:50 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13528. (square ref SQ1)
2026-12-15 10:33:50 UTC [frontend] order=13528 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 10:33:50 UTC [frontend] order=13528 MARK_PAID mark_paid: start. Order total 165.00, paid 67.5, remaining 97.5, already marked: no. Payments: deposit square 27.5 (completed); balance other 40 (completed).
2026-12-15 10:33:50 UTC [frontend] order=13528 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 10:33:50 UTC [frontend] order=13529 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:50 UTC [frontend] order=13529 PUSH_JOB_STARTED INFO Order 13529 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:50 UTC [frontend] order=13529 PUSH_SENDING INFO Order 13529 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13529 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:50 UTC [frontend] ORDER_CREATED INFO Order 13529 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:50 UTC [frontend] order=13529 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:50 UTC [frontend] order=13529 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:50 UTC [frontend] order=13529 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:50 UTC [frontend] order=13529 INVOICE_QUEUED INFO Order 13529 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:51 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13529 made for order 13529. (square ref INV25)
2026-12-15 10:33:51 UTC [frontend] order=13530 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:51 UTC [frontend] order=13530 PUSH_JOB_STARTED INFO Order 13530 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:51 UTC [frontend] order=13530 PUSH_SENDING INFO Order 13530 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13530 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:51 UTC [frontend] ORDER_CREATED INFO Order 13530 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:51 UTC [frontend] order=13530 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:51 UTC [frontend] order=13530 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:51 UTC [frontend] order=13530 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:51 UTC [frontend] order=13530 INVOICE_QUEUED INFO Order 13530 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:51 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13530 made for order 13530. (square ref INV26)
2026-12-15 10:33:52 UTC [frontend] order=13531 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:52 UTC [frontend] order=13531 PUSH_JOB_STARTED INFO Order 13531 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:52 UTC [frontend] order=13531 PUSH_SENDING INFO Order 13531 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13531 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:52 UTC [frontend] ORDER_CREATED INFO Order 13531 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:52 UTC [frontend] order=13531 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:52 UTC [frontend] order=13531 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:52 UTC [frontend] order=13531 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:52 UTC [frontend] order=13531 INVOICE_QUEUED INFO Order 13531 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:52 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13531 made for order 13531. (square ref INV27)
2026-12-15 10:33:52 UTC [frontend] INVOICE_CANCELLED INFO Square invoice WC-13531 cancelled for order 13531. (square ref INV27)
2026-12-15 10:33:52 UTC [frontend] order=13532 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:52 UTC [frontend] order=13532 PUSH_JOB_STARTED INFO Order 13532 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:52 UTC [frontend] order=13532 PUSH_SENDING INFO Order 13532 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13532 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:53 UTC [frontend] ORDER_CREATED INFO Order 13532 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:53 UTC [frontend] order=13532 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:53 UTC [frontend] order=13532 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:53 UTC [frontend] order=13532 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:53 UTC [frontend] order=13532 INVOICE_QUEUED INFO Order 13532 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:53 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13532 made for order 13532. (square ref INV28)
2026-12-15 10:33:53 UTC [frontend] order=13532 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 10:33:53 UTC [frontend] order=13532 INVOICE_LIFECYCLE_ERROR ERROR Order 13532 (store "test-store", environment "sandbox", status "cancelled"): Could not cancel the invoice, attempt 1, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try later.]
2026-12-15 10:33:53 UTC [frontend] INVOICE_CANCELLED INFO Square invoice WC-13532 cancelled for order 13532. (square ref INV28)
2026-12-15 10:33:53 UTC [frontend] order=13533 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:53 UTC [frontend] order=13533 PUSH_JOB_STARTED INFO Order 13533 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:53 UTC [frontend] order=13533 PUSH_SENDING INFO Order 13533 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13533 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:54 UTC [frontend] ORDER_CREATED INFO Order 13533 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:54 UTC [frontend] order=13533 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:54 UTC [frontend] order=13533 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:54 UTC [frontend] order=13533 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:54 UTC [frontend] order=13533 INVOICE_QUEUED INFO Order 13533 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:54 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13533 made for order 13533. (square ref INV29)
2026-12-15 10:33:54 UTC [frontend] order=13533 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 10:33:54 UTC [frontend] order=13533 INVOICE_LIFECYCLE_ERROR ERROR Order 13533 (store "test-store", environment "sandbox", status "cancelled"): Could not cancel the invoice, attempt 1, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=Not allowed.]
2026-12-15 10:33:54 UTC [frontend] order=13533 INVOICE_LIFECYCLE_ERROR ERROR Order 13533 (store "test-store", environment "sandbox", status "cancelled"): Could not cancel the invoice, attempt 1, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=Not allowed.]
2026-12-15 10:33:54 UTC [frontend] order=13534 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:54 UTC [frontend] order=13534 PUSH_JOB_STARTED INFO Order 13534 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:54 UTC [frontend] order=13534 PUSH_SENDING INFO Order 13534 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13534 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:54 UTC [frontend] ORDER_CREATED INFO Order 13534 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:54 UTC [frontend] order=13534 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:54 UTC [frontend] order=13534 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:54 UTC [frontend] order=13534 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:54 UTC [frontend] order=13534 INVOICE_QUEUED INFO Order 13534 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:54 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13534 made for order 13534. (square ref INV30)
2026-12-15 10:33:55 UTC [frontend] order=13534 INVOICE_QUEUED INFO Order 13534 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:55 UTC [frontend] order=13535 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:55 UTC [frontend] order=13535 PUSH_JOB_STARTED INFO Order 13535 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:55 UTC [frontend] order=13535 PUSH_SENDING INFO Order 13535 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13535 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:55 UTC [frontend] ORDER_CREATED INFO Order 13535 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:55 UTC [frontend] order=13535 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:55 UTC [frontend] order=13535 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:55 UTC [frontend] order=13535 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:55 UTC [frontend] order=13535 INVOICE_QUEUED INFO Order 13535 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:55 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13535 made for order 13535. (square ref INV31)
2026-12-15 10:33:55 UTC [frontend] order=13535 INVOICE_QUEUED INFO Order 13535 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:56 UTC [frontend] order=13536 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:56 UTC [frontend] order=13536 PUSH_JOB_STARTED INFO Order 13536 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:56 UTC [frontend] order=13536 PUSH_SENDING INFO Order 13536 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13536 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:56 UTC [frontend] ORDER_CREATED INFO Order 13536 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:56 UTC [frontend] order=13536 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:56 UTC [frontend] order=13536 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:56 UTC [frontend] order=13536 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:56 UTC [frontend] order=13536 INVOICE_QUEUED INFO Order 13536 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:56 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13536 made for order 13536. (square ref INV32)
2026-12-15 10:33:56 UTC [frontend] order=13536 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 10:33:56 UTC [frontend] INVOICE_CANCELLED INFO Square invoice WC-13536 cancelled for order 13536. (square ref INV32)
2026-12-15 10:33:56 UTC [frontend] order=13536 STATUS_CHANGED Status "cancelled" -> "processing" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 10:33:56 UTC [frontend] order=13536 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 10:33 UTC | deposit_meta="27.50" approved_at="1797330836" via="" | sync_state="synced" square_order_id="SQ1" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 10:33:56 UTC [frontend] order=13536 CATERING_UNCOVERED_TRANSITION WARNING Order 13536 (store "test-store", environment "sandbox", status "processing"): Moved from "cancelled" to Preparing. Only Pending Payment or On Hold trigger the Square push, so this order was NOT sent to Square. Use "Send to Square".
2026-12-15 10:33:56 UTC [frontend] order=13536 INVOICE_QUEUED INFO Order 13536 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:56 UTC [frontend] order=13536 PUSH_JOB_STARTED INFO Order 13536 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:56 UTC [frontend] order=13536 PUSH_JOB_SKIPPED WARNING Order 13536 (store "test-store", environment "sandbox", status "processing"): Square push job did nothing: order sync on=yes, order found=yes, syncable=yes, already in Square=yes.
2026-12-15 10:33:56 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13536-2 made for order 13536. (square ref INV33)
2026-12-15 10:33:57 UTC [frontend] order=13539 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:57 UTC [frontend] order=13539 PUSH_INLINE INFO Order 13539 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 10:33:57 UTC [frontend] order=13539 PUSH_JOB_STARTED INFO Order 13539 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:57 UTC [frontend] order=13539 PUSH_SENDING INFO Order 13539 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13539 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:57 UTC [frontend] ORDER_CREATED INFO Order 13539 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:57 UTC [frontend] order=13539 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:57 UTC [frontend] order=13539 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:57 UTC [frontend] order=13539 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:57 UTC [frontend] order=13539 INVOICE_QUEUED INFO Order 13539 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:57 UTC [frontend] order=13539 INVOICE_INLINE INFO Order 13539 (store "test-store", environment "sandbox", status "processing"): Making the Square invoice now, in the same request.
2026-12-15 10:33:57 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13539 made for order 13539. (square ref INV34)
2026-12-15 10:33:57 UTC [frontend] order=13539 INVOICE_JOB_SKIPPED INFO Order 13539 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: The order already has a Square invoice.
2026-12-15 10:33:58 UTC [frontend] order=13540 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:58 UTC [frontend] order=13540 PUSH_INLINE INFO Order 13540 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 10:33:58 UTC [frontend] order=13540 PUSH_JOB_STARTED INFO Order 13540 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:58 UTC [frontend] order=13540 PUSH_SENDING INFO Order 13540 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13540 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:58 UTC [frontend] ORDER_CREATED INFO Order 13540 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:58 UTC [frontend] order=13540 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:58 UTC [frontend] order=13540 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 10:33:58 UTC [frontend] order=13540 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 10:33:58 UTC [frontend] order=13540 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 10:33:58 UTC [frontend] order=13540 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 10:33:58 UTC [frontend] order=13540 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 10:33:58 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13540 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ1)
2026-12-15 10:33:58 UTC [frontend] order=13540 INVOICE_SKIPPED INFO Order 13540 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 10:33:58 UTC [frontend] order=13541 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:33:58 UTC [frontend] order=13541 PUSH_INLINE INFO Order 13541 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 10:33:58 UTC [frontend] order=13541 PUSH_JOB_STARTED INFO Order 13541 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:58 UTC [frontend] order=13541 PUSH_SENDING INFO Order 13541 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13541 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:58 UTC [frontend] ORDER_CREATED INFO Order 13541 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:58 UTC [frontend] order=13541 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:58 UTC [frontend] order=13541 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:58 UTC [frontend] order=13541 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:59 UTC [frontend] order=13542 CONFIRM Confirming via "deposit": moving Pending Payment to Preparing.
2026-12-15 10:33:59 UTC [frontend] order=13542 ON_PREPARING_ENTERED The Preparing hook ran for this catering order.
2026-12-15 10:33:59 UTC [frontend] order=13542 CATERING_PREPARING INFO Order 13542 (store "test-store", environment "sandbox", status "processing"): Catering order reached Preparing (confirmed via "deposit"). Order sync on: yes. Store found: yes.
2026-12-15 10:33:59 UTC [frontend] order=13542 PUSH_INLINE INFO Order 13542 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 10:33:59 UTC [frontend] order=13542 PUSH_JOB_STARTED INFO Order 13542 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:33:59 UTC [frontend] order=13542 PUSH_SENDING INFO Order 13542 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13542 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:33:59 UTC [frontend] ORDER_CREATED INFO Order 13542 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:33:59 UTC [frontend] order=13542 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:33:59 UTC [frontend] order=13542 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:33:59 UTC [frontend] order=13542 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:33:59 UTC [frontend] order=13542 INVOICE_QUEUED INFO Order 13542 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:33:59 UTC [frontend] order=13542 INVOICE_INLINE INFO Order 13542 (store "test-store", environment "sandbox", status "processing"): Making the Square invoice now, in the same request.
2026-12-15 10:33:59 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13542 made for order 13542. (square ref INV35)
2026-12-15 10:33:59 UTC [frontend] order=13542 STATUS_CHANGED Status "pending" -> "processing" (caused by WQMS_Catering_Payment::confirm).
2026-12-15 10:33:59 UTC [frontend] order=13542 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 10:33 UTC | deposit_meta="27.50" approved_at="1797330838" via="deposit" | sync_state="synced" square_order_id="SQ1" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 10:33:59 UTC [frontend] order=13542 PULL_NO_CHANGE Square shows the pickup as "RESERVED" and the order is "processing": it is already there or further on, so nothing changed.
2026-12-15 10:33:59 UTC [frontend] order=13542 STATUS_CHANGED Status "processing" -> "prepared" (caused by WQMS_Order_Sync::apply_active_state).
2026-12-15 10:33:59 UTC [frontend] order=13542 MARK_PAID record_payment: cash 82.5 recorded (status completed); sending the update to Square.
2026-12-15 10:33:59 UTC [frontend] order=13542 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 10:33:59 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13542. (square ref SQ1)
2026-12-15 10:33:59 UTC [frontend] order=13542 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 10:33:59 UTC [frontend] order=13542 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 10:33:59 UTC [frontend] order=13542 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 10:34:00 UTC [frontend] order=13542 STATUS_CHANGED Status "prepared" -> "completed" (caused by WQMS_Order_Sync::apply_active_state).
2026-12-15 10:34:00 UTC [frontend] order=13543 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:34:00 UTC [frontend] order=13543 PUSH_JOB_STARTED INFO Order 13543 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:34:00 UTC [frontend] order=13543 PUSH_SENDING INFO Order 13543 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13543 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:34:00 UTC [frontend] ORDER_CREATED INFO Order 13543 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:34:00 UTC [frontend] order=13543 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:34:00 UTC [frontend] order=13543 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:34:00 UTC [frontend] order=13543 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:34:00 UTC [frontend] order=13543 INVOICE_QUEUED INFO Order 13543 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:00 UTC [frontend] order=13543 INVOICE_CUSTOMER_NO_PHONE INFO Order 13543 (store "test-store", environment "sandbox", status "processing"): Square did not accept the phone number on the order, so the Square customer is made without it (the invoice goes by email).
2026-12-15 10:34:00 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13543 made for order 13543. (square ref INV36)
2026-12-15 10:34:00 UTC [frontend] order=13544 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:34:00 UTC [frontend] order=13544 PUSH_JOB_STARTED INFO Order 13544 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:34:01 UTC [frontend] order=13544 PUSH_SENDING INFO Order 13544 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13544 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:34:01 UTC [frontend] ORDER_CREATED INFO Order 13544 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:34:01 UTC [frontend] order=13544 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:34:01 UTC [frontend] order=13544 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:34:01 UTC [frontend] order=13544 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:34:01 UTC [frontend] order=13544 INVOICE_QUEUED INFO Order 13544 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:01 UTC [frontend] order=13544 INVOICE_ERROR_DETAIL ERROR Order 13544 (store "test-store", environment "sandbox", status "processing"): Invoice step "find the customer in Square" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/INVALID_EMAIL_ADDRESS detail=Bad email.]
2026-12-15 10:34:01 UTC [frontend] INVOICE_FAILED ERROR Square invoice (find the customer in Square) for order 13544 stopped (fail): INVALID_REQUEST_ERROR/INVALID_EMAIL_ADDRESS Bad email.
2026-12-15 10:34:01 UTC [frontend] order=13545 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:34:01 UTC [frontend] order=13545 PUSH_JOB_STARTED INFO Order 13545 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:34:01 UTC [frontend] order=13545 PUSH_SENDING INFO Order 13545 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13545 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:34:01 UTC [frontend] ORDER_CREATED INFO Order 13545 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:34:01 UTC [frontend] order=13545 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:34:01 UTC [frontend] order=13545 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:34:01 UTC [frontend] order=13545 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:34:01 UTC [frontend] order=13545 INVOICE_QUEUED INFO Order 13545 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:01 UTC [frontend] order=13545 INVOICE_ERROR_DETAIL ERROR Order 13545 (store "test-store", environment "sandbox", status "processing"): Invoice step "settle the pickup ticket" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try later.]
2026-12-15 10:34:01 UTC [frontend] INVOICE_RETRY WARNING Square invoice (settle the pickup ticket) for order 13545 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Try later.
2026-12-15 10:34:01 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13545 made for order 13545. (square ref INV37)
2026-12-15 10:34:02 UTC [frontend] order=13546 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:34:02 UTC [frontend] order=13546 PUSH_JOB_STARTED INFO Order 13546 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:34:02 UTC [frontend] order=13546 PUSH_SENDING INFO Order 13546 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13546 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:34:02 UTC [frontend] ORDER_CREATED INFO Order 13546 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:34:02 UTC [frontend] order=13546 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:34:02 UTC [frontend] order=13546 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:34:02 UTC [frontend] order=13546 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:34:02 UTC [frontend] order=13546 INVOICE_QUEUED INFO Order 13546 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:02 UTC [frontend] order=13546 INVOICE_ERROR_DETAIL ERROR Order 13546 (store "test-store", environment "sandbox", status "processing"): Invoice step "create the invoice" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try later.]
2026-12-15 10:34:02 UTC [frontend] INVOICE_RETRY WARNING Square invoice (create the invoice) for order 13546 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Try later.
2026-12-15 10:34:02 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13546 made for order 13546. (square ref INV38)
2026-12-15 10:34:02 UTC [frontend] order=13547 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:34:02 UTC [frontend] order=13547 PUSH_JOB_STARTED INFO Order 13547 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:34:02 UTC [frontend] order=13547 PUSH_SENDING INFO Order 13547 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13547 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:34:02 UTC [frontend] ORDER_CREATED INFO Order 13547 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:34:02 UTC [frontend] order=13547 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:34:02 UTC [frontend] order=13547 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:34:02 UTC [frontend] order=13547 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:34:02 UTC [frontend] order=13547 INVOICE_QUEUED INFO Order 13547 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:02 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13547 made for order 13547. (square ref INV39)
2026-12-15 10:34:03 UTC [frontend] order=13548 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:34:03 UTC [frontend] order=13548 PUSH_JOB_STARTED INFO Order 13548 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:34:03 UTC [frontend] order=13548 PUSH_SENDING INFO Order 13548 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13548 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:34:03 UTC [frontend] ORDER_CREATED INFO Order 13548 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:34:03 UTC [frontend] order=13548 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:34:03 UTC [frontend] order=13548 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:34:03 UTC [frontend] order=13548 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:34:03 UTC [frontend] order=13548 INVOICE_QUEUED INFO Order 13548 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:03 UTC [frontend] order=13548 INVOICE_ERROR_DETAIL ERROR Order 13548 (store "test-store", environment "sandbox", status "processing"): Invoice step "settle the pickup ticket" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/ORDER_TOTAL_MISMATCH detail=No.]
2026-12-15 10:34:03 UTC [frontend] INVOICE_FAILED ERROR Square invoice (settle the pickup ticket) for order 13548 stopped (fail): INVALID_REQUEST_ERROR/ORDER_TOTAL_MISMATCH No.
2026-12-15 10:34:03 UTC [frontend] order=13549 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:34:03 UTC [frontend] order=13549 PUSH_JOB_STARTED INFO Order 13549 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:34:03 UTC [frontend] order=13549 PUSH_SENDING INFO Order 13549 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13549", total=110.00 AUD, customer_linked=no.
2026-12-15 10:34:03 UTC [frontend] ORDER_CREATED INFO Order 13549 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:34:03 UTC [frontend] order=13549 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:34:03 UTC [frontend] order=13549 MARK_PAID mark_paid: start. Order total 110.00, paid 0, remaining 110, already marked: no. Payments: none.
2026-12-15 10:34:03 UTC [frontend] order=13549 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:34:03 UTC [frontend] order=13549 INVOICE_QUEUED INFO Order 13549 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:03 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13549 made for order 13549. (square ref INV40)
2026-12-15 10:34:04 UTC [frontend] order=13550 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:34:04 UTC [frontend] order=13550 PUSH_JOB_STARTED INFO Order 13550 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:34:04 UTC [frontend] order=13550 PUSH_SENDING INFO Order 13550 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13550 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:34:04 UTC [frontend] ORDER_CREATED INFO Order 13550 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:34:04 UTC [frontend] order=13550 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:34:04 UTC [frontend] order=13550 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:34:04 UTC [frontend] order=13550 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:34:04 UTC [frontend] order=13550 INVOICE_QUEUED INFO Order 13550 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:04 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13550 made for order 13550. (square ref INV41)
2026-12-15 10:34:04 UTC [frontend] INVOICE_UNPAID_AT_PICKUP WARNING Order 13550 was picked up with its Square invoice still unpaid.
2026-12-15 10:34:04 UTC [frontend] order=13550 STATUS_CHANGED Status "processing" -> "completed" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 10:34:05 UTC [frontend] order=13552 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:34:05 UTC [frontend] order=13552 PUSH_JOB_STARTED INFO Order 13552 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:34:05 UTC [frontend] order=13552 PUSH_SENDING INFO Order 13552 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13552 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:34:05 UTC [frontend] ORDER_CREATED INFO Order 13552 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:34:05 UTC [frontend] order=13552 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:34:05 UTC [frontend] order=13552 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:34:05 UTC [frontend] order=13552 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:34:05 UTC [frontend] order=13552 INVOICE_QUEUED INFO Order 13552 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:05 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13552 made for order 13552. (square ref INV42)
2026-12-15 10:34:05 UTC [frontend] order=13552 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 10:34:05 UTC [frontend] order=13552 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 10:34:05 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13552. (square ref SQ1)
2026-12-15 10:34:05 UTC [frontend] order=13552 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 10:34:05 UTC [frontend] order=13552 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 10:34:05 UTC [frontend] order=13552 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 10:34:05 UTC [frontend] order=13552 STATUS_CHANGED Status "processing" -> "completed" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 10:34:06 UTC [frontend] order=13553 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:34:06 UTC [frontend] order=13553 PUSH_JOB_STARTED INFO Order 13553 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:34:06 UTC [frontend] order=13553 PUSH_SENDING INFO Order 13553 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13553 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:34:06 UTC [frontend] ORDER_CREATED INFO Order 13553 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:34:06 UTC [frontend] order=13553 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:34:06 UTC [frontend] order=13553 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:34:06 UTC [frontend] order=13553 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:34:06 UTC [frontend] order=13553 INVOICE_QUEUED INFO Order 13553 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:06 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13553 made for order 13553. (square ref INV43)
2026-12-15 10:34:06 UTC [frontend] order=13553 PULL_NO_CHANGE Square shows the pickup as "COMPLETED" but the order still owes a balance, so it stays "processing" until that is paid.
2026-12-15 10:34:06 UTC [frontend] INVOICE_UNPAID_AT_PICKUP WARNING Order 13553 was marked Picked up in Square with its invoice unpaid: held, not completed.
2026-12-15 10:34:06 UTC [frontend] order=13553 PULL_NO_CHANGE Square shows the pickup as "COMPLETED" but the order still owes a balance, so it stays "processing" until that is paid.
2026-12-15 10:34:06 UTC [frontend] INVOICE_UNPAID_AT_PICKUP WARNING Order 13553 was marked Picked up in Square with its invoice unpaid: held, not completed.
2026-12-15 10:34:06 UTC [frontend] order=13553 PULL_NO_CHANGE Square shows the pickup as "COMPLETED" but the order still owes a balance, so it stays "processing" until that is paid.
2026-12-15 10:34:06 UTC [frontend] INVOICE_UNPAID_AT_PICKUP WARNING Order 13553 was marked Picked up in Square with its invoice unpaid: held, not completed.
2026-12-15 10:34:06 UTC [frontend] order=13553 STATUS_CHANGED Status "processing" -> "completed" (caused by WQMS_Order_Sync::complete_held).
2026-12-15 10:34:06 UTC [frontend] order=13553 MARK_PAID record_payment: cash 82.5 recorded (status completed); sending the update to Square.
2026-12-15 10:34:06 UTC [frontend] order=13553 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 10:34:06 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13553. (square ref SQ1)
2026-12-15 10:34:06 UTC [frontend] order=13553 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 10:34:06 UTC [frontend] order=13553 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 10:34:06 UTC [frontend] order=13553 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 10:34:07 UTC [frontend] order=13554 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:34:07 UTC [frontend] order=13555 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:34:07 UTC [frontend] order=13555 PUSH_JOB_STARTED INFO Order 13555 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:34:07 UTC [frontend] order=13555 PUSH_SENDING INFO Order 13555 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13555 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:34:07 UTC [frontend] ORDER_CREATED INFO Order 13555 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:34:07 UTC [frontend] order=13555 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:34:07 UTC [frontend] order=13555 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:34:07 UTC [frontend] order=13555 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:34:08 UTC [frontend] order=13556 PUSH_JOB_STARTED INFO Order 13556 (store "test-store", environment "sandbox", status "prepared"): Square push job started (attempt 1).
2026-12-15 10:34:08 UTC [frontend] order=13556 PUSH_SENDING INFO Order 13556 (store "test-store", environment "sandbox", status "prepared"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13556 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:34:08 UTC [frontend] ORDER_CREATED INFO Order 13556 sent to Square as SQ2. (square ref SQ2)
2026-12-15 10:34:08 UTC [frontend] order=13556 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:34:08 UTC [frontend] order=13556 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:34:08 UTC [frontend] order=13556 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:34:08 UTC [frontend] order=13557 PUSH_JOB_STARTED INFO Order 13557 (store "test-store", environment "sandbox", status "completed"): Square push job started (attempt 1).
2026-12-15 10:34:08 UTC [frontend] order=13557 PUSH_SENDING INFO Order 13557 (store "test-store", environment "sandbox", status "completed"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13557 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:34:09 UTC [frontend] ORDER_CREATED INFO Order 13557 sent to Square as SQ3. (square ref SQ3)
2026-12-15 10:34:09 UTC [frontend] order=13557 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:34:09 UTC [frontend] order=13557 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:34:09 UTC [frontend] order=13557 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:34:09 UTC [frontend] order=13558 PUSH_JOB_STARTED INFO Order 13558 (store "test-store", environment "sandbox", status "on-hold"): Square push job started (attempt 1).
2026-12-15 10:34:09 UTC [frontend] order=13558 PUSH_SENDING INFO Order 13558 (store "test-store", environment "sandbox", status "on-hold"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13558 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:34:09 UTC [frontend] ORDER_CREATED INFO Order 13558 sent to Square as SQ4. (square ref SQ4)
2026-12-15 10:34:09 UTC [frontend] order=13558 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:34:09 UTC [frontend] order=13558 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:34:09 UTC [frontend] order=13558 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:34:09 UTC [frontend] order=13559 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:34:10 UTC [frontend] order=13560 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:34:10 UTC [frontend] order=13560 PUSH_JOB_STARTED INFO Order 13560 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:34:10 UTC [frontend] order=13560 PUSH_SENDING INFO Order 13560 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13560 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 10:34:10 UTC [frontend] ORDER_CREATED INFO Order 13560 sent to Square as SQ5. (square ref SQ5)
2026-12-15 10:34:10 UTC [frontend] order=13560 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:34:10 UTC [frontend] order=13560 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 10:34:10 UTC [frontend] order=13560 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 10:34:10 UTC [frontend] order=13560 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 10:34:10 UTC [frontend] order=13560 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 10:34:10 UTC [frontend] order=13560 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 10:34:10 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13560 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ5)
2026-12-15 10:34:10 UTC [frontend] order=13561 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:34:10 UTC [frontend] order=13561 PUSH_SENDING INFO Order 13561 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13561 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 10:34:10 UTC [frontend] ORDER_CREATED INFO Order 13561 sent to Square as SQ6. (square ref SQ6)
2026-12-15 10:34:11 UTC [frontend] order=13470 INVOICE_QUEUED INFO Order 13470 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:11 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13555 made for order 13555. (square ref INV44)
2026-12-15 10:34:11 UTC [frontend] order=13562 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:34:11 UTC [frontend] order=13562 PUSH_JOB_STARTED INFO Order 13562 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:34:11 UTC [frontend] order=13562 PUSH_SENDING INFO Order 13562 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13562 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:34:11 UTC [frontend] ORDER_CREATED INFO Order 13562 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:34:11 UTC [frontend] order=13562 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:34:11 UTC [frontend] order=13562 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:34:11 UTC [frontend] order=13562 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:34:11 UTC [frontend] order=13562 INVOICE_QUEUED INFO Order 13562 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:11 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13562 made for order 13562. (square ref INV45)
2026-12-15 10:34:12 UTC [frontend] order=13563 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:34:12 UTC [frontend] order=13563 PUSH_JOB_STARTED INFO Order 13563 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:34:12 UTC [frontend] order=13563 PUSH_SENDING INFO Order 13563 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13563 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:34:12 UTC [frontend] ORDER_CREATED INFO Order 13563 sent to Square as SQ5. (square ref SQ5)
2026-12-15 10:34:12 UTC [frontend] order=13563 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:34:12 UTC [frontend] order=13563 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:34:12 UTC [frontend] order=13563 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:34:12 UTC [frontend] order=13563 INVOICE_QUEUED INFO Order 13563 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:12 UTC [frontend] order=13564 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:34:12 UTC [frontend] order=13564 PUSH_JOB_STARTED INFO Order 13564 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:34:12 UTC [frontend] order=13564 PUSH_SENDING INFO Order 13564 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13564 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:34:12 UTC [frontend] ORDER_CREATED INFO Order 13564 sent to Square as SQ6. (square ref SQ6)
2026-12-15 10:34:12 UTC [frontend] order=13564 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:34:12 UTC [frontend] order=13564 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:34:12 UTC [frontend] order=13564 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:34:12 UTC [frontend] order=13564 INVOICE_QUEUED INFO Order 13564 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:13 UTC [frontend] order=13565 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:34:13 UTC [frontend] order=13565 PUSH_JOB_STARTED INFO Order 13565 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:34:13 UTC [frontend] order=13565 PUSH_SENDING INFO Order 13565 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13565 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:34:13 UTC [frontend] ORDER_CREATED INFO Order 13565 sent to Square as SQ1. (square ref SQ1)
2026-12-15 10:34:13 UTC [frontend] order=13565 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:34:13 UTC [frontend] order=13565 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:34:13 UTC [frontend] order=13565 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:34:13 UTC [frontend] order=13565 INVOICE_QUEUED INFO Order 13565 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:13 UTC [frontend] order=13566 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:34:14 UTC [frontend] order=13566 PUSH_JOB_STARTED INFO Order 13566 (store "test-store-b", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:34:14 UTC [frontend] order=13566 PUSH_SENDING INFO Order 13566 (store "test-store-b", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-B, merchant=MERCHANT-B, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13566 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:34:14 UTC [frontend] ORDER_CREATED INFO Order 13566 sent to Square as SQ2. (square ref SQ2)
2026-12-15 10:34:14 UTC [frontend] order=13566 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:34:14 UTC [frontend] order=13566 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:34:14 UTC [frontend] order=13566 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:34:14 UTC [frontend] order=13566 INVOICE_QUEUED INFO Order 13566 (store "test-store-b", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:14 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13565 made for order 13565. (square ref INV46)
2026-12-15 10:34:14 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13566 made for order 13566. (square ref INV47)
2026-12-15 10:34:14 UTC [frontend] order=13566 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 10:34:14 UTC [frontend] order=13566 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 10:34:14 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13566. (square ref SQ2)
2026-12-15 10:34:14 UTC [frontend] order=13566 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 10:34:14 UTC [frontend] order=13566 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 10:34:14 UTC [frontend] order=13566 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 10:34:14 UTC [frontend] order=13567 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:34:14 UTC [frontend] order=13567 PUSH_JOB_STARTED INFO Order 13567 (store "test-store-b", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:34:14 UTC [frontend] order=13567 PUSH_SENDING INFO Order 13567 (store "test-store-b", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-B, merchant=MERCHANT-B, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13567 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:34:14 UTC [frontend] ORDER_CREATED INFO Order 13567 sent to Square as SQ9. (square ref SQ9)
2026-12-15 10:34:14 UTC [frontend] order=13567 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:34:14 UTC [frontend] order=13567 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:34:14 UTC [frontend] order=13567 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:34:14 UTC [frontend] order=13567 INVOICE_SKIPPED INFO Order 13567 (store "test-store-b", environment "sandbox", status "processing"): No Square invoice: Invoices are not switched on for this order's store.
2026-12-15 10:34:15 UTC [frontend] order=13568 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:34:15 UTC [frontend] order=13568 PUSH_JOB_STARTED INFO Order 13568 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:34:15 UTC [frontend] order=13568 PUSH_SENDING INFO Order 13568 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13568 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:34:15 UTC [frontend] ORDER_CREATED INFO Order 13568 sent to Square as SQ10. (square ref SQ10)
2026-12-15 10:34:15 UTC [frontend] order=13568 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:34:15 UTC [frontend] order=13568 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:34:15 UTC [frontend] order=13568 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:34:15 UTC [frontend] order=13568 INVOICE_QUEUED INFO Order 13568 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:16 UTC [frontend] order=13569 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 10:34:16 UTC [frontend] order=13569 PUSH_JOB_STARTED INFO Order 13569 (store "test-store-b", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 10:34:16 UTC [frontend] order=13569 PUSH_SENDING INFO Order 13569 (store "test-store-b", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-B, merchant=MERCHANT-B, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13569 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 10:34:16 UTC [frontend] ORDER_CREATED INFO Order 13569 sent to Square as SQ11. (square ref SQ11)
2026-12-15 10:34:16 UTC [frontend] order=13569 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 10:34:16 UTC [frontend] order=13569 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 10:34:16 UTC [frontend] order=13569 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 10:34:16 UTC [frontend] order=13569 INVOICE_QUEUED INFO Order 13569 (store "test-store-b", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:16 UTC [frontend] order=13470 INVOICE_QUEUED INFO Order 13470 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:16 UTC [frontend] order=13482 INVOICE_QUEUED INFO Order 13482 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:16 UTC [frontend] order=13485 INVOICE_QUEUED INFO Order 13485 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:16 UTC [frontend] order=13487 INVOICE_QUEUED INFO Order 13487 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:16 UTC [frontend] order=13488 INVOICE_QUEUED INFO Order 13488 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:16 UTC [frontend] order=13490 INVOICE_QUEUED INFO Order 13490 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:16 UTC [frontend] order=13491 INVOICE_QUEUED INFO Order 13491 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:16 UTC [frontend] order=13492 INVOICE_QUEUED INFO Order 13492 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:16 UTC [frontend] order=13496 INVOICE_QUEUED INFO Order 13496 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:16 UTC [frontend] order=13499 INVOICE_QUEUED INFO Order 13499 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:16 UTC [frontend] order=13513 INVOICE_QUEUED INFO Order 13513 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:16 UTC [frontend] order=13534 INVOICE_QUEUED INFO Order 13534 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:16 UTC [frontend] order=13535 INVOICE_QUEUED INFO Order 13535 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:16 UTC [frontend] order=13541 INVOICE_QUEUED INFO Order 13541 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:16 UTC [frontend] order=13544 INVOICE_QUEUED INFO Order 13544 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:16 UTC [frontend] order=13548 INVOICE_QUEUED INFO Order 13548 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:16 UTC [frontend] order=13563 INVOICE_QUEUED INFO Order 13563 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:16 UTC [frontend] order=13564 INVOICE_QUEUED INFO Order 13564 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 10:34:16 UTC [frontend] order=13568 INVOICE_QUEUED INFO Order 13568 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
--- request FRONTEND / | pid 45712 | user 0 | plugin 1.6.0 | wp 7.2 | wc 11.2.3 | php 8.3.30 ---
2026-12-15 11:01:54 UTC [frontend] order=13597 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:01:54 UTC [frontend] order=13597 PUSH_SENDING INFO Order 13597 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13597 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:01:54 UTC [frontend] ORDER_CREATED INFO Order 13597 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:01:54 UTC [frontend] order=13598 PUSH_SENDING INFO Order 13598 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13598 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:01:54 UTC [frontend] order=13598 SYNC_ERROR_DETAIL ERROR Order 13598 (store "test-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=The order is not valid.]
2026-12-15 11:01:54 UTC [frontend] SYNC_FAILED ERROR Square order sync (create) for order 13598 stopped (failed): INVALID_REQUEST_ERROR/BAD_REQUEST The order is not valid.
2026-12-15 11:01:54 UTC [frontend] order=13599 PUSH_SENDING INFO Order 13599 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13599 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:01:54 UTC [frontend] order=13599 SYNC_ERROR_DETAIL ERROR Order 13599 (store "test-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try again later.]
2026-12-15 11:01:54 UTC [frontend] SYNC_RETRY WARNING Square order sync (create) for order 13599 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Try again later.
2026-12-15 11:01:55 UTC [frontend] order=13600 PUSH_SENDING INFO Order 13600 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13600 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:01:55 UTC [frontend] order=13600 SYNC_ERROR_DETAIL ERROR Order 13600 (store "test-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=blocked. code=wqms_api_error http=401 message=Square rejected the request. square_errors=[AUTHENTICATION_ERROR/UNAUTHORIZED detail=The token is not valid.]
2026-12-15 11:01:55 UTC [frontend] SYNC_FAILED ERROR Square order sync (create) for order 13600 stopped (blocked): AUTHENTICATION_ERROR/UNAUTHORIZED The token is not valid.
2026-12-15 11:01:55 UTC [frontend] order=13601 PUSH_SENDING INFO Order 13601 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13601 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:01:55 UTC [frontend] order=13601 SYNC_ERROR_DETAIL ERROR Order 13601 (store "test-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=blocked. code=wqms_api_error http=403 message=Square rejected the request. square_errors=[AUTHORIZATION_ERROR/INSUFFICIENT_SCOPES detail=Missing ORDERS_WRITE.]
2026-12-15 11:01:55 UTC [frontend] SYNC_FAILED ERROR Square order sync (create) for order 13601 stopped (blocked): AUTHORIZATION_ERROR/INSUFFICIENT_SCOPES Missing ORDERS_WRITE.
2026-12-15 11:01:55 UTC [frontend] order=13602 CONTEXT_NO_STORE ERROR Order 13602 (store "removed-store", environment "sandbox", status "pending"): Blocked before calling Square: the store id on the order does not match any store.
2026-12-15 11:01:55 UTC [frontend] order=13602 SYNC_ERROR_DETAIL ERROR Order 13602 (store "removed-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=fail. code=wqms_sync_no_store http=n/a message=The order's pickup store no longer exists. square_errors=[]
2026-12-15 11:01:55 UTC [frontend] SYNC_FAILED ERROR Square order sync (create) for order 13602 stopped (failed): The order's pickup store no longer exists.
2026-12-15 11:01:55 UTC [frontend] order=13603 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:01:55 UTC [frontend] order=13603 PULL_NO_CHANGE Square shows the pickup as "RESERVED" and the order is "processing": it is already there or further on, so nothing changed.
2026-12-15 11:01:55 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13603 (version 2). (square ref SQP)
2026-12-15 11:01:56 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13603 (version 3). (square ref SQP)
2026-12-15 11:01:56 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13603 (version 4). (square ref SQP)
2026-12-15 11:01:56 UTC [frontend] order=13603 PULL_NO_CHANGE Square shows the pickup as "RESERVED" and the order is "completed": it is already there or further on, so nothing changed.
2026-12-15 11:01:56 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13603 (version 5). (square ref SQP)
2026-12-15 11:01:56 UTC [frontend] order=13603 PULL_STALE Square order version 5 is not newer than the one already applied (5): nothing to do.
2026-12-15 11:01:56 UTC [frontend] order=13604 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:01:56 UTC [frontend] order=13604 PULL_NO_CHANGE Square shows the pickup as "PROPOSED" and the order is "processing" (paid: yes): no status change made.
2026-12-15 11:01:56 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13604 (version 2). (square ref SQN)
2026-12-15 11:01:57 UTC [frontend] order=13605 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:01:57 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13605 (version 2). (square ref SQC)
2026-12-15 11:01:57 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13605 (version 3). (square ref SQC)
2026-12-15 11:01:57 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13606 (version 2). (square ref SQW)
2026-12-15 11:01:59 UTC [frontend] PAYMENT_ORDER_CREATED INFO Square order created for a catering payment of order 13621. (square ref SQ1)
2026-12-15 11:02:00 UTC [frontend] PAYMENT_ORDER_SKIPPED WARNING Square order for the catering payment of order 13623 not created; paying without it: INVALID_REQUEST_ERROR/BAD_REQUEST Not valid.
2026-12-15 11:02:00 UTC [frontend] PAYMENT_ORDER_SKIPPED WARNING Square order for the catering payment of order 13624 not created; paying without it: API_ERROR/INTERNAL_SERVER_ERROR Down.
2026-12-15 11:02:00 UTC [frontend] order=13628 PUSH_JOB_STARTED INFO Order 13628 (store "test-store", environment "sandbox", status "pending"): Square push job started (attempt 1).
2026-12-15 11:02:00 UTC [frontend] order=13628 PUSH_SENDING INFO Order 13628 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13628 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:00 UTC [frontend] order=13628 PUSH_SCHEDULE_REFUSED WARNING Order 13628 (store "test-store", environment "sandbox", status "pending"): Square refused the scheduled pickup: code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=pickup_at must be later than the preparation time.] Sending the order again without the schedule.
2026-12-15 11:02:01 UTC [frontend] ORDER_CREATED INFO Order 13628 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:01 UTC [frontend] order=13628 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:01 UTC [frontend] order=13628 MARK_PAID mark_paid: start. Order total 110.00, paid 55, remaining 55, already marked: no. Payments: deposit square 55 (completed).
2026-12-15 11:02:01 UTC [frontend] order=13628 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:01 UTC [frontend] order=13629 PUSH_JOB_STARTED INFO Order 13629 (store "test-store", environment "sandbox", status "pending"): Square push job started (attempt 1).
2026-12-15 11:02:01 UTC [frontend] order=13629 PUSH_SENDING INFO Order 13629 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13629", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:01 UTC [frontend] order=13629 SYNC_ERROR_DETAIL ERROR Order 13629 (store "test-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=The currency is not supported.]
2026-12-15 11:02:01 UTC [frontend] SYNC_FAILED ERROR Square order sync (create) for order 13629 stopped (failed): INVALID_REQUEST_ERROR/BAD_REQUEST The currency is not supported.
2026-12-15 11:02:01 UTC [frontend] order=13630 CONFIRM Confirming via "deposit": moving Pending Payment to Preparing.
2026-12-15 11:02:01 UTC [frontend] order=13630 ON_PREPARING_ENTERED The Preparing hook ran for this catering order.
2026-12-15 11:02:01 UTC [frontend] order=13630 CATERING_PREPARING INFO Order 13630 (store "test-store", environment "sandbox", status "processing"): Catering order reached Preparing (confirmed via "deposit"). Order sync on: yes. Store found: yes.
2026-12-15 11:02:01 UTC [frontend] order=13630 PUSH_INLINE INFO Order 13630 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:02:01 UTC [frontend] order=13630 PUSH_JOB_STARTED INFO Order 13630 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:01 UTC [frontend] order=13630 PUSH_SENDING INFO Order 13630 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13630 RCPT RFULL", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:01 UTC [frontend] ORDER_CREATED INFO Order 13630 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:01 UTC [frontend] ORDER_TOTAL_DIFFERS WARNING Square ticket total differs for order ***00 vs 11000).
2026-12-15 11:02:01 UTC [frontend] order=13630 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:01 UTC [frontend] order=13630 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:02:01 UTC [frontend] order=13630 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:02:01 UTC [frontend] order=13630 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=10000, tenders=0.
2026-12-15 11:02:01 UTC [frontend] order=13630 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 10000 (needs to be 0).
2026-12-15 11:02:01 UTC [frontend] order=13630 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:02:01 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13630 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ1)
2026-12-15 11:02:02 UTC [frontend] order=13630 STATUS_CHANGED Status "pending" -> "processing" (caused by WQMS_Catering_Payment::confirm).
2026-12-15 11:02:02 UTC [frontend] order=13630 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 11:02 UTC | deposit_meta="110.00" approved_at="1797332521" via="deposit" | sync_state="synced" square_order_id="SQ1" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 11:02:02 UTC [frontend] order=13630 MARK_PAID record_payment: square 110 recorded (status completed); sending the update to Square.
2026-12-15 11:02:02 UTC [frontend] order=13630 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:02:02 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13630. (square ref SQ1)
2026-12-15 11:02:02 UTC [frontend] order=13630 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:02:02 UTC [frontend] order=13630 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:02:02 UTC [frontend] order=13630 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:02:02 UTC [frontend] order=13630 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=5, total=10000, tenders=0.
2026-12-15 11:02:02 UTC [frontend] order=13630 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 10000 (needs to be 0).
2026-12-15 11:02:02 UTC [frontend] order=13630 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:02:02 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13630 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ1)
2026-12-15 11:02:02 UTC [frontend] order=13633 CONFIRM Confirming via "deposit": moving Pending Payment to Preparing.
2026-12-15 11:02:03 UTC [frontend] order=13633 ON_PREPARING_ENTERED The Preparing hook ran for this catering order.
2026-12-15 11:02:03 UTC [frontend] order=13633 CATERING_PREPARING INFO Order 13633 (store "test-store", environment "sandbox", status "processing"): Catering order reached Preparing (confirmed via "deposit"). Order sync on: yes. Store found: yes.
2026-12-15 11:02:03 UTC [frontend] order=13633 PUSH_INLINE INFO Order 13633 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:02:03 UTC [frontend] order=13633 PUSH_JOB_STARTED INFO Order 13633 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:03 UTC [frontend] order=13633 PUSH_SENDING INFO Order 13633 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13633", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:03 UTC [frontend] ORDER_CREATED INFO Order 13633 sent to Square as SQ2. (square ref SQ2)
2026-12-15 11:02:03 UTC [frontend] ORDER_TOTAL_DIFFERS WARNING Square ticket total differs for order ***00 vs 11000).
2026-12-15 11:02:03 UTC [frontend] order=13633 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:03 UTC [frontend] order=13633 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:03 UTC [frontend] order=13633 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:03 UTC [frontend] order=13633 STATUS_CHANGED Status "pending" -> "processing" (caused by WQMS_Catering_Payment::confirm).
2026-12-15 11:02:03 UTC [frontend] order=13633 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 11:02 UTC | deposit_meta="27.50" approved_at="1797332522" via="deposit" | sync_state="synced" square_order_id="SQ2" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 11:02:03 UTC [frontend] order=13633 MARK_PAID record_payment: square 27.5 recorded (status completed); sending the update to Square.
2026-12-15 11:02:03 UTC [frontend] order=13633 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:02:03 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13633. (square ref SQ2)
2026-12-15 11:02:03 UTC [frontend] order=13633 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:02:03 UTC [frontend] order=13633 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:03 UTC [frontend] order=13633 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:03 UTC [frontend] order=13632 CONFIRM Confirming via "deposit": moving Pending Payment to Preparing.
2026-12-15 11:02:03 UTC [frontend] order=13632 ON_PREPARING_ENTERED The Preparing hook ran for this catering order.
2026-12-15 11:02:03 UTC [frontend] order=13632 CATERING_PREPARING INFO Order 13632 (store "test-store", environment "sandbox", status "processing"): Catering order reached Preparing (confirmed via "deposit"). Order sync on: yes. Store found: yes.
2026-12-15 11:02:03 UTC [frontend] order=13632 PUSH_INLINE INFO Order 13632 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:02:03 UTC [frontend] order=13632 PUSH_JOB_STARTED INFO Order 13632 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:03 UTC [frontend] order=13632 PUSH_SENDING INFO Order 13632 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13632", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:03 UTC [frontend] ORDER_CREATED INFO Order 13632 sent to Square as SQ3. (square ref SQ3)
2026-12-15 11:02:03 UTC [frontend] ORDER_TOTAL_DIFFERS WARNING Square ticket total differs for order ***00 vs 11000).
2026-12-15 11:02:03 UTC [frontend] order=13632 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:03 UTC [frontend] order=13632 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:02:03 UTC [frontend] order=13632 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:02:03 UTC [frontend] order=13632 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=10000, tenders=0.
2026-12-15 11:02:03 UTC [frontend] order=13632 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 10000 (needs to be 0).
2026-12-15 11:02:03 UTC [frontend] order=13632 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:02:03 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13632 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ3)
2026-12-15 11:02:03 UTC [frontend] order=13632 STATUS_CHANGED Status "pending" -> "processing" (caused by WQMS_Catering_Payment::confirm).
2026-12-15 11:02:03 UTC [frontend] order=13632 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 11:02 UTC | deposit_meta="110.00" approved_at="1797332522" via="deposit" | sync_state="synced" square_order_id="SQ3" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 11:02:03 UTC [frontend] order=13632 MARK_PAID record_payment: square 110 recorded (status completed); sending the update to Square.
2026-12-15 11:02:03 UTC [frontend] order=13632 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:02:03 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13632. (square ref SQ3)
2026-12-15 11:02:03 UTC [frontend] order=13632 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:02:03 UTC [frontend] order=13632 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:02:03 UTC [frontend] order=13632 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:02:03 UTC [frontend] order=13632 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=5, total=10000, tenders=0.
2026-12-15 11:02:03 UTC [frontend] order=13632 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 10000 (needs to be 0).
2026-12-15 11:02:03 UTC [frontend] order=13632 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:02:03 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13632 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ3)
2026-12-15 11:02:05 UTC [frontend] order=13643 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:05 UTC [frontend] order=13642 INVOICE_SYNC_ERROR ERROR Order 13642 (store "test-store", environment "sandbox", status "pending"): Reading the Square invoice, attempt 1, decision=fail. code=wqms_api_error http=404 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/NOT_FOUND detail=Not handled by the fake Square: GET /v2/invoices/inv0-ABC]
2026-12-15 11:02:05 UTC [frontend] INVOICE_SYNC_FAILED ERROR Reading the Square invoice for order 13642 stopped: INVALID_REQUEST_ERROR/NOT_FOUND Not handled by the fake Square: GET /v2/invoices/inv0-ABC
2026-12-15 11:02:05 UTC [frontend] order=13642 INVOICE_SYNC_ERROR ERROR Order 13642 (store "test-store", environment "sandbox", status "pending"): Reading the Square invoice, attempt 1, decision=fail. code=wqms_api_error http=404 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/NOT_FOUND detail=Not handled by the fake Square: GET /v2/invoices/inv0-ABC]
2026-12-15 11:02:05 UTC [frontend] INVOICE_SYNC_FAILED ERROR Reading the Square invoice for order 13642 stopped: INVALID_REQUEST_ERROR/NOT_FOUND Not handled by the fake Square: GET /v2/invoices/inv0-ABC
2026-12-15 11:02:06 UTC [frontend] order=13644 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:06 UTC [frontend] order=13644 PUSH_JOB_STARTED INFO Order 13644 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:06 UTC [frontend] order=13644 PUSH_SENDING INFO Order 13644 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13644 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:06 UTC [frontend] ORDER_CREATED INFO Order 13644 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:06 UTC [frontend] order=13644 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:06 UTC [frontend] order=13644 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:06 UTC [frontend] order=13644 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:06 UTC [frontend] order=13644 INVOICE_QUEUED INFO Order 13644 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:06 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13644 made for order 13644. (square ref INV1)
2026-12-15 11:02:06 UTC [frontend] order=13644 INVOICE_JOB_SKIPPED INFO Order 13644 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: The order already has a Square invoice.
2026-12-15 11:02:06 UTC [frontend] order=13645 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:06 UTC [frontend] order=13645 PUSH_JOB_STARTED INFO Order 13645 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:06 UTC [frontend] order=13645 PUSH_SENDING INFO Order 13645 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13645 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:07 UTC [frontend] ORDER_CREATED INFO Order 13645 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:07 UTC [frontend] order=13645 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:07 UTC [frontend] order=13645 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:07 UTC [frontend] order=13645 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:07 UTC [frontend] order=13645 INVOICE_JOB_SKIPPED INFO Order 13645 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: Square invoices for catering are switched off.
2026-12-15 11:02:07 UTC [frontend] order=13646 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:07 UTC [frontend] order=13646 PUSH_SENDING INFO Order 13646 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13646 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:02:07 UTC [frontend] ORDER_CREATED INFO Order 13646 sent to Square as SQ2. (square ref SQ2)
2026-12-15 11:02:07 UTC [frontend] order=13647 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:07 UTC [frontend] order=13647 PUSH_JOB_STARTED INFO Order 13647 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:07 UTC [frontend] order=13647 PUSH_SENDING INFO Order 13647 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13647 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:07 UTC [frontend] ORDER_CREATED INFO Order 13647 sent to Square as SQ3. (square ref SQ3)
2026-12-15 11:02:08 UTC [frontend] order=13647 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:08 UTC [frontend] order=13647 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:02:08 UTC [frontend] order=13647 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:02:08 UTC [frontend] order=13647 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 11:02:08 UTC [frontend] order=13647 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 11:02:08 UTC [frontend] order=13647 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:02:08 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13647 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ3)
2026-12-15 11:02:08 UTC [frontend] order=13647 INVOICE_SKIPPED INFO Order 13647 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 11:02:08 UTC [frontend] order=13647 INVOICE_JOB_SKIPPED INFO Order 13647 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: Nothing is owed, so no invoice is needed.
2026-12-15 11:02:08 UTC [frontend] order=13648 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:08 UTC [frontend] order=13648 PUSH_JOB_STARTED INFO Order 13648 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:08 UTC [frontend] order=13648 PUSH_SENDING INFO Order 13648 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13648 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:08 UTC [frontend] ORDER_CREATED INFO Order 13648 sent to Square as SQ4. (square ref SQ4)
2026-12-15 11:02:08 UTC [frontend] order=13648 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:08 UTC [frontend] order=13648 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:08 UTC [frontend] order=13648 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:08 UTC [frontend] order=13648 INVOICE_SKIPPED INFO Order 13648 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Invoices are not switched on for this order's store.
2026-12-15 11:02:08 UTC [frontend] order=13648 INVOICE_JOB_SKIPPED INFO Order 13648 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: Invoices are not switched on for this order's store.
2026-12-15 11:02:08 UTC [frontend] order=13649 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:08 UTC [frontend] order=13649 PUSH_JOB_STARTED INFO Order 13649 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:08 UTC [frontend] order=13649 PUSH_SENDING INFO Order 13649 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13649 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:08 UTC [frontend] ORDER_CREATED INFO Order 13649 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:08 UTC [frontend] order=13649 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:08 UTC [frontend] order=13649 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:08 UTC [frontend] order=13649 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:08 UTC [frontend] order=13649 INVOICE_QUEUED INFO Order 13649 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:09 UTC [frontend] order=13649 INVOICE_ERROR_DETAIL ERROR Order 13649 (store "test-store", environment "sandbox", status "processing"): Invoice step "create the invoice" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=The invoice is not valid.]
2026-12-15 11:02:09 UTC [frontend] INVOICE_FAILED ERROR Square invoice (create the invoice) for order 13649 stopped (fail): INVALID_REQUEST_ERROR/BAD_REQUEST The invoice is not valid.
2026-12-15 11:02:09 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13649 made for order 13649. (square ref INV2)
2026-12-15 11:02:09 UTC [frontend] order=13650 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:09 UTC [frontend] order=13650 PUSH_JOB_STARTED INFO Order 13650 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:09 UTC [frontend] order=13650 PUSH_SENDING INFO Order 13650 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13650 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:09 UTC [frontend] ORDER_CREATED INFO Order 13650 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:09 UTC [frontend] order=13650 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:09 UTC [frontend] order=13650 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:09 UTC [frontend] order=13650 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:09 UTC [frontend] order=13650 INVOICE_QUEUED INFO Order 13650 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:09 UTC [frontend] order=13650 INVOICE_ERROR_DETAIL ERROR Order 13650 (store "test-store", environment "sandbox", status "processing"): Invoice step "create the invoice" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try again later.]
2026-12-15 11:02:09 UTC [frontend] INVOICE_RETRY WARNING Square invoice (create the invoice) for order 13650 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Try again later.
2026-12-15 11:02:09 UTC [frontend] order=13651 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:10 UTC [frontend] order=13651 PUSH_JOB_STARTED INFO Order 13651 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:10 UTC [frontend] order=13651 PUSH_SENDING INFO Order 13651 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13651 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:10 UTC [frontend] ORDER_CREATED INFO Order 13651 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:10 UTC [frontend] order=13651 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:10 UTC [frontend] order=13651 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:10 UTC [frontend] order=13651 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:10 UTC [frontend] order=13651 INVOICE_QUEUED INFO Order 13651 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:10 UTC [frontend] INVOICE_FAILED ERROR Square invoice (invoice) for order 13651 stopped (blocked): Square has not granted this store: INVOICES_READ, INVOICES_WRITE. Reconnect the store to Square and approve every permission, then try again.
2026-12-15 11:02:10 UTC [frontend] order=13652 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:10 UTC [frontend] INVOICE_FAILED ERROR Square invoice (invoice) for order 13652 stopped (blocked): the order is not in Square yet. Send it to Square first ("Sync order to Square"), then create the invoice.
2026-12-15 11:02:11 UTC [frontend] order=13653 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:11 UTC [frontend] order=13653 PUSH_JOB_STARTED INFO Order 13653 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:11 UTC [frontend] order=13653 PUSH_SENDING INFO Order 13653 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13653 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:11 UTC [frontend] ORDER_CREATED INFO Order 13653 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:11 UTC [frontend] order=13653 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:11 UTC [frontend] order=13653 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:11 UTC [frontend] order=13653 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:11 UTC [frontend] order=13653 INVOICE_QUEUED INFO Order 13653 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:11 UTC [frontend] INVOICE_FAILED ERROR Square invoice (invoice) for order 13653 stopped (blocked): the Square order is not open, or already has a payment on it, so it cannot be invoiced.
2026-12-15 11:02:11 UTC [frontend] order=13654 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:11 UTC [frontend] order=13654 PUSH_JOB_STARTED INFO Order 13654 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:11 UTC [frontend] order=13654 PUSH_SENDING INFO Order 13654 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13654 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:11 UTC [frontend] ORDER_CREATED INFO Order 13654 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:11 UTC [frontend] order=13654 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:11 UTC [frontend] order=13654 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:11 UTC [frontend] order=13654 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:11 UTC [frontend] order=13654 INVOICE_QUEUED INFO Order 13654 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:11 UTC [frontend] order=13654 INVOICE_ERROR_DETAIL ERROR Order 13654 (store "test-store", environment "sandbox", status "processing"): Invoice step "find the customer in Square" attempt 1 failed, decision=fail. code=wqms_invoice_customer http=422 message=The order has no email address, which Square needs for an invoice. square_errors=[]
2026-12-15 11:02:11 UTC [frontend] INVOICE_FAILED ERROR Square invoice (find the customer in Square) for order 13654 stopped (fail): The order has no email address, which Square needs for an invoice.
2026-12-15 11:02:12 UTC [frontend] order=13655 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:12 UTC [frontend] order=13655 PUSH_JOB_STARTED INFO Order 13655 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:12 UTC [frontend] order=13655 PUSH_SENDING INFO Order 13655 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13655 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:12 UTC [frontend] ORDER_CREATED INFO Order 13655 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:12 UTC [frontend] order=13655 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:12 UTC [frontend] order=13655 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:12 UTC [frontend] order=13655 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:12 UTC [frontend] order=13655 INVOICE_QUEUED INFO Order 13655 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:12 UTC [frontend] order=13655 INVOICE_ERROR_DETAIL ERROR Order 13655 (store "test-store", environment "sandbox", status "processing"): Invoice step "settle the pickup ticket" attempt 1 failed, decision=fail. code=wqms_invoice_total http=422 message=The Square order could not be made to total what is still owed, so no invoice was made. square_errors=[]
2026-12-15 11:02:12 UTC [frontend] INVOICE_FAILED ERROR Square invoice (settle the pickup ticket) for order 13655 stopped (fail): The Square order could not be made to total what is still owed, so no invoice was made.
2026-12-15 11:02:12 UTC [frontend] order=13656 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:12 UTC [frontend] order=13656 PUSH_JOB_STARTED INFO Order 13656 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:12 UTC [frontend] order=13656 PUSH_SENDING INFO Order 13656 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13656 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:12 UTC [frontend] ORDER_CREATED INFO Order 13656 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:12 UTC [frontend] order=13656 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:12 UTC [frontend] order=13656 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:12 UTC [frontend] order=13656 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:12 UTC [frontend] order=13656 INVOICE_QUEUED INFO Order 13656 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:13 UTC [frontend] order=13656 INVOICE_ERROR_DETAIL ERROR Order 13656 (store "test-store", environment "sandbox", status "processing"): Invoice step "publish the invoice" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Square is busy.]
2026-12-15 11:02:13 UTC [frontend] INVOICE_RETRY WARNING Square invoice (publish the invoice) for order 13656 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Square is busy.
2026-12-15 11:02:13 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13656 made for order 13656. (square ref INV3)
2026-12-15 11:02:13 UTC [frontend] order=13657 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:13 UTC [frontend] order=13657 PUSH_JOB_STARTED INFO Order 13657 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:13 UTC [frontend] order=13657 PUSH_SENDING INFO Order 13657 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13657 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:13 UTC [frontend] ORDER_CREATED INFO Order 13657 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:13 UTC [frontend] order=13657 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:13 UTC [frontend] order=13657 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:13 UTC [frontend] order=13657 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:13 UTC [frontend] order=13657 INVOICE_QUEUED INFO Order 13657 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:13 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13657 made for order 13657. (square ref INV4)
2026-12-15 11:02:13 UTC [frontend] order=13657 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 11:02:13 UTC [frontend] order=13657 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:02:13 UTC [frontend] order=13658 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:14 UTC [frontend] order=13658 PUSH_JOB_STARTED INFO Order 13658 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:14 UTC [frontend] order=13658 PUSH_SENDING INFO Order 13658 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13658 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:14 UTC [frontend] ORDER_CREATED INFO Order 13658 sent to Square as SQ5. (square ref SQ5)
2026-12-15 11:02:14 UTC [frontend] order=13658 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:14 UTC [frontend] order=13658 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 11:02:14 UTC [frontend] order=13658 MARK_PAID mark_paid: money taken in Square online 27.5; recorded at the store via cash; to record in Square: 8250 minor units.
2026-12-15 11:02:14 UTC [frontend] order=13658 MARK_PAID mark_paid: Square order SQ5 read: ok; state=OPEN, version=1, total=11000, tenders=0, discounts=0.
2026-12-15 11:02:14 UTC [frontend] order=13658 MARK_PAID mark_paid: discount try 1: asked for 2750 off, Square total is now 7975 (wanted 8250).
2026-12-15 11:02:14 UTC [frontend] order=13658 MARK_PAID mark_paid: discount try 2: asked for 2500 off, Square total is now 8250 (wanted 8250).
2026-12-15 11:02:14 UTC [frontend] order=13658 MARK_PAID mark_paid: creating a EXTERNAL payment of 8250 against Square order SQ5.
2026-12-15 11:02:14 UTC [frontend] order=13658 MARK_PAID mark_paid: Square payment answer: ok, payment EXT6, status COMPLETED
2026-12-15 11:02:14 UTC [frontend] CATERING_MARKED_PAID INFO Order 13658 marked paid in Square. (square ref SQ5)
2026-12-15 11:02:14 UTC [frontend] order=13658 MARK_PAID mark_paid: DONE, the order is marked paid in Square.
2026-12-15 11:02:14 UTC [frontend] order=13658 INVOICE_SKIPPED INFO Order 13658 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 11:02:14 UTC [frontend] order=13659 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:14 UTC [frontend] order=13659 PUSH_JOB_STARTED INFO Order 13659 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:14 UTC [frontend] order=13659 PUSH_SENDING INFO Order 13659 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13659 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:14 UTC [frontend] ORDER_CREATED INFO Order 13659 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:14 UTC [frontend] order=13659 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:14 UTC [frontend] order=13659 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:14 UTC [frontend] order=13659 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:14 UTC [frontend] order=13659 INVOICE_QUEUED INFO Order 13659 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:15 UTC [frontend] order=13660 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:15 UTC [frontend] order=13660 PUSH_SENDING INFO Order 13660 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13660 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:02:15 UTC [frontend] ORDER_CREATED INFO Order 13660 sent to Square as SQ2. (square ref SQ2)
2026-12-15 11:02:15 UTC [frontend] order=13661 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:15 UTC [frontend] order=13661 PUSH_JOB_STARTED INFO Order 13661 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:15 UTC [frontend] order=13661 PUSH_SENDING INFO Order 13661 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13661 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:15 UTC [frontend] ORDER_CREATED INFO Order 13661 sent to Square as SQ3. (square ref SQ3)
2026-12-15 11:02:15 UTC [frontend] order=13661 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:15 UTC [frontend] order=13661 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:02:15 UTC [frontend] order=13661 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:02:15 UTC [frontend] order=13661 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 11:02:15 UTC [frontend] order=13661 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 11:02:15 UTC [frontend] order=13661 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:02:15 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13661 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ3)
2026-12-15 11:02:15 UTC [frontend] order=13661 INVOICE_SKIPPED INFO Order 13661 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 11:02:15 UTC [frontend] order=13662 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:16 UTC [frontend] order=13662 PUSH_JOB_STARTED INFO Order 13662 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:16 UTC [frontend] order=13662 PUSH_SENDING INFO Order 13662 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13662 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:16 UTC [frontend] ORDER_CREATED INFO Order 13662 sent to Square as SQ4. (square ref SQ4)
2026-12-15 11:02:16 UTC [frontend] order=13662 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:16 UTC [frontend] order=13662 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:16 UTC [frontend] order=13662 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:16 UTC [frontend] order=13663 INVOICE_QUEUED INFO Order 13663 (store "test-store", environment "sandbox", status "pending"): Square invoice queued.
2026-12-15 11:02:16 UTC [frontend] order=13667 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:17 UTC [frontend] order=13667 PUSH_JOB_STARTED INFO Order 13667 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:17 UTC [frontend] order=13667 PUSH_SENDING INFO Order 13667 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13667 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:17 UTC [frontend] ORDER_CREATED INFO Order 13667 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:17 UTC [frontend] order=13667 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:17 UTC [frontend] order=13667 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:17 UTC [frontend] order=13667 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:17 UTC [frontend] order=13667 INVOICE_QUEUED INFO Order 13667 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:17 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13667 made for order 13667. (square ref INV5)
2026-12-15 11:02:17 UTC [frontend] order=13667 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:02:17 UTC [frontend] order=13667 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:02:17 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13667. (square ref SQ1)
2026-12-15 11:02:17 UTC [frontend] order=13667 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:02:17 UTC [frontend] order=13667 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:02:17 UTC [frontend] order=13667 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:02:17 UTC [frontend] order=13668 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:17 UTC [frontend] order=13668 PUSH_JOB_STARTED INFO Order 13668 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:17 UTC [frontend] order=13668 PUSH_SENDING INFO Order 13668 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13668 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:17 UTC [frontend] ORDER_CREATED INFO Order 13668 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:17 UTC [frontend] order=13668 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:17 UTC [frontend] order=13668 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:17 UTC [frontend] order=13668 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:17 UTC [frontend] order=13668 INVOICE_QUEUED INFO Order 13668 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:17 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13668 made for order 13668. (square ref INV6)
2026-12-15 11:02:18 UTC [frontend] order=13668 MARK_PAID record_payment: cash 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:02:18 UTC [frontend] order=13668 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:02:18 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13668. (square ref SQ1)
2026-12-15 11:02:18 UTC [frontend] order=13668 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:02:18 UTC [frontend] order=13668 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 11:02:18 UTC [frontend] order=13668 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:02:18 UTC [frontend] order=13669 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:18 UTC [frontend] order=13669 PUSH_JOB_STARTED INFO Order 13669 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:18 UTC [frontend] order=13669 PUSH_SENDING INFO Order 13669 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13669 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:18 UTC [frontend] ORDER_CREATED INFO Order 13669 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:18 UTC [frontend] order=13669 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:18 UTC [frontend] order=13669 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:18 UTC [frontend] order=13669 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:18 UTC [frontend] order=13669 INVOICE_QUEUED INFO Order 13669 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:18 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13669 made for order 13669. (square ref INV7)
2026-12-15 11:02:18 UTC [frontend] order=13669 MARK_PAID record_payment: card 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:02:18 UTC [frontend] order=13669 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:02:18 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13669. (square ref SQ1)
2026-12-15 11:02:18 UTC [frontend] order=13669 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:02:18 UTC [frontend] order=13669 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance card 82.5 (completed).
2026-12-15 11:02:18 UTC [frontend] order=13669 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:02:19 UTC [frontend] order=13670 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:19 UTC [frontend] order=13670 PUSH_JOB_STARTED INFO Order 13670 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:19 UTC [frontend] order=13670 PUSH_SENDING INFO Order 13670 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13670 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:19 UTC [frontend] ORDER_CREATED INFO Order 13670 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:19 UTC [frontend] order=13670 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:19 UTC [frontend] order=13670 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:19 UTC [frontend] order=13670 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:19 UTC [frontend] order=13670 INVOICE_QUEUED INFO Order 13670 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:19 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13670 made for order 13670. (square ref INV8)
2026-12-15 11:02:19 UTC [frontend] order=13670 MARK_PAID record_payment: other 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:02:19 UTC [frontend] order=13670 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:02:19 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13670. (square ref SQ1)
2026-12-15 11:02:19 UTC [frontend] order=13670 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:02:19 UTC [frontend] order=13670 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance other 82.5 (completed).
2026-12-15 11:02:19 UTC [frontend] order=13670 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:02:19 UTC [frontend] order=13671 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:19 UTC [frontend] order=13671 PUSH_JOB_STARTED INFO Order 13671 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:19 UTC [frontend] order=13671 PUSH_SENDING INFO Order 13671 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13671 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:19 UTC [frontend] ORDER_CREATED INFO Order 13671 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:19 UTC [frontend] order=13671 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:19 UTC [frontend] order=13671 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:19 UTC [frontend] order=13671 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:20 UTC [frontend] order=13671 INVOICE_QUEUED INFO Order 13671 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:20 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13671 made for order 13671. (square ref INV9)
2026-12-15 11:02:20 UTC [frontend] order=13671 MARK_PAID record_payment: other 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:02:20 UTC [frontend] order=13671 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:02:20 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13671. (square ref SQ1)
2026-12-15 11:02:20 UTC [frontend] order=13671 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:02:20 UTC [frontend] order=13671 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance other 82.5 (completed).
2026-12-15 11:02:20 UTC [frontend] order=13671 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:02:20 UTC [frontend] order=13672 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:20 UTC [frontend] order=13672 PUSH_JOB_STARTED INFO Order 13672 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:20 UTC [frontend] order=13672 PUSH_SENDING INFO Order 13672 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13672 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:20 UTC [frontend] ORDER_CREATED INFO Order 13672 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:20 UTC [frontend] order=13672 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:20 UTC [frontend] order=13672 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:20 UTC [frontend] order=13672 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:20 UTC [frontend] order=13672 INVOICE_QUEUED INFO Order 13672 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:20 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13672 made for order 13672. (square ref INV10)
2026-12-15 11:02:20 UTC [frontend] order=13672 MARK_PAID record_payment: other 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:02:20 UTC [frontend] order=13672 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:02:20 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13672. (square ref SQ1)
2026-12-15 11:02:20 UTC [frontend] order=13672 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:02:20 UTC [frontend] order=13672 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance other 82.5 (completed).
2026-12-15 11:02:20 UTC [frontend] order=13672 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:02:21 UTC [frontend] order=13673 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:21 UTC [frontend] order=13673 PUSH_JOB_STARTED INFO Order 13673 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:21 UTC [frontend] order=13673 PUSH_SENDING INFO Order 13673 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13673 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:21 UTC [frontend] ORDER_CREATED INFO Order 13673 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:21 UTC [frontend] order=13673 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:21 UTC [frontend] order=13673 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:21 UTC [frontend] order=13673 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:21 UTC [frontend] order=13673 INVOICE_QUEUED INFO Order 13673 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:21 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13673 made for order 13673. (square ref INV11)
2026-12-15 11:02:21 UTC [frontend] order=13673 MARK_PAID record_payment: other 40 recorded (status completed); sending the update to Square.
2026-12-15 11:02:21 UTC [frontend] order=13673 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:02:21 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13673. (square ref SQ1)
2026-12-15 11:02:21 UTC [frontend] order=13673 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:02:21 UTC [frontend] order=13673 MARK_PAID mark_paid: start. Order total 110.00, paid 67.5, remaining 42.5, already marked: no. Payments: deposit square 27.5 (completed); balance other 40 (completed).
2026-12-15 11:02:21 UTC [frontend] order=13673 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:02:21 UTC [frontend] order=13673 MARK_PAID record_payment: other 42.5 recorded (status completed); sending the update to Square.
2026-12-15 11:02:21 UTC [frontend] order=13673 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:02:21 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13673. (square ref SQ1)
2026-12-15 11:02:21 UTC [frontend] order=13673 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:02:21 UTC [frontend] order=13673 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance other 40 (completed); balance other 42.5 (completed).
2026-12-15 11:02:21 UTC [frontend] order=13673 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:02:22 UTC [frontend] order=13674 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:22 UTC [frontend] order=13674 PUSH_JOB_STARTED INFO Order 13674 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:22 UTC [frontend] order=13674 PUSH_SENDING INFO Order 13674 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13674 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:22 UTC [frontend] ORDER_CREATED INFO Order 13674 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:22 UTC [frontend] order=13674 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:22 UTC [frontend] order=13674 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:22 UTC [frontend] order=13674 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:22 UTC [frontend] order=13674 INVOICE_QUEUED INFO Order 13674 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:22 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13674 made for order 13674. (square ref INV12)
2026-12-15 11:02:22 UTC [frontend] order=13675 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:22 UTC [frontend] order=13675 PUSH_JOB_STARTED INFO Order 13675 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:22 UTC [frontend] order=13675 PUSH_SENDING INFO Order 13675 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13675 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:22 UTC [frontend] ORDER_CREATED INFO Order 13675 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:22 UTC [frontend] order=13675 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:22 UTC [frontend] order=13675 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:22 UTC [frontend] order=13675 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:22 UTC [frontend] order=13675 INVOICE_QUEUED INFO Order 13675 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:22 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13675 made for order 13675. (square ref INV13)
2026-12-15 11:02:22 UTC [frontend] order=13675 INVOICE_SYNC_ERROR ERROR Order 13675 (store "test-store", environment "sandbox", status "processing"): Reading the Square invoice, attempt 1, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try later.]
2026-12-15 11:02:22 UTC [frontend] order=13675 INVOICE_SYNC_ERROR ERROR Order 13675 (store "test-store", environment "sandbox", status "processing"): Reading the Square invoice, attempt 1, decision=fail. code=wqms_api_error http=404 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/NOT_FOUND detail=No such invoice.]
2026-12-15 11:02:22 UTC [frontend] INVOICE_SYNC_FAILED ERROR Reading the Square invoice for order 13675 stopped: INVALID_REQUEST_ERROR/NOT_FOUND No such invoice.
2026-12-15 11:02:23 UTC [frontend] order=13676 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:23 UTC [frontend] order=13676 PUSH_JOB_STARTED INFO Order 13676 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:23 UTC [frontend] order=13676 PUSH_SENDING INFO Order 13676 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13676 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:23 UTC [frontend] ORDER_CREATED INFO Order 13676 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:23 UTC [frontend] order=13676 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:23 UTC [frontend] order=13676 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:23 UTC [frontend] order=13676 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:23 UTC [frontend] order=13677 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:23 UTC [frontend] order=13677 PUSH_JOB_STARTED INFO Order 13677 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:23 UTC [frontend] order=13677 PUSH_SENDING INFO Order 13677 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13677 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:23 UTC [frontend] ORDER_CREATED INFO Order 13677 sent to Square as SQ2. (square ref SQ2)
2026-12-15 11:02:23 UTC [frontend] order=13677 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:23 UTC [frontend] order=13677 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:23 UTC [frontend] order=13677 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:23 UTC [frontend] order=13677 INVOICE_QUEUED INFO Order 13677 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:24 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13677 made for order 13677. (square ref INV14)
2026-12-15 11:02:24 UTC [frontend] order=13677 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:02:24 UTC [frontend] order=13677 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:02:24 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13677. (square ref SQ2)
2026-12-15 11:02:24 UTC [frontend] order=13677 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:02:24 UTC [frontend] order=13677 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:02:24 UTC [frontend] order=13677 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:02:24 UTC [frontend] order=13679 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:24 UTC [frontend] order=13679 PUSH_JOB_STARTED INFO Order 13679 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:24 UTC [frontend] order=13679 PUSH_SENDING INFO Order 13679 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13679 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:24 UTC [frontend] ORDER_CREATED INFO Order 13679 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:24 UTC [frontend] order=13679 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:24 UTC [frontend] order=13679 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:24 UTC [frontend] order=13679 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:24 UTC [frontend] order=13679 INVOICE_QUEUED INFO Order 13679 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:24 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13679 made for order 13679. (square ref INV15)
2026-12-15 11:02:24 UTC [frontend] order=13679 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:02:24 UTC [frontend] order=13679 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:02:24 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13679. (square ref SQ1)
2026-12-15 11:02:24 UTC [frontend] order=13679 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:02:24 UTC [frontend] order=13679 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:02:24 UTC [frontend] order=13679 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:02:25 UTC [frontend] order=13681 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:25 UTC [frontend] order=13681 PUSH_JOB_STARTED INFO Order 13681 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:25 UTC [frontend] order=13681 PUSH_SENDING INFO Order 13681 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13681 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:25 UTC [frontend] ORDER_CREATED INFO Order 13681 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:25 UTC [frontend] order=13681 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:25 UTC [frontend] order=13681 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:25 UTC [frontend] order=13681 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:25 UTC [frontend] order=13681 INVOICE_QUEUED INFO Order 13681 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:25 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13681 made for order 13681. (square ref INV16)
2026-12-15 11:02:26 UTC [frontend] order=13682 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:26 UTC [frontend] order=13682 PUSH_JOB_STARTED INFO Order 13682 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:26 UTC [frontend] order=13682 PUSH_SENDING INFO Order 13682 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13682 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:26 UTC [frontend] ORDER_CREATED INFO Order 13682 sent to Square as SQ5. (square ref SQ5)
2026-12-15 11:02:26 UTC [frontend] order=13682 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:26 UTC [frontend] order=13682 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:26 UTC [frontend] order=13682 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:26 UTC [frontend] order=13682 INVOICE_QUEUED INFO Order 13682 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:26 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13682 made for order 13682. (square ref INV17)
2026-12-15 11:02:26 UTC [frontend] order=13682 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:02:26 UTC [frontend] order=13682 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:02:26 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13682. (square ref SQ5)
2026-12-15 11:02:26 UTC [frontend] order=13682 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:02:26 UTC [frontend] order=13682 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:02:26 UTC [frontend] order=13682 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:02:26 UTC [frontend] order=13683 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:26 UTC [frontend] order=13683 PUSH_JOB_STARTED INFO Order 13683 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:26 UTC [frontend] order=13683 PUSH_SENDING INFO Order 13683 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13683 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:26 UTC [frontend] ORDER_CREATED INFO Order 13683 sent to Square as SQ9. (square ref SQ9)
2026-12-15 11:02:26 UTC [frontend] order=13683 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:26 UTC [frontend] order=13683 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:02:26 UTC [frontend] order=13683 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:02:26 UTC [frontend] order=13683 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 11:02:26 UTC [frontend] order=13683 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 11:02:26 UTC [frontend] order=13683 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:02:26 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13683 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ9)
2026-12-15 11:02:26 UTC [frontend] order=13683 INVOICE_SKIPPED INFO Order 13683 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 11:02:27 UTC [frontend] order=13684 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:27 UTC [frontend] order=13684 PUSH_JOB_STARTED INFO Order 13684 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:27 UTC [frontend] order=13684 PUSH_SENDING INFO Order 13684 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13684 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:27 UTC [frontend] ORDER_CREATED INFO Order 13684 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:27 UTC [frontend] order=13684 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:27 UTC [frontend] order=13684 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:27 UTC [frontend] order=13684 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:27 UTC [frontend] order=13684 INVOICE_QUEUED INFO Order 13684 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:27 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13684 made for order 13684. (square ref INV18)
2026-12-15 11:02:27 UTC [frontend] order=13685 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:27 UTC [frontend] order=13685 PUSH_JOB_STARTED INFO Order 13685 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:27 UTC [frontend] order=13685 PUSH_SENDING INFO Order 13685 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13685 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:27 UTC [frontend] ORDER_CREATED INFO Order 13685 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:28 UTC [frontend] order=13685 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:28 UTC [frontend] order=13685 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:28 UTC [frontend] order=13685 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:28 UTC [frontend] order=13685 INVOICE_QUEUED INFO Order 13685 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:28 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13685 made for order 13685. (square ref INV19)
2026-12-15 11:02:28 UTC [frontend] order=13685 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:02:28 UTC [frontend] INVOICE_CANCELLED INFO Square invoice WC-13685 cancelled for order 13685. (square ref INV19)
2026-12-15 11:02:28 UTC [frontend] order=13686 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:28 UTC [frontend] order=13686 PUSH_JOB_STARTED INFO Order 13686 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:28 UTC [frontend] order=13686 PUSH_SENDING INFO Order 13686 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13686 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:28 UTC [frontend] ORDER_CREATED INFO Order 13686 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:28 UTC [frontend] order=13686 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:28 UTC [frontend] order=13686 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:28 UTC [frontend] order=13686 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:28 UTC [frontend] order=13686 INVOICE_QUEUED INFO Order 13686 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:28 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13686 made for order 13686. (square ref INV20)
2026-12-15 11:02:29 UTC [frontend] order=13686 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:02:29 UTC [frontend] order=13687 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:29 UTC [frontend] order=13687 PUSH_JOB_STARTED INFO Order 13687 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:29 UTC [frontend] order=13687 PUSH_SENDING INFO Order 13687 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13687 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:29 UTC [frontend] ORDER_CREATED INFO Order 13687 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:29 UTC [frontend] order=13687 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:29 UTC [frontend] order=13687 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:29 UTC [frontend] order=13687 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:29 UTC [frontend] order=13687 INVOICE_QUEUED INFO Order 13687 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:29 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13687 made for order 13687. (square ref INV21)
2026-12-15 11:02:30 UTC [frontend] order=13687 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:02:30 UTC [frontend] order=13687 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:02:30 UTC [frontend] order=13687 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:02:30 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13687. (square ref SQ1)
2026-12-15 11:02:30 UTC [frontend] order=13687 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:02:30 UTC [frontend] order=13687 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:02:30 UTC [frontend] order=13687 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:02:30 UTC [frontend] order=13688 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:31 UTC [frontend] order=13689 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:31 UTC [frontend] order=13689 PUSH_JOB_STARTED INFO Order 13689 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:31 UTC [frontend] order=13689 PUSH_SENDING INFO Order 13689 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13689 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:31 UTC [frontend] ORDER_CREATED INFO Order 13689 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:31 UTC [frontend] order=13689 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:31 UTC [frontend] order=13689 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:02:31 UTC [frontend] order=13689 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:02:31 UTC [frontend] order=13689 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 11:02:31 UTC [frontend] order=13689 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 11:02:31 UTC [frontend] order=13689 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:02:31 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13689 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ1)
2026-12-15 11:02:31 UTC [frontend] order=13689 INVOICE_SKIPPED INFO Order 13689 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 11:02:31 UTC [frontend] order=13689 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:02:31 UTC [frontend] order=13690 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:31 UTC [frontend] order=13690 PUSH_JOB_STARTED INFO Order 13690 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:31 UTC [frontend] order=13690 PUSH_SENDING INFO Order 13690 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13690 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:31 UTC [frontend] ORDER_CREATED INFO Order 13690 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:31 UTC [frontend] order=13690 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:31 UTC [frontend] order=13690 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:31 UTC [frontend] order=13690 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:31 UTC [frontend] order=13690 INVOICE_QUEUED INFO Order 13690 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:31 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13690 made for order 13690. (square ref INV22)
2026-12-15 11:02:32 UTC [frontend] order=13690 INVOICE_QUEUED INFO Order 13690 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:32 UTC [frontend] WEBHOOK_RECEIVED INFO Order event received for order 13661; reading it from Square. (square ref SQ3)
2026-12-15 11:02:32 UTC [frontend] order=13661 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WQMS_Order_Sync::apply_cancellation).
2026-12-15 11:02:32 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13661 (version 4). (square ref SQ3)
2026-12-15 11:02:32 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13690-2 made for order 13690. (square ref INV23)
2026-12-15 11:02:32 UTC [frontend] order=13690 MARK_PAID record_payment: square 137.5 recorded (status completed); sending the update to Square.
2026-12-15 11:02:32 UTC [frontend] order=13690 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:02:32 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13690. (square ref SQ1)
2026-12-15 11:02:32 UTC [frontend] order=13690 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:02:32 UTC [frontend] order=13690 MARK_PAID mark_paid: start. Order total 165.00, paid 165, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 137.5 (completed).
2026-12-15 11:02:32 UTC [frontend] order=13690 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:02:32 UTC [frontend] order=13691 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:32 UTC [frontend] order=13691 PUSH_JOB_STARTED INFO Order 13691 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:32 UTC [frontend] order=13691 PUSH_SENDING INFO Order 13691 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13691 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:32 UTC [frontend] ORDER_CREATED INFO Order 13691 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:32 UTC [frontend] order=13691 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:32 UTC [frontend] order=13691 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:32 UTC [frontend] order=13691 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:32 UTC [frontend] order=13691 INVOICE_QUEUED INFO Order 13691 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:33 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13691 made for order 13691. (square ref INV24)
2026-12-15 11:02:33 UTC [frontend] order=13691 MARK_PAID record_payment: other 40 recorded (status completed); sending the update to Square.
2026-12-15 11:02:33 UTC [frontend] order=13691 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:02:33 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13691. (square ref SQ1)
2026-12-15 11:02:33 UTC [frontend] order=13691 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:02:33 UTC [frontend] order=13691 MARK_PAID mark_paid: start. Order total 165.00, paid 67.5, remaining 97.5, already marked: no. Payments: deposit square 27.5 (completed); balance other 40 (completed).
2026-12-15 11:02:33 UTC [frontend] order=13691 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:02:33 UTC [frontend] order=13692 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:33 UTC [frontend] order=13692 PUSH_JOB_STARTED INFO Order 13692 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:33 UTC [frontend] order=13692 PUSH_SENDING INFO Order 13692 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13692 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:33 UTC [frontend] ORDER_CREATED INFO Order 13692 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:33 UTC [frontend] order=13692 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:33 UTC [frontend] order=13692 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:33 UTC [frontend] order=13692 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:34 UTC [frontend] order=13692 INVOICE_QUEUED INFO Order 13692 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:34 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13692 made for order 13692. (square ref INV25)
2026-12-15 11:02:34 UTC [frontend] order=13693 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:34 UTC [frontend] order=13693 PUSH_JOB_STARTED INFO Order 13693 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:34 UTC [frontend] order=13693 PUSH_SENDING INFO Order 13693 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13693 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:34 UTC [frontend] ORDER_CREATED INFO Order 13693 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:34 UTC [frontend] order=13693 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:34 UTC [frontend] order=13693 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:34 UTC [frontend] order=13693 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:34 UTC [frontend] order=13693 INVOICE_QUEUED INFO Order 13693 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:34 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13693 made for order 13693. (square ref INV26)
2026-12-15 11:02:35 UTC [frontend] order=13694 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:35 UTC [frontend] order=13694 PUSH_JOB_STARTED INFO Order 13694 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:35 UTC [frontend] order=13694 PUSH_SENDING INFO Order 13694 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13694 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:35 UTC [frontend] ORDER_CREATED INFO Order 13694 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:35 UTC [frontend] order=13694 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:35 UTC [frontend] order=13694 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:35 UTC [frontend] order=13694 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:35 UTC [frontend] order=13694 INVOICE_QUEUED INFO Order 13694 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:35 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13694 made for order 13694. (square ref INV27)
2026-12-15 11:02:35 UTC [frontend] INVOICE_CANCELLED INFO Square invoice WC-13694 cancelled for order 13694. (square ref INV27)
2026-12-15 11:02:35 UTC [frontend] order=13695 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:35 UTC [frontend] order=13695 PUSH_JOB_STARTED INFO Order 13695 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:35 UTC [frontend] order=13695 PUSH_SENDING INFO Order 13695 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13695 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:35 UTC [frontend] ORDER_CREATED INFO Order 13695 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:35 UTC [frontend] order=13695 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:35 UTC [frontend] order=13695 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:35 UTC [frontend] order=13695 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:35 UTC [frontend] order=13695 INVOICE_QUEUED INFO Order 13695 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:36 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13695 made for order 13695. (square ref INV28)
2026-12-15 11:02:36 UTC [frontend] order=13695 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:02:36 UTC [frontend] order=13695 INVOICE_LIFECYCLE_ERROR ERROR Order 13695 (store "test-store", environment "sandbox", status "cancelled"): Could not cancel the invoice, attempt 1, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try later.]
2026-12-15 11:02:36 UTC [frontend] INVOICE_CANCELLED INFO Square invoice WC-13695 cancelled for order 13695. (square ref INV28)
2026-12-15 11:02:36 UTC [frontend] order=13696 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:36 UTC [frontend] order=13696 PUSH_JOB_STARTED INFO Order 13696 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:36 UTC [frontend] order=13696 PUSH_SENDING INFO Order 13696 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13696 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:36 UTC [frontend] ORDER_CREATED INFO Order 13696 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:36 UTC [frontend] order=13696 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:36 UTC [frontend] order=13696 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:36 UTC [frontend] order=13696 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:36 UTC [frontend] order=13696 INVOICE_QUEUED INFO Order 13696 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:36 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13696 made for order 13696. (square ref INV29)
2026-12-15 11:02:37 UTC [frontend] order=13696 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:02:37 UTC [frontend] order=13696 INVOICE_LIFECYCLE_ERROR ERROR Order 13696 (store "test-store", environment "sandbox", status "cancelled"): Could not cancel the invoice, attempt 1, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=Not allowed.]
2026-12-15 11:02:37 UTC [frontend] order=13696 INVOICE_LIFECYCLE_ERROR ERROR Order 13696 (store "test-store", environment "sandbox", status "cancelled"): Could not cancel the invoice, attempt 1, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=Not allowed.]
2026-12-15 11:02:37 UTC [frontend] order=13697 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:37 UTC [frontend] order=13697 PUSH_JOB_STARTED INFO Order 13697 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:37 UTC [frontend] order=13697 PUSH_SENDING INFO Order 13697 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13697 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:37 UTC [frontend] ORDER_CREATED INFO Order 13697 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:37 UTC [frontend] order=13697 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:37 UTC [frontend] order=13697 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:37 UTC [frontend] order=13697 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:37 UTC [frontend] order=13697 INVOICE_QUEUED INFO Order 13697 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:37 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13697 made for order 13697. (square ref INV30)
2026-12-15 11:02:37 UTC [frontend] order=13697 INVOICE_QUEUED INFO Order 13697 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:38 UTC [frontend] order=13698 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:38 UTC [frontend] order=13698 PUSH_JOB_STARTED INFO Order 13698 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:38 UTC [frontend] order=13698 PUSH_SENDING INFO Order 13698 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13698 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:38 UTC [frontend] ORDER_CREATED INFO Order 13698 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:38 UTC [frontend] order=13698 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:38 UTC [frontend] order=13698 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:38 UTC [frontend] order=13698 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:38 UTC [frontend] order=13698 INVOICE_QUEUED INFO Order 13698 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:38 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13698 made for order 13698. (square ref INV31)
2026-12-15 11:02:38 UTC [frontend] order=13698 INVOICE_QUEUED INFO Order 13698 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:38 UTC [frontend] order=13699 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:38 UTC [frontend] order=13699 PUSH_JOB_STARTED INFO Order 13699 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:38 UTC [frontend] order=13699 PUSH_SENDING INFO Order 13699 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13699 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:38 UTC [frontend] ORDER_CREATED INFO Order 13699 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:38 UTC [frontend] order=13699 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:38 UTC [frontend] order=13699 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:39 UTC [frontend] order=13699 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:39 UTC [frontend] order=13699 INVOICE_QUEUED INFO Order 13699 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:39 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13699 made for order 13699. (square ref INV32)
2026-12-15 11:02:39 UTC [frontend] order=13699 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:02:39 UTC [frontend] INVOICE_CANCELLED INFO Square invoice WC-13699 cancelled for order 13699. (square ref INV32)
2026-12-15 11:02:39 UTC [frontend] order=13699 STATUS_CHANGED Status "cancelled" -> "processing" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:02:39 UTC [frontend] order=13699 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 11:02 UTC | deposit_meta="27.50" approved_at="1797332558" via="" | sync_state="synced" square_order_id="SQ1" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 11:02:39 UTC [frontend] order=13699 CATERING_UNCOVERED_TRANSITION WARNING Order 13699 (store "test-store", environment "sandbox", status "processing"): Moved from "cancelled" to Preparing. Only Pending Payment or On Hold trigger the Square push, so this order was NOT sent to Square. Use "Send to Square".
2026-12-15 11:02:39 UTC [frontend] order=13699 INVOICE_QUEUED INFO Order 13699 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:39 UTC [frontend] order=13699 PUSH_JOB_STARTED INFO Order 13699 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:39 UTC [frontend] order=13699 PUSH_JOB_SKIPPED WARNING Order 13699 (store "test-store", environment "sandbox", status "processing"): Square push job did nothing: order sync on=yes, order found=yes, syncable=yes, already in Square=yes.
2026-12-15 11:02:39 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13699-2 made for order 13699. (square ref INV33)
2026-12-15 11:02:40 UTC [frontend] order=13702 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:40 UTC [frontend] order=13702 PUSH_INLINE INFO Order 13702 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:02:40 UTC [frontend] order=13702 PUSH_JOB_STARTED INFO Order 13702 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:40 UTC [frontend] order=13702 PUSH_SENDING INFO Order 13702 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13702 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:40 UTC [frontend] ORDER_CREATED INFO Order 13702 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:40 UTC [frontend] order=13702 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:40 UTC [frontend] order=13702 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:40 UTC [frontend] order=13702 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:40 UTC [frontend] order=13702 INVOICE_QUEUED INFO Order 13702 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:40 UTC [frontend] order=13702 INVOICE_INLINE INFO Order 13702 (store "test-store", environment "sandbox", status "processing"): Making the Square invoice now, in the same request.
2026-12-15 11:02:40 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13702 made for order 13702. (square ref INV34)
2026-12-15 11:02:40 UTC [frontend] order=13702 INVOICE_JOB_SKIPPED INFO Order 13702 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: The order already has a Square invoice.
2026-12-15 11:02:40 UTC [frontend] order=13703 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:40 UTC [frontend] order=13703 PUSH_INLINE INFO Order 13703 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:02:40 UTC [frontend] order=13703 PUSH_JOB_STARTED INFO Order 13703 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:40 UTC [frontend] order=13703 PUSH_SENDING INFO Order 13703 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13703 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:41 UTC [frontend] ORDER_CREATED INFO Order 13703 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:41 UTC [frontend] order=13703 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:41 UTC [frontend] order=13703 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:02:41 UTC [frontend] order=13703 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:02:41 UTC [frontend] order=13703 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 11:02:41 UTC [frontend] order=13703 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 11:02:41 UTC [frontend] order=13703 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:02:41 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13703 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ1)
2026-12-15 11:02:41 UTC [frontend] order=13703 INVOICE_SKIPPED INFO Order 13703 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 11:02:41 UTC [frontend] order=13704 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:41 UTC [frontend] order=13704 PUSH_INLINE INFO Order 13704 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:02:41 UTC [frontend] order=13704 PUSH_JOB_STARTED INFO Order 13704 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:41 UTC [frontend] order=13704 PUSH_SENDING INFO Order 13704 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13704 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:41 UTC [frontend] ORDER_CREATED INFO Order 13704 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:41 UTC [frontend] order=13704 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:41 UTC [frontend] order=13704 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:41 UTC [frontend] order=13704 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:41 UTC [frontend] order=13705 CONFIRM Confirming via "deposit": moving Pending Payment to Preparing.
2026-12-15 11:02:41 UTC [frontend] order=13705 ON_PREPARING_ENTERED The Preparing hook ran for this catering order.
2026-12-15 11:02:41 UTC [frontend] order=13705 CATERING_PREPARING INFO Order 13705 (store "test-store", environment "sandbox", status "processing"): Catering order reached Preparing (confirmed via "deposit"). Order sync on: yes. Store found: yes.
2026-12-15 11:02:41 UTC [frontend] order=13705 PUSH_INLINE INFO Order 13705 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:02:41 UTC [frontend] order=13705 PUSH_JOB_STARTED INFO Order 13705 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:41 UTC [frontend] order=13705 PUSH_SENDING INFO Order 13705 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13705 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:41 UTC [frontend] ORDER_CREATED INFO Order 13705 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:41 UTC [frontend] order=13705 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:41 UTC [frontend] order=13705 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:41 UTC [frontend] order=13705 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:41 UTC [frontend] order=13705 INVOICE_QUEUED INFO Order 13705 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:41 UTC [frontend] order=13705 INVOICE_INLINE INFO Order 13705 (store "test-store", environment "sandbox", status "processing"): Making the Square invoice now, in the same request.
2026-12-15 11:02:42 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13705 made for order 13705. (square ref INV35)
2026-12-15 11:02:42 UTC [frontend] order=13705 STATUS_CHANGED Status "pending" -> "processing" (caused by WQMS_Catering_Payment::confirm).
2026-12-15 11:02:42 UTC [frontend] order=13705 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 11:02 UTC | deposit_meta="27.50" approved_at="1797332561" via="deposit" | sync_state="synced" square_order_id="SQ1" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 11:02:42 UTC [frontend] order=13705 PULL_NO_CHANGE Square shows the pickup as "RESERVED" and the order is "processing": it is already there or further on, so nothing changed.
2026-12-15 11:02:42 UTC [frontend] order=13705 STATUS_CHANGED Status "processing" -> "prepared" (caused by WQMS_Order_Sync::apply_active_state).
2026-12-15 11:02:42 UTC [frontend] order=13705 MARK_PAID record_payment: cash 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:02:42 UTC [frontend] order=13705 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:02:42 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13705. (square ref SQ1)
2026-12-15 11:02:42 UTC [frontend] order=13705 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:02:42 UTC [frontend] order=13705 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 11:02:42 UTC [frontend] order=13705 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:02:42 UTC [frontend] order=13705 STATUS_CHANGED Status "prepared" -> "completed" (caused by WQMS_Order_Sync::apply_active_state).
2026-12-15 11:02:42 UTC [frontend] order=13706 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:42 UTC [frontend] order=13706 PUSH_JOB_STARTED INFO Order 13706 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:42 UTC [frontend] order=13706 PUSH_SENDING INFO Order 13706 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13706 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:43 UTC [frontend] ORDER_CREATED INFO Order 13706 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:43 UTC [frontend] order=13706 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:43 UTC [frontend] order=13706 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:43 UTC [frontend] order=13706 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:43 UTC [frontend] order=13706 INVOICE_QUEUED INFO Order 13706 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:43 UTC [frontend] order=13706 INVOICE_CUSTOMER_NO_PHONE INFO Order 13706 (store "test-store", environment "sandbox", status "processing"): Square did not accept the phone number on the order, so the Square customer is made without it (the invoice goes by email).
2026-12-15 11:02:43 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13706 made for order 13706. (square ref INV36)
2026-12-15 11:02:43 UTC [frontend] order=13707 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:43 UTC [frontend] order=13707 PUSH_JOB_STARTED INFO Order 13707 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:43 UTC [frontend] order=13707 PUSH_SENDING INFO Order 13707 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13707 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:43 UTC [frontend] ORDER_CREATED INFO Order 13707 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:43 UTC [frontend] order=13707 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:43 UTC [frontend] order=13707 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:43 UTC [frontend] order=13707 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:43 UTC [frontend] order=13707 INVOICE_QUEUED INFO Order 13707 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:43 UTC [frontend] order=13707 INVOICE_ERROR_DETAIL ERROR Order 13707 (store "test-store", environment "sandbox", status "processing"): Invoice step "find the customer in Square" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/INVALID_EMAIL_ADDRESS detail=Bad email.]
2026-12-15 11:02:43 UTC [frontend] INVOICE_FAILED ERROR Square invoice (find the customer in Square) for order 13707 stopped (fail): INVALID_REQUEST_ERROR/INVALID_EMAIL_ADDRESS Bad email.
2026-12-15 11:02:44 UTC [frontend] order=13708 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:44 UTC [frontend] order=13708 PUSH_JOB_STARTED INFO Order 13708 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:44 UTC [frontend] order=13708 PUSH_SENDING INFO Order 13708 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13708 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:44 UTC [frontend] ORDER_CREATED INFO Order 13708 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:44 UTC [frontend] order=13708 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:44 UTC [frontend] order=13708 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:44 UTC [frontend] order=13708 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:44 UTC [frontend] order=13708 INVOICE_QUEUED INFO Order 13708 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:44 UTC [frontend] order=13708 INVOICE_ERROR_DETAIL ERROR Order 13708 (store "test-store", environment "sandbox", status "processing"): Invoice step "settle the pickup ticket" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try later.]
2026-12-15 11:02:44 UTC [frontend] INVOICE_RETRY WARNING Square invoice (settle the pickup ticket) for order 13708 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Try later.
2026-12-15 11:02:44 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13708 made for order 13708. (square ref INV37)
2026-12-15 11:02:44 UTC [frontend] order=13709 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:44 UTC [frontend] order=13709 PUSH_JOB_STARTED INFO Order 13709 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:44 UTC [frontend] order=13709 PUSH_SENDING INFO Order 13709 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13709 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:44 UTC [frontend] ORDER_CREATED INFO Order 13709 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:44 UTC [frontend] order=13709 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:44 UTC [frontend] order=13709 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:44 UTC [frontend] order=13709 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:44 UTC [frontend] order=13709 INVOICE_QUEUED INFO Order 13709 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:44 UTC [frontend] order=13709 INVOICE_ERROR_DETAIL ERROR Order 13709 (store "test-store", environment "sandbox", status "processing"): Invoice step "create the invoice" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try later.]
2026-12-15 11:02:44 UTC [frontend] INVOICE_RETRY WARNING Square invoice (create the invoice) for order 13709 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Try later.
2026-12-15 11:02:44 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13709 made for order 13709. (square ref INV38)
2026-12-15 11:02:45 UTC [frontend] order=13710 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:45 UTC [frontend] order=13710 PUSH_JOB_STARTED INFO Order 13710 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:45 UTC [frontend] order=13710 PUSH_SENDING INFO Order 13710 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13710 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:45 UTC [frontend] ORDER_CREATED INFO Order 13710 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:45 UTC [frontend] order=13710 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:45 UTC [frontend] order=13710 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:45 UTC [frontend] order=13710 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:45 UTC [frontend] order=13710 INVOICE_QUEUED INFO Order 13710 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:45 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13710 made for order 13710. (square ref INV39)
2026-12-15 11:02:45 UTC [frontend] order=13711 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:45 UTC [frontend] order=13711 PUSH_JOB_STARTED INFO Order 13711 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:45 UTC [frontend] order=13711 PUSH_SENDING INFO Order 13711 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13711 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:46 UTC [frontend] ORDER_CREATED INFO Order 13711 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:46 UTC [frontend] order=13711 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:46 UTC [frontend] order=13711 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:46 UTC [frontend] order=13711 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:46 UTC [frontend] order=13711 INVOICE_QUEUED INFO Order 13711 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:46 UTC [frontend] order=13711 INVOICE_ERROR_DETAIL ERROR Order 13711 (store "test-store", environment "sandbox", status "processing"): Invoice step "settle the pickup ticket" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/ORDER_TOTAL_MISMATCH detail=No.]
2026-12-15 11:02:46 UTC [frontend] INVOICE_FAILED ERROR Square invoice (settle the pickup ticket) for order 13711 stopped (fail): INVALID_REQUEST_ERROR/ORDER_TOTAL_MISMATCH No.
2026-12-15 11:02:46 UTC [frontend] order=13712 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:46 UTC [frontend] order=13712 PUSH_JOB_STARTED INFO Order 13712 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:46 UTC [frontend] order=13712 PUSH_SENDING INFO Order 13712 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13712", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:46 UTC [frontend] ORDER_CREATED INFO Order 13712 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:46 UTC [frontend] order=13712 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:46 UTC [frontend] order=13712 MARK_PAID mark_paid: start. Order total 110.00, paid 0, remaining 110, already marked: no. Payments: none.
2026-12-15 11:02:46 UTC [frontend] order=13712 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:46 UTC [frontend] order=13712 INVOICE_QUEUED INFO Order 13712 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:46 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13712 made for order 13712. (square ref INV40)
2026-12-15 11:02:46 UTC [frontend] order=13713 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:47 UTC [frontend] order=13713 PUSH_JOB_STARTED INFO Order 13713 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:47 UTC [frontend] order=13713 PUSH_SENDING INFO Order 13713 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13713 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:47 UTC [frontend] ORDER_CREATED INFO Order 13713 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:47 UTC [frontend] order=13713 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:47 UTC [frontend] order=13713 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:47 UTC [frontend] order=13713 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:47 UTC [frontend] order=13713 INVOICE_QUEUED INFO Order 13713 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:47 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13713 made for order 13713. (square ref INV41)
2026-12-15 11:02:47 UTC [frontend] INVOICE_UNPAID_AT_PICKUP WARNING Order 13713 was picked up with its Square invoice still unpaid.
2026-12-15 11:02:47 UTC [frontend] order=13713 STATUS_CHANGED Status "processing" -> "completed" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:02:47 UTC [frontend] order=13715 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:47 UTC [frontend] order=13715 PUSH_JOB_STARTED INFO Order 13715 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:47 UTC [frontend] order=13715 PUSH_SENDING INFO Order 13715 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13715 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:47 UTC [frontend] ORDER_CREATED INFO Order 13715 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:47 UTC [frontend] order=13715 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:47 UTC [frontend] order=13715 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:47 UTC [frontend] order=13715 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:47 UTC [frontend] order=13715 INVOICE_QUEUED INFO Order 13715 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:47 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13715 made for order 13715. (square ref INV42)
2026-12-15 11:02:48 UTC [frontend] order=13715 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:02:48 UTC [frontend] order=13715 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:02:48 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13715. (square ref SQ1)
2026-12-15 11:02:48 UTC [frontend] order=13715 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:02:48 UTC [frontend] order=13715 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:02:48 UTC [frontend] order=13715 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:02:48 UTC [frontend] order=13715 STATUS_CHANGED Status "processing" -> "completed" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:02:48 UTC [frontend] order=13716 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:48 UTC [frontend] order=13716 PUSH_JOB_STARTED INFO Order 13716 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:48 UTC [frontend] order=13716 PUSH_SENDING INFO Order 13716 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13716 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:48 UTC [frontend] ORDER_CREATED INFO Order 13716 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:48 UTC [frontend] order=13716 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:48 UTC [frontend] order=13716 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:48 UTC [frontend] order=13716 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:48 UTC [frontend] order=13716 INVOICE_QUEUED INFO Order 13716 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:48 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13716 made for order 13716. (square ref INV43)
2026-12-15 11:02:48 UTC [frontend] order=13716 PULL_NO_CHANGE Square shows the pickup as "COMPLETED" but the order still owes a balance, so it stays "processing" until that is paid.
2026-12-15 11:02:48 UTC [frontend] INVOICE_UNPAID_AT_PICKUP WARNING Order 13716 was marked Picked up in Square with its invoice unpaid: held, not completed.
2026-12-15 11:02:48 UTC [frontend] order=13716 PULL_NO_CHANGE Square shows the pickup as "COMPLETED" but the order still owes a balance, so it stays "processing" until that is paid.
2026-12-15 11:02:48 UTC [frontend] INVOICE_UNPAID_AT_PICKUP WARNING Order 13716 was marked Picked up in Square with its invoice unpaid: held, not completed.
2026-12-15 11:02:48 UTC [frontend] order=13716 PULL_NO_CHANGE Square shows the pickup as "COMPLETED" but the order still owes a balance, so it stays "processing" until that is paid.
2026-12-15 11:02:48 UTC [frontend] INVOICE_UNPAID_AT_PICKUP WARNING Order 13716 was marked Picked up in Square with its invoice unpaid: held, not completed.
2026-12-15 11:02:49 UTC [frontend] order=13716 STATUS_CHANGED Status "processing" -> "completed" (caused by WQMS_Order_Sync::complete_held).
2026-12-15 11:02:49 UTC [frontend] order=13716 MARK_PAID record_payment: cash 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:02:49 UTC [frontend] order=13716 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:02:49 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13716. (square ref SQ1)
2026-12-15 11:02:49 UTC [frontend] order=13716 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:02:49 UTC [frontend] order=13716 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 11:02:49 UTC [frontend] order=13716 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:02:49 UTC [frontend] order=13717 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:50 UTC [frontend] order=13718 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:50 UTC [frontend] order=13718 PUSH_JOB_STARTED INFO Order 13718 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:50 UTC [frontend] order=13718 PUSH_SENDING INFO Order 13718 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13718 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:50 UTC [frontend] ORDER_CREATED INFO Order 13718 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:50 UTC [frontend] order=13718 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:50 UTC [frontend] order=13718 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:50 UTC [frontend] order=13718 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:50 UTC [frontend] order=13718 INVOICE_QUEUED INFO Order 13718 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:50 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13718 made for order 13718. (square ref INV44)
2026-12-15 11:02:50 UTC [frontend] order=13719 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:50 UTC [frontend] order=13720 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:51 UTC [frontend] order=13721 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:51 UTC [frontend] order=13721 PUSH_JOB_STARTED INFO Order 13721 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:51 UTC [frontend] order=13721 PUSH_SENDING INFO Order 13721 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13721 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:51 UTC [frontend] ORDER_CREATED INFO Order 13721 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:51 UTC [frontend] order=13721 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:51 UTC [frontend] order=13721 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:51 UTC [frontend] order=13721 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:51 UTC [frontend] order=13722 PUSH_JOB_STARTED INFO Order 13722 (store "test-store", environment "sandbox", status "prepared"): Square push job started (attempt 1).
2026-12-15 11:02:51 UTC [frontend] order=13722 PUSH_SENDING INFO Order 13722 (store "test-store", environment "sandbox", status "prepared"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13722 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:51 UTC [frontend] ORDER_CREATED INFO Order 13722 sent to Square as SQ2. (square ref SQ2)
2026-12-15 11:02:51 UTC [frontend] order=13722 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:51 UTC [frontend] order=13722 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:51 UTC [frontend] order=13722 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:52 UTC [frontend] order=13723 PUSH_JOB_STARTED INFO Order 13723 (store "test-store", environment "sandbox", status "completed"): Square push job started (attempt 1).
2026-12-15 11:02:52 UTC [frontend] order=13723 PUSH_SENDING INFO Order 13723 (store "test-store", environment "sandbox", status "completed"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13723 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:52 UTC [frontend] ORDER_CREATED INFO Order 13723 sent to Square as SQ3. (square ref SQ3)
2026-12-15 11:02:52 UTC [frontend] order=13723 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:52 UTC [frontend] order=13723 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:52 UTC [frontend] order=13723 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:52 UTC [frontend] order=13724 PUSH_JOB_STARTED INFO Order 13724 (store "test-store", environment "sandbox", status "on-hold"): Square push job started (attempt 1).
2026-12-15 11:02:52 UTC [frontend] order=13724 PUSH_SENDING INFO Order 13724 (store "test-store", environment "sandbox", status "on-hold"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13724 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:52 UTC [frontend] ORDER_CREATED INFO Order 13724 sent to Square as SQ4. (square ref SQ4)
2026-12-15 11:02:52 UTC [frontend] order=13724 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:52 UTC [frontend] order=13724 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:52 UTC [frontend] order=13724 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:52 UTC [frontend] order=13725 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:53 UTC [frontend] order=13726 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:53 UTC [frontend] order=13726 PUSH_JOB_STARTED INFO Order 13726 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:53 UTC [frontend] order=13726 PUSH_SENDING INFO Order 13726 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13726 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:53 UTC [frontend] ORDER_CREATED INFO Order 13726 sent to Square as SQ5. (square ref SQ5)
2026-12-15 11:02:53 UTC [frontend] order=13726 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:53 UTC [frontend] order=13726 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:02:53 UTC [frontend] order=13726 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:02:53 UTC [frontend] order=13726 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 11:02:53 UTC [frontend] order=13726 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 11:02:53 UTC [frontend] order=13726 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:02:53 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13726 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ5)
2026-12-15 11:02:53 UTC [frontend] order=13727 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:53 UTC [frontend] order=13727 PUSH_SENDING INFO Order 13727 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13727 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:02:53 UTC [frontend] ORDER_CREATED INFO Order 13727 sent to Square as SQ6. (square ref SQ6)
2026-12-15 11:02:54 UTC [frontend] order=13633 INVOICE_QUEUED INFO Order 13633 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:54 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13721 made for order 13721. (square ref INV45)
2026-12-15 11:02:54 UTC [frontend] order=13728 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:54 UTC [frontend] order=13728 PUSH_JOB_STARTED INFO Order 13728 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:54 UTC [frontend] order=13728 PUSH_SENDING INFO Order 13728 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13728 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:54 UTC [frontend] ORDER_CREATED INFO Order 13728 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:54 UTC [frontend] order=13728 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:54 UTC [frontend] order=13728 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:54 UTC [frontend] order=13728 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:54 UTC [frontend] order=13728 INVOICE_QUEUED INFO Order 13728 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:54 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13728 made for order 13728. (square ref INV46)
2026-12-15 11:02:55 UTC [frontend] order=13729 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:55 UTC [frontend] order=13729 PUSH_JOB_STARTED INFO Order 13729 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:55 UTC [frontend] order=13729 PUSH_SENDING INFO Order 13729 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13729 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:55 UTC [frontend] ORDER_CREATED INFO Order 13729 sent to Square as SQ5. (square ref SQ5)
2026-12-15 11:02:55 UTC [frontend] order=13729 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:55 UTC [frontend] order=13729 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:55 UTC [frontend] order=13729 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:55 UTC [frontend] order=13729 INVOICE_QUEUED INFO Order 13729 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:55 UTC [frontend] order=13730 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:55 UTC [frontend] order=13730 PUSH_JOB_STARTED INFO Order 13730 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:55 UTC [frontend] order=13730 PUSH_SENDING INFO Order 13730 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13730 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:55 UTC [frontend] ORDER_CREATED INFO Order 13730 sent to Square as SQ6. (square ref SQ6)
2026-12-15 11:02:55 UTC [frontend] order=13730 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:55 UTC [frontend] order=13730 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:55 UTC [frontend] order=13730 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:55 UTC [frontend] order=13730 INVOICE_QUEUED INFO Order 13730 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:56 UTC [frontend] order=13731 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:56 UTC [frontend] order=13731 PUSH_JOB_STARTED INFO Order 13731 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:56 UTC [frontend] order=13731 PUSH_SENDING INFO Order 13731 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13731 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:56 UTC [frontend] ORDER_CREATED INFO Order 13731 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:02:56 UTC [frontend] order=13731 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:56 UTC [frontend] order=13731 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:56 UTC [frontend] order=13731 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:56 UTC [frontend] order=13731 INVOICE_QUEUED INFO Order 13731 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:57 UTC [frontend] order=13732 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:57 UTC [frontend] order=13732 PUSH_JOB_STARTED INFO Order 13732 (store "test-store-b", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:57 UTC [frontend] order=13732 PUSH_SENDING INFO Order 13732 (store "test-store-b", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-B, merchant=MERCHANT-B, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13732 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:57 UTC [frontend] ORDER_CREATED INFO Order 13732 sent to Square as SQ2. (square ref SQ2)
2026-12-15 11:02:57 UTC [frontend] order=13732 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:57 UTC [frontend] order=13732 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:57 UTC [frontend] order=13732 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:57 UTC [frontend] order=13732 INVOICE_QUEUED INFO Order 13732 (store "test-store-b", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:57 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13731 made for order 13731. (square ref INV47)
2026-12-15 11:02:57 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13732 made for order 13732. (square ref INV48)
2026-12-15 11:02:57 UTC [frontend] order=13732 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:02:57 UTC [frontend] order=13732 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:02:57 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13732. (square ref SQ2)
2026-12-15 11:02:57 UTC [frontend] order=13732 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:02:57 UTC [frontend] order=13732 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:02:57 UTC [frontend] order=13732 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:02:58 UTC [frontend] order=13733 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:58 UTC [frontend] order=13733 PUSH_JOB_STARTED INFO Order 13733 (store "test-store-b", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:58 UTC [frontend] order=13733 PUSH_SENDING INFO Order 13733 (store "test-store-b", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-B, merchant=MERCHANT-B, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13733 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:58 UTC [frontend] ORDER_CREATED INFO Order 13733 sent to Square as SQ9. (square ref SQ9)
2026-12-15 11:02:58 UTC [frontend] order=13733 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:58 UTC [frontend] order=13733 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:58 UTC [frontend] order=13733 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:58 UTC [frontend] order=13733 INVOICE_SKIPPED INFO Order 13733 (store "test-store-b", environment "sandbox", status "processing"): No Square invoice: Invoices are not switched on for this order's store.
2026-12-15 11:02:58 UTC [frontend] order=13734 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:58 UTC [frontend] order=13734 PUSH_JOB_STARTED INFO Order 13734 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:58 UTC [frontend] order=13734 PUSH_SENDING INFO Order 13734 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13734 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:58 UTC [frontend] ORDER_CREATED INFO Order 13734 sent to Square as SQ10. (square ref SQ10)
2026-12-15 11:02:58 UTC [frontend] order=13734 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:58 UTC [frontend] order=13734 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:58 UTC [frontend] order=13734 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:58 UTC [frontend] order=13734 INVOICE_QUEUED INFO Order 13734 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:59 UTC [frontend] order=13735 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:02:59 UTC [frontend] order=13735 PUSH_JOB_STARTED INFO Order 13735 (store "test-store-b", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:02:59 UTC [frontend] order=13735 PUSH_SENDING INFO Order 13735 (store "test-store-b", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-B, merchant=MERCHANT-B, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13735 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:02:59 UTC [frontend] ORDER_CREATED INFO Order 13735 sent to Square as SQ11. (square ref SQ11)
2026-12-15 11:02:59 UTC [frontend] order=13735 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:02:59 UTC [frontend] order=13735 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:02:59 UTC [frontend] order=13735 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:02:59 UTC [frontend] order=13735 INVOICE_QUEUED INFO Order 13735 (store "test-store-b", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:59 UTC [frontend] order=13633 INVOICE_QUEUED INFO Order 13633 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:59 UTC [frontend] order=13645 INVOICE_QUEUED INFO Order 13645 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:59 UTC [frontend] order=13648 INVOICE_QUEUED INFO Order 13648 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:59 UTC [frontend] order=13650 INVOICE_QUEUED INFO Order 13650 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:59 UTC [frontend] order=13651 INVOICE_QUEUED INFO Order 13651 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:59 UTC [frontend] order=13653 INVOICE_QUEUED INFO Order 13653 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:59 UTC [frontend] order=13654 INVOICE_QUEUED INFO Order 13654 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:59 UTC [frontend] order=13655 INVOICE_QUEUED INFO Order 13655 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:59 UTC [frontend] order=13659 INVOICE_QUEUED INFO Order 13659 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:59 UTC [frontend] order=13662 INVOICE_QUEUED INFO Order 13662 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:59 UTC [frontend] order=13676 INVOICE_QUEUED INFO Order 13676 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:59 UTC [frontend] order=13697 INVOICE_QUEUED INFO Order 13697 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:59 UTC [frontend] order=13698 INVOICE_QUEUED INFO Order 13698 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:59 UTC [frontend] order=13704 INVOICE_QUEUED INFO Order 13704 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:59 UTC [frontend] order=13707 INVOICE_QUEUED INFO Order 13707 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:59 UTC [frontend] order=13711 INVOICE_QUEUED INFO Order 13711 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:59 UTC [frontend] order=13729 INVOICE_QUEUED INFO Order 13729 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:59 UTC [frontend] order=13730 INVOICE_QUEUED INFO Order 13730 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:02:59 UTC [frontend] order=13734 INVOICE_QUEUED INFO Order 13734 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
--- request FRONTEND / | pid 39984 | user 0 | plugin 1.6.0 | wp 7.2 | wc 11.2.3 | php 8.3.30 ---
2026-12-15 11:03:46 UTC [frontend] order=13763 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:03:46 UTC [frontend] order=13763 PUSH_SENDING INFO Order 13763 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13763 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:03:46 UTC [frontend] ORDER_CREATED INFO Order 13763 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:03:46 UTC [frontend] order=13764 PUSH_SENDING INFO Order 13764 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13764 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:03:46 UTC [frontend] order=13764 SYNC_ERROR_DETAIL ERROR Order 13764 (store "test-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=The order is not valid.]
2026-12-15 11:03:46 UTC [frontend] SYNC_FAILED ERROR Square order sync (create) for order 13764 stopped (failed): INVALID_REQUEST_ERROR/BAD_REQUEST The order is not valid.
2026-12-15 11:03:47 UTC [frontend] order=13765 PUSH_SENDING INFO Order 13765 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13765 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:03:47 UTC [frontend] order=13765 SYNC_ERROR_DETAIL ERROR Order 13765 (store "test-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try again later.]
2026-12-15 11:03:47 UTC [frontend] SYNC_RETRY WARNING Square order sync (create) for order 13765 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Try again later.
2026-12-15 11:03:47 UTC [frontend] order=13766 PUSH_SENDING INFO Order 13766 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13766 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:03:47 UTC [frontend] order=13766 SYNC_ERROR_DETAIL ERROR Order 13766 (store "test-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=blocked. code=wqms_api_error http=401 message=Square rejected the request. square_errors=[AUTHENTICATION_ERROR/UNAUTHORIZED detail=The token is not valid.]
2026-12-15 11:03:47 UTC [frontend] SYNC_FAILED ERROR Square order sync (create) for order 13766 stopped (blocked): AUTHENTICATION_ERROR/UNAUTHORIZED The token is not valid.
2026-12-15 11:03:47 UTC [frontend] order=13767 PUSH_SENDING INFO Order 13767 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13767 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:03:47 UTC [frontend] order=13767 SYNC_ERROR_DETAIL ERROR Order 13767 (store "test-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=blocked. code=wqms_api_error http=403 message=Square rejected the request. square_errors=[AUTHORIZATION_ERROR/INSUFFICIENT_SCOPES detail=Missing ORDERS_WRITE.]
2026-12-15 11:03:47 UTC [frontend] SYNC_FAILED ERROR Square order sync (create) for order 13767 stopped (blocked): AUTHORIZATION_ERROR/INSUFFICIENT_SCOPES Missing ORDERS_WRITE.
2026-12-15 11:03:47 UTC [frontend] order=13768 CONTEXT_NO_STORE ERROR Order 13768 (store "removed-store", environment "sandbox", status "pending"): Blocked before calling Square: the store id on the order does not match any store.
2026-12-15 11:03:47 UTC [frontend] order=13768 SYNC_ERROR_DETAIL ERROR Order 13768 (store "removed-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=fail. code=wqms_sync_no_store http=n/a message=The order's pickup store no longer exists. square_errors=[]
2026-12-15 11:03:47 UTC [frontend] SYNC_FAILED ERROR Square order sync (create) for order 13768 stopped (failed): The order's pickup store no longer exists.
2026-12-15 11:03:48 UTC [frontend] order=13769 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:03:48 UTC [frontend] order=13769 PULL_NO_CHANGE Square shows the pickup as "RESERVED" and the order is "processing": it is already there or further on, so nothing changed.
2026-12-15 11:03:48 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13769 (version 2). (square ref SQP)
2026-12-15 11:03:48 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13769 (version 3). (square ref SQP)
2026-12-15 11:03:48 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13769 (version 4). (square ref SQP)
2026-12-15 11:03:48 UTC [frontend] order=13769 PULL_NO_CHANGE Square shows the pickup as "RESERVED" and the order is "completed": it is already there or further on, so nothing changed.
2026-12-15 11:03:48 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13769 (version 5). (square ref SQP)
2026-12-15 11:03:48 UTC [frontend] order=13769 PULL_STALE Square order version 5 is not newer than the one already applied (5): nothing to do.
2026-12-15 11:03:48 UTC [frontend] order=13770 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:03:48 UTC [frontend] order=13770 PULL_NO_CHANGE Square shows the pickup as "PROPOSED" and the order is "processing" (paid: yes): no status change made.
2026-12-15 11:03:48 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13770 (version 2). (square ref SQN)
2026-12-15 11:03:49 UTC [frontend] order=13771 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:03:49 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13771 (version 2). (square ref SQC)
2026-12-15 11:03:49 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13771 (version 3). (square ref SQC)
2026-12-15 11:03:49 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13772 (version 2). (square ref SQW)
2026-12-15 11:03:51 UTC [frontend] PAYMENT_ORDER_CREATED INFO Square order created for a catering payment of order 13787. (square ref SQ1)
2026-12-15 11:03:51 UTC [frontend] PAYMENT_ORDER_SKIPPED WARNING Square order for the catering payment of order 13789 not created; paying without it: INVALID_REQUEST_ERROR/BAD_REQUEST Not valid.
2026-12-15 11:03:52 UTC [frontend] PAYMENT_ORDER_SKIPPED WARNING Square order for the catering payment of order 13790 not created; paying without it: API_ERROR/INTERNAL_SERVER_ERROR Down.
2026-12-15 11:03:52 UTC [frontend] order=13794 PUSH_JOB_STARTED INFO Order 13794 (store "test-store", environment "sandbox", status "pending"): Square push job started (attempt 1).
2026-12-15 11:03:52 UTC [frontend] order=13794 PUSH_SENDING INFO Order 13794 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13794 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:03:52 UTC [frontend] order=13794 PUSH_SCHEDULE_REFUSED WARNING Order 13794 (store "test-store", environment "sandbox", status "pending"): Square refused the scheduled pickup: code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=pickup_at must be later than the preparation time.] Sending the order again without the schedule.
2026-12-15 11:03:52 UTC [frontend] ORDER_CREATED INFO Order 13794 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:03:52 UTC [frontend] order=13794 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:03:52 UTC [frontend] order=13794 MARK_PAID mark_paid: start. Order total 110.00, paid 55, remaining 55, already marked: no. Payments: deposit square 55 (completed).
2026-12-15 11:03:52 UTC [frontend] order=13794 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:03:52 UTC [frontend] order=13795 PUSH_JOB_STARTED INFO Order 13795 (store "test-store", environment "sandbox", status "pending"): Square push job started (attempt 1).
2026-12-15 11:03:52 UTC [frontend] order=13795 PUSH_SENDING INFO Order 13795 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13795", total=110.00 AUD, customer_linked=no.
2026-12-15 11:03:52 UTC [frontend] order=13795 SYNC_ERROR_DETAIL ERROR Order 13795 (store "test-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=The currency is not supported.]
2026-12-15 11:03:52 UTC [frontend] SYNC_FAILED ERROR Square order sync (create) for order 13795 stopped (failed): INVALID_REQUEST_ERROR/BAD_REQUEST The currency is not supported.
2026-12-15 11:03:53 UTC [frontend] order=13796 CONFIRM Confirming via "deposit": moving Pending Payment to Preparing.
2026-12-15 11:03:53 UTC [frontend] order=13796 ON_PREPARING_ENTERED The Preparing hook ran for this catering order.
2026-12-15 11:03:53 UTC [frontend] order=13796 CATERING_PREPARING INFO Order 13796 (store "test-store", environment "sandbox", status "processing"): Catering order reached Preparing (confirmed via "deposit"). Order sync on: yes. Store found: yes.
2026-12-15 11:03:53 UTC [frontend] order=13796 PUSH_INLINE INFO Order 13796 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:03:53 UTC [frontend] order=13796 PUSH_JOB_STARTED INFO Order 13796 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:03:53 UTC [frontend] order=13796 PUSH_SENDING INFO Order 13796 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13796 RCPT RFULL", total=110.00 AUD, customer_linked=no.
2026-12-15 11:03:53 UTC [frontend] ORDER_CREATED INFO Order 13796 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:03:53 UTC [frontend] ORDER_TOTAL_DIFFERS WARNING Square ticket total differs for order ***00 vs 11000).
2026-12-15 11:03:53 UTC [frontend] order=13796 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:03:53 UTC [frontend] order=13796 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:03:53 UTC [frontend] order=13796 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:03:53 UTC [frontend] order=13796 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=10000, tenders=0.
2026-12-15 11:03:53 UTC [frontend] order=13796 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 10000 (needs to be 0).
2026-12-15 11:03:53 UTC [frontend] order=13796 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:03:53 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13796 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ1)
2026-12-15 11:03:53 UTC [frontend] order=13796 STATUS_CHANGED Status "pending" -> "processing" (caused by WQMS_Catering_Payment::confirm).
2026-12-15 11:03:53 UTC [frontend] order=13796 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 11:03 UTC | deposit_meta="110.00" approved_at="1797332633" via="deposit" | sync_state="synced" square_order_id="SQ1" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 11:03:53 UTC [frontend] order=13796 MARK_PAID record_payment: square 110 recorded (status completed); sending the update to Square.
2026-12-15 11:03:53 UTC [frontend] order=13796 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:03:53 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13796. (square ref SQ1)
2026-12-15 11:03:53 UTC [frontend] order=13796 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:03:53 UTC [frontend] order=13796 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:03:53 UTC [frontend] order=13796 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:03:53 UTC [frontend] order=13796 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=5, total=10000, tenders=0.
2026-12-15 11:03:53 UTC [frontend] order=13796 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 10000 (needs to be 0).
2026-12-15 11:03:53 UTC [frontend] order=13796 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:03:53 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13796 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ1)
2026-12-15 11:03:54 UTC [frontend] order=13799 CONFIRM Confirming via "deposit": moving Pending Payment to Preparing.
2026-12-15 11:03:54 UTC [frontend] order=13799 ON_PREPARING_ENTERED The Preparing hook ran for this catering order.
2026-12-15 11:03:54 UTC [frontend] order=13799 CATERING_PREPARING INFO Order 13799 (store "test-store", environment "sandbox", status "processing"): Catering order reached Preparing (confirmed via "deposit"). Order sync on: yes. Store found: yes.
2026-12-15 11:03:54 UTC [frontend] order=13799 PUSH_INLINE INFO Order 13799 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:03:54 UTC [frontend] order=13799 PUSH_JOB_STARTED INFO Order 13799 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:03:54 UTC [frontend] order=13799 PUSH_SENDING INFO Order 13799 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13799", total=110.00 AUD, customer_linked=no.
2026-12-15 11:03:54 UTC [frontend] ORDER_CREATED INFO Order 13799 sent to Square as SQ2. (square ref SQ2)
2026-12-15 11:03:54 UTC [frontend] ORDER_TOTAL_DIFFERS WARNING Square ticket total differs for order ***00 vs 11000).
2026-12-15 11:03:54 UTC [frontend] order=13799 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:03:54 UTC [frontend] order=13799 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:03:54 UTC [frontend] order=13799 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:03:54 UTC [frontend] order=13799 STATUS_CHANGED Status "pending" -> "processing" (caused by WQMS_Catering_Payment::confirm).
2026-12-15 11:03:54 UTC [frontend] order=13799 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 11:03 UTC | deposit_meta="27.50" approved_at="1797332634" via="deposit" | sync_state="synced" square_order_id="SQ2" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 11:03:54 UTC [frontend] order=13799 MARK_PAID record_payment: square 27.5 recorded (status completed); sending the update to Square.
2026-12-15 11:03:54 UTC [frontend] order=13799 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:03:54 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13799. (square ref SQ2)
2026-12-15 11:03:54 UTC [frontend] order=13799 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:03:54 UTC [frontend] order=13799 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:03:54 UTC [frontend] order=13799 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:03:54 UTC [frontend] order=13798 CONFIRM Confirming via "deposit": moving Pending Payment to Preparing.
2026-12-15 11:03:54 UTC [frontend] order=13798 ON_PREPARING_ENTERED The Preparing hook ran for this catering order.
2026-12-15 11:03:54 UTC [frontend] order=13798 CATERING_PREPARING INFO Order 13798 (store "test-store", environment "sandbox", status "processing"): Catering order reached Preparing (confirmed via "deposit"). Order sync on: yes. Store found: yes.
2026-12-15 11:03:54 UTC [frontend] order=13798 PUSH_INLINE INFO Order 13798 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:03:54 UTC [frontend] order=13798 PUSH_JOB_STARTED INFO Order 13798 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:03:54 UTC [frontend] order=13798 PUSH_SENDING INFO Order 13798 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13798", total=110.00 AUD, customer_linked=no.
2026-12-15 11:03:54 UTC [frontend] ORDER_CREATED INFO Order 13798 sent to Square as SQ3. (square ref SQ3)
2026-12-15 11:03:54 UTC [frontend] ORDER_TOTAL_DIFFERS WARNING Square ticket total differs for order ***00 vs 11000).
2026-12-15 11:03:54 UTC [frontend] order=13798 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:03:54 UTC [frontend] order=13798 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:03:54 UTC [frontend] order=13798 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:03:54 UTC [frontend] order=13798 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=10000, tenders=0.
2026-12-15 11:03:54 UTC [frontend] order=13798 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 10000 (needs to be 0).
2026-12-15 11:03:54 UTC [frontend] order=13798 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:03:54 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13798 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ3)
2026-12-15 11:03:55 UTC [frontend] order=13798 STATUS_CHANGED Status "pending" -> "processing" (caused by WQMS_Catering_Payment::confirm).
2026-12-15 11:03:55 UTC [frontend] order=13798 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 11:03 UTC | deposit_meta="110.00" approved_at="1797332633" via="deposit" | sync_state="synced" square_order_id="SQ3" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 11:03:55 UTC [frontend] order=13798 MARK_PAID record_payment: square 110 recorded (status completed); sending the update to Square.
2026-12-15 11:03:55 UTC [frontend] order=13798 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:03:55 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13798. (square ref SQ3)
2026-12-15 11:03:55 UTC [frontend] order=13798 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:03:55 UTC [frontend] order=13798 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:03:55 UTC [frontend] order=13798 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:03:55 UTC [frontend] order=13798 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=5, total=10000, tenders=0.
2026-12-15 11:03:55 UTC [frontend] order=13798 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 10000 (needs to be 0).
2026-12-15 11:03:55 UTC [frontend] order=13798 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:03:55 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13798 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ3)
2026-12-15 11:03:56 UTC [frontend] order=13809 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:03:56 UTC [frontend] order=13808 INVOICE_SYNC_ERROR ERROR Order 13808 (store "test-store", environment "sandbox", status "pending"): Reading the Square invoice, attempt 1, decision=fail. code=wqms_api_error http=404 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/NOT_FOUND detail=Not handled by the fake Square: GET /v2/invoices/inv0-ABC]
2026-12-15 11:03:56 UTC [frontend] INVOICE_SYNC_FAILED ERROR Reading the Square invoice for order 13808 stopped: INVALID_REQUEST_ERROR/NOT_FOUND Not handled by the fake Square: GET /v2/invoices/inv0-ABC
2026-12-15 11:03:56 UTC [frontend] order=13808 INVOICE_SYNC_ERROR ERROR Order 13808 (store "test-store", environment "sandbox", status "pending"): Reading the Square invoice, attempt 1, decision=fail. code=wqms_api_error http=404 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/NOT_FOUND detail=Not handled by the fake Square: GET /v2/invoices/inv0-ABC]
2026-12-15 11:03:56 UTC [frontend] INVOICE_SYNC_FAILED ERROR Reading the Square invoice for order 13808 stopped: INVALID_REQUEST_ERROR/NOT_FOUND Not handled by the fake Square: GET /v2/invoices/inv0-ABC
2026-12-15 11:03:57 UTC [frontend] order=13810 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:03:57 UTC [frontend] order=13810 PUSH_JOB_STARTED INFO Order 13810 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:03:57 UTC [frontend] order=13810 PUSH_SENDING INFO Order 13810 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13810 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:03:57 UTC [frontend] ORDER_CREATED INFO Order 13810 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:03:57 UTC [frontend] order=13810 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:03:57 UTC [frontend] order=13810 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:03:57 UTC [frontend] order=13810 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:03:57 UTC [frontend] order=13810 INVOICE_QUEUED INFO Order 13810 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:03:57 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13810 made for order 13810. (square ref INV1)
2026-12-15 11:03:57 UTC [frontend] order=13810 INVOICE_JOB_SKIPPED INFO Order 13810 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: The order already has a Square invoice.
2026-12-15 11:03:57 UTC [frontend] order=13811 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:03:57 UTC [frontend] order=13811 PUSH_JOB_STARTED INFO Order 13811 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:03:57 UTC [frontend] order=13811 PUSH_SENDING INFO Order 13811 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13811 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:03:57 UTC [frontend] ORDER_CREATED INFO Order 13811 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:03:57 UTC [frontend] order=13811 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:03:57 UTC [frontend] order=13811 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:03:57 UTC [frontend] order=13811 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:03:57 UTC [frontend] order=13811 INVOICE_JOB_SKIPPED INFO Order 13811 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: Square invoices for catering are switched off.
2026-12-15 11:03:58 UTC [frontend] order=13812 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:03:58 UTC [frontend] order=13812 PUSH_SENDING INFO Order 13812 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13812 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:03:58 UTC [frontend] ORDER_CREATED INFO Order 13812 sent to Square as SQ2. (square ref SQ2)
2026-12-15 11:03:58 UTC [frontend] order=13813 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:03:58 UTC [frontend] order=13813 PUSH_JOB_STARTED INFO Order 13813 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:03:58 UTC [frontend] order=13813 PUSH_SENDING INFO Order 13813 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13813 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 11:03:58 UTC [frontend] ORDER_CREATED INFO Order 13813 sent to Square as SQ3. (square ref SQ3)
2026-12-15 11:03:58 UTC [frontend] order=13813 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:03:58 UTC [frontend] order=13813 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:03:58 UTC [frontend] order=13813 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:03:58 UTC [frontend] order=13813 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 11:03:58 UTC [frontend] order=13813 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 11:03:58 UTC [frontend] order=13813 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:03:58 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13813 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ3)
2026-12-15 11:03:58 UTC [frontend] order=13813 INVOICE_SKIPPED INFO Order 13813 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 11:03:58 UTC [frontend] order=13813 INVOICE_JOB_SKIPPED INFO Order 13813 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: Nothing is owed, so no invoice is needed.
2026-12-15 11:03:59 UTC [frontend] order=13814 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:03:59 UTC [frontend] order=13814 PUSH_JOB_STARTED INFO Order 13814 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:03:59 UTC [frontend] order=13814 PUSH_SENDING INFO Order 13814 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13814 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:03:59 UTC [frontend] ORDER_CREATED INFO Order 13814 sent to Square as SQ4. (square ref SQ4)
2026-12-15 11:03:59 UTC [frontend] order=13814 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:03:59 UTC [frontend] order=13814 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:03:59 UTC [frontend] order=13814 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:03:59 UTC [frontend] order=13814 INVOICE_SKIPPED INFO Order 13814 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Invoices are not switched on for this order's store.
2026-12-15 11:03:59 UTC [frontend] order=13814 INVOICE_JOB_SKIPPED INFO Order 13814 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: Invoices are not switched on for this order's store.
2026-12-15 11:03:59 UTC [frontend] order=13815 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:03:59 UTC [frontend] order=13815 PUSH_JOB_STARTED INFO Order 13815 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:03:59 UTC [frontend] order=13815 PUSH_SENDING INFO Order 13815 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13815 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:03:59 UTC [frontend] ORDER_CREATED INFO Order 13815 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:03:59 UTC [frontend] order=13815 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:03:59 UTC [frontend] order=13815 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:03:59 UTC [frontend] order=13815 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:03:59 UTC [frontend] order=13815 INVOICE_QUEUED INFO Order 13815 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:03:59 UTC [frontend] order=13815 INVOICE_ERROR_DETAIL ERROR Order 13815 (store "test-store", environment "sandbox", status "processing"): Invoice step "create the invoice" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=The invoice is not valid.]
2026-12-15 11:03:59 UTC [frontend] INVOICE_FAILED ERROR Square invoice (create the invoice) for order 13815 stopped (fail): INVALID_REQUEST_ERROR/BAD_REQUEST The invoice is not valid.
2026-12-15 11:03:59 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13815 made for order 13815. (square ref INV2)
2026-12-15 11:04:00 UTC [frontend] order=13816 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:00 UTC [frontend] order=13816 PUSH_JOB_STARTED INFO Order 13816 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:00 UTC [frontend] order=13816 PUSH_SENDING INFO Order 13816 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13816 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:00 UTC [frontend] ORDER_CREATED INFO Order 13816 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:00 UTC [frontend] order=13816 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:00 UTC [frontend] order=13816 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:00 UTC [frontend] order=13816 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:00 UTC [frontend] order=13816 INVOICE_QUEUED INFO Order 13816 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:00 UTC [frontend] order=13816 INVOICE_ERROR_DETAIL ERROR Order 13816 (store "test-store", environment "sandbox", status "processing"): Invoice step "create the invoice" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try again later.]
2026-12-15 11:04:00 UTC [frontend] INVOICE_RETRY WARNING Square invoice (create the invoice) for order 13816 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Try again later.
2026-12-15 11:04:00 UTC [frontend] order=13817 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:00 UTC [frontend] order=13817 PUSH_JOB_STARTED INFO Order 13817 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:00 UTC [frontend] order=13817 PUSH_SENDING INFO Order 13817 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13817 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:00 UTC [frontend] ORDER_CREATED INFO Order 13817 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:00 UTC [frontend] order=13817 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:00 UTC [frontend] order=13817 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:00 UTC [frontend] order=13817 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:00 UTC [frontend] order=13817 INVOICE_QUEUED INFO Order 13817 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:00 UTC [frontend] INVOICE_FAILED ERROR Square invoice (invoice) for order 13817 stopped (blocked): Square has not granted this store: INVOICES_READ, INVOICES_WRITE. Reconnect the store to Square and approve every permission, then try again.
2026-12-15 11:04:01 UTC [frontend] order=13818 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:01 UTC [frontend] INVOICE_FAILED ERROR Square invoice (invoice) for order 13818 stopped (blocked): the order is not in Square yet. Send it to Square first ("Sync order to Square"), then create the invoice.
2026-12-15 11:04:01 UTC [frontend] order=13819 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:01 UTC [frontend] order=13819 PUSH_JOB_STARTED INFO Order 13819 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:01 UTC [frontend] order=13819 PUSH_SENDING INFO Order 13819 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13819 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:01 UTC [frontend] ORDER_CREATED INFO Order 13819 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:01 UTC [frontend] order=13819 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:01 UTC [frontend] order=13819 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:01 UTC [frontend] order=13819 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:01 UTC [frontend] order=13819 INVOICE_QUEUED INFO Order 13819 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:01 UTC [frontend] INVOICE_FAILED ERROR Square invoice (invoice) for order 13819 stopped (blocked): the Square order is not open, or already has a payment on it, so it cannot be invoiced.
2026-12-15 11:04:02 UTC [frontend] order=13820 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:02 UTC [frontend] order=13820 PUSH_JOB_STARTED INFO Order 13820 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:02 UTC [frontend] order=13820 PUSH_SENDING INFO Order 13820 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13820 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:02 UTC [frontend] ORDER_CREATED INFO Order 13820 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:02 UTC [frontend] order=13820 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:02 UTC [frontend] order=13820 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:02 UTC [frontend] order=13820 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:02 UTC [frontend] order=13820 INVOICE_QUEUED INFO Order 13820 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:02 UTC [frontend] order=13820 INVOICE_ERROR_DETAIL ERROR Order 13820 (store "test-store", environment "sandbox", status "processing"): Invoice step "find the customer in Square" attempt 1 failed, decision=fail. code=wqms_invoice_customer http=422 message=The order has no email address, which Square needs for an invoice. square_errors=[]
2026-12-15 11:04:02 UTC [frontend] INVOICE_FAILED ERROR Square invoice (find the customer in Square) for order 13820 stopped (fail): The order has no email address, which Square needs for an invoice.
2026-12-15 11:04:02 UTC [frontend] order=13821 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:02 UTC [frontend] order=13821 PUSH_JOB_STARTED INFO Order 13821 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:02 UTC [frontend] order=13821 PUSH_SENDING INFO Order 13821 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13821 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:02 UTC [frontend] ORDER_CREATED INFO Order 13821 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:02 UTC [frontend] order=13821 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:02 UTC [frontend] order=13821 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:02 UTC [frontend] order=13821 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:02 UTC [frontend] order=13821 INVOICE_QUEUED INFO Order 13821 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:02 UTC [frontend] order=13821 INVOICE_ERROR_DETAIL ERROR Order 13821 (store "test-store", environment "sandbox", status "processing"): Invoice step "settle the pickup ticket" attempt 1 failed, decision=fail. code=wqms_invoice_total http=422 message=The Square order could not be made to total what is still owed, so no invoice was made. square_errors=[]
2026-12-15 11:04:02 UTC [frontend] INVOICE_FAILED ERROR Square invoice (settle the pickup ticket) for order 13821 stopped (fail): The Square order could not be made to total what is still owed, so no invoice was made.
2026-12-15 11:04:03 UTC [frontend] order=13822 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:03 UTC [frontend] order=13822 PUSH_JOB_STARTED INFO Order 13822 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:03 UTC [frontend] order=13822 PUSH_SENDING INFO Order 13822 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13822 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:03 UTC [frontend] ORDER_CREATED INFO Order 13822 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:03 UTC [frontend] order=13822 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:03 UTC [frontend] order=13822 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:03 UTC [frontend] order=13822 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:03 UTC [frontend] order=13822 INVOICE_QUEUED INFO Order 13822 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:03 UTC [frontend] order=13822 INVOICE_ERROR_DETAIL ERROR Order 13822 (store "test-store", environment "sandbox", status "processing"): Invoice step "publish the invoice" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Square is busy.]
2026-12-15 11:04:03 UTC [frontend] INVOICE_RETRY WARNING Square invoice (publish the invoice) for order 13822 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Square is busy.
2026-12-15 11:04:03 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13822 made for order 13822. (square ref INV3)
2026-12-15 11:04:03 UTC [frontend] order=13823 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:03 UTC [frontend] order=13823 PUSH_JOB_STARTED INFO Order 13823 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:03 UTC [frontend] order=13823 PUSH_SENDING INFO Order 13823 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13823 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:03 UTC [frontend] ORDER_CREATED INFO Order 13823 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:03 UTC [frontend] order=13823 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:04 UTC [frontend] order=13823 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:04 UTC [frontend] order=13823 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:04 UTC [frontend] order=13823 INVOICE_QUEUED INFO Order 13823 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:04 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13823 made for order 13823. (square ref INV4)
2026-12-15 11:04:04 UTC [frontend] order=13823 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 11:04:04 UTC [frontend] order=13823 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:04:04 UTC [frontend] order=13824 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:04 UTC [frontend] order=13824 PUSH_JOB_STARTED INFO Order 13824 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:04 UTC [frontend] order=13824 PUSH_SENDING INFO Order 13824 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13824 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:04 UTC [frontend] ORDER_CREATED INFO Order 13824 sent to Square as SQ5. (square ref SQ5)
2026-12-15 11:04:04 UTC [frontend] order=13824 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:04 UTC [frontend] order=13824 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 11:04:04 UTC [frontend] order=13824 MARK_PAID mark_paid: money taken in Square online 27.5; recorded at the store via cash; to record in Square: 8250 minor units.
2026-12-15 11:04:04 UTC [frontend] order=13824 MARK_PAID mark_paid: Square order SQ5 read: ok; state=OPEN, version=1, total=11000, tenders=0, discounts=0.
2026-12-15 11:04:04 UTC [frontend] order=13824 MARK_PAID mark_paid: discount try 1: asked for 2750 off, Square total is now 7975 (wanted 8250).
2026-12-15 11:04:04 UTC [frontend] order=13824 MARK_PAID mark_paid: discount try 2: asked for 2500 off, Square total is now 8250 (wanted 8250).
2026-12-15 11:04:04 UTC [frontend] order=13824 MARK_PAID mark_paid: creating a EXTERNAL payment of 8250 against Square order SQ5.
2026-12-15 11:04:04 UTC [frontend] order=13824 MARK_PAID mark_paid: Square payment answer: ok, payment EXT6, status COMPLETED
2026-12-15 11:04:04 UTC [frontend] CATERING_MARKED_PAID INFO Order 13824 marked paid in Square. (square ref SQ5)
2026-12-15 11:04:04 UTC [frontend] order=13824 MARK_PAID mark_paid: DONE, the order is marked paid in Square.
2026-12-15 11:04:04 UTC [frontend] order=13824 INVOICE_SKIPPED INFO Order 13824 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 11:04:05 UTC [frontend] order=13825 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:05 UTC [frontend] order=13825 PUSH_JOB_STARTED INFO Order 13825 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:05 UTC [frontend] order=13825 PUSH_SENDING INFO Order 13825 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13825 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:05 UTC [frontend] ORDER_CREATED INFO Order 13825 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:05 UTC [frontend] order=13825 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:05 UTC [frontend] order=13825 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:05 UTC [frontend] order=13825 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:05 UTC [frontend] order=13825 INVOICE_QUEUED INFO Order 13825 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:05 UTC [frontend] order=13826 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:05 UTC [frontend] order=13826 PUSH_SENDING INFO Order 13826 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13826 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:04:05 UTC [frontend] ORDER_CREATED INFO Order 13826 sent to Square as SQ2. (square ref SQ2)
2026-12-15 11:04:05 UTC [frontend] order=13827 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:06 UTC [frontend] order=13827 PUSH_JOB_STARTED INFO Order 13827 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:06 UTC [frontend] order=13827 PUSH_SENDING INFO Order 13827 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13827 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:06 UTC [frontend] ORDER_CREATED INFO Order 13827 sent to Square as SQ3. (square ref SQ3)
2026-12-15 11:04:06 UTC [frontend] order=13827 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:06 UTC [frontend] order=13827 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:04:06 UTC [frontend] order=13827 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:04:06 UTC [frontend] order=13827 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 11:04:06 UTC [frontend] order=13827 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 11:04:06 UTC [frontend] order=13827 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:04:06 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13827 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ3)
2026-12-15 11:04:06 UTC [frontend] order=13827 INVOICE_SKIPPED INFO Order 13827 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 11:04:06 UTC [frontend] order=13828 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:06 UTC [frontend] order=13828 PUSH_JOB_STARTED INFO Order 13828 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:06 UTC [frontend] order=13828 PUSH_SENDING INFO Order 13828 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13828 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:06 UTC [frontend] ORDER_CREATED INFO Order 13828 sent to Square as SQ4. (square ref SQ4)
2026-12-15 11:04:06 UTC [frontend] order=13828 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:06 UTC [frontend] order=13828 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:06 UTC [frontend] order=13828 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:06 UTC [frontend] order=13829 INVOICE_QUEUED INFO Order 13829 (store "test-store", environment "sandbox", status "pending"): Square invoice queued.
2026-12-15 11:04:07 UTC [frontend] order=13833 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:07 UTC [frontend] order=13833 PUSH_JOB_STARTED INFO Order 13833 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:07 UTC [frontend] order=13833 PUSH_SENDING INFO Order 13833 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13833 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:07 UTC [frontend] ORDER_CREATED INFO Order 13833 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:07 UTC [frontend] order=13833 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:07 UTC [frontend] order=13833 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:07 UTC [frontend] order=13833 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:07 UTC [frontend] order=13833 INVOICE_QUEUED INFO Order 13833 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:07 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13833 made for order 13833. (square ref INV5)
2026-12-15 11:04:07 UTC [frontend] order=13833 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:04:07 UTC [frontend] order=13833 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:04:07 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13833. (square ref SQ1)
2026-12-15 11:04:07 UTC [frontend] order=13833 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:04:07 UTC [frontend] order=13833 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:04:07 UTC [frontend] order=13833 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:04:08 UTC [frontend] order=13834 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:08 UTC [frontend] order=13834 PUSH_JOB_STARTED INFO Order 13834 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:08 UTC [frontend] order=13834 PUSH_SENDING INFO Order 13834 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13834 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:08 UTC [frontend] ORDER_CREATED INFO Order 13834 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:08 UTC [frontend] order=13834 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:08 UTC [frontend] order=13834 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:08 UTC [frontend] order=13834 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:08 UTC [frontend] order=13834 INVOICE_QUEUED INFO Order 13834 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:08 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13834 made for order 13834. (square ref INV6)
2026-12-15 11:04:08 UTC [frontend] order=13834 MARK_PAID record_payment: cash 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:04:08 UTC [frontend] order=13834 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:04:08 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13834. (square ref SQ1)
2026-12-15 11:04:08 UTC [frontend] order=13834 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:04:08 UTC [frontend] order=13834 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 11:04:08 UTC [frontend] order=13834 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:04:09 UTC [frontend] order=13835 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:09 UTC [frontend] order=13835 PUSH_JOB_STARTED INFO Order 13835 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:09 UTC [frontend] order=13835 PUSH_SENDING INFO Order 13835 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13835 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:09 UTC [frontend] ORDER_CREATED INFO Order 13835 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:09 UTC [frontend] order=13835 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:09 UTC [frontend] order=13835 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:09 UTC [frontend] order=13835 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:09 UTC [frontend] order=13835 INVOICE_QUEUED INFO Order 13835 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:09 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13835 made for order 13835. (square ref INV7)
2026-12-15 11:04:09 UTC [frontend] order=13835 MARK_PAID record_payment: card 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:04:09 UTC [frontend] order=13835 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:04:09 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13835. (square ref SQ1)
2026-12-15 11:04:09 UTC [frontend] order=13835 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:04:09 UTC [frontend] order=13835 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance card 82.5 (completed).
2026-12-15 11:04:09 UTC [frontend] order=13835 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:04:09 UTC [frontend] order=13836 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:09 UTC [frontend] order=13836 PUSH_JOB_STARTED INFO Order 13836 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:09 UTC [frontend] order=13836 PUSH_SENDING INFO Order 13836 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13836 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:09 UTC [frontend] ORDER_CREATED INFO Order 13836 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:09 UTC [frontend] order=13836 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:09 UTC [frontend] order=13836 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:09 UTC [frontend] order=13836 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:09 UTC [frontend] order=13836 INVOICE_QUEUED INFO Order 13836 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:09 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13836 made for order 13836. (square ref INV8)
2026-12-15 11:04:10 UTC [frontend] order=13836 MARK_PAID record_payment: other 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:04:10 UTC [frontend] order=13836 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:04:10 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13836. (square ref SQ1)
2026-12-15 11:04:10 UTC [frontend] order=13836 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:04:10 UTC [frontend] order=13836 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance other 82.5 (completed).
2026-12-15 11:04:10 UTC [frontend] order=13836 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:04:10 UTC [frontend] order=13837 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:10 UTC [frontend] order=13837 PUSH_JOB_STARTED INFO Order 13837 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:10 UTC [frontend] order=13837 PUSH_SENDING INFO Order 13837 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13837 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:10 UTC [frontend] ORDER_CREATED INFO Order 13837 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:10 UTC [frontend] order=13837 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:10 UTC [frontend] order=13837 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:10 UTC [frontend] order=13837 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:10 UTC [frontend] order=13837 INVOICE_QUEUED INFO Order 13837 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:10 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13837 made for order 13837. (square ref INV9)
2026-12-15 11:04:10 UTC [frontend] order=13837 MARK_PAID record_payment: other 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:04:10 UTC [frontend] order=13837 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:04:10 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13837. (square ref SQ1)
2026-12-15 11:04:10 UTC [frontend] order=13837 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:04:10 UTC [frontend] order=13837 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance other 82.5 (completed).
2026-12-15 11:04:10 UTC [frontend] order=13837 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:04:11 UTC [frontend] order=13838 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:11 UTC [frontend] order=13838 PUSH_JOB_STARTED INFO Order 13838 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:11 UTC [frontend] order=13838 PUSH_SENDING INFO Order 13838 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13838 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:11 UTC [frontend] ORDER_CREATED INFO Order 13838 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:11 UTC [frontend] order=13838 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:11 UTC [frontend] order=13838 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:11 UTC [frontend] order=13838 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:11 UTC [frontend] order=13838 INVOICE_QUEUED INFO Order 13838 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:11 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13838 made for order 13838. (square ref INV10)
2026-12-15 11:04:11 UTC [frontend] order=13838 MARK_PAID record_payment: other 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:04:11 UTC [frontend] order=13838 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:04:11 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13838. (square ref SQ1)
2026-12-15 11:04:11 UTC [frontend] order=13838 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:04:11 UTC [frontend] order=13838 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance other 82.5 (completed).
2026-12-15 11:04:11 UTC [frontend] order=13838 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:04:11 UTC [frontend] order=13839 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:11 UTC [frontend] order=13839 PUSH_JOB_STARTED INFO Order 13839 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:11 UTC [frontend] order=13839 PUSH_SENDING INFO Order 13839 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13839 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:11 UTC [frontend] ORDER_CREATED INFO Order 13839 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:11 UTC [frontend] order=13839 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:11 UTC [frontend] order=13839 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:11 UTC [frontend] order=13839 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:11 UTC [frontend] order=13839 INVOICE_QUEUED INFO Order 13839 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:12 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13839 made for order 13839. (square ref INV11)
2026-12-15 11:04:12 UTC [frontend] order=13839 MARK_PAID record_payment: other 40 recorded (status completed); sending the update to Square.
2026-12-15 11:04:12 UTC [frontend] order=13839 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:04:12 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13839. (square ref SQ1)
2026-12-15 11:04:12 UTC [frontend] order=13839 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:04:12 UTC [frontend] order=13839 MARK_PAID mark_paid: start. Order total 110.00, paid 67.5, remaining 42.5, already marked: no. Payments: deposit square 27.5 (completed); balance other 40 (completed).
2026-12-15 11:04:12 UTC [frontend] order=13839 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:04:12 UTC [frontend] order=13839 MARK_PAID record_payment: other 42.5 recorded (status completed); sending the update to Square.
2026-12-15 11:04:12 UTC [frontend] order=13839 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:04:12 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13839. (square ref SQ1)
2026-12-15 11:04:12 UTC [frontend] order=13839 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:04:12 UTC [frontend] order=13839 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance other 40 (completed); balance other 42.5 (completed).
2026-12-15 11:04:12 UTC [frontend] order=13839 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:04:12 UTC [frontend] order=13840 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:12 UTC [frontend] order=13840 PUSH_JOB_STARTED INFO Order 13840 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:12 UTC [frontend] order=13840 PUSH_SENDING INFO Order 13840 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13840 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:12 UTC [frontend] ORDER_CREATED INFO Order 13840 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:12 UTC [frontend] order=13840 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:12 UTC [frontend] order=13840 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:12 UTC [frontend] order=13840 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:12 UTC [frontend] order=13840 INVOICE_QUEUED INFO Order 13840 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:12 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13840 made for order 13840. (square ref INV12)
2026-12-15 11:04:13 UTC [frontend] order=13841 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:13 UTC [frontend] order=13841 PUSH_JOB_STARTED INFO Order 13841 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:13 UTC [frontend] order=13841 PUSH_SENDING INFO Order 13841 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13841 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:13 UTC [frontend] ORDER_CREATED INFO Order 13841 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:13 UTC [frontend] order=13841 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:13 UTC [frontend] order=13841 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:13 UTC [frontend] order=13841 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:13 UTC [frontend] order=13841 INVOICE_QUEUED INFO Order 13841 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:13 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13841 made for order 13841. (square ref INV13)
2026-12-15 11:04:13 UTC [frontend] order=13841 INVOICE_SYNC_ERROR ERROR Order 13841 (store "test-store", environment "sandbox", status "processing"): Reading the Square invoice, attempt 1, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try later.]
2026-12-15 11:04:13 UTC [frontend] order=13841 INVOICE_SYNC_ERROR ERROR Order 13841 (store "test-store", environment "sandbox", status "processing"): Reading the Square invoice, attempt 1, decision=fail. code=wqms_api_error http=404 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/NOT_FOUND detail=No such invoice.]
2026-12-15 11:04:13 UTC [frontend] INVOICE_SYNC_FAILED ERROR Reading the Square invoice for order 13841 stopped: INVALID_REQUEST_ERROR/NOT_FOUND No such invoice.
2026-12-15 11:04:14 UTC [frontend] order=13842 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:14 UTC [frontend] order=13842 PUSH_JOB_STARTED INFO Order 13842 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:14 UTC [frontend] order=13842 PUSH_SENDING INFO Order 13842 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13842 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:14 UTC [frontend] ORDER_CREATED INFO Order 13842 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:14 UTC [frontend] order=13842 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:14 UTC [frontend] order=13842 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:14 UTC [frontend] order=13842 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:14 UTC [frontend] order=13843 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:14 UTC [frontend] order=13843 PUSH_JOB_STARTED INFO Order 13843 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:14 UTC [frontend] order=13843 PUSH_SENDING INFO Order 13843 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13843 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:14 UTC [frontend] ORDER_CREATED INFO Order 13843 sent to Square as SQ2. (square ref SQ2)
2026-12-15 11:04:14 UTC [frontend] order=13843 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:14 UTC [frontend] order=13843 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:14 UTC [frontend] order=13843 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:14 UTC [frontend] order=13843 INVOICE_QUEUED INFO Order 13843 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:14 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13843 made for order 13843. (square ref INV14)
2026-12-15 11:04:14 UTC [frontend] order=13843 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:04:14 UTC [frontend] order=13843 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:04:14 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13843. (square ref SQ2)
2026-12-15 11:04:14 UTC [frontend] order=13843 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:04:14 UTC [frontend] order=13843 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:04:14 UTC [frontend] order=13843 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:04:15 UTC [frontend] order=13845 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:15 UTC [frontend] order=13845 PUSH_JOB_STARTED INFO Order 13845 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:15 UTC [frontend] order=13845 PUSH_SENDING INFO Order 13845 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13845 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:15 UTC [frontend] ORDER_CREATED INFO Order 13845 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:15 UTC [frontend] order=13845 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:15 UTC [frontend] order=13845 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:15 UTC [frontend] order=13845 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:15 UTC [frontend] order=13845 INVOICE_QUEUED INFO Order 13845 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:15 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13845 made for order 13845. (square ref INV15)
2026-12-15 11:04:15 UTC [frontend] order=13845 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:04:15 UTC [frontend] order=13845 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:04:15 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13845. (square ref SQ1)
2026-12-15 11:04:15 UTC [frontend] order=13845 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:04:15 UTC [frontend] order=13845 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:04:15 UTC [frontend] order=13845 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:04:16 UTC [frontend] order=13847 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:16 UTC [frontend] order=13847 PUSH_JOB_STARTED INFO Order 13847 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:16 UTC [frontend] order=13847 PUSH_SENDING INFO Order 13847 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13847 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:16 UTC [frontend] ORDER_CREATED INFO Order 13847 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:16 UTC [frontend] order=13847 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:16 UTC [frontend] order=13847 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:16 UTC [frontend] order=13847 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:16 UTC [frontend] order=13847 INVOICE_QUEUED INFO Order 13847 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:16 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13847 made for order 13847. (square ref INV16)
2026-12-15 11:04:16 UTC [frontend] order=13848 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:16 UTC [frontend] order=13848 PUSH_JOB_STARTED INFO Order 13848 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:16 UTC [frontend] order=13848 PUSH_SENDING INFO Order 13848 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13848 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:16 UTC [frontend] ORDER_CREATED INFO Order 13848 sent to Square as SQ5. (square ref SQ5)
2026-12-15 11:04:16 UTC [frontend] order=13848 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:16 UTC [frontend] order=13848 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:16 UTC [frontend] order=13848 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:16 UTC [frontend] order=13848 INVOICE_QUEUED INFO Order 13848 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:16 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13848 made for order 13848. (square ref INV17)
2026-12-15 11:04:16 UTC [frontend] order=13848 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:04:16 UTC [frontend] order=13848 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:04:16 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13848. (square ref SQ5)
2026-12-15 11:04:16 UTC [frontend] order=13848 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:04:16 UTC [frontend] order=13848 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:04:16 UTC [frontend] order=13848 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:04:17 UTC [frontend] order=13849 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:17 UTC [frontend] order=13849 PUSH_JOB_STARTED INFO Order 13849 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:17 UTC [frontend] order=13849 PUSH_SENDING INFO Order 13849 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13849 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:17 UTC [frontend] ORDER_CREATED INFO Order 13849 sent to Square as SQ9. (square ref SQ9)
2026-12-15 11:04:17 UTC [frontend] order=13849 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:17 UTC [frontend] order=13849 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:04:17 UTC [frontend] order=13849 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:04:17 UTC [frontend] order=13849 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 11:04:17 UTC [frontend] order=13849 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 11:04:17 UTC [frontend] order=13849 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:04:17 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13849 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ9)
2026-12-15 11:04:17 UTC [frontend] order=13849 INVOICE_SKIPPED INFO Order 13849 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 11:04:17 UTC [frontend] order=13850 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:17 UTC [frontend] order=13850 PUSH_JOB_STARTED INFO Order 13850 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:17 UTC [frontend] order=13850 PUSH_SENDING INFO Order 13850 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13850 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:18 UTC [frontend] ORDER_CREATED INFO Order 13850 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:18 UTC [frontend] order=13850 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:18 UTC [frontend] order=13850 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:18 UTC [frontend] order=13850 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:18 UTC [frontend] order=13850 INVOICE_QUEUED INFO Order 13850 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:18 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13850 made for order 13850. (square ref INV18)
2026-12-15 11:04:18 UTC [frontend] order=13851 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:18 UTC [frontend] order=13851 PUSH_JOB_STARTED INFO Order 13851 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:18 UTC [frontend] order=13851 PUSH_SENDING INFO Order 13851 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13851 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:18 UTC [frontend] ORDER_CREATED INFO Order 13851 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:18 UTC [frontend] order=13851 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:18 UTC [frontend] order=13851 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:18 UTC [frontend] order=13851 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:18 UTC [frontend] order=13851 INVOICE_QUEUED INFO Order 13851 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:18 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13851 made for order 13851. (square ref INV19)
2026-12-15 11:04:18 UTC [frontend] order=13851 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:04:18 UTC [frontend] INVOICE_CANCELLED INFO Square invoice WC-13851 cancelled for order 13851. (square ref INV19)
2026-12-15 11:04:19 UTC [frontend] order=13852 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:19 UTC [frontend] order=13852 PUSH_JOB_STARTED INFO Order 13852 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:19 UTC [frontend] order=13852 PUSH_SENDING INFO Order 13852 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13852 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:19 UTC [frontend] ORDER_CREATED INFO Order 13852 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:19 UTC [frontend] order=13852 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:19 UTC [frontend] order=13852 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:19 UTC [frontend] order=13852 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:19 UTC [frontend] order=13852 INVOICE_QUEUED INFO Order 13852 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:19 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13852 made for order 13852. (square ref INV20)
2026-12-15 11:04:19 UTC [frontend] order=13852 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:04:20 UTC [frontend] order=13853 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:20 UTC [frontend] order=13853 PUSH_JOB_STARTED INFO Order 13853 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:20 UTC [frontend] order=13853 PUSH_SENDING INFO Order 13853 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13853 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:20 UTC [frontend] ORDER_CREATED INFO Order 13853 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:20 UTC [frontend] order=13853 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:20 UTC [frontend] order=13853 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:20 UTC [frontend] order=13853 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:20 UTC [frontend] order=13853 INVOICE_QUEUED INFO Order 13853 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:20 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13853 made for order 13853. (square ref INV21)
2026-12-15 11:04:20 UTC [frontend] order=13853 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:04:20 UTC [frontend] order=13853 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:04:20 UTC [frontend] order=13853 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:04:20 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13853. (square ref SQ1)
2026-12-15 11:04:20 UTC [frontend] order=13853 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:04:20 UTC [frontend] order=13853 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:04:20 UTC [frontend] order=13853 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:04:21 UTC [frontend] order=13854 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:21 UTC [frontend] order=13855 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:21 UTC [frontend] order=13855 PUSH_JOB_STARTED INFO Order 13855 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:21 UTC [frontend] order=13855 PUSH_SENDING INFO Order 13855 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13855 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:21 UTC [frontend] ORDER_CREATED INFO Order 13855 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:21 UTC [frontend] order=13855 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:21 UTC [frontend] order=13855 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:04:21 UTC [frontend] order=13855 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:04:22 UTC [frontend] order=13855 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 11:04:22 UTC [frontend] order=13855 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 11:04:22 UTC [frontend] order=13855 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:04:22 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13855 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ1)
2026-12-15 11:04:22 UTC [frontend] order=13855 INVOICE_SKIPPED INFO Order 13855 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 11:04:22 UTC [frontend] order=13855 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:04:22 UTC [frontend] order=13856 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:22 UTC [frontend] order=13856 PUSH_JOB_STARTED INFO Order 13856 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:22 UTC [frontend] order=13856 PUSH_SENDING INFO Order 13856 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13856 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:22 UTC [frontend] ORDER_CREATED INFO Order 13856 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:22 UTC [frontend] order=13856 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:22 UTC [frontend] order=13856 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:22 UTC [frontend] order=13856 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:22 UTC [frontend] order=13856 INVOICE_QUEUED INFO Order 13856 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:22 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13856 made for order 13856. (square ref INV22)
2026-12-15 11:04:23 UTC [frontend] order=13856 INVOICE_QUEUED INFO Order 13856 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:23 UTC [frontend] WEBHOOK_RECEIVED INFO Order event received for order 13827; reading it from Square. (square ref SQ3)
2026-12-15 11:04:23 UTC [frontend] order=13827 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WQMS_Order_Sync::apply_cancellation).
2026-12-15 11:04:23 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13827 (version 4). (square ref SQ3)
2026-12-15 11:04:23 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13856-2 made for order 13856. (square ref INV23)
2026-12-15 11:04:23 UTC [frontend] order=13856 MARK_PAID record_payment: square 137.5 recorded (status completed); sending the update to Square.
2026-12-15 11:04:23 UTC [frontend] order=13856 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:04:23 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13856. (square ref SQ1)
2026-12-15 11:04:23 UTC [frontend] order=13856 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:04:23 UTC [frontend] order=13856 MARK_PAID mark_paid: start. Order total 165.00, paid 165, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 137.5 (completed).
2026-12-15 11:04:23 UTC [frontend] order=13856 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:04:23 UTC [frontend] order=13857 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:23 UTC [frontend] order=13857 PUSH_JOB_STARTED INFO Order 13857 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:23 UTC [frontend] order=13857 PUSH_SENDING INFO Order 13857 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13857 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:23 UTC [frontend] ORDER_CREATED INFO Order 13857 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:23 UTC [frontend] order=13857 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:23 UTC [frontend] order=13857 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:23 UTC [frontend] order=13857 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:23 UTC [frontend] order=13857 INVOICE_QUEUED INFO Order 13857 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:24 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13857 made for order 13857. (square ref INV24)
2026-12-15 11:04:24 UTC [frontend] order=13857 MARK_PAID record_payment: other 40 recorded (status completed); sending the update to Square.
2026-12-15 11:04:24 UTC [frontend] order=13857 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:04:24 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13857. (square ref SQ1)
2026-12-15 11:04:24 UTC [frontend] order=13857 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:04:24 UTC [frontend] order=13857 MARK_PAID mark_paid: start. Order total 165.00, paid 67.5, remaining 97.5, already marked: no. Payments: deposit square 27.5 (completed); balance other 40 (completed).
2026-12-15 11:04:24 UTC [frontend] order=13857 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:04:24 UTC [frontend] order=13858 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:24 UTC [frontend] order=13858 PUSH_JOB_STARTED INFO Order 13858 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:24 UTC [frontend] order=13858 PUSH_SENDING INFO Order 13858 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13858 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:24 UTC [frontend] ORDER_CREATED INFO Order 13858 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:24 UTC [frontend] order=13858 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:24 UTC [frontend] order=13858 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:24 UTC [frontend] order=13858 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:24 UTC [frontend] order=13858 INVOICE_QUEUED INFO Order 13858 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:24 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13858 made for order 13858. (square ref INV25)
2026-12-15 11:04:25 UTC [frontend] order=13859 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:25 UTC [frontend] order=13859 PUSH_JOB_STARTED INFO Order 13859 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:25 UTC [frontend] order=13859 PUSH_SENDING INFO Order 13859 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13859 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:25 UTC [frontend] ORDER_CREATED INFO Order 13859 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:25 UTC [frontend] order=13859 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:25 UTC [frontend] order=13859 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:25 UTC [frontend] order=13859 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:25 UTC [frontend] order=13859 INVOICE_QUEUED INFO Order 13859 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:25 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13859 made for order 13859. (square ref INV26)
2026-12-15 11:04:25 UTC [frontend] order=13860 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:25 UTC [frontend] order=13860 PUSH_JOB_STARTED INFO Order 13860 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:25 UTC [frontend] order=13860 PUSH_SENDING INFO Order 13860 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13860 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:26 UTC [frontend] ORDER_CREATED INFO Order 13860 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:26 UTC [frontend] order=13860 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:26 UTC [frontend] order=13860 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:26 UTC [frontend] order=13860 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:26 UTC [frontend] order=13860 INVOICE_QUEUED INFO Order 13860 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:26 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13860 made for order 13860. (square ref INV27)
2026-12-15 11:04:26 UTC [frontend] INVOICE_CANCELLED INFO Square invoice WC-13860 cancelled for order 13860. (square ref INV27)
2026-12-15 11:04:26 UTC [frontend] order=13861 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:26 UTC [frontend] order=13861 PUSH_JOB_STARTED INFO Order 13861 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:26 UTC [frontend] order=13861 PUSH_SENDING INFO Order 13861 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13861 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:26 UTC [frontend] ORDER_CREATED INFO Order 13861 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:26 UTC [frontend] order=13861 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:26 UTC [frontend] order=13861 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:26 UTC [frontend] order=13861 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:26 UTC [frontend] order=13861 INVOICE_QUEUED INFO Order 13861 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:26 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13861 made for order 13861. (square ref INV28)
2026-12-15 11:04:26 UTC [frontend] order=13861 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:04:26 UTC [frontend] order=13861 INVOICE_LIFECYCLE_ERROR ERROR Order 13861 (store "test-store", environment "sandbox", status "cancelled"): Could not cancel the invoice, attempt 1, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try later.]
2026-12-15 11:04:27 UTC [frontend] INVOICE_CANCELLED INFO Square invoice WC-13861 cancelled for order 13861. (square ref INV28)
2026-12-15 11:04:27 UTC [frontend] order=13862 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:27 UTC [frontend] order=13862 PUSH_JOB_STARTED INFO Order 13862 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:27 UTC [frontend] order=13862 PUSH_SENDING INFO Order 13862 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13862 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:27 UTC [frontend] ORDER_CREATED INFO Order 13862 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:27 UTC [frontend] order=13862 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:27 UTC [frontend] order=13862 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:27 UTC [frontend] order=13862 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:27 UTC [frontend] order=13862 INVOICE_QUEUED INFO Order 13862 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:27 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13862 made for order 13862. (square ref INV29)
2026-12-15 11:04:27 UTC [frontend] order=13862 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:04:27 UTC [frontend] order=13862 INVOICE_LIFECYCLE_ERROR ERROR Order 13862 (store "test-store", environment "sandbox", status "cancelled"): Could not cancel the invoice, attempt 1, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=Not allowed.]
2026-12-15 11:04:27 UTC [frontend] order=13862 INVOICE_LIFECYCLE_ERROR ERROR Order 13862 (store "test-store", environment "sandbox", status "cancelled"): Could not cancel the invoice, attempt 1, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=Not allowed.]
2026-12-15 11:04:28 UTC [frontend] order=13863 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:28 UTC [frontend] order=13863 PUSH_JOB_STARTED INFO Order 13863 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:28 UTC [frontend] order=13863 PUSH_SENDING INFO Order 13863 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13863 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:28 UTC [frontend] ORDER_CREATED INFO Order 13863 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:28 UTC [frontend] order=13863 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:28 UTC [frontend] order=13863 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:28 UTC [frontend] order=13863 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:28 UTC [frontend] order=13863 INVOICE_QUEUED INFO Order 13863 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:28 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13863 made for order 13863. (square ref INV30)
2026-12-15 11:04:28 UTC [frontend] order=13863 INVOICE_QUEUED INFO Order 13863 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:28 UTC [frontend] order=13864 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:28 UTC [frontend] order=13864 PUSH_JOB_STARTED INFO Order 13864 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:29 UTC [frontend] order=13864 PUSH_SENDING INFO Order 13864 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13864 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:29 UTC [frontend] ORDER_CREATED INFO Order 13864 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:29 UTC [frontend] order=13864 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:29 UTC [frontend] order=13864 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:29 UTC [frontend] order=13864 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:29 UTC [frontend] order=13864 INVOICE_QUEUED INFO Order 13864 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:29 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13864 made for order 13864. (square ref INV31)
2026-12-15 11:04:29 UTC [frontend] order=13864 INVOICE_QUEUED INFO Order 13864 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:29 UTC [frontend] order=13865 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:29 UTC [frontend] order=13865 PUSH_JOB_STARTED INFO Order 13865 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:29 UTC [frontend] order=13865 PUSH_SENDING INFO Order 13865 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13865 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:29 UTC [frontend] ORDER_CREATED INFO Order 13865 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:29 UTC [frontend] order=13865 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:29 UTC [frontend] order=13865 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:29 UTC [frontend] order=13865 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:29 UTC [frontend] order=13865 INVOICE_QUEUED INFO Order 13865 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:29 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13865 made for order 13865. (square ref INV32)
2026-12-15 11:04:30 UTC [frontend] order=13865 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:04:30 UTC [frontend] INVOICE_CANCELLED INFO Square invoice WC-13865 cancelled for order 13865. (square ref INV32)
2026-12-15 11:04:30 UTC [frontend] order=13865 STATUS_CHANGED Status "cancelled" -> "processing" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:04:30 UTC [frontend] order=13865 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 11:04 UTC | deposit_meta="27.50" approved_at="1797332669" via="" | sync_state="synced" square_order_id="SQ1" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 11:04:30 UTC [frontend] order=13865 CATERING_UNCOVERED_TRANSITION WARNING Order 13865 (store "test-store", environment "sandbox", status "processing"): Moved from "cancelled" to Preparing. Only Pending Payment or On Hold trigger the Square push, so this order was NOT sent to Square. Use "Send to Square".
2026-12-15 11:04:30 UTC [frontend] order=13865 INVOICE_QUEUED INFO Order 13865 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:30 UTC [frontend] order=13865 PUSH_JOB_STARTED INFO Order 13865 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:30 UTC [frontend] order=13865 PUSH_JOB_SKIPPED WARNING Order 13865 (store "test-store", environment "sandbox", status "processing"): Square push job did nothing: order sync on=yes, order found=yes, syncable=yes, already in Square=yes.
2026-12-15 11:04:30 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13865-2 made for order 13865. (square ref INV33)
2026-12-15 11:04:31 UTC [frontend] order=13868 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:31 UTC [frontend] order=13868 PUSH_INLINE INFO Order 13868 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:04:31 UTC [frontend] order=13868 PUSH_JOB_STARTED INFO Order 13868 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:31 UTC [frontend] order=13868 PUSH_SENDING INFO Order 13868 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13868 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:31 UTC [frontend] ORDER_CREATED INFO Order 13868 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:31 UTC [frontend] order=13868 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:31 UTC [frontend] order=13868 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:31 UTC [frontend] order=13868 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:31 UTC [frontend] order=13868 INVOICE_QUEUED INFO Order 13868 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:31 UTC [frontend] order=13868 INVOICE_INLINE INFO Order 13868 (store "test-store", environment "sandbox", status "processing"): Making the Square invoice now, in the same request.
2026-12-15 11:04:31 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13868 made for order 13868. (square ref INV34)
2026-12-15 11:04:31 UTC [frontend] order=13868 INVOICE_JOB_SKIPPED INFO Order 13868 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: The order already has a Square invoice.
2026-12-15 11:04:31 UTC [frontend] order=13869 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:31 UTC [frontend] order=13869 PUSH_INLINE INFO Order 13869 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:04:31 UTC [frontend] order=13869 PUSH_JOB_STARTED INFO Order 13869 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:31 UTC [frontend] order=13869 PUSH_SENDING INFO Order 13869 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13869 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:31 UTC [frontend] ORDER_CREATED INFO Order 13869 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:31 UTC [frontend] order=13869 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:31 UTC [frontend] order=13869 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:04:31 UTC [frontend] order=13869 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:04:31 UTC [frontend] order=13869 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 11:04:31 UTC [frontend] order=13869 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 11:04:31 UTC [frontend] order=13869 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:04:31 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13869 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ1)
2026-12-15 11:04:31 UTC [frontend] order=13869 INVOICE_SKIPPED INFO Order 13869 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 11:04:32 UTC [frontend] order=13870 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:32 UTC [frontend] order=13870 PUSH_INLINE INFO Order 13870 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:04:32 UTC [frontend] order=13870 PUSH_JOB_STARTED INFO Order 13870 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:32 UTC [frontend] order=13870 PUSH_SENDING INFO Order 13870 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13870 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:32 UTC [frontend] ORDER_CREATED INFO Order 13870 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:32 UTC [frontend] order=13870 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:32 UTC [frontend] order=13870 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:32 UTC [frontend] order=13870 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:32 UTC [frontend] order=13871 CONFIRM Confirming via "deposit": moving Pending Payment to Preparing.
2026-12-15 11:04:32 UTC [frontend] order=13871 ON_PREPARING_ENTERED The Preparing hook ran for this catering order.
2026-12-15 11:04:32 UTC [frontend] order=13871 CATERING_PREPARING INFO Order 13871 (store "test-store", environment "sandbox", status "processing"): Catering order reached Preparing (confirmed via "deposit"). Order sync on: yes. Store found: yes.
2026-12-15 11:04:32 UTC [frontend] order=13871 PUSH_INLINE INFO Order 13871 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:04:32 UTC [frontend] order=13871 PUSH_JOB_STARTED INFO Order 13871 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:32 UTC [frontend] order=13871 PUSH_SENDING INFO Order 13871 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13871 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:32 UTC [frontend] ORDER_CREATED INFO Order 13871 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:32 UTC [frontend] order=13871 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:32 UTC [frontend] order=13871 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:32 UTC [frontend] order=13871 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:32 UTC [frontend] order=13871 INVOICE_QUEUED INFO Order 13871 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:32 UTC [frontend] order=13871 INVOICE_INLINE INFO Order 13871 (store "test-store", environment "sandbox", status "processing"): Making the Square invoice now, in the same request.
2026-12-15 11:04:32 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13871 made for order 13871. (square ref INV35)
2026-12-15 11:04:32 UTC [frontend] order=13871 STATUS_CHANGED Status "pending" -> "processing" (caused by WQMS_Catering_Payment::confirm).
2026-12-15 11:04:32 UTC [frontend] order=13871 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 11:04 UTC | deposit_meta="27.50" approved_at="1797332672" via="deposit" | sync_state="synced" square_order_id="SQ1" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 11:04:32 UTC [frontend] order=13871 PULL_NO_CHANGE Square shows the pickup as "RESERVED" and the order is "processing": it is already there or further on, so nothing changed.
2026-12-15 11:04:33 UTC [frontend] order=13871 STATUS_CHANGED Status "processing" -> "prepared" (caused by WQMS_Order_Sync::apply_active_state).
2026-12-15 11:04:33 UTC [frontend] order=13871 MARK_PAID record_payment: cash 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:04:33 UTC [frontend] order=13871 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:04:33 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13871. (square ref SQ1)
2026-12-15 11:04:33 UTC [frontend] order=13871 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:04:33 UTC [frontend] order=13871 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 11:04:33 UTC [frontend] order=13871 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:04:33 UTC [frontend] order=13871 STATUS_CHANGED Status "prepared" -> "completed" (caused by WQMS_Order_Sync::apply_active_state).
2026-12-15 11:04:33 UTC [frontend] order=13872 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:33 UTC [frontend] order=13872 PUSH_JOB_STARTED INFO Order 13872 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:33 UTC [frontend] order=13872 PUSH_SENDING INFO Order 13872 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13872 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:33 UTC [frontend] ORDER_CREATED INFO Order 13872 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:33 UTC [frontend] order=13872 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:33 UTC [frontend] order=13872 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:33 UTC [frontend] order=13872 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:33 UTC [frontend] order=13872 INVOICE_QUEUED INFO Order 13872 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:33 UTC [frontend] order=13872 INVOICE_CUSTOMER_NO_PHONE INFO Order 13872 (store "test-store", environment "sandbox", status "processing"): Square did not accept the phone number on the order, so the Square customer is made without it (the invoice goes by email).
2026-12-15 11:04:33 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13872 made for order 13872. (square ref INV36)
2026-12-15 11:04:34 UTC [frontend] order=13873 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:34 UTC [frontend] order=13873 PUSH_JOB_STARTED INFO Order 13873 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:34 UTC [frontend] order=13873 PUSH_SENDING INFO Order 13873 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13873 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:34 UTC [frontend] ORDER_CREATED INFO Order 13873 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:34 UTC [frontend] order=13873 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:34 UTC [frontend] order=13873 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:34 UTC [frontend] order=13873 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:34 UTC [frontend] order=13873 INVOICE_QUEUED INFO Order 13873 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:34 UTC [frontend] order=13873 INVOICE_ERROR_DETAIL ERROR Order 13873 (store "test-store", environment "sandbox", status "processing"): Invoice step "find the customer in Square" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/INVALID_EMAIL_ADDRESS detail=Bad email.]
2026-12-15 11:04:34 UTC [frontend] INVOICE_FAILED ERROR Square invoice (find the customer in Square) for order 13873 stopped (fail): INVALID_REQUEST_ERROR/INVALID_EMAIL_ADDRESS Bad email.
2026-12-15 11:04:34 UTC [frontend] order=13874 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:34 UTC [frontend] order=13874 PUSH_JOB_STARTED INFO Order 13874 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:34 UTC [frontend] order=13874 PUSH_SENDING INFO Order 13874 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13874 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:34 UTC [frontend] ORDER_CREATED INFO Order 13874 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:34 UTC [frontend] order=13874 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:34 UTC [frontend] order=13874 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:34 UTC [frontend] order=13874 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:34 UTC [frontend] order=13874 INVOICE_QUEUED INFO Order 13874 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:34 UTC [frontend] order=13874 INVOICE_ERROR_DETAIL ERROR Order 13874 (store "test-store", environment "sandbox", status "processing"): Invoice step "settle the pickup ticket" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try later.]
2026-12-15 11:04:35 UTC [frontend] INVOICE_RETRY WARNING Square invoice (settle the pickup ticket) for order 13874 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Try later.
2026-12-15 11:04:35 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13874 made for order 13874. (square ref INV37)
2026-12-15 11:04:35 UTC [frontend] order=13875 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:35 UTC [frontend] order=13875 PUSH_JOB_STARTED INFO Order 13875 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:35 UTC [frontend] order=13875 PUSH_SENDING INFO Order 13875 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13875 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:35 UTC [frontend] ORDER_CREATED INFO Order 13875 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:35 UTC [frontend] order=13875 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:35 UTC [frontend] order=13875 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:35 UTC [frontend] order=13875 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:35 UTC [frontend] order=13875 INVOICE_QUEUED INFO Order 13875 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:35 UTC [frontend] order=13875 INVOICE_ERROR_DETAIL ERROR Order 13875 (store "test-store", environment "sandbox", status "processing"): Invoice step "create the invoice" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try later.]
2026-12-15 11:04:35 UTC [frontend] INVOICE_RETRY WARNING Square invoice (create the invoice) for order 13875 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Try later.
2026-12-15 11:04:35 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13875 made for order 13875. (square ref INV38)
2026-12-15 11:04:36 UTC [frontend] order=13876 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:36 UTC [frontend] order=13876 PUSH_JOB_STARTED INFO Order 13876 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:36 UTC [frontend] order=13876 PUSH_SENDING INFO Order 13876 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13876 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:36 UTC [frontend] ORDER_CREATED INFO Order 13876 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:36 UTC [frontend] order=13876 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:36 UTC [frontend] order=13876 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:36 UTC [frontend] order=13876 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:36 UTC [frontend] order=13876 INVOICE_QUEUED INFO Order 13876 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:36 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13876 made for order 13876. (square ref INV39)
2026-12-15 11:04:36 UTC [frontend] order=13877 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:36 UTC [frontend] order=13877 PUSH_JOB_STARTED INFO Order 13877 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:36 UTC [frontend] order=13877 PUSH_SENDING INFO Order 13877 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13877 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:36 UTC [frontend] ORDER_CREATED INFO Order 13877 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:36 UTC [frontend] order=13877 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:36 UTC [frontend] order=13877 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:36 UTC [frontend] order=13877 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:36 UTC [frontend] order=13877 INVOICE_QUEUED INFO Order 13877 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:36 UTC [frontend] order=13877 INVOICE_ERROR_DETAIL ERROR Order 13877 (store "test-store", environment "sandbox", status "processing"): Invoice step "settle the pickup ticket" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/ORDER_TOTAL_MISMATCH detail=No.]
2026-12-15 11:04:36 UTC [frontend] INVOICE_FAILED ERROR Square invoice (settle the pickup ticket) for order 13877 stopped (fail): INVALID_REQUEST_ERROR/ORDER_TOTAL_MISMATCH No.
2026-12-15 11:04:37 UTC [frontend] order=13878 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:37 UTC [frontend] order=13878 PUSH_JOB_STARTED INFO Order 13878 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:37 UTC [frontend] order=13878 PUSH_SENDING INFO Order 13878 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13878", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:37 UTC [frontend] ORDER_CREATED INFO Order 13878 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:37 UTC [frontend] order=13878 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:37 UTC [frontend] order=13878 MARK_PAID mark_paid: start. Order total 110.00, paid 0, remaining 110, already marked: no. Payments: none.
2026-12-15 11:04:37 UTC [frontend] order=13878 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:37 UTC [frontend] order=13878 INVOICE_QUEUED INFO Order 13878 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:37 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13878 made for order 13878. (square ref INV40)
2026-12-15 11:04:37 UTC [frontend] order=13879 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:37 UTC [frontend] order=13879 PUSH_JOB_STARTED INFO Order 13879 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:37 UTC [frontend] order=13879 PUSH_SENDING INFO Order 13879 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13879 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:37 UTC [frontend] ORDER_CREATED INFO Order 13879 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:37 UTC [frontend] order=13879 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:37 UTC [frontend] order=13879 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:37 UTC [frontend] order=13879 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:37 UTC [frontend] order=13879 INVOICE_QUEUED INFO Order 13879 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:37 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13879 made for order 13879. (square ref INV41)
2026-12-15 11:04:38 UTC [frontend] INVOICE_UNPAID_AT_PICKUP WARNING Order 13879 was picked up with its Square invoice still unpaid.
2026-12-15 11:04:38 UTC [frontend] order=13879 STATUS_CHANGED Status "processing" -> "completed" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:04:38 UTC [frontend] order=13881 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:38 UTC [frontend] order=13881 PUSH_JOB_STARTED INFO Order 13881 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:38 UTC [frontend] order=13881 PUSH_SENDING INFO Order 13881 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13881 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:38 UTC [frontend] ORDER_CREATED INFO Order 13881 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:38 UTC [frontend] order=13881 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:38 UTC [frontend] order=13881 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:38 UTC [frontend] order=13881 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:38 UTC [frontend] order=13881 INVOICE_QUEUED INFO Order 13881 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:38 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13881 made for order 13881. (square ref INV42)
2026-12-15 11:04:38 UTC [frontend] order=13881 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:04:38 UTC [frontend] order=13881 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:04:38 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13881. (square ref SQ1)
2026-12-15 11:04:38 UTC [frontend] order=13881 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:04:38 UTC [frontend] order=13881 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:04:38 UTC [frontend] order=13881 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:04:38 UTC [frontend] order=13881 STATUS_CHANGED Status "processing" -> "completed" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:04:39 UTC [frontend] order=13882 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:39 UTC [frontend] order=13882 PUSH_JOB_STARTED INFO Order 13882 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:39 UTC [frontend] order=13882 PUSH_SENDING INFO Order 13882 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13882 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:39 UTC [frontend] ORDER_CREATED INFO Order 13882 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:39 UTC [frontend] order=13882 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:39 UTC [frontend] order=13882 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:39 UTC [frontend] order=13882 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:39 UTC [frontend] order=13882 INVOICE_QUEUED INFO Order 13882 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:39 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13882 made for order 13882. (square ref INV43)
2026-12-15 11:04:39 UTC [frontend] order=13882 PULL_NO_CHANGE Square shows the pickup as "COMPLETED" but the order still owes a balance, so it stays "processing" until that is paid.
2026-12-15 11:04:39 UTC [frontend] INVOICE_UNPAID_AT_PICKUP WARNING Order 13882 was marked Picked up in Square with its invoice unpaid: held, not completed.
2026-12-15 11:04:39 UTC [frontend] order=13882 PULL_NO_CHANGE Square shows the pickup as "COMPLETED" but the order still owes a balance, so it stays "processing" until that is paid.
2026-12-15 11:04:39 UTC [frontend] INVOICE_UNPAID_AT_PICKUP WARNING Order 13882 was marked Picked up in Square with its invoice unpaid: held, not completed.
2026-12-15 11:04:39 UTC [frontend] order=13882 PULL_NO_CHANGE Square shows the pickup as "COMPLETED" but the order still owes a balance, so it stays "processing" until that is paid.
2026-12-15 11:04:39 UTC [frontend] INVOICE_UNPAID_AT_PICKUP WARNING Order 13882 was marked Picked up in Square with its invoice unpaid: held, not completed.
2026-12-15 11:04:39 UTC [frontend] order=13882 STATUS_CHANGED Status "processing" -> "completed" (caused by WQMS_Order_Sync::complete_held).
2026-12-15 11:04:39 UTC [frontend] order=13882 MARK_PAID record_payment: cash 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:04:39 UTC [frontend] order=13882 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:04:39 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13882. (square ref SQ1)
2026-12-15 11:04:39 UTC [frontend] order=13882 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:04:39 UTC [frontend] order=13882 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 11:04:39 UTC [frontend] order=13882 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:04:40 UTC [frontend] order=13883 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:40 UTC [frontend] order=13884 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:40 UTC [frontend] order=13884 PUSH_JOB_STARTED INFO Order 13884 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:40 UTC [frontend] order=13884 PUSH_SENDING INFO Order 13884 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13884 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:40 UTC [frontend] ORDER_CREATED INFO Order 13884 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:40 UTC [frontend] order=13884 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:40 UTC [frontend] order=13884 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:40 UTC [frontend] order=13884 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:40 UTC [frontend] order=13884 INVOICE_QUEUED INFO Order 13884 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:40 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13884 made for order 13884. (square ref INV44)
2026-12-15 11:04:41 UTC [frontend] order=13885 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:41 UTC [frontend] order=13886 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:41 UTC [frontend] order=13887 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:42 UTC [frontend] order=13887 PUSH_JOB_STARTED INFO Order 13887 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:42 UTC [frontend] order=13887 PUSH_SENDING INFO Order 13887 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13887 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:42 UTC [frontend] ORDER_CREATED INFO Order 13887 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:42 UTC [frontend] order=13887 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:42 UTC [frontend] order=13887 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:42 UTC [frontend] order=13887 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:42 UTC [frontend] order=13888 PUSH_JOB_STARTED INFO Order 13888 (store "test-store", environment "sandbox", status "prepared"): Square push job started (attempt 1).
2026-12-15 11:04:42 UTC [frontend] order=13888 PUSH_SENDING INFO Order 13888 (store "test-store", environment "sandbox", status "prepared"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13888 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:42 UTC [frontend] ORDER_CREATED INFO Order 13888 sent to Square as SQ2. (square ref SQ2)
2026-12-15 11:04:42 UTC [frontend] order=13888 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:42 UTC [frontend] order=13888 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:42 UTC [frontend] order=13888 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:42 UTC [frontend] order=13889 PUSH_JOB_STARTED INFO Order 13889 (store "test-store", environment "sandbox", status "completed"): Square push job started (attempt 1).
2026-12-15 11:04:42 UTC [frontend] order=13889 PUSH_SENDING INFO Order 13889 (store "test-store", environment "sandbox", status "completed"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13889 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:42 UTC [frontend] ORDER_CREATED INFO Order 13889 sent to Square as SQ3. (square ref SQ3)
2026-12-15 11:04:42 UTC [frontend] order=13889 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:42 UTC [frontend] order=13889 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:42 UTC [frontend] order=13889 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:43 UTC [frontend] order=13890 PUSH_JOB_STARTED INFO Order 13890 (store "test-store", environment "sandbox", status "on-hold"): Square push job started (attempt 1).
2026-12-15 11:04:43 UTC [frontend] order=13890 PUSH_SENDING INFO Order 13890 (store "test-store", environment "sandbox", status "on-hold"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13890 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:43 UTC [frontend] ORDER_CREATED INFO Order 13890 sent to Square as SQ4. (square ref SQ4)
2026-12-15 11:04:43 UTC [frontend] order=13890 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:43 UTC [frontend] order=13890 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:43 UTC [frontend] order=13890 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:43 UTC [frontend] order=13891 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:43 UTC [frontend] order=13892 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:44 UTC [frontend] order=13892 PUSH_JOB_STARTED INFO Order 13892 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:44 UTC [frontend] order=13892 PUSH_SENDING INFO Order 13892 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13892 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:44 UTC [frontend] ORDER_CREATED INFO Order 13892 sent to Square as SQ5. (square ref SQ5)
2026-12-15 11:04:44 UTC [frontend] order=13892 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:44 UTC [frontend] order=13892 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:04:44 UTC [frontend] order=13892 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:04:44 UTC [frontend] order=13892 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 11:04:44 UTC [frontend] order=13892 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 11:04:44 UTC [frontend] order=13892 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:04:44 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13892 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ5)
2026-12-15 11:04:44 UTC [frontend] order=13893 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:44 UTC [frontend] order=13893 PUSH_SENDING INFO Order 13893 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13893 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:04:44 UTC [frontend] ORDER_CREATED INFO Order 13893 sent to Square as SQ6. (square ref SQ6)
2026-12-15 11:04:44 UTC [frontend] order=13799 INVOICE_QUEUED INFO Order 13799 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:45 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13887 made for order 13887. (square ref INV45)
2026-12-15 11:04:45 UTC [frontend] order=13894 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:45 UTC [frontend] order=13894 PUSH_JOB_STARTED INFO Order 13894 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:45 UTC [frontend] order=13894 PUSH_SENDING INFO Order 13894 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13894 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:45 UTC [frontend] ORDER_CREATED INFO Order 13894 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:45 UTC [frontend] order=13894 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:45 UTC [frontend] order=13894 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:45 UTC [frontend] order=13894 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:45 UTC [frontend] order=13894 INVOICE_QUEUED INFO Order 13894 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:45 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13894 made for order 13894. (square ref INV46)
2026-12-15 11:04:46 UTC [frontend] order=13895 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:46 UTC [frontend] order=13895 PUSH_JOB_STARTED INFO Order 13895 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:46 UTC [frontend] order=13895 PUSH_SENDING INFO Order 13895 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13895 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:46 UTC [frontend] ORDER_CREATED INFO Order 13895 sent to Square as SQ5. (square ref SQ5)
2026-12-15 11:04:46 UTC [frontend] order=13895 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:46 UTC [frontend] order=13895 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:46 UTC [frontend] order=13895 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:46 UTC [frontend] order=13895 INVOICE_QUEUED INFO Order 13895 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:46 UTC [frontend] order=13896 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:46 UTC [frontend] order=13896 PUSH_JOB_STARTED INFO Order 13896 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:46 UTC [frontend] order=13896 PUSH_SENDING INFO Order 13896 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13896 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:46 UTC [frontend] ORDER_CREATED INFO Order 13896 sent to Square as SQ6. (square ref SQ6)
2026-12-15 11:04:46 UTC [frontend] order=13896 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:46 UTC [frontend] order=13896 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:46 UTC [frontend] order=13896 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:46 UTC [frontend] order=13896 INVOICE_QUEUED INFO Order 13896 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:47 UTC [frontend] order=13897 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:47 UTC [frontend] order=13897 PUSH_JOB_STARTED INFO Order 13897 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:47 UTC [frontend] order=13897 PUSH_SENDING INFO Order 13897 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13897 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:47 UTC [frontend] ORDER_CREATED INFO Order 13897 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:04:47 UTC [frontend] order=13897 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:47 UTC [frontend] order=13897 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:47 UTC [frontend] order=13897 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:47 UTC [frontend] order=13897 INVOICE_QUEUED INFO Order 13897 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:47 UTC [frontend] order=13898 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:47 UTC [frontend] order=13898 PUSH_JOB_STARTED INFO Order 13898 (store "test-store-b", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:47 UTC [frontend] order=13898 PUSH_SENDING INFO Order 13898 (store "test-store-b", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-B, merchant=MERCHANT-B, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13898 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:47 UTC [frontend] ORDER_CREATED INFO Order 13898 sent to Square as SQ2. (square ref SQ2)
2026-12-15 11:04:47 UTC [frontend] order=13898 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:47 UTC [frontend] order=13898 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:47 UTC [frontend] order=13898 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:47 UTC [frontend] order=13898 INVOICE_QUEUED INFO Order 13898 (store "test-store-b", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:47 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13897 made for order 13897. (square ref INV47)
2026-12-15 11:04:47 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13898 made for order 13898. (square ref INV48)
2026-12-15 11:04:48 UTC [frontend] order=13898 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:04:48 UTC [frontend] order=13898 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:04:48 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13898. (square ref SQ2)
2026-12-15 11:04:48 UTC [frontend] order=13898 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:04:48 UTC [frontend] order=13898 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:04:48 UTC [frontend] order=13898 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:04:48 UTC [frontend] order=13899 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:48 UTC [frontend] order=13899 PUSH_JOB_STARTED INFO Order 13899 (store "test-store-b", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:48 UTC [frontend] order=13899 PUSH_SENDING INFO Order 13899 (store "test-store-b", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-B, merchant=MERCHANT-B, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13899 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:48 UTC [frontend] ORDER_CREATED INFO Order 13899 sent to Square as SQ9. (square ref SQ9)
2026-12-15 11:04:48 UTC [frontend] order=13899 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:48 UTC [frontend] order=13899 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:48 UTC [frontend] order=13899 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:48 UTC [frontend] order=13899 INVOICE_SKIPPED INFO Order 13899 (store "test-store-b", environment "sandbox", status "processing"): No Square invoice: Invoices are not switched on for this order's store.
2026-12-15 11:04:49 UTC [frontend] order=13900 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:49 UTC [frontend] order=13900 PUSH_JOB_STARTED INFO Order 13900 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:49 UTC [frontend] order=13900 PUSH_SENDING INFO Order 13900 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13900 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:49 UTC [frontend] ORDER_CREATED INFO Order 13900 sent to Square as SQ10. (square ref SQ10)
2026-12-15 11:04:49 UTC [frontend] order=13900 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:49 UTC [frontend] order=13900 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:49 UTC [frontend] order=13900 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:49 UTC [frontend] order=13900 INVOICE_QUEUED INFO Order 13900 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:49 UTC [frontend] order=13901 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:04:49 UTC [frontend] order=13901 PUSH_JOB_STARTED INFO Order 13901 (store "test-store-b", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:04:49 UTC [frontend] order=13901 PUSH_SENDING INFO Order 13901 (store "test-store-b", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-B, merchant=MERCHANT-B, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13901 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:04:49 UTC [frontend] ORDER_CREATED INFO Order 13901 sent to Square as SQ11. (square ref SQ11)
2026-12-15 11:04:49 UTC [frontend] order=13901 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:04:49 UTC [frontend] order=13901 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:04:49 UTC [frontend] order=13901 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:04:49 UTC [frontend] order=13901 INVOICE_QUEUED INFO Order 13901 (store "test-store-b", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:50 UTC [frontend] order=13799 INVOICE_QUEUED INFO Order 13799 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:50 UTC [frontend] order=13811 INVOICE_QUEUED INFO Order 13811 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:50 UTC [frontend] order=13814 INVOICE_QUEUED INFO Order 13814 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:50 UTC [frontend] order=13816 INVOICE_QUEUED INFO Order 13816 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:50 UTC [frontend] order=13817 INVOICE_QUEUED INFO Order 13817 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:50 UTC [frontend] order=13819 INVOICE_QUEUED INFO Order 13819 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:50 UTC [frontend] order=13820 INVOICE_QUEUED INFO Order 13820 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:50 UTC [frontend] order=13821 INVOICE_QUEUED INFO Order 13821 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:50 UTC [frontend] order=13825 INVOICE_QUEUED INFO Order 13825 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:50 UTC [frontend] order=13828 INVOICE_QUEUED INFO Order 13828 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:50 UTC [frontend] order=13842 INVOICE_QUEUED INFO Order 13842 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:50 UTC [frontend] order=13863 INVOICE_QUEUED INFO Order 13863 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:50 UTC [frontend] order=13864 INVOICE_QUEUED INFO Order 13864 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:50 UTC [frontend] order=13870 INVOICE_QUEUED INFO Order 13870 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:50 UTC [frontend] order=13873 INVOICE_QUEUED INFO Order 13873 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:50 UTC [frontend] order=13877 INVOICE_QUEUED INFO Order 13877 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:50 UTC [frontend] order=13895 INVOICE_QUEUED INFO Order 13895 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:50 UTC [frontend] order=13896 INVOICE_QUEUED INFO Order 13896 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:04:50 UTC [frontend] order=13900 INVOICE_QUEUED INFO Order 13900 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
--- request FRONTEND / | pid 39852 | user 0 | plugin 1.6.0 | wp 7.2 | wc 11.2.3 | php 8.3.30 ---
2026-12-15 11:05:21 UTC [frontend] order=13929 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:21 UTC [frontend] order=13929 PUSH_SENDING INFO Order 13929 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13929 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:05:21 UTC [frontend] ORDER_CREATED INFO Order 13929 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:21 UTC [frontend] order=13930 PUSH_SENDING INFO Order 13930 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13930 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:05:21 UTC [frontend] order=13930 SYNC_ERROR_DETAIL ERROR Order 13930 (store "test-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=The order is not valid.]
2026-12-15 11:05:21 UTC [frontend] SYNC_FAILED ERROR Square order sync (create) for order 13930 stopped (failed): INVALID_REQUEST_ERROR/BAD_REQUEST The order is not valid.
2026-12-15 11:05:21 UTC [frontend] order=13931 PUSH_SENDING INFO Order 13931 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13931 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:05:21 UTC [frontend] order=13931 SYNC_ERROR_DETAIL ERROR Order 13931 (store "test-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try again later.]
2026-12-15 11:05:21 UTC [frontend] SYNC_RETRY WARNING Square order sync (create) for order 13931 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Try again later.
2026-12-15 11:05:22 UTC [frontend] order=13932 PUSH_SENDING INFO Order 13932 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13932 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:05:22 UTC [frontend] order=13932 SYNC_ERROR_DETAIL ERROR Order 13932 (store "test-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=blocked. code=wqms_api_error http=401 message=Square rejected the request. square_errors=[AUTHENTICATION_ERROR/UNAUTHORIZED detail=The token is not valid.]
2026-12-15 11:05:22 UTC [frontend] SYNC_FAILED ERROR Square order sync (create) for order 13932 stopped (blocked): AUTHENTICATION_ERROR/UNAUTHORIZED The token is not valid.
2026-12-15 11:05:22 UTC [frontend] order=13933 PUSH_SENDING INFO Order 13933 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13933 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:05:22 UTC [frontend] order=13933 SYNC_ERROR_DETAIL ERROR Order 13933 (store "test-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=blocked. code=wqms_api_error http=403 message=Square rejected the request. square_errors=[AUTHORIZATION_ERROR/INSUFFICIENT_SCOPES detail=Missing ORDERS_WRITE.]
2026-12-15 11:05:22 UTC [frontend] SYNC_FAILED ERROR Square order sync (create) for order 13933 stopped (blocked): AUTHORIZATION_ERROR/INSUFFICIENT_SCOPES Missing ORDERS_WRITE.
2026-12-15 11:05:22 UTC [frontend] order=13934 CONTEXT_NO_STORE ERROR Order 13934 (store "removed-store", environment "sandbox", status "pending"): Blocked before calling Square: the store id on the order does not match any store.
2026-12-15 11:05:22 UTC [frontend] order=13934 SYNC_ERROR_DETAIL ERROR Order 13934 (store "removed-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=fail. code=wqms_sync_no_store http=n/a message=The order's pickup store no longer exists. square_errors=[]
2026-12-15 11:05:22 UTC [frontend] SYNC_FAILED ERROR Square order sync (create) for order 13934 stopped (failed): The order's pickup store no longer exists.
2026-12-15 11:05:22 UTC [frontend] order=13935 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:22 UTC [frontend] order=13935 PULL_NO_CHANGE Square shows the pickup as "RESERVED" and the order is "processing": it is already there or further on, so nothing changed.
2026-12-15 11:05:22 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13935 (version 2). (square ref SQP)
2026-12-15 11:05:23 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13935 (version 3). (square ref SQP)
2026-12-15 11:05:23 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13935 (version 4). (square ref SQP)
2026-12-15 11:05:23 UTC [frontend] order=13935 PULL_NO_CHANGE Square shows the pickup as "RESERVED" and the order is "completed": it is already there or further on, so nothing changed.
2026-12-15 11:05:23 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13935 (version 5). (square ref SQP)
2026-12-15 11:05:23 UTC [frontend] order=13935 PULL_STALE Square order version 5 is not newer than the one already applied (5): nothing to do.
2026-12-15 11:05:23 UTC [frontend] order=13936 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:23 UTC [frontend] order=13936 PULL_NO_CHANGE Square shows the pickup as "PROPOSED" and the order is "processing" (paid: yes): no status change made.
2026-12-15 11:05:23 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13936 (version 2). (square ref SQN)
2026-12-15 11:05:24 UTC [frontend] order=13937 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:24 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13937 (version 2). (square ref SQC)
2026-12-15 11:05:24 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13937 (version 3). (square ref SQC)
2026-12-15 11:05:24 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13938 (version 2). (square ref SQW)
2026-12-15 11:05:26 UTC [frontend] PAYMENT_ORDER_CREATED INFO Square order created for a catering payment of order 13953. (square ref SQ1)
2026-12-15 11:05:26 UTC [frontend] PAYMENT_ORDER_SKIPPED WARNING Square order for the catering payment of order 13955 not created; paying without it: INVALID_REQUEST_ERROR/BAD_REQUEST Not valid.
2026-12-15 11:05:26 UTC [frontend] PAYMENT_ORDER_SKIPPED WARNING Square order for the catering payment of order 13956 not created; paying without it: API_ERROR/INTERNAL_SERVER_ERROR Down.
2026-12-15 11:05:27 UTC [frontend] order=13960 PUSH_JOB_STARTED INFO Order 13960 (store "test-store", environment "sandbox", status "pending"): Square push job started (attempt 1).
2026-12-15 11:05:27 UTC [frontend] order=13960 PUSH_SENDING INFO Order 13960 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13960 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:27 UTC [frontend] order=13960 PUSH_SCHEDULE_REFUSED WARNING Order 13960 (store "test-store", environment "sandbox", status "pending"): Square refused the scheduled pickup: code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=pickup_at must be later than the preparation time.] Sending the order again without the schedule.
2026-12-15 11:05:27 UTC [frontend] ORDER_CREATED INFO Order 13960 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:27 UTC [frontend] order=13960 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:27 UTC [frontend] order=13960 MARK_PAID mark_paid: start. Order total 110.00, paid 55, remaining 55, already marked: no. Payments: deposit square 55 (completed).
2026-12-15 11:05:27 UTC [frontend] order=13960 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:27 UTC [frontend] order=13961 PUSH_JOB_STARTED INFO Order 13961 (store "test-store", environment "sandbox", status "pending"): Square push job started (attempt 1).
2026-12-15 11:05:27 UTC [frontend] order=13961 PUSH_SENDING INFO Order 13961 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13961", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:27 UTC [frontend] order=13961 SYNC_ERROR_DETAIL ERROR Order 13961 (store "test-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=The currency is not supported.]
2026-12-15 11:05:27 UTC [frontend] SYNC_FAILED ERROR Square order sync (create) for order 13961 stopped (failed): INVALID_REQUEST_ERROR/BAD_REQUEST The currency is not supported.
2026-12-15 11:05:27 UTC [frontend] order=13962 CONFIRM Confirming via "deposit": moving Pending Payment to Preparing.
2026-12-15 11:05:27 UTC [frontend] order=13962 ON_PREPARING_ENTERED The Preparing hook ran for this catering order.
2026-12-15 11:05:27 UTC [frontend] order=13962 CATERING_PREPARING INFO Order 13962 (store "test-store", environment "sandbox", status "processing"): Catering order reached Preparing (confirmed via "deposit"). Order sync on: yes. Store found: yes.
2026-12-15 11:05:27 UTC [frontend] order=13962 PUSH_INLINE INFO Order 13962 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:05:27 UTC [frontend] order=13962 PUSH_JOB_STARTED INFO Order 13962 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:27 UTC [frontend] order=13962 PUSH_SENDING INFO Order 13962 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13962 RCPT RFULL", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:27 UTC [frontend] ORDER_CREATED INFO Order 13962 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:27 UTC [frontend] ORDER_TOTAL_DIFFERS WARNING Square ticket total differs for order ***00 vs 11000).
2026-12-15 11:05:27 UTC [frontend] order=13962 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:27 UTC [frontend] order=13962 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:05:27 UTC [frontend] order=13962 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:05:27 UTC [frontend] order=13962 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=10000, tenders=0.
2026-12-15 11:05:27 UTC [frontend] order=13962 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 10000 (needs to be 0).
2026-12-15 11:05:27 UTC [frontend] order=13962 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:05:27 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13962 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ1)
2026-12-15 11:05:27 UTC [frontend] order=13962 STATUS_CHANGED Status "pending" -> "processing" (caused by WQMS_Catering_Payment::confirm).
2026-12-15 11:05:27 UTC [frontend] order=13962 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 11:05 UTC | deposit_meta="110.00" approved_at="1797332727" via="deposit" | sync_state="synced" square_order_id="SQ1" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 11:05:28 UTC [frontend] order=13962 MARK_PAID record_payment: square 110 recorded (status completed); sending the update to Square.
2026-12-15 11:05:28 UTC [frontend] order=13962 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:05:28 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13962. (square ref SQ1)
2026-12-15 11:05:28 UTC [frontend] order=13962 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:05:28 UTC [frontend] order=13962 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:05:28 UTC [frontend] order=13962 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:05:28 UTC [frontend] order=13962 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=5, total=10000, tenders=0.
2026-12-15 11:05:28 UTC [frontend] order=13962 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 10000 (needs to be 0).
2026-12-15 11:05:28 UTC [frontend] order=13962 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:05:28 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13962 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ1)
2026-12-15 11:05:28 UTC [frontend] order=13965 CONFIRM Confirming via "deposit": moving Pending Payment to Preparing.
2026-12-15 11:05:28 UTC [frontend] order=13965 ON_PREPARING_ENTERED The Preparing hook ran for this catering order.
2026-12-15 11:05:28 UTC [frontend] order=13965 CATERING_PREPARING INFO Order 13965 (store "test-store", environment "sandbox", status "processing"): Catering order reached Preparing (confirmed via "deposit"). Order sync on: yes. Store found: yes.
2026-12-15 11:05:28 UTC [frontend] order=13965 PUSH_INLINE INFO Order 13965 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:05:28 UTC [frontend] order=13965 PUSH_JOB_STARTED INFO Order 13965 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:28 UTC [frontend] order=13965 PUSH_SENDING INFO Order 13965 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13965", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:28 UTC [frontend] ORDER_CREATED INFO Order 13965 sent to Square as SQ2. (square ref SQ2)
2026-12-15 11:05:28 UTC [frontend] ORDER_TOTAL_DIFFERS WARNING Square ticket total differs for order ***00 vs 11000).
2026-12-15 11:05:28 UTC [frontend] order=13965 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:28 UTC [frontend] order=13965 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:28 UTC [frontend] order=13965 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:28 UTC [frontend] order=13965 STATUS_CHANGED Status "pending" -> "processing" (caused by WQMS_Catering_Payment::confirm).
2026-12-15 11:05:28 UTC [frontend] order=13965 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 11:05 UTC | deposit_meta="27.50" approved_at="1797332728" via="deposit" | sync_state="synced" square_order_id="SQ2" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 11:05:28 UTC [frontend] order=13965 MARK_PAID record_payment: square 27.5 recorded (status completed); sending the update to Square.
2026-12-15 11:05:28 UTC [frontend] order=13965 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:05:28 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13965. (square ref SQ2)
2026-12-15 11:05:28 UTC [frontend] order=13965 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:05:28 UTC [frontend] order=13965 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:28 UTC [frontend] order=13965 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:29 UTC [frontend] order=13964 CONFIRM Confirming via "deposit": moving Pending Payment to Preparing.
2026-12-15 11:05:29 UTC [frontend] order=13964 ON_PREPARING_ENTERED The Preparing hook ran for this catering order.
2026-12-15 11:05:29 UTC [frontend] order=13964 CATERING_PREPARING INFO Order 13964 (store "test-store", environment "sandbox", status "processing"): Catering order reached Preparing (confirmed via "deposit"). Order sync on: yes. Store found: yes.
2026-12-15 11:05:29 UTC [frontend] order=13964 PUSH_INLINE INFO Order 13964 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:05:29 UTC [frontend] order=13964 PUSH_JOB_STARTED INFO Order 13964 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:29 UTC [frontend] order=13964 PUSH_SENDING INFO Order 13964 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13964", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:29 UTC [frontend] ORDER_CREATED INFO Order 13964 sent to Square as SQ3. (square ref SQ3)
2026-12-15 11:05:29 UTC [frontend] ORDER_TOTAL_DIFFERS WARNING Square ticket total differs for order ***00 vs 11000).
2026-12-15 11:05:29 UTC [frontend] order=13964 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:29 UTC [frontend] order=13964 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:05:29 UTC [frontend] order=13964 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:05:29 UTC [frontend] order=13964 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=10000, tenders=0.
2026-12-15 11:05:29 UTC [frontend] order=13964 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 10000 (needs to be 0).
2026-12-15 11:05:29 UTC [frontend] order=13964 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:05:29 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13964 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ3)
2026-12-15 11:05:29 UTC [frontend] order=13964 STATUS_CHANGED Status "pending" -> "processing" (caused by WQMS_Catering_Payment::confirm).
2026-12-15 11:05:29 UTC [frontend] order=13964 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 11:05 UTC | deposit_meta="110.00" approved_at="1797332728" via="deposit" | sync_state="synced" square_order_id="SQ3" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 11:05:29 UTC [frontend] order=13964 MARK_PAID record_payment: square 110 recorded (status completed); sending the update to Square.
2026-12-15 11:05:29 UTC [frontend] order=13964 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:05:29 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13964. (square ref SQ3)
2026-12-15 11:05:29 UTC [frontend] order=13964 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:05:29 UTC [frontend] order=13964 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:05:29 UTC [frontend] order=13964 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:05:29 UTC [frontend] order=13964 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=5, total=10000, tenders=0.
2026-12-15 11:05:29 UTC [frontend] order=13964 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 10000 (needs to be 0).
2026-12-15 11:05:29 UTC [frontend] order=13964 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:05:29 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13964 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ3)
2026-12-15 11:05:31 UTC [frontend] order=13975 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:31 UTC [frontend] order=13974 INVOICE_SYNC_ERROR ERROR Order 13974 (store "test-store", environment "sandbox", status "pending"): Reading the Square invoice, attempt 1, decision=fail. code=wqms_api_error http=404 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/NOT_FOUND detail=Not handled by the fake Square: GET /v2/invoices/inv0-ABC]
2026-12-15 11:05:31 UTC [frontend] INVOICE_SYNC_FAILED ERROR Reading the Square invoice for order 13974 stopped: INVALID_REQUEST_ERROR/NOT_FOUND Not handled by the fake Square: GET /v2/invoices/inv0-ABC
2026-12-15 11:05:31 UTC [frontend] order=13974 INVOICE_SYNC_ERROR ERROR Order 13974 (store "test-store", environment "sandbox", status "pending"): Reading the Square invoice, attempt 1, decision=fail. code=wqms_api_error http=404 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/NOT_FOUND detail=Not handled by the fake Square: GET /v2/invoices/inv0-ABC]
2026-12-15 11:05:31 UTC [frontend] INVOICE_SYNC_FAILED ERROR Reading the Square invoice for order 13974 stopped: INVALID_REQUEST_ERROR/NOT_FOUND Not handled by the fake Square: GET /v2/invoices/inv0-ABC
2026-12-15 11:05:31 UTC [frontend] order=13976 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:31 UTC [frontend] order=13976 PUSH_JOB_STARTED INFO Order 13976 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:31 UTC [frontend] order=13976 PUSH_SENDING INFO Order 13976 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13976 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:31 UTC [frontend] ORDER_CREATED INFO Order 13976 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:31 UTC [frontend] order=13976 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:31 UTC [frontend] order=13976 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:31 UTC [frontend] order=13976 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:31 UTC [frontend] order=13976 INVOICE_QUEUED INFO Order 13976 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:31 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13976 made for order 13976. (square ref INV1)
2026-12-15 11:05:31 UTC [frontend] order=13976 INVOICE_JOB_SKIPPED INFO Order 13976 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: The order already has a Square invoice.
2026-12-15 11:05:32 UTC [frontend] order=13977 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:32 UTC [frontend] order=13977 PUSH_JOB_STARTED INFO Order 13977 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:32 UTC [frontend] order=13977 PUSH_SENDING INFO Order 13977 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13977 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:32 UTC [frontend] ORDER_CREATED INFO Order 13977 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:32 UTC [frontend] order=13977 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:32 UTC [frontend] order=13977 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:32 UTC [frontend] order=13977 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:32 UTC [frontend] order=13977 INVOICE_JOB_SKIPPED INFO Order 13977 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: Square invoices for catering are switched off.
2026-12-15 11:05:32 UTC [frontend] order=13978 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:32 UTC [frontend] order=13978 PUSH_SENDING INFO Order 13978 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13978 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:05:32 UTC [frontend] ORDER_CREATED INFO Order 13978 sent to Square as SQ2. (square ref SQ2)
2026-12-15 11:05:33 UTC [frontend] order=13979 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:33 UTC [frontend] order=13979 PUSH_JOB_STARTED INFO Order 13979 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:33 UTC [frontend] order=13979 PUSH_SENDING INFO Order 13979 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13979 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:33 UTC [frontend] ORDER_CREATED INFO Order 13979 sent to Square as SQ3. (square ref SQ3)
2026-12-15 11:05:33 UTC [frontend] order=13979 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:33 UTC [frontend] order=13979 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:05:33 UTC [frontend] order=13979 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:05:33 UTC [frontend] order=13979 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 11:05:33 UTC [frontend] order=13979 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 11:05:33 UTC [frontend] order=13979 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:05:33 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13979 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ3)
2026-12-15 11:05:33 UTC [frontend] order=13979 INVOICE_SKIPPED INFO Order 13979 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 11:05:33 UTC [frontend] order=13979 INVOICE_JOB_SKIPPED INFO Order 13979 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: Nothing is owed, so no invoice is needed.
2026-12-15 11:05:34 UTC [frontend] order=13980 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:34 UTC [frontend] order=13980 PUSH_JOB_STARTED INFO Order 13980 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:34 UTC [frontend] order=13980 PUSH_SENDING INFO Order 13980 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13980 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:34 UTC [frontend] ORDER_CREATED INFO Order 13980 sent to Square as SQ4. (square ref SQ4)
2026-12-15 11:05:34 UTC [frontend] order=13980 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:34 UTC [frontend] order=13980 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:34 UTC [frontend] order=13980 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:34 UTC [frontend] order=13980 INVOICE_SKIPPED INFO Order 13980 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Invoices are not switched on for this order's store.
2026-12-15 11:05:34 UTC [frontend] order=13980 INVOICE_JOB_SKIPPED INFO Order 13980 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: Invoices are not switched on for this order's store.
2026-12-15 11:05:34 UTC [frontend] order=13981 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:34 UTC [frontend] order=13981 PUSH_JOB_STARTED INFO Order 13981 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:34 UTC [frontend] order=13981 PUSH_SENDING INFO Order 13981 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13981 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:34 UTC [frontend] ORDER_CREATED INFO Order 13981 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:34 UTC [frontend] order=13981 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:34 UTC [frontend] order=13981 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:34 UTC [frontend] order=13981 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:34 UTC [frontend] order=13981 INVOICE_QUEUED INFO Order 13981 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:34 UTC [frontend] order=13981 INVOICE_ERROR_DETAIL ERROR Order 13981 (store "test-store", environment "sandbox", status "processing"): Invoice step "create the invoice" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=The invoice is not valid.]
2026-12-15 11:05:34 UTC [frontend] INVOICE_FAILED ERROR Square invoice (create the invoice) for order 13981 stopped (fail): INVALID_REQUEST_ERROR/BAD_REQUEST The invoice is not valid.
2026-12-15 11:05:34 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13981 made for order 13981. (square ref INV2)
2026-12-15 11:05:35 UTC [frontend] order=13982 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:35 UTC [frontend] order=13982 PUSH_JOB_STARTED INFO Order 13982 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:35 UTC [frontend] order=13982 PUSH_SENDING INFO Order 13982 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13982 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:35 UTC [frontend] ORDER_CREATED INFO Order 13982 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:35 UTC [frontend] order=13982 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:35 UTC [frontend] order=13982 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:35 UTC [frontend] order=13982 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:35 UTC [frontend] order=13982 INVOICE_QUEUED INFO Order 13982 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:35 UTC [frontend] order=13982 INVOICE_ERROR_DETAIL ERROR Order 13982 (store "test-store", environment "sandbox", status "processing"): Invoice step "create the invoice" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try again later.]
2026-12-15 11:05:35 UTC [frontend] INVOICE_RETRY WARNING Square invoice (create the invoice) for order 13982 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Try again later.
2026-12-15 11:05:35 UTC [frontend] order=13983 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:35 UTC [frontend] order=13983 PUSH_JOB_STARTED INFO Order 13983 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:35 UTC [frontend] order=13983 PUSH_SENDING INFO Order 13983 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13983 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:35 UTC [frontend] ORDER_CREATED INFO Order 13983 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:35 UTC [frontend] order=13983 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:35 UTC [frontend] order=13983 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:35 UTC [frontend] order=13983 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:35 UTC [frontend] order=13983 INVOICE_QUEUED INFO Order 13983 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:35 UTC [frontend] INVOICE_FAILED ERROR Square invoice (invoice) for order 13983 stopped (blocked): Square has not granted this store: INVOICES_READ, INVOICES_WRITE. Reconnect the store to Square and approve every permission, then try again.
2026-12-15 11:05:36 UTC [frontend] order=13984 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:36 UTC [frontend] INVOICE_FAILED ERROR Square invoice (invoice) for order 13984 stopped (blocked): the order is not in Square yet. Send it to Square first ("Sync order to Square"), then create the invoice.
2026-12-15 11:05:36 UTC [frontend] order=13985 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:36 UTC [frontend] order=13985 PUSH_JOB_STARTED INFO Order 13985 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:36 UTC [frontend] order=13985 PUSH_SENDING INFO Order 13985 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13985 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:36 UTC [frontend] ORDER_CREATED INFO Order 13985 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:36 UTC [frontend] order=13985 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:36 UTC [frontend] order=13985 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:36 UTC [frontend] order=13985 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:36 UTC [frontend] order=13985 INVOICE_QUEUED INFO Order 13985 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:36 UTC [frontend] INVOICE_FAILED ERROR Square invoice (invoice) for order 13985 stopped (blocked): the Square order is not open, or already has a payment on it, so it cannot be invoiced.
2026-12-15 11:05:37 UTC [frontend] order=13986 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:37 UTC [frontend] order=13986 PUSH_JOB_STARTED INFO Order 13986 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:37 UTC [frontend] order=13986 PUSH_SENDING INFO Order 13986 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13986 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:37 UTC [frontend] ORDER_CREATED INFO Order 13986 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:37 UTC [frontend] order=13986 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:37 UTC [frontend] order=13986 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:37 UTC [frontend] order=13986 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:37 UTC [frontend] order=13986 INVOICE_QUEUED INFO Order 13986 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:37 UTC [frontend] order=13986 INVOICE_ERROR_DETAIL ERROR Order 13986 (store "test-store", environment "sandbox", status "processing"): Invoice step "find the customer in Square" attempt 1 failed, decision=fail. code=wqms_invoice_customer http=422 message=The order has no email address, which Square needs for an invoice. square_errors=[]
2026-12-15 11:05:37 UTC [frontend] INVOICE_FAILED ERROR Square invoice (find the customer in Square) for order 13986 stopped (fail): The order has no email address, which Square needs for an invoice.
2026-12-15 11:05:37 UTC [frontend] order=13987 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:37 UTC [frontend] order=13987 PUSH_JOB_STARTED INFO Order 13987 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:37 UTC [frontend] order=13987 PUSH_SENDING INFO Order 13987 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13987 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:38 UTC [frontend] ORDER_CREATED INFO Order 13987 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:38 UTC [frontend] order=13987 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:38 UTC [frontend] order=13987 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:38 UTC [frontend] order=13987 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:38 UTC [frontend] order=13987 INVOICE_QUEUED INFO Order 13987 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:38 UTC [frontend] order=13987 INVOICE_ERROR_DETAIL ERROR Order 13987 (store "test-store", environment "sandbox", status "processing"): Invoice step "settle the pickup ticket" attempt 1 failed, decision=fail. code=wqms_invoice_total http=422 message=The Square order could not be made to total what is still owed, so no invoice was made. square_errors=[]
2026-12-15 11:05:38 UTC [frontend] INVOICE_FAILED ERROR Square invoice (settle the pickup ticket) for order 13987 stopped (fail): The Square order could not be made to total what is still owed, so no invoice was made.
2026-12-15 11:05:38 UTC [frontend] order=13988 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:38 UTC [frontend] order=13988 PUSH_JOB_STARTED INFO Order 13988 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:38 UTC [frontend] order=13988 PUSH_SENDING INFO Order 13988 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13988 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:38 UTC [frontend] ORDER_CREATED INFO Order 13988 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:38 UTC [frontend] order=13988 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:38 UTC [frontend] order=13988 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:38 UTC [frontend] order=13988 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:38 UTC [frontend] order=13988 INVOICE_QUEUED INFO Order 13988 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:38 UTC [frontend] order=13988 INVOICE_ERROR_DETAIL ERROR Order 13988 (store "test-store", environment "sandbox", status "processing"): Invoice step "publish the invoice" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Square is busy.]
2026-12-15 11:05:38 UTC [frontend] INVOICE_RETRY WARNING Square invoice (publish the invoice) for order 13988 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Square is busy.
2026-12-15 11:05:38 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13988 made for order 13988. (square ref INV3)
2026-12-15 11:05:39 UTC [frontend] order=13989 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:39 UTC [frontend] order=13989 PUSH_JOB_STARTED INFO Order 13989 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:39 UTC [frontend] order=13989 PUSH_SENDING INFO Order 13989 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13989 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:39 UTC [frontend] ORDER_CREATED INFO Order 13989 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:39 UTC [frontend] order=13989 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:39 UTC [frontend] order=13989 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:39 UTC [frontend] order=13989 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:39 UTC [frontend] order=13989 INVOICE_QUEUED INFO Order 13989 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:39 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13989 made for order 13989. (square ref INV4)
2026-12-15 11:05:40 UTC [frontend] order=13989 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 11:05:40 UTC [frontend] order=13989 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:05:41 UTC [frontend] order=13990 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:41 UTC [frontend] order=13990 PUSH_JOB_STARTED INFO Order 13990 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:41 UTC [frontend] order=13990 PUSH_SENDING INFO Order 13990 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13990 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:41 UTC [frontend] ORDER_CREATED INFO Order 13990 sent to Square as SQ5. (square ref SQ5)
2026-12-15 11:05:41 UTC [frontend] order=13990 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:41 UTC [frontend] order=13990 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 11:05:41 UTC [frontend] order=13990 MARK_PAID mark_paid: money taken in Square online 27.5; recorded at the store via cash; to record in Square: 8250 minor units.
2026-12-15 11:05:41 UTC [frontend] order=13990 MARK_PAID mark_paid: Square order SQ5 read: ok; state=OPEN, version=1, total=11000, tenders=0, discounts=0.
2026-12-15 11:05:41 UTC [frontend] order=13990 MARK_PAID mark_paid: discount try 1: asked for 2750 off, Square total is now 7975 (wanted 8250).
2026-12-15 11:05:41 UTC [frontend] order=13990 MARK_PAID mark_paid: discount try 2: asked for 2500 off, Square total is now 8250 (wanted 8250).
2026-12-15 11:05:41 UTC [frontend] order=13990 MARK_PAID mark_paid: creating a EXTERNAL payment of 8250 against Square order SQ5.
2026-12-15 11:05:41 UTC [frontend] order=13990 MARK_PAID mark_paid: Square payment answer: ok, payment EXT6, status COMPLETED
2026-12-15 11:05:41 UTC [frontend] CATERING_MARKED_PAID INFO Order 13990 marked paid in Square. (square ref SQ5)
2026-12-15 11:05:41 UTC [frontend] order=13990 MARK_PAID mark_paid: DONE, the order is marked paid in Square.
2026-12-15 11:05:41 UTC [frontend] order=13990 INVOICE_SKIPPED INFO Order 13990 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 11:05:42 UTC [frontend] order=13991 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:42 UTC [frontend] order=13991 PUSH_JOB_STARTED INFO Order 13991 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:42 UTC [frontend] order=13991 PUSH_SENDING INFO Order 13991 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13991 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:42 UTC [frontend] ORDER_CREATED INFO Order 13991 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:42 UTC [frontend] order=13991 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:42 UTC [frontend] order=13991 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:42 UTC [frontend] order=13991 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:42 UTC [frontend] order=13991 INVOICE_QUEUED INFO Order 13991 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:43 UTC [frontend] order=13992 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:43 UTC [frontend] order=13992 PUSH_SENDING INFO Order 13992 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#13992 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:05:43 UTC [frontend] ORDER_CREATED INFO Order 13992 sent to Square as SQ2. (square ref SQ2)
2026-12-15 11:05:43 UTC [frontend] order=13993 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:43 UTC [frontend] order=13993 PUSH_JOB_STARTED INFO Order 13993 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:43 UTC [frontend] order=13993 PUSH_SENDING INFO Order 13993 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13993 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:43 UTC [frontend] ORDER_CREATED INFO Order 13993 sent to Square as SQ3. (square ref SQ3)
2026-12-15 11:05:43 UTC [frontend] order=13993 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:43 UTC [frontend] order=13993 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:05:43 UTC [frontend] order=13993 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:05:43 UTC [frontend] order=13993 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 11:05:43 UTC [frontend] order=13993 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 11:05:43 UTC [frontend] order=13993 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:05:43 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 13993 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ3)
2026-12-15 11:05:43 UTC [frontend] order=13993 INVOICE_SKIPPED INFO Order 13993 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 11:05:44 UTC [frontend] order=13994 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:44 UTC [frontend] order=13994 PUSH_JOB_STARTED INFO Order 13994 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:44 UTC [frontend] order=13994 PUSH_SENDING INFO Order 13994 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13994 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:44 UTC [frontend] ORDER_CREATED INFO Order 13994 sent to Square as SQ4. (square ref SQ4)
2026-12-15 11:05:44 UTC [frontend] order=13994 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:44 UTC [frontend] order=13994 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:44 UTC [frontend] order=13994 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:44 UTC [frontend] order=13995 INVOICE_QUEUED INFO Order 13995 (store "test-store", environment "sandbox", status "pending"): Square invoice queued.
2026-12-15 11:05:45 UTC [frontend] order=13999 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:45 UTC [frontend] order=13999 PUSH_JOB_STARTED INFO Order 13999 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:45 UTC [frontend] order=13999 PUSH_SENDING INFO Order 13999 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #13999 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:45 UTC [frontend] ORDER_CREATED INFO Order 13999 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:45 UTC [frontend] order=13999 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:45 UTC [frontend] order=13999 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:45 UTC [frontend] order=13999 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:45 UTC [frontend] order=13999 INVOICE_QUEUED INFO Order 13999 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:45 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-13999 made for order 13999. (square ref INV5)
2026-12-15 11:05:45 UTC [frontend] order=13999 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:05:45 UTC [frontend] order=13999 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:05:45 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 13999. (square ref SQ1)
2026-12-15 11:05:45 UTC [frontend] order=13999 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:05:45 UTC [frontend] order=13999 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:05:45 UTC [frontend] order=13999 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:05:45 UTC [frontend] order=14000 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:45 UTC [frontend] order=14000 PUSH_JOB_STARTED INFO Order 14000 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:45 UTC [frontend] order=14000 PUSH_SENDING INFO Order 14000 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14000 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:45 UTC [frontend] ORDER_CREATED INFO Order 14000 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:45 UTC [frontend] order=14000 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:45 UTC [frontend] order=14000 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:45 UTC [frontend] order=14000 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:45 UTC [frontend] order=14000 INVOICE_QUEUED INFO Order 14000 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:46 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14000 made for order 14000. (square ref INV6)
2026-12-15 11:05:46 UTC [frontend] order=14000 MARK_PAID record_payment: cash 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:05:46 UTC [frontend] order=14000 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:05:46 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14000. (square ref SQ1)
2026-12-15 11:05:46 UTC [frontend] order=14000 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:05:46 UTC [frontend] order=14000 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 11:05:46 UTC [frontend] order=14000 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:05:46 UTC [frontend] order=14001 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:46 UTC [frontend] order=14001 PUSH_JOB_STARTED INFO Order 14001 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:46 UTC [frontend] order=14001 PUSH_SENDING INFO Order 14001 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14001 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:46 UTC [frontend] ORDER_CREATED INFO Order 14001 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:46 UTC [frontend] order=14001 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:46 UTC [frontend] order=14001 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:46 UTC [frontend] order=14001 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:46 UTC [frontend] order=14001 INVOICE_QUEUED INFO Order 14001 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:46 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14001 made for order 14001. (square ref INV7)
2026-12-15 11:05:46 UTC [frontend] order=14001 MARK_PAID record_payment: card 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:05:46 UTC [frontend] order=14001 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:05:46 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14001. (square ref SQ1)
2026-12-15 11:05:46 UTC [frontend] order=14001 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:05:46 UTC [frontend] order=14001 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance card 82.5 (completed).
2026-12-15 11:05:46 UTC [frontend] order=14001 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:05:47 UTC [frontend] order=14002 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:47 UTC [frontend] order=14002 PUSH_JOB_STARTED INFO Order 14002 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:47 UTC [frontend] order=14002 PUSH_SENDING INFO Order 14002 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14002 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:47 UTC [frontend] ORDER_CREATED INFO Order 14002 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:47 UTC [frontend] order=14002 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:47 UTC [frontend] order=14002 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:47 UTC [frontend] order=14002 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:47 UTC [frontend] order=14002 INVOICE_QUEUED INFO Order 14002 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:47 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14002 made for order 14002. (square ref INV8)
2026-12-15 11:05:47 UTC [frontend] order=14002 MARK_PAID record_payment: other 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:05:47 UTC [frontend] order=14002 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:05:47 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14002. (square ref SQ1)
2026-12-15 11:05:47 UTC [frontend] order=14002 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:05:47 UTC [frontend] order=14002 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance other 82.5 (completed).
2026-12-15 11:05:47 UTC [frontend] order=14002 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:05:47 UTC [frontend] order=14003 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:48 UTC [frontend] order=14003 PUSH_JOB_STARTED INFO Order 14003 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:48 UTC [frontend] order=14003 PUSH_SENDING INFO Order 14003 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14003 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:48 UTC [frontend] ORDER_CREATED INFO Order 14003 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:48 UTC [frontend] order=14003 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:48 UTC [frontend] order=14003 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:48 UTC [frontend] order=14003 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:48 UTC [frontend] order=14003 INVOICE_QUEUED INFO Order 14003 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:48 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14003 made for order 14003. (square ref INV9)
2026-12-15 11:05:48 UTC [frontend] order=14003 MARK_PAID record_payment: other 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:05:48 UTC [frontend] order=14003 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:05:48 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14003. (square ref SQ1)
2026-12-15 11:05:48 UTC [frontend] order=14003 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:05:48 UTC [frontend] order=14003 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance other 82.5 (completed).
2026-12-15 11:05:48 UTC [frontend] order=14003 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:05:48 UTC [frontend] order=14004 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:48 UTC [frontend] order=14004 PUSH_JOB_STARTED INFO Order 14004 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:48 UTC [frontend] order=14004 PUSH_SENDING INFO Order 14004 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14004 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:48 UTC [frontend] ORDER_CREATED INFO Order 14004 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:48 UTC [frontend] order=14004 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:48 UTC [frontend] order=14004 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:48 UTC [frontend] order=14004 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:48 UTC [frontend] order=14004 INVOICE_QUEUED INFO Order 14004 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:48 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14004 made for order 14004. (square ref INV10)
2026-12-15 11:05:48 UTC [frontend] order=14004 MARK_PAID record_payment: other 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:05:49 UTC [frontend] order=14004 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:05:49 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14004. (square ref SQ1)
2026-12-15 11:05:49 UTC [frontend] order=14004 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:05:49 UTC [frontend] order=14004 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance other 82.5 (completed).
2026-12-15 11:05:49 UTC [frontend] order=14004 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:05:49 UTC [frontend] order=14005 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:49 UTC [frontend] order=14005 PUSH_JOB_STARTED INFO Order 14005 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:49 UTC [frontend] order=14005 PUSH_SENDING INFO Order 14005 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14005 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:49 UTC [frontend] ORDER_CREATED INFO Order 14005 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:49 UTC [frontend] order=14005 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:49 UTC [frontend] order=14005 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:49 UTC [frontend] order=14005 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:49 UTC [frontend] order=14005 INVOICE_QUEUED INFO Order 14005 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:49 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14005 made for order 14005. (square ref INV11)
2026-12-15 11:05:49 UTC [frontend] order=14005 MARK_PAID record_payment: other 40 recorded (status completed); sending the update to Square.
2026-12-15 11:05:49 UTC [frontend] order=14005 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:05:49 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14005. (square ref SQ1)
2026-12-15 11:05:49 UTC [frontend] order=14005 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:05:49 UTC [frontend] order=14005 MARK_PAID mark_paid: start. Order total 110.00, paid 67.5, remaining 42.5, already marked: no. Payments: deposit square 27.5 (completed); balance other 40 (completed).
2026-12-15 11:05:49 UTC [frontend] order=14005 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:05:49 UTC [frontend] order=14005 MARK_PAID record_payment: other 42.5 recorded (status completed); sending the update to Square.
2026-12-15 11:05:49 UTC [frontend] order=14005 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:05:49 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14005. (square ref SQ1)
2026-12-15 11:05:49 UTC [frontend] order=14005 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:05:49 UTC [frontend] order=14005 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance other 40 (completed); balance other 42.5 (completed).
2026-12-15 11:05:49 UTC [frontend] order=14005 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:05:50 UTC [frontend] order=14006 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:50 UTC [frontend] order=14006 PUSH_JOB_STARTED INFO Order 14006 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:50 UTC [frontend] order=14006 PUSH_SENDING INFO Order 14006 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14006 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:50 UTC [frontend] ORDER_CREATED INFO Order 14006 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:50 UTC [frontend] order=14006 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:50 UTC [frontend] order=14006 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:50 UTC [frontend] order=14006 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:50 UTC [frontend] order=14006 INVOICE_QUEUED INFO Order 14006 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:50 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14006 made for order 14006. (square ref INV12)
2026-12-15 11:05:50 UTC [frontend] order=14007 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:50 UTC [frontend] order=14007 PUSH_JOB_STARTED INFO Order 14007 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:50 UTC [frontend] order=14007 PUSH_SENDING INFO Order 14007 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14007 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:50 UTC [frontend] ORDER_CREATED INFO Order 14007 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:50 UTC [frontend] order=14007 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:51 UTC [frontend] order=14007 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:51 UTC [frontend] order=14007 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:51 UTC [frontend] order=14007 INVOICE_QUEUED INFO Order 14007 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:51 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14007 made for order 14007. (square ref INV13)
2026-12-15 11:05:51 UTC [frontend] order=14007 INVOICE_SYNC_ERROR ERROR Order 14007 (store "test-store", environment "sandbox", status "processing"): Reading the Square invoice, attempt 1, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try later.]
2026-12-15 11:05:51 UTC [frontend] order=14007 INVOICE_SYNC_ERROR ERROR Order 14007 (store "test-store", environment "sandbox", status "processing"): Reading the Square invoice, attempt 1, decision=fail. code=wqms_api_error http=404 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/NOT_FOUND detail=No such invoice.]
2026-12-15 11:05:51 UTC [frontend] INVOICE_SYNC_FAILED ERROR Reading the Square invoice for order 14007 stopped: INVALID_REQUEST_ERROR/NOT_FOUND No such invoice.
2026-12-15 11:05:51 UTC [frontend] order=14008 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:51 UTC [frontend] order=14008 PUSH_JOB_STARTED INFO Order 14008 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:51 UTC [frontend] order=14008 PUSH_SENDING INFO Order 14008 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14008 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:51 UTC [frontend] ORDER_CREATED INFO Order 14008 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:51 UTC [frontend] order=14008 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:51 UTC [frontend] order=14008 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:51 UTC [frontend] order=14008 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:52 UTC [frontend] order=14009 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:52 UTC [frontend] order=14009 PUSH_JOB_STARTED INFO Order 14009 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:52 UTC [frontend] order=14009 PUSH_SENDING INFO Order 14009 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14009 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:52 UTC [frontend] ORDER_CREATED INFO Order 14009 sent to Square as SQ2. (square ref SQ2)
2026-12-15 11:05:52 UTC [frontend] order=14009 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:52 UTC [frontend] order=14009 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:52 UTC [frontend] order=14009 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:52 UTC [frontend] order=14009 INVOICE_QUEUED INFO Order 14009 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:52 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14009 made for order 14009. (square ref INV14)
2026-12-15 11:05:52 UTC [frontend] order=14009 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:05:52 UTC [frontend] order=14009 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:05:52 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14009. (square ref SQ2)
2026-12-15 11:05:52 UTC [frontend] order=14009 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:05:52 UTC [frontend] order=14009 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:05:52 UTC [frontend] order=14009 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:05:52 UTC [frontend] order=14011 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:52 UTC [frontend] order=14011 PUSH_JOB_STARTED INFO Order 14011 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:52 UTC [frontend] order=14011 PUSH_SENDING INFO Order 14011 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14011 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:53 UTC [frontend] ORDER_CREATED INFO Order 14011 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:53 UTC [frontend] order=14011 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:53 UTC [frontend] order=14011 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:53 UTC [frontend] order=14011 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:53 UTC [frontend] order=14011 INVOICE_QUEUED INFO Order 14011 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:53 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14011 made for order 14011. (square ref INV15)
2026-12-15 11:05:53 UTC [frontend] order=14011 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:05:53 UTC [frontend] order=14011 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:05:53 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14011. (square ref SQ1)
2026-12-15 11:05:53 UTC [frontend] order=14011 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:05:53 UTC [frontend] order=14011 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:05:53 UTC [frontend] order=14011 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:05:53 UTC [frontend] order=14013 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:53 UTC [frontend] order=14013 PUSH_JOB_STARTED INFO Order 14013 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:53 UTC [frontend] order=14013 PUSH_SENDING INFO Order 14013 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14013 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:53 UTC [frontend] ORDER_CREATED INFO Order 14013 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:53 UTC [frontend] order=14013 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:53 UTC [frontend] order=14013 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:53 UTC [frontend] order=14013 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:53 UTC [frontend] order=14013 INVOICE_QUEUED INFO Order 14013 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:54 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14013 made for order 14013. (square ref INV16)
2026-12-15 11:05:54 UTC [frontend] order=14014 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:54 UTC [frontend] order=14014 PUSH_JOB_STARTED INFO Order 14014 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:54 UTC [frontend] order=14014 PUSH_SENDING INFO Order 14014 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14014 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:54 UTC [frontend] ORDER_CREATED INFO Order 14014 sent to Square as SQ5. (square ref SQ5)
2026-12-15 11:05:54 UTC [frontend] order=14014 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:54 UTC [frontend] order=14014 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:54 UTC [frontend] order=14014 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:54 UTC [frontend] order=14014 INVOICE_QUEUED INFO Order 14014 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:54 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14014 made for order 14014. (square ref INV17)
2026-12-15 11:05:54 UTC [frontend] order=14014 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:05:54 UTC [frontend] order=14014 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:05:54 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14014. (square ref SQ5)
2026-12-15 11:05:54 UTC [frontend] order=14014 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:05:54 UTC [frontend] order=14014 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:05:54 UTC [frontend] order=14014 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:05:55 UTC [frontend] order=14015 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:55 UTC [frontend] order=14015 PUSH_JOB_STARTED INFO Order 14015 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:55 UTC [frontend] order=14015 PUSH_SENDING INFO Order 14015 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14015 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:55 UTC [frontend] ORDER_CREATED INFO Order 14015 sent to Square as SQ9. (square ref SQ9)
2026-12-15 11:05:55 UTC [frontend] order=14015 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:55 UTC [frontend] order=14015 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:05:55 UTC [frontend] order=14015 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:05:55 UTC [frontend] order=14015 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 11:05:55 UTC [frontend] order=14015 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 11:05:55 UTC [frontend] order=14015 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:05:55 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 14015 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ9)
2026-12-15 11:05:55 UTC [frontend] order=14015 INVOICE_SKIPPED INFO Order 14015 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 11:05:55 UTC [frontend] order=14016 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:55 UTC [frontend] order=14016 PUSH_JOB_STARTED INFO Order 14016 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:55 UTC [frontend] order=14016 PUSH_SENDING INFO Order 14016 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14016 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:55 UTC [frontend] ORDER_CREATED INFO Order 14016 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:55 UTC [frontend] order=14016 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:55 UTC [frontend] order=14016 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:55 UTC [frontend] order=14016 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:55 UTC [frontend] order=14016 INVOICE_QUEUED INFO Order 14016 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:55 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14016 made for order 14016. (square ref INV18)
2026-12-15 11:05:56 UTC [frontend] order=14017 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:56 UTC [frontend] order=14017 PUSH_JOB_STARTED INFO Order 14017 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:56 UTC [frontend] order=14017 PUSH_SENDING INFO Order 14017 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14017 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:56 UTC [frontend] ORDER_CREATED INFO Order 14017 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:56 UTC [frontend] order=14017 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:56 UTC [frontend] order=14017 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:56 UTC [frontend] order=14017 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:56 UTC [frontend] order=14017 INVOICE_QUEUED INFO Order 14017 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:56 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14017 made for order 14017. (square ref INV19)
2026-12-15 11:05:56 UTC [frontend] order=14017 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:05:56 UTC [frontend] INVOICE_CANCELLED INFO Square invoice WC-14017 cancelled for order 14017. (square ref INV19)
2026-12-15 11:05:56 UTC [frontend] order=14018 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:56 UTC [frontend] order=14018 PUSH_JOB_STARTED INFO Order 14018 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:56 UTC [frontend] order=14018 PUSH_SENDING INFO Order 14018 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14018 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:57 UTC [frontend] ORDER_CREATED INFO Order 14018 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:57 UTC [frontend] order=14018 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:57 UTC [frontend] order=14018 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:57 UTC [frontend] order=14018 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:57 UTC [frontend] order=14018 INVOICE_QUEUED INFO Order 14018 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:57 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14018 made for order 14018. (square ref INV20)
2026-12-15 11:05:57 UTC [frontend] order=14018 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:05:57 UTC [frontend] order=14019 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:57 UTC [frontend] order=14019 PUSH_JOB_STARTED INFO Order 14019 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:57 UTC [frontend] order=14019 PUSH_SENDING INFO Order 14019 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14019 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:57 UTC [frontend] ORDER_CREATED INFO Order 14019 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:57 UTC [frontend] order=14019 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:57 UTC [frontend] order=14019 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:05:57 UTC [frontend] order=14019 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:05:57 UTC [frontend] order=14019 INVOICE_QUEUED INFO Order 14019 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:05:57 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14019 made for order 14019. (square ref INV21)
2026-12-15 11:05:58 UTC [frontend] order=14019 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:05:58 UTC [frontend] order=14019 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:05:58 UTC [frontend] order=14019 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:05:58 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14019. (square ref SQ1)
2026-12-15 11:05:58 UTC [frontend] order=14019 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:05:58 UTC [frontend] order=14019 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:05:58 UTC [frontend] order=14019 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:05:58 UTC [frontend] order=14020 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:59 UTC [frontend] order=14021 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:05:59 UTC [frontend] order=14021 PUSH_JOB_STARTED INFO Order 14021 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:05:59 UTC [frontend] order=14021 PUSH_SENDING INFO Order 14021 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14021 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 11:05:59 UTC [frontend] ORDER_CREATED INFO Order 14021 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:05:59 UTC [frontend] order=14021 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:05:59 UTC [frontend] order=14021 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:05:59 UTC [frontend] order=14021 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:05:59 UTC [frontend] order=14021 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 11:05:59 UTC [frontend] order=14021 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 11:05:59 UTC [frontend] order=14021 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:05:59 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 14021 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ1)
2026-12-15 11:05:59 UTC [frontend] order=14021 INVOICE_SKIPPED INFO Order 14021 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 11:05:59 UTC [frontend] order=14021 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:06:00 UTC [frontend] order=14022 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:00 UTC [frontend] order=14022 PUSH_JOB_STARTED INFO Order 14022 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:00 UTC [frontend] order=14022 PUSH_SENDING INFO Order 14022 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14022 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:00 UTC [frontend] ORDER_CREATED INFO Order 14022 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:00 UTC [frontend] order=14022 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:00 UTC [frontend] order=14022 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:00 UTC [frontend] order=14022 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:00 UTC [frontend] order=14022 INVOICE_QUEUED INFO Order 14022 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:00 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14022 made for order 14022. (square ref INV22)
2026-12-15 11:06:01 UTC [frontend] order=14022 INVOICE_QUEUED INFO Order 14022 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:01 UTC [frontend] WEBHOOK_RECEIVED INFO Order event received for order 13993; reading it from Square. (square ref SQ3)
2026-12-15 11:06:01 UTC [frontend] order=13993 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WQMS_Order_Sync::apply_cancellation).
2026-12-15 11:06:01 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 13993 (version 4). (square ref SQ3)
2026-12-15 11:06:01 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14022-2 made for order 14022. (square ref INV23)
2026-12-15 11:06:01 UTC [frontend] order=14022 MARK_PAID record_payment: square 137.5 recorded (status completed); sending the update to Square.
2026-12-15 11:06:01 UTC [frontend] order=14022 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:06:01 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14022. (square ref SQ1)
2026-12-15 11:06:01 UTC [frontend] order=14022 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:06:01 UTC [frontend] order=14022 MARK_PAID mark_paid: start. Order total 165.00, paid 165, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 137.5 (completed).
2026-12-15 11:06:01 UTC [frontend] order=14022 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:06:02 UTC [frontend] order=14023 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:02 UTC [frontend] order=14023 PUSH_JOB_STARTED INFO Order 14023 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:02 UTC [frontend] order=14023 PUSH_SENDING INFO Order 14023 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14023 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:02 UTC [frontend] ORDER_CREATED INFO Order 14023 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:02 UTC [frontend] order=14023 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:02 UTC [frontend] order=14023 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:02 UTC [frontend] order=14023 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:02 UTC [frontend] order=14023 INVOICE_QUEUED INFO Order 14023 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:02 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14023 made for order 14023. (square ref INV24)
2026-12-15 11:06:03 UTC [frontend] order=14023 MARK_PAID record_payment: other 40 recorded (status completed); sending the update to Square.
2026-12-15 11:06:03 UTC [frontend] order=14023 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:06:03 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14023. (square ref SQ1)
2026-12-15 11:06:03 UTC [frontend] order=14023 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:06:03 UTC [frontend] order=14023 MARK_PAID mark_paid: start. Order total 165.00, paid 67.5, remaining 97.5, already marked: no. Payments: deposit square 27.5 (completed); balance other 40 (completed).
2026-12-15 11:06:03 UTC [frontend] order=14023 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:06:03 UTC [frontend] order=14024 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:03 UTC [frontend] order=14024 PUSH_JOB_STARTED INFO Order 14024 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:03 UTC [frontend] order=14024 PUSH_SENDING INFO Order 14024 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14024 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:03 UTC [frontend] ORDER_CREATED INFO Order 14024 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:03 UTC [frontend] order=14024 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:03 UTC [frontend] order=14024 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:03 UTC [frontend] order=14024 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:03 UTC [frontend] order=14024 INVOICE_QUEUED INFO Order 14024 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:03 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14024 made for order 14024. (square ref INV25)
2026-12-15 11:06:04 UTC [frontend] order=14025 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:04 UTC [frontend] order=14025 PUSH_JOB_STARTED INFO Order 14025 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:04 UTC [frontend] order=14025 PUSH_SENDING INFO Order 14025 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14025 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:04 UTC [frontend] ORDER_CREATED INFO Order 14025 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:04 UTC [frontend] order=14025 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:04 UTC [frontend] order=14025 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:04 UTC [frontend] order=14025 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:04 UTC [frontend] order=14025 INVOICE_QUEUED INFO Order 14025 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:04 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14025 made for order 14025. (square ref INV26)
2026-12-15 11:06:04 UTC [frontend] order=14026 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:04 UTC [frontend] order=14026 PUSH_JOB_STARTED INFO Order 14026 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:04 UTC [frontend] order=14026 PUSH_SENDING INFO Order 14026 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14026 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:04 UTC [frontend] ORDER_CREATED INFO Order 14026 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:04 UTC [frontend] order=14026 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:04 UTC [frontend] order=14026 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:04 UTC [frontend] order=14026 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:04 UTC [frontend] order=14026 INVOICE_QUEUED INFO Order 14026 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:05 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14026 made for order 14026. (square ref INV27)
2026-12-15 11:06:05 UTC [frontend] INVOICE_CANCELLED INFO Square invoice WC-14026 cancelled for order 14026. (square ref INV27)
2026-12-15 11:06:05 UTC [frontend] order=14027 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:05 UTC [frontend] order=14027 PUSH_JOB_STARTED INFO Order 14027 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:05 UTC [frontend] order=14027 PUSH_SENDING INFO Order 14027 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14027 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:05 UTC [frontend] ORDER_CREATED INFO Order 14027 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:05 UTC [frontend] order=14027 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:05 UTC [frontend] order=14027 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:05 UTC [frontend] order=14027 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:05 UTC [frontend] order=14027 INVOICE_QUEUED INFO Order 14027 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:05 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14027 made for order 14027. (square ref INV28)
2026-12-15 11:06:06 UTC [frontend] order=14027 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:06:06 UTC [frontend] order=14027 INVOICE_LIFECYCLE_ERROR ERROR Order 14027 (store "test-store", environment "sandbox", status "cancelled"): Could not cancel the invoice, attempt 1, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try later.]
2026-12-15 11:06:06 UTC [frontend] INVOICE_CANCELLED INFO Square invoice WC-14027 cancelled for order 14027. (square ref INV28)
2026-12-15 11:06:06 UTC [frontend] order=14028 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:06 UTC [frontend] order=14028 PUSH_JOB_STARTED INFO Order 14028 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:06 UTC [frontend] order=14028 PUSH_SENDING INFO Order 14028 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14028 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:06 UTC [frontend] ORDER_CREATED INFO Order 14028 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:06 UTC [frontend] order=14028 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:06 UTC [frontend] order=14028 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:06 UTC [frontend] order=14028 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:06 UTC [frontend] order=14028 INVOICE_QUEUED INFO Order 14028 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:06 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14028 made for order 14028. (square ref INV29)
2026-12-15 11:06:07 UTC [frontend] order=14028 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:06:07 UTC [frontend] order=14028 INVOICE_LIFECYCLE_ERROR ERROR Order 14028 (store "test-store", environment "sandbox", status "cancelled"): Could not cancel the invoice, attempt 1, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=Not allowed.]
2026-12-15 11:06:07 UTC [frontend] order=14028 INVOICE_LIFECYCLE_ERROR ERROR Order 14028 (store "test-store", environment "sandbox", status "cancelled"): Could not cancel the invoice, attempt 1, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=Not allowed.]
2026-12-15 11:06:07 UTC [frontend] order=14029 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:07 UTC [frontend] order=14029 PUSH_JOB_STARTED INFO Order 14029 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:07 UTC [frontend] order=14029 PUSH_SENDING INFO Order 14029 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14029 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:08 UTC [frontend] ORDER_CREATED INFO Order 14029 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:08 UTC [frontend] order=14029 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:08 UTC [frontend] order=14029 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:08 UTC [frontend] order=14029 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:08 UTC [frontend] order=14029 INVOICE_QUEUED INFO Order 14029 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:08 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14029 made for order 14029. (square ref INV30)
2026-12-15 11:06:08 UTC [frontend] order=14029 INVOICE_QUEUED INFO Order 14029 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:09 UTC [frontend] order=14030 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:09 UTC [frontend] order=14030 PUSH_JOB_STARTED INFO Order 14030 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:10 UTC [frontend] order=14030 PUSH_SENDING INFO Order 14030 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14030 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:10 UTC [frontend] ORDER_CREATED INFO Order 14030 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:10 UTC [frontend] order=14030 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:10 UTC [frontend] order=14030 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:10 UTC [frontend] order=14030 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:10 UTC [frontend] order=14030 INVOICE_QUEUED INFO Order 14030 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:10 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14030 made for order 14030. (square ref INV31)
2026-12-15 11:06:10 UTC [frontend] order=14030 INVOICE_QUEUED INFO Order 14030 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:11 UTC [frontend] order=14031 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:11 UTC [frontend] order=14031 PUSH_JOB_STARTED INFO Order 14031 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:11 UTC [frontend] order=14031 PUSH_SENDING INFO Order 14031 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14031 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:11 UTC [frontend] ORDER_CREATED INFO Order 14031 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:11 UTC [frontend] order=14031 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:11 UTC [frontend] order=14031 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:11 UTC [frontend] order=14031 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:11 UTC [frontend] order=14031 INVOICE_QUEUED INFO Order 14031 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:11 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14031 made for order 14031. (square ref INV32)
2026-12-15 11:06:11 UTC [frontend] order=14031 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:06:11 UTC [frontend] INVOICE_CANCELLED INFO Square invoice WC-14031 cancelled for order 14031. (square ref INV32)
2026-12-15 11:06:12 UTC [frontend] order=14031 STATUS_CHANGED Status "cancelled" -> "processing" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:06:12 UTC [frontend] order=14031 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 11:06 UTC | deposit_meta="27.50" approved_at="1797332771" via="" | sync_state="synced" square_order_id="SQ1" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 11:06:12 UTC [frontend] order=14031 CATERING_UNCOVERED_TRANSITION WARNING Order 14031 (store "test-store", environment "sandbox", status "processing"): Moved from "cancelled" to Preparing. Only Pending Payment or On Hold trigger the Square push, so this order was NOT sent to Square. Use "Send to Square".
2026-12-15 11:06:12 UTC [frontend] order=14031 INVOICE_QUEUED INFO Order 14031 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:12 UTC [frontend] order=14031 PUSH_JOB_STARTED INFO Order 14031 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:12 UTC [frontend] order=14031 PUSH_JOB_SKIPPED WARNING Order 14031 (store "test-store", environment "sandbox", status "processing"): Square push job did nothing: order sync on=yes, order found=yes, syncable=yes, already in Square=yes.
2026-12-15 11:06:12 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14031-2 made for order 14031. (square ref INV33)
2026-12-15 11:06:13 UTC [frontend] order=14034 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:13 UTC [frontend] order=14034 PUSH_INLINE INFO Order 14034 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:06:13 UTC [frontend] order=14034 PUSH_JOB_STARTED INFO Order 14034 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:13 UTC [frontend] order=14034 PUSH_SENDING INFO Order 14034 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14034 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:13 UTC [frontend] ORDER_CREATED INFO Order 14034 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:13 UTC [frontend] order=14034 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:13 UTC [frontend] order=14034 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:13 UTC [frontend] order=14034 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:13 UTC [frontend] order=14034 INVOICE_QUEUED INFO Order 14034 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:13 UTC [frontend] order=14034 INVOICE_INLINE INFO Order 14034 (store "test-store", environment "sandbox", status "processing"): Making the Square invoice now, in the same request.
2026-12-15 11:06:13 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14034 made for order 14034. (square ref INV34)
2026-12-15 11:06:13 UTC [frontend] order=14034 INVOICE_JOB_SKIPPED INFO Order 14034 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: The order already has a Square invoice.
2026-12-15 11:06:14 UTC [frontend] order=14035 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:14 UTC [frontend] order=14035 PUSH_INLINE INFO Order 14035 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:06:14 UTC [frontend] order=14035 PUSH_JOB_STARTED INFO Order 14035 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:14 UTC [frontend] order=14035 PUSH_SENDING INFO Order 14035 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14035 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:14 UTC [frontend] ORDER_CREATED INFO Order 14035 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:14 UTC [frontend] order=14035 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:14 UTC [frontend] order=14035 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:06:14 UTC [frontend] order=14035 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:06:14 UTC [frontend] order=14035 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 11:06:14 UTC [frontend] order=14035 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 11:06:14 UTC [frontend] order=14035 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:06:14 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 14035 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ1)
2026-12-15 11:06:14 UTC [frontend] order=14035 INVOICE_SKIPPED INFO Order 14035 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 11:06:15 UTC [frontend] order=14036 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:15 UTC [frontend] order=14036 PUSH_INLINE INFO Order 14036 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:06:15 UTC [frontend] order=14036 PUSH_JOB_STARTED INFO Order 14036 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:15 UTC [frontend] order=14036 PUSH_SENDING INFO Order 14036 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14036 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:15 UTC [frontend] ORDER_CREATED INFO Order 14036 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:15 UTC [frontend] order=14036 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:15 UTC [frontend] order=14036 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:15 UTC [frontend] order=14036 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:16 UTC [frontend] order=14037 CONFIRM Confirming via "deposit": moving Pending Payment to Preparing.
2026-12-15 11:06:16 UTC [frontend] order=14037 ON_PREPARING_ENTERED The Preparing hook ran for this catering order.
2026-12-15 11:06:16 UTC [frontend] order=14037 CATERING_PREPARING INFO Order 14037 (store "test-store", environment "sandbox", status "processing"): Catering order reached Preparing (confirmed via "deposit"). Order sync on: yes. Store found: yes.
2026-12-15 11:06:16 UTC [frontend] order=14037 PUSH_INLINE INFO Order 14037 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:06:16 UTC [frontend] order=14037 PUSH_JOB_STARTED INFO Order 14037 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:16 UTC [frontend] order=14037 PUSH_SENDING INFO Order 14037 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14037 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:16 UTC [frontend] ORDER_CREATED INFO Order 14037 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:16 UTC [frontend] order=14037 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:16 UTC [frontend] order=14037 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:16 UTC [frontend] order=14037 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:16 UTC [frontend] order=14037 INVOICE_QUEUED INFO Order 14037 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:16 UTC [frontend] order=14037 INVOICE_INLINE INFO Order 14037 (store "test-store", environment "sandbox", status "processing"): Making the Square invoice now, in the same request.
2026-12-15 11:06:16 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14037 made for order 14037. (square ref INV35)
2026-12-15 11:06:16 UTC [frontend] order=14037 STATUS_CHANGED Status "pending" -> "processing" (caused by WQMS_Catering_Payment::confirm).
2026-12-15 11:06:16 UTC [frontend] order=14037 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 11:06 UTC | deposit_meta="27.50" approved_at="1797332775" via="deposit" | sync_state="synced" square_order_id="SQ1" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 11:06:16 UTC [frontend] order=14037 PULL_NO_CHANGE Square shows the pickup as "RESERVED" and the order is "processing": it is already there or further on, so nothing changed.
2026-12-15 11:06:16 UTC [frontend] order=14037 STATUS_CHANGED Status "processing" -> "prepared" (caused by WQMS_Order_Sync::apply_active_state).
2026-12-15 11:06:17 UTC [frontend] order=14037 MARK_PAID record_payment: cash 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:06:17 UTC [frontend] order=14037 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:06:17 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14037. (square ref SQ1)
2026-12-15 11:06:17 UTC [frontend] order=14037 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:06:17 UTC [frontend] order=14037 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 11:06:17 UTC [frontend] order=14037 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:06:17 UTC [frontend] order=14037 STATUS_CHANGED Status "prepared" -> "completed" (caused by WQMS_Order_Sync::apply_active_state).
2026-12-15 11:06:17 UTC [frontend] order=14038 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:17 UTC [frontend] order=14038 PUSH_JOB_STARTED INFO Order 14038 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:17 UTC [frontend] order=14038 PUSH_SENDING INFO Order 14038 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14038 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:17 UTC [frontend] ORDER_CREATED INFO Order 14038 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:17 UTC [frontend] order=14038 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:17 UTC [frontend] order=14038 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:17 UTC [frontend] order=14038 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:17 UTC [frontend] order=14038 INVOICE_QUEUED INFO Order 14038 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:17 UTC [frontend] order=14038 INVOICE_CUSTOMER_NO_PHONE INFO Order 14038 (store "test-store", environment "sandbox", status "processing"): Square did not accept the phone number on the order, so the Square customer is made without it (the invoice goes by email).
2026-12-15 11:06:17 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14038 made for order 14038. (square ref INV36)
2026-12-15 11:06:18 UTC [frontend] order=14039 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:18 UTC [frontend] order=14039 PUSH_JOB_STARTED INFO Order 14039 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:18 UTC [frontend] order=14039 PUSH_SENDING INFO Order 14039 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14039 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:18 UTC [frontend] ORDER_CREATED INFO Order 14039 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:18 UTC [frontend] order=14039 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:18 UTC [frontend] order=14039 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:18 UTC [frontend] order=14039 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:18 UTC [frontend] order=14039 INVOICE_QUEUED INFO Order 14039 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:18 UTC [frontend] order=14039 INVOICE_ERROR_DETAIL ERROR Order 14039 (store "test-store", environment "sandbox", status "processing"): Invoice step "find the customer in Square" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/INVALID_EMAIL_ADDRESS detail=Bad email.]
2026-12-15 11:06:18 UTC [frontend] INVOICE_FAILED ERROR Square invoice (find the customer in Square) for order 14039 stopped (fail): INVALID_REQUEST_ERROR/INVALID_EMAIL_ADDRESS Bad email.
2026-12-15 11:06:18 UTC [frontend] order=14040 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:18 UTC [frontend] order=14040 PUSH_JOB_STARTED INFO Order 14040 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:18 UTC [frontend] order=14040 PUSH_SENDING INFO Order 14040 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14040 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:18 UTC [frontend] ORDER_CREATED INFO Order 14040 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:18 UTC [frontend] order=14040 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:19 UTC [frontend] order=14040 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:19 UTC [frontend] order=14040 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:19 UTC [frontend] order=14040 INVOICE_QUEUED INFO Order 14040 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:19 UTC [frontend] order=14040 INVOICE_ERROR_DETAIL ERROR Order 14040 (store "test-store", environment "sandbox", status "processing"): Invoice step "settle the pickup ticket" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try later.]
2026-12-15 11:06:19 UTC [frontend] INVOICE_RETRY WARNING Square invoice (settle the pickup ticket) for order 14040 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Try later.
2026-12-15 11:06:19 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14040 made for order 14040. (square ref INV37)
2026-12-15 11:06:19 UTC [frontend] order=14041 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:19 UTC [frontend] order=14041 PUSH_JOB_STARTED INFO Order 14041 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:19 UTC [frontend] order=14041 PUSH_SENDING INFO Order 14041 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14041 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:19 UTC [frontend] ORDER_CREATED INFO Order 14041 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:19 UTC [frontend] order=14041 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:19 UTC [frontend] order=14041 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:19 UTC [frontend] order=14041 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:19 UTC [frontend] order=14041 INVOICE_QUEUED INFO Order 14041 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:19 UTC [frontend] order=14041 INVOICE_ERROR_DETAIL ERROR Order 14041 (store "test-store", environment "sandbox", status "processing"): Invoice step "create the invoice" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try later.]
2026-12-15 11:06:19 UTC [frontend] INVOICE_RETRY WARNING Square invoice (create the invoice) for order 14041 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Try later.
2026-12-15 11:06:19 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14041 made for order 14041. (square ref INV38)
2026-12-15 11:06:20 UTC [frontend] order=14042 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:20 UTC [frontend] order=14042 PUSH_JOB_STARTED INFO Order 14042 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:20 UTC [frontend] order=14042 PUSH_SENDING INFO Order 14042 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14042 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:20 UTC [frontend] ORDER_CREATED INFO Order 14042 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:20 UTC [frontend] order=14042 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:20 UTC [frontend] order=14042 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:20 UTC [frontend] order=14042 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:20 UTC [frontend] order=14042 INVOICE_QUEUED INFO Order 14042 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:20 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14042 made for order 14042. (square ref INV39)
2026-12-15 11:06:21 UTC [frontend] order=14043 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:21 UTC [frontend] order=14043 PUSH_JOB_STARTED INFO Order 14043 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:21 UTC [frontend] order=14043 PUSH_SENDING INFO Order 14043 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14043 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:21 UTC [frontend] ORDER_CREATED INFO Order 14043 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:21 UTC [frontend] order=14043 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:21 UTC [frontend] order=14043 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:21 UTC [frontend] order=14043 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:21 UTC [frontend] order=14043 INVOICE_QUEUED INFO Order 14043 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:21 UTC [frontend] order=14043 INVOICE_ERROR_DETAIL ERROR Order 14043 (store "test-store", environment "sandbox", status "processing"): Invoice step "settle the pickup ticket" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/ORDER_TOTAL_MISMATCH detail=No.]
2026-12-15 11:06:21 UTC [frontend] INVOICE_FAILED ERROR Square invoice (settle the pickup ticket) for order 14043 stopped (fail): INVALID_REQUEST_ERROR/ORDER_TOTAL_MISMATCH No.
2026-12-15 11:06:21 UTC [frontend] order=14044 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:21 UTC [frontend] order=14044 PUSH_JOB_STARTED INFO Order 14044 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:21 UTC [frontend] order=14044 PUSH_SENDING INFO Order 14044 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14044", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:21 UTC [frontend] ORDER_CREATED INFO Order 14044 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:21 UTC [frontend] order=14044 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:21 UTC [frontend] order=14044 MARK_PAID mark_paid: start. Order total 110.00, paid 0, remaining 110, already marked: no. Payments: none.
2026-12-15 11:06:21 UTC [frontend] order=14044 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:21 UTC [frontend] order=14044 INVOICE_QUEUED INFO Order 14044 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:21 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14044 made for order 14044. (square ref INV40)
2026-12-15 11:06:22 UTC [frontend] order=14045 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:22 UTC [frontend] order=14045 PUSH_JOB_STARTED INFO Order 14045 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:22 UTC [frontend] order=14045 PUSH_SENDING INFO Order 14045 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14045 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:22 UTC [frontend] ORDER_CREATED INFO Order 14045 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:22 UTC [frontend] order=14045 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:22 UTC [frontend] order=14045 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:22 UTC [frontend] order=14045 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:22 UTC [frontend] order=14045 INVOICE_QUEUED INFO Order 14045 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:22 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14045 made for order 14045. (square ref INV41)
2026-12-15 11:06:22 UTC [frontend] INVOICE_UNPAID_AT_PICKUP WARNING Order 14045 was picked up with its Square invoice still unpaid.
2026-12-15 11:06:22 UTC [frontend] order=14045 STATUS_CHANGED Status "processing" -> "completed" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:06:22 UTC [frontend] order=14047 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:22 UTC [frontend] order=14047 PUSH_JOB_STARTED INFO Order 14047 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:22 UTC [frontend] order=14047 PUSH_SENDING INFO Order 14047 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14047 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:22 UTC [frontend] ORDER_CREATED INFO Order 14047 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:22 UTC [frontend] order=14047 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:23 UTC [frontend] order=14047 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:23 UTC [frontend] order=14047 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:23 UTC [frontend] order=14047 INVOICE_QUEUED INFO Order 14047 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:23 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14047 made for order 14047. (square ref INV42)
2026-12-15 11:06:23 UTC [frontend] order=14047 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:06:23 UTC [frontend] order=14047 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:06:23 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14047. (square ref SQ1)
2026-12-15 11:06:23 UTC [frontend] order=14047 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:06:23 UTC [frontend] order=14047 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:06:23 UTC [frontend] order=14047 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:06:23 UTC [frontend] order=14047 STATUS_CHANGED Status "processing" -> "completed" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:06:23 UTC [frontend] order=14048 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:23 UTC [frontend] order=14048 PUSH_JOB_STARTED INFO Order 14048 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:23 UTC [frontend] order=14048 PUSH_SENDING INFO Order 14048 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14048 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:23 UTC [frontend] ORDER_CREATED INFO Order 14048 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:23 UTC [frontend] order=14048 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:23 UTC [frontend] order=14048 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:23 UTC [frontend] order=14048 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:23 UTC [frontend] order=14048 INVOICE_QUEUED INFO Order 14048 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:23 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14048 made for order 14048. (square ref INV43)
2026-12-15 11:06:23 UTC [frontend] order=14048 PULL_NO_CHANGE Square shows the pickup as "COMPLETED" but the order still owes a balance, so it stays "processing" until that is paid.
2026-12-15 11:06:23 UTC [frontend] INVOICE_UNPAID_AT_PICKUP WARNING Order 14048 was marked Picked up in Square with its invoice unpaid: held, not completed.
2026-12-15 11:06:24 UTC [frontend] order=14048 PULL_NO_CHANGE Square shows the pickup as "COMPLETED" but the order still owes a balance, so it stays "processing" until that is paid.
2026-12-15 11:06:24 UTC [frontend] INVOICE_UNPAID_AT_PICKUP WARNING Order 14048 was marked Picked up in Square with its invoice unpaid: held, not completed.
2026-12-15 11:06:24 UTC [frontend] order=14048 PULL_NO_CHANGE Square shows the pickup as "COMPLETED" but the order still owes a balance, so it stays "processing" until that is paid.
2026-12-15 11:06:24 UTC [frontend] INVOICE_UNPAID_AT_PICKUP WARNING Order 14048 was marked Picked up in Square with its invoice unpaid: held, not completed.
2026-12-15 11:06:24 UTC [frontend] order=14048 STATUS_CHANGED Status "processing" -> "completed" (caused by WQMS_Order_Sync::complete_held).
2026-12-15 11:06:24 UTC [frontend] order=14048 MARK_PAID record_payment: cash 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:06:24 UTC [frontend] order=14048 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:06:24 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14048. (square ref SQ1)
2026-12-15 11:06:24 UTC [frontend] order=14048 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:06:24 UTC [frontend] order=14048 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 11:06:24 UTC [frontend] order=14048 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:06:24 UTC [frontend] order=14049 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:25 UTC [frontend] order=14050 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:25 UTC [frontend] order=14050 PUSH_JOB_STARTED INFO Order 14050 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:25 UTC [frontend] order=14050 PUSH_SENDING INFO Order 14050 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14050 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:25 UTC [frontend] ORDER_CREATED INFO Order 14050 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:25 UTC [frontend] order=14050 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:25 UTC [frontend] order=14050 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:25 UTC [frontend] order=14050 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:26 UTC [frontend] order=14050 INVOICE_QUEUED INFO Order 14050 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:26 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14050 made for order 14050. (square ref INV44)
2026-12-15 11:06:26 UTC [frontend] order=14051 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:27 UTC [frontend] order=14052 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:28 UTC [frontend] order=14053 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:28 UTC [frontend] order=14053 PUSH_JOB_STARTED INFO Order 14053 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:28 UTC [frontend] order=14053 PUSH_SENDING INFO Order 14053 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14053 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:28 UTC [frontend] ORDER_CREATED INFO Order 14053 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:28 UTC [frontend] order=14053 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:28 UTC [frontend] order=14053 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:28 UTC [frontend] order=14053 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:28 UTC [frontend] order=14054 PUSH_JOB_STARTED INFO Order 14054 (store "test-store", environment "sandbox", status "prepared"): Square push job started (attempt 1).
2026-12-15 11:06:28 UTC [frontend] order=14054 PUSH_SENDING INFO Order 14054 (store "test-store", environment "sandbox", status "prepared"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14054 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:28 UTC [frontend] ORDER_CREATED INFO Order 14054 sent to Square as SQ2. (square ref SQ2)
2026-12-15 11:06:28 UTC [frontend] order=14054 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:28 UTC [frontend] order=14054 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:28 UTC [frontend] order=14054 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:29 UTC [frontend] order=14055 PUSH_JOB_STARTED INFO Order 14055 (store "test-store", environment "sandbox", status "completed"): Square push job started (attempt 1).
2026-12-15 11:06:29 UTC [frontend] order=14055 PUSH_SENDING INFO Order 14055 (store "test-store", environment "sandbox", status "completed"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14055 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:29 UTC [frontend] ORDER_CREATED INFO Order 14055 sent to Square as SQ3. (square ref SQ3)
2026-12-15 11:06:29 UTC [frontend] order=14055 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:29 UTC [frontend] order=14055 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:29 UTC [frontend] order=14055 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:30 UTC [frontend] order=14056 PUSH_JOB_STARTED INFO Order 14056 (store "test-store", environment "sandbox", status "on-hold"): Square push job started (attempt 1).
2026-12-15 11:06:30 UTC [frontend] order=14056 PUSH_SENDING INFO Order 14056 (store "test-store", environment "sandbox", status "on-hold"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14056 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:30 UTC [frontend] ORDER_CREATED INFO Order 14056 sent to Square as SQ4. (square ref SQ4)
2026-12-15 11:06:30 UTC [frontend] order=14056 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:30 UTC [frontend] order=14056 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:30 UTC [frontend] order=14056 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:31 UTC [frontend] order=14057 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:33 UTC [frontend] order=14058 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:34 UTC [frontend] order=14058 PUSH_JOB_STARTED INFO Order 14058 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:34 UTC [frontend] order=14058 PUSH_SENDING INFO Order 14058 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14058 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:35 UTC [frontend] ORDER_CREATED INFO Order 14058 sent to Square as SQ5. (square ref SQ5)
2026-12-15 11:06:35 UTC [frontend] order=14058 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:35 UTC [frontend] order=14058 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:06:35 UTC [frontend] order=14058 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:06:35 UTC [frontend] order=14058 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 11:06:35 UTC [frontend] order=14058 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 11:06:35 UTC [frontend] order=14058 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:06:35 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 14058 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ5)
2026-12-15 11:06:42 UTC [frontend] order=14059 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:42 UTC [frontend] order=14059 PUSH_SENDING INFO Order 14059 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#14059 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:06:42 UTC [frontend] ORDER_CREATED INFO Order 14059 sent to Square as SQ6. (square ref SQ6)
2026-12-15 11:06:42 UTC [frontend] order=13965 INVOICE_QUEUED INFO Order 13965 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:43 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14053 made for order 14053. (square ref INV45)
2026-12-15 11:06:43 UTC [frontend] order=14060 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:43 UTC [frontend] order=14060 PUSH_JOB_STARTED INFO Order 14060 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:43 UTC [frontend] order=14060 PUSH_SENDING INFO Order 14060 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14060 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:43 UTC [frontend] ORDER_CREATED INFO Order 14060 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:43 UTC [frontend] order=14060 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:43 UTC [frontend] order=14060 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:43 UTC [frontend] order=14060 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:43 UTC [frontend] order=14060 INVOICE_QUEUED INFO Order 14060 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:43 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14060 made for order 14060. (square ref INV46)
2026-12-15 11:06:44 UTC [frontend] order=14061 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:44 UTC [frontend] order=14061 PUSH_JOB_STARTED INFO Order 14061 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:44 UTC [frontend] order=14061 PUSH_SENDING INFO Order 14061 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14061 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:44 UTC [frontend] ORDER_CREATED INFO Order 14061 sent to Square as SQ5. (square ref SQ5)
2026-12-15 11:06:44 UTC [frontend] order=14061 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:44 UTC [frontend] order=14061 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:44 UTC [frontend] order=14061 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:44 UTC [frontend] order=14061 INVOICE_QUEUED INFO Order 14061 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:44 UTC [frontend] order=14062 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:44 UTC [frontend] order=14062 PUSH_JOB_STARTED INFO Order 14062 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:44 UTC [frontend] order=14062 PUSH_SENDING INFO Order 14062 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14062 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:44 UTC [frontend] ORDER_CREATED INFO Order 14062 sent to Square as SQ6. (square ref SQ6)
2026-12-15 11:06:44 UTC [frontend] order=14062 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:44 UTC [frontend] order=14062 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:44 UTC [frontend] order=14062 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:44 UTC [frontend] order=14062 INVOICE_QUEUED INFO Order 14062 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:45 UTC [frontend] order=14063 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:45 UTC [frontend] order=14063 PUSH_JOB_STARTED INFO Order 14063 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:45 UTC [frontend] order=14063 PUSH_SENDING INFO Order 14063 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14063 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:45 UTC [frontend] ORDER_CREATED INFO Order 14063 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:06:45 UTC [frontend] order=14063 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:45 UTC [frontend] order=14063 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:45 UTC [frontend] order=14063 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:45 UTC [frontend] order=14063 INVOICE_QUEUED INFO Order 14063 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:46 UTC [frontend] order=14064 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:46 UTC [frontend] order=14064 PUSH_JOB_STARTED INFO Order 14064 (store "test-store-b", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:46 UTC [frontend] order=14064 PUSH_SENDING INFO Order 14064 (store "test-store-b", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-B, merchant=MERCHANT-B, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14064 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:46 UTC [frontend] ORDER_CREATED INFO Order 14064 sent to Square as SQ2. (square ref SQ2)
2026-12-15 11:06:46 UTC [frontend] order=14064 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:46 UTC [frontend] order=14064 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:46 UTC [frontend] order=14064 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:46 UTC [frontend] order=14064 INVOICE_QUEUED INFO Order 14064 (store "test-store-b", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:46 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14063 made for order 14063. (square ref INV47)
2026-12-15 11:06:46 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14064 made for order 14064. (square ref INV48)
2026-12-15 11:06:46 UTC [frontend] order=14064 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:06:46 UTC [frontend] order=14064 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:06:46 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14064. (square ref SQ2)
2026-12-15 11:06:46 UTC [frontend] order=14064 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:06:46 UTC [frontend] order=14064 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:06:46 UTC [frontend] order=14064 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:06:46 UTC [frontend] order=14065 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:46 UTC [frontend] order=14065 PUSH_JOB_STARTED INFO Order 14065 (store "test-store-b", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:46 UTC [frontend] order=14065 PUSH_SENDING INFO Order 14065 (store "test-store-b", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-B, merchant=MERCHANT-B, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14065 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:47 UTC [frontend] ORDER_CREATED INFO Order 14065 sent to Square as SQ9. (square ref SQ9)
2026-12-15 11:06:47 UTC [frontend] order=14065 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:47 UTC [frontend] order=14065 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:47 UTC [frontend] order=14065 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:47 UTC [frontend] order=14065 INVOICE_SKIPPED INFO Order 14065 (store "test-store-b", environment "sandbox", status "processing"): No Square invoice: Invoices are not switched on for this order's store.
2026-12-15 11:06:47 UTC [frontend] order=14066 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:47 UTC [frontend] order=14066 PUSH_JOB_STARTED INFO Order 14066 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:47 UTC [frontend] order=14066 PUSH_SENDING INFO Order 14066 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14066 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:47 UTC [frontend] ORDER_CREATED INFO Order 14066 sent to Square as SQ10. (square ref SQ10)
2026-12-15 11:06:47 UTC [frontend] order=14066 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:47 UTC [frontend] order=14066 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:47 UTC [frontend] order=14066 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:47 UTC [frontend] order=14066 INVOICE_QUEUED INFO Order 14066 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:48 UTC [frontend] order=14067 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:06:48 UTC [frontend] order=14067 PUSH_JOB_STARTED INFO Order 14067 (store "test-store-b", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:06:48 UTC [frontend] order=14067 PUSH_SENDING INFO Order 14067 (store "test-store-b", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-B, merchant=MERCHANT-B, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14067 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:06:48 UTC [frontend] ORDER_CREATED INFO Order 14067 sent to Square as SQ11. (square ref SQ11)
2026-12-15 11:06:48 UTC [frontend] order=14067 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:06:48 UTC [frontend] order=14067 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:06:48 UTC [frontend] order=14067 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:06:48 UTC [frontend] order=14067 INVOICE_QUEUED INFO Order 14067 (store "test-store-b", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:48 UTC [frontend] order=13965 INVOICE_QUEUED INFO Order 13965 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:48 UTC [frontend] order=13977 INVOICE_QUEUED INFO Order 13977 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:48 UTC [frontend] order=13980 INVOICE_QUEUED INFO Order 13980 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:48 UTC [frontend] order=13982 INVOICE_QUEUED INFO Order 13982 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:48 UTC [frontend] order=13983 INVOICE_QUEUED INFO Order 13983 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:48 UTC [frontend] order=13985 INVOICE_QUEUED INFO Order 13985 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:48 UTC [frontend] order=13986 INVOICE_QUEUED INFO Order 13986 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:48 UTC [frontend] order=13987 INVOICE_QUEUED INFO Order 13987 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:48 UTC [frontend] order=13991 INVOICE_QUEUED INFO Order 13991 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:48 UTC [frontend] order=13994 INVOICE_QUEUED INFO Order 13994 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:48 UTC [frontend] order=14008 INVOICE_QUEUED INFO Order 14008 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:48 UTC [frontend] order=14029 INVOICE_QUEUED INFO Order 14029 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:48 UTC [frontend] order=14030 INVOICE_QUEUED INFO Order 14030 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:48 UTC [frontend] order=14036 INVOICE_QUEUED INFO Order 14036 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:48 UTC [frontend] order=14039 INVOICE_QUEUED INFO Order 14039 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:48 UTC [frontend] order=14043 INVOICE_QUEUED INFO Order 14043 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:48 UTC [frontend] order=14061 INVOICE_QUEUED INFO Order 14061 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:48 UTC [frontend] order=14062 INVOICE_QUEUED INFO Order 14062 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:06:48 UTC [frontend] order=14066 INVOICE_QUEUED INFO Order 14066 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
--- request FRONTEND / | pid 43896 | user 0 | plugin 1.6.0 | wp 7.2 | wc 11.2.3 | php 8.3.30 ---
2026-12-15 11:15:10 UTC [frontend] order=14095 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:10 UTC [frontend] order=14095 PUSH_SENDING INFO Order 14095 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#14095 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:15:10 UTC [frontend] ORDER_CREATED INFO Order 14095 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:10 UTC [frontend] order=14096 PUSH_SENDING INFO Order 14096 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#14096 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:15:10 UTC [frontend] order=14096 SYNC_ERROR_DETAIL ERROR Order 14096 (store "test-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=The order is not valid.]
2026-12-15 11:15:10 UTC [frontend] SYNC_FAILED ERROR Square order sync (create) for order 14096 stopped (failed): INVALID_REQUEST_ERROR/BAD_REQUEST The order is not valid.
2026-12-15 11:15:11 UTC [frontend] order=14097 PUSH_SENDING INFO Order 14097 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#14097 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:15:11 UTC [frontend] order=14097 SYNC_ERROR_DETAIL ERROR Order 14097 (store "test-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try again later.]
2026-12-15 11:15:11 UTC [frontend] SYNC_RETRY WARNING Square order sync (create) for order 14097 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Try again later.
2026-12-15 11:15:11 UTC [frontend] order=14098 PUSH_SENDING INFO Order 14098 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#14098 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:15:11 UTC [frontend] order=14098 SYNC_ERROR_DETAIL ERROR Order 14098 (store "test-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=blocked. code=wqms_api_error http=401 message=Square rejected the request. square_errors=[AUTHENTICATION_ERROR/UNAUTHORIZED detail=The token is not valid.]
2026-12-15 11:15:11 UTC [frontend] SYNC_FAILED ERROR Square order sync (create) for order 14098 stopped (blocked): AUTHENTICATION_ERROR/UNAUTHORIZED The token is not valid.
2026-12-15 11:15:11 UTC [frontend] order=14099 PUSH_SENDING INFO Order 14099 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#14099 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:15:11 UTC [frontend] order=14099 SYNC_ERROR_DETAIL ERROR Order 14099 (store "test-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=blocked. code=wqms_api_error http=403 message=Square rejected the request. square_errors=[AUTHORIZATION_ERROR/INSUFFICIENT_SCOPES detail=Missing ORDERS_WRITE.]
2026-12-15 11:15:11 UTC [frontend] SYNC_FAILED ERROR Square order sync (create) for order 14099 stopped (blocked): AUTHORIZATION_ERROR/INSUFFICIENT_SCOPES Missing ORDERS_WRITE.
2026-12-15 11:15:11 UTC [frontend] order=14100 CONTEXT_NO_STORE ERROR Order 14100 (store "removed-store", environment "sandbox", status "pending"): Blocked before calling Square: the store id on the order does not match any store.
2026-12-15 11:15:11 UTC [frontend] order=14100 SYNC_ERROR_DETAIL ERROR Order 14100 (store "removed-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=fail. code=wqms_sync_no_store http=n/a message=The order's pickup store no longer exists. square_errors=[]
2026-12-15 11:15:11 UTC [frontend] SYNC_FAILED ERROR Square order sync (create) for order 14100 stopped (failed): The order's pickup store no longer exists.
2026-12-15 11:15:12 UTC [frontend] order=14101 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:12 UTC [frontend] order=14101 PULL_NO_CHANGE Square shows the pickup as "RESERVED" and the order is "processing": it is already there or further on, so nothing changed.
2026-12-15 11:15:12 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 14101 (version 2). (square ref SQP)
2026-12-15 11:15:12 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 14101 (version 3). (square ref SQP)
2026-12-15 11:15:12 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 14101 (version 4). (square ref SQP)
2026-12-15 11:15:12 UTC [frontend] order=14101 PULL_NO_CHANGE Square shows the pickup as "RESERVED" and the order is "completed": it is already there or further on, so nothing changed.
2026-12-15 11:15:12 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 14101 (version 5). (square ref SQP)
2026-12-15 11:15:12 UTC [frontend] order=14101 PULL_STALE Square order version 5 is not newer than the one already applied (5): nothing to do.
2026-12-15 11:15:12 UTC [frontend] order=14102 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:12 UTC [frontend] order=14102 PULL_NO_CHANGE Square shows the pickup as "PROPOSED" and the order is "processing" (paid: yes): no status change made.
2026-12-15 11:15:12 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 14102 (version 2). (square ref SQN)
2026-12-15 11:15:13 UTC [frontend] order=14103 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:13 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 14103 (version 2). (square ref SQC)
2026-12-15 11:15:13 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 14103 (version 3). (square ref SQC)
2026-12-15 11:15:14 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 14104 (version 2). (square ref SQW)
2026-12-15 11:15:16 UTC [frontend] PAYMENT_ORDER_CREATED INFO Square order created for a catering payment of order 14119. (square ref SQ1)
2026-12-15 11:15:16 UTC [frontend] PAYMENT_ORDER_SKIPPED WARNING Square order for the catering payment of order 14121 not created; paying without it: INVALID_REQUEST_ERROR/BAD_REQUEST Not valid.
2026-12-15 11:15:16 UTC [frontend] PAYMENT_ORDER_SKIPPED WARNING Square order for the catering payment of order 14122 not created; paying without it: API_ERROR/INTERNAL_SERVER_ERROR Down.
2026-12-15 11:15:17 UTC [frontend] order=14126 PUSH_JOB_STARTED INFO Order 14126 (store "test-store", environment "sandbox", status "pending"): Square push job started (attempt 1).
2026-12-15 11:15:17 UTC [frontend] order=14126 PUSH_SENDING INFO Order 14126 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14126 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:17 UTC [frontend] order=14126 PUSH_SCHEDULE_REFUSED WARNING Order 14126 (store "test-store", environment "sandbox", status "pending"): Square refused the scheduled pickup: code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=pickup_at must be later than the preparation time.] Sending the order again without the schedule.
2026-12-15 11:15:17 UTC [frontend] ORDER_CREATED INFO Order 14126 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:17 UTC [frontend] order=14126 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:17 UTC [frontend] order=14126 MARK_PAID mark_paid: start. Order total 110.00, paid 55, remaining 55, already marked: no. Payments: deposit square 55 (completed).
2026-12-15 11:15:17 UTC [frontend] order=14126 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:17 UTC [frontend] order=14127 PUSH_JOB_STARTED INFO Order 14127 (store "test-store", environment "sandbox", status "pending"): Square push job started (attempt 1).
2026-12-15 11:15:17 UTC [frontend] order=14127 PUSH_SENDING INFO Order 14127 (store "test-store", environment "sandbox", status "pending"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14127", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:17 UTC [frontend] order=14127 SYNC_ERROR_DETAIL ERROR Order 14127 (store "test-store", environment "sandbox", status "pending"): Step "create" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=The currency is not supported.]
2026-12-15 11:15:17 UTC [frontend] SYNC_FAILED ERROR Square order sync (create) for order 14127 stopped (failed): INVALID_REQUEST_ERROR/BAD_REQUEST The currency is not supported.
2026-12-15 11:15:17 UTC [frontend] order=14128 CONFIRM Confirming via "deposit": moving Pending Payment to Preparing.
2026-12-15 11:15:17 UTC [frontend] order=14128 ON_PREPARING_ENTERED The Preparing hook ran for this catering order.
2026-12-15 11:15:17 UTC [frontend] order=14128 CATERING_PREPARING INFO Order 14128 (store "test-store", environment "sandbox", status "processing"): Catering order reached Preparing (confirmed via "deposit"). Order sync on: yes. Store found: yes.
2026-12-15 11:15:17 UTC [frontend] order=14128 PUSH_INLINE INFO Order 14128 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:15:17 UTC [frontend] order=14128 PUSH_JOB_STARTED INFO Order 14128 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:17 UTC [frontend] order=14128 PUSH_SENDING INFO Order 14128 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14128 RCPT RFULL", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:17 UTC [frontend] ORDER_CREATED INFO Order 14128 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:17 UTC [frontend] ORDER_TOTAL_DIFFERS WARNING Square ticket total differs for order ***00 vs 11000).
2026-12-15 11:15:17 UTC [frontend] order=14128 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:17 UTC [frontend] order=14128 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:15:17 UTC [frontend] order=14128 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:15:17 UTC [frontend] order=14128 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=10000, tenders=0.
2026-12-15 11:15:17 UTC [frontend] order=14128 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 10000 (needs to be 0).
2026-12-15 11:15:17 UTC [frontend] order=14128 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:15:17 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 14128 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ1)
2026-12-15 11:15:17 UTC [frontend] order=14128 STATUS_CHANGED Status "pending" -> "processing" (caused by WQMS_Catering_Payment::confirm).
2026-12-15 11:15:17 UTC [frontend] order=14128 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 11:15 UTC | deposit_meta="110.00" approved_at="1797333317" via="deposit" | sync_state="synced" square_order_id="SQ1" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 11:15:18 UTC [frontend] order=14128 MARK_PAID record_payment: square 110 recorded (status completed); sending the update to Square.
2026-12-15 11:15:18 UTC [frontend] order=14128 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:15:18 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14128. (square ref SQ1)
2026-12-15 11:15:18 UTC [frontend] order=14128 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:15:18 UTC [frontend] order=14128 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:15:18 UTC [frontend] order=14128 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:15:18 UTC [frontend] order=14128 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=5, total=10000, tenders=0.
2026-12-15 11:15:18 UTC [frontend] order=14128 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 10000 (needs to be 0).
2026-12-15 11:15:18 UTC [frontend] order=14128 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:15:18 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 14128 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ1)
2026-12-15 11:15:19 UTC [frontend] order=14131 CONFIRM Confirming via "deposit": moving Pending Payment to Preparing.
2026-12-15 11:15:19 UTC [frontend] order=14131 ON_PREPARING_ENTERED The Preparing hook ran for this catering order.
2026-12-15 11:15:19 UTC [frontend] order=14131 CATERING_PREPARING INFO Order 14131 (store "test-store", environment "sandbox", status "processing"): Catering order reached Preparing (confirmed via "deposit"). Order sync on: yes. Store found: yes.
2026-12-15 11:15:19 UTC [frontend] order=14131 PUSH_INLINE INFO Order 14131 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:15:19 UTC [frontend] order=14131 PUSH_JOB_STARTED INFO Order 14131 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:19 UTC [frontend] order=14131 PUSH_SENDING INFO Order 14131 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14131", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:19 UTC [frontend] ORDER_CREATED INFO Order 14131 sent to Square as SQ2. (square ref SQ2)
2026-12-15 11:15:19 UTC [frontend] ORDER_TOTAL_DIFFERS WARNING Square ticket total differs for order ***00 vs 11000).
2026-12-15 11:15:19 UTC [frontend] order=14131 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:19 UTC [frontend] order=14131 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:19 UTC [frontend] order=14131 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:19 UTC [frontend] order=14131 STATUS_CHANGED Status "pending" -> "processing" (caused by WQMS_Catering_Payment::confirm).
2026-12-15 11:15:19 UTC [frontend] order=14131 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 11:15 UTC | deposit_meta="27.50" approved_at="1797333319" via="deposit" | sync_state="synced" square_order_id="SQ2" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 11:15:19 UTC [frontend] order=14131 MARK_PAID record_payment: square 27.5 recorded (status completed); sending the update to Square.
2026-12-15 11:15:19 UTC [frontend] order=14131 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:15:19 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14131. (square ref SQ2)
2026-12-15 11:15:19 UTC [frontend] order=14131 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:15:19 UTC [frontend] order=14131 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:19 UTC [frontend] order=14131 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:19 UTC [frontend] order=14130 CONFIRM Confirming via "deposit": moving Pending Payment to Preparing.
2026-12-15 11:15:19 UTC [frontend] order=14130 ON_PREPARING_ENTERED The Preparing hook ran for this catering order.
2026-12-15 11:15:19 UTC [frontend] order=14130 CATERING_PREPARING INFO Order 14130 (store "test-store", environment "sandbox", status "processing"): Catering order reached Preparing (confirmed via "deposit"). Order sync on: yes. Store found: yes.
2026-12-15 11:15:19 UTC [frontend] order=14130 PUSH_INLINE INFO Order 14130 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:15:19 UTC [frontend] order=14130 PUSH_JOB_STARTED INFO Order 14130 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:19 UTC [frontend] order=14130 PUSH_SENDING INFO Order 14130 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14130", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:19 UTC [frontend] ORDER_CREATED INFO Order 14130 sent to Square as SQ3. (square ref SQ3)
2026-12-15 11:15:19 UTC [frontend] ORDER_TOTAL_DIFFERS WARNING Square ticket total differs for order ***00 vs 11000).
2026-12-15 11:15:19 UTC [frontend] order=14130 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:19 UTC [frontend] order=14130 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:15:19 UTC [frontend] order=14130 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:15:19 UTC [frontend] order=14130 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=10000, tenders=0.
2026-12-15 11:15:19 UTC [frontend] order=14130 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 10000 (needs to be 0).
2026-12-15 11:15:19 UTC [frontend] order=14130 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:15:19 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 14130 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ3)
2026-12-15 11:15:20 UTC [frontend] order=14130 STATUS_CHANGED Status "pending" -> "processing" (caused by WQMS_Catering_Payment::confirm).
2026-12-15 11:15:20 UTC [frontend] order=14130 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 11:15 UTC | deposit_meta="110.00" approved_at="1797333318" via="deposit" | sync_state="synced" square_order_id="SQ3" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 11:15:20 UTC [frontend] order=14130 MARK_PAID record_payment: square 110 recorded (status completed); sending the update to Square.
2026-12-15 11:15:20 UTC [frontend] order=14130 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:15:20 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14130. (square ref SQ3)
2026-12-15 11:15:20 UTC [frontend] order=14130 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:15:20 UTC [frontend] order=14130 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:15:20 UTC [frontend] order=14130 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:15:20 UTC [frontend] order=14130 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=5, total=10000, tenders=0.
2026-12-15 11:15:20 UTC [frontend] order=14130 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 10000 (needs to be 0).
2026-12-15 11:15:20 UTC [frontend] order=14130 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:15:20 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 14130 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ3)
2026-12-15 11:15:21 UTC [frontend] order=14141 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:21 UTC [frontend] order=14140 INVOICE_SYNC_ERROR ERROR Order 14140 (store "test-store", environment "sandbox", status "pending"): Reading the Square invoice, attempt 1, decision=fail. code=wqms_api_error http=404 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/NOT_FOUND detail=Not handled by the fake Square: GET /v2/invoices/inv0-ABC]
2026-12-15 11:15:21 UTC [frontend] INVOICE_SYNC_FAILED ERROR Reading the Square invoice for order 14140 stopped: INVALID_REQUEST_ERROR/NOT_FOUND Not handled by the fake Square: GET /v2/invoices/inv0-ABC
2026-12-15 11:15:21 UTC [frontend] order=14140 INVOICE_SYNC_ERROR ERROR Order 14140 (store "test-store", environment "sandbox", status "pending"): Reading the Square invoice, attempt 1, decision=fail. code=wqms_api_error http=404 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/NOT_FOUND detail=Not handled by the fake Square: GET /v2/invoices/inv0-ABC]
2026-12-15 11:15:21 UTC [frontend] INVOICE_SYNC_FAILED ERROR Reading the Square invoice for order 14140 stopped: INVALID_REQUEST_ERROR/NOT_FOUND Not handled by the fake Square: GET /v2/invoices/inv0-ABC
2026-12-15 11:15:22 UTC [frontend] order=14142 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:22 UTC [frontend] order=14142 PUSH_JOB_STARTED INFO Order 14142 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:22 UTC [frontend] order=14142 PUSH_SENDING INFO Order 14142 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14142 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:22 UTC [frontend] ORDER_CREATED INFO Order 14142 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:22 UTC [frontend] order=14142 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:22 UTC [frontend] order=14142 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:22 UTC [frontend] order=14142 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:22 UTC [frontend] order=14142 INVOICE_QUEUED INFO Order 14142 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:22 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14142 made for order 14142. (square ref INV1)
2026-12-15 11:15:22 UTC [frontend] order=14142 INVOICE_JOB_SKIPPED INFO Order 14142 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: The order already has a Square invoice.
2026-12-15 11:15:22 UTC [frontend] order=14143 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:23 UTC [frontend] order=14143 PUSH_JOB_STARTED INFO Order 14143 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:23 UTC [frontend] order=14143 PUSH_SENDING INFO Order 14143 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14143 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:23 UTC [frontend] ORDER_CREATED INFO Order 14143 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:23 UTC [frontend] order=14143 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:23 UTC [frontend] order=14143 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:23 UTC [frontend] order=14143 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:23 UTC [frontend] order=14143 INVOICE_JOB_SKIPPED INFO Order 14143 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: Square invoices for catering are switched off.
2026-12-15 11:15:23 UTC [frontend] order=14144 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:23 UTC [frontend] order=14144 PUSH_SENDING INFO Order 14144 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#14144 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:15:24 UTC [frontend] ORDER_CREATED INFO Order 14144 sent to Square as SQ2. (square ref SQ2)
2026-12-15 11:15:24 UTC [frontend] order=14145 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:24 UTC [frontend] order=14145 PUSH_JOB_STARTED INFO Order 14145 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:24 UTC [frontend] order=14145 PUSH_SENDING INFO Order 14145 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14145 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:24 UTC [frontend] ORDER_CREATED INFO Order 14145 sent to Square as SQ3. (square ref SQ3)
2026-12-15 11:15:24 UTC [frontend] order=14145 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:24 UTC [frontend] order=14145 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:15:24 UTC [frontend] order=14145 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:15:24 UTC [frontend] order=14145 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 11:15:24 UTC [frontend] order=14145 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 11:15:24 UTC [frontend] order=14145 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:15:24 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 14145 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ3)
2026-12-15 11:15:24 UTC [frontend] order=14145 INVOICE_SKIPPED INFO Order 14145 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 11:15:24 UTC [frontend] order=14145 INVOICE_JOB_SKIPPED INFO Order 14145 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: Nothing is owed, so no invoice is needed.
2026-12-15 11:15:25 UTC [frontend] order=14146 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:25 UTC [frontend] order=14146 PUSH_JOB_STARTED INFO Order 14146 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:25 UTC [frontend] order=14146 PUSH_SENDING INFO Order 14146 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14146 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:25 UTC [frontend] ORDER_CREATED INFO Order 14146 sent to Square as SQ4. (square ref SQ4)
2026-12-15 11:15:25 UTC [frontend] order=14146 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:25 UTC [frontend] order=14146 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:25 UTC [frontend] order=14146 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:25 UTC [frontend] order=14146 INVOICE_SKIPPED INFO Order 14146 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Invoices are not switched on for this order's store.
2026-12-15 11:15:25 UTC [frontend] order=14146 INVOICE_JOB_SKIPPED INFO Order 14146 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: Invoices are not switched on for this order's store.
2026-12-15 11:15:25 UTC [frontend] order=14147 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:25 UTC [frontend] order=14147 PUSH_JOB_STARTED INFO Order 14147 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:25 UTC [frontend] order=14147 PUSH_SENDING INFO Order 14147 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14147 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:25 UTC [frontend] ORDER_CREATED INFO Order 14147 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:25 UTC [frontend] order=14147 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:25 UTC [frontend] order=14147 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:25 UTC [frontend] order=14147 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:25 UTC [frontend] order=14147 INVOICE_QUEUED INFO Order 14147 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:25 UTC [frontend] order=14147 INVOICE_ERROR_DETAIL ERROR Order 14147 (store "test-store", environment "sandbox", status "processing"): Invoice step "create the invoice" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=The invoice is not valid.]
2026-12-15 11:15:25 UTC [frontend] INVOICE_FAILED ERROR Square invoice (create the invoice) for order 14147 stopped (fail): INVALID_REQUEST_ERROR/BAD_REQUEST The invoice is not valid.
2026-12-15 11:15:25 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14147 made for order 14147. (square ref INV2)
2026-12-15 11:15:26 UTC [frontend] order=14148 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:26 UTC [frontend] order=14148 PUSH_JOB_STARTED INFO Order 14148 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:26 UTC [frontend] order=14148 PUSH_SENDING INFO Order 14148 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14148 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:26 UTC [frontend] ORDER_CREATED INFO Order 14148 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:26 UTC [frontend] order=14148 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:26 UTC [frontend] order=14148 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:26 UTC [frontend] order=14148 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:26 UTC [frontend] order=14148 INVOICE_QUEUED INFO Order 14148 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:27 UTC [frontend] order=14148 INVOICE_ERROR_DETAIL ERROR Order 14148 (store "test-store", environment "sandbox", status "processing"): Invoice step "create the invoice" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try again later.]
2026-12-15 11:15:27 UTC [frontend] INVOICE_RETRY WARNING Square invoice (create the invoice) for order 14148 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Try again later.
2026-12-15 11:15:27 UTC [frontend] order=14149 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:27 UTC [frontend] order=14149 PUSH_JOB_STARTED INFO Order 14149 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:27 UTC [frontend] order=14149 PUSH_SENDING INFO Order 14149 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14149 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:27 UTC [frontend] ORDER_CREATED INFO Order 14149 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:27 UTC [frontend] order=14149 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:27 UTC [frontend] order=14149 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:27 UTC [frontend] order=14149 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:27 UTC [frontend] order=14149 INVOICE_QUEUED INFO Order 14149 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:27 UTC [frontend] INVOICE_FAILED ERROR Square invoice (invoice) for order 14149 stopped (blocked): Square has not granted this store: INVOICES_READ, INVOICES_WRITE. Reconnect the store to Square and approve every permission, then try again.
2026-12-15 11:15:28 UTC [frontend] order=14150 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:28 UTC [frontend] INVOICE_FAILED ERROR Square invoice (invoice) for order 14150 stopped (blocked): the order is not in Square yet. Send it to Square first ("Sync order to Square"), then create the invoice.
2026-12-15 11:15:28 UTC [frontend] order=14151 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:28 UTC [frontend] order=14151 PUSH_JOB_STARTED INFO Order 14151 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:28 UTC [frontend] order=14151 PUSH_SENDING INFO Order 14151 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14151 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:28 UTC [frontend] ORDER_CREATED INFO Order 14151 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:28 UTC [frontend] order=14151 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:28 UTC [frontend] order=14151 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:28 UTC [frontend] order=14151 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:28 UTC [frontend] order=14151 INVOICE_QUEUED INFO Order 14151 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:28 UTC [frontend] INVOICE_FAILED ERROR Square invoice (invoice) for order 14151 stopped (blocked): the Square order is not open, or already has a payment on it, so it cannot be invoiced.
2026-12-15 11:15:29 UTC [frontend] order=14152 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:29 UTC [frontend] order=14152 PUSH_JOB_STARTED INFO Order 14152 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:29 UTC [frontend] order=14152 PUSH_SENDING INFO Order 14152 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14152 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:29 UTC [frontend] ORDER_CREATED INFO Order 14152 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:29 UTC [frontend] order=14152 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:29 UTC [frontend] order=14152 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:29 UTC [frontend] order=14152 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:29 UTC [frontend] order=14152 INVOICE_QUEUED INFO Order 14152 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:29 UTC [frontend] order=14152 INVOICE_ERROR_DETAIL ERROR Order 14152 (store "test-store", environment "sandbox", status "processing"): Invoice step "find the customer in Square" attempt 1 failed, decision=fail. code=wqms_invoice_customer http=422 message=The order has no email address, which Square needs for an invoice. square_errors=[]
2026-12-15 11:15:29 UTC [frontend] INVOICE_FAILED ERROR Square invoice (find the customer in Square) for order 14152 stopped (fail): The order has no email address, which Square needs for an invoice.
2026-12-15 11:15:30 UTC [frontend] order=14153 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:30 UTC [frontend] order=14153 PUSH_JOB_STARTED INFO Order 14153 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:30 UTC [frontend] order=14153 PUSH_SENDING INFO Order 14153 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14153 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:30 UTC [frontend] ORDER_CREATED INFO Order 14153 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:30 UTC [frontend] order=14153 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:30 UTC [frontend] order=14153 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:30 UTC [frontend] order=14153 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:30 UTC [frontend] order=14153 INVOICE_QUEUED INFO Order 14153 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:30 UTC [frontend] order=14153 INVOICE_ERROR_DETAIL ERROR Order 14153 (store "test-store", environment "sandbox", status "processing"): Invoice step "settle the pickup ticket" attempt 1 failed, decision=fail. code=wqms_invoice_total http=422 message=The Square order could not be made to total what is still owed, so no invoice was made. square_errors=[]
2026-12-15 11:15:30 UTC [frontend] INVOICE_FAILED ERROR Square invoice (settle the pickup ticket) for order 14153 stopped (fail): The Square order could not be made to total what is still owed, so no invoice was made.
2026-12-15 11:15:30 UTC [frontend] order=14154 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:30 UTC [frontend] order=14154 PUSH_JOB_STARTED INFO Order 14154 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:30 UTC [frontend] order=14154 PUSH_SENDING INFO Order 14154 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14154 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:30 UTC [frontend] ORDER_CREATED INFO Order 14154 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:30 UTC [frontend] order=14154 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:30 UTC [frontend] order=14154 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:30 UTC [frontend] order=14154 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:30 UTC [frontend] order=14154 INVOICE_QUEUED INFO Order 14154 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:30 UTC [frontend] order=14154 INVOICE_ERROR_DETAIL ERROR Order 14154 (store "test-store", environment "sandbox", status "processing"): Invoice step "publish the invoice" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Square is busy.]
2026-12-15 11:15:30 UTC [frontend] INVOICE_RETRY WARNING Square invoice (publish the invoice) for order 14154 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Square is busy.
2026-12-15 11:15:31 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14154 made for order 14154. (square ref INV3)
2026-12-15 11:15:31 UTC [frontend] order=14155 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:31 UTC [frontend] order=14155 PUSH_JOB_STARTED INFO Order 14155 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:31 UTC [frontend] order=14155 PUSH_SENDING INFO Order 14155 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14155 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:31 UTC [frontend] ORDER_CREATED INFO Order 14155 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:31 UTC [frontend] order=14155 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:31 UTC [frontend] order=14155 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:31 UTC [frontend] order=14155 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:31 UTC [frontend] order=14155 INVOICE_QUEUED INFO Order 14155 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:31 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14155 made for order 14155. (square ref INV4)
2026-12-15 11:15:31 UTC [frontend] order=14155 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 11:15:31 UTC [frontend] order=14155 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:15:32 UTC [frontend] order=14156 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:32 UTC [frontend] order=14156 PUSH_JOB_STARTED INFO Order 14156 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:33 UTC [frontend] order=14156 PUSH_SENDING INFO Order 14156 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14156 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:33 UTC [frontend] ORDER_CREATED INFO Order 14156 sent to Square as SQ5. (square ref SQ5)
2026-12-15 11:15:33 UTC [frontend] order=14156 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:33 UTC [frontend] order=14156 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 11:15:33 UTC [frontend] order=14156 MARK_PAID mark_paid: money taken in Square online 27.5; recorded at the store via cash; to record in Square: 8250 minor units.
2026-12-15 11:15:33 UTC [frontend] order=14156 MARK_PAID mark_paid: Square order SQ5 read: ok; state=OPEN, version=1, total=11000, tenders=0, discounts=0.
2026-12-15 11:15:33 UTC [frontend] order=14156 MARK_PAID mark_paid: discount try 1: asked for 2750 off, Square total is now 7975 (wanted 8250).
2026-12-15 11:15:33 UTC [frontend] order=14156 MARK_PAID mark_paid: discount try 2: asked for 2500 off, Square total is now 8250 (wanted 8250).
2026-12-15 11:15:33 UTC [frontend] order=14156 MARK_PAID mark_paid: creating a EXTERNAL payment of 8250 against Square order SQ5.
2026-12-15 11:15:33 UTC [frontend] order=14156 MARK_PAID mark_paid: Square payment answer: ok, payment EXT6, status COMPLETED
2026-12-15 11:15:33 UTC [frontend] CATERING_MARKED_PAID INFO Order 14156 marked paid in Square. (square ref SQ5)
2026-12-15 11:15:33 UTC [frontend] order=14156 MARK_PAID mark_paid: DONE, the order is marked paid in Square.
2026-12-15 11:15:33 UTC [frontend] order=14156 INVOICE_SKIPPED INFO Order 14156 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 11:15:33 UTC [frontend] order=14157 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:33 UTC [frontend] order=14157 PUSH_JOB_STARTED INFO Order 14157 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:33 UTC [frontend] order=14157 PUSH_SENDING INFO Order 14157 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14157 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:33 UTC [frontend] ORDER_CREATED INFO Order 14157 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:33 UTC [frontend] order=14157 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:33 UTC [frontend] order=14157 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:33 UTC [frontend] order=14157 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:33 UTC [frontend] order=14157 INVOICE_QUEUED INFO Order 14157 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:34 UTC [frontend] order=14158 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:34 UTC [frontend] order=14158 PUSH_SENDING INFO Order 14158 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#14158 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:15:34 UTC [frontend] ORDER_CREATED INFO Order 14158 sent to Square as SQ2. (square ref SQ2)
2026-12-15 11:15:34 UTC [frontend] order=14159 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:34 UTC [frontend] order=14159 PUSH_JOB_STARTED INFO Order 14159 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:34 UTC [frontend] order=14159 PUSH_SENDING INFO Order 14159 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14159 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:34 UTC [frontend] ORDER_CREATED INFO Order 14159 sent to Square as SQ3. (square ref SQ3)
2026-12-15 11:15:34 UTC [frontend] order=14159 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:35 UTC [frontend] order=14159 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:15:35 UTC [frontend] order=14159 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:15:35 UTC [frontend] order=14159 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 11:15:35 UTC [frontend] order=14159 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 11:15:35 UTC [frontend] order=14159 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:15:35 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 14159 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ3)
2026-12-15 11:15:35 UTC [frontend] order=14159 INVOICE_SKIPPED INFO Order 14159 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 11:15:35 UTC [frontend] order=14160 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:35 UTC [frontend] order=14160 PUSH_JOB_STARTED INFO Order 14160 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:35 UTC [frontend] order=14160 PUSH_SENDING INFO Order 14160 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14160 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:35 UTC [frontend] ORDER_CREATED INFO Order 14160 sent to Square as SQ4. (square ref SQ4)
2026-12-15 11:15:35 UTC [frontend] order=14160 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:35 UTC [frontend] order=14160 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:35 UTC [frontend] order=14160 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:36 UTC [frontend] order=14161 INVOICE_QUEUED INFO Order 14161 (store "test-store", environment "sandbox", status "pending"): Square invoice queued.
2026-12-15 11:15:37 UTC [frontend] order=14165 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:37 UTC [frontend] order=14165 PUSH_JOB_STARTED INFO Order 14165 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:37 UTC [frontend] order=14165 PUSH_SENDING INFO Order 14165 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14165 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:37 UTC [frontend] ORDER_CREATED INFO Order 14165 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:37 UTC [frontend] order=14165 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:37 UTC [frontend] order=14165 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:37 UTC [frontend] order=14165 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:37 UTC [frontend] order=14165 INVOICE_QUEUED INFO Order 14165 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:37 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14165 made for order 14165. (square ref INV5)
2026-12-15 11:15:37 UTC [frontend] order=14165 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:15:37 UTC [frontend] order=14165 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:15:37 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14165. (square ref SQ1)
2026-12-15 11:15:37 UTC [frontend] order=14165 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:15:37 UTC [frontend] order=14165 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:15:37 UTC [frontend] order=14165 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:15:38 UTC [frontend] order=14166 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:38 UTC [frontend] order=14166 PUSH_JOB_STARTED INFO Order 14166 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:38 UTC [frontend] order=14166 PUSH_SENDING INFO Order 14166 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14166 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:38 UTC [frontend] ORDER_CREATED INFO Order 14166 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:38 UTC [frontend] order=14166 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:38 UTC [frontend] order=14166 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:38 UTC [frontend] order=14166 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:38 UTC [frontend] order=14166 INVOICE_QUEUED INFO Order 14166 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:38 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14166 made for order 14166. (square ref INV6)
2026-12-15 11:15:38 UTC [frontend] order=14166 MARK_PAID record_payment: cash 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:15:38 UTC [frontend] order=14166 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:15:38 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14166. (square ref SQ1)
2026-12-15 11:15:38 UTC [frontend] order=14166 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:15:38 UTC [frontend] order=14166 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 11:15:38 UTC [frontend] order=14166 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:15:39 UTC [frontend] order=14167 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:39 UTC [frontend] order=14167 PUSH_JOB_STARTED INFO Order 14167 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:39 UTC [frontend] order=14167 PUSH_SENDING INFO Order 14167 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14167 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:39 UTC [frontend] ORDER_CREATED INFO Order 14167 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:39 UTC [frontend] order=14167 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:39 UTC [frontend] order=14167 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:39 UTC [frontend] order=14167 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:39 UTC [frontend] order=14167 INVOICE_QUEUED INFO Order 14167 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:39 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14167 made for order 14167. (square ref INV7)
2026-12-15 11:15:39 UTC [frontend] order=14167 MARK_PAID record_payment: card 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:15:39 UTC [frontend] order=14167 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:15:39 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14167. (square ref SQ1)
2026-12-15 11:15:39 UTC [frontend] order=14167 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:15:39 UTC [frontend] order=14167 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance card 82.5 (completed).
2026-12-15 11:15:39 UTC [frontend] order=14167 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:15:40 UTC [frontend] order=14168 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:40 UTC [frontend] order=14168 PUSH_JOB_STARTED INFO Order 14168 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:40 UTC [frontend] order=14168 PUSH_SENDING INFO Order 14168 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14168 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:40 UTC [frontend] ORDER_CREATED INFO Order 14168 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:40 UTC [frontend] order=14168 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:40 UTC [frontend] order=14168 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:40 UTC [frontend] order=14168 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:40 UTC [frontend] order=14168 INVOICE_QUEUED INFO Order 14168 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:40 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14168 made for order 14168. (square ref INV8)
2026-12-15 11:15:40 UTC [frontend] order=14168 MARK_PAID record_payment: other 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:15:40 UTC [frontend] order=14168 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:15:40 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14168. (square ref SQ1)
2026-12-15 11:15:40 UTC [frontend] order=14168 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:15:40 UTC [frontend] order=14168 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance other 82.5 (completed).
2026-12-15 11:15:40 UTC [frontend] order=14168 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:15:41 UTC [frontend] order=14169 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:41 UTC [frontend] order=14169 PUSH_JOB_STARTED INFO Order 14169 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:41 UTC [frontend] order=14169 PUSH_SENDING INFO Order 14169 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14169 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:41 UTC [frontend] ORDER_CREATED INFO Order 14169 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:41 UTC [frontend] order=14169 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:41 UTC [frontend] order=14169 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:41 UTC [frontend] order=14169 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:41 UTC [frontend] order=14169 INVOICE_QUEUED INFO Order 14169 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:41 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14169 made for order 14169. (square ref INV9)
2026-12-15 11:15:41 UTC [frontend] order=14169 MARK_PAID record_payment: other 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:15:41 UTC [frontend] order=14169 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:15:41 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14169. (square ref SQ1)
2026-12-15 11:15:41 UTC [frontend] order=14169 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:15:42 UTC [frontend] order=14169 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance other 82.5 (completed).
2026-12-15 11:15:42 UTC [frontend] order=14169 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:15:42 UTC [frontend] order=14170 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:42 UTC [frontend] order=14170 PUSH_JOB_STARTED INFO Order 14170 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:42 UTC [frontend] order=14170 PUSH_SENDING INFO Order 14170 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14170 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:43 UTC [frontend] ORDER_CREATED INFO Order 14170 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:43 UTC [frontend] order=14170 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:43 UTC [frontend] order=14170 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:43 UTC [frontend] order=14170 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:43 UTC [frontend] order=14170 INVOICE_QUEUED INFO Order 14170 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:43 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14170 made for order 14170. (square ref INV10)
2026-12-15 11:15:43 UTC [frontend] order=14170 MARK_PAID record_payment: other 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:15:43 UTC [frontend] order=14170 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:15:43 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14170. (square ref SQ1)
2026-12-15 11:15:43 UTC [frontend] order=14170 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:15:43 UTC [frontend] order=14170 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance other 82.5 (completed).
2026-12-15 11:15:43 UTC [frontend] order=14170 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:15:43 UTC [frontend] order=14171 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:43 UTC [frontend] order=14171 PUSH_JOB_STARTED INFO Order 14171 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:43 UTC [frontend] order=14171 PUSH_SENDING INFO Order 14171 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14171 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:44 UTC [frontend] ORDER_CREATED INFO Order 14171 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:44 UTC [frontend] order=14171 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:44 UTC [frontend] order=14171 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:44 UTC [frontend] order=14171 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:44 UTC [frontend] order=14171 INVOICE_QUEUED INFO Order 14171 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:44 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14171 made for order 14171. (square ref INV11)
2026-12-15 11:15:44 UTC [frontend] order=14171 MARK_PAID record_payment: other 40 recorded (status completed); sending the update to Square.
2026-12-15 11:15:44 UTC [frontend] order=14171 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:15:44 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14171. (square ref SQ1)
2026-12-15 11:15:44 UTC [frontend] order=14171 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:15:44 UTC [frontend] order=14171 MARK_PAID mark_paid: start. Order total 110.00, paid 67.5, remaining 42.5, already marked: no. Payments: deposit square 27.5 (completed); balance other 40 (completed).
2026-12-15 11:15:44 UTC [frontend] order=14171 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:15:44 UTC [frontend] order=14171 MARK_PAID record_payment: other 42.5 recorded (status completed); sending the update to Square.
2026-12-15 11:15:44 UTC [frontend] order=14171 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:15:44 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14171. (square ref SQ1)
2026-12-15 11:15:44 UTC [frontend] order=14171 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:15:44 UTC [frontend] order=14171 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance other 40 (completed); balance other 42.5 (completed).
2026-12-15 11:15:44 UTC [frontend] order=14171 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:15:45 UTC [frontend] order=14172 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:45 UTC [frontend] order=14172 PUSH_JOB_STARTED INFO Order 14172 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:45 UTC [frontend] order=14172 PUSH_SENDING INFO Order 14172 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14172 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:45 UTC [frontend] ORDER_CREATED INFO Order 14172 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:45 UTC [frontend] order=14172 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:45 UTC [frontend] order=14172 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:45 UTC [frontend] order=14172 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:45 UTC [frontend] order=14172 INVOICE_QUEUED INFO Order 14172 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:45 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14172 made for order 14172. (square ref INV12)
2026-12-15 11:15:45 UTC [frontend] order=14173 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:45 UTC [frontend] order=14173 PUSH_JOB_STARTED INFO Order 14173 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:45 UTC [frontend] order=14173 PUSH_SENDING INFO Order 14173 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14173 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:46 UTC [frontend] ORDER_CREATED INFO Order 14173 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:46 UTC [frontend] order=14173 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:46 UTC [frontend] order=14173 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:46 UTC [frontend] order=14173 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:46 UTC [frontend] order=14173 INVOICE_QUEUED INFO Order 14173 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:46 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14173 made for order 14173. (square ref INV13)
2026-12-15 11:15:46 UTC [frontend] order=14173 INVOICE_SYNC_ERROR ERROR Order 14173 (store "test-store", environment "sandbox", status "processing"): Reading the Square invoice, attempt 1, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try later.]
2026-12-15 11:15:46 UTC [frontend] order=14173 INVOICE_SYNC_ERROR ERROR Order 14173 (store "test-store", environment "sandbox", status "processing"): Reading the Square invoice, attempt 1, decision=fail. code=wqms_api_error http=404 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/NOT_FOUND detail=No such invoice.]
2026-12-15 11:15:46 UTC [frontend] INVOICE_SYNC_FAILED ERROR Reading the Square invoice for order 14173 stopped: INVALID_REQUEST_ERROR/NOT_FOUND No such invoice.
2026-12-15 11:15:47 UTC [frontend] order=14174 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:47 UTC [frontend] order=14174 PUSH_JOB_STARTED INFO Order 14174 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:47 UTC [frontend] order=14174 PUSH_SENDING INFO Order 14174 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14174 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:47 UTC [frontend] ORDER_CREATED INFO Order 14174 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:47 UTC [frontend] order=14174 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:47 UTC [frontend] order=14174 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:47 UTC [frontend] order=14174 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:47 UTC [frontend] order=14175 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:47 UTC [frontend] order=14175 PUSH_JOB_STARTED INFO Order 14175 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:48 UTC [frontend] order=14175 PUSH_SENDING INFO Order 14175 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14175 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:48 UTC [frontend] ORDER_CREATED INFO Order 14175 sent to Square as SQ2. (square ref SQ2)
2026-12-15 11:15:48 UTC [frontend] order=14175 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:48 UTC [frontend] order=14175 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:48 UTC [frontend] order=14175 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:48 UTC [frontend] order=14175 INVOICE_QUEUED INFO Order 14175 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:48 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14175 made for order 14175. (square ref INV14)
2026-12-15 11:15:48 UTC [frontend] order=14175 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:15:48 UTC [frontend] order=14175 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:15:48 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14175. (square ref SQ2)
2026-12-15 11:15:48 UTC [frontend] order=14175 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:15:48 UTC [frontend] order=14175 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:15:48 UTC [frontend] order=14175 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:15:48 UTC [frontend] order=14177 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:48 UTC [frontend] order=14177 PUSH_JOB_STARTED INFO Order 14177 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:48 UTC [frontend] order=14177 PUSH_SENDING INFO Order 14177 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14177 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:49 UTC [frontend] ORDER_CREATED INFO Order 14177 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:49 UTC [frontend] order=14177 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:49 UTC [frontend] order=14177 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:49 UTC [frontend] order=14177 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:49 UTC [frontend] order=14177 INVOICE_QUEUED INFO Order 14177 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:49 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14177 made for order 14177. (square ref INV15)
2026-12-15 11:15:49 UTC [frontend] order=14177 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:15:49 UTC [frontend] order=14177 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:15:49 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14177. (square ref SQ1)
2026-12-15 11:15:49 UTC [frontend] order=14177 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:15:49 UTC [frontend] order=14177 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:15:49 UTC [frontend] order=14177 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:15:49 UTC [frontend] order=14179 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:49 UTC [frontend] order=14179 PUSH_JOB_STARTED INFO Order 14179 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:49 UTC [frontend] order=14179 PUSH_SENDING INFO Order 14179 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14179 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:50 UTC [frontend] ORDER_CREATED INFO Order 14179 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:50 UTC [frontend] order=14179 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:50 UTC [frontend] order=14179 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:50 UTC [frontend] order=14179 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:50 UTC [frontend] order=14179 INVOICE_QUEUED INFO Order 14179 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:50 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14179 made for order 14179. (square ref INV16)
2026-12-15 11:15:50 UTC [frontend] order=14180 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:50 UTC [frontend] order=14180 PUSH_JOB_STARTED INFO Order 14180 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:50 UTC [frontend] order=14180 PUSH_SENDING INFO Order 14180 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14180 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:50 UTC [frontend] ORDER_CREATED INFO Order 14180 sent to Square as SQ5. (square ref SQ5)
2026-12-15 11:15:50 UTC [frontend] order=14180 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:50 UTC [frontend] order=14180 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:50 UTC [frontend] order=14180 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:50 UTC [frontend] order=14180 INVOICE_QUEUED INFO Order 14180 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:50 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14180 made for order 14180. (square ref INV17)
2026-12-15 11:15:50 UTC [frontend] order=14180 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:15:50 UTC [frontend] order=14180 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:15:50 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14180. (square ref SQ5)
2026-12-15 11:15:50 UTC [frontend] order=14180 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:15:50 UTC [frontend] order=14180 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:15:50 UTC [frontend] order=14180 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:15:51 UTC [frontend] order=14181 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:51 UTC [frontend] order=14181 PUSH_JOB_STARTED INFO Order 14181 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:51 UTC [frontend] order=14181 PUSH_SENDING INFO Order 14181 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14181 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:51 UTC [frontend] ORDER_CREATED INFO Order 14181 sent to Square as SQ9. (square ref SQ9)
2026-12-15 11:15:51 UTC [frontend] order=14181 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:51 UTC [frontend] order=14181 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:15:51 UTC [frontend] order=14181 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:15:51 UTC [frontend] order=14181 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 11:15:51 UTC [frontend] order=14181 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 11:15:51 UTC [frontend] order=14181 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:15:51 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 14181 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ9)
2026-12-15 11:15:51 UTC [frontend] order=14181 INVOICE_SKIPPED INFO Order 14181 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 11:15:52 UTC [frontend] order=14182 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:52 UTC [frontend] order=14182 PUSH_JOB_STARTED INFO Order 14182 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:52 UTC [frontend] order=14182 PUSH_SENDING INFO Order 14182 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14182 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:52 UTC [frontend] ORDER_CREATED INFO Order 14182 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:52 UTC [frontend] order=14182 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:52 UTC [frontend] order=14182 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:52 UTC [frontend] order=14182 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:52 UTC [frontend] order=14182 INVOICE_QUEUED INFO Order 14182 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:52 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14182 made for order 14182. (square ref INV18)
2026-12-15 11:15:52 UTC [frontend] order=14183 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:52 UTC [frontend] order=14183 PUSH_JOB_STARTED INFO Order 14183 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:52 UTC [frontend] order=14183 PUSH_SENDING INFO Order 14183 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14183 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:52 UTC [frontend] ORDER_CREATED INFO Order 14183 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:52 UTC [frontend] order=14183 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:52 UTC [frontend] order=14183 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:52 UTC [frontend] order=14183 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:52 UTC [frontend] order=14183 INVOICE_QUEUED INFO Order 14183 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:52 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14183 made for order 14183. (square ref INV19)
2026-12-15 11:15:53 UTC [frontend] order=14183 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:15:53 UTC [frontend] INVOICE_CANCELLED INFO Square invoice WC-14183 cancelled for order 14183. (square ref INV19)
2026-12-15 11:15:53 UTC [frontend] order=14184 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:53 UTC [frontend] order=14184 PUSH_JOB_STARTED INFO Order 14184 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:53 UTC [frontend] order=14184 PUSH_SENDING INFO Order 14184 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14184 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:53 UTC [frontend] ORDER_CREATED INFO Order 14184 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:53 UTC [frontend] order=14184 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:53 UTC [frontend] order=14184 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:53 UTC [frontend] order=14184 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:53 UTC [frontend] order=14184 INVOICE_QUEUED INFO Order 14184 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:53 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14184 made for order 14184. (square ref INV20)
2026-12-15 11:15:53 UTC [frontend] order=14184 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:15:54 UTC [frontend] order=14185 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:54 UTC [frontend] order=14185 PUSH_JOB_STARTED INFO Order 14185 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:54 UTC [frontend] order=14185 PUSH_SENDING INFO Order 14185 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14185 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:54 UTC [frontend] ORDER_CREATED INFO Order 14185 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:54 UTC [frontend] order=14185 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:54 UTC [frontend] order=14185 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:54 UTC [frontend] order=14185 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:54 UTC [frontend] order=14185 INVOICE_QUEUED INFO Order 14185 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:54 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14185 made for order 14185. (square ref INV21)
2026-12-15 11:15:54 UTC [frontend] order=14185 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:15:55 UTC [frontend] order=14185 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:15:55 UTC [frontend] order=14185 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:15:55 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14185. (square ref SQ1)
2026-12-15 11:15:55 UTC [frontend] order=14185 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:15:55 UTC [frontend] order=14185 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:15:55 UTC [frontend] order=14185 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:15:55 UTC [frontend] order=14186 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:55 UTC [frontend] order=14187 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:56 UTC [frontend] order=14187 PUSH_JOB_STARTED INFO Order 14187 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:56 UTC [frontend] order=14187 PUSH_SENDING INFO Order 14187 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14187 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:56 UTC [frontend] ORDER_CREATED INFO Order 14187 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:56 UTC [frontend] order=14187 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:56 UTC [frontend] order=14187 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:15:56 UTC [frontend] order=14187 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:15:56 UTC [frontend] order=14187 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 11:15:56 UTC [frontend] order=14187 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 11:15:56 UTC [frontend] order=14187 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:15:56 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 14187 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ1)
2026-12-15 11:15:56 UTC [frontend] order=14187 INVOICE_SKIPPED INFO Order 14187 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 11:15:56 UTC [frontend] order=14187 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:15:56 UTC [frontend] order=14188 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:56 UTC [frontend] order=14188 PUSH_JOB_STARTED INFO Order 14188 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:56 UTC [frontend] order=14188 PUSH_SENDING INFO Order 14188 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14188 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:56 UTC [frontend] ORDER_CREATED INFO Order 14188 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:56 UTC [frontend] order=14188 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:56 UTC [frontend] order=14188 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:56 UTC [frontend] order=14188 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:56 UTC [frontend] order=14188 INVOICE_QUEUED INFO Order 14188 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:57 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14188 made for order 14188. (square ref INV22)
2026-12-15 11:15:57 UTC [frontend] order=14188 INVOICE_QUEUED INFO Order 14188 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:57 UTC [frontend] WEBHOOK_RECEIVED INFO Order event received for order 14159; reading it from Square. (square ref SQ3)
2026-12-15 11:15:57 UTC [frontend] order=14159 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WQMS_Order_Sync::apply_cancellation).
2026-12-15 11:15:57 UTC [frontend] ORDER_PULL_APPLIED INFO Square update applied to order 14159 (version 4). (square ref SQ3)
2026-12-15 11:15:57 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14188-2 made for order 14188. (square ref INV23)
2026-12-15 11:15:57 UTC [frontend] order=14188 MARK_PAID record_payment: square 137.5 recorded (status completed); sending the update to Square.
2026-12-15 11:15:57 UTC [frontend] order=14188 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:15:57 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14188. (square ref SQ1)
2026-12-15 11:15:57 UTC [frontend] order=14188 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:15:57 UTC [frontend] order=14188 MARK_PAID mark_paid: start. Order total 165.00, paid 165, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 137.5 (completed).
2026-12-15 11:15:57 UTC [frontend] order=14188 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:15:58 UTC [frontend] order=14189 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:58 UTC [frontend] order=14189 PUSH_JOB_STARTED INFO Order 14189 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:58 UTC [frontend] order=14189 PUSH_SENDING INFO Order 14189 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14189 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:58 UTC [frontend] ORDER_CREATED INFO Order 14189 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:58 UTC [frontend] order=14189 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:58 UTC [frontend] order=14189 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:58 UTC [frontend] order=14189 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:58 UTC [frontend] order=14189 INVOICE_QUEUED INFO Order 14189 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:58 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14189 made for order 14189. (square ref INV24)
2026-12-15 11:15:58 UTC [frontend] order=14189 MARK_PAID record_payment: other 40 recorded (status completed); sending the update to Square.
2026-12-15 11:15:58 UTC [frontend] order=14189 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:15:58 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14189. (square ref SQ1)
2026-12-15 11:15:58 UTC [frontend] order=14189 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:15:58 UTC [frontend] order=14189 MARK_PAID mark_paid: start. Order total 165.00, paid 67.5, remaining 97.5, already marked: no. Payments: deposit square 27.5 (completed); balance other 40 (completed).
2026-12-15 11:15:58 UTC [frontend] order=14189 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:15:59 UTC [frontend] order=14190 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:15:59 UTC [frontend] order=14190 PUSH_JOB_STARTED INFO Order 14190 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:15:59 UTC [frontend] order=14190 PUSH_SENDING INFO Order 14190 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14190 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:15:59 UTC [frontend] ORDER_CREATED INFO Order 14190 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:15:59 UTC [frontend] order=14190 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:15:59 UTC [frontend] order=14190 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:15:59 UTC [frontend] order=14190 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:15:59 UTC [frontend] order=14190 INVOICE_QUEUED INFO Order 14190 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:15:59 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14190 made for order 14190. (square ref INV25)
2026-12-15 11:16:00 UTC [frontend] order=14191 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:00 UTC [frontend] order=14191 PUSH_JOB_STARTED INFO Order 14191 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:00 UTC [frontend] order=14191 PUSH_SENDING INFO Order 14191 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14191 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:00 UTC [frontend] ORDER_CREATED INFO Order 14191 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:00 UTC [frontend] order=14191 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:00 UTC [frontend] order=14191 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:00 UTC [frontend] order=14191 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:00 UTC [frontend] order=14191 INVOICE_QUEUED INFO Order 14191 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:00 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14191 made for order 14191. (square ref INV26)
2026-12-15 11:16:01 UTC [frontend] order=14192 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:01 UTC [frontend] order=14192 PUSH_JOB_STARTED INFO Order 14192 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:01 UTC [frontend] order=14192 PUSH_SENDING INFO Order 14192 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14192 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:01 UTC [frontend] ORDER_CREATED INFO Order 14192 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:01 UTC [frontend] order=14192 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:01 UTC [frontend] order=14192 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:01 UTC [frontend] order=14192 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:01 UTC [frontend] order=14192 INVOICE_QUEUED INFO Order 14192 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:01 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14192 made for order 14192. (square ref INV27)
2026-12-15 11:16:01 UTC [frontend] INVOICE_CANCELLED INFO Square invoice WC-14192 cancelled for order 14192. (square ref INV27)
2026-12-15 11:16:02 UTC [frontend] order=14193 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:02 UTC [frontend] order=14193 PUSH_JOB_STARTED INFO Order 14193 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:02 UTC [frontend] order=14193 PUSH_SENDING INFO Order 14193 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14193 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:02 UTC [frontend] ORDER_CREATED INFO Order 14193 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:02 UTC [frontend] order=14193 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:02 UTC [frontend] order=14193 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:02 UTC [frontend] order=14193 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:02 UTC [frontend] order=14193 INVOICE_QUEUED INFO Order 14193 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:02 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14193 made for order 14193. (square ref INV28)
2026-12-15 11:16:03 UTC [frontend] order=14193 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:16:03 UTC [frontend] order=14193 INVOICE_LIFECYCLE_ERROR ERROR Order 14193 (store "test-store", environment "sandbox", status "cancelled"): Could not cancel the invoice, attempt 1, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try later.]
2026-12-15 11:16:03 UTC [frontend] INVOICE_CANCELLED INFO Square invoice WC-14193 cancelled for order 14193. (square ref INV28)
2026-12-15 11:16:03 UTC [frontend] order=14194 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:03 UTC [frontend] order=14194 PUSH_JOB_STARTED INFO Order 14194 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:03 UTC [frontend] order=14194 PUSH_SENDING INFO Order 14194 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14194 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:03 UTC [frontend] ORDER_CREATED INFO Order 14194 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:03 UTC [frontend] order=14194 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:03 UTC [frontend] order=14194 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:03 UTC [frontend] order=14194 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:03 UTC [frontend] order=14194 INVOICE_QUEUED INFO Order 14194 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:03 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14194 made for order 14194. (square ref INV29)
2026-12-15 11:16:04 UTC [frontend] order=14194 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:16:04 UTC [frontend] order=14194 INVOICE_LIFECYCLE_ERROR ERROR Order 14194 (store "test-store", environment "sandbox", status "cancelled"): Could not cancel the invoice, attempt 1, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=Not allowed.]
2026-12-15 11:16:04 UTC [frontend] order=14194 INVOICE_LIFECYCLE_ERROR ERROR Order 14194 (store "test-store", environment "sandbox", status "cancelled"): Could not cancel the invoice, attempt 1, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/BAD_REQUEST detail=Not allowed.]
2026-12-15 11:16:04 UTC [frontend] order=14195 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:05 UTC [frontend] order=14195 PUSH_JOB_STARTED INFO Order 14195 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:05 UTC [frontend] order=14195 PUSH_SENDING INFO Order 14195 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14195 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:05 UTC [frontend] ORDER_CREATED INFO Order 14195 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:05 UTC [frontend] order=14195 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:05 UTC [frontend] order=14195 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:05 UTC [frontend] order=14195 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:05 UTC [frontend] order=14195 INVOICE_QUEUED INFO Order 14195 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:05 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14195 made for order 14195. (square ref INV30)
2026-12-15 11:16:05 UTC [frontend] order=14195 INVOICE_QUEUED INFO Order 14195 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:06 UTC [frontend] order=14196 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:06 UTC [frontend] order=14196 PUSH_JOB_STARTED INFO Order 14196 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:06 UTC [frontend] order=14196 PUSH_SENDING INFO Order 14196 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14196 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:06 UTC [frontend] ORDER_CREATED INFO Order 14196 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:06 UTC [frontend] order=14196 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:06 UTC [frontend] order=14196 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:06 UTC [frontend] order=14196 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:06 UTC [frontend] order=14196 INVOICE_QUEUED INFO Order 14196 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:06 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14196 made for order 14196. (square ref INV31)
2026-12-15 11:16:06 UTC [frontend] order=14196 INVOICE_QUEUED INFO Order 14196 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:07 UTC [frontend] order=14197 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:07 UTC [frontend] order=14197 PUSH_JOB_STARTED INFO Order 14197 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:07 UTC [frontend] order=14197 PUSH_SENDING INFO Order 14197 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14197 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:07 UTC [frontend] ORDER_CREATED INFO Order 14197 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:07 UTC [frontend] order=14197 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:07 UTC [frontend] order=14197 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:07 UTC [frontend] order=14197 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:07 UTC [frontend] order=14197 INVOICE_QUEUED INFO Order 14197 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:07 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14197 made for order 14197. (square ref INV32)
2026-12-15 11:16:07 UTC [frontend] order=14197 STATUS_CHANGED Status "processing" -> "cancelled" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:16:07 UTC [frontend] INVOICE_CANCELLED INFO Square invoice WC-14197 cancelled for order 14197. (square ref INV32)
2026-12-15 11:16:07 UTC [frontend] order=14197 STATUS_CHANGED Status "cancelled" -> "processing" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:16:07 UTC [frontend] order=14197 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 11:16 UTC | deposit_meta="27.50" approved_at="1797333367" via="" | sync_state="synced" square_order_id="SQ1" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 11:16:07 UTC [frontend] order=14197 CATERING_UNCOVERED_TRANSITION WARNING Order 14197 (store "test-store", environment "sandbox", status "processing"): Moved from "cancelled" to Preparing. Only Pending Payment or On Hold trigger the Square push, so this order was NOT sent to Square. Use "Send to Square".
2026-12-15 11:16:07 UTC [frontend] order=14197 INVOICE_QUEUED INFO Order 14197 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:08 UTC [frontend] order=14197 PUSH_JOB_STARTED INFO Order 14197 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:08 UTC [frontend] order=14197 PUSH_JOB_SKIPPED WARNING Order 14197 (store "test-store", environment "sandbox", status "processing"): Square push job did nothing: order sync on=yes, order found=yes, syncable=yes, already in Square=yes.
2026-12-15 11:16:08 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14197-2 made for order 14197. (square ref INV33)
2026-12-15 11:16:09 UTC [frontend] order=14200 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:09 UTC [frontend] order=14200 PUSH_INLINE INFO Order 14200 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:16:09 UTC [frontend] order=14200 PUSH_JOB_STARTED INFO Order 14200 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:09 UTC [frontend] order=14200 PUSH_SENDING INFO Order 14200 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14200 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:09 UTC [frontend] ORDER_CREATED INFO Order 14200 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:09 UTC [frontend] order=14200 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:09 UTC [frontend] order=14200 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:09 UTC [frontend] order=14200 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:09 UTC [frontend] order=14200 INVOICE_QUEUED INFO Order 14200 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:09 UTC [frontend] order=14200 INVOICE_INLINE INFO Order 14200 (store "test-store", environment "sandbox", status "processing"): Making the Square invoice now, in the same request.
2026-12-15 11:16:09 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14200 made for order 14200. (square ref INV34)
2026-12-15 11:16:09 UTC [frontend] order=14200 INVOICE_JOB_SKIPPED INFO Order 14200 (store "test-store", environment "sandbox", status "processing"): Square invoice job did nothing: The order already has a Square invoice.
2026-12-15 11:16:09 UTC [frontend] order=14201 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:09 UTC [frontend] order=14201 PUSH_INLINE INFO Order 14201 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:16:10 UTC [frontend] order=14201 PUSH_JOB_STARTED INFO Order 14201 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:10 UTC [frontend] order=14201 PUSH_SENDING INFO Order 14201 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14201 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:10 UTC [frontend] ORDER_CREATED INFO Order 14201 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:10 UTC [frontend] order=14201 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:10 UTC [frontend] order=14201 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:16:10 UTC [frontend] order=14201 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:16:10 UTC [frontend] order=14201 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 11:16:10 UTC [frontend] order=14201 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 11:16:10 UTC [frontend] order=14201 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:16:10 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 14201 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ1)
2026-12-15 11:16:10 UTC [frontend] order=14201 INVOICE_SKIPPED INFO Order 14201 (store "test-store", environment "sandbox", status "processing"): No Square invoice: Nothing is owed, so no invoice is needed.
2026-12-15 11:16:10 UTC [frontend] order=14202 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:10 UTC [frontend] order=14202 PUSH_INLINE INFO Order 14202 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:16:10 UTC [frontend] order=14202 PUSH_JOB_STARTED INFO Order 14202 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:10 UTC [frontend] order=14202 PUSH_SENDING INFO Order 14202 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14202 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:10 UTC [frontend] ORDER_CREATED INFO Order 14202 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:10 UTC [frontend] order=14202 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:10 UTC [frontend] order=14202 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:10 UTC [frontend] order=14202 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:10 UTC [frontend] order=14203 CONFIRM Confirming via "deposit": moving Pending Payment to Preparing.
2026-12-15 11:16:10 UTC [frontend] order=14203 ON_PREPARING_ENTERED The Preparing hook ran for this catering order.
2026-12-15 11:16:10 UTC [frontend] order=14203 CATERING_PREPARING INFO Order 14203 (store "test-store", environment "sandbox", status "processing"): Catering order reached Preparing (confirmed via "deposit"). Order sync on: yes. Store found: yes.
2026-12-15 11:16:10 UTC [frontend] order=14203 PUSH_INLINE INFO Order 14203 (store "test-store", environment "sandbox", status "processing"): Sending to Square now, in the same request.
2026-12-15 11:16:10 UTC [frontend] order=14203 PUSH_JOB_STARTED INFO Order 14203 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:10 UTC [frontend] order=14203 PUSH_SENDING INFO Order 14203 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14203 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:11 UTC [frontend] ORDER_CREATED INFO Order 14203 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:11 UTC [frontend] order=14203 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:11 UTC [frontend] order=14203 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:11 UTC [frontend] order=14203 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:11 UTC [frontend] order=14203 INVOICE_QUEUED INFO Order 14203 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:11 UTC [frontend] order=14203 INVOICE_INLINE INFO Order 14203 (store "test-store", environment "sandbox", status "processing"): Making the Square invoice now, in the same request.
2026-12-15 11:16:11 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14203 made for order 14203. (square ref INV35)
2026-12-15 11:16:11 UTC [frontend] order=14203 STATUS_CHANGED Status "pending" -> "processing" (caused by WQMS_Catering_Payment::confirm).
2026-12-15 11:16:11 UTC [frontend] order=14203 SNAPSHOT_AT_PREPARING status=processing | catering=yes | store_id="test-store" store_found=yes | env_site=sandbox env_on_order="sandbox" | order_sync=yes | link=yes | customers=no | conn_status=connected conn_location=set conn_merchant=set conn_token_expires=2027-01-04 11:16 UTC | deposit_meta="27.50" approved_at="1797333370" via="deposit" | sync_state="synced" square_order_id="SQ1" sync_error="" | as_available=yes as_enqueue_async=yes | DISABLE_WP_CRON=no | on_preparing_hooked(pending)=yes on_preparing_hooked(on-hold)=yes
2026-12-15 11:16:11 UTC [frontend] order=14203 PULL_NO_CHANGE Square shows the pickup as "RESERVED" and the order is "processing": it is already there or further on, so nothing changed.
2026-12-15 11:16:11 UTC [frontend] order=14203 STATUS_CHANGED Status "processing" -> "prepared" (caused by WQMS_Order_Sync::apply_active_state).
2026-12-15 11:16:11 UTC [frontend] order=14203 MARK_PAID record_payment: cash 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:16:11 UTC [frontend] order=14203 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:16:11 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14203. (square ref SQ1)
2026-12-15 11:16:11 UTC [frontend] order=14203 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:16:11 UTC [frontend] order=14203 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 11:16:11 UTC [frontend] order=14203 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:16:11 UTC [frontend] order=14203 STATUS_CHANGED Status "prepared" -> "completed" (caused by WQMS_Order_Sync::apply_active_state).
2026-12-15 11:16:12 UTC [frontend] order=14204 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:12 UTC [frontend] order=14204 PUSH_JOB_STARTED INFO Order 14204 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:12 UTC [frontend] order=14204 PUSH_SENDING INFO Order 14204 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14204 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:12 UTC [frontend] ORDER_CREATED INFO Order 14204 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:12 UTC [frontend] order=14204 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:12 UTC [frontend] order=14204 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:12 UTC [frontend] order=14204 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:12 UTC [frontend] order=14204 INVOICE_QUEUED INFO Order 14204 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:12 UTC [frontend] order=14204 INVOICE_CUSTOMER_NO_PHONE INFO Order 14204 (store "test-store", environment "sandbox", status "processing"): Square did not accept the phone number on the order, so the Square customer is made without it (the invoice goes by email).
2026-12-15 11:16:12 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14204 made for order 14204. (square ref INV36)
2026-12-15 11:16:12 UTC [frontend] order=14205 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:13 UTC [frontend] order=14205 PUSH_JOB_STARTED INFO Order 14205 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:13 UTC [frontend] order=14205 PUSH_SENDING INFO Order 14205 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14205 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:13 UTC [frontend] ORDER_CREATED INFO Order 14205 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:13 UTC [frontend] order=14205 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:13 UTC [frontend] order=14205 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:13 UTC [frontend] order=14205 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:13 UTC [frontend] order=14205 INVOICE_QUEUED INFO Order 14205 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:13 UTC [frontend] order=14205 INVOICE_ERROR_DETAIL ERROR Order 14205 (store "test-store", environment "sandbox", status "processing"): Invoice step "find the customer in Square" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/INVALID_EMAIL_ADDRESS detail=Bad email.]
2026-12-15 11:16:13 UTC [frontend] INVOICE_FAILED ERROR Square invoice (find the customer in Square) for order 14205 stopped (fail): INVALID_REQUEST_ERROR/INVALID_EMAIL_ADDRESS Bad email.
2026-12-15 11:16:13 UTC [frontend] order=14206 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:13 UTC [frontend] order=14206 PUSH_JOB_STARTED INFO Order 14206 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:13 UTC [frontend] order=14206 PUSH_SENDING INFO Order 14206 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14206 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:13 UTC [frontend] ORDER_CREATED INFO Order 14206 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:14 UTC [frontend] order=14206 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:14 UTC [frontend] order=14206 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:14 UTC [frontend] order=14206 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:14 UTC [frontend] order=14206 INVOICE_QUEUED INFO Order 14206 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:14 UTC [frontend] order=14206 INVOICE_ERROR_DETAIL ERROR Order 14206 (store "test-store", environment "sandbox", status "processing"): Invoice step "settle the pickup ticket" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try later.]
2026-12-15 11:16:14 UTC [frontend] INVOICE_RETRY WARNING Square invoice (settle the pickup ticket) for order 14206 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Try later.
2026-12-15 11:16:14 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14206 made for order 14206. (square ref INV37)
2026-12-15 11:16:14 UTC [frontend] order=14207 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:14 UTC [frontend] order=14207 PUSH_JOB_STARTED INFO Order 14207 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:14 UTC [frontend] order=14207 PUSH_SENDING INFO Order 14207 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14207 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:14 UTC [frontend] ORDER_CREATED INFO Order 14207 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:14 UTC [frontend] order=14207 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:14 UTC [frontend] order=14207 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:14 UTC [frontend] order=14207 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:14 UTC [frontend] order=14207 INVOICE_QUEUED INFO Order 14207 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:14 UTC [frontend] order=14207 INVOICE_ERROR_DETAIL ERROR Order 14207 (store "test-store", environment "sandbox", status "processing"): Invoice step "create the invoice" attempt 1 failed, decision=retry. code=wqms_api_error http=500 message=Square rejected the request. square_errors=[API_ERROR/INTERNAL_SERVER_ERROR detail=Try later.]
2026-12-15 11:16:14 UTC [frontend] INVOICE_RETRY WARNING Square invoice (create the invoice) for order 14207 failed on attempt 1; retrying in 60s: API_ERROR/INTERNAL_SERVER_ERROR Try later.
2026-12-15 11:16:14 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14207 made for order 14207. (square ref INV38)
2026-12-15 11:16:15 UTC [frontend] order=14208 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:15 UTC [frontend] order=14208 PUSH_JOB_STARTED INFO Order 14208 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:15 UTC [frontend] order=14208 PUSH_SENDING INFO Order 14208 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14208 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:15 UTC [frontend] ORDER_CREATED INFO Order 14208 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:15 UTC [frontend] order=14208 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:15 UTC [frontend] order=14208 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:15 UTC [frontend] order=14208 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:15 UTC [frontend] order=14208 INVOICE_QUEUED INFO Order 14208 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:15 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14208 made for order 14208. (square ref INV39)
2026-12-15 11:16:15 UTC [frontend] order=14209 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:15 UTC [frontend] order=14209 PUSH_JOB_STARTED INFO Order 14209 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:15 UTC [frontend] order=14209 PUSH_SENDING INFO Order 14209 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14209 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:15 UTC [frontend] ORDER_CREATED INFO Order 14209 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:15 UTC [frontend] order=14209 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:15 UTC [frontend] order=14209 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:15 UTC [frontend] order=14209 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:15 UTC [frontend] order=14209 INVOICE_QUEUED INFO Order 14209 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:16 UTC [frontend] order=14209 INVOICE_ERROR_DETAIL ERROR Order 14209 (store "test-store", environment "sandbox", status "processing"): Invoice step "settle the pickup ticket" attempt 1 failed, decision=fail. code=wqms_api_error http=400 message=Square rejected the request. square_errors=[INVALID_REQUEST_ERROR/ORDER_TOTAL_MISMATCH detail=No.]
2026-12-15 11:16:16 UTC [frontend] INVOICE_FAILED ERROR Square invoice (settle the pickup ticket) for order 14209 stopped (fail): INVALID_REQUEST_ERROR/ORDER_TOTAL_MISMATCH No.
2026-12-15 11:16:16 UTC [frontend] order=14210 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:16 UTC [frontend] order=14210 PUSH_JOB_STARTED INFO Order 14210 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:16 UTC [frontend] order=14210 PUSH_SENDING INFO Order 14210 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14210", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:16 UTC [frontend] ORDER_CREATED INFO Order 14210 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:16 UTC [frontend] order=14210 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:16 UTC [frontend] order=14210 MARK_PAID mark_paid: start. Order total 110.00, paid 0, remaining 110, already marked: no. Payments: none.
2026-12-15 11:16:16 UTC [frontend] order=14210 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:16 UTC [frontend] order=14210 INVOICE_QUEUED INFO Order 14210 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:16 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14210 made for order 14210. (square ref INV40)
2026-12-15 11:16:16 UTC [frontend] order=14211 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:16 UTC [frontend] order=14211 PUSH_JOB_STARTED INFO Order 14211 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:17 UTC [frontend] order=14211 PUSH_SENDING INFO Order 14211 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14211 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:17 UTC [frontend] ORDER_CREATED INFO Order 14211 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:17 UTC [frontend] order=14211 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:17 UTC [frontend] order=14211 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:17 UTC [frontend] order=14211 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:17 UTC [frontend] order=14211 INVOICE_QUEUED INFO Order 14211 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:17 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14211 made for order 14211. (square ref INV41)
2026-12-15 11:16:17 UTC [frontend] INVOICE_UNPAID_AT_PICKUP WARNING Order 14211 was picked up with its Square invoice still unpaid.
2026-12-15 11:16:17 UTC [frontend] order=14211 STATUS_CHANGED Status "processing" -> "completed" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:16:17 UTC [frontend] order=14213 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:17 UTC [frontend] order=14213 PUSH_JOB_STARTED INFO Order 14213 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:17 UTC [frontend] order=14213 PUSH_SENDING INFO Order 14213 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14213 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:17 UTC [frontend] ORDER_CREATED INFO Order 14213 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:17 UTC [frontend] order=14213 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:17 UTC [frontend] order=14213 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:17 UTC [frontend] order=14213 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:17 UTC [frontend] order=14213 INVOICE_QUEUED INFO Order 14213 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:17 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14213 made for order 14213. (square ref INV42)
2026-12-15 11:16:18 UTC [frontend] order=14213 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:16:18 UTC [frontend] order=14213 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:16:18 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14213. (square ref SQ1)
2026-12-15 11:16:18 UTC [frontend] order=14213 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:16:18 UTC [frontend] order=14213 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:16:18 UTC [frontend] order=14213 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:16:18 UTC [frontend] order=14213 STATUS_CHANGED Status "processing" -> "completed" (caused by WooCommerce / another plugin / the dropdown).
2026-12-15 11:16:18 UTC [frontend] order=14214 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:18 UTC [frontend] order=14214 PUSH_JOB_STARTED INFO Order 14214 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:18 UTC [frontend] order=14214 PUSH_SENDING INFO Order 14214 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14214 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:18 UTC [frontend] ORDER_CREATED INFO Order 14214 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:18 UTC [frontend] order=14214 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:18 UTC [frontend] order=14214 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:18 UTC [frontend] order=14214 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:18 UTC [frontend] order=14214 INVOICE_QUEUED INFO Order 14214 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:18 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14214 made for order 14214. (square ref INV43)
2026-12-15 11:16:18 UTC [frontend] order=14214 PULL_NO_CHANGE Square shows the pickup as "COMPLETED" but the order still owes a balance, so it stays "processing" until that is paid.
2026-12-15 11:16:18 UTC [frontend] INVOICE_UNPAID_AT_PICKUP WARNING Order 14214 was marked Picked up in Square with its invoice unpaid: held, not completed.
2026-12-15 11:16:18 UTC [frontend] order=14214 PULL_NO_CHANGE Square shows the pickup as "COMPLETED" but the order still owes a balance, so it stays "processing" until that is paid.
2026-12-15 11:16:18 UTC [frontend] INVOICE_UNPAID_AT_PICKUP WARNING Order 14214 was marked Picked up in Square with its invoice unpaid: held, not completed.
2026-12-15 11:16:18 UTC [frontend] order=14214 PULL_NO_CHANGE Square shows the pickup as "COMPLETED" but the order still owes a balance, so it stays "processing" until that is paid.
2026-12-15 11:16:18 UTC [frontend] INVOICE_UNPAID_AT_PICKUP WARNING Order 14214 was marked Picked up in Square with its invoice unpaid: held, not completed.
2026-12-15 11:16:19 UTC [frontend] order=14214 STATUS_CHANGED Status "processing" -> "completed" (caused by WQMS_Order_Sync::complete_held).
2026-12-15 11:16:19 UTC [frontend] order=14214 MARK_PAID record_payment: cash 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:16:19 UTC [frontend] order=14214 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:16:19 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14214. (square ref SQ1)
2026-12-15 11:16:19 UTC [frontend] order=14214 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:16:19 UTC [frontend] order=14214 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance cash 82.5 (completed).
2026-12-15 11:16:19 UTC [frontend] order=14214 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:16:19 UTC [frontend] order=14215 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:20 UTC [frontend] order=14216 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:20 UTC [frontend] order=14216 PUSH_JOB_STARTED INFO Order 14216 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:20 UTC [frontend] order=14216 PUSH_SENDING INFO Order 14216 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14216 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:20 UTC [frontend] ORDER_CREATED INFO Order 14216 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:20 UTC [frontend] order=14216 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:20 UTC [frontend] order=14216 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:20 UTC [frontend] order=14216 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:20 UTC [frontend] order=14216 INVOICE_QUEUED INFO Order 14216 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:20 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14216 made for order 14216. (square ref INV44)
2026-12-15 11:16:20 UTC [frontend] order=14217 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:21 UTC [frontend] order=14218 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:21 UTC [frontend] order=14219 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:21 UTC [frontend] order=14219 PUSH_JOB_STARTED INFO Order 14219 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:21 UTC [frontend] order=14219 PUSH_SENDING INFO Order 14219 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14219 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:21 UTC [frontend] ORDER_CREATED INFO Order 14219 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:21 UTC [frontend] order=14219 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:21 UTC [frontend] order=14219 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:21 UTC [frontend] order=14219 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:21 UTC [frontend] order=14219 INVOICE_QUEUED INFO Order 14219 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:21 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14219 made for order 14219. (square ref INV45)
2026-12-15 11:16:22 UTC [frontend] order=14220 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:22 UTC [frontend] order=14220 PUSH_JOB_STARTED INFO Order 14220 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:22 UTC [frontend] order=14220 PUSH_SENDING INFO Order 14220 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14220 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:22 UTC [frontend] ORDER_CREATED INFO Order 14220 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:22 UTC [frontend] order=14220 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:22 UTC [frontend] order=14220 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:22 UTC [frontend] order=14220 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:22 UTC [frontend] order=14221 PUSH_JOB_STARTED INFO Order 14221 (store "test-store", environment "sandbox", status "prepared"): Square push job started (attempt 1).
2026-12-15 11:16:22 UTC [frontend] order=14221 PUSH_SENDING INFO Order 14221 (store "test-store", environment "sandbox", status "prepared"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14221 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:22 UTC [frontend] ORDER_CREATED INFO Order 14221 sent to Square as SQ2. (square ref SQ2)
2026-12-15 11:16:22 UTC [frontend] order=14221 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:22 UTC [frontend] order=14221 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:22 UTC [frontend] order=14221 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:22 UTC [frontend] order=14222 PUSH_JOB_STARTED INFO Order 14222 (store "test-store", environment "sandbox", status "completed"): Square push job started (attempt 1).
2026-12-15 11:16:22 UTC [frontend] order=14222 PUSH_SENDING INFO Order 14222 (store "test-store", environment "sandbox", status "completed"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14222 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:22 UTC [frontend] ORDER_CREATED INFO Order 14222 sent to Square as SQ3. (square ref SQ3)
2026-12-15 11:16:22 UTC [frontend] order=14222 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:22 UTC [frontend] order=14222 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:22 UTC [frontend] order=14222 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:23 UTC [frontend] order=14223 PUSH_JOB_STARTED INFO Order 14223 (store "test-store", environment "sandbox", status "on-hold"): Square push job started (attempt 1).
2026-12-15 11:16:23 UTC [frontend] order=14223 PUSH_SENDING INFO Order 14223 (store "test-store", environment "sandbox", status "on-hold"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14223 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:23 UTC [frontend] ORDER_CREATED INFO Order 14223 sent to Square as SQ4. (square ref SQ4)
2026-12-15 11:16:23 UTC [frontend] order=14223 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:23 UTC [frontend] order=14223 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:23 UTC [frontend] order=14223 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:23 UTC [frontend] order=14224 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:24 UTC [frontend] order=14225 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:24 UTC [frontend] order=14225 PUSH_JOB_STARTED INFO Order 14225 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:24 UTC [frontend] order=14225 PUSH_SENDING INFO Order 14225 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14225 RCPT Xy12", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:24 UTC [frontend] ORDER_CREATED INFO Order 14225 sent to Square as SQ5. (square ref SQ5)
2026-12-15 11:16:24 UTC [frontend] order=14225 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:24 UTC [frontend] order=14225 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 110 (completed).
2026-12-15 11:16:24 UTC [frontend] order=14225 MARK_PAID mark_paid: every payment went through Square online; closing the order with a full discount.
2026-12-15 11:16:24 UTC [frontend] order=14225 MARK_PAID mark_paid (all online): Square order read: ok; state=OPEN, version=1, total=11000, tenders=0.
2026-12-15 11:16:24 UTC [frontend] order=14225 MARK_PAID mark_paid (all online): 100% discount applied, Square total is now 11000 (needs to be 0).
2026-12-15 11:16:24 UTC [frontend] order=14225 MARK_PAID mark_paid (all online): FAILED, the full discount did not bring the Square order total to zero.
2026-12-15 11:16:24 UTC [frontend] CATERING_MARK_PAID_FAILED WARNING Order 14225 could not be marked paid in Square: the full discount did not bring the Square order total to zero. (square ref SQ5)
2026-12-15 11:16:24 UTC [frontend] order=14226 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:24 UTC [frontend] order=14226 PUSH_SENDING INFO Order 14226 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=2, metadata_entries=5 (Square max 10), ticket_name="#14226 PAID ONLINE", total=26.95 AUD, customer_linked=no.
2026-12-15 11:16:24 UTC [frontend] ORDER_CREATED INFO Order 14226 sent to Square as SQ6. (square ref SQ6)
2026-12-15 11:16:24 UTC [frontend] order=14131 INVOICE_QUEUED INFO Order 14131 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:25 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14220 made for order 14220. (square ref INV46)
2026-12-15 11:16:25 UTC [frontend] order=14227 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:25 UTC [frontend] order=14227 PUSH_JOB_STARTED INFO Order 14227 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:25 UTC [frontend] order=14227 PUSH_SENDING INFO Order 14227 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14227 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:25 UTC [frontend] ORDER_CREATED INFO Order 14227 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:25 UTC [frontend] order=14227 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:25 UTC [frontend] order=14227 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:25 UTC [frontend] order=14227 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:25 UTC [frontend] order=14227 INVOICE_QUEUED INFO Order 14227 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:25 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14227 made for order 14227. (square ref INV47)
2026-12-15 11:16:26 UTC [frontend] order=14228 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:26 UTC [frontend] order=14228 PUSH_JOB_STARTED INFO Order 14228 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:26 UTC [frontend] order=14228 PUSH_SENDING INFO Order 14228 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14228 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:26 UTC [frontend] ORDER_CREATED INFO Order 14228 sent to Square as SQ5. (square ref SQ5)
2026-12-15 11:16:26 UTC [frontend] order=14228 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:26 UTC [frontend] order=14228 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:26 UTC [frontend] order=14228 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:26 UTC [frontend] order=14228 INVOICE_QUEUED INFO Order 14228 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:26 UTC [frontend] order=14229 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:26 UTC [frontend] order=14229 PUSH_JOB_STARTED INFO Order 14229 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:26 UTC [frontend] order=14229 PUSH_SENDING INFO Order 14229 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14229 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:26 UTC [frontend] ORDER_CREATED INFO Order 14229 sent to Square as SQ6. (square ref SQ6)
2026-12-15 11:16:26 UTC [frontend] order=14229 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:26 UTC [frontend] order=14229 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:26 UTC [frontend] order=14229 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:26 UTC [frontend] order=14229 INVOICE_QUEUED INFO Order 14229 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:27 UTC [frontend] order=14230 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:27 UTC [frontend] order=14230 PUSH_JOB_STARTED INFO Order 14230 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:27 UTC [frontend] order=14230 PUSH_SENDING INFO Order 14230 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14230 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:27 UTC [frontend] ORDER_CREATED INFO Order 14230 sent to Square as SQ1. (square ref SQ1)
2026-12-15 11:16:27 UTC [frontend] order=14230 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:27 UTC [frontend] order=14230 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:27 UTC [frontend] order=14230 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:27 UTC [frontend] order=14230 INVOICE_QUEUED INFO Order 14230 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:28 UTC [frontend] order=14231 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:28 UTC [frontend] order=14231 PUSH_JOB_STARTED INFO Order 14231 (store "test-store-b", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:28 UTC [frontend] order=14231 PUSH_SENDING INFO Order 14231 (store "test-store-b", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-B, merchant=MERCHANT-B, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14231 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:28 UTC [frontend] ORDER_CREATED INFO Order 14231 sent to Square as SQ2. (square ref SQ2)
2026-12-15 11:16:28 UTC [frontend] order=14231 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:28 UTC [frontend] order=14231 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:28 UTC [frontend] order=14231 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:28 UTC [frontend] order=14231 INVOICE_QUEUED INFO Order 14231 (store "test-store-b", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:28 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14230 made for order 14230. (square ref INV48)
2026-12-15 11:16:28 UTC [frontend] INVOICE_CREATED INFO Square invoice WC-14231 made for order 14231. (square ref INV49)
2026-12-15 11:16:28 UTC [frontend] order=14231 MARK_PAID record_payment: square 82.5 recorded (status completed); sending the update to Square.
2026-12-15 11:16:28 UTC [frontend] order=14231 MARK_PAID do_catering_update: start (attempt 1).
2026-12-15 11:16:28 UTC [frontend] CATERING_UPDATED INFO Catering figures sent to Square for order 14231. (square ref SQ2)
2026-12-15 11:16:28 UTC [frontend] order=14231 MARK_PAID do_catering_update: figures and note sent; checking whether to mark the order paid.
2026-12-15 11:16:28 UTC [frontend] order=14231 MARK_PAID mark_paid: start. Order total 110.00, paid 110, remaining 0, already marked: no. Payments: deposit square 27.5 (completed); balance square 82.5 (completed).
2026-12-15 11:16:28 UTC [frontend] order=14231 MARK_PAID mark_paid: stopped, the order has a Square invoice; its payment is recorded on the invoice in Square.
2026-12-15 11:16:28 UTC [frontend] order=14232 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:28 UTC [frontend] order=14232 PUSH_JOB_STARTED INFO Order 14232 (store "test-store-b", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:28 UTC [frontend] order=14232 PUSH_SENDING INFO Order 14232 (store "test-store-b", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-B, merchant=MERCHANT-B, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14232 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:29 UTC [frontend] ORDER_CREATED INFO Order 14232 sent to Square as SQ9. (square ref SQ9)
2026-12-15 11:16:29 UTC [frontend] order=14232 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:29 UTC [frontend] order=14232 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:29 UTC [frontend] order=14232 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:29 UTC [frontend] order=14232 INVOICE_SKIPPED INFO Order 14232 (store "test-store-b", environment "sandbox", status "processing"): No Square invoice: Invoices are not switched on for this order's store.
2026-12-15 11:16:29 UTC [frontend] order=14233 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:29 UTC [frontend] order=14233 PUSH_JOB_STARTED INFO Order 14233 (store "test-store", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:29 UTC [frontend] order=14233 PUSH_SENDING INFO Order 14233 (store "test-store", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-TEST, merchant=MERCHANT-TEST, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14233 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:29 UTC [frontend] ORDER_CREATED INFO Order 14233 sent to Square as SQ10. (square ref SQ10)
2026-12-15 11:16:29 UTC [frontend] order=14233 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:29 UTC [frontend] order=14233 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:29 UTC [frontend] order=14233 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:29 UTC [frontend] order=14233 INVOICE_QUEUED INFO Order 14233 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:30 UTC [frontend] order=14234 ON_PREPARING_IGNORED The Preparing hook ran but the order is not a catering order (no _wqms_catering = yes flag), so nothing was sent to Square.
2026-12-15 11:16:30 UTC [frontend] order=14234 PUSH_JOB_STARTED INFO Order 14234 (store "test-store-b", environment "sandbox", status "processing"): Square push job started (attempt 1).
2026-12-15 11:16:30 UTC [frontend] order=14234 PUSH_SENDING INFO Order 14234 (store "test-store-b", environment "sandbox", status "processing"): Calling Square CreateOrder: location=LOC-B, merchant=MERCHANT-B, line_items=1, metadata_entries=10 (Square max 10), ticket_name="[CATERING] #14234 RCPT wHEa", total=110.00 AUD, customer_linked=no.
2026-12-15 11:16:30 UTC [frontend] ORDER_CREATED INFO Order 14234 sent to Square as SQ11. (square ref SQ11)
2026-12-15 11:16:30 UTC [frontend] order=14234 MARK_PAID do_push: order created in Square; checking whether to mark it paid.
2026-12-15 11:16:30 UTC [frontend] order=14234 MARK_PAID mark_paid: start. Order total 110.00, paid 27.5, remaining 82.5, already marked: no. Payments: deposit square 27.5 (completed).
2026-12-15 11:16:30 UTC [frontend] order=14234 MARK_PAID mark_paid: stopped, there is still an amount remaining here, so the order is not paid in full.
2026-12-15 11:16:30 UTC [frontend] order=14234 INVOICE_QUEUED INFO Order 14234 (store "test-store-b", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:30 UTC [frontend] order=14131 INVOICE_QUEUED INFO Order 14131 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:30 UTC [frontend] order=14143 INVOICE_QUEUED INFO Order 14143 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:30 UTC [frontend] order=14146 INVOICE_QUEUED INFO Order 14146 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:30 UTC [frontend] order=14148 INVOICE_QUEUED INFO Order 14148 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:30 UTC [frontend] order=14149 INVOICE_QUEUED INFO Order 14149 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:30 UTC [frontend] order=14151 INVOICE_QUEUED INFO Order 14151 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:30 UTC [frontend] order=14152 INVOICE_QUEUED INFO Order 14152 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:30 UTC [frontend] order=14153 INVOICE_QUEUED INFO Order 14153 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:30 UTC [frontend] order=14157 INVOICE_QUEUED INFO Order 14157 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:30 UTC [frontend] order=14160 INVOICE_QUEUED INFO Order 14160 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:30 UTC [frontend] order=14174 INVOICE_QUEUED INFO Order 14174 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:30 UTC [frontend] order=14195 INVOICE_QUEUED INFO Order 14195 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:30 UTC [frontend] order=14196 INVOICE_QUEUED INFO Order 14196 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:30 UTC [frontend] order=14202 INVOICE_QUEUED INFO Order 14202 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:30 UTC [frontend] order=14205 INVOICE_QUEUED INFO Order 14205 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:30 UTC [frontend] order=14209 INVOICE_QUEUED INFO Order 14209 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:30 UTC [frontend] order=14228 INVOICE_QUEUED INFO Order 14228 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:30 UTC [frontend] order=14229 INVOICE_QUEUED INFO Order 14229 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
2026-12-15 11:16:30 UTC [frontend] order=14233 INVOICE_QUEUED INFO Order 14233 (store "test-store", environment "sandbox", status "processing"): Square invoice queued.
