<?php
// بدء الجلسة وتضمين قاعدة البيانات
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include 'db.php';

// 🔥 [ميزة AJAX] إذا كان الطلب القادم هو لجلب أطباء عيادة معينة
if (isset($_GET['get_doctors_by_clinic'])) {
    $clinic_id = intval($_GET['get_doctors_by_clinic']);
    $doc_stmt = $conn->prepare("SELECT doctor_id, full_name FROM Doctors WHERE clinic_id = ?");
    $doc_stmt->bind_param("i", $clinic_id);
    $doc_stmt->execute();
    $res = $doc_stmt->get_result();
    
    $doctors = [];
    while ($row = $res->fetch_assoc()) {
        $doctors[] = $row;
    }
    // إرجاع النتيجة بصيغة JSON ليفهمها كود الـ JavaScript
    echo json_encode($doctors);
    exit(); 
}

$message = "";
$status_class = "";

// معالجة الحجز عند الضغط على الزر وإرسال النموذج
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // جلب البيانات من النموذج مع حمايتها
    $full_name = htmlspecialchars(strip_tags($_POST['full_name']));
    $phone = trim($_POST['phone']);
    $clinic_id = intval($_POST['clinic_id']);
    $doctor_id = isset($_POST['doctor_id']) ? intval($_POST['doctor_id']) : 0;
    
    // قيم افتراضية للحجز السريع
    $booking_date = date('Y-m-d');
    $booking_time = date('H:i:s');
    $status = 'pending'; 
    
    $image_path = null; 

    // 🛑 1. التحقق البرمجي الصارم من رقم الجوال (PHP Backend Validation)
    if (!preg_match('/^(059|056)[0-9]{7}$/', $phone)) {
        $message = "❌ خطأ في رقم الجوال! يجب أن يتكون من 10 خانات تماماً ويبدأ بـ 059 أو 056 فقط.";
        $status_class = "alert-danger";
    } 
    // 🛑 2. التحقق من اختيار الطبيب
    unset($allowed_extensions); // حماية المتغيرات
    if (empty($message) && $doctor_id == 0) {
        $message = "⚠️ الرجاء اختيار الطبيب المعالج المتاح للعيادة.";
        $status_class = "alert-warning";
    }

    // 📁 [معالجة رفع الصورة الطبية بأمان]
    if (empty($message) && isset($_FILES['medical_image']) && $_FILES['medical_image']['error'] == 0) {
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'pdf'];
        $file_name = $_FILES['medical_image']['name'];
        $file_size = $_FILES['medical_image']['size'];
        $file_tmp  = $_FILES['medical_image']['tmp_name'];
        
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        if (!in_array($file_ext, $allowed_extensions)) {
            $message = "❌ صيغة الملف غير مدعومة! مسموح فقط بصور (PNG, JPG) أو ملفات PDF.";
            $status_class = "alert-danger";
        }
        elseif ($file_size > 5 * 1024 * 1024) {
            $message = "❌ حجم الملف كبير جداً! الحد الأقصى هو 5 ميجابايت.";
            $status_class = "alert-danger";
        }
        else {
            if (!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }
            $new_file_name = "med_" . uniqid() . "." . $file_ext;
            $destination = "uploads/" . $new_file_name;

            if (move_uploaded_file($file_tmp, $destination)) {
                $image_path = $destination;
            } else {
                $message = "❌ فشل رفع الملف إلى الخادم.";
                $status_class = "alert-danger";
            }
        }
    }

    // إكمال عملية الحجز إذا نجحت كل الفحوصات
    if (empty($message)) {
        // التحقق من وجود المريض أو إنشائه
        $check_patient = $conn->prepare("SELECT patient_id FROM Patients WHERE phone = ?");
        $check_patient->bind_param("s", $phone);
        $check_patient->execute();
        $res_patient = $check_patient->get_result();

        if ($res_patient->num_rows > 0) {
            $patient_id = $res_patient->fetch_assoc()['patient_id'];
        } else {
            $insert_patient = $conn->prepare("INSERT INTO Patients (full_name, phone) VALUES (?, ?)");
            $insert_patient->bind_param("ss", $full_name, $phone);
            $insert_patient->execute();
            $patient_id = $conn->insert_id;
        }

        // إدخال الحجز بالاعتماد على الطبيب الذي تم اختياره ديناميكياً
        $stmt = $conn->prepare("INSERT INTO Bookings (patient_id, clinic_id, doctor_id, booking_date, booking_time, status, medical_image) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iiissss", $patient_id, $clinic_id, $doctor_id, $booking_date, $booking_time, $status, $image_path);
        
        if ($stmt->execute()) {
            $message = "🎉 تم إرسال طلب الحجز بنجاح مع اختيار الطبيب المعالج! يرجى مراجعة الاستقبال.";
            $status_class = "alert-success";
        } else {
            $message = "❌ حدث خطأ أثناء تسجيل الحجز في النظام.";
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
    <title>حجز موعد جديد - نظام العيادة الذكي</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Cairo', sans-serif; background: #eef2f5; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px 0; }
        .booking-card { background: white; padding: 30px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.04); width: 100%; max-width: 500px; }
        .form-control, .form-select { padding: 12px; border-radius: 10px; border: 1px solid #ced4da; font-size: 14px; }
        .btn-submit { padding: 12px; background-color: #16a085; color: white; border: none; border-radius: 10px; font-weight: 700; font-size: 16px; transition: all 0.2s ease; }
        .btn-submit:hover { background-color: #117a65; color: white; }
    </style>
</head>
<body>

<div class="booking-card">
    <div class="text-center mb-4">
        <h3 class="fw-bold text-dark mb-1">📅 حجز موعد طبي متطور</h3>
        <p class="text-muted small">الرجاء إدخال بياناتك بدقة لتنظيم السجلات</p>
    </div>
    
    <?php if($message): ?>
        <div class="alert <?php echo $status_class; ?> text-center py-2 small fw-bold" role="alert">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>
    
    <form method="POST" action="" id="appointmentForm" enctype="multipart/form-data">
        <div class="p-3 bg-light rounded-3 mb-3 border">
            <label class="form-label text-secondary small fw-bold">الاسم الكامل</label>
            <input type="text" name="full_name" class="form-control mb-3" placeholder="أدخل اسم المريض بالكامل" required>
            
            <label class="form-label text-secondary small fw-bold">رقم الجوال</label>
            <input type="text" name="phone" id="patient_phone" class="form-control" placeholder="مثال: 059xxxxxxx أو 056xxxxxxx" required>
            <div id="phone_error_js" class="text-danger small fw-bold mt-1" style="display:none;"></div>
        </div>
        
        <div class="mb-3">
            <label class="form-label text-secondary small fw-bold">العيادة الطبية</label>
            <select name="clinic_id" id="clinic_select" class="form-select" required>
                <option value="" disabled selected>اختر العيادة...</option>
                <?php
                $clinics = $conn->query("SELECT * FROM Clinics");
                while($row = $clinics->fetch_assoc()) {
                    echo "<option value='".$row['clinic_id']."'>".$row['clinic_name']."</option>";
                }
                ?>
            </select>
        </div>

        <div class="mb-3" id="doctor_wrapper" style="display: none;">
            <label class="form-label text-secondary small fw-bold">👨‍⚕️ الطبيب المعالج المتاح</label>
            <select name="doctor_id" id="doctor_select" class="form-select" required>
                <option value="" disabled selected>جاري تحميل الأطباء...</option>
            </select>
        </div>

        <div class="mb-4">
            <label class="form-label text-secondary small fw-bold">📁 الملف الطبي أو الأشعة (اختياري)</label>
            <input type="file" name="medical_image" class="form-control" accept=".png, .jpg, .jpeg, .pdf">
        </div>
        
        <button type="submit" class="btn btn-submit w-100 shadow-sm">تأكيد إرسال طلب الحجز 🚀</button>
    </form>
    
    <div class="text-center mt-3">
        <a href="reception_dashboard.php" class="text-decoration-none small text-muted">← العودة للوحة التحكم</a>
    </div>
</div>

<script>
// 1. ميزة الجلب التلقائي للأطباء عند اختيار العيادة
document.getElementById('clinic_select').addEventListener('change', function() {
    var clinicId = this.value;
    var doctorWrapper = document.getElementById('doctor_wrapper');
    var doctorSelect = document.getElementById('doctor_select');
    
    if (clinicId) {
        // إرسال طلب خلفي سريع لنفس الصفحة لجلب الأطباء بـ JSON
        fetch('?get_doctors_by_clinic=' + clinicId)
            .then(response => response.json())
            .then(data => {
                doctorSelect.innerHTML = '<option value="" disabled selected>اختر الطبيب المناسب...</option>';
                
                if(data.length > 0) {
                    data.forEach(doctor => {
                        var option = document.createElement('option');
                        option.value = doctor.doctor_id;
                        option.textContent = "د. " + doctor.full_name;
                        doctorSelect.appendChild(option);
                    });
                    doctorWrapper.style.display = 'block';
                } else {
                    doctorSelect.innerHTML = '<option value="" disabled>⚠️ لا يوجد أطباء في هذه العيادة حالياً</option>';
                    doctorWrapper.style.display = 'block';
                }
            });
    } else {
        doctorWrapper.style.display = 'none';
    }
});

// 2. ميزة الفحص الفوري لرقم الجوال ومنع إرسال الفورم في حال وجود خطأ
document.getElementById('appointmentForm').addEventListener('submit', function(e) {
    var phoneInput = document.getElementById('patient_phone').value.trim();
    var errorDiv = document.getElementById('phone_error_js');
    
    // فحص عدد الأرقام
    if(phoneInput.length !== 10) {
        e.preventDefault(); // إيقاف إرسال النموذج لقاعدة البيانات
        errorDiv.textContent = "⚠️ عذراً، يجب أن يكون رقم الجوال مكون من 10 خانات بالضبط.";
        errorDiv.style.display = "block";
        return false;
    }
    
    // فحص كود شبكة جوال أو وطنية
    if(!phoneInput.startsWith('059') && !phoneInput.startsWith('056')) {
        e.preventDefault(); // إيقاف إرسال النموذج
        errorDiv.textContent = "⚠️ خطأ في المقدمة! يجب أن يبدأ الرقم بـ 059 (جوال) أو 056 (وطنية) فقط.";
        errorDiv.style.display = "block";
        return false;
    }
    
    errorDiv.style.display = "none";
});
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>