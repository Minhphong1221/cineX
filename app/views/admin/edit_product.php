<?php
  $adminHeading = 'CHỈNH SỬA ĐỒ ĂN / ĐỒ UỐNG #' . (int)$product['id'];
  require_once ROOT_PATH . '/app/views/layouts/admin_header.php';
?>

    <div style="display:flex; justify-content:flex-end; gap:10px; margin-bottom:18px;">
      <a href="<?= BASE_URL ?>/admin/index#products-panel" class="btn-cinx-yellow btn-sm">
        <i class="fa-solid fa-arrow-left"></i> Quay lại danh sách
      </a>
    </div>

    <div class="admin-panel">
      <form action="<?= BASE_URL ?>/admin/editProduct/<?= (int)$product['id'] ?>" method="POST" enctype="multipart/form-data" class="admin-form-grid">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <div class="form-group span-2">
          <label for="prName">Tên sản phẩm / Combo *</label>
          <input type="text" id="prName" name="name" class="form-control" value="<?= htmlspecialchars($product['name'] ?? '') ?>" required>
        </div>

        <?php
          $curCat = strtoupper(trim((string)($product['category'] ?? 'COMBO BẮP NƯỚC')));
          $isCombo = str_contains($curCat, 'COMBO');
          $curGroup = 'BẮP RANG';
          if (str_contains($curCat, 'NƯỚC') || $curCat === 'DRINK') {
            $curGroup = 'NƯỚC NGỌT';
          } elseif (!$isCombo && !str_contains($curCat, 'BẮP') && $curCat !== 'SNACK') {
            $curGroup = 'SNACKS - KẸO';
          }
        ?>

        <div class="form-group">
          <label for="prType">Loại sản phẩm *</label>
          <select id="prType" name="product_type" class="form-control" onchange="document.getElementById('prGroupWrap').style.display = this.value === 'single' ? '' : 'none';">
            <option value="combo" <?= $isCombo ? 'selected' : '' ?>>Loại Combo (Bắp + Nước)</option>
            <option value="single" <?= !$isCombo ? 'selected' : '' ?>>Loại Đơn (Đồ lẻ)</option>
          </select>
        </div>

        <div class="form-group" id="prGroupWrap" style="<?= $isCombo ? 'display:none;' : '' ?>">
          <label for="prGroup">Mục đồ lẻ (Bắp / Nước) *</label>
          <select id="prGroup" name="single_group" class="form-control">
            <option value="BẮP RANG" <?= $curGroup === 'BẮP RANG' ? 'selected' : '' ?>>Mục Bắp (Bắp rang)</option>
            <option value="NƯỚC NGỌT" <?= $curGroup === 'NƯỚC NGỌT' ? 'selected' : '' ?>>Mục Nước (Nước ngọt / Đồ uống)</option>
            <option value="SNACKS - KẸO" <?= $curGroup === 'SNACKS - KẸO' ? 'selected' : '' ?>>Mục Khác (Snacks - Kẹo)</option>
          </select>
        </div>

        <div class="form-group">
          <label for="prPrice">Giá bán (VNĐ) *</label>
          <input type="number" id="prPrice" name="price" class="form-control" value="<?= (int)($product['price'] ?? 0) ?>" min="1000" step="1000" required>
        </div>

        <div class="form-group">
          <label for="prStock">Tồn kho</label>
          <input type="number" id="prStock" name="stock" class="form-control" value="<?= (int)($product['stock'] ?? 100) ?>" min="0">
        </div>

        <div class="form-group">
          <label for="prStatus">Trạng thái</label>
          <select id="prStatus" name="status" class="form-control">
            <option value="1" <?= ((int)($product['status'] ?? 1) === 1) ? 'selected' : '' ?>>Đang bán</option>
            <option value="0" <?= ((int)($product['status'] ?? 1) === 0) ? 'selected' : '' ?>>Tạm ẩn</option>
          </select>
        </div>

        <div class="form-group span-2">
          <label for="prImage">Đổi ảnh mới (để trống nếu giữ ảnh cũ)</label>
          <input type="file" id="prImage" name="product_image" class="form-control" accept="image/jpeg,image/png,image/webp,image/gif">
          <?php if (!empty($product['image'])): ?>
            <div style="margin-top:8px; display:flex; align-items:center; gap:10px;">
              <img src="<?= htmlspecialchars(assetUrl($product['image'])) ?>" alt="" class="admin-thumb" style="width:54px; height:54px; background:#fff; padding:2px;">
              <span style="font-size:0.78rem; color:var(--text-muted);">Ảnh hiện tại</span>
            </div>
          <?php endif; ?>
        </div>

        <div class="form-group span-4">
          <label for="prDesc">Mô tả thành phần</label>
          <input type="text" id="prDesc" name="description" class="form-control" value="<?= htmlspecialchars($product['description'] ?? '') ?>" placeholder="VD: 1 Bánh Que Snack Thái + 1 Coke 32oz + 1 Bắp 2 Ngăn 64oz">
        </div>

        <div class="span-4" style="display:flex; justify-content:flex-end; gap:10px;">
          <a href="<?= BASE_URL ?>/admin/index#products-panel" class="btn-cinx-outline">HỦY</a>
          <button type="submit" class="btn-cinx-yellow"><i class="fa-solid fa-floppy-disk"></i> CẬP NHẬT SẢN PHẨM</button>
        </div>
      </form>
    </div>

<?php require_once ROOT_PATH . '/app/views/layouts/admin_footer.php'; ?>
