<?php
header('Content-Type: text/plain; charset=utf-8');
$root = dirname(__DIR__);
$bak = $root . '/tools/backup_part0';
if (!is_dir($bak)) mkdir($bak, 0755, true);
$fixes = [
  'index.php' => [
    ["rtrim(rtrim(number_format((float)\$row['area_sqm'], 0), '0'), '.')", "number_format((float)\$row['area_sqm'], 0)"],
    ['<span class="chip chip-gold">مميز</span>', '<span class="chip chip-gold"><?= e(t(\'featured\')) ?></span>'],
  ],
  'listings.php' => [
    ['<span class="chip chip-gold">مميز</span>', '<span class="chip chip-gold"><?= e(t(\'featured\')) ?></span>'],
  ],
];
foreach ($fixes as $file => $pairs) {
  $p = $root . '/' . $file;
  $orig = file_get_contents($p);
  file_put_contents($bak . '/' . $file . '.20261204.bak', $orig);
  $s = $orig;
  foreach ($pairs as $pair) {
    $n = substr_count($s, $pair[0]);
    $s = str_replace($pair[0], $pair[1], $s);
    echo $file . ': replaced ' . $n . ' x [' . mb_substr($pair[0], 0, 45) . "]\n";
  }
  if ($s !== $orig) { file_put_contents($p, $s); echo $file . ": WRITTEN\n"; } else { echo $file . ": no change\n"; }
}
echo "DONE\n";
