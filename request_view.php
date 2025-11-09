<?php
include 'db.php';
session_start();
if(!isset($_SESSION['user'])){ header('Location: login.php'); exit; }

$id = intval($_GET['id']);
$stmt = $conn->prepare("SELECT r.*, s.name AS service_name, u.name AS user_name FROM requests r LEFT JOIN services s ON r.service_id=s.id LEFT JOIN users u ON r.user_id=u.id WHERE r.id=? LIMIT 1");
$stmt->bind_param('i',$id);
$stmt->execute();
$res = $stmt->get_result();
$request = $res->fetch_assoc();
$stmt->close();

if(!$request){ header('Location: requests.php'); exit; }
if($request['user_id'] !== $_SESSION['user']['id'] && $_SESSION['user']['role'] !== 'admin'){
  die('غير مصرح بعرض هذا الطلب.');
}

include 'header.php';
?>
<div class="card">
  <h2>عرض الطلب #<?php echo $request['id']; ?></h2>
  <p><strong>الخدمة:</strong> <?php echo htmlspecialchars($request['service_name']); ?></p>
  <p><strong>الحالة:</strong> <?php echo htmlspecialchars($request['status']); ?></p>
  <p><strong>تاريخ التقديم:</strong> <?php echo $request['created_at']; ?></p>
  <h3>البيانات المرسلة</h3>
  <pre><?php echo json_encode(json_decode($request['data']), JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE); ?></pre>
  <?php
  // ملفات الرفع
  $stmt = $conn->prepare("SELECT * FROM uploads WHERE request_id=?");
  $stmt->bind_param('i',$id);
  $stmt->execute();
  $ur = $stmt->get_result();
  if($ur->num_rows){
    echo '<h3>الملفات المرفوعة</h3><ul>';
    while($f = $ur->fetch_assoc()){
      echo '<li><a href="uploads/'.$f['filename'].'" target="_blank">'.htmlspecialchars($f['original_name']).'</a></li>';
    }
    echo '</ul>';
  }
  $stmt->close();
  ?>
</div>
<?php include 'footer.php'; ?>
