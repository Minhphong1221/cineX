
<?php require_once ROOT_PATH . '/app/views/layouts/header.php'; ?>

<?php
  $ageCode = strtoupper(trim($movie['age_rating'] ?? 'NR'));
  $ageDescriptions = [
    'P'   => 'P: Phim dành cho khán giả mọi lứa tuổi',
    'K'   => 'K: Phim dành cho khán giả dưới 13 tuổi với điều kiện xem cùng cha, mẹ hoặc người giám hộ',
    'T13' => 'T13: Phim dành cho khán giả từ đủ 13 tuổi trở lên',
    'T16' => 'T16: Phim dành cho khán giả từ đủ 16 tuổi trở lên',
    'T18' => 'T18: Phim dành cho khán giả từ đủ 18 tuổi trở lên',
  ];
  $ageLabel = $ageDescriptions[$ageCode] ?? 'Chưa có thông tin phân loại độ tuổi';

  $weekdays = ['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];
  $releaseText = 'Đang cập nhật';
  if (!empty($movie['release_date'])) {
    $ts = strtotime($movie['release_date']);
    $releaseText = $weekdays[(int)date('w', $ts)] . ', ' . date('d/m/Y', $ts);
  }
?>

<section class="cinx-container">
  <div class="detail-hero">
    <div class="detail-poster">
      <div class="poster-badges">
        <span class="badge-format-card"><?= htmlspecialchars($movie['format'] ?? '2D') ?></span>
        <span class="badge-age"><?= htmlspecialchars($ageCode) ?></span>
      </div>
      <img src="<?= htmlspecialchars(assetUrl($movie['image'] ?? '')) ?>" alt="<?= htmlspecialchars($movie['title']) ?>">
    </div>

    <div class="detail-info">
      <h1><?= htmlspecialchars($movie['title']) ?> (<?= htmlspecialchars($ageCode) ?>)</h1>

      <ul class="detail-meta-list">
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
          <span><?= htmlspecialchars(!empty($movie['producer']) ? $movie['producer'] : 'Khác') ?></span>
        </li>
        <li>
          <i class="fa-regular fa-comment-dots"></i>
          <span><?= htmlspecialchars(!empty($movie['subtitle_or_dub']) ? $movie['subtitle_or_dub'] : 'Phụ Đề Việt') ?></span>
        </li>
        <li>
          <i class="fa-solid fa-user-check"></i>
          <span class="age-highlight"><?= htmlspecialchars($ageLabel) ?></span>
        </li>
      </ul>

      <div class="detail-block">
        <h2>MÔ TẢ</h2>
        <div class="detail-submeta">
          <p><strong>Đạo diễn:</strong> <?= htmlspecialchars(!empty($movie['director']) ? $movie['director'] : 'Đang cập nhật') ?></p>
          <p><strong>Diễn viên:</strong> <?= htmlspecialchars(!empty($movie['cast']) ? $movie['cast'] : 'Đang cập nhật') ?></p>
          <p><strong>Khởi chiếu:</strong> <?= htmlspecialchars($releaseText) ?></p>
        </div>
      </div>

      <div class="detail-block">
        <h2>NỘI DUNG PHIM</h2>
        <p class="detail-synopsis" id="detailSynopsis"><?= nl2br(htmlspecialchars($movie['description'] ?? 'Đang cập nhật nội dung phim.')) ?></p>
      </div>

      <div class="detail-trailer-row">
        <?php if (!empty($movie['trailer'])): ?>
          <button type="button" class="btn-trailer-link detail-trailer-btn" onclick="openTrailer('<?= htmlspecialchars($movie['trailer']) ?>')">
            <img src="https://cinestar.com.vn/assets/images/ic-play-circle-red.svg" alt="" class="trailer-icon-svg">
            <span>Xem Trailer</span>
          </button>
        <?php endif; ?>
        <?php if (!empty($movie['source_url'])): ?>
          <a class="btn-trailer-link" href="<?= htmlspecialchars($movie['source_url']) ?>" target="_blank" rel="noopener noreferrer">Thông tin phim tại Moveek</a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- LỊCH CHIẾU & QUY TRÌNH ĐẶT VÉ CHUẨN CINESTAR -->
  <div class="detail-schedule-wrap" id="scheduleSection">
    <?php if (empty($scheduleByDate)): ?>
      <div class="no-schedule-box">
        <i class="fa-solid fa-film"></i>
        <span>HIỆN CHƯA CÓ LỊCH CHIẾU</span>
      </div>
    <?php else: ?>
      <h2 class="section-title" style="justify-content:center; margin-bottom:24px;">LỊCH CHIẾU</h2>

      <!-- 1. CHỌN NGÀY -->
      <div class="date-tabs" id="dateTabs">
        <?php $dateKeys = array_keys($scheduleByDate); ?>
        <?php foreach ($dateKeys as $dIdx => $dt): ?>
          <?php $tsD = strtotime($dt); ?>
          <button type="button" class="date-tab-btn <?= $dIdx === 0 ? 'active' : '' ?>" data-date="<?= htmlspecialchars($dt) ?>">
            <strong><?= date('d/m', $tsD) ?></strong>
            <span><?= htmlspecialchars($weekdays[(int)date('w', $tsD)]) ?></span>
          </button>
        <?php endforeach; ?>
      </div>

      <!-- 2. SUẤT CHIẾU TẠI RẠP -->
      <div class="cinema-list-header">
        <h3>SUẤT CHIẾU TẠI RẠP</h3>
      </div>

      <div id="cinemaScheduleContainer">
        <?php foreach ($scheduleByDate as $dt => $cinemasMap): ?>
          <div class="schedule-date-group <?= $dt === $dateKeys[0] ? 'active' : '' ?>" data-date-group="<?= htmlspecialchars($dt) ?>">
            <?php foreach ($cinemasMap as $cId => $cData): ?>
              <?php
                $roomsGrouped = [];
                foreach ($cData['showtimes'] as $st) {
                  $rLabel = trim((string)($st['room_name'] ?? 'Rạp 01'));
                  $roomsGrouped[$rLabel][] = $st;
                }
                ksort($roomsGrouped);
              ?>
              <div class="cinema-accordion open">
                <button type="button" class="cinema-acc-head" onclick="this.parentElement.classList.toggle('open')">
                  <div>
                    <strong><?= htmlspecialchars($cData['cinema_name']) ?></strong>
                    <small><?= htmlspecialchars($cData['cinema_address']) ?></small>
                  </div>
                  <i class="fa-solid fa-chevron-down"></i>
                </button>
                <div class="cinema-acc-body">
                  <?php $rIdx = 0; foreach ($roomsGrouped as $rLabel => $rShowtimes): ?>
                    <div class="showtime-format-group"<?= $rIdx > 0 ? ' style="margin-top:14px;"' : '' ?>>
                      <div class="showtime-format-label"><?= htmlspecialchars($rLabel) ?></div>
                      <div class="showtime-pills-row">
                        <?php foreach ($rShowtimes as $st): ?>
                          <button type="button"
                                  class="showtime-pill"
                                  data-showtime-id="<?= (int)$st['id'] ?>"
                                  data-cinema-id="<?= (int)$cId ?>"
                                  data-cinema-name="<?= htmlspecialchars($cData['cinema_name']) ?>"
                                  data-room-name="<?= htmlspecialchars($rLabel) ?>"
                                  data-room-layout="cinestar-hall" data-adult-price="<?= (int)$st['adult_price'] ?>"
                                  data-date-text="<?= date('d/m/Y', strtotime($st['show_date'])) ?>"
                                  data-time-text="<?= substr($st['start_time'], 0, 5) ?>">
                            <?= substr($st['start_time'], 0, 5) ?>
                          </button>
                        <?php endforeach; ?>
                      </div>
                    </div>
                  <?php $rIdx++; endforeach; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- FORM ĐẶT VÉ (BƯỚC 2: LOẠI VÉ -> BƯỚC 3: GHẾ -> BƯỚC 4: BẮP NƯỚC) -->
      <form action="<?= BASE_URL ?>/booking/checkout" method="POST" id="bookingFlowForm" class="booking-flow-wrap" style="display:none;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
        <input type="hidden" name="movie_id" value="<?= (int)$movie['id'] ?>">
        <input type="hidden" name="showtime_id" id="bfShowtimeId" value="">
        <input type="hidden" name="selected_seats" id="bfSelectedSeats" value="">

        <?php if (empty($_SESSION['user'])): ?>
          <div class="alert-box" style="margin-bottom: 24px; background: rgba(243, 234, 40, 0.12); border: 1px solid rgba(243, 234, 40, 0.45); color: #fef08a; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
            <span><i class="fa-solid fa-circle-info"></i> Vui lòng <strong>đăng nhập</strong> tài khoản CineX để tiến hành đặt vé và thanh toán.</span>
            <a href="<?= BASE_URL ?>/auth/login?redirect=<?= urlencode('movie/detail/' . (int)$movie['id']) ?>" class="btn-cinx-yellow btn-sm">ĐĂNG NHẬP NGAY</a>
          </div>
        <?php endif; ?>

        <!-- BƯỚC 2: CHỌN LOẠI VÉ -->
        <div class="booking-step-block" id="stepTicketTypes">
          <h2 class="booking-step-title">CHỌN LOẠI VÉ</h2>
          <div class="ticket-type-grid">
            <?php
              $ticketTypes = [
                'adult'   => ['label' => 'NGƯỜI LỚN', 'seat' => 'ĐƠN', 'price' => 75000, 'hanoi' => 49000],
                'student' => ['label' => 'HSSV-U22-GV', 'seat' => 'ĐƠN', 'price' => 49000, 'hanoi' => 49000],
                'senior'  => ['label' => 'NGƯỜI CAO TUỔI', 'seat' => 'ĐƠN', 'price' => 55000, 'hanoi' => 49000],
                'member'  => ['label' => 'GIÁ VÉ THÀNH VIÊN', 'seat' => 'ĐƠN', 'price' => 45000, 'hanoi' => 45000],
                'couple'  => ['label' => 'NGƯỜI LỚN', 'seat' => 'ĐÔI', 'price' => 160000, 'hanoi' => 108000],
              ];
              foreach ($ticketTypes as $tKey => $tInfo):
            ?>
              <div class="ticket-type-card"
                   data-ticket-key="<?= $tKey ?>"
                   data-seat-kind="<?= $tKey === 'couple' ? 'couple' : 'single' ?>"
                   data-price-default="<?= $tInfo['price'] ?>"
                   data-price-hanoi="<?= $tInfo['hanoi'] ?>"
                   data-price="<?= $tInfo['price'] ?>">
                <div class="tt-name"><?= $tInfo['label'] ?></div>
                <div class="tt-seat"><?= $tInfo['seat'] ?></div>
                <div class="tt-price"><?= number_format($tInfo['price']) ?> VNĐ</div>
                <div class="qty-stepper">
                  <button type="button" class="qty-btn minus" aria-label="Giảm">-</button>
                  <input type="number" name="tickets[<?= $tKey ?>]" class="qty-input ticket-qty" value="0" min="0" max="10" readonly>
                  <button type="button" class="qty-btn plus" aria-label="Tăng">+</button>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- BƯỚC 3: SƠ ĐỒ CHỌN GHẾ -->
        <div class="booking-step-block" id="stepSeatMap">
          <h2 class="booking-step-title" id="seatMapHeading">CHỌN GHẾ</h2>
          <div class="seat-screen-wrap">
            <div class="seat-screen-curve"></div>
            <span>Màn hình</span>
          </div>

          <div class="seat-map-scroll">
            <div class="seat-map-grid" id="seatMapGrid"></div>
          </div>

          <div class="seat-legend" id="seatLegend">
            <span><i class="legend-box avail"></i> Ghế Thường</span>
            <span><i class="legend-box couple"></i> Ghế Đôi (2 Người)</span>
            <span><i class="legend-box selected"></i> Ghế chọn</span>
            <span><i class="legend-box booked"></i> Ghế đã đặt</span>
          </div>
        </div>

        <!-- BƯỚC 4: CHỌN BẮP NƯỚC (PHÂN NHÓM COMBO & ĐỒ LẺ CHUẨN CINESTAR) -->
        <?php if (!empty($foodDrinks)): ?>
          <?php
            $groupedFoods = [
              'COMBO BẮP NƯỚC' => [],
              'BẮP RANG'       => [],
              'NƯỚC NGỌT'      => [],
            ];
            foreach ($foodDrinks as $f) {
              $rawCat = strtoupper(trim((string)($f['category'] ?? '')));
              if ($rawCat === '' || str_contains($rawCat, 'COMBO')) {
                $groupedFoods['COMBO BẮP NƯỚC'][] = $f;
              } elseif (str_contains($rawCat, 'BẮP') || $rawCat === 'SNACK') {
                $groupedFoods['BẮP RANG'][] = $f;
              } elseif (str_contains($rawCat, 'NƯỚC') || $rawCat === 'DRINK') {
                $groupedFoods['NƯỚC NGỌT'][] = $f;
              } else {
                $groupedFoods[$rawCat][] = $f;
              }
            }
            $groupedFoods = array_filter($groupedFoods, fn($items) => !empty($items));
          ?>
          <div class="booking-step-block" id="stepCombos">
            <h2 class="booking-step-title">CHỌN BẮP NƯỚC</h2>

            <?php foreach ($groupedFoods as $catTitle => $catItems): ?>
              <div class="combo-category-group">
                <h3 class="combo-group-title"><?= htmlspecialchars($catTitle) ?></h3>
                <div class="combo-grid <?= count($catItems) < 3 ? 'combo-grid-centered' : '' ?>">
                  <?php foreach ($catItems as $f): ?>
                    <div class="combo-card" data-food-id="<?= (int)$f['id'] ?>" data-food-name="<?= htmlspecialchars($f['name']) ?>" data-price="<?= (float)$f['price'] ?>">
                      <div class="combo-thumb <?= !empty($f['image']) ? 'has-img' : '' ?>">
                        <?php if (!empty($f['image'])): ?>
                          <img src="<?= htmlspecialchars(assetUrl($f['image'])) ?>" alt="<?= htmlspecialchars($f['name']) ?>" loading="lazy">
                        <?php else: ?>
                          <i class="fa-solid fa-cup-straw"></i>
                        <?php endif; ?>
                      </div>
                      <div class="combo-info">
                        <h4><?= htmlspecialchars($f['name']) ?></h4>
                        <?php if (!empty($f['description'])): ?>
                          <p><?= htmlspecialchars($f['description']) ?></p>
                        <?php endif; ?>
                        <div class="combo-price-line"><?= number_format((float)$f['price']) ?> VNĐ</div>
                        <div class="qty-stepper">
                          <button type="button" class="qty-btn minus">-</button>
                          <input type="number" name="foods[<?= (int)$f['id'] ?>]" class="qty-input food-qty" value="0" min="0" max="10" readonly>
                          <button type="button" class="qty-btn plus">+</button>
                        </div>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <!-- STICKY BAR ĐÁY MÀN HÌNH -->
        <div class="booking-sticky-bar" id="bookingStickyBar">
          <div class="cinx-container sticky-inner">
            <div class="sticky-summary">
              <strong class="sticky-movie"><?= htmlspecialchars($movie['title']) ?> (<?= htmlspecialchars($ageCode) ?>)</strong>
              <div class="sticky-meta" id="stickyMeta">Vui lòng chọn suất chiếu</div>
              <div class="sticky-seats-line" id="stickySeatsLine">Chưa chọn ghế</div>
            </div>

            <div class="sticky-right">
              <div class="hold-timer-box">
                <span>Giữ ghế sau khi đặt:</span>
                <strong id="holdTimerDisplay">5 phút</strong>
              </div>
              <div class="sticky-total-box">
                <span>Tạm tính</span>
                <strong id="stickyTotalDisplay">0 VNĐ</strong>
              </div>
              <button type="submit" class="btn-cinx-yellow sticky-book-btn" id="stickyBookBtn" disabled>ĐẶT VÉ</button>
            </div>
          </div>
        </div>
      </form>
    <?php endif; ?>
  </div>
</section>

<section class="cinx-container cx-review-section" id="reviews">
  <h2 class="section-title">ĐÁNH GIÁ PHIM</h2>
  <?php if(!empty($canReview)): ?>
  <form method="POST" action="<?= BASE_URL ?>/movie/review/<?= (int)$movie['id'] ?>" class="cx-review-form">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
    <label>Điểm đánh giá<select name="rating" required><?php for($i=5;$i>=1;$i--): ?><option value="<?= $i ?>"><?= $i ?>/5 sao</option><?php endfor; ?></select></label>
    <label>Nhận xét<textarea name="comment" rows="3" maxlength="1000" placeholder="Chia sẻ trải nghiệm xem phim"></textarea></label>
    <button class="btn-cinx-yellow">Lưu đánh giá</button>
  </form>
  <?php else: ?><p>Khách hàng có vé đã thanh toán và suất chiếu đã kết thúc được đánh giá phim.</p><?php endif; ?>
  <?php if(empty($reviews)): ?><p>Chưa có đánh giá công khai.</p><?php endif; ?>
  <?php foreach($reviews??[] as $rv): ?><article class="cx-review-card"><strong><?= htmlspecialchars($rv['Full_name']) ?></strong> <span class="cx-review-stars"><?= str_repeat('★',(int)max(0,min(5,$rv['Rating']))) ?> (<?= (int)$rv['Rating'] ?>/5)</span><small><?= htmlspecialchars($rv['Created_at']) ?></small><p><?= nl2br(htmlspecialchars($rv['Comment']??'')) ?></p></article><?php endforeach; ?>
</section>

<!-- MODAL CẢNH BÁO CHƯA CHỌN LOẠI VÉ -->
<div class="cinx-modal" id="bookingAlertModal">
  <div class="modal-backdrop" onclick="document.getElementById('bookingAlertModal').classList.remove('open')"></div>
  <div class="booking-alert-box">
    <h3>LƯU Ý !</h3>
    <p id="bookingAlertText">Bạn chưa chọn số lượng vé ở Bước 2!</p>
    <button type="button" class="btn-cinx-yellow btn-sm" onclick="document.getElementById('bookingAlertModal').classList.remove('open')">ĐÃ HIỂU</button>
  </div>
</div>

<script>
  window.CINEX_BOOKING_CONFIG = {
    showtimeApiBase: "<?= BASE_URL ?>/booking/showtimeData/"
  };
</script>

<?php require_once ROOT_PATH . '/app/views/layouts/footer.php'; ?>
