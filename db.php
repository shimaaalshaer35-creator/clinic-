<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// تعديل اسم قاعدة البيانات إلى clinic_db
$host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "care_clinic_db"; 

$conn = new mysqli($host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

// ضبط ترميز الاتصال ليدعم اللغة العربية بشكل كامل وبدون مشاكل
$conn->set_charset("utf8mb4");

// دالة حماية المدخلات لمنع ثغرات الـ SQL Injection والـ XSS
function sanitize_input($data) {
    global $conn;
    return mysqli_real_escape_string($conn, trim(htmlspecialchars($data)));
}
?>