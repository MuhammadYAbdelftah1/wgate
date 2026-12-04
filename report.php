<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
$user = auth_user();
$listingId = (int) ($_GET['listing_id'] ?? 0);
$reason = (string) ($_GET['reason'] ?? 'other');
if (!in_array($reason, ['duplicate', 'wrong_data', 'spam', 'other'], true)) $reason = 'other';
if ($listingId <= 0) redirect('/listings.php');
if (!$user) { $_SESSION['flash_error'] = 'سجّل الدخول أولاً للإبلاغ عن إعلان.'; redirect('/auth/login.php'); }
$pdo = db();
$st = $pdo->prepare('SELECT property_id FROM listings WHERE id = ?');
$st->execute([$listingId]); $row = $st->fetch(PDO::FETCH_ASSOC);
if (!$row) redirect('/listings.php');
$ins = $pdo->prepare("INSERT INTO reports (listing_id, property_id, reporter_user_id, report_type, message, status) VALUES (?, ?, ?, ?, NULL, 'open')");
$ins->execute([$listingId, (int) $row['property_id'], (int) $user['id'], $reason]);
$_SESSION['flash_success'] = 'تم إرسال بلاغك بنجاح، شكراً لك.';
redirect('/listing.php?id=' . $listingId);