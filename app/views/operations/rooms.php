<?php require __DIR__.'/_start.php'; ?>
<div class="ops-panel">
  <h2>Thêm phòng chiếu</h2>
  <form method="POST" action="<?= BASE_URL ?>/operations/saveRoom" class="ops-form"><?= $csrf ?>
  <label>Rạp<select name="cinema_id" required><?php foreach($cinemas as $c): ?><option value="<?= (int)$c['Cinema_ID'] ?>"><?= $h($c['Name']) ?></option><?php endforeach; ?></select></label>
  <label>Tên phòng<input name="name" required maxlength="100" placeholder="Phòng 03"></label><label>Loại phòng<select name="room_type"><?php foreach(['Standard','Deluxe','VIP','IMAX'] as $t): ?><option><?= $t ?></option><?php endforeach; ?></select></label>
  <button class="btn-cinx-yellow">Tạo phòng</button></form>
</div>
<div class="ops-panel">
  <h2>Danh sách phòng và ghế</h2><p class="ops-note">Số vị trí lấy từ bảng seats. Thêm hàng ghế mới không xóa ghế hay vé cũ. Ghế đôi tính 1 vị trí, 2 người.</p>
  <div class="ops-scroll"><table><thead><tr><th>Phòng / rạp</th><th>Vị trí / ghế đôi</th><th>Cập nhật</th><th>Thêm hàng ghế</th></tr></thead><tbody>
  <?php foreach($rows as $r): ?><tr><td><?= $h($r['cinema']) ?><small><?= $h($r['Name']) ?> · #<?= (int)$r['Room_ID'] ?></small></td>
  <td><?= (int)$r['actual_seats'] ?> / <?= (int)$r['couple_seats'] ?></td>
  <td><form class="ops-inline" method="POST" action="<?= BASE_URL ?>/operations/saveRoom/<?= (int)$r['Room_ID'] ?>"><?= $csrf ?><input name="name" required value="<?= $h($r['Name']) ?>" maxlength="100"><select name="room_type" aria-label="Loại phòng"><?php foreach(['Standard','Deluxe','VIP','IMAX'] as $t): ?><option <?= $r['Room_type']===$t?'selected':'' ?>><?= $t ?></option><?php endforeach; ?></select><select name="status" aria-label="Trạng thái phòng"><option value="1" <?= $r['Status']?'selected':'' ?>>Hoạt động</option><option value="0" <?= !$r['Status']?'selected':'' ?>>Ngừng</option></select><button class="btn-cinx-outline btn-sm">Lưu</button></form></td>
  <td><form class="ops-inline" method="POST" action="<?= BASE_URL ?>/operations/addSeatRow/<?= (int)$r['Room_ID'] ?>"><?= $csrf ?><input name="row" required maxlength="2" size="3" placeholder="G" aria-label="Hàng ghế"><input type="number" name="qty" min="1" max="30" value="4" required aria-label="Số vị trí"><select name="seat_type" aria-label="Loại ghế"><option value="Standard">Thường</option><option value="VIP">VIP</option><option value="Couple">Đôi</option></select><button class="btn-cinx-outline btn-sm">Thêm</button></form></td></tr><?php endforeach; ?>
  </tbody></table></div>
</div>
<?php require __DIR__.'/_end.php'; ?>
