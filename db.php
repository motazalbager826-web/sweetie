<?php
// db.php - إعداد الاتصال بقاعدة البيانات
$DB_HOST = 'localhost';
$DB_NAME = 'gov_platform';
$DB_USER = 'root';
$DB_PASS = ''; // إن كان لديك كلمة سر لـ MySQL ضعها هنا

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");
?>
