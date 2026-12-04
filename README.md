# WGATE — بوابة الزقازيق العقارية

HTML/CSS/JS + PHP + MySQL — جاهز لـ XAMPP محلي وHostinger.

## المعاينة المحلية (XAMPP)

1. شغّل **Apache + MySQL** من XAMPP Control
2. المشروع مربوط على: `C:\xampp\htdocs\wgate` → `D:\REAL-ESTATE\wgate`
3. إعداد محلي في `config.local.php` (DB: `wgate` / root بدون باسورد)
4. افتح: **http://localhost/wgate/**

### حسابات تجريبية

| الدور | البريد | كلمة المرور |
|--------|---------|-------------|
| أدمن | admin@wgate.eg | Admin@12345 |
| مالك | owner@wgate.eg | Owner@123 |
| باحث | seeker@wgate.eg | Seeker@123 |

إعادة الـ seed عند الحاجة:

```bat
C:\xampp\php\php.exe D:\REAL-ESTATE\wgate\tools\seed_demo_only.php
```

## المنفّذ

### المرحلة 1
- واجهة عامة + عربي/EN + هوية WGATE
- Property منفصل عن Listing
- بحث/تصفية + عرض قائمة/خريطة
- صفحة إعلان + معرض صور + مفضلة + بلاغات
- لوحات: أدمن / معلن / باحث / مطور
- تعديل إعلان + رفع صور متعددة
- بانرات + تمييز
- كشف تكرارات ودمج للأدمن
- CSRF + حماية uploads + قفل install بعد التثبيت

### المرحلة 2
- مؤشرات المناطق `/market.php`
- اعرف قيمة عقارك `/valuation.php` (تقدير من مقارنات المنصة)

### خارج النطاق
- AI / مساعد / تقييم آلي متقدم / توسع جغرافي

## الرفع على Hostinger

1. أنشئ MySQL من hPanel
2. انسخ `config.local.php` إلى السيرفر وعدّل بيانات DB و`WGATE_URL` (`''` لو على جذر الدومين)
3. ارفع ملفات `wgate/` إلى `public_html`
4. تأكد صلاحية الكتابة على `assets/uploads`
5. افتح `/install.php` مرة واحدة **أو** استورد `sql/schema.sql` + `sql/seed_areas.sql`
6. احذف `install.php`
7. فعّل SSL من hPanel وغيّر كلمات المرور

> لا ترفع `config.local.php` بقيم XAMPP (root فارغ) للإنتاج.

## روابط مهمة

- الرئيسية `/`
- الإعلانات `/listings.php`
- مؤشرات `/market.php`
- التقييم `/valuation.php`
- الأدمن `/admin/`
- لوحة المستخدم `/dashboard/`
