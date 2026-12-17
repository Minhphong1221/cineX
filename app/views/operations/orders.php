<?php require __DIR__.'/_start.php'; ?>
<div class="ops-panel">
  <h2>Đơn đặt vé</h2>
  <form method="GET" action="<?= BASE_URL ?>/operations/orders" class="ops-form">
    <label>Tìm đơn hoặc khách hàng<input name="q" value="<?= $h($search) ?>" placeholder="Mã đặt vé, tên, email"></label>
    <label>Trạng thái<select name="status"><option value="">Tất cả</option><?php foreach(['confirmed','pending','cancelled'] as $v): ?><option value="<?= $v ?>" <?= $status===$v?'selected':'' ?>><?= $h($statusLabel($v)) ?></option><?php endforeach; ?></select></label>
    <button class="btn-cinx-yellow">Tìm kiếm</button>
  </form>
  <div class="ops-scroll"><table><thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Phim / suất chiếu</th><th>Rạp / phòng</th><th>Tổng tiền</th><th>Trạng thái</th><th></th></tr></thead><tbody>
  <?php foreach($rows as $r): ?><tr>
    <td><?= $h($r['Booking_code']) ?><small><?= $h($r['Created_at']) ?></small></td>
    <td><?= $h($r['customer']??'—') ?></td><td><?= $h($r['Title']) ?><small><?= $h($r['Start_time']) ?></small></td>
    <td><?= $h($r['cinema']) ?><small><?= $h($r['room']) ?></small></td><td><?= $money($r['Total_amount']) ?></td>
    <td><span class="ops-status"><?= $h($statusLabel($r['Status'])) ?></span><small><?= $h($statusLabel($r['payment_status']??'')) ?> · <?= (int)$r['used_count'] ?> vé đã dùng</small></td>
    <td><a class="btn-cinx-outline btn-sm" href="<?= BASE_URL ?>/operations/orderDetail/<?= (int)$r['Booking_ID'] ?>">Chi tiết</a></td>
  </tr><?php endforeach; ?>
  <?php if(!$rows): ?><tr><td colspan="7">Không có đơn phù hợp.</td></tr><?php endif; ?>
  </tbody></table></div>
</div>
<?php require __DIR__.'/_end.php'; ?>
