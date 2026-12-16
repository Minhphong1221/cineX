<?php
  $adminHeading = 'CHỈNH SỬA GÓI VÉ THÀNH VIÊN #' . (int)$card['id'];
  require_once ROOT_PATH . '/app/views/layouts/admin_header.php';
?>

    <div style="display:flex; justify-content:flex-end; gap:10px; margin-bottom:18px;">
      <a href="<?= BASE_URL ?>/admin/index#membership-panel" class="btn-cinx-yellow btn-sm">
        <i class="fa-solid fa-arrow-left"></i> Quay lại danh sách
      </a>
    </div>

    <div class="admin-panel">
      <form action="<?= BASE_URL ?>/admin/editMembership/<?= (int)$card['id'] ?>" method="POST" enctype="multipart/form-data" class="admin-form-grid">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <div class="form-group">
          <label for="mcCode">Mã hạng thẻ *</label>
          <input type="text" id="mcCode" name="tier_code" class="form-control" value="<?= htmlspecialchars($card['tier_code'] ?? '') ?>" required>
        </div>

        <div class="form-group span-2">
          <label for="mcName">Tên hạng vé thành viên *</label>
          <input type="text" id="mcName" name="name" class="form-control" value="<?= htmlspecialchars($card['name'] ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label for="mcPrice">Giá vé thành viên (VNĐ) *</label>
          <input type="number" id="mcPrice" name="ticket_price" class="form-control" value="<?= (int)($card['ticket_price'] ?? 45000) ?>" min="1000" step="1000" required>
        </div>

        <div class="form-group">
          <label for="mcFoodDisc">Giảm bắp nước (%)</label>
          <input type="number" id="mcFoodDisc" name="food_discount" class="form-control" value="<?= (int)($card['food_discount'] ?? 10) ?>" min="0" max="100">
        </div>

        <div class="form-group">
          <label for="mcTickDisc">Ưu đãi giảm vé (%)</label>
          <input type="number" id="mcTickDisc" name="ticket_discount" class="form-control" value="<?= (int)($card['ticket_discount'] ?? 5) ?>" min="0" max="100">
        </div>

        <div class="form-group">
          <label for="mcPoints">Điểm tích lũy yêu cầu</label>
          <input type="number" id="mcPoints" name="min_points" class="form-control" value="<?= (int)($card['min_points'] ?? 0) ?>" min="0">
        </div>

        <div class="form-group">
          <label for="mcStatus">Trạng thái</label>
          <select id="mcStatus" name="status" class="form-control">
            <option value="1" <?= ((int)($card['status'] ?? 1) === 1) ? 'selected' : '' ?>>Đang áp dụng</option>
            <option value="0" <?= ((int)($card['status'] ?? 1) === 0) ? 'selected' : '' ?>>Tạm ẩn</option>
          </select>
        </div>

        <div class="form-group span-2">
          <label for="mcSub">Mô tả ngắn</label>
          <input type="text" id="mcSub" name="subtitle" class="form-control" value="<?= htmlspecialchars($card['subtitle'] ?? '') ?>">
        </div>

        <div class="form-group">
          <label for="mcOrder">Thứ tự hiển thị</label>
          <input type="number" id="mcOrder" name="sort_order" class="form-control" value="<?= (int)($card['sort_order'] ?? 1) ?>" min="1">
        </div>

        <div class="form-group">
          <label for="mcImg">Đổi ảnh thẻ mới (tùy chọn)</label>
          <input type="file" id="mcImg" name="card_image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
          <?php if (!empty($card['card_image'])): ?>
            <?php $curMcImg = str_starts_with($card['card_image'], 'http') ? $card['card_image'] : BASE_URL . $card['card_image']; ?>
            <img src="<?= htmlspecialchars($curMcImg) ?>" alt="" class="admin-thumb" style="width:120px; height:48px; object-fit:cover; margin-top:8px;">
          <?php endif; ?>
        </div>

        <div class="form-group span-2">
          <label for="mcCond">Cách thức đăng ký / Điều kiện nâng hạng</label>
          <textarea id="mcCond" name="condition_text" rows="4" class="form-control"><?= htmlspecialchars($card['condition_text'] ?? '') ?></textarea>
        </div>

        <div class="form-group span-2">
          <label for="mcBen">Quyền lợi thành viên (mỗi dòng 1 ý)</label>
          <textarea id="mcBen" name="benefits" rows="4" class="form-control"><?= htmlspecialchars($card['benefits'] ?? '') ?></textarea>
        </div>

        <div class="span-4" style="display:flex; justify-content:flex-end; gap:10px;">
          <a href="<?= BASE_URL ?>/admin/index#membership-panel" class="btn-cinx-outline">HỦY</a>
          <button type="submit" class="btn-cinx-yellow"><i class="fa-solid fa-floppy-disk"></i> CẬP NHẬT GÓI THÀNH VIÊN</button>
        </div>
      </form>
    </div>

<?php require_once ROOT_PATH . '/app/views/layouts/admin_footer.php'; ?>
