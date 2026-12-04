<?php
header('Content-Type:text/plain; charset=utf-8');
require_once __DIR__.'/includes/bootstrap.php';
$pdo=db();
$st=$pdo->prepare("INSERT INTO listings (listing_code, property_id, publisher_user_id, deal_type, price, currency, title_ar, title_en, status, published_at, is_featured, views_count) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 0, 0)");
$ok=$st->execute(['LS-WC-S10T', 12, 3, 'sale', 3800000, 'EGP', 'دوبلكس للبيع — شارع الغشام', 'Duplex for sale — Al-Ghasham Street', 'published']);
echo 'insert='.($ok?'OK':'FAIL').' id='.$pdo->lastInsertId().PHP_EOL;
echo 'conflicts='.price_conflicts_count().PHP_EOL;
echo 'DONE'.PHP_EOL;
