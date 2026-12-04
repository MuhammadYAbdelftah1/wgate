<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$lang = current_lang();
$id = (int)($_GET['id'] ?? 0);
$broker = null;
if ($id > 0) {
    $st = db()->prepare("SELECT * FROM users WHERE id = ? AND role IN ('owner','marketer','office','developer') AND status = 'active' LIMIT 1");
    $st->execute([$id]);
    $broker = $st->fetch(PDO::FETCH_ASSOC);
}
if (!$broker) { redirect('/brokers.php'); }
$pageTitle = (string)($broker['name'] ?? '');

$ratedOk = false;
$contactOk = false;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (($_POST['form'] ?? '') === 'rate') {
        $vn = trim((string)($_POST['visitor_name'] ?? ''));
        $rt = (int)($_POST['rating'] ?? 0);
        $cm = trim((string)($_POST['comment'] ?? ''));
        if ($vn !== '' && $rt >= 1 && $rt <= 5) {
            db()->prepare("INSERT INTO broker_ratings (broker_user_id, visitor_name, rating, comment) VALUES (?, ?, ?, ?)")->execute([(int)$broker['id'], $vn, $rt, $cm === '' ? null : $cm]);
            $ratedOk = true;
        }
    } elseif (($_POST['form'] ?? '') === 'contact') {
        $vn = trim((string)($_POST['visitor_name'] ?? ''));
        $vp = trim((string)($_POST['visitor_phone'] ?? ''));
        $ms = trim((string)($_POST['message'] ?? ''));
        if ($vn !== '' && $vp !== '') {
            db()->prepare("INSERT INTO leads (broker_user_id, visitor_name, visitor_phone, message, source) VALUES (?, ?, ?, ?, 'broker')")->execute([(int)$broker['id'], $vn, $vp, $ms === '' ? null : $ms]);
            $contactOk = true;
        }
    }
}
$rs = db()->prepare("SELECT COUNT(*) AS c, AVG(rating) AS a FROM broker_ratings WHERE broker_user_id = ?");
$rs->execute([(int)$broker['id']]);
$rr = $rs->fetch(PDO::FETCH_ASSOC);
$ratingCount = (int)($rr['c'] ?? 0);
$ratingAvg = $rr['a'] !== null ? round((float)$rr['a'], 1) : null;

$deal = (string)($_GET['deal'] ?? 'all');
$dealSql = '';
$dparams = [(int)$broker['id']];
if ($deal === 'sale' || $deal === 'rent') { $dealSql = " AND l.deal_type = ?"; $dparams[] = $deal; }
$ls = db()->prepare("SELECT l.*, p.rooms, p.bathrooms, p.area_sqm, p.floor_no, p.has_elevator, p.finishing, p.reception_pieces, p.is_furnished, p.frontage_m, a.name_ar AS area_ar, a.name_en AS area_en, t.name_ar AS type_ar, t.name_en AS type_en, (SELECT file_path FROM listing_media m WHERE m.listing_id=l.id ORDER BY is_cover DESC, sort_order LIMIT 1) AS cover FROM listings l JOIN properties p ON p.id = l.property_id LEFT JOIN areas a ON a.id = p.area_id LEFT JOIN property_types t ON t.id = p.property_type_id WHERE l.publisher_user_id = ? AND l.status = 'published'" . $dealSql . " ORDER BY l.published_at DESC");
$ls->execute($dparams);
$listings = $ls->fetchAll(PDO::FETCH_ASSOC);
$ac = db()->prepare("SELECT COUNT(*) FROM listings WHERE publisher_user_id = ? AND status = 'published'");
$ac->execute([(int)$broker['id']]);
$activeCount = (int)$ac->fetchColumn();
$mostViewedId = null; $mostViews = -1;
foreach ($listings as $l) { $v = (int)($l['views_count'] ?? 0); if ($v > $mostViews) { $mostViews = $v; $mostViewedId = (int)$l['id']; } }
$ar = db()->prepare("SELECT DISTINCT a.name_ar, a.name_en FROM listings l JOIN properties p ON p.id = l.property_id JOIN areas a ON a.id = p.area_id WHERE l.publisher_user_id = ? AND l.status = 'published' ORDER BY a.name_ar");
$ar->execute([(int)$broker['id']]);
$coverage = $ar->fetchAll(PDO::FETCH_ASSOC);
$socials = [];
foreach ([['facebook_url','Facebook'],['instagram_url','Instagram'],['tiktok_url','TikTok'],['linkedin_url','LinkedIn'],['youtube_url','YouTube'],['x_url','X']] as $pair) {
    $u = trim((string)($broker[$pair[0]] ?? ''));
    if ($u !== '') $socials[] = ['label' => $pair[1], 'url' => $u];
}
$initials = mb_substr(trim((string)($broker['name'] ?? '?')), 0, 2);
require __DIR__ . '/includes/header.php';
?>
<section class="broker-hero" style="background:#0f3d24;color:#fff;padding:2rem 0;">
  <div class="container">
    <div style="display:flex;gap:1.25rem;align-items:center;flex-wrap:wrap;">
      <div style="width:84px;height:84px;border-radius:50%;background:#c9a227;color:#0f3d24;display:flex;align-items:center;justify-content:center;font-size:2rem;font-weight:700;flex:none;"><?= e($initials) ?></div>
      <div>
        <h1 style="margin:0;"><?= e($broker['name']) ?></h1>
        <?php if (!empty($broker['company_name'])): ?><p style="margin:.25rem 0 0;opacity:.9;"><?= e($broker['company_name']) ?></p><?php endif; ?>
        <p style="margin:.5rem 0 0;">
          <span class="badge" style="background:#c9a227;color:#0f3d24;"><?= e(t('broker_verified')) ?></span>
          <?php if ($ratingAvg !== null): ?>
            <span><?= e(number_format($ratingAvg, 1)) ?> / 5 (<?= $ratingCount ?>)</span>
          <?php else: ?>
            <span><?= e(t('broker_no_ratings')) ?></span>
          <?php endif; ?>
        </p>
      </div>
      <div style="margin-inline-start:auto;display:flex;gap:.5rem;flex-wrap:wrap;">
        <a class="btn btn-primary" href="<?= e(url('/broker-contact.php?broker=' . (int)$broker['id'] . '&via=call')) ?>"><?= e(t('broker_call')) ?></a>
        <a class="btn" style="background:#25d366;color:#fff;" href="<?= e(url('/broker-contact.php?broker=' . (int)$broker['id'] . '&via=whatsapp')) ?>"><?= e(t('broker_whatsapp')) ?></a>
      </div>
    </div>
    <?php if ($socials): ?>
    <div style="margin-top:1rem;display:flex;gap:.75rem;flex-wrap:wrap;">
      <?php foreach ($socials as $s): ?><a href="<?= e($s['url']) ?>" target="_blank" rel="noopener" style="color:#fff;text-decoration:underline;"><?= e($s['label']) ?></a><?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
<section class="section">
  <div class="container">
    <div style="display:flex;gap:1.5rem;flex-wrap:wrap;margin-bottom:1rem;">
      <div><strong><?= $activeCount ?></strong><br><?= e(t('broker_active_listings')) ?></div>
      <?php if (($broker['experience_years'] ?? null) !== null && (int)$broker['experience_years'] > 0): ?>
      <div><strong><?= (int)$broker['experience_years'] ?></strong><br><?= e(t('profile_experience')) ?></div>
      <?php endif; ?>
      <div><strong><?= count($coverage) ?></strong><br><?= e(t('broker_areas')) ?></div>
    </div>
    <?php if ($coverage): ?>
    <p><?= e(implode('، ', array_map(function($a) use ($lang) { return ($lang === 'en' && !empty($a['name_en'])) ? $a['name_en'] : $a['name_ar']; }, $coverage))) ?></p>
    <?php endif; ?>
    <h2><?= e(t('broker_listings')) ?></h2>
    <div style="display:flex;gap:.5rem;margin-bottom:1rem;flex-wrap:wrap;">
      <a class="btn<?= $deal === 'all' ? ' btn-primary' : '' ?>" href="<?= e(url('/publisher.php?id=' . (int)$broker['id'])) ?>"><?= e(t('all')) ?></a>
      <a class="btn<?= $deal === 'sale' ? ' btn-primary' : '' ?>" href="<?= e(url('/publisher.php?id=' . (int)$broker['id'] . '&deal=sale')) ?>"><?= e(deal_label('sale')) ?></a>
      <a class="btn<?= $deal === 'rent' ? ' btn-primary' : '' ?>" href="<?= e(url('/publisher.php?id=' . (int)$broker['id'] . '&deal=rent')) ?>"><?= e(deal_label('rent')) ?></a>
    </div>
    <?php if ($listings): ?>
    <div class="grid-3">
      <?php foreach ($listings as $row): ?>
      <a class="property-card reveal" href="<?= e(url('/listing.php?id=' . $row['id'])) ?>">
        <div class="thumb">
          <?php if (!empty($row['cover'])): ?><img src="<?= e(UPLOAD_URL . '/' . $row['cover']) ?>" alt=""><?php endif; ?>
          <span class="badge"><?= e(deal_label($row['deal_type'])) ?></span>
          <?php if ((int)$row['id'] === $mostViewedId): ?><span class="badge badge-featured"><?= e(t('broker_most_viewed')) ?></span><?php endif; ?>
        </div>
        <div class="body">
          <h3><?= e($lang === 'en' && $row['title_en'] ? $row['title_en'] : $row['title_ar']) ?></h3>
          <div class="chips">
            <span class="chip"><?= e($lang === 'en' && $row['type_en'] ? $row['type_en'] : $row['type_ar']) ?></span>
            <?php $an = area_name($row, $lang); if ($an !== ''): ?><span class="chip"><?= e($an) ?></span><?php endif; ?>
            <?php if (!empty($row['is_featured'])): ?><span class="chip chip-featured"><?= e(t('featured')) ?></span><?php endif; ?>
          </div>
          <div class="meta">
            <?php if (!empty($row['rooms'])): ?><span><?= e((string)$row['rooms']) ?> <?= e(t('rooms')) ?></span><?php endif; ?>
            <?php if (!empty($row['area_sqm'])): ?><span><?= e((string)$row['area_sqm']) ?> <?= e(t('sqm')) ?></span><?php endif; ?>
            <?php if (!empty($row['floor_no'])): ?><span><?= e((string)$row['floor_no']) ?> <?= e(t('floor_no')) ?></span><?php endif; ?>
            <?php if (!empty($row['reception_pieces'])): ?><span><?= e(sprintf(t('reception_pieces_label'), (int)$row['reception_pieces'])) ?></span><?php endif; ?>
            <?php if (!empty($row['finishing'])): ?><span><?= e(finishing_label($row['finishing'])) ?></span><?php endif; ?>
          </div>
          <div class="card-foot">
            <span class="price"><?= e(format_price($row['price'])) ?></span>
            <span><?= e(t('details')) ?></span>
          </div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <p><?= e(t('no_results_title')) ?></p>
    <?php endif; ?>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-top:2rem;">
      <div class="card" style="padding:1.25rem;">
        <h2><?= e(t('broker_rate')) ?></h2>
        <?php if ($ratedOk): ?><p class="alert alert-success"><?= e(t('broker_message_sent')) ?></p><?php endif; ?>
        <p><?= e(t('broker_ratings')) ?>: <?php if ($ratingAvg !== null): ?><?= e(number_format($ratingAvg, 1)) ?> / 5 (<?= $ratingCount ?>)<?php else: ?><?= e(t('broker_no_ratings')) ?><?php endif; ?></p>
        <form method="post" action="">
          <input type="hidden" name="form" value="rate">
          <div class="field"><label><?= e(t('broker_your_name')) ?></label><input class="input" type="text" name="visitor_name" required></div>
          <div class="field"><label><?= e(t('broker_rate')) ?></label>
            <select class="input" name="rating" required>
              <option value="5">5</option><option value="4">4</option><option value="3">3</option><option value="2">2</option><option value="1">1</option>
            </select>
          </div>
          <div class="field"><label><?= e(t('broker_your_message')) ?></label><textarea class="input" name="comment" rows="3"></textarea></div>
          <button class="btn btn-primary" type="submit"><?= e(t('broker_send')) ?></button>
        </form>
      </div>
      <div class="card" id="contact-broker" style="padding:1.25rem;">
        <h2><?= e(t('broker_contact')) ?></h2>
        <?php if ($contactOk): ?><p class="alert alert-success"><?= e(t('broker_message_sent')) ?></p><?php endif; ?>
        <form method="post" action="">
          <input type="hidden" name="form" value="contact">
          <div class="field"><label><?= e(t('broker_your_name')) ?></label><input class="input" type="text" name="visitor_name" required></div>
          <div class="field"><label><?= e(t('broker_your_phone')) ?></label><input class="input" type="tel" name="visitor_phone" required></div>
          <div class="field"><label><?= e(t('broker_your_message')) ?></label><textarea class="input" name="message" rows="3"></textarea></div>
          <button class="btn btn-primary" type="submit"><?= e(t('broker_send')) ?></button>
        </form>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
