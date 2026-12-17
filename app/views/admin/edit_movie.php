<?php
  $adminHeading = 'CHỈNH SỬA PHIM #' . (int)$movie['id'];
  require_once ROOT_PATH . '/app/views/layouts/admin_header.php';
?>

    <div style="display:flex; justify-content:flex-end; gap:10px; margin-bottom:18px;">
      <a href="<?= BASE_URL ?>/movie/detail/<?= (int)$movie['id'] ?>" class="btn-cinx-outline btn-sm" target="_blank">
        <i class="fa-solid fa-eye"></i> Xem trang phim
      </a>
      <a href="<?= BASE_URL ?>/admin/index#movie-list-panel" class="btn-cinx-yellow btn-sm">
        <i class="fa-solid fa-arrow-left"></i> Quay lại danh sách
      </a>
    </div>

    <div class="admin-panel">
      <form action="<?= BASE_URL ?>/admin/editMovie/<?= (int)$movie['id'] ?>" method="POST" enctype="multipart/form-data" class="admin-form-grid">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <!-- PHẦN 1: THÔNG TIN HIỂN THỊ PHIM -->
        <div class="admin-form-divider span-4">
          <span><i class="fa-solid fa-film"></i> PHẦN 1: THÔNG TIN &amp; NỘI DUNG HIỂN THỊ TRANG CHỦ</span>
        </div>

        <div class="form-group">
          <label for="mTitle">Tên phim *</label>
          <input type="text" id="mTitle" name="title" class="form-control" value="<?= htmlspecialchars($movie['title'] ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label for="mGenreName">Thể loại *</label>
          <input type="text" id="mGenreName" name="genre_name" list="genreSuggestions" class="form-control"
                 value="<?= htmlspecialchars($movie['genre_name'] ?? '') ?>" autocomplete="off" required>
          <datalist id="genreSuggestions">
            <?php foreach ($genres as $g): ?>
              <option value="<?= htmlspecialchars($g['name']) ?>">
            <?php endforeach; ?>
          </datalist>
        </div>

        <div class="form-group">
          <label for="mDuration">Thời lượng (phút) *</label>
          <input type="number" id="mDuration" name="duration" class="form-control" value="<?= (int)($movie['duration'] ?? 120) ?>" min="30" required>
        </div>

        <div class="form-group">
          <label for="mFormat">Định dạng</label>
          <?php $curFormat = $movie['format'] ?? '2D'; ?>
          <select id="mFormat" name="format" class="form-control">
            <?php foreach(MovieFormats::SCHEDULE as $fmt): ?><option value="<?= htmlspecialchars($fmt) ?>" <?= $curFormat===$fmt?'selected':'' ?>><?= htmlspecialchars($fmt) ?></option><?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label for="mSubtitle">Phụ đề / Lồng tiếng</label>
          <input type="text" id="mSubtitle" name="subtitle_or_dub" list="subtitleSuggestions" class="form-control"
                 value="<?= htmlspecialchars($movie['subtitle_or_dub'] ?? 'Phụ Đề Việt') ?>" placeholder="Nhập hoặc chọn..." autocomplete="off">
          <datalist id="subtitleSuggestions">
            <option value="Phụ Đề Việt">
            <option value="Lồng Tiếng">
            <option value="Lồng Tiếng / Phụ Đề">
            <option value="Phụ Đề Anh">
            <option value="Thuyết Minh">
          </datalist>
        </div>

        <div class="form-group">
          <label for="mAge">Độ tuổi</label>
          <input type="text" id="mAge" name="age_rating" list="ageRatingSuggestions" class="form-control"
                 value="<?= htmlspecialchars($movie['age_rating'] ?? 'P') ?>" placeholder="VD: P, K, T13, T16, T18..." maxlength="10" autocomplete="off">
          <datalist id="ageRatingSuggestions">
            <option value="P">P (Mọi lứa tuổi)</option>
            <option value="K">K (Dưới 13 tuổi có người giám hộ)</option>
            <option value="T13">T13</option>
            <option value="T16">T16</option>
            <option value="T18">T18</option>
          </datalist>
        </div>

        <div class="form-group">
          <label for="mProducer">Quốc gia / Hãng phim</label>
          <input type="text" id="mProducer" name="producer" class="form-control" value="<?= htmlspecialchars($movie['producer'] ?? '') ?>">
        </div>

        <div class="form-group">
          <label for="mDirector">Đạo diễn (Mô tả)</label>
          <input type="text" id="mDirector" name="director" class="form-control" value="<?= htmlspecialchars($movie['director'] ?? '') ?>">
        </div>

        <div class="form-group span-2">
          <label for="mCast">Diễn viên (Mô tả)</label>
          <input type="text" id="mCast" name="cast" class="form-control" value="<?= htmlspecialchars($movie['cast'] ?? '') ?>">
        </div>

        <div class="form-group span-2">
          <label for="mImageFile">Đổi ảnh Poster mới (để trống nếu giữ ảnh cũ)</label>
          <input type="file" id="mImageFile" name="poster_file" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
          <?php if (!empty($movie['image'])): ?>
            <div style="margin-top:8px; display:flex; align-items:center; gap:10px;">
              <img src="<?= htmlspecialchars(assetUrl($movie['image'])) ?>" alt="" class="admin-thumb">
              <span style="font-size:0.78rem; color:var(--text-muted);">Ảnh hiện tại</span>
            </div>
          <?php endif; ?>
        </div>

        <div class="form-group span-4">
          <label for="mTrailer">URL Trailer YouTube</label>
          <input type="url" id="mTrailer" name="trailer" class="form-control" value="<?= htmlspecialchars($movie['trailer'] ?? '') ?>" placeholder="https://www.youtube.com/watch?v=...">
        </div>

        <div class="form-group span-4">
          <label for="mDesc">Nội dung phim</label>
          <textarea id="mDesc" name="description" rows="4" class="form-control"><?= htmlspecialchars($movie['description'] ?? '') ?></textarea>
        </div>

        <!-- PHẦN 2: LỊCH CHIẾU, NGÀY HẾT HẠN & PHÒNG RẠP -->
        <div class="admin-form-divider span-4" style="margin-top: 8px;">
          <span><i class="fa-regular fa-calendar-clock"></i> PHẦN 2: LỊCH CHIẾU, NGÀY HẾT HẠN &amp; PHÒNG RẠP</span>
        </div>

        <div class="form-group">
          <label for="mStatus">Trạng thái hiển thị</label>
          <?php $curStatus = $movie['status'] ?? 'now_showing'; ?>
          <select id="mStatus" name="status" class="form-control">
            <option value="now_showing" <?= $curStatus === 'now_showing' ? 'selected' : '' ?>>Đang chiếu</option>
            <option value="coming_soon" <?= $curStatus === 'coming_soon' ? 'selected' : '' ?>>Sắp chiếu</option>
          </select>
        </div>

        <div class="form-group">
          <label for="mDate">Ngày bắt đầu chiếu *</label>
          <input type="date" id="mDate" name="release_date" class="form-control" value="<?= htmlspecialchars($movie['release_date'] ?? date('Y-m-d')) ?>" required>
        </div>

        <div class="form-group span-2">
          <label for="mEndDate">Ngày kết thúc / Hết hạn *</label>
          <input type="date" id="mEndDate" name="end_date" class="form-control" value="<?= htmlspecialchars($movie['end_date'] ?? '') ?>">
          <small style="color:var(--text-muted); font-size:0.74rem;">Qua ngày này phim tự động ẩn khỏi trang chủ</small>
        </div>

        <div class="form-group span-4">
          <?php
            $thisMon = strtotime('monday this week');
            $weekOptions = [
              ['label' => 'Tuần này', 'mon' => $thisMon],
              ['label' => 'Tuần sau', 'mon' => strtotime('+7 days', $thisMon)],
              ['label' => 'Tuần tới (+2)', 'mon' => strtotime('+14 days', $thisMon)],
              ['label' => 'Tuần tới (+3)', 'mon' => strtotime('+21 days', $thisMon)],
            ];
            $activeWeekdays = !empty($selectedWeekdays) ? $selectedWeekdays : [1, 2, 3, 4, 5, 6, 7];
          ?>
          <div class="cinema-check-header" style="flex-wrap:wrap; gap:10px;">
            <label style="margin-bottom:0;">
              Chọn lịch chiếu theo tuần
              <small style="color:var(--text-muted); font-weight:400;">(Áp dụng cho cả phim Đang chiếu &amp; Sắp chiếu — độc lập với ngày hết hạn)</small>
            </label>
            <div style="display:flex; align-items:center; gap:12px;">
              <select name="schedule_week" class="form-control" style="width:auto; padding:6px 10px; font-size:0.84rem;">
                <?php foreach ($weekOptions as $wo): ?>
                  <option value="<?= date('Y-m-d', $wo['mon']) ?>"><?= $wo['label'] ?> (<?= date('d/m', $wo['mon']) ?> - <?= date('d/m', strtotime('+6 days', $wo['mon'])) ?>)</option>
                <?php endforeach; ?>
                <option value="">Chỉ dùng các ngày chọn riêng bên dưới</option>
              </select>
              <label class="cinema-select-all">
                <input type="checkbox" <?= count($activeWeekdays) === 7 ? 'checked' : '' ?> onclick="document.querySelectorAll('input[name=\'show_weekdays[]\']').forEach(cb => cb.checked = this.checked);">
                <span>Cả tuần</span>
              </label>
            </div>
          </div>
          <div class="cinema-check-grid">
            <?php
              $weekdayOptions = [1 => 'Thứ 2', 2 => 'Thứ 3', 3 => 'Thứ 4', 4 => 'Thứ 5', 5 => 'Thứ 6', 6 => 'Thứ 7', 7 => 'Chủ Nhật'];
              foreach ($weekdayOptions as $wNum => $wName):
            ?>
              <label class="cinema-check-item">
                <input type="checkbox" name="show_weekdays[]" value="<?= $wNum ?>" <?= in_array($wNum, $activeWeekdays, true) ? 'checked' : '' ?>>
                <span><?= $wName ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="form-group span-4">
          <label for="editSpecificDatePicker">
            Chọn thêm ngày chiếu cụ thể bất kỳ
            <small style="color:var(--text-muted); font-weight:400;">(Dùng để mở suất chiếu sớm / đặt vé trước dù chưa đến ngày khởi chiếu)</small>
          </label>
          <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
            <input type="date" id="editSpecificDatePicker" name="specific_date_picker" class="form-control" style="max-width:210px;" min="<?= date('Y-m-d') ?>">
            <button type="button" class="btn-cinx-outline btn-sm" onclick="addEditDateChip()">
              <i class="fa-solid fa-plus"></i> Thêm ngày chiếu
            </button>
          </div>
          <input type="hidden" name="specific_dates" id="editSpecificDatesInput" value="">
          <div id="editSpecificDatesChips" style="display:flex; flex-wrap:wrap; gap:8px; margin-top:10px;"></div>
          <?php if (!empty($scheduledDates)): ?>
            <div style="margin-top:8px; font-size:0.8rem; color:var(--text-muted);">
              Các ngày đang có suất chiếu:
              <strong style="color:var(--cinx-yellow);">
                <?= htmlspecialchars(implode(', ', array_map(fn($d) => date('d/m/Y', strtotime($d)), $scheduledDates))) ?>
              </strong>
            </div>
          <?php endif; ?>
        </div>

        <script>
          function renderEditDateChips() {
            var inp = document.getElementById('editSpecificDatesInput');
            var box = document.getElementById('editSpecificDatesChips');
            if (!inp || !box) return;
            var list = inp.value ? inp.value.split(',').filter(Boolean) : [];
            box.innerHTML = '';
            list.forEach(function(d) {
              var parts = d.split('-');
              var label = parts.length === 3 ? (parts[2] + '/' + parts[1] + '/' + parts[0]) : d;
              var chip = document.createElement('span');
              chip.className = 'badge-tier';
              chip.style.cssText = 'display:inline-flex; align-items:center; gap:6px; padding:5px 10px;';
              chip.innerHTML = label + ' <button type="button" style="background:none;border:none;color:#fca5a5;cursor:pointer;font-weight:700;" aria-label="Xóa">&times;</button>';
              chip.querySelector('button').onclick = function() {
                inp.value = list.filter(function(x){ return x !== d; }).join(',');
                renderEditDateChips();
              };
              box.appendChild(chip);
            });
          }
          function addEditDateChip() {
            var picker = document.getElementById('editSpecificDatePicker');
            var inp = document.getElementById('editSpecificDatesInput');
            if (!picker || !inp || !picker.value) return;
            var list = inp.value ? inp.value.split(',').filter(Boolean) : [];
            if (list.indexOf(picker.value) === -1) {
              list.push(picker.value);
              list.sort();
              inp.value = list.join(',');
            }
            picker.value = '';
            renderEditDateChips();
          }
        </script>

        <div class="form-group span-4">
          <div class="cinema-check-header">
            <label style="margin-bottom:0;">
              Chọn phòng chiếu &amp; Khung giờ riêng cho từng phòng
              <small style="color:var(--text-muted); font-weight:400;">(Mỗi rạp chọn giờ chiếu khác nhau; hệ thống tự chặn nếu trùng giờ trong cùng phòng)</small>
            </label>
            <label class="cinema-select-all">
              <input type="checkbox" onclick="document.querySelectorAll('.edit-room-cb').forEach(function(cb){ cb.checked = this.checked; toggleEditRoomBox(cb); }.bind(this));">
              <span>Chọn tất cả phòng</span>
            </label>
          </div>
          <?php
            $defaultTimes = ['09:30', '10:15', '12:30', '14:55', '17:00', '18:30', '20:00', '21:15', '22:30'];
            $staggeredDefaults = [
              0 => ['10:15', '14:55', '18:30'],
              1 => ['12:30', '17:00', '21:15'],
              2 => ['09:30', '14:55', '20:00'],
            ];
          ?>
          <label style="display:block;margin:12px 0"><input type="checkbox" name="replace_schedule" value="1"> Thay lịch tương lai chưa có đơn hoặc giữ ghế (không chọn để giữ lịch cũ)</label><div class="room-schedule-list">
            <?php foreach (($rooms ?? []) as $rIdx => $rm): ?>
              <?php
                $rid = (int)$rm['id'];
                $isChecked = in_array($rid, $selectedRooms ?? [], true);
                $existingRoomSlots = $selectedRoomTimes[$rid] ?? [];
                $activeSlots = !empty($existingRoomSlots) ? $existingRoomSlots : ($staggeredDefaults[$rIdx] ?? ['10:15', '18:30']);
                $extraCustom = array_values(array_diff($existingRoomSlots, $defaultTimes));
              ?>
              <div class="room-schedule-card">
                <label class="room-schedule-head">
                  <input type="checkbox" class="edit-room-cb" name="room_ids[]" value="<?= $rid ?>" <?= $isChecked ? 'checked' : '' ?> onchange="toggleEditRoomBox(this)">
                  <strong><?= htmlspecialchars($rm['name']) ?></strong>
                  <span style="color:var(--text-muted); font-size:0.8rem;">(<?= (int)$rm['total_seats'] ?> ghế)</span>
                </label>
                <div class="room-schedule-body" style="<?= $isChecked ? '' : 'display:none;' ?>">
                  <div class="cinema-check-grid">
                    <?php foreach ($defaultTimes as $tm): ?>
                      <label class="cinema-check-item">
                        <input type="checkbox" name="room_times[<?= $rid ?>][]" value="<?= $tm ?>" <?= in_array($tm, $activeSlots, true) ? 'checked' : '' ?>>
                        <span><?= $tm ?></span>
                      </label>
                    <?php endforeach; ?>
                  </div>
                  <div style="margin-top:8px;">
                    <input type="text" name="room_custom_times[<?= $rid ?>]" class="form-control" style="max-width:340px; font-size:0.84rem;" value="<?= htmlspecialchars(implode(', ', $extraCustom)) ?>" placeholder="Thêm giờ tự nhập riêng cho <?= htmlspecialchars($rm['name']) ?> (VD: 11:00, 16:15)">
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <script>
            function toggleEditRoomBox(cb) {
              var card = cb.closest('.room-schedule-card');
              var body = card ? card.querySelector('.room-schedule-body') : null;
              if (body) body.style.display = cb.checked ? '' : 'none';
            }
          </script>
        </div>

        <div class="span-4" style="display:flex; justify-content:flex-end; gap:10px;">
          <a href="<?= BASE_URL ?>/admin/index#movie-list-panel" class="btn-cinx-outline">HỦY</a>
          <button type="submit" class="btn-cinx-yellow"><i class="fa-solid fa-floppy-disk"></i> CẬP NHẬT PHIM</button>
        </div>
      </form>
    </div>

<?php require_once ROOT_PATH . '/app/views/layouts/admin_footer.php'; ?>
