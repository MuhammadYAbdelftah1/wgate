<?php
/**
 * WGATE - Professional Arabic -> English auto-translation.
 *
 * A real-estate dictionary (not word-for-word translation). Whenever Arabic
 * content is saved and the English field is empty, the English version is
 * generated automatically and saved with it - no approval step, and English
 * text a user typed manually is NEVER overwritten.
 *
 * Wiring: includes/bootstrap.php requires this file and calls
 * i18n_autofill_post() on every request. Because bootstrap runs before any
 * form handler reads $_POST, the dashboard listing create/edit forms, the
 * admin flows and the area/unit forms all get the auto-fill for free.
 * tools/backfill_en.php reuses the same generators for the one-off backfill.
 *
 * Glossary keys are stored in normalised Arabic (diacritics stripped,
 * alef forms unified, yeh forms unified, Arabic-Indic digits converted)
 * so lookups match however the Arabic was typed.
 */
declare(strict_types=1);

function i18n_has_arabic(string $s): bool
{
    return (bool) preg_match('/\p{Arabic}/u', $s);
}

function i18n_empty_en($v): bool
{
    return $v === null || trim((string) $v) === '';
}

/** Normalise Arabic for glossary lookup. */
function i18n_norm_ar(string $s): string
{
    $s = preg_replace('/[\x{064B}-\x{0652}\x{0670}\x{0640}]/u', '', $s) ?? $s;
    $s = str_replace(['أ', 'إ', 'آ', 'ٱ'], 'ا', $s);
    $s = str_replace('ى', 'ي', $s);
    $s = str_replace(['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'], ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'], $s);
    $s = preg_replace('/\s+/u', ' ', $s) ?? $s;
    return trim($s);
}

function i18n_type_map(): array
{
    static $map = null;
    if ($map !== null) return $map;
    $map = [
        'شقة مفروشة' => 'Furnished Apartment',
        'شقة ادارية' => 'Administrative Apartment',
        'شقة سكنية' => 'Residential Apartment',
        'شقة' => 'Apartment',
        'مكتب اداري' => 'Administrative Office',
        'مقر اداري' => 'Administrative Headquarters',
        'مكتب' => 'Office',
        'محل تجاري' => 'Shop',
        'محل' => 'Shop',
        'فيلا مستقلة' => 'Standalone Villa',
        'فيلا' => 'Villa',
        'دوبلكس' => 'Duplex',
        'ارض بها مبنى' => 'Land with Building',
        'ارض' => 'Land',
        'مبنى كامل' => 'Whole Building',
        'مبنى' => 'Building',
        'عمارة' => 'Building',
        'ميزان اداري' => 'Administrative Mezzanine',
        'ميزان' => 'Mezzanine Unit',
        'مسطح تجاري اداري' => 'Commercial / Administrative Space',
        'مسطح تجاري' => 'Commercial Space',
        'مسطح اداري' => 'Administrative Space',
        'شاليه' => 'Summer House',
        'استوديو' => 'Studio',
        'بنتهاوس' => 'Penthouse',
        'تاون هاوس' => 'Townhouse',
        'توين هاوس' => 'Twin House',
        'عيادة' => 'Clinic',
        'صيدلية' => 'Pharmacy',
        'مخزن' => 'Warehouse',
        'جراج' => 'Garage',
        'مزرعة' => 'Farm',
    ];
    return $map;
}

function i18n_finishing_en(string $fin): string
{
    static $map = null;
    if ($map === null) {
        $map = [
            'none' => 'Not Specified',
            'semi' => 'Semi-Finished',
            'full' => 'Fully Finished',
            'lux' => 'Super Lux',
            'standard' => 'Standard Finishing',
            'unknown' => 'Not Specified',
            'نصف تشطيب' => 'Semi-Finished',
            'نص تشطيب' => 'Semi-Finished',
            'تشطيب عادي' => 'Standard Finishing',
            'تشطيب سوبر لوكس' => 'Super Lux Finishing',
            'سوبر لوكس' => 'Super Lux',
            'الترا سوبر لوكس' => 'Ultra Super Lux',
            'متشطب' => 'Fully Finished',
            'تشطيب كامل' => 'Fully Finished',
            'بدون تشطيب' => 'Unfinished',
            'على الطوب' => 'Shell & Core',
            'طوب احمر' => 'Red Brick (Shell & Core)',
        ];
    }
    $key = trim($fin);
    if ($key === '') return '';
    if (isset($map[$key])) return $map[$key];
    $norm = i18n_norm_ar($key);
    return $map[$norm] ?? '';
}

function i18n_phrase_map(): array
{
    static $map = null;
    if ($map !== null) return $map;
    $map = array_merge(i18n_type_map(), [
        'للبيع' => 'for sale',
        'للايجار' => 'for rent',
        'تمليك' => 'freehold',
        'ايجار' => 'rent',
        'بيع' => 'sale',
        'في قلب' => 'in the heart of',
        'موقع استراتيجي' => 'a prime location',
        'موقع مميز' => 'a prime location',
        'موقع حيوي' => 'a vibrant location',
        'موقع راقي' => 'an upscale location',
        'على البحر مباشرة' => 'directly on the waterfront',
        'على البحر' => 'waterfront',
        'على البلازا' => 'on the plaza',
        'اطلالة على' => 'overlooking',
        'اطلالة' => 'view',
        'ثاني نمرة من' => 'second row from',
        'ثاني نمرة' => 'second row',
        'اول نمرة' => 'first row',
        'متفرع من' => 'branching off',
        'داون تاون' => 'Downtown',
        'وسط البلد' => 'Downtown',
        'بجوار' => 'next to',
        'خلف' => 'behind',
        'امام' => 'in front of',
        'قريب من' => 'close to',
        'بالقرب من' => 'near',
        'على بعد خطوات من' => 'steps away from',
        'على بعد' => 'a short distance from',
        'عند' => 'at',
        'داخل' => 'inside',
        'بين' => 'between',
        'وسط' => 'in the middle of',
        'فرصة استثمارية' => 'an investment opportunity',
        'فرصة ذهبية' => 'a golden opportunity',
        'فرصة' => 'an opportunity',
        'لا تفوت الفرصة' => "don't miss this opportunity",
        'لا تفوت' => "don't miss",
        'امتلك' => 'Own',
        'للاستثمار' => 'for investment',
        'للسكن والاستثمار' => 'for living and investment',
        'للسكن' => 'for living',
        'استثمار' => 'investment',
        'اسانسير' => 'elevator',
        'مصعد' => 'elevator',
        'واجهة رئيسية' => 'main frontage',
        'واجهة' => 'frontage',
        'مدخل رخام' => 'marble entrance',
        'مدخل' => 'entrance',
        'عدادات مستقلة' => 'separate utility meters',
        'عداد كهرباء' => 'electricity meter',
        'عداد مياه' => 'water meter',
        'عداد غاز' => 'gas meter',
        'عداد' => 'meter',
        'تكييف' => 'air conditioning',
        'مكيف' => 'air-conditioned',
        'نصف تشطيب' => 'semi-finished',
        'نص تشطيب' => 'semi-finished',
        'تشطيب سوبر لوكس' => 'Super Lux finishing',
        'تشطيب عادي' => 'standard finishing',
        'تشطيب كامل' => 'fully finished',
        'سوبر لوكس' => 'Super Lux',
        'الترا سوبر لوكس' => 'Ultra Super Lux',
        'متشطب' => 'fully finished',
        'تشطيب' => 'finishing',
        'بدون تشطيب' => 'unfinished',
        'على الطوب' => 'shell and core',
        'طوب احمر' => 'red brick',
        'غرف نوم' => 'bedrooms',
        'غرفة نوم' => 'bedroom',
        'غرف' => 'rooms',
        'حمامات' => 'bathrooms',
        'حمام' => 'bathroom',
        'ريسبشن' => 'reception',
        'مطبخ' => 'kitchen',
        'بلكونة' => 'balcony',
        'تراس' => 'terrace',
        'روف' => 'roof',
        'بدروم' => 'basement',
        'الدور الارضي' => 'ground floor',
        'دور ارضي' => 'ground floor',
        'ارضي' => 'ground floor',
        'الدور' => 'floor',
        'دور' => 'floor',
        'طابق' => 'floor',
        'برج رئيسي' => 'a main tower',
        'ابراج المتولي' => 'Al-Mutawali Towers',
        'ابراج' => 'towers',
        'برج' => 'tower',
        'كمبوند' => 'compound',
        'جامعة الزقازيق' => 'Zagazig University',
        'الزقازيق' => 'Zagazig',
        'الشرقية' => 'Sharqia',
        'مصر' => 'Egypt',
        'الجامعة' => 'the University',
        'القومية' => 'Al-Qawmiya',
        'طلبة عويضة' => 'Tolba Oweida',
        'الغشام' => 'Al-Ghasham',
        'الشريعي' => 'Al-Shariai',
        'دويدة' => 'Dawida',
        'ابو طرطور' => 'Abu Tartour',
        'المبرة' => 'Al-Mabarrah',
        'المتولي' => 'Al-Mutawali',
        'الزهور' => 'Al-Zohour',
        'السويس' => 'Suez',
        'كنتاكي' => 'KFC',
        'المصرية بلازا' => 'Al-Masriya Plaza',
        'مسجد' => 'mosque',
        'مستشفى' => 'hospital',
        'مدرسة' => 'school',
        'مول' => 'mall',
        'سوق' => 'market',
        'كنيسة' => 'church',
        'نادي' => 'club',
        'حديقة' => 'garden',
        'كوبري' => 'bridge',
        'محطة' => 'station',
        'المعلمين' => 'Al-Moalemin',
        'النحال اول' => 'Al-Nahal I',
        'النحال ثان' => 'Al-Nahal II',
        'النظام' => 'Al-Nizam',
        'المنتزه' => 'Al-Muntazah',
        'منشاة اباظة' => 'Manshiyet Abaza',
        'الزهور والزيتون' => 'Al-Zohour & Al-Zaytoun',
        'الحسينية' => 'Al-Hussainiya',
        'الحريبي' => 'Al-Haribi',
        'الحريري' => 'Al-Hariri',
        'فلل الجامعة' => 'University Villas',
        'تقسيم الجمعية التعاونية الاول' => '1st Cooperative Subdivision',
        'تقسيم الجمعية التعاونية الثاني' => '2nd Cooperative Subdivision',
        'تقسيم الجمعية التعاونية الرابع' => '4th Cooperative Subdivision',
        'تقسيم المهندسين' => 'Engineers Subdivision',
        'تقسيم ابو جاب الله' => 'Abu Jab Allah Subdivision',
        'تقسيم الحرية' => 'Al-Hurriya Subdivision',
        'تقسيم عاشور' => 'Ashour Subdivision',
        'تقسيم' => 'Subdivision',
        'عمارات بنك الاسكان والتعمير' => 'Housing Bank Buildings',
        'بنك الاسكان والتعمير' => 'Housing and Development Bank',
        'عمارات' => 'Buildings',
        'عمارة' => 'Building',
        'الصيادين' => 'Al-Sayadin',
        'حسن صالح' => 'Hassan Saleh',
        'قسم الجامع' => 'Qism Al-Jami',
        'يوسف بك' => 'Youssef Bey',
        'الحكماء' => 'Al-Hukamaa',
        'ابو طرطور خلف المبرة' => 'Abu Tartour / Al-Mabarrah',
        'الاشارة' => 'Al-Ishara',
        'كفر الزقازيق بحري' => 'Kafr Zagazig Bahari',
        'كفر العزيز' => 'Kafr Al-Aziz',
        'المنشية الجديدة' => 'New Manshiya',
        'الغشام شرق' => 'El-Ghasham East',
        'الغشام غرب' => 'El-Ghasham West',
        'حي المستشارين' => 'Consultants District',
        'حي الاطباء' => 'Doctors District',
        'حي السلام' => 'Hay El-Salam',
        'امتداد القومية' => 'El-Kawmia Extension',
        'صلاح سالم' => 'Salah Salem',
        'منطقة المحافظة' => 'Governorate Area',
        'صيدناوي' => 'Sidnawy',
        'الاحرار' => 'El-Ahrar',
        'حي مبارك الداخلي' => 'Hay Mubarak Internal',
        'عبد اللطيف حسانين' => 'Abdel Latif Hassanin',
        'حي المهندسين' => 'Hay El-Mohandiseen',
        'الجميزة' => 'El-Gemmaiza',
        'منشية مبارك' => 'Manshiyet Mubarak',
        'الكونت شديد' => 'El-Count Shedid',
        'شيبة البلد' => 'Shaibat El-Balad',
        'كفر محمد حسين' => 'Kafr Mohamed Hussein',
        'ناحية مدارس الشريف' => 'El-Sherif Schools Side',
        'مدارس الشريف' => 'El-Sherif Schools',
        'امتداد طريق هرية الجديد' => 'New Heria Road Extension',
        'الامن الغذائي' => 'Food Security Area',
        'شارع 90' => '90th Street',
        '99 لاند مارك' => '99 Landmark',
        'لاند مارك' => 'Landmark',
        'مشروع' => 'project',
        'هرية' => 'Heria',
        'الجديد' => 'New',
        'الجديدة' => 'New',
        'كفر' => 'Kafr',
        'منشية' => 'Manshiyet',
        'منشاة' => 'Manshiyet',
        'شيبة' => 'Shaibat',
        'البلد' => 'El-Balad',
        'مهندسين' => 'Engineers',
        'اطباء' => 'Doctors',
        'مستشارين' => 'Consultants',
        'الرئيسي' => 'Main',
        'الرئيسية' => 'Main',
        'الاول' => 'First',
        'الاولي' => 'First',
        'الثاني' => 'Second',
        'الثالث' => 'Third',
        'الرابع' => 'Fourth',
        'الخامس' => 'Fifth',
        'امتداد' => 'Extension',
        'جمعية تعاونية' => 'Cooperative Association',
        'مفروشة' => 'furnished',
        'المفروشة' => 'furnished',
        'مفروش' => 'furnished',
        'المفروش' => 'furnished',
        'غير مفروشة' => 'unfurnished',
        'جديد' => 'new',
        'جديدة' => 'new',
        'فاخر' => 'luxury',
        'الفاخر' => 'luxury',
        'فاخرة' => 'luxury',
        'الفاخرة' => 'luxury',
        'مميز' => 'prime',
        'المميز' => 'prime',
        'مميزة' => 'prime',
        'المميزة' => 'prime',
        'حديث' => 'modern',
        'الحديث' => 'modern',
        'راقي' => 'upscale',
        'الراقي' => 'upscale',
        'هادئ' => 'quiet',
        'مستقلة' => 'standalone',
        'المستقلة' => 'standalone',
        'مستقل' => 'standalone',
        'المستقل' => 'standalone',
        'كامل' => 'whole',
        'الكامل' => 'whole',
        'كاملة' => 'whole',
        'الكاملة' => 'whole',
        'واسعة' => 'spacious',
        'الواسعة' => 'spacious',
        'واسع' => 'spacious',
        'الواسع' => 'spacious',
        'مشمسة' => 'sunny',
                'في' => 'in',
        'جميل' => 'beautiful',
        'جميلة' => 'beautiful',
        'شقة جميلة' => 'Beautiful apartment',
        'ممتاز' => 'excellent',
        'ممتازة' => 'excellent',
        'كبير' => 'large',
        'كبيرة' => 'large',
        'صغير' => 'small',
        'صغيرة' => 'small',
        'نظيف' => 'clean',
        'نظيفة' => 'clean',
        'مطلة على' => 'overlooking',
        'مطلة' => 'overlooking',

        'مساحة' => 'area',
        'المساحة' => 'area',
        'سعر' => 'price',
        'السعر' => 'price',
        'جنيه' => 'EGP',
        'شهريا' => 'per month',
        'سنويا' => 'per year',
        'مقدم' => 'down payment',
        'تقسيط' => 'instalments',
        'كاش' => 'cash',
        'سنوي' => 'annual',
        'شهري' => 'monthly',
        'مالك مباشر' => 'direct from the owner',
        'من المالك مباشرة' => 'direct from the owner',
        'بدون وسيط' => 'no middleman',
        'بدون عمولة' => 'no commission',
        'تسليم فوري' => 'immediate handover',
        'جاهز للسكن' => 'ready to move in',
        'جاهز' => 'ready',
        'كهرباء' => 'electricity',
        'مياه' => 'water',
        'غاز' => 'gas',
        'صرف صحي' => 'sewage',
        'انترنت' => 'internet',
        'واي فاي' => 'Wi-Fi',
        'امن' => 'security',
        'حارس' => 'caretaker',
        'بواب' => 'doorman',
        'جراج خاص' => 'private garage',
        'جراج' => 'garage',
        'تجريبي' => 'demo',
        'تجريبية' => 'demo',
        'اعلان' => 'listing',
        'سنة' => 'year',
        'شهر' => 'month',
        'يوم' => 'day',
        'اسبوع' => 'week',
        'الشارع' => 'the street',
        'الطريق' => 'the road',
        'الميدان' => 'the square',
        'الحي' => 'the district',
        'القرية' => 'the village',
        'المنطقة' => 'the area',
        'البرج' => 'the tower',
        'العمارة' => 'the building',
        'الفيلا' => 'the villa',
        'الشقة' => 'the apartment',
        'المحل' => 'the shop',
        'المكتب' => 'the office',
        'الارض' => 'the land',
        'ال' => 'the ',
        'الي' => 'to',
        'الذي' => 'which',
        'التي' => 'which',
        'الان' => 'now',
        'اليوم' => 'today',
        'الله' => 'Allah',
        'الا' => 'except',
        'عبد الله' => 'Abdullah',
        'محمد علي' => 'Mohamed Ali',
        'علي' => 'on',
        'محمد' => 'Mohamed',
        'ممدوح' => 'Mamdouh',
        'احمد' => 'Ahmed',
        'اسماعيل' => 'Ismail',
        'حسين' => 'Hussein',
        'مصطفى' => 'Mostafa',
        'ابراهيم' => 'Ibrahim',
        'عبد' => 'Abdel',
        'اللطيف' => 'Latif',
        'خالد' => 'Khaled',
        'عمرو' => 'Amr',
        'طارق' => 'Tarek',
        'وليد' => 'Walid',
        'سيد' => 'Sayed',
        'حسن' => 'Hassan',
        'يوسف' => 'Youssef',
        'عمر' => 'Omar',
        'كريم' => 'Karim',
        'شريف' => 'Sherif',
        'هاني' => 'Hani',
        'سامح' => 'Sameh',
        'اشرف' => 'Ashraf',
        'محمود' => 'Mahmoud',
        'سعيد' => 'Saeed',
        'فتحي' => 'Fathy',
        'رمضان' => 'Ramadan',
        'جمعة' => 'Gomaa',
        'مباشر' => 'direct',
        'مباشرة' => 'directly',
        'خدمات' => 'services',
        'خدمة' => 'service',
        'دقائق' => 'minutes',
        'دقيقة' => 'minute',
        'فقط' => 'only',
        'يبدا' => 'starts',
        'بعد' => 'after',
        'قبل' => 'before',
        'خصم' => 'discount',
        'الخصم' => 'the discount',
        'متاح' => 'available',
        'متاحة' => 'available',
        'التواصل' => 'contact',
        'تواصل' => 'contact',
        'واتس' => 'WhatsApp',
        'واتساب' => 'WhatsApp',
        'الخاص' => 'private',
        'خاص' => 'private',
        'التسويق' => 'marketing',
        'العقاري' => 'real estate',
        'العقارية' => 'real estate',
        'نمرة' => 'row',
        'الادارة' => 'management',
        'ادارة' => 'management',
        'التشغيل' => 'operation',
        'سنوات' => 'years',
        'تغير' => 'change',
        'الاسعار' => 'prices',
        'اسعار' => 'prices',
        'نفاذ' => 'sold out',
        'الوحدات' => 'units',
        'وحدات' => 'units',
        'وحدة' => 'unit',
        'للتواصل' => 'to contact',
        'معنا' => 'with us',
        'للاستفسار' => 'for enquiries',
        'او' => 'or',
        'الترتيب' => 'arrangement',
        'للمعاينة' => 'for viewing',
        'الاستثمار' => 'investment',
        'الامثل' => 'ideal',
        'المثالي' => 'ideal',
        'للانشطة' => 'for activities',
        'الانشطة' => 'activities',
        'التجارية' => 'commercial',
        'بالجملة' => 'wholesale',
        'المميزة' => 'featured',
        'القائمة' => 'list',
        'الماركات' => 'brands',
        'العالمية' => 'international',
        'كاسل' => 'Castle',
        'البلازا' => 'the plaza',
        'بلازا' => 'plaza',
        'المول' => 'the mall',
        'كافيهات' => 'cafes',
        'مطاعم' => 'restaurants',
        'محلات' => 'shops',
        'مكاتب' => 'offices',
        'عيادات' => 'clinics',
        'شركات' => 'companies',
        'بنك' => 'bank',
        'البنك' => 'the bank',
        'معمل' => 'lab',
        'موقع' => 'location',
        'الموقع' => 'the location',
        'يوجد' => 'there is',
        'تصلح' => 'suitable',
        'تصلح ل' => 'suitable for',
        'جميع' => 'all',
        'قطعة' => 'plot',
        'قطع' => 'pieces',
        'قطع الريسبشن' => 'reception pieces',
        'ريسبشن 3 قطع' => '3-piece reception',
        'ريسبشن 2 قطع' => '2-piece reception',
        'ريسبشن 4 قطع' => '4-piece reception',
        'مكون من' => 'comprising',
        'طوابق' => 'floors',
        'مصنع' => 'factory',
        'مجمع سكني' => 'residential complex',
        'سكني' => 'residential',
        'تجاري' => 'commercial',
        'شراء' => 'buying',
        'الاهلي' => 'national',
        'غير مذكور' => 'not mentioned',
        'الاستخدام' => 'use',
        'بحي' => 'in the district',
        'المتميز' => 'distinguished',
        'والمال والاعمال' => 'money and business',
        'الايقوني' => 'iconic',
        'الحزام الاخضر' => 'green belt',
        'العام' => 'public',
        'والجهات' => 'and the authorities',
        'المطلة على' => 'overlooking',
        'والجمال' => 'and beauty',
        'الجلوس' => 'sitting',
        'والاسترخاء' => 'and relaxation',
        'والهدوء' => 'and quiet',
        'والراحة' => 'and comfort',
        'الراحة' => 'comfort',
        'الاطلالة' => 'the view',
        'الساحرة' => 'charming',
        'الذهبية' => 'golden',
        'الجغرافي' => 'geographical',
        'الاستراتيجي' => 'strategic',
        'الهادئ' => 'quiet',
        'القريب' => 'near',
        'المدارس' => 'schools',
        'المستشفيات' => 'hospitals',
        'المراكز' => 'centres',
        'المرافق' => 'facilities',
        'البنية التحتية' => 'infrastructure',
        'المتكاملة' => 'integrated',
        'الحديثة' => 'modern',
        'المتطورة' => 'advanced',
        'الامنة' => 'safe',
        'المؤمنة' => 'secured',
        'المجهزة' => 'equipped',
        'بالكامل' => 'fully',
        'الاستثنائي' => 'exceptional',
        'الفريد' => 'unique',
        'النادر' => 'rare',
        'السكن' => 'housing',
        'العائلي' => 'family',
        'المريح' => 'comfortable',
        'الصحي' => 'healthy',
        'الاجتماعي' => 'social',
        'الثقافي' => 'cultural',
        'الترفيهي' => 'entertainment',
        'الرياضي' => 'sports',
        'التعليمي' => 'educational',
        'الطبي' => 'medical',
        'الصناعي' => 'industrial',
        'الزراعي' => 'agricultural',
        'السياحي' => 'tourist',
        'بمركز' => 'in the centre of',
        'محافظة' => 'governorate',
        'للاقامة' => 'for residence',
        'دواجن' => 'poultry',
        'مزارع' => 'farms',
        'فيلات' => 'villas',
        'منازل' => 'houses',
        'بالتقسيط' => 'in instalments',
        'القواعد الخرسانية' => 'concrete bases',
        'تتحمل' => 'can bear',
        'ادوار' => 'floors',
        'يستخدم' => 'used',
        'عقد' => 'contract',
        'لمدة' => 'for a period of',
        'قابل للتفاوض' => 'negotiable',
        'السعر قابل للتفاوض' => 'price is negotiable',
        'مطلوب' => 'wanted',
        'الشهر' => 'the month',
        'الشهرية' => 'monthly',
        'السنوية' => 'annual',
        'المدخل' => 'the entrance',
        'الواجهه' => 'the frontage',
        'الرئيسيه' => 'Main',
        'التشطيب' => 'the finishing',
        'السباكة' => 'plumbing',
        'الكهرباء' => 'the electricity',
        'النجارة' => 'carpentry',
        'الدهانات' => 'painting',
        'عدادات' => 'meters',
        'غاز طبيعي' => 'natural gas',
        'طبيعي' => 'natural',
        'تليفون' => 'phone',
        'التليفون' => 'the phone',
        'هاتف' => 'phone',
        'العنوان' => 'address',
        'عنوان' => 'address',
        'تفاصيل' => 'details',
        'التفاصيل' => 'details',
        'للمزيد' => 'for more',
        'للمزيد من التفاصيل' => 'for more details',
        'الصور' => 'photos',
        'صور' => 'photos',
        'فيديو' => 'video',
        'احجز الان' => 'book now',
        'اتصل بنا' => 'call us',
        'اتصل' => 'call',
        'شركة' => 'company',
        'الشركة' => 'the company',
        'عقارات' => 'properties',
        'عقار' => 'property',
        'العقار' => 'the property',
        'العقارات' => 'properties',
        'غرفة' => 'room',
        'الغرفة' => 'the room',
        'صالة' => 'hall',
        'الصالة' => 'the hall',
        'مطبخ امريكي' => 'American kitchen',
        'امريكي' => 'American',
        'الحديقة' => 'the garden',
        'خاصة' => 'private',
        'الخاصة' => 'private',
        'مسبح' => 'pool',
        'حمام سباحة' => 'swimming pool',
        'الجراج' => 'the garage',
        'باركينج' => 'parking',
        'الامن' => 'security',
        'حراسة' => 'guarding',
        'البواب' => 'the doorman',
        'الاسانسير' => 'the elevator',
        'التكييف' => 'air conditioning',
        'مركزي' => 'central',
        'تكييف مركزي' => 'central air conditioning',
        'انتركم' => 'intercom',
        'دش' => 'satellite dish',
        'سخان' => 'water heater',
        'السخان' => 'the water heater',
        'شبابيك' => 'windows',
        'الوميتال' => 'aluminium',
        'خشب' => 'wood',
        'سيراميك' => 'ceramic',
        'بورسلين' => 'porcelain',
        'رخام' => 'marble',
        'الرخام' => 'marble',
        'دهان' => 'paint',
        'الاستلام' => 'handover',
        'استلام' => 'handover',
        'فوري' => 'immediate',
        'فورا' => 'immediately',
        'مساحه' => 'area',
        'المساحه' => 'area',
        'شاهد' => 'see',
        'احجز' => 'book',
        'زيارة' => 'visit',
        'لزيارة' => 'to visit',
        'موقعنا' => 'our location',
        'مكتبنا' => 'our office',
        'غرفتين' => 'two rooms',
        'ثلاث غرف' => 'three rooms',
        'حمامين' => 'two bathrooms',
        'مزرعة كاملة' => 'a whole farm',
        'قطعة ارض' => 'a plot of land',
        'ارض كاملة' => 'a whole plot of land',
        'فيلا جميلة' => 'Beautiful villa',
        'الموقع المميز' => 'the prime location',
        'ومساحة' => 'and area',
        'وغرف' => 'and rooms',
        'وحمامات' => 'and bathrooms',
        'ودور' => 'and floor',
        'واسانسير' => 'and elevator',
        'ومطبخ' => 'and kitchen',
        'وبلكونة' => 'and balcony',
        'بالدور الارضي' => 'on the ground floor',
        'بالدور' => 'on the floor',        'من' => 'from',
        'منطقة' => 'area',
        'قسط' => 'instalment',
        'قسطا' => 'instalment',
        'اقساط' => 'instalments',
        'اداري' => 'administrative',
        'فندقي' => 'hotel',
        'فندق' => 'hotel',
        'متوفر' => 'available',
        'متوفرة' => 'available',
        'متر مربع' => 'sqm',
        'مربع' => 'square',
        'جانبي' => 'side',
        'الجانبي' => 'side',
        'قريب' => 'near',
        'قريبة' => 'near',
        'مالك' => 'owner',
        'المالك' => 'the owner',
        'من المالك' => 'from the owner',
        'مهمة' => 'important',
        'الحيوية' => 'vital',
        'حيوي' => 'vital',
        'بالقرب' => 'nearby',
        'المتبقية' => 'remaining',
        'متبقي' => 'remaining',
        'الكمية محدودة' => 'limited availability',
        'محدودة' => 'limited',
        'سارع' => 'hurry',
        'بالحجز' => 'to book',
        'للحجز' => 'to book',
        'عروض' => 'offers',
        'العروض' => 'offers',
        'عرض' => 'offer',
        'العرض' => 'the offer',
        'خصومات' => 'discounts',
        'تسهيلات' => 'facilities',
        'في السداد' => 'in payment',
        'السداد' => 'payment',
        'الدفع' => 'payment',
        'دفع' => 'payment',
        'الحجز' => 'booking',
        'تشطيبات' => 'finishes',
        'التشطيبات' => 'finishes',
        'ديكور' => 'decor',
        'الديكور' => 'decor',
        'اثاث' => 'furniture',
        'الاثاث' => 'furniture',
        'اجهزة' => 'appliances',
        'الاجهزة' => 'appliances',
        'كهربائية' => 'electrical',
        'مكيفات' => 'air conditioners',
        'مطابخ' => 'kitchens',
        'الغرف' => 'rooms',
        'الصالات' => 'halls',
        'الريسبشن' => 'the reception',
        'الادوار' => 'floors',
        'الطوابق' => 'floors',
        'الروف' => 'the roof',
        'البدروم' => 'the basement',
        'السطح' => 'the roof',
        'سطح' => 'roof',
        'موقف' => 'parking',
        'المواقف' => 'parking',
        'مواقف' => 'parking',
        'سيارات' => 'cars',
        'السيارات' => 'cars',
        'سيارة' => 'car',
        'السيارة' => 'the car',
        'السلالم' => 'stairs',
        'سلالم' => 'stairs',
        'سلم' => 'stairs',
        'السلم' => 'the stairs',
        'المصعد' => 'the elevator',
        'المياه' => 'water',
        'الغاز' => 'gas',
        'الصرف' => 'sewage',
        'صرف' => 'sewage',
        'الصرف الصحي' => 'sewage',
        'سباكة' => 'plumbing',
        'نجارة' => 'carpentry',
        'دهانات' => 'painting',
        'البوتاجاز' => 'cooker',
        'بوتاجاز' => 'cooker',
        'الثلاجة' => 'fridge',
        'ثلاجة' => 'fridge',
        'الغسالة' => 'washing machine',
        'غسالة' => 'washing machine',
        'الشقق' => 'apartments',
        'شقق' => 'apartments',
        'الفلل' => 'villas',
        'فلل' => 'villas',
        'العمارات' => 'buildings',
        'الابراج' => 'towers',
        'المباني' => 'buildings',
        'مباني' => 'buildings',
        'الاراضي' => 'lands',
        'اراضي' => 'lands',
        'المحلات' => 'the shops',
        'المكاتب' => 'the offices',
        'المطاعم' => 'the restaurants',
        'الكافيهات' => 'the cafes',
        'الفنادق' => 'hotels',
        'فنادق' => 'hotels',
        'الصيدليات' => 'pharmacies',
        'صيدليات' => 'pharmacies',
        'البلكونات' => 'balconies',
        'بلكونات' => 'balconies',
        'التراسات' => 'terraces',
        'تراسات' => 'terraces',
        'الحدائق' => 'gardens',
        'حدائق' => 'gardens',
        'المسابح' => 'pools',
        'مسابح' => 'pools',
        'الملاعب' => 'playgrounds',
        'ملاعب' => 'playgrounds',
        'القاعات' => 'halls',
        'قاعات' => 'halls',
        'الاستقبال' => 'reception',
        'استقبال' => 'reception',
        'البوابة' => 'gate',
        'بوابة' => 'gate',
        'البوابات' => 'gates',
        'بوابات' => 'gates',
        'السور' => 'fence',
        'سور' => 'fence',
        'الكاميرات' => 'cameras',
        'كاميرات' => 'cameras',
        'المراقبة' => 'surveillance',
        'مراقبة' => 'surveillance',
        'الستالايت' => 'satellite',
        'ستالايت' => 'satellite',
        'الواي فاي' => 'Wi-Fi',
        'الانترنت' => 'internet',
        'الهاتف' => 'phone',
        'الموبايل' => 'mobile',
        'موبايل' => 'mobile',
        'الخط' => 'line',
        'خط' => 'line',
        'العلوي' => 'upper',
        'علوي' => 'upper',
        'السفلي' => 'lower',
        'سفلي' => 'lower',
        'السادس' => 'sixth',
        'السابع' => 'seventh',
        'الثامن' => 'eighth',
        'التاسع' => 'ninth',
        'العاشر' => 'tenth',
        'الدور الاول' => 'first floor',
        'الدور الثاني' => 'second floor',
        'الدور الثالث' => 'third floor',
        'الدور الرابع' => 'fourth floor',
        'الدور الخامس' => 'fifth floor',
        'طابق اول' => 'first floor',
        'طابق ثاني' => 'second floor',
        'السوق' => 'the market',
        'المدرسة' => 'the school',
        'المستشفى' => 'the hospital',
        'المسجد' => 'the mosque',
        'الكنيسة' => 'the church',
        'النادي' => 'the club',
        'الكوبري' => 'the bridge',
        'المحطة' => 'the station',
        'المطار' => 'the airport',
        'مطار' => 'airport',
        'جامعة' => 'university',
        'مدارس' => 'schools',
        'مستشفيات' => 'hospitals',
        'مراكز' => 'centres',
        'القاهرة' => 'Cairo',
        'الجيزة' => 'Giza',
        'الاسكندرية' => 'Alexandria',
        'الدقهلية' => 'Dakahlia',
        'الغربية' => 'Gharbia',
        'المنوفية' => 'Menoufia',
        'القليوبية' => 'Qalyubia',
        'الاسماعيلية' => 'Ismailia',
        'بورسعيد' => 'Port Said',
        'الفيوم' => 'Fayoum',
        'بني سويف' => 'Beni Suef',
        'المنيا' => 'Minya',
        'اسيوط' => 'Assiut',
        'سوهاج' => 'Sohag',
        'قنا' => 'Qena',
        'الاقصر' => 'Luxor',
        'اسوان' => 'Aswan',
        'البحر الاحمر' => 'Red Sea',
        'مطروح' => 'Matrouh',
        'الوادي الجديد' => 'New Valley',
        'البحيرة' => 'Beheira',
        'كفر الشيخ' => 'Kafr El-Sheikh',
        'دمياط' => 'Damietta',
        'المدينة' => 'city',
        'مدينة' => 'city',
        'المدن' => 'cities',
        'مدن' => 'cities',
        'المركز' => 'centre',
        'مركز' => 'centre',        'محطة القطار' => 'train station',
        'محطة المترو' => 'metro station',
        'قطار' => 'train',
        'مترو' => 'metro',
        'ترام' => 'tram',
        'اتوبيس' => 'bus',
        'مواصلات' => 'transport',
        'وسائل المواصلات' => 'means of transport',
        'قريب من' => 'near',
        'بعيد عن' => 'far from',
        'داخل' => 'inside',
        'خارج' => 'outside',
        'امام' => 'in front of',
        'خلف' => 'behind',
        'بجانب' => 'next to',
        'بجوار' => 'next to',
        'بين' => 'between',
        'فوق' => 'above',
        'تحت' => 'under',
        'وسط' => 'in the middle of',
        'نهاية' => 'end of',
        'بداية' => 'beginning of',
        'اخر' => 'last',
        'جديد' => 'new',
        'قديم' => 'old',
        'كبير' => 'large',
        'صغير' => 'small',
        'ضيق' => 'narrow',
        'طويل' => 'long',
        'قصير' => 'short',
        'عالي' => 'high',
        'منخفض' => 'low',
        'مرتفع' => 'high',
        'مزدحم' => 'busy',
        'نظيف' => 'clean',
        'جميل' => 'beautiful',
        'رائع' => 'wonderful',
        'فاخر' => 'luxurious',
        'انيق' => 'elegant',
        'حديث' => 'modern',
        'عصري' => 'modern',
        'تقليدي' => 'traditional',
        'كلاسيكي' => 'classic',
        'مريح' => 'comfortable',
        'واسع' => 'spacious',        'شارع القومية الرئيسي' => 'Al-Qawmiya Main Street',
        'شارع القومية' => 'Al-Qawmiya Street',
        'شارع طلبة عويضة' => 'Tolba Oweida Street',
        'شارع الغشام' => 'Al-Ghasham Street',
        'شارع صلاح سالم' => 'Salah Salem Street',
        'شارع المحافظة' => 'Al-Muhafaza Street',
        'شارع المشير احمد اسماعيل' => 'Field Marshal Ahmed Ismail Street',
        'شارع الرملية' => 'El-Ramliya Street',
        'شارع الجامعة' => 'University Street',
        'ميدان القومية' => 'Al-Qawmiya Square',
        'ميدان عرابي' => 'Orabi Square',
        'جامعة الزقازيق' => 'Zagazig University',
        'طريق هرية الجديد' => 'New Heria Road',
        'طريق الزقازيق' => 'Zagazig Road',
        'كوبري القومية' => 'Al-Qawmiya Bridge',
        'حي القومية' => 'Al-Qawmiya District',
        'سعر' => 'price',
        'مواصفات' => 'specifications',
        'متر' => 'metres',
        'مبنى' => 'building',
        'مبني' => 'building',
        'منك' => 'from',
        'نادر' => 'rare',
        'تغيير' => 'change',
        'نفاد' => 'sold out',
        'نفاذ' => 'sold out',
        'للاستفسار' => 'for enquiries',
        'للاتصال' => 'to contact',
        'بواسطة' => 'by',
        'راحة' => 'comfort',
        'خصوصية' => 'privacy',
        'وخصوصية' => 'and privacy',
        'يعكس' => 'reflects',
        'فخامة' => 'luxury',
        'التصميم' => 'the design',
        'تصميم' => 'design',
        'العصري' => 'modern',
        'الحديث' => 'modern',
        'لامتلك' => 'own it',
        'امتلك' => 'own',
        'الاستثمار' => 'investment',
        'استثمار' => 'investment',
        'فرصة' => 'opportunity',
        'الفرصة' => 'the opportunity',
        'ذهبية' => 'golden',
        'لا تفوت' => "don't miss",
        'لا تفوتها' => "don't miss it",
        'يعني' => 'meaning',
        'بها' => 'with it',
        'فيها' => 'in it',
        'عليها' => 'on it',
        'لها' => 'for it',
        'منها' => 'from it',
        'منهم' => 'from them',
        'منذ' => 'since',
        'بقرية' => 'in the village',
        'بالقرية' => 'in the village',
        'قيراط' => 'qirat',
        'القيراط' => 'the qirat',
        'فدان' => 'feddan',
        'الفدان' => 'the feddan',
        'مبان' => 'buildings',
        'خرسانية' => 'concrete',
        'الخرسانية' => 'concrete',
        'خرساني' => 'concrete',
        'قائمة' => 'existing',
        'قائم' => 'existing',
        'كان' => 'was',
        'حتى' => 'up to',
        'وايت' => 'White',
        'للتسويق' => 'for marketing',
        'تسويق' => 'marketing',
        'مستقل' => 'standalone',
        'جزء' => 'part',
        'للاستخدام' => 'for use',
        'يحتاج' => 'needs',
        'بسيطة' => 'simple',
        'مطلة' => 'overlooking',
        'مطلة على' => 'overlooking',
        'تطل' => 'overlooking',
        'تطل على' => 'overlooking',
        'نطل' => 'overlooking',
        'التاثيث' => 'furnishing',
        'تاثيث' => 'furnishing',
        'موزعة' => 'distributed',
        'موزع' => 'distributed',
        'تموزع' => 'distributed',
        'كبيرة' => 'large',
        'كبار' => 'large',
        'المعيشة' => 'living',
        'معيشة' => 'living',
        'غرفة المعيشة' => 'living room',
        'مجهز' => 'equipped',
        'السقف' => 'the ceiling',
        'سقف' => 'ceiling',
        'مفتوح' => 'open',
        'جيسون بورد' => 'gypsum board',
        'جبس بورد' => 'gypsum board',
        'التجهيزات' => 'fixtures',
        'تجهيزات' => 'fixtures',
        'مع' => 'with',
        'معظم' => 'most',
        'معا' => 'together',
        'معروف' => 'well-known',
        'معالم' => 'landmarks',
        'معرض' => 'showroom',
        'معهد' => 'institute',
        'معمل' => 'lab',
        'عليك' => 'you should',
        'شرقية' => 'Sharqia',
        'جدا' => 'very',
        'اللي' => 'which',
        'اللى' => 'which',
        'نوعية' => 'quality',
        'نوية' => 'quality',
        'اصالة' => 'authenticity',
        'واصالة' => 'and authenticity',
        'قبطان' => 'captain',
        'الكابتن' => 'the Captain',
        'كابتن' => 'Captain',
        'مستر' => 'Mr.',
        'بحر' => 'waterfront',
        'به' => 'in it',
        'لل' => 'for the',
        'مناسب' => 'suitable',
        'مناسبة' => 'suitable',
        'الترخيص' => 'the licence',
        'ترخيص' => 'licence',
        'يناسب' => 'suits',
        'تحاليل' => 'labs',
        'معامل تحاليل' => 'labs',
        'مدة' => 'duration',
        'بزيادة' => 'with an increase',
        'زيادة' => 'increase',
        'قمع' => 'pieces',
        'ماستر' => 'master',
        'عدد' => '',
        'رقم' => 'number',
        'كل' => 'all',
        'لكل' => 'for all',
        'راقي' => 'elegant',
        'راقية' => 'elegant',
        'بال' => 'with the',
        'قوية' => 'strong',
        'قوي' => 'strong',
        'لصلح' => 'suitable for',
        'صلح' => 'suitable',
        'الكبرى' => 'major',
        'كبرى' => 'major',
        'حقيقية' => 'real',
        'حقيقي' => 'real',
        'واحدة' => 'one',
        'اقوى' => 'strongest',
        'المناطق' => 'the areas',
        'مناطق' => 'areas',
        'مقرات' => 'headquarters',
        'معاهد' => 'institutes',
        'شقة' => 'apartment',
        'فيلا' => 'villa',
        'محل' => 'shop',
        'مكتب' => 'office',
        'ارض' => 'land',
        'دوبلكس' => 'duplex',
        'ميزان' => 'mezzanine',
        'مقر' => 'headquarters',
        'مسطح' => 'space',
        'الرئيسية' => 'Main',        'بحمام خاص' => 'with a private bathroom',
        'بحمام' => 'with a bathroom',
        'بمطبخ' => 'with a kitchen',
        'بغرفة' => 'with a room',
        'بغرف' => 'with rooms',
        'بشرفة' => 'with a balcony',
        'ببلكونة' => 'with a balcony',
        'باسانسير' => 'with an elevator',
        'بجراج' => 'with a garage',
        'بحديقة' => 'with a garden',
        'بمسبح' => 'with a pool',
        'بمدخل' => 'with an entrance',
        'بواجهة' => 'with a frontage',
        'بمساحة' => 'with an area of',
        'بسعر' => 'at a price of',
        'بدور' => 'on a floor',
        'بطابق' => 'on a floor',
        'بموقع' => 'in a location',
        'بشارع' => 'on a street',
        'بمنطقة' => 'in an area',
        'بفيلا' => 'with a villa',
        'بشقة' => 'with an apartment',
        'بمكتب' => 'with an office',
        'بمحل' => 'with a shop',
        'بعمارة' => 'in a building',
        'ببرج' => 'in a tower',
        'بحي' => 'in a district',
        'بمدينة' => 'in a city',
        'بقرية' => 'in a village',
        'بمدرسة' => 'with a school',
        'بمستشفى' => 'with a hospital',
        'بمسجد' => 'with a mosque',
        'بنادي' => 'with a club',
        'بمول' => 'with a mall',
        'بسوق' => 'with a market',
        'بكوبري' => 'with a bridge',
        'بمحطة' => 'with a station',
        'بجامعة' => 'with a university',
        'بحدائق' => 'with gardens',
        'بملاعب' => 'with playgrounds',
        'بمسابح' => 'with pools',
        'بتراسات' => 'with terraces',
        'ببلكونات' => 'with balconies',
        'بغرفتين' => 'with two rooms',
        'بثلاث غرف' => 'with three rooms',
        'بحمامين' => 'with two bathrooms',
        'بمطبخ امريكي' => 'with an American kitchen',
        'بمطبخ مفتوح' => 'with an open kitchen',
        'بريسبشن' => 'with a reception',
        'بصالة' => 'with a hall',
        'بصالات' => 'with halls',
        'برووف' => 'with a roof',
        'ببدروم' => 'with a basement',
        'بسطح' => 'with a roof',
        'بموقف' => 'with parking',
        'بسيارات' => 'with cars',
        'بسلالم' => 'with stairs',
        'بمصعد' => 'with an elevator',
        'بكهرباء' => 'with electricity',
        'بمياه' => 'with water',
        'بغاز' => 'with gas',
        'بتليفون' => 'with a phone',
        'بانترنت' => 'with internet',
        'بواي فاي' => 'with Wi-Fi',
        'بانتركم' => 'with an intercom',
        'بدش' => 'with a satellite dish',
        'بسخان' => 'with a water heater',
        'بتكييف' => 'with air conditioning',
        'بتكييف مركزي' => 'with central air conditioning',
        'باثاث' => 'with furniture',
        'باجهزة' => 'with appliances',
        'بديكور' => 'with decor',
        'بتشطيب' => 'with finishing',
        'بتشطيبات' => 'with finishes',
        'بدهانات' => 'with painting',
        'بسباكة' => 'with plumbing',
        'بنجارة' => 'with carpentry',
        'بعدادات' => 'with meters',
        'بعداد' => 'with a meter',
        'بامن' => 'with security',
        'بحراسة' => 'with guarding',
        'ببواب' => 'with a doorman',
        'بكاميرات' => 'with cameras',
        'بمراقبة' => 'with surveillance',
        'ببوابة' => 'with a gate',
        'بسور' => 'with a fence',
        'باطلالة' => 'with a view',
        'بفيو' => 'with a view',
        'بمنظر' => 'with a view',
        'بهدوء' => 'quietly',
        'بامان' => 'safely',
        'براحة' => 'comfortably',
        'بسهولة' => 'easily',
        'بسرعة' => 'quickly',
        'بالتقسيط' => 'in instalments',
        'بمقدم' => 'with a down payment',
        'بقسط' => 'with an instalment',
        'باقساط' => 'with instalments',
        'بعقد' => 'with a contract',
        'باستلام' => 'with handover',
        'باستلام فوري' => 'with immediate handover',        'حتي' => 'until',
        'حتى' => 'until',
        'نبيع' => 'we sell',
        'افضل' => 'best',
        'الافضل' => 'the best',
        'اكثر' => 'more',
        'الاكثر' => 'the most',
        'يقع' => 'located',
        'ويقع' => 'and located',
        'للاطلاع' => 'for viewing',
        'للطلب' => 'for ordering',
        'اطلاع' => 'viewing',
        'طلب' => 'order',
        'طلبات' => 'requests',
        'استراتيجي' => 'strategic',        'شارع' => 'street',
        'الشارع' => 'the street',
        'ميدان' => 'square',
        'الحي' => 'the district',
        'السكني' => 'residential',
        'الطريق' => 'the road',        'صفقة' => 'deal',
        'الصفقة' => 'the deal',
        'صفقات' => 'deals',
        'الصفقات' => 'the deals',
        'استثمارية' => 'investment',
        'الاستثمارية' => 'investment',
        'استثماري' => 'investment',
        'الاستثماري' => 'investment',
        'شوارع' => 'streets',
        'الشوارع' => 'the streets',
        'أسعار' => 'prices',
        'الأسعار' => 'the prices',
        'اسعار' => 'prices',
        'الاسعار' => 'the prices',
        'عقاري' => 'real estate',
        'العقاري' => 'real estate',
        'عقارية' => 'real estate',
        'العقارية' => 'real estate',
        'نادرة' => 'rare',
        'النادرة' => 'the rare',
        'مميزة' => 'prime',
        'المميزة' => 'the prime',
        'فاخرة' => 'luxurious',
        'الفاخرة' => 'the luxurious',
        'جميلة' => 'beautiful',
        'الجميلة' => 'the beautiful',
        'صغيرة' => 'small',
        'الصغيرة' => 'the small',
        'واسعة' => 'spacious',
        'الواسعة' => 'the spacious',
        'جديدة' => 'new',
        'الجديدة' => 'the new',
        'قديمة' => 'old',
        'القديمة' => 'the old',
        'حديثة' => 'modern',
        'الحديثة' => 'the modern',
        'مريحة' => 'comfortable',
        'آمنة' => 'safe',
        'امنة' => 'safe',
        'هادئة' => 'quiet',
        'الهادئة' => 'the quiet',
        'مشرقة' => 'bright',
        'المشرقة' => 'the bright',
        'مجهزة' => 'equipped',
        'مفروشة' => 'furnished',
        'المفروشة' => 'the furnished',
        'مباشرة' => 'directly',
        'المباشرة' => 'directly',
        'كاملة' => 'complete',
        'الكاملة' => 'the complete',        'المبنى' => 'the building',
    ]);
    return $map;
}

function i18n_area_map(): array
{
    static $map = null;
    if ($map !== null) return $map;
    $map = [
        'المعلمين' => 'Al-Moalemin',
        'النحال اول' => 'Al-Nahal I',
        'النحال ثان' => 'Al-Nahal II',
        'النظام' => 'Al-Nizam',
        'المنتزه' => 'Al-Muntazah',
        'منشاة اباظة' => 'Manshiyet Abaza',
        'الزهور والزيتون' => 'Al-Zohour & Al-Zaytoun',
        'الحسينية' => 'Al-Hussainiya',
        'الحريبي / الحريري' => 'Al-Haribi / Al-Hariri',
        'فلل الجامعة' => 'University Villas',
        'تقسيم الجمعية التعاونية الاول' => '1st Cooperative Subdivision',
        'تقسيم الجمعية التعاونية الثاني' => '2nd Cooperative Subdivision',
        'تقسيم الجمعية التعاونية الرابع' => '4th Cooperative Subdivision',
        'تقسيم المهندسين' => 'Engineers Subdivision',
        'تقسيم ابو جاب الله' => 'Abu Jab Allah Subdivision',
        'تقسيم الحرية' => 'Al-Hurriya Subdivision',
        'عمارات بنك الاسكان والتعمير' => 'Housing Bank Buildings',
        'الصيادين' => 'Al-Sayadin',
        'حسن صالح' => 'Hassan Saleh',
        'قسم الجامع' => 'Qism Al-Jami',
        'يوسف بك' => 'Youssef Bey',
        'الحكماء' => 'Al-Hukamaa',
        'تقسيم عاشور' => 'Ashour Subdivision',
        'ابو طرطور خلف المبرة' => 'Abu Tartour / Al-Mabarrah',
        'الاشارة' => 'Al-Ishara',
        'كفر الزقازيق بحري' => 'Kafr Zagazig Bahari',
        'كفر العزيز' => 'Kafr Al-Aziz',
        'المنشية الجديدة (الجمباز)' => 'New Manshiya (Gymnastics)',
        'الغشام شرق' => 'El-Ghasham East',
        'الغشام غرب' => 'El-Ghasham West',
        'حي المستشارين' => 'Consultants District',
        'حي الاطباء' => 'Doctors District',
        'حي السلام' => 'Hay El-Salam',
        'القومية' => 'El-Kawmia',
        'امتداد القومية' => 'El-Kawmia Extension',
        'طلبة عويضة' => 'Tolba Oweida',
        'صلاح سالم' => 'Salah Salem',
        'منطقة المحافظة' => 'Governorate Area',
        'صيدناوي' => 'Sidnawy',
        'الاحرار' => 'El-Ahrar',
        'حي مبارك الداخلي' => 'Hay Mubarak Internal',
        'عبد اللطيف حسانين' => 'Abdel Latif Hassanin',
        'حي المهندسين' => 'Hay El-Mohandiseen',
        'الجميزة' => 'El-Gemmaiza',
        'منشية مبارك' => 'Manshiyet Mubarak',
        'الكونت شديد' => 'El-Count Shedid',
        'شيبة البلد' => 'Shaibat El-Balad',
        'كفر محمد حسين' => 'Kafr Mohamed Hussein',
        'ناحية مدارس الشريف' => 'El-Sherif Schools Side',
        'امتداد طريق هرية الجديد' => 'New Heria Road Extension',
        'الامن الغذائي' => 'Food Security Area',
        'شارع طلبة عويضة' => 'Tolba Oweida Street',
        'شارع صلاح سالم' => 'Salah Salem Street',
        'شارع المحافظة' => 'Al-Muhafaza Street',
        'شارع القومية' => 'Al-Qawmiya Street',
        'شارع المشير احمد اسماعيل' => 'Field Marshal Ahmed Ismail Street',
        'شارع الرملية' => 'El-Ramliya Street',
    ];
    return $map;
}

function i18n_translate_simple(string $ar): string
{
    $t = i18n_norm_ar($ar);
    $t = str_replace(['م2', 'م²'], ' sqm', $t);
    $t = preg_replace('/(\d[\d,]*)\s*م(?![\p{Arabic}])/u', '$1 sqm', $t) ?? $t;
    $t = strtr($t, i18n_phrase_map());
    return $t;
}

/** Professional English rendering of free-form Arabic ad copy. */
function i18n_translate_text(string $ar): string
{
    $t = preg_replace('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}\x{200D}]+/u', ' ', $ar) ?? $ar;
    $t = str_replace('|', ' ', $t);
    $t = str_replace(['،', '؛', '؟', '«', '»'], [',', ';', '?', '"', '"'], $t);
    $t = i18n_translate_simple($t);
    $prefixes = [
        '/شارع\s+([^،,.;]+)/u' => 'Street',
        '/طريق\s+([^،,.;]+)/u' => 'Road',
        '/ميدان\s+([^،,.;]+)/u' => 'Square',
        '/حي\s+([^،,.;]+)/u' => 'District',
        '/قرية\s+([^،,.;]+)/u' => 'Village',
        '/منطقة\s+([^،,.;]+)/u' => 'Area',
    ];
    foreach ($prefixes as $pattern => $suffix) {
        $t = preg_replace_callback($pattern, function ($m) use ($suffix) {
            $innerEn = trim(i18n_translate_simple(trim($m[1])));
            if ($innerEn === '') return $m[0];
            if (preg_match('/\b(Street|Road|Square|District|Village|Area)$/i', $innerEn)) return $innerEn;
            return $innerEn . ' ' . $suffix;
        }, $t) ?? $t;
    }
    $t = preg_replace('/\s+/u', ' ', $t) ?? $t;
    $t = preg_replace('/\s+([,.!?])/u', '$1', $t) ?? $t;
    $t = trim($t);
    if ($t === '') return '';
    $t = preg_replace_callback('/(^|[.!?]\s+)([a-z])/u', function ($m) {
        return $m[1] . strtoupper($m[2]);
    }, $t) ?? $t;
    $first = mb_substr($t, 0, 1);
    $t = mb_strtoupper($first) . mb_substr($t, 1);
    return $t;
}

/** "Type + Deal + Location" title, in the site's house style. */
function i18n_auto_title(string $titleAr, ?string $dealType = null, ?string $typeEn = null, ?string $locationEn = null): string
{
    $titleAr = trim($titleAr);
    if ($titleAr === '') return '';
    $norm = i18n_norm_ar($titleAr);
    $parts = preg_split('/\s*[—–\-]\s*/u', $norm, 2);
    $head = trim($parts[0] ?? $norm);
    $locAr = trim($parts[1] ?? '');
    $deal = null;
    if (strpos($head, 'للبيع') !== false) $deal = 'sale';
    if (strpos($head, 'للايجار') !== false) $deal = 'rent';
    if ($deal === null && $dealType !== null) $deal = $dealType === 'rent' ? 'rent' : 'sale';
    $type = $typeEn;
    $bestLen = 0;
    foreach (i18n_type_map() as $arType => $enType) {
        if (strpos($head, $arType) !== false && mb_strlen($arType) > $bestLen) {
            $type = $enType;
            $bestLen = mb_strlen($arType);
        }
    }
    $location = '';
    if ($locAr !== '') {
        $location = i18n_translate_text($locAr);
    } elseif ($locationEn) {
        $location = $locationEn;
    }
    $dealWord = $deal === 'rent' ? 'for rent' : 'for sale';
    if ($type) {
        $out = $type . ' ' . $dealWord;
        if ($location !== '') $out .= ' — ' . $location;
    } else {
        $out = i18n_translate_text($head);
        if ($location !== '') $out .= ' — ' . $location;
    }
    if (mb_strlen($out) > 200) {
        $out = mb_substr($out, 0, 197);
        $cut = mb_strrpos($out, ' ');
        if ($cut !== false) $out = mb_substr($out, 0, $cut);
    }
    return trim($out);
}

/** Professional description: opening line + translated body + specs paragraph. */
function i18n_auto_description(string $titleAr, string $descAr, array $specs = []): string
{
    $typeEn = $specs['type_en'] ?? null;
    $deal = ($specs['deal_type'] ?? null) === 'rent' ? 'rent' : 'sale';
    $location = trim((string) ($specs['location_en'] ?? ''));
    $dealWord = $deal === 'rent' ? 'for rent' : 'for sale';
    $paras = [];
    if ($typeEn) {
        $display = $typeEn === 'Land' ? 'plot of land' : mb_strtolower($typeEn);
        $article = in_array(mb_substr($display, 0, 1), ['a', 'e', 'i', 'o', 'u'], true) ? 'An' : 'A';
        $open = $article . ' ' . $display . ' ' . $dealWord;
        $open .= $location !== '' ? ' on ' . $location . ', Zagazig.' : ' in Zagazig.';
        $paras[] = $open;
    } else {
        $paras[] = $deal === 'rent' ? 'A property for rent in Zagazig.' : 'A property for sale in Zagazig.';
    }
    $body = trim($descAr);
    if ($body !== '') {
        $bodyEn = i18n_translate_text($body);
        if ($bodyEn !== '') $paras[] = $bodyEn;
    }
    $details = [];
    if (!empty($specs['area_sqm'])) {
        $sqm = (float) $specs['area_sqm'];
        $details[] = ($sqm == floor($sqm) ? number_format($sqm, 0) : number_format($sqm, 2)) . ' sqm';
    }
    if (!empty($specs['rooms'])) {
        $r = (int) $specs['rooms'];
        $details[] = $r . ($r === 1 ? ' bedroom' : ' bedrooms');
    }
    if (!empty($specs['bathrooms'])) {
        $b = (int) $specs['bathrooms'];
        $details[] = $b . ($b === 1 ? ' bathroom' : ' bathrooms');
    }
    if (isset($specs['floor_no']) && $specs['floor_no'] !== '' && $specs['floor_no'] !== null) {
        $f = (int) $specs['floor_no'];
        $details[] = $f === 0 ? 'Ground floor' : ($f < 0 ? 'Basement level' : 'Floor ' . $f);
    }
    if (!empty($specs['finishing'])) {
        $fin = i18n_finishing_en((string) $specs['finishing']);
        if ($fin !== '' && $fin !== 'Not Specified') $details[] = $fin;
    }
    if (!empty($specs['has_elevator'])) $details[] = 'Elevator available';
    if (!empty($specs['building_year'])) $details[] = 'Built in ' . (int) $specs['building_year'];
    if ($details) $paras[] = 'Property details: ' . implode(' · ', $details) . '.';
    return implode("\n\n", $paras);
}

function i18n_auto_address(string $addressAr): string
{
    $addressAr = trim($addressAr);
    if ($addressAr === '') return '';
    $en = i18n_translate_text($addressAr);
    if ($en !== '' && stripos($en, 'Zagazig') === false) $en .= ', Zagazig';
    return $en;
}

function i18n_area_en(string $nameAr): string
{
    $nameAr = trim($nameAr);
    if ($nameAr === '') return '';
    $map = i18n_area_map();
    $norm = i18n_norm_ar($nameAr);
    if (isset($map[$norm])) return $map[$norm];
    $en = i18n_translate_text($nameAr);
    return $en !== '' ? $en : $nameAr;
}

function i18n_unit_en(string $nameAr, ?string $areaEn = null): string
{
    $nameAr = trim($nameAr);
    if ($nameAr === '') return '';
    $norm = i18n_norm_ar($nameAr);
    if (preg_match('/^وحدة\s+([ابجدهوزح])\s*[—\-]\s*(.+)$/u', $norm, $m)) {
        $letters = ['ا' => 'A', 'ب' => 'B', 'ج' => 'C', 'د' => 'D', 'ه' => 'E', 'و' => 'F', 'ز' => 'G', 'ح' => 'H'];
        $letter = $letters[$m[1]] ?? 'A';
        $area = $areaEn ?: i18n_area_en(trim($m[2]));
        return 'Unit ' . $letter . ' — ' . $area;
    }
    return i18n_translate_text($nameAr);
}

function i18n_lookup_type(?int $id): ?array
{
    if (!$id || !function_exists('db')) return null;
    try {
        $st = db()->prepare('SELECT name_ar, name_en FROM property_types WHERE id = ?');
        $st->execute([$id]);
        $row = $st->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        return null;
    }
}

function i18n_lookup_area(?int $id): ?array
{
    if (!$id || !function_exists('db')) return null;
    try {
        $st = db()->prepare('SELECT name_ar, name_en FROM areas WHERE id = ?');
        $st->execute([$id]);
        $row = $st->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        return null;
    }
}

function i18n_autofill_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') return;
    try {
        if (!empty($_POST['title_ar'])) {
            $deal = $_POST['deal_type'] ?? null;
            $typeEn = null;
            $areaEn = null;
            if (!empty($_POST['property_type_id'])) {
                $row = i18n_lookup_type((int) $_POST['property_type_id']);
                if ($row && !empty($row['name_en'])) $typeEn = $row['name_en'];
            }
            if (!empty($_POST['area_id'])) {
                $row = i18n_lookup_area((int) $_POST['area_id']);
                if ($row && !empty($row['name_en'])) $areaEn = $row['name_en'];
            }
            $titleAr = trim((string) $_POST['title_ar']);
            if (i18n_empty_en($_POST['title_en'] ?? null) && $titleAr !== '') {
                $_POST['title_en'] = i18n_auto_title($titleAr, is_string($deal) ? $deal : null, $typeEn, $areaEn);
            }
            if (i18n_empty_en($_POST['description_en'] ?? null)) {
                $specs = [
                    'type_en' => $typeEn,
                    'deal_type' => is_string($deal) ? $deal : null,
                    'location_en' => $areaEn,
                    'area_sqm' => $_POST['area_sqm'] ?? null,
                    'rooms' => $_POST['rooms'] ?? null,
                    'bathrooms' => $_POST['bathrooms'] ?? null,
                    'floor_no' => $_POST['floor_no'] ?? null,
                    'has_elevator' => !empty($_POST['has_elevator']) ? 1 : 0,
                    'finishing' => $_POST['finishing'] ?? null,
                ];
                $_POST['description_en'] = i18n_auto_description($titleAr, (string) ($_POST['description_ar'] ?? ''), $specs);
            }
            if (isset($_POST['address_ar']) && i18n_empty_en($_POST['address_en'] ?? null) && trim((string) $_POST['address_ar']) !== '') {
                $_POST['address_en'] = i18n_auto_address((string) $_POST['address_ar']);
            }
        }
        if (!empty($_POST['name_ar']) && (i18n_empty_en($_POST['name_en'] ?? null) || i18n_has_arabic((string) $_POST['name_en']))) {
            $nameAr = trim((string) $_POST['name_ar']);
            if (!empty($_POST['area_id'])) {
                $areaEn = null;
                $row = i18n_lookup_area((int) $_POST['area_id']);
                if ($row && !empty($row['name_en'])) $areaEn = $row['name_en'];
                $_POST['name_en'] = i18n_unit_en($nameAr, $areaEn);
            } else {
                $_POST['name_en'] = i18n_area_en($nameAr);
            }
        }
    } catch (Throwable $e) {
        // Auto-translation must never break a save.
    }
}

/** Generate the English fields for one listing+property DB row (backfill). */
function i18n_autofill_row(array $row): array
{
    $deal = $row['deal_type'] ?? null;
    $typeEn = $row['type_en'] ?? null;
    $areaEn = $row['area_en'] ?? null;
    $specs = [
        'type_en' => $typeEn,
        'deal_type' => is_string($deal) ? $deal : null,
        'location_en' => $areaEn,
        'area_sqm' => $row['area_sqm'] ?? null,
        'rooms' => $row['rooms'] ?? null,
        'bathrooms' => $row['bathrooms'] ?? null,
        'floor_no' => $row['floor_no'] ?? null,
        'has_elevator' => $row['has_elevator'] ?? null,
        'finishing' => $row['finishing'] ?? null,
        'building_year' => $row['building_year'] ?? null,
    ];
    return [
        'title_en' => i18n_auto_title((string) ($row['title_ar'] ?? ''), is_string($deal) ? $deal : null, $typeEn, $areaEn),
        'description_en' => i18n_auto_description((string) ($row['title_ar'] ?? ''), (string) ($row['description_ar'] ?? ''), $specs),
        'address_en' => i18n_auto_address((string) ($row['address_ar'] ?? '')),
    ];
}
