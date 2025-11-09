<?php
// admin_panel.php
// لوحة إدارة متقدمة - تصميم حكومي رسمي
// يعتمد على db.php و header.php و footer.php

include 'db.php';
session_start();

// تأكد أن المستخدم مسجل وله دور أدمن
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$msg = '';
$error = '';

// ==== معالجة POST لأوامر الإدارة ====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1) تحديث حالة طلب
    if (isset($_POST['update_status'], $_POST['request_id'], $_POST['status'])) {
        $rid = intval($_POST['request_id']);
        $status = $_POST['status'];
        $admin_note = trim($_POST['admin_note'] ?? '');

        $stmt = $conn->prepare("UPDATE requests SET status = ?, admin_note = ? WHERE id = ?");
        $stmt->bind_param('ssi', $status, $admin_note, $rid);
        if ($stmt->execute()) {
            $msg = "تم تحديث حالة الطلب #{$rid} إلى \"{$status}\"";
        } else {
            $error = "فشل تحديث حالة الطلب.";
        }
        $stmt->close();
    }

    // 2) حذف طلب
    if (isset($_POST['delete_request'], $_POST['request_id'])) {
        $rid = intval($_POST['request_id']);
        $stmt = $conn->prepare("DELETE FROM requests WHERE id = ?");
        $stmt->bind_param('i', $rid);
        if ($stmt->execute()) {
            $msg = "تم حذف الطلب #{$rid}";
        } else {
            $error = "فشل حذف الطلب.";
        }
        $stmt->close();
    }

    // 3) إضافة خدمة جديدة
    if (isset($_POST['add_service'], $_POST['name'], $_POST['slug'])) {
        $name = trim($_POST['name']);
        $slug = trim($_POST['slug']);
        $description = trim($_POST['description'] ?? '');
        if ($name === '' || $slug === '') {
            $error = "اسم الخدمة و (slug) مطلوبان.";
        } else {
            $stmt = $conn->prepare("INSERT INTO services (slug,name,description) VALUES (?,?,?)");
            $stmt->bind_param('sss', $slug, $name, $description);
            if ($stmt->execute()) {
                $msg = "تم إضافة الخدمة: " . htmlspecialchars($name);
            } else {
                $error = "فشل إضافة الخدمة. قد يكون الـ slug مستخدماً مسبقاً.";
            }
            $stmt->close();
        }
    }

    // 4) حذف خدمة
    if (isset($_POST['delete_service'], $_POST['service_id'])) {
        $sid = intval($_POST['service_id']);
        $stmt = $conn->prepare("DELETE FROM services WHERE id = ?");
        $stmt->bind_param('i', $sid);
        if ($stmt->execute()) {
            $msg = "تم حذف الخدمة #{$sid}";
        } else {
            $error = "فشل حذف الخدمة.";
        }
        $stmt->close();
    }

    // 5) إدارة المستخدمين: ترقية/خفض/حذف
    if (isset($_POST['user_action'], $_POST['user_id'])) {
        $uid = intval($_POST['user_id']);
        $action = $_POST['user_action'];
        if ($action === 'make_admin') {
            $stmt = $conn->prepare("UPDATE users SET role='admin' WHERE id=?");
            $stmt->bind_param('i', $uid);
            $stmt->execute(); $stmt->close();
            $msg = "تم ترقية المستخدم إلى مشرف.";
        } elseif ($action === 'make_citizen') {
            $stmt = $conn->prepare("UPDATE users SET role='citizen' WHERE id=?");
            $stmt->bind_param('i', $uid);
            $stmt->execute(); $stmt->close();
            $msg = "تم تغيير دور المستخدم.";
        } elseif ($action === 'delete_user') {
            // لا تسمح بحذف نفسك
            if ($uid === $_SESSION['user']['id']) {
                $error = "لا يمكنك حذف حسابك أثناء تسجيل الدخول.";
            } else {
                $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
                $stmt->bind_param('i', $uid);
                $stmt->execute(); $stmt->close();
                $msg = "تم حذف المستخدم.";
            }
        }
    }
}

// ==== إحصائيات بسيطة ====
$totalUsers = $conn->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'];
$totalRequests = $conn->query("SELECT COUNT(*) AS c FROM requests")->fetch_assoc()['c'];
$pending = $conn->query("SELECT COUNT(*) AS c FROM requests WHERE status='new'")->fetch_assoc()['c'];
$inProgress = $conn->query("SELECT COUNT(*) AS c FROM requests WHERE status='in_progress'")->fetch_assoc()['c'];
$completed = $conn->query("SELECT COUNT(*) AS c FROM requests WHERE status='completed'")->fetch_assoc()['c'];

include 'header.php';
?>

<div class="card">
  <h2>لوحة الإدارة</h2>

  <?php if(!empty($msg)): ?>
    <div class="card" style="background:#e6ffef;color:#0b7b3a"><?php echo htmlspecialchars($msg); ?></div>
  <?php endif; ?>

  <?php if(!empty($error)): ?>
    <div class="card" style="background:#fff3f3;color:#721c24"><?php echo htmlspecialchars($error); ?></div>
  <?php endif; ?>

  <!-- إحصائيات -->
  <div class="row">
    <div class="col card">
      <h3>إحصائيات سريعة</h3>
      <p>المستخدمون: <strong><?php echo $totalUsers; ?></strong></p>
      <p>إجمالي الطلبات: <strong><?php echo $totalRequests; ?></strong></p>
      <p>طلبات جديدة: <strong><?php echo $pending; ?></strong></p>
      <p>قيد التنفيذ: <strong><?php echo $inProgress; ?></strong></p>
      <p>مكتملة: <strong><?php echo $completed; ?></strong></p>
    </div>

    <div class="col card">
      <h3>إضافة خدمة جديدة</h3>
      <form id="addServiceForm" method="post" onsubmit="return validateForm('addServiceForm')">
        <label>اسم الخدمة *</label>
        <input type="text" name="name" required>
        <label>slug (فريد، مثال: passport) *</label>
        <input type="text" name="slug" required>
        <label>وصف</label>
        <textarea name="description"></textarea>
        <input type="submit" name="add_service" value="إضافة" class="btn">
      </form>
    </div>
  </div>
</div>

<!-- قائمة الخدمات -->
<div class="card">
  <h3>قائمة الخدمات</h3>
  <?php
    $sr = $conn->query("SELECT * FROM services ORDER BY id DESC");
    if ($sr->num_rows === 0) {
        echo '<p>لا توجد خدمات حالياً.</p>';
    } else {
        echo '<table class="table"><thead><tr><th>#</th><th>الاسم</th><th>slug</th><th>نشط</th><th>إجراءات</th></tr></thead><tbody>';
        while ($s = $sr->fetch_assoc()) {
            ?>
            <tr>
              <td><?php echo $s['id']; ?></td>
              <td><?php echo htmlspecialchars($s['name']); ?></td>
              <td><?php echo htmlspecialchars($s['slug']); ?></td>
              <td><?php echo $s['active'] ? 'نعم' : 'لا'; ?></td>
              <td>
                <form method="post" style="display:inline-block;margin-left:6px">
                  <input type="hidden" name="service_id" value="<?php echo $s['id']; ?>">
                  <input type="submit" name="delete_service" value="حذف" class="btn btn-ghost" onclick="return confirmSubmit('هل أنت متأكد من حذف هذه الخدمة؟')">
                </form>
              </td>
            </tr>
            <?php
        }
        echo '</tbody></table>';
    }
  ?>
</div>

<!-- إدارة الطلبات -->
<div class="card">
  <h3>إدارة الطلبات</h3>
  <?php
    $rq = $conn->query("SELECT r.*, s.name AS service_name, u.name AS user_name FROM requests r LEFT JOIN services s ON r.service_id=s.id LEFT JOIN users u ON r.user_id=u.id ORDER BY r.created_at DESC LIMIT 200");
    if ($rq->num_rows === 0) {
        echo '<p>لا توجد طلبات.</p>';
    } else {
        echo '<table class="table"><thead><tr><th>#</th><th>المستخدم</th><th>الخدمة</th><th>الحالة</th><th>تاريخ</th><th>إجراءات</th></tr></thead><tbody>';
        while ($r = $rq->fetch_assoc()) {
            ?>
            <tr>
              <td><?php echo $r['id']; ?></td>
              <td><?php echo htmlspecialchars($r['user_name']); ?></td>
              <td><?php echo htmlspecialchars($r['service_name']); ?></td>
              <td><?php echo htmlspecialchars($r['status']); ?></td>
              <td><?php echo $r['created_at']; ?></td>
              <td>
                <a class="btn btn-ghost" href="request_view.php?id=<?php echo $r['id']; ?>">عرض</a>

                <!-- form لتحديث الحالة -->
                <form method="post" style="display:inline-block;margin-left:6px">
                  <input type="hidden" name="request_id" value="<?php echo $r['id']; ?>">
                  <select name="status">
                    <option value="new" <?php echo $r['status']=='new' ? 'selected':''; ?>>جديد</option>
                    <option value="in_progress" <?php echo $r['status']=='in_progress' ? 'selected':''; ?>>قيد التنفيذ</option>
                    <option value="completed" <?php echo $r['status']=='completed' ? 'selected':''; ?>>مكتمل</option>
                    <option value="rejected" <?php echo $r['status']=='rejected' ? 'selected':''; ?>>مرفوض</option>
                  </select>
                  <input type="text" name="admin_note" placeholder="ملاحظة (اختياري)" style="margin-top:6px">
                  <input type="submit" name="update_status" value="تحديث" class="btn" onclick="return confirmSubmit('تأكيد تغيير الحالة؟')">
                </form>

                <!-- حذف -->
                <form method="post" style="display:inline-block;margin-left:6px">
                  <input type="hidden" name="request_id" value="<?php echo $r['id']; ?>">
                  <input type="submit" name="delete_request" value="حذف" class="btn btn-ghost" onclick="return confirmSubmit('تأكيد حذف الطلب؟')">
                </form>
              </td>
            </tr>
            <?php
        }
        echo '</tbody></table>';
    }
  ?>
</div>

<!-- إدارة المستخدمين -->
<div class="card">
  <h3>إدارة المستخدمين</h3>
  <?php
    $ur = $conn->query("SELECT id,name,email,role,created_at FROM users ORDER BY id DESC");
    if ($ur->num_rows === 0) {
        echo '<p>لا توجد مستخدمين.</p>';
    } else {
        echo '<table class="table"><thead><tr><th>#</th><th>الاسم</th><th>البريد</th><th>الدور</th><th>تاريخ</th><th>إجراءات</th></tr></thead><tbody>';
        while ($u = $ur->fetch_assoc()) {
            ?>
            <tr>
              <td><?php echo $u['id']; ?></td>
              <td><?php echo htmlspecialchars($u['name']); ?></td>
              <td><?php echo htmlspecialchars($u['email']); ?></td>
              <td><?php echo $u['role']; ?></td>
              <td><?php echo $u['created_at']; ?></td>
              <td>
                <form method="post" style="display:inline-block;margin-left:6px">
                  <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                  <input type="hidden" name="user_action" value="<?php echo $u['role']==='admin' ? 'make_citizen' : 'make_admin'; ?>">
                  <input type="submit" name="user_action_btn" value="<?php echo $u['role']==='admin' ? 'إلغاء المشرف' : 'ترقية لمشرف'; ?>" class="btn" onclick="return confirmSubmit('تأكيد تغيير دور المستخدم؟')">
                </form>

                <?php if ($u['id'] != $_SESSION['user']['id']): ?>
                <form method="post" style="display:inline-block;margin-left:6px">
                  <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                  <input type="hidden" name="user_action" value="delete_user">
                  <input type="submit" name="user_action_btn2" value="حذف" class="btn btn-ghost" onclick="return confirmSubmit('تأكيد حذف المستخدم؟')">
                </form>
                <?php endif; ?>
              </td>
            </tr>
            <?php
        }
        echo '</tbody></table>';
    }
  ?>
</div>

<?php include 'footer.php'; ?>
