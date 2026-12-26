# Shipment statuses and allowed transitions

Source: the existing admin's "Shipment Status Management" page, read on 2026-12-26 (read-only).
This is the reference for Phase 2. "Next (web)" = statuses an admin may move the shipment to from the web;
"Next (app)" = what the courier app may move it to ("-" = none). The new system keeps its own tables; ids are kept so old exports map 1:1.

Shortcuts: PD Pickup Done · WR Warehouse Received · OFD Out For Delivery · SD Success Delivery · TS Time Scheduled · UD Un-Delivered ·
RW Returned to warehouse · RC Return Closing · DW Dispatch to Warehouse · DS Dispatch to shipper · CS Under Customer Service Review ·
HOLD Hold (Follow with Shipper) · RCP Returned & Cost Paid · REF Refused Received & Payment · TSL Time scheduled line · WRR Warehouse received (retry)

| Id | English | Arabic | Next (web) | Next (app) | Reasons | Photo | Notify |
|---|---|---|---|---|---|---|---|
| 1 | Pickup Request | طلب بيك أب | PD, Pickup Assignment | PD | – | no | no |
| 2 | Pickup Done | تم استلام البيك أب | WR, OFD, Cancelled | WR, OFD | – | no | no |
| 3 | Warehouse Received | تم الاستلام في المخزن | OFD, DW, Cancelled, TSL | same | – | no | no |
| 4 | Out For Delivery | قيد التوصيل | PD, OFD, SD, TS, UD, Replacement, Partial Delivery, Cancelled, RCP, Cargo Receiving, REF, HOLD, TSL | SD, TS, UD, Replacement, Partial, Cancelled, RCP, Cargo Receiving, REF, HOLD, TSL | – | no | push |
| 5 | Success Delivery | تسليم ناجح | SD, Replacement | – | – | optional | push |
| 6 | Time Scheduled | شحنة مؤجلة | OFD, TS, UD, Cancelled, TSL | same | Client request (45), line scheduled (46) | optional | push+WhatsApp |
| 7 | Returned to warehouse | تم الارتجاع للمخزن | RW, DS, HOLD, Integration Returns, CS, رواكد | same | – | no | no |
| 8 | Return Closing | تقفيل مرتجع | DS | DS | – | no | push |
| 13 | Un-Delivered | فشل التسليم | OFD, SD, RW, RC, UD, DS, WRR, HOLD, CS | OFD, RW, RC, HOLD | Wrong Number, Escaped Consignee, Pricing Problem, Delay of Shipping, Duplicated Order, Damaged Packaging, mobile closed, No Answer, Wrong Address, Un-Clear Address, Problem in appointment, Un-Covered Area, Canceled by phone | optional | no |
| 14 | Returned to Shipper | تم الارتجاع للتاجر | Returned to Shipper | – | – | no | no |
| 16 | Dispatch to Warehouse | في الطريق للمخزن | WR, RW, CS | WR, RW | – | no | no |
| 17 | Replacement | استبدال | – | – | – | optional | push |
| 18 | Partial Delivery | تسليم جزئي | Partial Delivery | – | – | optional | push |
| 19 | Cancelled | شحنة ملغاه | RW, RC, DW, Cancelled, CS | OFD, RW, RC | Canceled by phone, No Answer, Canceled From Shipper | no | no |
| 20 | Returned & Cost Paid | مرتجع و تم دفع الشحن | RW, DW, RCP, CS | – | – | optional | push |
| 21 | Partial Return | مرتجع جزئي | RW, DW, DS, CS | RW, DS | – | no | no |
| 22 | Replacement - Return | مرتجع استبدال | RW, DW, CS | RW | – | no | no |
| 23 | Cargo Receiving | استلام طرد | RW, DW, CS | RW | – | no | no |
| 24 | Cargo - Return | طرد مرتجع | RW, DW, CS | RW | – | no | no |
| 25 | Refused Received & Payment | رفض الاستلام والدفع | RW, DW, CS | RW | Product not Fit, Bad Quality, Escaped Consignee, Pricing Problem, Duplicated Order, Damaged Packaging | optional | push+WhatsApp |
| 26 | Dispatch to Store | في الطريق إلي الفرع | Integration Receiving | – | – | no | no |
| 27 | Dispatch to shipper | في الطريق للراسل | Returned to Shipper, DS, WRR | same | – | no | no |
| 28 | Pickup Assignment | تخصيص البيك أب | WR, OFD, Cancelled | WR, OFD | – | no | no |
| 32 | Warehouse received (retry) | تم الاستلام في المخزن (اعادة تشغيل) | OFD, TS, DW, Cancelled, DS, HOLD, TSL | OFD, TS, DW, Cancelled, HOLD, TSL | – | no | no |
| 100 | Hold (Follow with Shipper) | معلقة (متابعة مع الراسل) | WR, OFD, SD, TS, RW, Returned to Shipper, Replacement, Partial, Cancelled, DS, Pickup Assignment, WRR, HOLD, Integration Returns, CS, Ready for Receiving | OFD, SD, Replacement, Partial, WRR, Ready for Receiving | – | optional | push |
| 105 | Integration Returns | مرتجعات انتجريشن | Integration Return Receive | – | – | optional | push |
| 110 | Out to Branch & didn't arrive | خروج للمخزن وعدم وصول | WR, OFD, SD, TS, RW, Returned to Shipper, Replacement, Partial, Cancelled, DS, Pickup Assignment, CS | – | – | optional | no |
| 115 | Integration Receiving | استلام انتجريشن | WR | WR | – | no | no |
| 120 | Receive in wrong Branch | وصول لمخزن خطأ | same set as 110 | – | – | optional | no |
| 125 | Branch Received | استلام في الفرع | OFD, DW, Cancelled, HOLD | – | – | no | no |
| 130 | Under Customer Service Review | تحت المراجعة مع خدمة العملاء | OFD, RW, Returned to Shipper, Cancelled, DS, WRR, HOLD, Integration Returns | same | – | no | no |
| 135 | Returns on the way | مرتجعات فى الطريق | WR | – | – | no | no |
| 136 | Time scheduled line | شحنة مؤجلة خط سير | OFD, TS, UD, Cancelled, TSL | same | – | no | no |
| 137 | Integration Return Receive | استلام مرتجعات انتجراشن | RW | WR, Returned to Shipper | – | no | no |
| 138 | رواكد (stale) | رواكد | Returned to Shipper | – | – | no | no |
| 155 | Ready for Receiving (by Shipper) | جاهز للاستلام (بواسطة الراسل) | RW, DS, HOLD | same | – | no | no |
| 330 | Customizing the pickup | تخصيص البيك أب | – | – | – | no | no |
| 400 | Route to distribution area | توجيه إلى منطقة التوزيع | – | – | – | no | no |
| 450 | Route from distribution area | توجيه من منطقة التوزيع | Integration Receiving | – | – | no | no |
| 700 | WhatsApp: receipt confirmed | تأكيد الاستلام - واتساب | SD, TS, UD, DW, Replacement, Partial, Cancelled, RCP, REF, Dispatch to Store, Branch Received | SD, TS, UD, Replacement | – | no | no |
| 750 | WhatsApp: ready for receipt | جاهز للاستلام (واتساب) | WR, OFD, SD, TS, UD, DW, Dispatch to Store, Branch Received | SD, TS, UD, Replacement, Partial, RCP, REF | – | no | no |
| 800 | WhatsApp: postponed | تأجيل (عبر الواتساب) | WR, OFD | OFD | – | no | no |

## Reasons catalogue (ids in the old system)
Un-Delivered group: 3 Wrong Number, 4 Escaped Consignee, 6 Pricing Problem, 7 Delay of Shipping, 8 Duplicated Order, 11 Damaged Packaging, 12 mobile closed, 13 No Answer, 14 Wrong Address, 16 Un-Clear Address, 41 Problem in appointment, 42 Un-Covered Area, 47 Canceled by phone.
Cancelled group: 34 Canceled by phone, 39 No Answer, 40 Canceled From Shipper. Time Scheduled: 45 Client request, 46 line scheduled.
Refused group: 17 Product not Fit, 18 Bad Quality, 20 Escaped Consignee, 22 Pricing Problem, 24 Duplicated Order, 25 Damaged Packaging.

## Extra per-status settings the old system has (keep as columns)
Photo upload (none / optional / required camera-only / required camera-or-gallery) · notification (off / push / push+WhatsApp) · reasons on/off ·
"prevented" roles per status · "difference type" (delivered, delivered_cod, returned, partial_delivery, returned_paid) used for money · OTP type (shipper / consignee).

## Money outcome of each final status (to confirm in Phase 3)
Delivered (5) → COD collected; Replacement (17) → ledger value = shipment COD; Partial Delivery (18) → partial COD;
Returned & Cost Paid (20) → shipping fee charged, no COD; Refused Received & Payment (25) → to confirm; Returned to Shipper (14) → closes the return.

## In the code
`database/data/statuses.php` holds these moves (42 statuses) and is loaded by the shipments migration.
Changing a move after the first deploy needs a new migration that updates the `statuses` table.
Admins can also change names, web moves and blocked roles on the Status Settings screen.
