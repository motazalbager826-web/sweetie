<?php
include 'db.php';
session_start();

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])){
  $email = trim($_POST['email']);
  $password = $_POST['password'];

  $stmt = $conn->prepare("SELECT id,name,email,password,role FROM users WHERE email=? LIMIT 1");
  $stmt->bind_param('s',$email);
  $stmt->execute();
  $res = $stmt->get_result();
  if($user = $res->fetch_assoc()){
    if(password_verify($password, $user['password'])){
      // تسجيل الجلسة
      $_SESSION['user'] = [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role']
      ];
      header('Location: index.php');
      exit;
    } else {
      
      $error = "كلمة المرور غير صحيحة";
    }
  } else {
    $error = "البريد الإلكتروني غير مسجل";
  }
  $stmt->close();
}

include 'header.php';
?>
<div class="card">
  <h2>تسجيل الدخول</h2>
  <?php if(!empty($error)) echo '<div class="card" style="background:#fff3f3;color:#721c24">'.$error.'</div>'; ?>

  <form id="loginForm" method="post" onsubmit="return validateForm('loginForm');">
    <label>البريد الإلكتروني</label>
    <input type="email" name="email" required>
    <label>كلمة المرور</label>
    <input type="password" name="password" required>
    <input type="submit" name="login" value="دخول" class="btn">
  </form>
</div>
<?php include 'footer.php'; ?>

