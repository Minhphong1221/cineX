<?php require __DIR__.'/_start.php'; ?>
<div class="ops-panel">
  <h2>Kiểm tra vé tại rạp</h2>
  <p class="ops-note">Dùng máy quét QR dạng bàn phím hoặc dán chuỗi mã QR/mã đặt vé. Tra cứu không làm thay đổi trạng thái. Với QR chung, chỉ tick các vé của khách đã có mặt; vé đã sử dụng không thể chọn lại. Xác nhận vào rạp từ 60 phút trước giờ chiếu đến khi suất kết thúc.</p>
  <form method="POST" action="<?= BASE_URL ?>/operations/checkin" class="ops-form"><?= $csrf ?>
    <label>Mã QR hoặc mã vé<input name="code" required maxlength="130" autocomplete="off" autofocus value="<?= $h($code) ?>" placeholder="QR chung hoặc QR riêng từng ghế"></label>
    <button class="btn-cinx-yellow" name="action" value="lookup">Kiểm tra</button><button type="button" id="opsScanBtn" class="btn-cinx-outline" hidden>Quét bằng camera</button>
  </form>
  <div id="opsCamera" hidden><video id="opsVideo" playsinline muted style="width:min(100%,360px);border-radius:8px"></video><button type="button" id="opsStop" class="btn-cinx-outline btn-sm">Dừng camera</button></div><p id="opsScanNote" class="ops-note" aria-live="polite"></p>
  <?php if($message!==''): ?><p class="ops-notice" role="status"><?= $h($message) ?></p><?php endif; ?>
  <?php if($rows): ?>
  <h3><?= $h($rows[0]['Title']) ?> · <?= $h($rows[0]['cinema']) ?></h3>
  <p><?= $h($rows[0]['Start_time']) ?> · <?= $h($rows[0]['Booking_code']) ?></p>
  <?php
    $eligibleTime = strtotime($rows[0]['Start_time'])-3600<=time() && strtotime($rows[0]['End_time'])>=time();
    $remaining = 0;
  ?>
  <form method="POST" action="<?= BASE_URL ?>/operations/checkin" id="checkinSelection" class="ops-action">
    <?= $csrf ?><input type="hidden" name="code" value="<?= $h($code) ?>">
    <div class="ops-scroll"><table><thead><tr><th>Chọn</th><th>Ghế</th><th>Mã vé</th><th>Trạng thái vé</th><th>Thanh toán</th></tr></thead><tbody>
    <?php foreach($rows as $r):
      $can=$eligibleTime && $r['Status']==='valid' && (bool)$r['paid'] && (int)$r['Active']===1 && $r['booking_status']==='confirmed' && $r['showtime_status']==='scheduled';
      if($can) $remaining++;
      $capacity=SeatType::capacity($r['Seat_type']);
    ?>
    <tr>
      <td><input type="checkbox" name="ticket_ids[]" value="<?= (int)$r['Ticket_ID'] ?>" aria-label="Xác nhận ghế <?= $h($r['Seat_number']) ?>" <?= $can?'checked':'disabled' ?>></td>
      <td><?= $h($r['Seat_number']) ?> · <?= $capacity ?> người</td><td><?= $h($r['Ticket_code']) ?></td><td><?= $h($statusLabel($r['Status'])) ?></td><td><?= $r['paid']?'Đã thanh toán':'Không hợp lệ' ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <?php if($remaining>0): ?>
      <p class="ops-note">Còn <?= $remaining ?> vé có thể xác nhận. Bỏ chọn những ghế chưa đến rạp.</p>
      <button name="action" value="use" id="useSelectedTickets" class="btn-cinx-yellow">Xác nhận <?= $remaining ?> vé đã chọn</button>
    <?php else: ?><p class="ops-note">Không còn vé khả dụng hoặc chưa đến thời gian check-in.</p><?php endif; ?>
  </form>
  <?php endif; ?>
</div>
<script>
(() => {
 const selection=document.getElementById('checkinSelection'), useBtn=document.getElementById('useSelectedTickets');
 if(selection && useBtn){
   const countSelected=()=>selection.querySelectorAll('input[name="ticket_ids[]"]:checked:not(:disabled)').length;
   const update=()=>{const n=countSelected();useBtn.textContent='Xác nhận '+n+' vé đã chọn';useBtn.disabled=n===0;};
   selection.addEventListener('change',update);
   selection.addEventListener('submit',e=>{if(!countSelected() || !confirm('Xác nhận '+countSelected()+' vé đã chọn vào rạp?'))e.preventDefault();});
   update();
 }
 const start=document.getElementById('opsScanBtn'), stop=document.getElementById('opsStop'), box=document.getElementById('opsCamera'), video=document.getElementById('opsVideo'), note=document.getElementById('opsScanNote');
 if(!window.BarcodeDetector||!navigator.mediaDevices?.getUserMedia){note.textContent='Camera QR không được hỗ trợ trên trình duyệt này. Hãy dùng máy quét hoặc nhập mã.';return;}
 start.hidden=false;
 let stream=null, active=false, detector;
 const close=()=>{active=false;if(stream)stream.getTracks().forEach(t=>t.stop());stream=null;video.srcObject=null;box.hidden=true;start.disabled=false;};
 async function scan(){
   if(!active)return;
   try{if(video.readyState>=2){const result=await detector.detect(video);if(result.length){document.querySelector('input[name="code"]').value=result[0].rawValue;note.textContent='Đã đọc mã, hãy nhấn Kiểm tra.';close();return;}}}catch(e){note.textContent='Không đọc được QR, hãy nhập mã.';close();return;}
   if(active)requestAnimationFrame(scan);
 }
 start.addEventListener('click',async()=>{start.disabled=true;try{detector=new BarcodeDetector({formats:['qr_code']});stream=await navigator.mediaDevices.getUserMedia({video:{facingMode:'environment'},audio:false});video.srcObject=stream;box.hidden=false;await video.play();active=true;scan();}catch(e){close();note.textContent='Không mở được camera, kiểm tra quyền truy cập hoặc nhập mã.';}});
 stop.addEventListener('click',close);window.addEventListener('pagehide',close);
})();
</script>
<?php require __DIR__.'/_end.php'; ?>
