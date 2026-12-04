<?php
declare(strict_types=1);

/**
 * One-time migration. Run once then delete.
 * Usage: /tools/migrate_rbac_units.php  OR upload as migrate_once.php in public root
 */
require __DIR__ . '/../config.php';
require __DIR__ . '/../includes/db.php';

header('Content-Type: text/html; charset=utf-8');
echo '<pre>';

try {
    $pdo = db();

    $cols = $pdo->query("SHOW COLUMNS FROM users LIKE 'staff_role'")->fetch();
    if (!$cols) {
        $pdo->exec("ALTER TABLE users ADD COLUMN staff_role ENUM('super_admin','moderator','content','support') NULL DEFAULT NULL AFTER role");
        echo "OK users.staff_role\n";
    } else {
        echo "skip users.staff_role\n";
    }

    $pdo->exec("UPDATE users SET staff_role='super_admin' WHERE role='admin' AND (staff_role IS NULL OR staff_role='')");
    echo "OK backfill super_admin\n";

    $pdo->exec("CREATE TABLE IF NOT EXISTS units (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      area_id INT UNSIGNED NOT NULL,
      name_ar VARCHAR(160) NOT NULL,
      name_en VARCHAR(160) NOT NULL,
      is_active TINYINT(1) NOT NULL DEFAULT 1,
      sort_order INT NOT NULL DEFAULT 0,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      INDEX idx_units_area (area_id),
      CONSTRAINT fk_units_area FOREIGN KEY (area_id) REFERENCES areas(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "OK units table\n";

    $ucols = $pdo->query("SHOW COLUMNS FROM properties LIKE 'unit_id'")->fetch();
    if (!$ucols) {
        $pdo->exec("ALTER TABLE properties ADD COLUMN unit_id INT UNSIGNED NULL DEFAULT NULL AFTER area_id");
        echo "OK properties.unit_id\n";
        try {
            $pdo->exec("ALTER TABLE properties ADD CONSTRAINT fk_properties_unit FOREIGN KEY (unit_id) REFERENCES units(id) ON DELETE SET NULL");
            echo "OK fk_properties_unit\n";
        } catch (Throwable $e) {
            echo "skip fk: " . $e->getMessage() . "\n";
        }
    } else {
        echo "skip properties.unit_id\n";
    }

    // Seed sample units for demo areas if empty
    $count = (int) $pdo->query('SELECT COUNT(*) FROM units')->fetchColumn();
    if ($count === 0) {
        $areas = $pdo->query("SELECT id, name_ar FROM areas WHERE name_ar IN ('القومية','المعلمين','فلل الجامعة')")->fetchAll();
        $ins = $pdo->prepare('INSERT INTO units (area_id, name_ar, name_en, sort_order) VALUES (?,?,?,?)');
        foreach ($areas as $i => $a) {
            $ins->execute([(int)$a['id'], 'وحدة أ — ' . $a['name_ar'], 'Unit A — ' . $a['name_ar'], 1]);
            $ins->execute([(int)$a['id'], 'وحدة ب — ' . $a['name_ar'], 'Unit B — ' . $a['name_ar'], 2]);
        }
        echo "OK sample units\n";
    }

    echo "\nDONE\n";
} catch (Throwable $e) {
    echo 'ERROR: ' . $e->getMessage();
}
echo '</pre>';
