<?php
include 'db.php';
session_start();
if(!isset($_SESSION['user'])){
  header('Location: login.php'); exit;
}

include 'header.php';
?>
<div class="card">
  <h2>طلباتي</h2>
  <?php
  $uid = $_SESSION['user']['id'];
  $stmt = $conn->prepare("SELECT r.*, s.name AS service_name FROM requests r LEFT JOIN services s ON r.service_id=s.id WHERE r.user_id=? ORDER BY r.created_at DESC");
  $stmt->bind_param('i',$uid);
  $stmt->execute();
  $res = $stmt->get_result();
  if($res->num_rows === 0){
    echo '<p>لم تقم بتقديم أي طلبات حتى الآن.</p>';
  } else {
    echo '<table class="table"><thead><tr><th>الرقم</th><th>الخدمة</th><th>الحالة</th><th>تاريخ</th><th>عرض</th></tr></thead><tbody>';
    while($r = $res->fetch_assoc()){
      echo '<tr>';
      echo '<td>#'.$r['id'].'</td>';
      echo '<td>'.htmlspecialchars($r['service_name']).'</td>';
      echo '<td>'.htmlspecialchars($r['status']).'</td>';
      echo '<td>'.$r['created_at'].'</td>';
      echo '<td><a class="btn btn-ghost" href="request_view.php?id='.$r['id'].'">عرض</a></td>';
      echo '</tr>';
    }
    echo '</tbody></table>';
  }
  $stmt->close();
  ?>
</div>
<?php include 'footer.php'; ?>
