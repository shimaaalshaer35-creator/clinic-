<?php
// 1. بدء جلسة العمل (Session) في أعلى الملف لتخزين بيانات الدخول
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// تأكيد اتصال الملف بقاعدة البيانات
include 'db.php'; 

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // الحماية الصريحة للمدخلات وتأمينها
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $password = trim($_POST['password']);

    // أولاً: البحث في جدول المستخدمين (users) للأدمن، الأطباء، وموظفي الاستقبال
    $stmt = $conn->prepare("SELECT user_id, username, password, role_id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // التحقق من تطابق كلمة المرور
        if (password_verify($password, $user['password'])) {
            
            // تنظيف الجلسة القديمة لمنع تداخل الحسابات تماماً
            $_SESSION = array();
            
            // تخزين البيانات الأساسية الخاصة بالإدارة، الأطباء، والاستقبال
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username']; 
            $_SESSION['role_id'] = $user['role_id'];
            
            // 🔄 التوجيه التلقائي الصحيح بناءً على الصلاحية المعتمدة (role_id)
            if ($user['role_id'] == 2) {
                // مدير عام (أدمن)
                header("Location: admin_dashboard.php");
            } elseif ($user['role_id'] == 1) {
                // طبيب ممارس
                header("Location: doctor_dashboard.php");
            } elseif ($user['role_id'] == 3) {
                header("Location: reception_dashboard.php"); 
            } else {
                header("Location: index.php");
            }
            exit();
            
        } else {
            $message = "⚠️ كلمة المرور التي أدخلتها غير صحيحة.";
        }
    } else {
        // ثانياً: إذا لم يجد الحساب في users، يبحث في جدول المرضى (patients) ليصبح الدخول موحداً!
        $patient_stmt = $conn->prepare("SELECT patient_id, full_name, password FROM patients WHERE username = ?");
        $patient_stmt->bind_param("s", $username);
        $patient_stmt->execute();
        $patient_result = $patient_stmt->get_result();
        
        if ($patient_result->num_rows > 0) {
            $patient = $patient_result->fetch_assoc();
            
            // التحقق من كلمة مرور المريض
            if (password_verify($password, $patient['password'])) {
                
                // تنظيف الجلسة القديمة قبل تخزين بيانات المريض
                $_SESSION = array();
                
                // تخزين بيانات المريض في الجلسة
                $_SESSION['patient_id'] = $patient['patient_id'];
                $_SESSION['full_name'] = $patient['full_name'];
                
                // توجيه المريض مباشرة إلى صفحة الحجوزات الخاصة به
                header("Location: book_appointment.php");
                exit();
                
            } else {
                $message = "⚠️ كلمة المرور التي أدخلتها غير صحيحة.";
            }
        } else {
            $message = "⚠️ اسم المستخدم هذا غير مسجل لدينا في النظام.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - نظام العيادة الذكي</title>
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
        }
        .login-card { 
            background: white; 
            padding: 40px 30px; 
            border-radius: 20px; 
            box-shadow: 0 10px 25px rgba(0,0,0,0.05); 
            width: 100%;
            max-width: 400px; 
        }
        .form-control {
            padding: 12px;
            border-radius: 10px;
            border: 1px solid #ced4da;
        }
        .form-control:focus {
            box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.15);
        }
        .btn-login { 
            padding: 12px; 
            background: #1e3c72; 
            color: white; 
            border: none; 
            border-radius: 10px; 
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-login:hover { 
            background: #2a5298; 
            color: white;
            transform: translateY(-2px);
        }
        .brand-icon {
            font-size: 45px;
            color: #1e3c72;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>

<div class="login-card text-center">
    <div class="brand-icon">🏥</div>
    <h3 class="fw-bold text-dark mb-2">بوابة تسجيل الدخول</h3>
    <p class="text-muted small mb-4">الرجاء إدخال بياناتك للوصول إلى لوحة التحكم</p>
    
    <?php if($message): ?>
        <div class="alert alert-danger py-2 small" role="alert">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" action="login.php" autocomplete="off">
        <div class="mb-3 text-start">
            <label class="form-label text-secondary small fw-bold">اسم المستخدم</label>
            <input type="text" name="username" class="form-control" placeholder="أدخل اسم المستخدم" required autocomplete="off">
        </div>
        
        <div class="mb-4 text-start">
            <label class="form-label text-secondary small fw-bold">كلمة المرور</label>
            <input type="password" name="password" class="form-control" placeholder="••••••••" required autocomplete="off">
        </div>
        
        <button type="submit" class="btn btn-login w-100">دخول للنظام</button>
    </form>
    
    <div class="mt-4">
        <a href="signup.php" class="text-decoration-none small text-primary d-block mb-2">ليس لديك حساب مريض؟ سجل الآن 📅</a>
        <a href="index.php" class="text-decoration-none small text-muted">← العودة للرئيسية</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>