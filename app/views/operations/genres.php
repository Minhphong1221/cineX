<?php require __DIR__.'/_start.php'; ?>
<div class="ops-panel">
  <h2>Thể loại phim</h2>
  <form method="POST" class="ops-form" action="<?= BASE_URL ?>/operations/saveGenre"><?= $csrf ?><label>Thể loại mới<input name="name" required minlength="2" maxlength="100"></label><button class="btn-cinx-yellow">Thêm</button></form>
  <div class="ops-scroll"><table><thead><tr><th>Tên thể loại</th><th>Số phim</th><th>Thao tác</th></tr></thead><tbody>
  <?php foreach($rows as $r): ?><tr><td><form method="POST" class="ops-inline" action="<?= BASE_URL ?>/operations/saveGenre/<?= (int)$r['Genre_ID'] ?>"><?= $csrf ?><input name="name" required minlength="2" maxlength="100" value="<?= $h($r['Name']) ?>"><button class="btn-cinx-outline btn-sm">Lưu</button></form></td><td><?= (int)$r['movies_count'] ?></td><td>
  <?php if(!(int)$r['movies_count']): ?><form method="POST" action="<?= BASE_URL ?>/operations/deleteGenre/<?= (int)$r['Genre_ID'] ?>" onsubmit="return confirm('Xóa thể loại chưa sử dụng?');"><?= $csrf ?><button class="ops-danger">Xóa</button></form><?php else: ?>Đang sử dụng<?php endif; ?>
  </td></tr><?php endforeach; ?>
  </tbody></table></div>
</div>
<?php require __DIR__.'/_end.php'; ?>
