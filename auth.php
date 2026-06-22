<?php
// تأمين بدء الجلسة إذا لم تكن قد بدأت بالفعل في ملف آخر
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * دالة ذكية لحماية الصفحات بناءً على هوية المستخدم ونوع صلاحيته (role_id)
 * * @param int|array $required_roles رقم الصلاحية المطلوبة أو مصفوفة من الصلاحيات المسموح لها بدخول الصفحة
 */
function check_access($required_roles = null) {
    // 1. إذا لم يكن المستخدم مسجلاً لدخوله أصلاً، يتم توجيهه لصفحة تسجيل الدخول فوراً
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }

    // 2. إذا كانت الصفحة تتطلب صلاحية معينة (مثل لوحة الأدمن أو الطبيب أو الاستقبال)
    if ($required_roles !== null) {
        $user_role = $_SESSION['role_id'];

        // تحويل الصلاحية المطلوبة إلى مصفوفة إذا تم تمرير رقم واحد تسهيلاً للتعامل
        $allowed_roles = is_array($required_roles) ? $required_roles : [$required_roles];

        // إذا كانت صلاحية المستخدم الحالية غير موجودة ضمن الصلاحيات المسموح لها، يتم حظره وتوجيهه لصفحة تسجيل الدخول
        if (!in_array($user_role, $allowed_roles)) {
            header("Location: login.php?error=unauthorized");
            exit();
        }
    }
}
?>