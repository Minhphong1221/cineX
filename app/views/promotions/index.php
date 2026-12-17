<?php require_once ROOT_PATH . '/app/views/layouts/header.php'; ?>

<section class="cinx-section promo-page">
  <div class="cinx-container">
    <div class="section-header" style="margin-bottom: 42px;">
      <h1 class="section-title">CHƯƠNG TRÌNH KHUYẾN MÃI</h1>
    </div>

    <?php if (empty($promotions)): ?>
      <p style="text-align:center; color:var(--text-muted);">Hiện chưa có chương trình khuyến mãi nào.</p>
    <?php else: ?>
      <div class="promo-detail-list">
        <?php foreach ($promotions as $idx => $p): ?>
          <?php
            $condLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)($p['conditions'] ?? '')))));
            $noteLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)($p['notes'] ?? '')))));
          ?>
          <article class="promo-detail-item <?= $idx % 2 === 1 ? 'reverse' : '' ?>">
            <div class="promo-detail-content">
              <h2 class="promo-detail-title"><?= htmlspecialchars($p['title']) ?></h2>

              <?php if (!empty($p['description'])): ?>
                <p class="promo-detail-desc"><?= nl2br(htmlspecialchars($p['description'])) ?></p>
              <?php endif; ?>

              <?php if (!empty($condLines)): ?>
                <div class="promo-detail-block">
                  <h3>Điều kiện</h3>
                  <ul>
                    <?php foreach ($condLines as $line): ?>
                      <li><?= htmlspecialchars($line) ?></li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              <?php endif; ?>

              <?php if (!empty($noteLines)): ?>
                <div class="promo-detail-block">
                  <h3>Lưu ý</h3>
                  <ul>
                    <?php foreach ($noteLines as $line): ?>
                      <li><?= htmlspecialchars($line) ?></li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              <?php endif; ?>

              <div class="promo-detail-actions">
                <a href="<?= BASE_URL ?>/home/index#now-showing" class="btn-cinx-yellow promo-cta-btn">ĐẶT VÉ NGAY</a>
              </div>
            </div>

            <div class="promo-detail-media">
              <?php if (!empty($p['image'])): ?>
                <img src="<?= htmlspecialchars(assetUrl($p['image'])) ?>" alt="<?= htmlspecialchars($p['title']) ?>" class="promo-detail-img">
              <?php else: ?>
                <div class="promo-fallback-banner">
                  <span class="promo-code">MÃ: <?= htmlspecialchars($p['code'] ?? 'CINEX') ?></span>
                  <strong><?= htmlspecialchars($p['title']) ?></strong>
                  <?php if (!empty($p['discount_percent'])): ?>
                    <span class="promo-percent-big">GIẢM <?= (int)$p['discount_percent'] ?>%</span>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once ROOT_PATH . '/app/views/layouts/footer.php'; ?>
