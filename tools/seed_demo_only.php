<?php
declare(strict_types=1);

$pdo = new PDO('mysql:host=127.0.0.1;dbname=wgate;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

$areasCount = (int) $pdo->query('SELECT COUNT(*) FROM areas')->fetchColumn();
if ($areasCount === 0) {
    $pdo->exec(file_get_contents(__DIR__ . '/../sql/seed_areas.sql'));
    echo "areas seeded\n";
}

$hash = password_hash('Admin@12345', PASSWORD_DEFAULT);
$pdo->prepare('UPDATE users SET password_hash=?, email=? WHERE role=? LIMIT 1')
    ->execute([$hash, 'admin@wgate.eg', 'admin']);
echo "admin ready\n";

$count = (int) $pdo->query('SELECT COUNT(*) FROM listings')->fetchColumn();
if ($count > 0) {
    echo "listings already=$count\n";
} else {
    $ownerHash = password_hash('Owner@123', PASSWORD_DEFAULT);
    $seekerHash = password_hash('Seeker@123', PASSWORD_DEFAULT);
    $pdo->exec("INSERT INTO users (name,email,phone,password_hash,role,status) VALUES
      ('مالك تجريبي','owner@wgate.eg','01011111111','$ownerHash','owner','active'),
      ('باحث تجريبي','seeker@wgate.eg','01022222222','$seekerHash','seeker','active')");

    $ownerId = (int) $pdo->query("SELECT id FROM users WHERE email='owner@wgate.eg'")->fetchColumn();
    $areaId = (int) $pdo->query("SELECT id FROM areas WHERE name_ar='القومية' LIMIT 1")->fetchColumn();
    $area2 = (int) $pdo->query("SELECT id FROM areas WHERE name_ar='فلل الجامعة' LIMIT 1")->fetchColumn();
    $area3 = (int) $pdo->query("SELECT id FROM areas WHERE name_ar='المعلمين' LIMIT 1")->fetchColumn();
    $typeApt = (int) $pdo->query("SELECT id FROM property_types WHERE slug='apartment'")->fetchColumn();
    $typeVilla = (int) $pdo->query("SELECT id FROM property_types WHERE slug='villa'")->fetchColumn();

    $st = $pdo->prepare('INSERT INTO properties (property_code,owner_user_id,area_id,property_type_id,title_ar,title_en,description_ar,area_sqm,rooms,bathrooms,floor_no,has_elevator,finishing,lat,lng) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $st->execute(['PR-DEMO-001', $ownerId, $areaId, $typeApt, 'شقة واسعة بالقومية', 'Spacious apartment in Kawmia', 'شقة مشرقة قريبة من الخدمات.', 145, 3, 2, 4, 1, 'full', 30.5870, 31.5020]);
    $p1 = (int) $pdo->lastInsertId();
    $st->execute(['PR-DEMO-002', $ownerId, $area2, $typeVilla, 'فيلا فلل الجامعة', 'University Villas house', 'فيلا هادئة بموقع مميز.', 280, 5, 3, null, 0, 'lux', 30.5750, 31.4900]);
    $p2 = (int) $pdo->lastInsertId();
    $st->execute(['PR-DEMO-003', $ownerId, $area3, $typeApt, 'شقة المعلمين للبيع', 'Moalemin apartment', 'تشطيب كامل دور ثالث.', 130, 3, 2, 3, 1, 'full', 30.5900, 31.5050]);
    $p3 = (int) $pdo->lastInsertId();
    $st->execute(['PR-DEMO-004', $ownerId, $areaId, $typeApt, 'شقة قومية مشابهة', 'Similar Kawmia apt', 'قريبة من الأولى للمقارنة.', 150, 3, 2, 5, 1, 'full', 30.5875, 31.5025]);
    $p4 = (int) $pdo->lastInsertId();

    $ls = $pdo->prepare('INSERT INTO listings (listing_code,property_id,publisher_user_id,deal_type,price,rent_period,title_ar,title_en,description_ar,status,is_featured,views_count,contact_phone,contact_whatsapp,published_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())');
    $ls->execute(['LS-DEMO-001', $p1, $ownerId, 'sale', 2850000, 'none', 'شقة للبيع بالقومية', 'Apartment for sale in Kawmia', 'تشطيب كامل، أسانسير.', 'published', 1, 42, '01011111111', '01011111111']);
    $l1 = (int) $pdo->lastInsertId();
    $ls->execute(['LS-DEMO-002', $p2, $ownerId, 'sale', 6750000, 'none', 'فيلا للبيع فلل الجامعة', 'Villa for sale', 'مساحة واسعة.', 'published', 0, 18, '01011111111', '01011111111']);
    $l2 = (int) $pdo->lastInsertId();
    $ls->execute(['LS-DEMO-003', $p3, $ownerId, 'sale', 2400000, 'none', 'شقة المعلمين', 'Moalemin apt', 'دور ثالث.', 'published', 0, 9, '01011111111', '01011111111']);
    $l3 = (int) $pdo->lastInsertId();
    $ls->execute(['LS-DEMO-004', $p4, $ownerId, 'rent', 12000, 'month', 'شقة قومية للإيجار', 'Kawmia rent', 'إيجار شهري.', 'published', 0, 5, '01011111111', '01011111111']);
    $l4 = (int) $pdo->lastInsertId();

    $ph = $pdo->prepare('INSERT INTO price_history (property_id,listing_id,price,deal_type,note) VALUES (?,?,?,?,?)');
    $ph->execute([$p1, $l1, 2850000, 'sale', 'أول نشر']);
    $ph->execute([$p2, $l2, 6750000, 'sale', 'أول نشر']);
    $ph->execute([$p3, $l3, 2400000, 'sale', 'أول نشر']);
    $ph->execute([$p4, $l4, 12000, 'rent', 'أول نشر']);
    echo "demos seeded\n";
}

@mkdir(__DIR__ . '/../storage', 0755, true);
file_put_contents(__DIR__ . '/../storage/.installed', date('c'));
echo 'areas=' . (int) $pdo->query('SELECT COUNT(*) FROM areas')->fetchColumn() . "\n";
echo 'listings=' . (int) $pdo->query('SELECT COUNT(*) FROM listings')->fetchColumn() . "\n";
echo "OK\n";
