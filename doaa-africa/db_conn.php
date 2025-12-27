<?php
// بيانات الاتصال بقاعدة البيانات في XAMPP
$servername = "localhost"; // السيرفر المحلي
$username   = "root";      // اسم المستخدم الافتراضي في XAMPP
$password   = "";          // كلمة المرور الافتراضية (فارغة في XAMPP)
$dbname     = "africa_university_student_data"; // 👈 غيّرها لاسم قاعدة البيانات عندك في phpMyAdmin

// إنشاء الاتصال
$conn = new mysqli($servername, $username, $password, $dbname);

// فحص الاتصال
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// تفعيل الترميز UTF-8 للغة العربية
$conn->set_charset("utf8");
?>
