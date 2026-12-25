<?php

// Text used by public/js. Placeholders look like :name.
// Four forms with | are the Arabic plural of :n: one | two | 3 to 10 | the rest.
return [
    // General
    'all' => 'الكل', 'app' => 'فارما كونكت', 'refresh' => 'تحديث', 'type_here' => 'اكتب للبحث', 'pages' => 'الصفحات', 'previous' => 'السابق', 'next' => 'التالي', 'no_match' => 'لا توجد نتيجة بهذا البحث.', 'last_days' => 'يوم|يومان|:n أيام|:n يوماً',
    'page_dashboard' => 'لوحة التحكم والإدارة', 'page_bookings' => 'تخطيط الحجوزات وتسليم الأدوية', 'page_stock' => 'المخزون وتوزيع الأدوية', 'page_logs' => 'سجل حركة المخزون', 'page_messages' => 'رسائل العملاء', 'page_pharmacy' => 'بيانات الصيدلية وساعات العمل', 'page_reviews' => 'مراجعة الصيدليات واعتمادها', 'page_medicines' => 'دليل الأدوية', 'page_users' => 'المستخدمون والصلاحيات',
    'as_table' => 'الأرقام في جدول', 'day' => 'اليوم', 'save' => 'حفظ', 'close' => 'إغلاق', 'saved' => 'تم الحفظ', 'loading' => 'جارٍ التحميل…', 'back' => 'رجوع',
    'error_network' => 'لا يوجد اتصال بالخادم. تأكد من الإنترنت ثم أعد المحاولة.',
    'error_server' => 'حدث خطأ في الخادم. أعد المحاولة بعد قليل.',
    'error_forbidden' => 'ليست عندك صلاحية لهذا الإجراء.',
    'error_login' => 'انتهت جلستك. سجّل الدخول من جديد.',
    'error_busy' => 'طلبات كثيرة في وقت قصير. انتظر دقيقة ثم أعد المحاولة.',
    'error_missing' => 'العنصر المطلوب غير موجود.',
    'sdg' => ':n ج.س', 'units' => 'علبة واحدة|علبتان|:n علب|:n علبة', 'retry' => 'أعد المحاولة',
    'just_now' => 'الآن', 'minutes_ago' => 'قبل دقيقة|قبل دقيقتين|قبل :n دقائق|قبل :n دقيقة', 'hours_ago' => 'قبل ساعة|قبل ساعتين|قبل :n ساعات|قبل :n ساعة', 'days_ago' => 'قبل يوم|قبل يومين|قبل :n أيام|قبل :n يوماً', 'never' => 'لم يُحدّث بعد',

    // Search and map
   
    'nearest' => 'الأدوية الأقرب لك', 'none_open' => 'لا توجد صيدليات تطابق اختيارك. وسّع التصفية.', 'medicine_info' => 'معلومات الدواء', 'pharmacy_info' => 'معلومات الصيدلية', 'trust_title' => 'حالة البيانات', 'reserve_now' => 'احجز الدواء الآن', 'copy' => 'نسخ',
    'found' => 'نتيجة واحدة|نتيجتان|:n نتائج|:n نتيجة', 'alternatives' => 'بدائل بنفس المادة الفعالة والتركيز',
    'ask_pharmacist' => 'استشر الصيدلي أو الطبيب قبل استخدام البديل.',
    'nothing_known' => 'لم نجد دواء باسم «:q». جرّب كتابته بالإنجليزية كما هو على العلبة، أو اكتب المادة الفعالة.',
    'did_you_mean' => 'لم نجد «:q» بالضبط. هل تقصد أحد هذه؟ طابق الاسم مع المكتوب على العلبة.',
    'nothing_available' => ':medicine غير متوفر الآن في الصيدليات التي تطابق بحثك.',
    'widen' => 'جرّب إزالة «مفتوحة الآن» أو اختيار كل المدن.',
    'tell_me' => 'نبّهني عندما يتوفر', 'tell_me_done' => 'سنرسل لك إشعاراً عندما يتوفر في :city.', 'choose_city' => 'اختر المدينة',
    'km' => ':n كم', 'open' => 'مفتوحة', 'closed' => 'مغلقة الآن',
    'level_available' => 'متوفر', 'level_limited' => 'باقي :n فقط', 'level_none' => 'غير متوفر', 'level_ask' => 'اسأل بالهاتف',
    'prescription' => 'بوصفة طبية', 'controlled' => 'خاضع للرقابة', 'otc' => 'بدون وصفة',
    'trust_fresh' => 'محدّث :ago', 'trust_aging' => 'آخر تحديث :ago', 'trust_stale' => 'بيانات قديمة (:ago). اتصل للتأكد',
    'call' => 'اتصل', 'directions' => 'الاتجاهات', 'share' => 'مشاركة', 'whatsapp' => 'واتساب', 'message_short' => 'رسالة',
    'share_text' => ':medicine في :pharmacy، :address. السعر :price. هاتف :phone',
    'copied' => 'نُسخ النص. الصقه في أي محادثة.',
    'location_denied' => 'لم نتمكن من معرفة موقعك. اختر المدينة بدلاً من ذلك.',
    'location_note' => 'نستخدم موقعك لحساب المسافة فقط ولا نحفظه.',
    'map_failed' => 'لم تُحمَّل الخريطة. القائمة تعمل كالمعتاد.', 'you' => 'أنت هنا',

    // Reserve
    'reserve_title' => 'حجز :medicine', 'quantity' => 'الكمية', 'total' => 'المجموع عند الاستلام',
    'reserve_note' => 'يبقى الدواء محجوزاً لك :hours. بعدها يعود للبيع تلقائياً.',
    'prescription_note' => 'أحضر الوصفة الطبية معك. لن يُصرف الدواء بدونها.',
    'confirm_reserve' => 'أكّد الحجز', 'login_first' => 'سجّل الدخول لتحجز', 'login_first_text' => 'الحجز مجاني ويحتاج حساباً حتى تعرف الصيدلية لمن تحفظ الدواء.',
    'show_code' => 'أظهر هذا الكود في الصيدلية', 'until' => 'حتى :time', 'hours' => 'ساعة|ساعتين|:n ساعات|:n ساعة', 'minutes' => 'دقيقة|دقيقتين|:n دقائق|:n دقيقة',

    // Account
    'no_reservations' => 'لا توجد حجوزات. ابحث عن دواء ثم اضغط «احجز».', 'no_requests' => 'لا توجد تنبيهات. عندما لا تجد دواء، اضغط «نبّهني عندما يتوفر».', 'no_notifications' => 'لا توجد إشعارات.',
    'time_left' => 'الوقت المتبقي', 'valid_until' => 'صالح حتى', 'unit_price' => 'سعر العلبة', 'hour_minute' => 'ساعة ودقيقة', 'ticket_title' => 'تفاصيل الحجز والطلب', 'ticket_state' => 'حالة الطلب', 'ticket_sum' => 'تفاصيل الطلب', 'go_collect' => 'اذهب واستلم الدواء',
    'step_reserved' => 'تم الحجز', 'step_told' => 'أُبلغت الصيدلية', 'step_kept' => 'محفوظ لك', 'step_go' => 'توجّه إليها', 'step_collect' => 'تم الاستلام',
    'cancel_reservation' => 'ألغِ الحجز', 'cancelled_ok' => 'أُلغي الحجز', 'cancel_sure' => 'ألغِ الحجز؟ ستعود العلب للبيع فوراً.',
    'status_active' => 'ساري', 'status_picked_up' => 'تم الاستلام', 'status_cancelled' => 'ملغى', 'status_expired' => 'انتهى وقته',
    'request_open' => 'في الانتظار', 'request_notified' => 'تم التنبيه', 'remove' => 'إزالة', 'mark_read' => 'اعتبرها مقروءة',

    // Owner
    'new_pharmacy' => 'صيدلية جديدة', 'no_pharmacy' => 'أضف صيدليتك الأولى. تراجعها الإدارة ثم تظهر للناس.',
    'review_pending' => 'قيد المراجعة. لا تظهر للناس بعد، لكن يمكنك إدخال المخزون من الآن.', 'review_rejected' => 'لم تُعتمد. راجع الإشعارات لمعرفة السبب.', 'review_suspended' => 'موقوفة من الإدارة ولا تظهر للناس.',
    'closed_banner' => 'الصيدلية مغلقة مؤقتاً، فلا تظهر في البحث.',
    'hand_over_short' => 'تسليم', 'total_short' => 'المجموع', 'price_short' => 'السعر', 'find_booking' => 'ابحث باسم العميل أو الدواء', 'find_log' => 'ابحث بالدواء أو التشغيلة', 'not_visible' => 'لا يظهر للناس', 'people_short' => 'ينتظرون', 'waiting_sub' => 'طلبوا التنبيه عند التوفر',
    'expiring_short' => 'منتهية أو قريبة الانتهاء', 'open_messages' => 'رسائل مفتوحة', 'chart_units' => 'العلب المصروفة في آخر 14 يوماً', 'units_word' => 'علبة', 'col_customer' => 'العميل', 'col_state' => 'الحالة',
    'short_expired' => 'منتهي', 'short_out_of_stock' => 'نفد', 'short_medicine_inactive' => 'موقوف', 'short_pharmacy_not_approved' => 'غير معتمدة', 'short_pharmacy_closed' => 'مغلقة',
    'pickups' => 'حجوزات تنتظر الاستلام', 'no_pickups' => 'لا توجد حجوزات سارية الآن.', 'hand_over' => 'سلّم الدواء', 'code' => 'كود الحجز', 'code_help' => '8 أحرف وأرقام يعرضها العميل', 'handed_over' => 'تم التسليم وخُصمت الكمية', 'refuse' => 'ألغِ', 'refuse_title' => 'إلغاء الحجز', 'reason_customer' => 'السبب (يراه العميل)',
    'low_stock' => 'تحت حد الطلب', 'no_low' => 'كل الأصناف فوق حد الطلب.', 
    'expiring' => 'الصلاحية', 'no_expiring' => 'لا توجد تشغيلات قريبة الانتهاء.', 'expired_since' => 'انتهت أمس|انتهت قبل يومين|انتهت قبل :n أيام|انتهت قبل :n يوماً', 'expires_in' => 'باقي يوم واحد|باقي يومان|باقي :n أيام|باقي :n يوماً', 'expires_today' => 'آخر يوم صلاحية', 'dispose' => 'إتلاف', 'dispose_sure' => 'تأكيد إتلاف التشغيلة :batch (الكمية :n)؟ تُسجَّل العملية ولا يمكن التراجع عنها.', 'disposed' => 'سُجّل الإتلاف',
    'waiting' => 'يبحث عنه الناس في مدينتك', 'no_waiting' => 'لا توجد طلبات تنبيه مفتوحة.', 
    'add_medicine' => 'أضف دواء', 'pick_medicine' => 'ابحث في دليل الأدوية', 'not_in_catalogue' => 'لم نجده. اطلب من الإدارة إضافته إلى الدليل.', 'price' => 'السعر (ج.س)', 'reorder_level' => 'حد الطلب', 'reorder_help' => 'ننبهك عندما يقل المتاح عن هذا الرقم',
    'empty_stock' => 'المخزون فارغ. ابدأ بإضافة دواء.', 'filter_stock' => 'ابحث في مخزونك', 'available_n' => 'المتاح', 'held_n' => 'محجوز', 'shelf_n' => 'على الرف',
    'add_batch' => 'وارد', 'add_batch_title' => 'وارد جديد: :medicine', 'batch_number' => 'رقم التشغيلة', 'expiry_date' => 'تاريخ الانتهاء', 'batch_added' => 'أُضيف الوارد', 'batch_added_n' => 'أُضيف الوارد ووصل التنبيه إلى المنتظرين (العدد :n)',
    'sell' => 'صرف', 'sell_title' => 'صرف: :medicine', 'sell_help' => 'يُخصم من التشغيلة الأقرب انتهاءً أولاً', 'sold' => 'سُجّل الصرف',
    'count' => 'جرد', 'count_title' => 'جرد التشغيلة :batch', 'counted' => 'الكمية الفعلية على الرف', 'reason' => 'السبب', 'count_done' => 'صُححت الكمية', 'batches' => 'التشغيلات (:n)',
    'hidden_expired' => 'لا يظهر للناس: كل الكمية منتهية الصلاحية', 'hidden_out_of_stock' => 'لا يظهر للناس: لا توجد كمية متاحة', 'hidden_medicine_inactive' => 'لا يظهر للناس: الدواء موقوف من الإدارة', 'hidden_pharmacy_not_approved' => 'لا يظهر للناس: الصيدلية غير معتمدة', 'hidden_pharmacy_closed' => 'لا يظهر للناس: الصيدلية مغلقة مؤقتاً',
    'no_logs' => 'لا توجد حركات بعد.', 'log_stock_in' => 'وارد', 'log_dispense' => 'صرف', 'log_adjustment' => 'جرد', 'log_expired_disposal' => 'إتلاف', 'log_hold' => 'حجز', 'log_release' => 'فك حجز', 'system' => 'النظام',
    'col_time' => 'الوقت', 'col_type' => 'الحركة', 'col_medicine' => 'الدواء', 'col_change' => 'التغيير', 'col_after' => 'بعدها', 'col_user' => 'من',
    'no_messages' => 'لا توجد رسائل.', 'type_inquiry' => 'استفسار', 'type_complaint' => 'شكوى', 'type_follow_up' => 'متابعة', 'done' => 'أغلق الموضوع', 'reopen' => 'أعد فتحه', 'status_open' => 'مفتوح', 'status_closed' => 'مغلق',
    'message_title' => 'رسالة إلى :pharmacy', 'message_type' => 'النوع', 'subject' => 'الموضوع', 'notes' => 'التفاصيل', 'send' => 'أرسل', 'message_sent' => 'أُرسلت الرسالة. ستتصل بك الصيدلية على هاتفك المسجّل.',
    'f_name' => 'اسم الصيدلية', 'f_license' => 'رقم الترخيص', 'f_city' => 'المدينة', 'f_phone' => 'الهاتف', 'f_whatsapp' => 'واتساب (اختياري)', 'f_address' => 'العنوان', 'f_lat' => 'خط العرض', 'f_lng' => 'خط الطول', 'f_status' => 'الحالة', 'operating' => 'تعمل', 'temporarily_closed' => 'مغلقة مؤقتاً',
    'use_my_location' => 'أنا في الصيدلية الآن: خذ موقعي', 'location_help' => 'اضغط على مكان الصيدلية في الخريطة، أو اكتب الإحداثيات.', 'send_review' => 'أرسل للمراجعة', 'sent_review' => 'أُرسلت الصيدلية للمراجعة',
    'opening' => 'ساعات العمل', 'is_24h' => 'مفتوحة 24 ساعة', 'add_period' => 'أضف فترة', 'opens' => 'من', 'closes' => 'إلى', 'midnight_note' => 'إذا كان الإغلاق بعد منتصف الليل فاكتبه كما هو، مثل من 16:00 إلى 02:00.',
    'days' => ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'],

    // Admin
    'active' => 'فعّال', 'barcode' => 'الباركود', 'col_user_name' => 'الاسم', 'col_role' => 'الدور', 'find_pharmacy' => 'ابحث بالاسم أو المدينة', 'searches_short' => 'المرات', 'missing_sub' => 'في آخر 30 يوماً', 'latest_pharmacies' => 'أحدث الصيدليات المنتظرة',
    'chart_searches' => 'البحث في آخر 14 يوماً', 'all_searches' => 'كل عمليات البحث', 'not_found' => 'لم يجدوا شيئاً',
    'pending' => 'تنتظر المراجعة', 'approved' => 'معتمدة', 'rejected' => 'مرفوضة', 'suspended' => 'موقوفة',
    'none_here' => 'لا توجد صيدليات في هذه القائمة.', 'decide_approved' => 'اعتماد', 'decide_rejected' => 'رفض', 'decide_suspended' => 'إيقاف', 'decision_reason' => 'السبب (يراه صاحب الصيدلية)', 'decided' => 'سُجّل القرار', 'license' => 'الترخيص', 'owner' => 'المالك', 'see_on_map' => 'الموقع على الخريطة', 'approve_sure' => 'اعتماد :name؟ ستظهر للناس فوراً.',
    'find_medicine' => 'ابحث في الدليل', 'new_medicine' => 'دواء جديد', 'activate' => 'تفعيل', 'deactivate' => 'إيقاف', 'inactive' => 'موقوف', 'deactivate_title' => 'إيقاف :name', 'deactivate_note' => 'يختفي من البحث في كل الصيدليات فوراً.', 'no_medicines' => 'لا توجد أدوية بهذا الاسم.',
    'm_name_ar' => 'الاسم بالعربي', 'm_name_en' => 'الاسم بالإنجليزي', 'm_form' => 'الشكل الدوائي', 'm_pack' => 'العبوة (مثال: 20 قرصاً)', 'm_barcode' => 'الباركود (اختياري)', 'm_dispensing' => 'نوع الصرف', 'm_ingredient' => 'المادة الفعالة', 'm_strength' => 'التركيز', 'm_unit' => 'الوحدة', 'm_per_ml' => 'لكل كم مل (للسوائل)', 'add_ingredient' => 'أضف مادة ثانية',
    'form_tablet' => 'أقراص', 'form_capsule' => 'كبسولات', 'form_syrup' => 'شراب', 'form_suspension' => 'معلّق', 'form_injection' => 'حقن', 'form_inhaler' => 'بخاخ', 'form_cream' => 'كريم', 'form_drops' => 'قطرة', 'form_suppository' => 'تحاميل', 'form_powder' => 'بودرة',
    'find_user' => 'ابحث بالاسم أو البريد أو الهاتف', 'suspend' => 'إيقاف الحساب', 'unsuspend' => 'تفعيل الحساب', 'user_suspended' => 'موقوف', 'suspend_sure' => 'إيقاف حساب :name؟ لن يستطيع الدخول.', 'role_admin' => 'مدير', 'role_pharmacy_owner' => 'صاحب صيدلية', 'role_customer' => 'عميل', 'no_users' => 'لا يوجد مستخدم بهذه البيانات.',
    'n_pending' => 'صيدليات تنتظر', 'n_approved' => 'صيدليات معتمدة', 'n_medicines' => 'أدوية فعّالة', 'n_customers' => 'عملاء', 'missing' => 'بحثوا عنه ولم يجدوه', 'no_missing' => 'لا توجد عمليات بحث فاشلة.', 'searches' => 'مرة واحدة|مرتان|:n مرات|:n مرة',
];
