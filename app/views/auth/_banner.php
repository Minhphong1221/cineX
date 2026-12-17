<?php
$slides=[];
try { $db=Database::getConnection(); if($db) $slides=$db->query("SELECT title,image FROM banners WHERE status='active' ORDER BY sort_order,id LIMIT 6")->fetchAll(); } catch(Throwable $e){}
if(!$slides) $slides=[['title'=>'Khám phá CineX','image'=>'/public/images/slides/slide-1.jpg'],['title'=>'Ưu đãi CineX','image'=>'/public/images/slides/slide-2.jpg'],['title'=>'Phim mới tại CineX','image'=>'/public/images/slides/slide-3.jpg']];
?>
<aside class="auth-banner" aria-label="Banner CineX">
  <div class="auth-banner-frame">
    <?php foreach($slides as $i=>$bn): $src=$bn['image']; $src=assetUrl($src); ?>
    <div class="auth-banner-slide <?= $i===0?'active':'' ?>"><img src="<?= htmlspecialchars($src) ?>" alt="<?= htmlspecialchars($bn['title']) ?>"></div>
    <?php endforeach; ?>
    <button type="button" class="auth-banner-arrow prev" data-prev aria-label="Banner trước">‹</button>
    <button type="button" class="auth-banner-arrow next" data-next aria-label="Banner tiếp theo">›</button>
  </div>
  <div class="auth-banner-dots"><?php foreach($slides as $i=>$bn): ?><button type="button" data-auth-slide="<?= $i ?>" class="<?= $i===0?'active':'' ?>" aria-label="Banner <?= $i+1 ?>"></button><?php endforeach; ?></div>
</aside>
