<?php
header('Content-Type:text/plain; charset=utf-8');
require __DIR__ . '/includes/bootstrap.php';
$rows = db()->query("SELECT id, name_ar, name_en FROM property_types ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) { echo "type id={$r['id']} ar={$r['name_ar']} en={$r['name_en']}" . PHP_EOL; }
echo "DONE\n";
