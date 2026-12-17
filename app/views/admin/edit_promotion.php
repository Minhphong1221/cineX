<?php
  $adminHeading = 'CHỈNH SỬA KHUYẾN MÃI #' . (int)$promo['id'];
  require_once ROOT_PATH . '/app/views/layouts/admin_header.php';
?>

    <div style="display:flex; justify-content:flex-end; gap:10px; margin-bottom:18px;">
      <a href="<?= BASE_URL ?>/promotion/index" class="btn-cinx-outline btn-sm" target="_blank">
        <i class="fa-solid fa-eye"></i> Xem trang Khuyến mãi
      </a>
      <a href="<?= BASE_URL ?>/admin/index#promotions-panel" class="btn-cinx-yellow btn-sm">
        <i class="fa-solid fa-arrow-left"></i> Quay lại danh sách
      </a>
    </div>

    <div class="admin-panel">
      <form action="<?= BASE_URL ?>/admin/editPromotion/<?= (int)$promo['id'] ?>" method="POST" enctype="multipart/form-data" class="admin-form-grid">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <div class="form-group">
          <label for="pCode">Mã khuyến mãi *</label>
          <div style="display:flex; gap:6px;">
            <input type="text" id="pCode" name="code" class="form-control" value="<?= htmlspecialchars($promo['code'] ?? '') ?>" required>
            <button type="button" class="btn-cinx-outline btn-sm" style="white-space:nowrap; padding:0 12px;"
                    onclick="const chars='ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; let r='CINEX'; for(let i=0;i<5;i++) r+=chars[Math.floor(Math.random()*chars.length)]; document.getElementById('pCode').value=r;">
              <i class="fa-solid fa-shuffle"></i> Tạo mã
            </button>
          </div>
        </div>

        <div class="form-group span-2">
          <label for="pTitle">Tiêu đề chương trình *</label>
          <input type="text" id="pTitle" name="title" class="form-control" value="<?= htmlspecialchars($promo['title'] ?? '') ?>" required>
        </div>

        <div class="form-group">
          <label for="pDiscount">Loại giảm và giá trị</label><select name="discount_type" class="form-control"><option value="percent">Phần trăm (%)</option><option value="fixed" <?= ($promo['discount_type']??'')==='fixed'?'selected':'' ?>>Số tiền (VNĐ)</option></select><input type="number" id="pDiscount" name="discount_percent" class="form-control" min="0" step="1" value="<?= htmlspecialchars((string)($promo['discount_percent'] ?? 20)) ?>" required>
<label>Đơn tối thiểu (VNĐ)</label><input class="form-control" type="number" name="min_order" min="0" value="<?= htmlspecialchars((string)($promo['min_order'] ?? 0)) ?>">
<label>Giảm tối đa (để trống nếu không giới hạn)</label><input class="form-control" type="number" name="max_discount" min="0" value="<?= htmlspecialchars((string)($promo['max_discount'] ?? '')) ?>">
<label>Số lượt sử dụng</label><input class="form-control" type="number" name="usage_limit" min="1" value="<?= htmlspecialchars((string)($promo['usage_limit'] ?? 1000)) ?>">
        </div>

        <div class="form-group">
          <label for="pStart">Ngày bắt đầu</label>
          <input type="date" id="pStart" name="start_date" class="form-control" value="<?= htmlspecialchars($promo['start_date'] ?? date('Y-m-d')) ?>">
        </div>

        <div class="form-group">
          <label for="pEnd">Ngày kết thúc</label>
          <input type="date" id="pEnd" name="end_date" class="form-control" value="<?= htmlspecialchars($promo['end_date'] ?? date('Y-m-d')) ?>">
        </div>

        <div class="form-group">
          <label for="pStatus">Trạng thái</label>
          <?php $curStatus = $promo['status'] ?? 'active'; ?>
          <select id="pStatus" name="status" class="form-control">
            <option value="active" <?= $curStatus === 'active' ? 'selected' : '' ?>>Đang áp dụng</option>
            <option value="inactive" <?= $curStatus === 'inactive' ? 'selected' : '' ?>>Tạm ngưng</option>
          </select>
        </div>

        <div class="form-group">
          <label for="pImage">Đổi ảnh banner mới (để trống nếu giữ ảnh cũ)</label>
          <input type="file" id="pImage" name="promo_image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
          <?php if (!empty($promo['image'])): ?>
            <div style="margin-top:8px; display:flex; align-items:center; gap:10px;">
              <img src="<?= htmlspecialchars(assetUrl($promo['image'])) ?>" alt="" class="admin-thumb" style="width:72px; height:44px;">
              <span style="font-size:0.78rem; color:var(--text-muted);">Ảnh hiện tại</span>
            </div>
          <?php endif; ?>
        </div>

        <div class="form-group span-4">
          <label for="pDesc">Mô tả ngắn</label>
          <input type="text" id="pDesc" name="description" class="form-control" value="<?= htmlspecialchars($promo['description'] ?? '') ?>">
        </div>

        <div class="form-group span-2">
          <label for="pCond">Điều kiện (mỗi dòng là 1 gạch đầu dòng)</label>
          <textarea id="pCond" name="conditions" rows="5" class="form-control"><?= htmlspecialchars($promo['conditions'] ?? '') ?></textarea>
        </div>

        <div class="form-group span-2">
          <label for="pNotes">Lưu ý (mỗi dòng là 1 gạch đầu dòng)</label>
          <textarea id="pNotes" name="notes" rows="5" class="form-control"><?= htmlspecialchars($promo['notes'] ?? '') ?></textarea>
        </div>

        <div class="span-4" style="display:flex; justify-content:flex-end; gap:10px;">
          <a href="<?= BASE_URL ?>/admin/index#promotions-panel" class="btn-cinx-outline">HỦY</a>
          <button type="submit" class="btn-cinx-yellow"><i class="fa-solid fa-floppy-disk"></i> CẬP NHẬT KHUYẾN MÃI</button>
        </div>
      </form>
    </div>

<?php require_once ROOT_PATH . '/app/views/layouts/admin_footer.php'; ?>
