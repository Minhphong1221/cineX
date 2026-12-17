<?php require __DIR__.'/_start.php'; ?>
<div class="ops-panel">
  <h2>Vai trò và phân công rạp</h2><p class="ops-note">Đăng ký tài khoản trước, sau đó Admin chuyển thành nhân viên và chọn rạp. Nhân viên chỉ xem đơn và kiểm tra vé tại rạp được phân công, không có quyền quản lý hệ thống.</p>
  <div class="ops-scroll"><table><thead><tr><th>Tài khoản</th><th>Trạng thái</th><th>Vai trò và rạp</th></tr></thead><tbody>
  <?php foreach($rows as $r): ?><tr><td><?= $h($r['Full_name']) ?><small><?= $h($r['Email']) ?></small></td><td><?= $h($statusLabel($r['Status'])) ?></td><td>
  <form method="POST" action="<?= BASE_URL ?>/operations/saveStaff/<?= (int)$r['User_ID'] ?>" class="ops-form"><?= $csrf ?>
    <label>Vai trò<select name="role"><option value="customer" <?= $r['role']==='customer'?'selected':'' ?>>Khách hàng</option><option value="staff" <?= $r['role']==='staff'?'selected':'' ?>>Nhân viên</option></select></label>
    <label>Rạp (giữ Ctrl để chọn nhiều)<select name="cinemas[]" multiple size="3"><?php foreach($cinemas as $c): ?><option value="<?= (int)$c['Cinema_ID'] ?>" <?= in_array((int)$c['Cinema_ID'],$assignments[(int)$r['User_ID']]??[],true)?'selected':'' ?>><?= $h($c['Name']) ?></option><?php endforeach; ?></select></label>
    <button class="btn-cinx-yellow btn-sm">Lưu phân quyền</button>
  </form></td></tr><?php endforeach; ?>
  </tbody></table></div>
</div>
<?php require __DIR__.'/_end.php'; ?>
