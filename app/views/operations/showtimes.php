<?php require __DIR__.'/_start.php'; ?>
<div class="ops-panel">
  <h2><?= $edit?'Chỉnh sửa suất #'.(int)$edit['Showtime_ID']:'Tạo suất chiếu' ?></h2>
  <form method="POST" class="ops-form" action="<?= BASE_URL ?>/operations/saveShowtime/<?= (int)($edit['Showtime_ID']??0) ?>"><?= $csrf ?>
    <label>Phim<select name="movie_id" required><?php foreach($movies as $m): ?><option value="<?= (int)$m['Movie_ID'] ?>" <?= (int)($edit['Movie_ID']??0)===(int)$m['Movie_ID']?'selected':'' ?>><?= $h($m['Title']) ?> (<?= (int)$m['Duration'] ?> phút)</option><?php endforeach; ?></select></label>
    <label>Phòng<select name="room_id" required><?php foreach($rooms as $r): ?><option value="<?= (int)$r['Room_ID'] ?>" <?= (int)($edit['Room_ID']??0)===(int)$r['Room_ID']?'selected':'' ?>><?= $h($r['cinema'].' · '.$r['Name']) ?></option><?php endforeach; ?></select></label>
    <label>Giờ bắt đầu<input type="datetime-local" name="start_time" required value="<?= $h($edit?str_replace(' ','T',substr($edit['Start_time'],0,16)):$date.'T19:00') ?>"></label>
    <label>Giá vé người lớn (đ)<input type="number" name="price" min="1000" max="1000000" required value="<?= (int)($edit['Ticket_price']??75000) ?>"></label>
    <label>Định dạng<select name="format"><?php foreach(MovieFormats::SCHEDULE as $f): ?><option <?= ($edit['Format']??'2D')===$f?'selected':'' ?>><?= $f ?></option><?php endforeach; ?></select></label>
    <button class="btn-cinx-yellow">Lưu suất chiếu</button><?php if($edit): ?><a class="btn-cinx-outline" href="<?= BASE_URL ?>/operations/showtimes">Bỏ chỉnh sửa</a><?php endif; ?>
  </form>
  <p class="ops-note">Giờ kết thúc lấy theo thời lượng phim. Suất trùng phòng và thời gian bị từ chối. Suất có đơn/ghế đang giữ không được thay đổi.</p>
</div>
<div class="ops-panel">
  <h2>Lịch chiếu</h2>
  <form method="GET" class="ops-form" action="<?= BASE_URL ?>/operations/showtimes"><label>Ngày<input type="date" name="date" value="<?= $h($date) ?>"></label><button class="btn-cinx-outline">Lọc</button></form>
  <div class="ops-scroll"><table><thead><tr><th>Phim</th><th>Rạp / phòng</th><th>Giờ</th><th>Giá / định dạng</th><th>Trạng thái</th><th>Đơn / giữ</th><th></th></tr></thead><tbody>
  <?php foreach($rows as $r): ?><tr><td><?= $h($r['Title']) ?></td><td><?= $h($r['cinema'].' · '.$r['room']) ?></td><td><?= $h(substr($r['Start_time'],11,5).'–'.substr($r['End_time'],11,5)) ?></td><td><?= $money($r['Ticket_price']) ?><br><small><?= $h($r['Format']??'') ?></small></td><td><?= $h($statusLabel($r['Status'])) ?></td><td><?= (int)$r['bookings_count'] ?> / <?= (int)$r['holds_count'] ?></td><td>
  <?php if(!(int)$r['bookings_count'] && !(int)$r['holds_count'] && strtotime($r['Start_time'])>time()): ?><a class="btn-cinx-outline btn-sm" href="<?= BASE_URL ?>/operations/showtimes?date=<?= $h($date) ?>&amp;edit=<?= (int)$r['Showtime_ID'] ?>">Sửa</a>
  <?php if($r['Status']==='scheduled'): ?><form method="POST" action="<?= BASE_URL ?>/operations/cancelShowtime/<?= (int)$r['Showtime_ID'] ?>" class="ops-action" onsubmit="return confirm('Đóng suất chiếu?');"><?= $csrf ?><button class="ops-danger">Đóng</button></form><?php endif; endif; ?>
  </td></tr><?php endforeach; ?>
  <?php if(!$rows): ?><tr><td colspan="7">Chưa có suất trong ngày.</td></tr><?php endif; ?>
  </tbody></table></div>
</div>
<?php require __DIR__.'/_end.php'; ?>
