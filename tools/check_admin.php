<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=wgate;charset=utf8mb4', 'root', '');
$hash = $pdo->query("SELECT password_hash FROM users WHERE email='admin@wgate.eg'")->fetchColumn();
echo password_verify('Admin@12345', (string)$hash) ? "admin_ok\n" : "admin_bad\n";
echo 'listings=' . $pdo->query('SELECT COUNT(*) FROM listings')->fetchColumn() . "\n";
