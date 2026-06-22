<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 1. بدء جلسة العمل فوراً في أول السطر لتمكين المتصفح من قراءة معرف المريض
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// تضمين ملف الاتصال بقاعدة البيانات
include 'db.php';

// 2. التحقق الآمن من أن المريض مسجل دخول بالفعل
if (!isset($_SESSION['patient_id'])) {
    header("Location: login.php");
    exit();
}

$patient_id = $_SESSION['patient_id'];

// 3. جلب بيانات المريض الشخصية بما فيها تاريخ الميلاد لحساب العمر
$patient_stmt = $conn->prepare("SELECT full_name, birth_date FROM patients WHERE patient_id = ?");
$patient_stmt->bind_param("i", $patient_id);
$patient_stmt->execute();
$patient_data = $patient_stmt->get_result()->fetch_assoc();

$patient_name = $patient_data['full_name'] ?? "المريض";
$birth_date = $patient_data['birth_date'] ?? null;

// حساب العمر برمجياً
$age_text = "غير مدرج";
if (!empty($birth_date) && $birth_date != '0000-00-00') {
    $birthDate = new DateTime($birth_date);
    $today = new DateTime();
    $age = $today->diff($birthDate);
    $age_text = $age->y . " سنة";
}

// 4. استعلام جلب المواعيد المحجوزة للمريض
$query = "SELECT b.booking_date, b.booking_time, b.status, 
                 c.clinic_name, 
                 d.full_name AS doctor_name 
          FROM bookings b 
          JOIN clinics c ON b.clinic_id = c.clinic_id 
          JOIN doctors d ON b.doctor_id = d.doctor_id 
          WHERE b.patient_id = ?
          ORDER BY b.booking_date DESC, b.booking_time DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $patient_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ملفي الشخصي ومواعيدي - نظام العيادة الذكي</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    
    <style>
        body { 
            font-family: 'Cairo', sans-serif; 
            background-color: #f5f7fa; 
            color: #2c3e50;
        }
        .profile-card { 
            background: white; 
            padding: 40px 30px; 
            border-radius: 20px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            margin-top: 50px;
        }
        .table {
            vertical-align: middle;
        }
        .table th {
            background-color: #1e3c72;
            color: white;
            border: none;
        }
        .badge-status {
            font-size: 13px;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
        }
        .status-pending { background-color: #ffeaa7; color: #b7791f; }
        .status-confirmed { background-color: #dff9fb; color: #0984e3; }
        .status-completed { background-color: #e3fcef; color: #2ecc71; }
        .status-cancelled { background-color: #ffe6e6; color: #e74c3c; }
        
        .btn-action {
            font-weight: 600;
            border-radius: 10px;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm py-3">
    <div class="container">
        <a class="navbar-brand fw-bold text-primary" href="index.php">🏥 عيادتي الرقمية</a>
        <a href="logout.php" class="btn btn-outline-danger btn-action px-4">تسجيل خروج</a>
    </div>
</nav>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="profile-card">
                <div class="d-md-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="fw-bold text-dark mb-1">أهلاً بك، <?php echo htmlspecialchars($patient_name); ?> 👋</h2>
                        <p class="text-muted small mb-0">العمر الحالي: <span class="badge bg-secondary-subtle text-dark fw-bold"><?php echo $age_text; ?></span></p>
                    </div>
                    <div class="mt-3 mt-md-0">
                        <a href="book_appointment.php" class="btn btn-primary btn-action px-4 py-2">📅 حجز موعد جديد</a>
                    </div>
                </div>
                
                <hr class="my-4 opacity-25">
                
                <h4 class="fw-bold mb-3 text-secondary">سجل مواعيدك المحجوزة:</h4>

                <?php if ($result && $result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-striped text-center align-middle">
                            <thead>
                                <tr>
                                    <th class="py-3">العيادة الطبية</th>
                                    <th class="py-3">الطبيب المعالج</th>
                                    <th class="py-3">التاريخ والوقت</th>
                                    <th class="py-3">حالة الموعد</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($row = $result->fetch_assoc()): 
                                    $status_class = "status-pending";
                                    $status_text = "قيد الانتظار";
                                    
                                    if($row['status'] == 'confirmed') { $status_class = "status-confirmed"; $status_text = "مؤكد"; }
                                    elseif($row['status'] == 'completed') { $status_class = "status-completed"; $status_text = "مكتمل"; }
                                    elseif($row['status'] == 'cancelled') { $status_class = "status-cancelled"; $status_text = "ملغي"; }
                                ?>
                                <tr>
                                    <td class="fw-bold"><?php echo htmlspecialchars($row['clinic_name']); ?></td>
                                    <td>د. <?php echo htmlspecialchars($row['doctor_name']); ?></td>
                                    <td>
                                        <span class="text-primary fw-bold"><?php echo $row['booking_date']; ?></span>
                                        <br>
                                        <span class="text-muted small">🕒 <?php echo date("g:i A", strtotime($row['booking_time'])); ?></span>
                                    </td>
                                    <td>
                                        <span class="badge-status <?php echo $status_class; ?>">
                                            <?php echo $status_text; ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <p class="text-muted fs-5 mb-3">لا توجد لديك مواعيد محجوزة في السجل حالياً.</p>
                        <a href="book_appointment.php" class="btn btn-outline-primary btn-action px-4">احجز أول موعد لك الآن!</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>