<?php
// 1. بدء الجلسة للوصول إلى البيانات المخزنة
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. تفريغ مصفوفة الجلسة من كافة المتغيرات (user_id, role_id)
$_SESSION = array();

// 3. حذف ملفات تعريف الارتباط (Cookies) الخاصة بالجلسة إن وجدت لزيادة الأمان
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 4. تدمير الجلسة بالكامل من السيرفر
session_destroy();

// 5. توجيه المستخدم فوراً إلى صفحة تسجيل الدخول
header("Location: login.php");
exit();
?>