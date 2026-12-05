<?php
declare(strict_types=1);
require __DIR__ . '/../config.php';
require __DIR__ . '/../includes/db.php';

header('Content-Type: text/html; charset=utf-8');
echo '<pre>';

try {
    $pdo = db();
    $cols = [
        'unit_type' => "VARCHAR(80) NULL DEFAULT NULL",
        'area_sqm' => "DECIMAL(10,2) NULL DEFAULT NULL",
        'rooms' => "TINYINT UNSIGNED NULL DEFAULT NULL",
        'bathrooms' => "TINYINT UNSIGNED NULL DEFAULT NULL",
        'floor_no' => "SMALLINT NULL DEFAULT NULL",
        'finishing' => "ENUM('none','semi','full','lux','unknown') NULL DEFAULT 'unknown'",
        'has_elevator' => "TINYINT(1) NOT NULL DEFAULT 0",
        'price_from' => "DECIMAL(14,2) NULL DEFAULT NULL",
        'description_ar' => "TEXT NULL",
        'features_ar' => "VARCHAR(500) NULL DEFAULT NULL",
        'lat' => "DECIMAL(10,7) NULL DEFAULT NULL",
        'lng' => "DECIMAL(10,7) NULL DEFAULT NULL",
        'address_text' => "VARCHAR(255) NULL DEFAULT NULL",
    ];
    foreach ($cols as $name => $def) {
        $exists = $pdo->query("SHOW COLUMNS FROM units LIKE " . $pdo->quote($name))->fetch();
        if (!$exists) {
            $pdo->exec("ALTER TABLE units ADD COLUMN `$name` $def");
            echo "OK units.$name\n";
        } else {
            echo "skip units.$name\n";
        }
    }
    echo "DONE\n";
} catch (Throwable $e) {
    echo 'ERROR: ' . $e->getMessage();
}
echo '</pre>';
