# PharmaConnect CRM: المرحلة الثانية

الـ REST API، وقواعد العمل، والاختبارات. التشغيل موصوف في [`phase-1.md`](phase-1.md) القسم 7.

## 1. كيف يعمل الـ API

- كل المسارات تبدأ بـ `/api/v1`، والردود JSON.
- الصفحات والـ API على نفس الموقع، فالدخول بـ **session** عادية مع حماية CSRF. لا يوجد token محفوظ في المتصفح يمكن سرقته.
- كل طلب يمر بثلاثة أسئلة بالترتيب: هل دخلت؟ هل دورك يسمح؟ هل هذا الشيء **ملكك**؟

| الرمز | معناه |
|---|---|
| 401 | لم تسجل الدخول |
| 403 | دورك لا يسمح، أو الشيء ليس ملكك، أو حسابك موقوف |
| 404 | غير موجود، أو صيدلية غير معتمدة |
| 422 | مدخل خاطئ، أو قاعدة عمل رفضت الطلب، مع رسالة عربية |
| 429 | طلبات كثيرة في دقيقة |

## 2. المسارات

### بدون حساب

| المسار | الوظيفة |
|---|---|
| `GET search` | البحث: `q`، والفلاتر `city_id` و`lat` و`lng` و`radius_km` و`open_now` و`available_only`، والترتيب `sort` |
| `GET nearby` | الشاشة الأولى قبل البحث: دواء عادي متوفر من كل صيدلية قريبة |
| `GET pharmacies` | الصيدليات المعتمدة للخريطة |
| `GET pharmacies/{id}` | صيدلية مع ساعات العمل |

### العميل

| المسار | الوظيفة |
|---|---|
| `GET reservations` | حجوزاته |
| `POST reservations` | حجز: `offer_id` و`quantity` |
| `DELETE reservations/{id}` | إلغاء حجزه |
| `GET` و`POST availability-requests` | "نبّهني عند التوفر" |
| `DELETE availability-requests/{id}` | إزالة التنبيه |
| `POST pharmacies/{id}/messages` | استفسار أو شكوى |
| `GET notifications` و`POST notifications/read` | الإشعارات، لكل الأدوار |

### صاحب الصيدلية: يبدأ كل مسار بـ `owner/`

| المسار | الوظيفة |
|---|---|
| `GET` و`POST pharmacies` | صيدلياته، وتسجيل صيدلية جديدة (تبدأ `pending`) |
| `PUT pharmacies/{id}` و`PUT pharmacies/{id}/hours` | البيانات وساعات العمل |
| `GET pharmacies/{id}/dashboard` | التنبيهات، والمنتظرون، وعدد العلب المصروفة يومياً |
| `GET` و`POST pharmacies/{id}/inventory` | المخزون مع سبب الإخفاء، وإضافة دواء |
| `PUT inventory/{item}` | السعر وحد الطلب |
| `POST inventory/{item}/batches` | وارد جديد، ويُنبَّه المنتظرون |
| `POST inventory/{item}/dispense` | صرف بـ FEFO |
| `POST batches/{id}/adjust` | جرد، والسبب إجباري |
| `POST batches/{id}/dispose` | إتلاف المنتهي |
| `GET pharmacies/{id}/logs` | سجل التدقيق |
| `GET pharmacies/{id}/reservations` | الحجوزات السارية |
| `POST reservations/{id}/pick-up` | تسليم بكود العميل |
| `POST reservations/{id}/cancel` | إلغاء بسبب يراه العميل |
| `GET pharmacies/{id}/interactions` و`PUT interactions/{id}` | رسائل العملاء |

### الإدارة: يبدأ كل مسار بـ `admin/`

| المسار | الوظيفة |
|---|---|
| `GET overview` | الأعداد، والبحث اليومي، وما بُحث عنه ولم يوجد |
| `GET pharmacies` و`POST pharmacies/{id}/decision` | المراجعة. الرفض والإيقاف بسبب إجباري |
| `GET` و`POST medicines` و`POST medicines/{id}/toggle` | دليل الأدوية |
| `GET users` و`POST users/{id}/status` | الحسابات وإيقافها |

## 3. أين كُتبت كل قاعدة

| القاعدة | المكان | الاختبار |
|---|---|---|
| المتاح = الساري ناقص المحجوز | `Services/Availability.php`، وهو المكان الوحيد | `SearchTest`، `ReservationTest` |
| الإخفاء من البحث وسببه | نفس الملف: `VISIBLE` و`hidden_because` | `SearchTest` |
| ‏FEFO، والمخزون لا ينقص بالحجز | `Services/InventoryService.php` | `InventoryTest`، `ReservationTest` |
| كل حركة لها سطر في السجل | `setQuantity()`، وهي المكان الوحيد الذي يغيّر الكمية | `InventoryTest` |
| ‏3 حجوزات و5 علب وساعتان | `config/pharmaconnect.php` | `ReservationTest` |
| قفل الصف | `Services/ReservationService.php` | `pharmaconnect:race-test` |
| مطابقة البديل | `Support/CompositionKey.php` | `RulesTest`، `SearchTest` |
| الأخطاء الإملائية | `Support/ArabicNormalizer.php` و`FuzzyMatcher.php` | `pharmaconnect:search-quality` |
| ملكية الصيدلية والحجز | `Policies/` | `InventoryTest`، `ReservationTest` |

**قاعدة أُضيفت أثناء العمل:** إذا كانت درجة التشابه أقل من 0.75، لا نعرض صيدليات، بل نسأل "هل تقصد؟". السبب أن "انسولين" غير موجود في الدليل، وأقرب اسم إليه هو "فنتولين" بدرجة 0.71. عرض بخاخ ربو كنتيجة لمن يبحث عن الإنسولين خطر، لا مجرد نتيجة ضعيفة.

## 4. الأوامر

| الأمر | الوظيفة |
|---|---|
| `php artisan test` | الاختبارات الآلية، على قاعدة منفصلة |
| `php artisan pharmaconnect:race-test` | ‏50 process يطلبون آخر علب في نفس اللحظة. إن كان الجهاز ضعيفاً: `--processes=20` |
| `php artisan pharmaconnect:search-quality` | قياس الـ 50 كلمة |
| `php artisan db:seed --class=LoadTestSeeder` | يكمّل الدليل إلى 1000 دواء و200 صيدلية، للقياس فقط |
| `php artisan pharmaconnect:speed-test` | زمن البحث الكامل |
| `php artisan pharmaconnect:expire-reservations` | يعمل كل دقيقة مع `schedule:work` |
| `php artisan pharmaconnect:stock-alerts` | يعمل كل يوم 08:00، ورسالة واحدة لكل صيدلية في اليوم |

قاعدة الاختبار تُنشأ مرة واحدة:

```powershell
mysql -u root -p -e "CREATE DATABASE pharmaconnect_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php artisan test
```

بعد `race-test` و`LoadTestSeeder` تبقى بيانات اختبار في القاعدة. ارجع للأصل بـ `php artisan migrate:fresh --seed`.

## 5. ما فُحص وما لم يُفحص

بيئة الإعداد ليس فيها MySQL ولا حزم Laravel. لذلك شُغّل **نفس كود المشروع** على بديل صغير يقلّد أجزاء Laravel المستخدمة، فوق PostgreSQL:

| الفحص | النتيجة هناك |
|---|---|
| الاختبارات الآلية (35) | نجحت كلها |
| كسر الكود عمداً في 6 أماكن | فشل الاختبار المقصود في كل مرة، أي أن الاختبارات تكشف فعلاً |
| ‏50 طلباً على آخر علبة | حجز واحد و49 رفضاً، في 3 جولات. وبعد حذف القفل: نجح الـ 50 كلهم |
| الـ 50 كلمة، على 18 دواءً | الصحيح ضمن أول 5: ‏50 من 50 |
| الـ 50 كلمة، على 1000 دواء | الصحيح ضمن أول 5: ‏48 من 50 |
| زمن البحث، على 1000 دواء و200 صيدلية | ‏95% منها تحت 14 ملّي ثانية، بدون زمن Laravel والشبكة |

**لم يُفحص:** ‏Laravel الحقيقي، وMySQL 8، وفهرس `ngram`، والـ triggers، والأمر `race-test` نفسه. الأرقام التي تكتبها في التقرير هي أرقام **جهازك أنت**، لا أرقام هذا الجدول.
