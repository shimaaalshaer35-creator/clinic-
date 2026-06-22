<?php
// تضمين ملف الاتصال بقاعدة البيانات والجلسات
include 'db.php'; 

// حماية الصفحة: التأكد من أن المستخدم الحالي هو المدير العام فقط (role_id = 2)
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header("Location: login.php");
    exit();
}

$message = "";
$status_class = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // جلب وتطهير البيانات لمنع ثغرات الـ XSS وحقن البيانات
    $clinic_name = sanitize_input($_POST['clinic_name']);
    $location = sanitize_input($_POST['location']); 
    
    // 1. التحقق من أن اسم العيادة غير مكرر في النظام
    $check_clinic = $conn->prepare("SELECT clinic_id FROM Clinics WHERE clinic_name = ?");
    $check_clinic->bind_param("s", $clinic_name);
    $check_clinic->execute();
    $res_check = $check_clinic->get_result();

    if ($res_check->num_rows > 0) {
        $message = "⚠️ اسم العيادة مسجل بالفعل في النظام!";
        $status_class = "alert-danger";
    } else {
        // 2. استخدام الاستعلامات المُجهزة (Prepared Statements) لإدخال آمن 100%
        $stmt = $conn->prepare("INSERT INTO Clinics (clinic_name, location) VALUES (?, ?)");
        $stmt->bind_param("ss", $clinic_name, $location);
        
        if ($stmt->execute()) {
            $message = "🎉 تم إضافة العيادة/القسم بنجاح إلى النظام!";
            $status_class = "alert-success";
        } else {
            $message = "❌ حدث خطأ أثناء الحفظ، يرجى المحاولة مرة أخرى.";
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
    <title>إضافة عيادة جديدة - لوحة المدير</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    
    <style>
        body { 
            font-family: 'Cairo', sans-serif; 
            background-color: #f4f6f9; 
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .clinic-card { 
            background: white; 
            padding: 35px; 
            border-radius: 15px; 
            box-shadow: 0 8px 20px rgba(0,0,0,0.05); 
            width: 100%;
            max-width: 450px; 
        }
        .form-control {
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 14px;
        }
        .btn-save {
            padding: 12px;
            background-color: #27ae60;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.2s ease;
        }
        .btn-save:hover {
            background-color: #219653;
            color: white;
            transform: translateY(-1px);
        }
    </style>
</head>
<body>

<div class="clinic-card">
    <h3 class="fw-bold text-center text-dark mb-2">🏢 إضافة عيادة جديدة</h3>
    <p class="text-muted small text-center mb-4">قم بإدخال بيانات القسم الجديد ليتم تفعيله فوراً في نظام حجز المريض</p>
    
    <?php if($message): ?>
        <div class="alert <?php echo $status_class; ?> text-center py-2 small fw-bold" role="alert">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" action="add_clinic.php" autocomplete="off">
        <div class="mb-3">
            <label class="form-label text-secondary small fw-bold">اسم العيادة الطبية</label>
            <input type="text" name="clinic_name" class="form-control" placeholder="مثلاً: عيادة طب الأطفال" required>
        </div>
        
        <div class="mb-4">
            <label class="form-label text-secondary small fw-bold">مكان / موقع العيادة (Location)</label>
            <input type="text" name="location" class="form-control" placeholder="مثلاً: المبنى الرئيسي - الطابق الثاني" required>
        </div>
        
        <button type="submit" class="btn btn-save w-100 mb-3">حفظ العيادة وتفعيلها 🚀</button>
    </form>
    
    <div class="text-center">
        <a href="admin_dashboard.php" class="text-decoration-none small text-muted">← العودة للوحة التحكم</a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>