<?php
declare(strict_types=1);
$sr = staff_role_of();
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
    <?php if (!can($item['perm'])) continue; ?>
    <a href="<?= e(url($item['href'])) ?>"><?= e($item['label']) ?><?php if (!empty($item['badge']) && $item['badge'] === 'price_conflicts' && function_exists('price_conflicts_count') && ($__pc = price_conflicts_count()) > 0): ?> <span style="display:inline-block;min-width:20px;text-align:center;background:#b3261e;color:#fff;border-radius:999px;padding:1px 7px;font-size:.8rem;font-weight:700"><?= (int)$__pc ?></span><?php endif; ?></a>
  <?php endforeach; ?>
  <a href="<?= e(url('/index.php')) ?>">← <?= e(t('site_name')) ?></a>
</aside>
