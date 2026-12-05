<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
$areaId = (int)($_GET['area_id'] ?? 0);
if ($areaId <= 0) {
    echo '[]';
    exit;
}

try {
    $lang = current_lang();
    $user = auth_user();
    $sql = 'SELECT id, name_ar, name_en, unit_type, area_sqm, rooms, bathrooms, floor_no, finishing, has_elevator, price_from, features_ar, lat, lng, address_text
      FROM units WHERE area_id=? AND is_active=1';
    $params = [$areaId];
    if ($user && ($user['role'] ?? '') === 'admin') {
        // admin: all units in area
    } elseif ($user && is_publisher($user)) {
        $sql .= ' AND owner_user_id = ?';
        $params[] = (int)$user['id'];
    } else {
        // Guests / seekers: no private catalog
        echo '[]';
        exit;
    }
    $sql .= ' ORDER BY sort_order, id';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
    $out = array_map(static function ($r) use ($lang) {
        $label = $lang === 'en' ? $r['name_en'] : $r['name_ar'];
        $bits = [];
        if (!empty($r['unit_type'])) {
            $bits[] = $r['unit_type'];
        }
        if ($r['area_sqm'] !== null) {
            $bits[] = ((int)$r['area_sqm']) . 'm²';
        }
        if ($r['rooms'] !== null) {
            $bits[] = (int)$r['rooms'] . ($lang === 'ar' ? ' غرف' : ' beds');
        }
        if ($bits) {
            $label .= ' — ' . implode(' · ', $bits);
        }
        return [
            'id' => (int)$r['id'],
            'name' => $label,
            'area_sqm' => $r['area_sqm'] !== null ? (float)$r['area_sqm'] : null,
            'rooms' => $r['rooms'] !== null ? (int)$r['rooms'] : null,
            'bathrooms' => $r['bathrooms'] !== null ? (int)$r['bathrooms'] : null,
            'floor_no' => $r['floor_no'] !== null ? (int)$r['floor_no'] : null,
            'finishing' => $r['finishing'] ?? 'unknown',
            'has_elevator' => (int)($r['has_elevator'] ?? 0),
            'price_from' => $r['price_from'] !== null ? (float)$r['price_from'] : null,
            'lat' => isset($r['lat']) && $r['lat'] !== null ? (float)$r['lat'] : null,
            'lng' => isset($r['lng']) && $r['lng'] !== null ? (float)$r['lng'] : null,
            'address_text' => $r['address_text'] ?? null,
        ];
    }, $rows);
    echo json_encode($out, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    echo '[]';
}
