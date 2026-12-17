<?php require __DIR__.'/_start.php'; ?>
<div class="ops-panel">
<h2>Đánh giá phim</h2><p class="ops-note">Ẩn/hiện đánh giá không làm mất lịch sử. Chỉ khách hàng có vé đã thanh toán và xem xong phim mới được gửi đánh giá.</p>
<div class="ops-scroll"><table><thead><tr><th>Phim</th><th>Khách</th><th>Điểm</th><th>Nội dung</th><th>Ngày gửi</th><th>Hiển thị</th></tr></thead><tbody>
<?php foreach($rows as $r): ?><tr><td><?= $h($r['Title']) ?></td><td><?= $h($r['Full_name']) ?></td><td><?= (int)$r['Rating'] ?>/5</td><td><?= $h($r['Comment']??'') ?></td><td><?= $h($r['Created_at']) ?></td><td><form method="POST" action="<?= BASE_URL ?>/operations/toggleReview/<?= (int)$r['Review_ID'] ?>"><?= $csrf ?><button class="btn-cinx-outline btn-sm"><?= $r['Status']?'Ẩn':'Hiện' ?></button></form></td></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="6">Chưa có đánh giá.</td></tr><?php endif; ?>
</tbody></table></div>
</div>
<?php require __DIR__.'/_end.php'; ?>
