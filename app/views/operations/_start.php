<?php
  $h=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
  $money=static fn($v)=>number_format((float)$v,0,',','.').'đ';
  $csrf='<input type="hidden" name="csrf_token" value="'.$h($csrfToken).'">';
  $statusLabel=static fn($v)=>['confirmed'=>'Đã xác nhận','pending'=>'Chờ xử lý','cancelled'=>'Đã hủy','paid'=>'Đã thanh toán','refunded'=>'Hoàn tiền mô phỏng','valid'=>'Chưa sử dụng','used'=>'Đã sử dụng','void'=>'Vô hiệu','scheduled'=>'Đang mở lịch','active'=>'Hoạt động','locked'=>'Đã khóa','customer'=>'Khách hàng','staff'=>'Nhân viên'][$v]??$v;
  require ROOT_PATH.'/app/views/layouts/admin_header.php';
?>
<section class="ops-page">
