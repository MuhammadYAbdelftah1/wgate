<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=wgate;charset=utf8mb4', 'root', '', [
    PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4',
]);
$pdo->prepare('UPDATE banners SET title_ar=?, title_en=?, link_url=? WHERE id=1')
    ->execute(['عقارات مميزة هذا الأسبوع', 'Featured this week', '/wgate/listings.php?featured=1']);
$row = $pdo->query('SELECT title_ar, title_en FROM banners WHERE id=1')->fetch(PDO::FETCH_ASSOC);
echo json_encode($row, JSON_UNESCAPED_UNICODE) . PHP_EOL;
