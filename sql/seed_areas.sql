-- Areas seed for Zagazig portal
SET NAMES utf8mb4;

-- District 1 official
INSERT INTO areas (district_id, name_ar, name_en, kind, sort_order) VALUES
(1, 'المعلمين', 'Al-Moalemin', 'official', 1),
(1, 'النحال أول', 'Al-Nahal I', 'official', 2),
(1, 'النحال ثان', 'Al-Nahal II', 'official', 3),
(1, 'النظام', 'Al-Nizam', 'official', 4),
(1, 'المنتزه', 'Al-Muntazah', 'official', 5),
(1, 'منشأة أباظة', 'Manshiyet Abaza', 'official', 6),
(1, 'الزهور والزيتون', 'Al-Zohour & Al-Zaytoun', 'official', 7),
(1, 'الحسينية', 'Al-Hussainiya', 'official', 8),
(1, 'الحريبي / الحريري', 'Al-Haribi / Al-Hariri', 'official', 9);

-- District 2 official
INSERT INTO areas (district_id, name_ar, name_en, kind, sort_order) VALUES
(2, 'فلل الجامعة', 'University Villas', 'official', 1),
(2, 'تقسيم الجمعية التعاونية الأول', '1st Cooperative Subdivision', 'official', 2),
(2, 'تقسيم الجمعية التعاونية الثاني', '2nd Cooperative Subdivision', 'official', 3),
(2, 'تقسيم الجمعية التعاونية الرابع', '4th Cooperative Subdivision', 'official', 4),
(2, 'تقسيم المهندسين', 'Engineers Subdivision', 'official', 5),
(2, 'تقسيم أبو جاب الله', 'Abu Jab Allah Subdivision', 'official', 6),
(2, 'تقسيم الحرية', 'Al-Hurriya Subdivision', 'official', 7),
(2, 'عمارات بنك الإسكان والتعمير', 'Housing Bank Buildings', 'official', 8),
(2, 'الصيادين', 'Al-Sayadin', 'official', 9),
(2, 'حسن صالح', 'Hassan Saleh', 'official', 10),
(2, 'قسم الجامع', 'Qism Al-Jami', 'official', 11),
(2, 'يوسف بك', 'Youssef Bey', 'official', 12),
(2, 'الحكماء', 'Al-Hukamaa', 'official', 13),
(2, 'تقسيم عاشور', 'Ashour Subdivision', 'official', 14),
(2, 'أبو طرطور خلف المبرة', 'Abu Tartour / Al-Mabarrah', 'official', 15),
(2, 'الإشارة', 'Al-Ishara', 'official', 16),
(2, 'كفر الزقازيق بحري', 'Kafr Zagazig Bahari', 'official', 17),
(2, 'كفر العزيز', 'Kafr Al-Aziz', 'official', 18),
(2, 'المنشية الجديدة (الجمباز)', 'New Manshiya (Gymnastics)', 'official', 19);

-- Market areas
INSERT INTO areas (district_id, name_ar, name_en, kind, sort_order) VALUES
(NULL, 'الغشام شرق', 'El-Ghasham East', 'market', 1),
(NULL, 'الغشام غرب', 'El-Ghasham West', 'market', 2),
(NULL, 'حي المستشارين', 'Consultants District', 'market', 3),
(NULL, 'حي الأطباء', 'Doctors District', 'market', 4),
(NULL, 'حي السلام', 'Hay El-Salam', 'market', 5),
(NULL, 'القومية', 'El-Kawmia', 'market', 6),
(NULL, 'امتداد القومية', 'El-Kawmia Extension', 'market', 7),
(NULL, 'طلبة عويضة', 'Tolba Oweida', 'market', 8),
(NULL, 'صلاح سالم', 'Salah Salem', 'market', 9),
(NULL, 'منطقة المحافظة', 'Governorate Area', 'market', 10),
(NULL, 'صيدناوي', 'Sidnawy', 'market', 11),
(NULL, 'الأحرار', 'El-Ahrar', 'market', 12),
(NULL, 'حي مبارك الداخلي', 'Hay Mubarak Internal', 'market', 13),
(NULL, 'عبد اللطيف حسانين', 'Abdel Latif Hassanin', 'market', 14),
(NULL, 'حي المهندسين', 'Hay El-Mohandiseen', 'market', 15),
(NULL, 'الجميزة', 'El-Gemmaiza', 'market', 16),
(NULL, 'منشية مبارك', 'Manshiyet Mubarak', 'market', 17),
(NULL, 'الكونت شديد', 'El-Count Shedid', 'market', 18),
(NULL, 'شيبة البلد', 'Shaibat El-Balad', 'market', 19),
(NULL, 'كفر محمد حسين', 'Kafr Mohamed Hussein', 'market', 20),
(NULL, 'ناحية مدارس الشريف', 'El-Sherif Schools Side', 'market', 21),
(NULL, 'امتداد طريق هرية الجديد', 'New Heria Road Extension', 'market', 22),
(NULL, 'الأمن الغذائي', 'Food Security Area', 'market', 23);

-- Streets / landmarks
INSERT INTO areas (district_id, name_ar, name_en, kind, sort_order) VALUES
(NULL, 'شارع طلبة عويضة', 'Tolba Oweida St.', 'street', 1),
(NULL, 'شارع صلاح سالم', 'Salah Salem St.', 'street', 2),
(NULL, 'شارع المحافظة', 'Al-Muhafaza St.', 'street', 3),
(NULL, 'شارع القومية', 'Al-Qawmiya St.', 'street', 4),
(NULL, 'شارع المشير أحمد إسماعيل', 'Field Marshal Ahmed Ismail St.', 'street', 5),
(NULL, 'شارع الرملية', 'El-Ramliya St.', 'street', 6);
