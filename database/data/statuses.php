<?php

/*
 | Shipment statuses and allowed moves, from docs/status-lifecycle.md (ids match the old system).
 | [id, english, arabic, next (web), next (app; null = same as web), reason group, photo, notify]
 */
$set110 = [3, 4, 5, 6, 7, 14, 17, 18, 19, 27, 28, 130]; // same list for 110 and 120

return [
    [1, 'Pickup Request', 'طلب بيك أب', [2, 28], [2], null, false, false],
    [2, 'Pickup Done', 'تم استلام البيك أب', [3, 4, 19], [3, 4], null, false, false],
    [3, 'Warehouse Received', 'تم الاستلام في المخزن', [4, 16, 19, 136], null, null, false, false],
    [4, 'Out For Delivery', 'قيد التوصيل', [2, 4, 5, 6, 13, 17, 18, 19, 20, 23, 25, 100, 136], [5, 6, 13, 17, 18, 19, 20, 23, 25, 100, 136], null, false, 'push'],
    [5, 'Success Delivery', 'تسليم ناجح', [5, 17], [], null, 'optional', 'push'],
    [6, 'Time Scheduled', 'شحنة مؤجلة', [4, 6, 13, 19, 136], null, 'time_scheduled', 'optional', 'push+whatsapp'],
    [7, 'Returned to warehouse', 'تم الارتجاع للمخزن', [7, 27, 100, 105, 130, 138], null, null, false, false],
    [8, 'Return Closing', 'تقفيل مرتجع', [27], [27], null, false, 'push'],
    [13, 'Un-Delivered', 'فشل التسليم', [4, 5, 7, 8, 13, 27, 32, 100, 130], [4, 7, 8, 100], 'undelivered', 'optional', false],
    [14, 'Returned to Shipper', 'تم الارتجاع للتاجر', [14], [], null, false, false],
    [16, 'Dispatch to Warehouse', 'في الطريق للمخزن', [3, 7, 130], [3, 7], null, false, false],
    [17, 'Replacement', 'استبدال', [], [], null, 'optional', 'push'],
    [18, 'Partial Delivery', 'تسليم جزئي', [18], [], null, 'optional', 'push'],
    [19, 'Cancelled', 'شحنة ملغاه', [7, 8, 16, 19, 130], [4, 7, 8], 'cancelled', false, false],
    [20, 'Returned & Cost Paid', 'مرتجع و تم دفع الشحن', [7, 16, 20, 130], [], null, 'optional', 'push'],
    [21, 'Partial Return', 'مرتجع جزئي', [7, 16, 27, 130], [7, 27], null, false, false],
    [22, 'Replacement - Return', 'مرتجع استبدال', [7, 16, 130], [7], null, false, false],
    [23, 'Cargo Receiving', 'استلام طرد', [7, 16, 130], [7], null, false, false],
    [24, 'Cargo - Return', 'طرد مرتجع', [7, 16, 130], [7], null, false, false],
    [25, 'Refused Received & Payment', 'رفض الاستلام والدفع', [7, 16, 130], [7], 'refused', 'optional', 'push+whatsapp'],
    [26, 'Dispatch to Store', 'في الطريق إلي الفرع', [115], [], null, false, false],
    [27, 'Dispatch to shipper', 'في الطريق للراسل', [14, 27, 32], null, null, false, false],
    [28, 'Pickup Assignment', 'تخصيص البيك أب', [3, 4, 19], [3, 4], null, false, false],
    [32, 'Warehouse received (retry)', 'تم الاستلام في المخزن (اعادة تشغيل)', [4, 6, 16, 19, 27, 100, 136], [4, 6, 16, 19, 100, 136], null, false, false],
    [100, 'Hold (Follow with Shipper)', 'معلقة (متابعة مع الراسل)', [3, 4, 5, 6, 7, 14, 17, 18, 19, 27, 28, 32, 100, 105, 130, 155], [4, 5, 17, 18, 32, 155], null, 'optional', 'push'],
    [105, 'Integration Returns', 'مرتجعات انتجريشن', [137], [], null, 'optional', 'push'],
    [110, "Out to Branch & didn't arrive", 'خروج للمخزن وعدم وصول', $set110, [], null, 'optional', false],
    [115, 'Integration Receiving', 'استلام انتجريشن', [3], [3], null, false, false],
    [120, 'Receive in wrong Branch', 'وصول لمخزن خطأ', $set110, [], null, 'optional', false],
    [125, 'Branch Received', 'استلام في الفرع', [4, 16, 19, 100], [], null, false, false],
    [130, 'Under Customer Service Review', 'تحت المراجعة مع خدمة العملاء', [4, 7, 14, 19, 27, 32, 100, 105], null, null, false, false],
    [135, 'Returns on the way', 'مرتجعات فى الطريق', [3], [], null, false, false],
    [136, 'Time scheduled line', 'شحنة مؤجلة خط سير', [4, 6, 13, 19, 136], null, null, false, false],
    [137, 'Integration Return Receive', 'استلام مرتجعات انتجراشن', [7], [3, 14], null, false, false],
    [138, 'Stale (رواكد)', 'رواكد', [14], [], null, false, false],
    [155, 'Ready for Receiving (by Shipper)', 'جاهز للاستلام (بواسطة الراسل)', [7, 27, 100], null, null, false, false],
    [330, 'Customizing the pickup', 'تخصيص البيك أب', [], [], null, false, false],
    [400, 'Route to distribution area', 'توجيه إلى منطقة التوزيع', [], [], null, false, false],
    [450, 'Route from distribution area', 'توجيه من منطقة التوزيع', [115], [], null, false, false],
    [700, 'WhatsApp: receipt confirmed', 'تأكيد الاستلام - واتساب', [5, 6, 13, 16, 17, 18, 19, 20, 25, 26, 125], [5, 6, 13, 17], null, false, false],
    [750, 'WhatsApp: ready for receipt', 'جاهز للاستلام (واتساب)', [3, 4, 5, 6, 13, 16, 26, 125], [5, 6, 13, 17, 18, 20, 25], null, false, false],
    [800, 'WhatsApp: postponed', 'تأجيل (عبر الواتساب)', [3, 4], [4], null, false, false],
];
