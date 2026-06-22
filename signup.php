<?php
// بدء جلسة العمل في أعلى الملف لتخزين بيانات المريض فور تسجيله
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// تضمين ملف الاتصال بقاعدة البيانات
include 'db.php'; 

// دالة احتياطية لتطهير البيانات في حال لم تكن معرفة داخل db.php
if (!function_exists('sanitize_input')) {
    function sanitize_input($data) {
        return htmlspecialchars(strip_tags(trim($data)));
    }
}

$message = "";
$status = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // استقبال وتطهير المدخلات باستخدام الدالة لحماية البيانات
    $full_name = sanitize_input($_POST['full_name']);
    $phone = sanitize_input($_POST['phone']);
    $username = sanitize_input($_POST['username']);
    $gender = sanitize_input($_POST['gender']);
    $birth_date = sanitize_input($_POST['birth_date']);
    
    // تشفير كلمة المرور بـ الـ Hash
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // 1. التحقق وتصحيح اسم الحقل ليكون patient_id واسم الجدول ليكون patients بحروف صغيرة
    $check = $conn->prepare("SELECT patient_id FROM patients WHERE phone = ? OR (username IS NOT NULL AND username = ?)");
    $check->bind_param("ss", $phone, $username);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        $message = "⚠️ رقم الجوال أو اسم المستخدم مسجل مسبقاً!";
        $status = "danger";
    } else {
        // 2. إدخال البيانات في جدول patients بحروف صغيرة
        $stmt = $conn->prepare("INSERT INTO patients (full_name, phone, username, password, gender, birth_date) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $full_name, $phone, $username, $password, $gender, $birth_date);
        
        if ($stmt->execute()) {
            // حفظ معرف المريض في الجلسة وتسجيل دخوله تلقائياً فوراً
            $_SESSION['patient_id'] = $stmt->insert_id;
            $_SESSION['full_name'] = $full_name;
            
            // التوجيه المباشر والذكي إلى صفحة البروفايل الشخصي والمواعيد
            header("Location: profile.php");
            exit();
        } else {
            $message = "❌ حدث خطأ أثناء التسجيل، يرجى المحاولة مرة أخرى.";
            $status = "danger";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنشاء حساب مريض جديد - نظام العيادة الذكي</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2 family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    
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
        .signup-card { 
            background: white; 
            padding: 40px 30px; 
            border-radius: 20px; 
            box-shadow: 0 10px 25px rgba(0,0,0,0.05); 
            width: 100%;
            max-width: 500px; 
        }
        .form-control, .form-select {
            padding: 10px 12px;
            border-radius: 8px;
            border: 1px solid #ced4da;
            font-size: 14px;
        }
        .btn-register { 
            padding: 12px; 
            background: #27ae60; 
            color: white; 
            border: none; 
            border-radius: 10px; 
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-register:hover { 
            background: #219653; 
            color: white;
            transform: translateY(-2px);
        }
    </style>
</head>
<body>

<div class="signup-card">
    <h3 class="fw-bold text-dark text-center mb-2">إنشاء حساب مريض</h3>
    <p class="text-muted small text-center mb-4">قم بملء البيانات التالية لتتمكن من جدولة مواعيدك الطبية</p>
    
    <?php if($message): ?>
        <div class="alert alert-<?php echo $status; ?> py-2 small text-center" role="alert">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" action="signup.php" autocomplete="off">
        
        <div class="mb-3">
            <label class="form-label text-secondary small fw-bold">الاسم الكامل</label>
            <input type="text" name="full_name" class="form-control" placeholder="أدخل اسمك الثلاثي أو الرباعي" required>
        </div>
        
        <div class="mb-3">
            <label class="form-label text-secondary small fw-bold">رقم الجوال</label>
            <input type="text" name="phone" class="form-control" placeholder="05xxxxxxxx" required>
        </div>

        <div class="row mb-3">
            <div class="col-6">
                <label class="form-label text-secondary small fw-bold">الجنس</label>
                <select name="gender" class="form-select" required>
                    <option value="" disabled selected>اختر...</option>
                    <option value="male">ذكر</option>
                    <option value="female">أنثى</option>
                </select>
            </div>
            <div class="col-6">
                <label class="form-label text-secondary small fw-bold">تاريخ الميلاد</label>
                <input type="date" name="birth_date" class="form-control" required>
            </div>
        </div>
        
        <hr class="my-4 opacity-25">
        
        <div class="mb-3">
            <label class="form-label text-secondary small fw-bold">اسم المستخدم (لتسجيل الدخول لاحقاً)</label>
            <input type="text" name="username" class="form-control" placeholder="اختر اسم مستخدم بالإنجليزية" required autocomplete="off">
        </div>
        
        <div class="mb-4">
            <label class="form-label text-secondary small fw-bold">كلمة المرور</label>
            <input type="password" name="password" class="form-control" placeholder="••••••••" required autocomplete="off">
        </div>
        
        <button type="submit" class="btn btn-register w-100">تسجيل وبدء الحجز 📅</button>
    </form>
    
    <div class="mt-4 text-center">
        <a href="index.php" class="text-decoration-none small text-muted">← العودة للرئيسية</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>