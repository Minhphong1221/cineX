<?php require __DIR__.'/_start.php'; ?>
<a class="btn-cinx-outline btn-sm" href="<?= BASE_URL ?>/operations/orders">← Danh sách đơn</a>
<div class="ops-panel">
  <h2>Đơn <?= $h($row['Booking_code']) ?></h2>
  <div class="ops-facts">
    <div>Trạng thái<strong><?= $h($statusLabel($row['Status'])) ?></strong></div>
    <div>Phim<strong><?= $h($row['Title']) ?></strong></div><div>Rạp / phòng<strong><?= $h($row['cinema'].' · '.$row['room']) ?></strong></div>
    <div>Suất chiếu<strong><?= $h($row['Start_time']) ?></strong></div>
    <div>Người đặt<strong><?= $h($row['Customer_name']??'—') ?></strong></div>
    <div>Tạm tính / giảm giá<strong><?= $money($row['Subtotal']) ?> / <?= $money($row['Discount_amount']) ?></strong></div>
    <div>Tổng thanh toán<strong><?= $money($row['Total_amount']) ?></strong></div>
  </div>
  <?php if($row['Status']==='cancelled'): ?><p class="ops-note">Hủy lúc <?= $h($row['Cancelled_at']??'—') ?> · <?= $h($row['Cancel_reason']??'—') ?></p><?php endif; ?>
  <h3>Vé và trạng thái sử dụng</h3>
  <div class="ops-scroll"><table><thead><tr><th>Ghế</th><th>Loại</th><th>Giá</th><th>Mã vé</th><th>Trạng thái</th><th>Giờ kiểm vé</th></tr></thead><tbody>
  <?php foreach($seats as $s): ?><tr><td><?= $h($s['Seat_number']) ?></td><td><?= $h($s['Seat_type']) ?></td><td><?= $money($s['Price']) ?></td><td><?= $h($s['Ticket_code']??'—') ?></td><td><?= $h($statusLabel($s['Status']??'')) ?></td><td><?= $h($s['Checked_at']??'—') ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <h3>Bắp nước</h3>
  <?php if(!$items): ?><p class="ops-note">Không có sản phẩm.</p><?php endif; ?>
  <?php foreach($items as $i): ?><p><?= $h($i['Name']) ?> · <?= (int)$i['Quantity'] ?> phần · <?= $money($i['Subtotal']) ?></p><?php endforeach; ?>
  <h3>Thanh toán</h3>
  <?php foreach($payments as $p): ?><p><?= $h($p['Payment_method']) ?> · <?= $money($p['Amount']) ?> · <?= $h($statusLabel($p['Status'])) ?> <small><?= $h($p['Transaction_code']??'') ?></small></p><?php endforeach; ?>
  <?php if($isAdmin && $row['Status']==='confirmed' && strtotime($row['Start_time'])>time()): ?>
  <form class="ops-form ops-action" method="POST" action="<?= BASE_URL ?>/operations/cancelOrder/<?= (int)$row['Booking_ID'] ?>" onsubmit="return confirm('Hủy đơn và hoàn tiền giả lập? Không thể hoàn tác.');"><?= $csrf ?>
    <label>Lý do hủy<input name="reason" required minlength="3" maxlength="255"></label><button class="ops-danger">Hủy đơn</button>
  </form>
  <p class="ops-note">Chỉ đơn chưa sử dụng vé và chưa đến giờ chiếu được hủy. Không chuyển tiền thật.</p>
  <?php endif; ?>
</div>
<?php require __DIR__.'/_end.php'; ?>
