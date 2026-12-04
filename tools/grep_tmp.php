<?php
header('Content-Type: text/plain; charset=utf-8');
$root = dirname(__DIR__);
$terms = isset($_GET['q']) ? explode(',', $_GET['q']) : ['m²','مميز','area_sqm'];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
  if (!$f->isFile()) continue;
  $p = $f->getPathname();
  if (strpos($p, '/storage/') !== false || strpos($p, '/.git/') !== false) continue;
  if (!preg_match('/\.(php|js|css)$/', $p)) continue;
  $lines = @file($p);
  if (!$lines) continue;
  foreach ($lines as $i => $l) {
    foreach ($terms as $t) {
      if ($t !== '' && strpos($l, $t) !== false) { echo str_replace($root . '/', '', $p) . ':' . ($i + 1) . ': ' . trim($l) . "\n"; break; }
    }
  }
}
echo "DONE\n";
