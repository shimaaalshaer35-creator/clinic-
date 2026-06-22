<?php
include 'db.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// حماية الصفحة: المدير العام فقط
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header("Location: login.php");
    exit();
}

$user_id = intval($_GET['id'] ?? 0);

// حماية أمنية صارمة: منع المدير من قفل النظام على نفسه بحذف حسابه الفعال حالياً
if ($user_id === $_SESSION['user_id']) {
    die("<script>alert('خطأ أمني: لا يمكنك حذف حسابك الشخصي النشط حالياً!'); window.location.href='admin_dashboard.php';</script>");
}

if ($user_id > 0) {
    // 1. حذف السجل التابع من جدول الأطباء أولاً (لتجنب تضارب العلاقات في قاعدة البيانات)
    $stmt1 = $conn->prepare("DELETE FROM doctors WHERE user_id = ?");
    $stmt1->bind_param("i", $user_id);
    $stmt1->execute();

    // 2. حذف الحساب الأساسي من جدول المستخدمين
    $stmt2 = $conn->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt2->bind_param("i", $user_id);
    $stmt2->execute();
}

// العودة إلى اللوحة الرئيسية بعد إتمام العملية
header("Location: admin_dashboard.php");
exit();
?>