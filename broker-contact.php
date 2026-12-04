<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$id = (int)($_GET['broker'] ?? 0);
$via = (string)($_GET['via'] ?? '');
$phone = '';
if ($id > 0) {
    $st = db()->prepare("SELECT phone FROM users WHERE id = ? AND role IN ('owner','marketer','office','developer') AND status = 'active' LIMIT 1");
    $st->execute([$id]);
    $phone = (string)($st->fetchColumn() ?: '');
}
if ($phone === '') { redirect('/brokers.php'); }
$digits = preg_replace('/\D+/', '', $phone);
if (str_starts_with($digits, '0')) { $digits = substr($digits, 1); }
if ($via === 'whatsapp') {
    header('Location: https://wa.me/20' . $digits);
} else {
    header('Location: tel:+20' . $digits);
}
exit;
