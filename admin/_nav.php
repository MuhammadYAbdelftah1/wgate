<?php
declare(strict_types=1);
$sr = staff_role_of();
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
$basePath = rtrim((string)(parse_url(url('/'), PHP_URL_PATH) ?: ''), '/');
$relPath = $currentPath;
if ($basePath !== '' && str_starts_with($currentPath, $basePath)) {
    $relPath = substr($currentPath, strlen($basePath)) ?: '/';
}

$isActive = static function (string $href) use ($relPath): bool {
    $target = parse_url(url($href), PHP_URL_PATH) ?: $href;
    $base = rtrim((string)(parse_url(url('/'), PHP_URL_PATH) ?: ''), '/');
    if ($base !== '' && str_starts_with($target, $base)) {
        $target = substr($target, strlen($base)) ?: '/';
    }
    return $relPath === $target || str_ends_with($relPath, $href);
};

$renderLink = static function (array $item) use ($isActive): void {
    if (!can($item['perm'])) {
        return;
    }
    $active = $isActive($item['href']) ? ' active' : '';
    $badge = '';
    if (!empty($item['badge']) && $item['badge'] === 'price_conflicts' && function_exists('price_conflicts_count') && ($pc = price_conflicts_count()) > 0) {
        $badge = ' <span class="panel-side-badge">' . (int)$pc . '</span>';
    }
    echo '<a class="' . trim($active) . '" href="' . e(url($item['href'])) . '">' . e($item['label']) . $badge . '</a>';
};
?>
<aside class="panel-side">
  <div style="margin-bottom:18px;padding:0 8px">
    <strong>WGATE Admin</strong>
    <div class="muted" style="color:rgba(250,247,238,.65);font-size:.85rem">
      <?= e(auth_user()['name'] ?? '') ?>
      <?php if ($sr): ?> · <?= e($sr) ?><?php endif; ?>
    </div>
  </div>
  <?php foreach (admin_nav_items() as $item): ?>
    <?php if (!can($item['perm']) && empty($item['children'])) continue; ?>
    <?php if (!empty($item['children'])): ?>
      <?php
        $childVisible = false;
        $groupActive = $isActive($item['href']);
        foreach ($item['children'] as $child) {
            if (can($child['perm'])) {
                $childVisible = true;
            }
            if ($isActive($child['href'])) {
                $groupActive = true;
            }
        }
        if (!can($item['perm']) && !$childVisible) {
            continue;
        }
      ?>
      <div class="panel-side-group<?= $groupActive ? ' is-open' : '' ?>">
        <?php if (can($item['perm'])): ?>
          <a class="panel-side-parent<?= $isActive($item['href']) ? ' active' : '' ?>" href="<?= e(url($item['href'])) ?>"><?= e($item['label']) ?></a>
        <?php else: ?>
          <span class="panel-side-parent"><?= e($item['label']) ?></span>
        <?php endif; ?>
        <div class="panel-side-children">
          <?php foreach ($item['children'] as $child): ?>
            <?php $renderLink($child); ?>
          <?php endforeach; ?>
        </div>
      </div>
    <?php else: ?>
      <?php $renderLink($item); ?>
    <?php endif; ?>
  <?php endforeach; ?>
  <a href="<?= e(url('/index.php')) ?>">← <?= e(t('site_name')) ?></a>
</aside>
