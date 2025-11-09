<?php
include 'db.php';
session_start();

$success = '';
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])){
  $name = trim($_POST['name']);
  $email = trim($_POST['email']);
  $phone = trim($_POST['phone']);
  $password = $_POST['password'];

  if($name == '' || $email == '' || $password == ''){
    $error = "الرجاء ملء الحقول المطلوبة";
  } else {
    // تحقق من وجود البريد مسبقاً
    $stmt = $conn->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
    $stmt->bind_param('s',$email);
    $stmt->execute();
    $stmt->store_result();
    if($stmt->num_rows > 0){
      $error = "هذا البريد مسجل سابقاً";
    } else {
      $hash = password_hash($password, PASSWORD_DEFAULT);
      $stmt = $conn->prepare("INSERT INTO users (name,email,password,phone,role) VALUES (?,?,?,?, 'citizen')");
      $stmt->bind_param('ssss',$name,$email,$hash,$phone);
      if($stmt->execute()){
        $success = "تم التسجيل بنجاح. يمكنك تسجيل الدخول الآن.";
      } else {
        $error = "حدث خطأ أثناء التسجيل";
      }
    }
    $stmt->close();
  }
}

include 'header.php';
?>
<div class="card">
  <h2>تسجيل حساب جديد</h2>
  <?php if(!empty($error)) echo '<div class="card" style="background:#fff3f3;color:#721c24">'.$error.'</div>'; ?>
  <?php if(!empty($success)) echo '<div class="card" style="background:#e6ffef;color:#0b7b3a">'.$success.'</div>'; ?>

  <form id="registerForm" method="post" onsubmit="return validateForm('registerForm');">
    <label>الاسم الكامل *</label>
    <input type="text" name="name" required>
    <label>البريد الإلكتروني *</label>
    <input type="email" name="email" required>
    <label>كلمة المرور *</label>
    <input type="password" name="password" required>
    <label>رقم الهاتف</label>
    <input type="text" name="phone">
    <input type="submit" name="register" value="تسجيل" class="btn">
  </form>
</div>

<?php include 'footer.php'; ?>
