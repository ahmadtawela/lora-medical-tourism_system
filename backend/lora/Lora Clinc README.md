# lora-medical-tourism_system —   نظام إدارة عيادات السياحة العلاجيةالطبية 

نظام  متكامل (باك إند + فرونت إند) لإدارة المرضى، الفواتير، التقارير الطبية، والتواصل الآلي عبر بريد إلكتروني وواتساب حقيقيين.
   هناك واجهة مخصص للمرضى بحيث تعرض لهم تقاريرهم وفواتيرهم ولوحة تحكم خاصة بكل مريض واضافة عل ذلك يمكن للمريض رفع القارير عل شكل  ملفات .

> ⚠️ **هذه نسخة عرض تجريبية  ببيانات وهمية بالكامل** — لا تحتوي أي معلومات حقيقية لمرضى أو عيادات فعلية. بُنيت لعرض المهارات التقنية فقط.

## 🔗 تجربة حية

- **الموقع**: [رابط النطاق هنا]
- **حساب تجريبي (لوحة الإدارة)**: `admin@loraclinic.com` / `admin1234`
- **حساب تجريبي (بوابة المريض)**: `fatima.rashid@email.com` / `patient123`
- ايا حساب موجود في patient Seeder يمكن تجربته وكلمة السر موحدة للجميع patient123 

## ✨ أبرز الميزات

- **نظام دعوة لتفعيل الحساب** (بنمط Slack/Google Workspace) — لا يرى الأدمن كلمة مرور المريض إطلاقًا؛ رابط تفعيل آمن يُرسَل تلقائيًا بالبريد والواتساب
- **إشعارات حقيقية فعليًا**، لا مجرد سجلات في قاعدة البيانات: بريد إلكتروني (Laravel Mail) + واتساب (WhatsApp Cloud API الرسمية من Meta)
- **استيراد مرضى بالجملة من Excel**، مع معالجة كل صف بشكل مستقل ومطابقة أعمدة عربي/إنجليزي متسامحة
- **رفع التقارير الطبية دون OCR**: حفظ ملفات PDF والصور كما هي، مع معاينة محمية بالتوكن
- **تبادل التقارير بصلاحيات خاصة**: يرفع الأدمن للمريض والمريض للأدمن، وتُعرض الملفات عبر endpoint مصادق عليه لا رابط عام
- **تنبيه الفاتورة المتأخرة**: يُنشأ سجل التنبيه فور حفظ فاتورة حالتها `overdue` وبها رصيد متبقٍ
- **حذف ناعم (Soft Deletes)** على السجلات الطبية والمالية — لا حذف نهائي عرضي
- **حماية Rate Limiting** حقيقية على تسجيل الدخول (بنمط مشابه لـ Laravel Fortify)
- **إدارة كاملة**: مرضى، فواتير (بحساب تلقائي للمتبقي ونسبة السداد)، تقارير طبية (رفع/عرض ملفات)، وتنبيهات مُصنَّفة

## 🛠️ التقنيات

**الباك إند**: Laravel 12 · PHP 8.2 · MySQL · Sanctum (مصادقة API بالتوكن) · PhpSpreadsheet

**الفرونت إند**: React · Vite · Tailwind CSS · JavaScript (JSX)

## 🏗️ قرارات معمارية أستحق الإشارة لها

- **API موحّد وثابت الشكل**: كل نقاط النهاية المُرقَّمة صفحيًا (Pagination) ترجع نفس البنية `{data, meta}` بلا استثناء، عبر الأدمن والمريض معًا
- **مصادقة بلا كوكيز**: توكنات Bearer فقط عبر Sanctum، مع middleware مخصص يميّز نوع الحساب (أدمن/مريض) رغم مشاركتهما جدول توكنات واحد
- **كل استيراد/رفع ملف يُعالَج دفاعيًا**: تحقق من النوع والحجم، ومعالجة كل صف/سجل بشكل مستقل بحيث لا يوقف خطأ واحد بقية العملية

## هيكل المشروع

```
app/
  Enums/                InterestLevel, InvoiceStatus, NotificationType, AdminRole
  Models/               Admin, Patient, Invoice, MedicalReport, Notification
  Services/             WhatsAppService (نداءات HTTP حقيقية لواجهة Meta Cloud API)
  Notifications/
    Channels/           WhatsAppChannel (قناة إشعار مخصصة)
    PatientAccountCreated, NewMedicalReportUploaded,
    PaymentOverdueReminder, UpcomingOperationReminder
  Http/
    Controllers/Api/
      Auth/             AdminAuthController, PatientAuthController (+ Rate Limiting)
      Admin/            Dashboard, Patient, Invoice, MedicalReport, Notification
      Patient/          Dashboard, Invoice, MedicalReport
    Requests/           تحقق من صحة كل نموذج (Store/Update)
    Resources/          تنسيق استجابات JSON
    Middleware/         EnsureUserIsAdmin, EnsureUserIsPatient
  Console/Commands/     CheckOverdueInvoices, CheckUpcomingOperations
  Observers/            MedicalReportObserver (تنبيه + إشعار حقيقي تلقائيًا)
database/
  migrations/           6 جداول (+ softDeletes على 3 منها)
  seeders/               بيانات تجريبية مطابقة للقطات الشاشة (12 مريض، 7 فواتير، 6 تقارير، 6 تنبيهات)
config/
  whatsapp.php          إعدادات Meta WhatsApp Cloud API
  frontend.php          رابط تطبيق الواجهة (للروابط داخل رسائل البريد/واتساب)
  sanctum.php           إعدادات توكنات API
routes/api.php          كل نقاط النهاية أعلاه
```


## ⚙️ التشغيل محليًا

لا يتطلب رفع التقارير تثبيت Tesseract أو Poppler؛ تُحفظ الملفات دون استخراج نص. في XAMPP، تأكد من أن `upload_max_filesize` و`post_max_size` في ملف `php.ini` المستخدم لا تقل عن `12M`، ثم أعد تشغيل Apache. شغّل `storage:link` للملفات العامة الأخرى في التطبيق؛ ملفات التقارير تبقى في التخزين الخاص ولا يجعلها هذا الرابط عامة.

```bash
composer install && npm install   # لكل من backend/ و frontend/
php artisan migrate --seed        # يزرع نفس بيانات العرض التجريبي أعلاه
php artisan storage:link
php artisan serve
npm run dev
```

استيراد Excel متاح من شاشة إدارة المرضى ويدعم `.xlsx` و`.xls` و`.csv` حتى 5 MB.

## رفع التقارير واستيراد المرضى والتنبيهات

- رفع الأدمن: `POST /api/admin/medical-reports` مع `patient_id`, `diagnosis_name`, و`file` (multipart/form-data). رفع المريض: `POST /api/patient/medical-reports` مع `diagnosis_name` و`file`؛ يحدد النظام المريض من الجلسة ولا يقبل `patient_id` من الطلب.
- يقبل رفع التقارير PDF وJPG/JPEG وPNG حتى 10 MB. تحفظ الملفات في قرص `reports` الخاص (`storage/app/private/reports`) وتُعرض من `GET /api/medical-reports/{id}/file` مع Bearer token. المريض يستطيع فتح تقاريره فقط، والأدمن يستطيع فتح تقارير المرضى. لا تُستخدم روابط ملفات عامة.
- إذا تجاوز الطلب حد PHP أو الخادم، ارفع `upload_max_filesize` و`post_max_size` إلى `12M` على الأقل (وزد حد الخادم الوسيط إن وجد) ثم أعد تشغيل الخادم.
- بعد النشر على نسخة كانت تحفظ تقاريرها في `storage/app/public`, شغّل `php artisan medical-reports:secure-storage` مرة واحدة لنقل الملفات القديمة إلى القرص الخاص وحذف النسخ العامة. يتحقق الأمر من النقل قبل إزالة النسخة القديمة، ويمكن إعادة تشغيله بأمان.
- استيراد المرضى متاح للأدمن عبر `POST /api/admin/patients/import` بالملف `file`؛ تتطابق عناوين الأعمدة العربية/الإنجليزية مع حقول المرضى، ويُعاد ملخص بعدد الصفوف المستوردة والأخطاء وأرقام صفوفها. النموذج متاح من زر **استيراد من إكسل** في شاشة إدارة المرضى.
- عند إنشاء فاتورة بحالة `overdue` ورصيد غير مسدد، ينشئ `InvoiceObserver` تنبيه `payment_overdue` غير مقروء مرتبطًا بالمريض والفاتورة ضمن عملية الحفظ؛ يظهر في صفحة التنبيهات ويُحدّث عدادها فور نجاح حفظ الفاتورة. كما يرسل النظام تذكير السداد للمريض عبر قنوات الإشعار المضبوطة.
- يرسل المريض طلب سداد جزئيًا مع إيصال تحويل PDF أو صورة حتى 10 MB من صفحة فواتيره. لا يتغير المدفوع أو المتبقي حتى يعتمد الأدمن الطلب؛ الإيصالات محفوظة في التخزين الخاص، ويستطيع الأدمن مراجعتها من صفحة الفواتير. عيّن `MANUAL_PAYMENT_INSTRUCTIONS` في `.env` لعرض بيانات التحويل للمرضى؛ هذه الميزة تسجل التحويلات اليدوية ولا تخصم مبالغ من بطاقة أو حساب بنكي تلقائيًا.


