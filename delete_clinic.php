<?php
include 'db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// حماية الصفحة: المدير فقط من يحذف
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header("Location: login.php");
    exit();
}

$clinic_id = intval($_GET['id'] ?? 0);

if ($clinic_id > 0) {
    $stmt = $conn->prepare("DELETE FROM clinics WHERE clinic_id = ?");
    $stmt->bind_param("i", $clinic_id);
    $stmt->execute();
}

// إعادة التوجيه إلى لوحة التحكم بعد الحذف
header("Location: admin_dashboard.php");
exit();
?>