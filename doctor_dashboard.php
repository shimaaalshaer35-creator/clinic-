<?php
// بدء جلسة العمل (Session) أولاً قبل أي عملية
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// تضمين ملف الاتصال بقاعدة البيانات والجلسات
include 'db.php';

// 1. حماية الصفحة: التحقق من أن المستخدم مسجل دخول وصلاحيته طبيب (role_id = 1)
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";
$status_class = "";

// 2. جلب تفاصيل الطبيب الحالي (مع تحويل اسم الجدول doctors لحروف صغيرة)
$doctor_stmt = $conn->prepare("SELECT doctor_id, full_name, clinic_id FROM doctors WHERE user_id = ?");
$doctor_stmt->bind_param("i", $user_id);
$doctor_stmt->execute();
$doctor_data = $doctor_stmt->get_result()->fetch_assoc();

if (!$doctor_data) {
    die("خطأ: لم يتم العثور على بيانات هذا الطبيب في النظام.");
}

$doctor_id = $doctor_data['doctor_id'];
$doctor_name = $doctor_data['full_name'];
$clinic_id = $doctor_data['clinic_id'];

// 3. معالجة إنهاء الجلسة الطبية (تحديث الحالة إلى مكتمل - مع تصحيح اسم الجدول bookings)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'complete') {
    $booking_id = intval($_POST['booking_id']);

    // تحديث حالة الحجز للتأكيد على انتهاء الكشف
    $update_stmt = $conn->prepare("UPDATE bookings SET status = 'completed' WHERE booking_id = ? AND doctor_id = ?");
    $update_stmt->bind_param("ii", $booking_id, $doctor_id);
    
    if ($update_stmt->execute()) {
        $message = "✅ تم إنهاء المعاينة الطبية للمريض بنجاح، وتحويل الحالة إلى مكتمل.";
        $status_class = "alert-success";
    } else {
        $message = "❌ حدث خطأ أثناء تحديث حالة الموعد.";
        $status_class = "alert-danger";
    }
}

// 4. استعلام جلب المواعيد وتعديله لجلب تاريخ الميلاد (تأكدي من مطابقة المسميات)
// قمنا هنا بجلب حقل birthdate و birth_date معاً كاحتياط لتفادي أي خطأ في التسمية
$query = "SELECT b.booking_id, b.booking_date, b.booking_time, b.status,
                 p.full_name AS patient_name, p.phone AS patient_phone, 
                 p.birth_date, 
                 c.clinic_name
          FROM bookings b
          JOIN patients p ON b.patient_id = p.patient_id
          JOIN clinics c ON b.clinic_id = c.clinic_id
          WHERE b.doctor_id = ? AND b.status = 'confirmed'
          ORDER BY b.booking_date ASC, b.booking_time ASC";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم الطبيب - نظام العيادة الذكي</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    
    <style>
        body { 
            font-family: 'Cairo', sans-serif; 
            background-color: #f4f7f6;
            color: #333;
        }
        .navbar-doctor {
            background-color: #2c3e50; 
        }
        .doctor-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.05);
            padding: 30px;
            margin-top: 30px;
        }
        .table th {
            background-color: #f8f9fa;
            color: #555;
            font-weight: 600;
        }
        .patient-avatar {
            width: 40px;
            height: 40px;
            background-color: #e8f0fe;
            color: #1a73e8;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-left: 10px;
        }
        .btn-complete {
            font-size: 13px;
            font-weight: 600;
            border-radius: 8px;
            padding: 6px 15px;
            transition: all 0.2s;
        }
        .btn-complete:hover {
            transform: scale(1.02);
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark navbar-doctor shadow-sm py-3">
    <div class="container">
        <a class="navbar-brand fw-bold" href="#">🩺 بوابة الطبيب الإلكترونية</a>
        <span class="navbar-text text-white-50 d-none d-md-inline">
            أهلاً بك يا دكتور: <strong class="text-white"><?php echo htmlspecialchars($doctor_name); ?></strong>
        </span>
        <a href="logout.php" class="btn btn-outline-light btn-sm fw-bold px-3">تسجيل خروج</a>
    </div>
</nav>

<div class="container">
    <div class="doctor-card">
        <div class="d-md-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold text-dark mb-1">جدول الحالات والمراجعات اليومية</h2>
                <p class="text-muted small mb-0">قائمة المرضى المتواجدين في صالة الانتظار حالياً والذين تم تأكيد حضورهم من الاستقبال.</p>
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
                            <th class="text-start">اسم المريض</th>
                            <th>العمر</th>
                            <th>رقم الجوال</th>
                            <th>الموعد المحجوز</th>
                            <th>الحالة الحالية</th>
                            <th>الإجراء الطبي</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $result->fetch_assoc()): 
                            // فحص مرن لاسم الحقل لضمان قراءته سواء كان بـ خط سفلي أو بدونه
                            $raw_date = $row['birth_date'] ?? $row['birthdate'] ?? null;
                            $age_text = "غير مدرج";
                            
                            if (!empty($raw_date) && $raw_date != '0000-00-00') {
                                $birthDate = new DateTime($raw_date);
                                $today = new DateTime();
                                $age = $today->diff($birthDate);
                                $age_text = $age->y . " سنة";
                            }
                        ?>
                        <tr>
                            <td class="text-start fw-bold text-secondary">
                                <div class="d-flex align-items-center">
                                    <div class="patient-avatar">
                                        <?php echo mb_substr($row['patient_name'], 0, 1, 'utf-8'); ?>
                                    </div>
                                    <div>
                                        <?php echo htmlspecialchars($row['patient_name']); ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-secondary-subtle text-dark fw-bold"><?php echo $age_text; ?></span>
                            </td>
                            <td><span class="text-muted small"><?php echo htmlspecialchars($row['patient_phone']); ?></span></td>
                            <td>
                                <span class="fw-bold text-primary"><?php echo $row['booking_date']; ?></span>
                                <br>
                                <span class="text-muted small">🕒 <?php echo date("g:i A", strtotime($row['booking_time'])); ?></span>
                            </td>
                            <td>
                                <span class="badge bg-info-subtle text-info fw-bold px-3 py-1 border border-info-subtle rounded-pill">
                                    في الانتظار 🚪
                                </span>
                            </td>
                            <td>
                                <form method="POST" action="" style="display:inline-block;">
                                    <input type="hidden" name="booking_id" value="<?php echo $row['booking_id']; ?>">
                                    <input type="hidden" name="action" value="complete">
                                    <button type="submit" class="btn btn-success btn-complete shadow-sm">
                                        🏁 إنهاء المعاينة ودخول التالي
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <div class="fs-1 mb-2">🎈</div>
                <p class="text-muted fs-5 mb-0">عيادتك خالية تماماً حالياً، لا توجد حالات مؤكدة في قائمة الانتظار.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>