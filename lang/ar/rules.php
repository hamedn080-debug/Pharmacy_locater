<?php

// Messages of App\Exceptions\RuleViolation: what happened and what to do next.
return [
    'batch_expiry_mismatch' => 'رقم التشغيلة هذا مسجّل بتاريخ انتهاء :date. راجع الرقم أو التاريخ المكتوب على العلبة.',
    'not_enough_stock' => 'الكمية المتاحة الآن :available فقط.',
    'batch_not_expired' => 'هذه التشغيلة لم تنته صلاحيتها بعد. لتصحيح الكمية استخدم «جرد».',
    'offer_not_found' => 'هذا الدواء لم يعد معروضاً في هذه الصيدلية.',
    'batch_not_found' => 'التشغيلة غير موجودة.',
    'too_many_units' => 'يمكنك حجز من 1 إلى :max علب في المرة الواحدة.',
    'too_many_holds' => 'عندك :max حجوزات سارية. استلم أو ألغِ واحداً منها أولاً.',
    'controlled_medicine' => 'هذا دواء خاضع للرقابة ولا يُحجز عبر الموقع. اتصل بالصيدلية.',
    'reservation_expired' => 'انتهى وقت هذا الحجز. يمكنك البيع مباشرة إذا كانت الكمية متاحة.',
    'reservation_not_active' => 'هذا الحجز لم يعد سارياً.',
    'wrong_code' => 'الكود لا يطابق هذا الحجز.',
    'not_yourself' => 'لا يمكنك إيقاف حسابك أنت.',
];
