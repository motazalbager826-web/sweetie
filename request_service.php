<?php
include 'db.php';
session_start();
if(!isset($_SESSION['user'])){
  header('Location: login.php');
  exit;
}

$service_slug = $_GET['service'] ?? '';
$service = null;
if($service_slug){
  $stmt = $conn->prepare("SELECT * FROM services WHERE slug=? LIMIT 1");
  $stmt->bind_param('s',$service_slug);
  $stmt->execute();
  $res = $stmt->get_result();
  $service = $res->fetch_assoc();
  $stmt->close();
}

if(!$service){
  header('Location: services.php');
  exit;
}

// معالجة الإرسال
if($_SERVER['REQUEST_METHOD'] === 'POST'){
  // اجمع الحقول العامة من الطلب
  $data = [];
  foreach($_POST as $k => $v){
    if(in_array($k, ['submit'])) continue;
    $data[$k] = $v;
  }
  // حفظ الطلب
  $stmt = $conn->prepare("INSERT INTO requests (user_id,service_id,data,status) VALUES (?,?,?, 'new')");
  $json = json_encode($data, JSON_UNESCAPED_UNICODE);
  $stmt->bind_param('iis', $_SESSION['user']['id'], $service['id'], $json);
  if($stmt->execute()){
    $request_id = $stmt->insert_id;
    // ملفات رفعت (إن وُجدت)
    if(!empty($_FILES)){
      $uploadDir = __DIR__ . '/uploads';
      if(!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
      foreach($_FILES as $field => $file){
        if($file['error'] === UPLOAD_ERR_OK){
          $orig = basename($file['name']);
          $ext = pathinfo($orig, PATHINFO_EXTENSION);
          $newName = uniqid('f_').'.'.$ext;
          move_uploaded_file($file['tmp_name'], $uploadDir.'/'.$newName);
          $stmt2 = $conn->prepare("INSERT INTO uploads (request_id,filename,original_name,mime) VALUES (?,?,?,?)");
          $stmt2->bind_param('isss',$request_id,$newName,$orig,$file['type']);
          $stmt2->execute();
          $stmt2->close();
        }
      }
    }
    $success = "تم تقديم الطلب رقم #".$request_id;
  } else {
    $error = "حدث خطأ أثناء إرسال الطلب";
  }
  $stmt->close();
}

include 'header.php';
?>

<div class="card">
  <h2>تقديم طلب: <?php echo htmlspecialchars($service['name']); ?></h2>
  <p><?php echo htmlspecialchars($service['description']); ?></p>

  <?php if(!empty($error)) echo '<div class="card" style="background:#fff3f3;color:#721c24">'.$error.'</div>'; ?>
  <?php if(!empty($success)) echo '<div class="card" style="background:#e6ffef;color:#0b7b3a">'.$success.'</div>'; ?>

  <!-- نعرض نموذجًا ديناميكياً بناءً على الخدمة -->
  <?php
  // مثال حقول لكل خدمة (يمكن توسيعه حسب الحاجة)
  if($service['slug'] === 'passport'):
  ?>
    <form id="passportForm" method="post" enctype="multipart/form-data" onsubmit="return validateForm('passportForm') && confirmSubmit('تأكيد تقديم طلب جواز السفر؟')">
      <div class="row">
        <div class="col">
          <label>الرقم الوطني *</label><input type="text" name="nid" required>
          <label>الاسم الرباعي *</label><input type="text" name="full_name" required>
          <label>تاريخ الميلاد</label><input type="date" name="dob">
        </div>
        <div class="col">
          <label>مكان الميلاد</label><input type="text" name="pob">
          <label>النوع</label><select name="gender"><option>ذكر</option><option>أنثى</option></select>
          <label>رقم الهاتف</label><input type="text" name="phone">
        </div>
      </div>
      <label>رفع صورة شخصية (jpg/png)</label><input type="file" name="photo" accept="image/*">
      <label>رفع شهادة الميلاد (pdf/jpg)</label><input type="file" name="birth_cert" accept="image/*,application/pdf">
      <label>سبب الاستخراج</label><select name="reason"><option>جديد</option><option>بدل فاقد</option><option>بدل تالف</option></select>
      <input type="submit" name="submit" value="إرسال الطلب" class="btn">
    </form>
  <?php
  elseif($service['slug'] === 'id_card'):
  ?>
    <form id="idForm" method="post" enctype="multipart/form-data" onsubmit="return validateForm('idForm') && confirmSubmit('تأكيد تقديم طلب البطاقة؟')">
      <label>الاسم الكامل *</label><input type="text" name="name" required>
      <label>اسم الأم</label><input type="text" name="mother">
      <label>تاريخ الميلاد</label><input type="date" name="dob">
      <label>الولاية</label><input type="text" name="state">
      <label>رفع صورة شخصية</label><input type="file" name="photo" accept="image/*">
      <input type="submit" name="submit" value="إرسال الطلب" class="btn">
    </form>
  <?php
  elseif($service['slug'] === 'birth_certificate'):
  ?>
    <form id="birthForm" method="post" enctype="multipart/form-data" onsubmit="return validateForm('birthForm') && confirmSubmit('تأكيد تقديم طلب شهادة الميلاد؟')">
      <div class="row">
        <div class="col">
          <label>اسم المولود *</label><input type="text" name="child_name" required>
          <label>النوع</label><select name="child_gender"><option>ذكر</option><option>أنثى</option></select>
        </div>
        <div class="col">
          <label>تاريخ الميلاد</label><input type="date" name="child_dob">
          <label>مكان الميلاد</label><input type="text" name="child_pob">
        </div>
      </div>
      <label>اسم الأب</label><input type="text" name="father_name">
      <label>رقم هوية الأب</label><input type="text" name="father_nid">
      <label>اسم الأم</label><input type="text" name="mother_name">
      <label>رفع شهادة الزواج</label><input type="file" name="marriage_cert">
      <input type="submit" name="submit" value="إرسال الطلب" class="btn">
    </form>
  <?php
  else:
    echo '<p>نموذج هذه الخدمة غير متوفّر حالياً.</p>';
  endif;
  ?>

</div>

<?php include 'footer.php'; ?>
