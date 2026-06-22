<?php
// بدء جلسة العمل وتضمين ملف الاتصال
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db.php';

$message = "";
$status_class = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // جلب البيانات وتنظيفها لحماية المدخلات
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $password = trim($_POST['password']);
    $role_id = intval($_POST['role_id']);

    // 1. التحقق من أن اسم المستخدم غير مكرر في النظام
    $check_stmt = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
    $check_stmt->bind_param("s", $username);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows > 0) {
        $message = "⚠️ اسم المستخدم هذا مسجل بالفعل! اختر اسماً آخر.";
        $status_class = "alert-danger";
    } else {
        -- 2. تشفير كلمة المرور بشكل آمن ليتوافق مع دالة password_verify في تسجيل الدخول
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // 3. إدخال المستخدم الجديد في قاعدة البيانات
        $stmt = $conn->prepare("INSERT INTO users (username, password, role_id) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $username, $hashed_password, $role_id);

        if ($stmt->execute()) {
            $message = "🎉 تم إنشاء المستخدم بنجاح وجاهز لتسجيل الدخول!";
            $status_class = "alert-success";
        } else {
            $message = "❌ حدث خطأ أثناء إضافة المستخدم في النظام.";
            $status_class = "alert-danger";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنشاء مستخدم جديد - إدارة العيادة</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    
    <style>
        body { 
            font-family: 'Cairo', sans-serif; 
            background: linear-gradient(135deg, #f5f7fa, #e4e8f0); 
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 0;
        }
        .create-card { 
            background: white; 
            padding: 40px 30px; 
            border-radius: 20px; 
            box-shadow: 0 10px 25px rgba(0,0,0,0.05); 
            width: 100%;
            max-width: 450px; 
        }
        .form-control, .form-select {
            padding: 12px;
            border-radius: 10px;
            border: 1px solid #ced4da;
        }
        .btn-create { 
            padding: 12px; 
            background: #16a085; 
            color: white; 
            border: none; 
            border-radius: 10px; 
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-create:hover { 
            background: #117a65; 
            color: white;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>

<div class="create-card">
    <div class="text-center mb-4">
        <div style="font-size: 45px;">👤</div>
        <h3 class="fw-bold text-dark mb-2">إضافة مستخدم جديد</h3>
        <p class="text-muted small">يمكنك إنشاء حسابات للأدمن، الأطباء، أو موظفي الاستقبال</p>
    </div>
    
    <?php if($message): ?>
        <div class="alert <?php echo $status_class; ?> text-center py-2 small fw-bold" role="alert">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" action="create_user.php" autocomplete="off">
        <div class="mb-3">
            <label class="form-label text-secondary small fw-bold">اسم المستخدم (Username)</label>
            <input type="text" name="username" class="form-control" placeholder="مثال: ola_saad" required autocomplete="off">
        </div>
        
        <div class="mb-3">
            <label class="form-label text-secondary small fw-bold">كلمة المرور (Password)</label>
            <input type="password" name="password" class="form-control" placeholder="أدخل كلمة مرور قوية" required autocomplete="off">
        </div>
        
        <div class="mb-4">
            <label class="form-label text-secondary small fw-bold">الصلاحية ودور المستخدم</label>
            <select name="role_id" class="form-select" required>
                <option value="" disabled selected>اختر الصلاحية...</option>
                <option value="2">مدير عام (أدمن)</option>
                <option value="1">طبيب (Doctor)</option>
                <option value="0">موظف استقبال (Receptionist)</option>
            </select>
        </div>
        
        <button type="submit" class="btn btn-create w-100 shadow-sm">حفظ وإنشاء الحساب 🚀</button>
    </form>
    
    <div class="text-center mt-4">
        <a href="login.php" class="text-decoration-none small text-primary fw-bold">← الانتقال لصفحة تسجيل الدخول</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>