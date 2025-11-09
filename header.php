<?php
// header.php - استعمل include 'header.php' في بداية كل صفحة
if (session_status() == PHP_SESSION_NONE) session_start();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>المنصة القومية للخدمات</title>
  <link rel="stylesheet" href="style.css">
  <script src="script.js" defer></script>
</head>
<body>
  <header class="site-header">
    <div class="header-inner container">
      <div class="brand">المنصة القومية للخدمات</div>
      <nav class="nav">
        <a href="index.php">الرئيسية</a>
        <a href="services.php">الخدمات</a>
        <?php if(isset($_SESSION['user'])): ?>
          <a href="requests.php">طلباتي</a>
          <?php if($_SESSION['user']['role'] === 'admin'): ?>
            <a href="admin_panel.php">لوحة الإدارة</a>
          <?php endif; ?>
          <a href="logout.php">تسجيل الخروج</a>
        <?php else: ?>
          <a href="login.php">دخول</a>
          <a href="register.php">تسجيل</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>
  <main class="container">
