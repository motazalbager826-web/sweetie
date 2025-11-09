<?php
include 'db.php';
include 'header.php';
?>
<div class="card">
  <h2>جميع الخدمات</h2>
  <p>اختر الخدمة ثم اضغط على زر "تقديم طلب".</p>
  <?php
  $res = $conn->query("SELECT * FROM services ORDER BY created_at DESC");
  while($s = $res->fetch_assoc()){
    echo '<div class="card" style="margin-bottom:10px">';
    echo '<h3>'.htmlspecialchars($s['name']).'</h3>';
    echo '<p>'.htmlspecialchars($s['description']).'</p>';
    echo '<a class="btn" href="request_service.php?service='.$s['slug'].'">تقديم طلب</a>';
    echo '</div>';
  }
  ?>
</div>
<?php include 'footer.php'; ?>
