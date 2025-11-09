<?php
include 'db.php';
include 'header.php';
?>
<div class="card">
  <h1>مرحبًا بك في المنصة القومية للخدمات</h1>
  <p>خدمة إلكترونية لتقديم طلبات المستندات الحكومية ومتابعتها بسهولة من المنزل.</p>
  <div style="margin-top:14px;">
    <a href="services.php" class="btn">الذهاب إلى الخدمات</a>
    <a href="register.php" class="btn btn-ghost" style="margin-left:8px">تسجيل حساب جديد</a>
  </div>
</div>

<div class="card">
  <h2>خدمات سريعة</h2>
  <div class="row">
    <?php
    // عرض الخدمات النشطة من قاعدة البيانات
    $res = $conn->query("SELECT id,slug,name,description FROM services WHERE active=1");
    while($s = $res->fetch_assoc()){
      echo '<div class="col card" style="min-width:260px">';
      echo '<h3>'.$conn->real_escape_string($s['name']).'</h3>';
      echo '<p>'.($s['description']?htmlspecialchars($s['description']):'--').'</p>';
      echo '<a class="btn" href="request_service.php?service='.$s['slug'].'">تقديم طلب</a>';
      echo '</div>';
    }
    ?>
  </div>
</div>

<?php include 'footer.php'; ?>
