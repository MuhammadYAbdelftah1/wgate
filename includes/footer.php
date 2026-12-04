</main>
<?php render_banners('footer'); ?>
<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        <h4>WGATE</h4>
        <p><?= e(t('site_name')) ?></p>
        <p class="muted" style="color:rgba(250,247,238,.7)"><?= e(t('building_tomorrow')) ?></p>
      </div>
      <div>
        <h4><?= e(t('nav_buy')) ?></h4>
        <ul>
          <li><a href="<?= e(url('/listings.php?deal=sale')) ?>"><?= e(t('nav_buy')) ?></a></li>
          <li><a href="<?= e(url('/listings.php?deal=rent')) ?>"><?= e(t('nav_rent')) ?></a></li>
          <li><a href="<?= e(url('/projects.php')) ?>"><?= e(t('nav_projects')) ?></a></li>
        </ul>
      </div>
      <div>
        <h4><?= e(t('nav_contact')) ?></h4>
        <ul>
          <li><a href="<?= e(url('/areas.php')) ?>"><?= e(t('nav_areas')) ?></a></li>
          <li><a href="<?= e(url('/contact.php')) ?>"><?= e(t('nav_contact')) ?></a></li>
          <li><a href="<?= e(url('/auth/register.php')) ?>"><?= e(t('cta_list')) ?></a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© <?= date('Y') ?> WGATE · <?= e(t('footer_rights')) ?></span>
      <span>Zagazig · Egypt</span>
    </div>
  </div>
</footer>
<script src="<?= e(asset('js/main.js')) ?>"></script>
</body>
</html>
