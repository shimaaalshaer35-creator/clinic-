<?php
// بدء الجلسة إذا لم تكن قد بدأت بعد
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// تضمين ملف الاتصال بقاعدة البيانات
include 'db.php';

// 1. حماية الصفحة: التحقق من صلاحية موظف الاستقبال (يدعم 3 أو 0 لتفادي أي تعارض)
if (!isset($_SESSION['user_id']) || ($_SESSION['role_id'] != 3 && $_SESSION['role_id'] != 0)) {
    header("Location: login.php");
    exit();
}

$current_user_id = $_SESSION['user_id'];
$message = "";
$status_class = "";

// 2. جلب بيانات الموظف الحالي من جدول المستخدمين الأساسي
$emp_name = "موظف الاستقبال";
$emp_phone = "متاح بالحساب"; 

$emp_stmt = $conn->prepare("SELECT username FROM users WHERE user_id = ?");
if ($emp_stmt) {
    $emp_stmt->bind_param("i", $current_user_id);
    $emp_stmt->execute();
    $emp_res = $emp_stmt->get_result();
    if ($emp_res->num_rows > 0) {
        $emp_data = $emp_res->fetch_assoc();
        $emp_name = $emp_data['username']; 
    }
}

// 3. معالجة التحقق من رقم جوال المريض (PHP Backend Validation فقط)
$search_result_msg = "";
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['check_patient_phone'])) {
    $patient_phone = trim($_POST['patient_phone']);

    // التحقق البرمجي الصارم: طول الرقم 10 خانات ويبدأ بـ 059 أو 056
    if (!preg_match('/^(059|056)[0-9]{7}$/', $patient_phone)) {
        $search_result_msg = "❌ خطأ في رقم الجوال! يجب أن يتكون من 10 خانات تماماً ويبدأ بـ 059 أو 056 فقط.";
    } else {
        $stmt_patient = $conn->prepare("SELECT * FROM Patients WHERE phone = ?");
        $stmt_patient->bind_param("s", $patient_phone);
        $stmt_patient->execute();
        $res_patient = $stmt_patient->get_result();

        if ($res_patient->num_rows > 0) {
            $patient_info = $res_patient->fetch_assoc();
            $search_result_msg = "✅ المريض مسجل بالنظام باسم: <strong>" . htmlspecialchars($patient_info['full_name']) . "</strong>";
        } else {
            $search_result_msg = "🔍 الرقم سليم الشروط، لكنه غير مسجل لأي مريض حالياً بالنظام.";
        }
    }
}

// 4. معالجة عمليات تحديث حالة الحجز (تأكيد، إلغاء، مكتمل)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])) {
    $booking_id = intval($_POST['booking_id']);
    $action = $_POST['action'];

    if (in_array($action, ['confirmed', 'cancelled', 'completed'])) {
        $stmt = $conn->prepare("UPDATE Bookings SET status = ? WHERE booking_id = ?");
        $stmt->bind_param("si", $action, $booking_id);
        
        if ($stmt->execute()) {
            $message = "✅ تم تحديث حالة الموعد بنجاح.";
            $status_class = "alert-success";
        } else {
            $message = "❌ حدث خطأ أثناء تحديث الحالة.";
            $status_class = "alert-danger";
        }
    }
}

// 5. استعلام جلب جميع الحجوزات
$query = "SELECT b.booking_id, b.booking_date, b.booking_time, b.status,
                 p.full_name AS patient_name, p.phone AS patient_phone,
                 c.clinic_name,
                 d.full_name AS doctor_name
          FROM Bookings b
          JOIN Patients p ON b.patient_id = p.patient_id
          JOIN Clinics c ON b.clinic_id = c.clinic_id
          JOIN Doctors d ON b.doctor_id = d.doctor_id
          ORDER BY b.booking_date ASC, b.booking_time ASC";

$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم موظف الاستقبال - نظام العيادة الذكي</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    
    <style>
        body { font-family: 'Cairo', sans-serif; background-color: #f4f6f9; color: #333; }
        .navbar-custom { background-color: #16a085; }
        .dashboard-card { background: white; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); padding: 30px; margin-top: 25px; }
        .emp-profile { background: #e8f8f5; border-right: 5px solid #16a085; padding: 15px; border-radius: 8px; margin-bottom: 25px; }
        .table th { background-color: #f8f9fa; color: #555; font-weight: 600; }
        .badge-status { font-size: 12px; padding: 6px 12px; border-radius: 30px; font-weight: 600; }
        .status-pending { background-color: #ffeaa7; color: #b38600; }
        .status-confirmed { background-color: #dff9fb; color: #0984e3; }
        .status-completed { background-color: #e3fcef; color: #2ecc71; }
        .status-cancelled { background-color: #ffe6e6; color: #e74c3c; }
        .btn-sm-custom { font-size: 13px; font-weight: 600; border-radius: 8px; padding: 5px 12px; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark navbar-custom shadow-sm py-3">
    <div class="container">
        <a class="navbar-brand fw-bold" href="#">📋 قسم الاستقبال وإدارة المواعيد</a>
        <a href="logout.php" class="btn btn-outline-light btn-sm fw-bold px-3">تسجيل خروج</a>
    </div>
</nav>

<div class="container">
    <div class="dashboard-card">
        
        <div class="emp-profile d-sm-flex justify-content-between align-items-center">
            <div>
                <h5 class="fw-bold text-dark mb-1">مرحباً بك، <?php echo htmlspecialchars($emp_name); ?> 👋</h5>
                <p class="text-muted small mb-0">الحساب الوظيفي: <span class="fw-bold text-dark"><?php echo htmlspecialchars($emp_phone); ?></span></p>
            </div>
            <div class="mt-3 mt-sm-0">
                <a href="book_appointment.php" class="btn btn-success fw-bold px-3 py-2 border-0 shadow-sm" style="background-color: #16a085;">
                    ➕ حجز موعد جديد لمريض
                </a>
                <span class="badge bg-secondary px-3 py-2 ms-1 fs-6 align-middle">صلاحية الاستقبال</span>
            </div>
        </div>

        
        </div>

        <div class="d-md-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold text-dark mb-1">إدارة حجوزات المرضى اليومية</h3>
                <p class="text-muted small mb-0">يمكنك هنا تأكيد مواعيد المرضى الزوار والمشتركين أو إلغاؤها لتنظيم دخول العيادات.</p>
            </div>
        </div>

        <?php if($message): ?>
            <div class="alert <?php echo $status_class; ?> text-center py-2 small fw-bold" role="alert">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <hr class="my-4 opacity-25">

        <?php if ($result && $result->num_rows > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle text-center">
                    <thead>
                        <tr>
                            <th>اسم المريض</th>
                            <th>رقم الجوال</th>
                            <th>العيادة</th>
                            <th>الطبيب</th>
                            <th>التاريخ والوقت</th>
                            <th>الحالة</th>
                            <th>إجراءات الإدارة</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $result->fetch_assoc()): 
                            $status_class_name = "status-pending";
                            $status_text = "قيد الانتظار";
                            if($row['status'] == 'confirmed') { $status_class_name = "status-confirmed"; $status_text = "مؤكد"; }
                            elseif($row['status'] == 'completed') { $status_class_name = "status-completed"; $status_text = "مكتمل"; }
                            elseif($row['status'] == 'cancelled') { $status_class_name = "status-cancelled"; $status_text = "ملغي"; }
                        ?>
                        <tr>
                            <td class="fw-bold text-secondary"><?php echo htmlspecialchars($row['patient_name']); ?></td>
                            <td><span class="badge bg-light text-dark border px-2 py-1"><?php echo htmlspecialchars($row['patient_phone']); ?></span></td>
                            <td><?php echo htmlspecialchars($row['clinic_name']); ?></td>
                            <td>د. <?php echo htmlspecialchars($row['doctor_name']); ?></td>
                            <td>
                                <span class="fw-bold text-primary"><?php echo $row['booking_date']; ?></span>
                                <br>
                                <span class="text-muted small">🕒 <?php echo date("g:i A", strtotime($row['booking_time'])); ?></span>
                            </td>
                            <td>
                                <span class="badge-status <?php echo $status_class_name; ?>">
                                    <?php echo $status_text; ?>
                                </span>
                            </td>
                            <td>
                                <?php if($row['status'] == 'pending'): ?>
                                    <form method="POST" style="display:inline-block;">
                                        <input type="hidden" name="booking_id" value="<?php echo $row['booking_id']; ?>">
                                        <input type="hidden" name="action" value="confirmed">
                                        <button type="submit" class="btn btn-success btn-sm-custom me-1">تأكيد ✔</button>
                                    </form>
                                    <form method="POST" style="display:inline-block;">
                                        <input type="hidden" name="booking_id" value="<?php echo $row['booking_id']; ?>">
                                        <input type="hidden" name="action" value="cancelled">
                                        <button type="submit" class="btn btn-danger btn-sm-custom" onclick="return confirm('هل تريد إلغاء هذا الحجز فعلاً؟')">إلغاء ✖</button>
                                    </form>
                                <?php elseif($row['status'] == 'confirmed'): ?>
                                    <form method="POST" style="display:inline-block;">
                                        <input type="hidden" name="booking_id" value="<?php echo $row['booking_id']; ?>">
                                        <input type="hidden" name="action" value="completed">
                                        <button type="submit" class="btn btn-primary btn-sm-custom">تمت الزيارة 🏁</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small">- انتهت الإجراءات -</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <p class="text-muted fs-5">لا توجد طلبات حجوزات في النظام حالياً.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>