<?php $isComingSoon = (($movie['status'] ?? '') === 'coming_soon'); ?>
<article class="movie-card">
  <div class="movie-poster">
    <div class="poster-badges">
      <span class="badge-format-card"><?= htmlspecialchars($movie['format'] ?? '2D') ?></span>
      <span class="badge-age"><?= htmlspecialchars($movie['age_rating'] ?? 'P') ?></span>
    </div>
    <img src="<?= htmlspecialchars($movie['image'] ?? '') ?>" alt="<?= htmlspecialchars($movie['title']) ?>" loading="lazy">
    <a href="<?= BASE_URL ?>/movie/detail/<?= (int)$movie['id'] ?>" class="poster-overlay">
      <h4 class="poster-hover-title">
        <?= htmlspecialchars($movie['title']) ?> (<?= htmlspecialchars($movie['age_rating'] ?? 'P') ?>)
      </h4>
      <ul class="poster-hover-info">
        <li>
          <i class="fa-solid fa-tag"></i>
          <span><?= htmlspecialchars($movie['genre_name'] ?? 'Phim rạp') ?></span>
        </li>
        <li>
          <i class="fa-regular fa-clock"></i>
          <span><?= (int)($movie['duration'] ?? 120) ?>'</span>
        </li>
        <li>
          <i class="fa-solid fa-earth-americas"></i>
          <span><?= htmlspecialchars(!empty($movie['country']) ? $movie['country'] : 'Khác') ?></span>
        </li>
        <li>
          <i class="fa-regular fa-comment-dots"></i>
          <span><?= htmlspecialchars(!empty($movie['subtitle_or_dub']) ? $movie['subtitle_or_dub'] : (!empty($movie['language']) ? $movie['language'] : 'Phụ đề / Lồng tiếng')) ?></span>
        </li>
      </ul>
    </a>
  </div>

  <div class="movie-body">
    <?php if ($isComingSoon): ?>
      <div class="movie-release">
        Khởi chiếu: <?= !empty($movie['release_date']) ? date('d/m/Y', strtotime($movie['release_date'])) : 'Sắp ra mắt' ?>
      </div>
    <?php endif; ?>
    <h3 class="movie-title">
      <a href="<?= BASE_URL ?>/movie/detail/<?= (int)$movie['id'] ?>">
        <?= htmlspecialchars($movie['title']) ?> (<?= htmlspecialchars($movie['age_rating'] ?? 'P') ?>)
      </a>
    </h3>
    <div class="movie-actions">
      <?php if (!empty($movie['trailer'])): ?>
        <button type="button" class="btn-trailer-link" onclick="openTrailer('<?= htmlspecialchars($movie['trailer']) ?>')">
          <img src="https://cinestar.com.vn/assets/images/ic-play-circle-red.svg" alt="" class="trailer-icon-svg">
          <span>Xem Trailer</span>
        </button>
      <?php else: ?>
        <a href="<?= BASE_URL ?>/movie/detail/<?= (int)$movie['id'] ?>" class="btn-trailer-link">
          <img src="https://cinestar.com.vn/assets/images/ic-play-circle-red.svg" alt="" class="trailer-icon-svg">
          <span>Xem Trailer</span>
        </a>
      <?php endif; ?>
      <a href="<?= BASE_URL ?>/movie/detail/<?= (int)$movie['id'] ?>" class="btn-cinx-yellow btn-sm">
        <?= $isComingSoon ? 'TÌM HIỂU THÊM' : 'ĐẶT VÉ' ?>
      </a>
    </div>
  </div>
</article>
