<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// تضمين ملف الاتصال بقاعدة البيانات وبدء الجلسة
include 'db.php'; 

// حماية الصفحة: التأكد من أن المستخدم مسجل دخوله كمدير عام (role_id = 2)
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header("Location: login.php");
    exit();
}

$message = ""; 
$status_class = "";

// معالجة البيانات عند إرسال النموذج (POST)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = sanitize_input($_POST['username']);
    $password = $_POST['password'];
    $role_id = intval($_POST['role_id']);

    // 1. التحقق من عدم تكرار اسم المستخدم في النظام
    $check_user = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
    $check_user->bind_param("s", $username);
    $check_user->execute();
    
    if ($check_user->get_result()->num_rows > 0) {
        $message = "❌ اسم المستخدم هذا مسجل مسبقاً في النظام، يرجى اختيار اسم آخر.";
        $status_class = "alert-danger";
    } else {
        // 2. تشفير كلمة المرور لحماية الحساب
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // 3. إدراج الحساب الأساسي في جدول المستخدمين (users)
        $insert_user = $conn->prepare("INSERT INTO users (username, password, role_id) VALUES (?, ?, ?)");
        $insert_user->bind_param("ssi", $username, $hashed_password, $role_id);

        if ($insert_user->execute()) {
            $new_user_id = $conn->insert_id; // جلب رقم الـ ID الذي تم إنشاؤه للحساب الجديد

            // 4. إذا كان الخيار "طبيب ممارس" (role_id = 1) -> حفظ البيانات في جدول الأطباء
            if ($role_id == 1) {
                $full_name = sanitize_input($_POST['doc_full_name']);
                $phone = sanitize_input($_POST['doc_phone']);
                $age = intval($_POST['doc_age']);
                $clinic_id = !empty($_POST['clinic_id']) ? intval($_POST['clinic_id']) : null;

                $insert_doc = $conn->prepare("INSERT INTO doctors (user_id, full_name, phone, age, clinic_id) VALUES (?, ?, ?, ?, ?)");
                $insert_doc->bind_param("issii", $new_user_id, $full_name, $phone, $age, $clinic_id);
                $insert_doc->execute();
                
                $message = "🎉 تم إضافة الطبيب الجديد وتفعيل حسابه الطبي بنجاح!";
                $status_class = "alert-success";
            } 
            // 5. إذا كان الخيار "موظف استقبال" (role_id = 3) -> حفظ البيانات في سجل الاستقبال
            elseif ($role_id == 3) {
                $emp_name = sanitize_input($_POST['emp_full_name']);
                $emp_phone = sanitize_input($_POST['emp_phone']);
                $shift = sanitize_input($_POST['emp_shift']); // صباحي / مسائي

                // ملاحظة: إذا كان لديكِ جدول منفصل للموظفين باسم receptionists أو مشابه يمكنك تفعيل هذا السطر وتعديل اسم الجدول
                $insert_emp = $conn->prepare("INSERT INTO receptionists (user_id, full_name, phone, shift) VALUES (?, ?, ?, ?)");
                // إذا لم يتوفر جدول فرعي بعد، يمكنك الاكتفاء بحفظ الاسم في حقل إضافي أو تعديل الاستعلام حسب هيكلة قاعدتك
                if($insert_emp) {
                    $insert_emp->bind_param("isss", $new_user_id, $emp_name, $emp_phone, $shift);
                    $insert_emp->execute();
                }

                $message = "🎉 تم إضافة موظف الاستقبال الجديد وحفظ بياناته الوظيفية بنجاح!";
                $status_class = "alert-success";
            } else {
                $message = "🎉 تم إضافة حساب المدير العام الجديد بنجاح!";
                $status_class = "alert-success";
            }
        } else {
            $message = "❌ حدث خطأ غير متوقع أثناء إضافة الحساب.";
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
    <title>إضافة مستخدم جديد للنظام</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Cairo', sans-serif; background: #f5f7fa; padding: 40px 20px; }
        .box { background: white; padding: 35px; border-radius: 12px; max-width: 650px; margin: auto; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .form-label { font-size: 13px; font-weight: 600; color: #34495e; }
        .section-title { font-size: 16px; font-weight: 700; color: #2c3e50; border-right: 4px solid #1abc9c; padding-right: 10px; margin: 20px 0 15px 0; }
    </style>
</head>
<body>

<div class="box">
    <h4 class="fw-bold text-center mb-4 text-dark">➕ إضافة حساب مستخدم جديد بالنظام</h4>
    
    <?php if($message): ?>
        <div class="alert <?php echo $status_class; ?> text-center py-2 small fw-bold"><?php echo $message; ?></div>
    <?php endif; ?>
    
    <form action="" method="POST">
        <div class="section-title">بيانات تسجيل الدخول الحسابية</div>
        
        <div class="mb-3">
            <label class="form-label">اسم المستخدم (Username للولوج)</label>
            <input type="text" name="username" class="form-control" placeholder="مثال: dr_ahmed أو front_ola" required>
        </div>
        <div class="mb-3">
            <label class="form-label">كلمة المرور</label>
            <input type="password" name="password" class="form-control" placeholder="••••••••" required>
        </div>
        <div class="mb-4">
            <label class="form-label">نوع الصلاحية والوظيفة بالنظام</label>
            <select name="role_id" id="role_select" class="form-select" onchange="toggleFields()" required>
                <option value="" disabled selected>-- اختر الوظيفة لتحديد حقول البيانات --</option>
                <option value="1">🩺 طبيب ممارس</option>
                <option value="3">📋 موظف استقبال</option>
                <option value="2">👑 مدير عام (أدمن)</option>
            </select>
        </div>
        
        <div id="doctor_section" style="display: none;">
            <div class="section-title text-success" style="border-right-color: #2ecc71;">البيانات المهنية والطبية للطبيب</div>
            <div class="mb-3">
                <label class="form-label">الاسم الطبي الكامل</label>
                <input type="text" name="doc_full_name" id="doc_name" class="form-control doc-input" placeholder="مثال: د. أحمد محمد">
            </div>
            <div class="mb-3">
                <label class="form-label">رقم هاتف الطبيب</label>
                <input type="text" name="doc_phone" id="doc_phone" class="form-control doc-input" placeholder="059xxxxxxx">
            </div>
            <div class="mb-3">
                <label class="form-label">العمر</label>
                <input type="number" name="doc_age" id="doc_age" class="form-control doc-input" placeholder="30">
            </div>
            <div class="mb-4">
                <label class="form-label">العيادة الطبية المشرف عليها</label>
                <select name="clinic_id" class="form-select">
                    <option value="">-- اختر العيادة لربطه بها (اختياري) --</option>
                    <?php
                    $clinics = $conn->query("SELECT * FROM clinics");
                    while($c = $clinics->fetch_assoc()) {
                        echo "<option value='{$c['clinic_id']}'>" . htmlspecialchars($c['clinic_name']) . "</option>";
                    }
                    ?>
                </select>
            </div>
        </div>

        <div id="reception_section" style="display: none;">
            <div class="section-title text-info" style="border-right-color: #3498db;">البيانات الإدارية والوظيفية للموظف</div>
            <div class="mb-3">
                <label class="form-label">الاسم الكامل للموظف</label>
                <input type="text" name="emp_full_name" id="emp_name" class="form-control emp-input" placeholder="مثال: منى السعيد">
            </div>
            <div class="mb-3">
                <label class="form-label">رقم هاتف التواصل</label>
                <input type="text" name="emp_phone" id="emp_phone" class="form-control emp-input" placeholder="059xxxxxxx">
            </div>
            <div class="mb-4">
                <label class="form-label">فترة المناوبة المخصصة (الدوام)</label>
                <select name="emp_shift" class="form-select emp-input">
                    <option value="صباحي">🌞 دوام صباحي</option>
                    <option value="مسائي">🌙 دوام مسائي</option>
                </select>
            </div>
        </div>

        <button type="submit" class="btn w-100 fw-bold text-white mt-3" style="background-color: #1abc9c; padding:12px;">إدراج الحساب وتفعيل الصلاحية 🚀</button>
        
        <div class="text-center mt-3">
            <a href="admin_dashboard.php" class="text-muted small text-decoration-none">← العودة للوحة الإدارة الرئيسية</a>
        </div>
    </form>
</div>

<script>
// دالة التحكم الديناميكي بإظهار وإخفاء حقول الإدخال منعاً لتشتيت الأدمن
function toggleFields() {
    var role = document.getElementById("role_select").value;
    
    var docSection = document.getElementById("doctor_section");
    var recSection = document.getElementById("reception_section");
    
    var docInputs = document.querySelectorAll(".doc-input");
    var empInputs = document.querySelectorAll(".emp-input");

    // إعادة تصفير الظهور والـ required
    docSection.style.display = "none";
    recSection.style.display = "none";
    docInputs.forEach(i => i.removeAttribute("required"));
    empInputs.forEach(i => i.removeAttribute("required"));

    if (role == "1") { // طبيب
        docSection.style.display = "block";
        document.getElementById("doc_name").setAttribute("required", "required");
        document.getElementById("doc_phone").setAttribute("required", "required");
        document.getElementById("doc_age").setAttribute("required", "required");
    } else if (role == "3") { // موظف استقبال
        recSection.style.display = "block";
        document.getElementById("emp_name").setAttribute("required", "required");
        document.getElementById("emp_phone").setAttribute("required", "required");
    }
}
</script>

</body>
</html>