<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// تضمين ملف الاتصال بقاعدة البيانات (وبدء الجلسة تلقائياً بداخل db.php)
include 'db.php'; 

// 1. تفعيل الحماية المشددة
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header("Location: login.php");
    exit();
}

$admin_name = isset($_SESSION['username']) ? $_SESSION['username'] : "الأدمن";
$message = ""; 
$status_class = "";

// ── 2. معالجة عمليات الحذف الفورية (من خلال الروابط) ──

// أ. حذف مستخدم
if (isset($_GET['delete_user_id'])) {
    $del_user_id = intval($_GET['delete_user_id']);
    if ($del_user_id === $_SESSION['user_id']) {
        $message = "❌ خطأ أمني: لا يمكنك حذف حسابك الشخصي النشط حالياً!";
        $status_class = "alert-danger";
    } else {
        // حذف سجل الطبيب أولاً لحماية المفاتيح الأجنبية
        $stmt1 = $conn->prepare("DELETE FROM doctors WHERE user_id = ?");
        $stmt1->bind_param("i", $del_user_id);
        $stmt1->execute();

        // حذف الحساب الأساسي
        $stmt2 = $conn->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt2->bind_param("i", $del_user_id);
        if ($stmt2->execute()) {
            $message = "✅ تم حذف حساب المستخدم بنجاح من النظام!";
            $status_class = "alert-success";
        }
    }
}

// ب. حذف عيادة طبية
if (isset($_GET['delete_clinic_id'])) {
    $del_clinic_id = intval($_GET['delete_clinic_id']);
    
    // فك ارتباط الأطباء بهذه العيادة أولاً بجعل العيادة NULL
    $clear_docs = $conn->prepare("UPDATE doctors SET clinic_id = NULL WHERE clinic_id = ?");
    $clear_docs->bind_param("i", $del_clinic_id);
    $clear_docs->execute();

    // حذف العيادة
    $stmt = $conn->prepare("DELETE FROM clinics WHERE clinic_id = ?");
    $stmt->bind_param("i", $del_clinic_id);
    if ($stmt->execute()) {
        $message = "✨ تم حذف العيادة الطبية بنجاح!";
        $status_class = "alert-success";
    }
}

// ── 3. معالجة عمليات التعديل من خلال النوافذ المنبثقة (POST) ──

// أ. تعديل بيانات مستخدم
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action_type']) && $_POST['action_type'] == 'edit_user') {
    $u_id = intval($_POST['user_id']);
    $username = sanitize_input($_POST['username']);
    $role_id = intval($_POST['role_id']);
    
    $update_user = $conn->prepare("UPDATE users SET username = ?, role_id = ? WHERE user_id = ?");
    $update_user->bind_param("sii", $username, $role_id, $u_id);
    
    if ($update_user->execute()) {
        if (!empty($_POST['password'])) {
            $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $update_pass = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
            $update_pass->bind_param("si", $hashed_password, $u_id);
            $update_pass->execute();
        }
        
        if ($role_id == 1) {
            $full_name = sanitize_input($_POST['full_name']);
            $phone = sanitize_input($_POST['phone']);
            $age = intval($_POST['age']);
            $clinic_id = !empty($_POST['clinic_id']) ? intval($_POST['clinic_id']) : null;
            
            $check_doc = $conn->prepare("SELECT doctor_id FROM doctors WHERE user_id = ?");
            $check_doc->bind_param("i", $u_id);
            $check_doc->execute();
            
            if ($check_doc->get_result()->num_rows > 0) {
                $doc_stmt = $conn->prepare("UPDATE doctors SET full_name = ?, phone = ?, age = ?, clinic_id = ? WHERE user_id = ?");
                $doc_stmt->bind_param("ssiii", $full_name, $phone, $age, $clinic_id, $u_id);
            } else {
                $doc_stmt = $conn->prepare("INSERT INTO doctors (user_id, full_name, phone, age, clinic_id) VALUES (?, ?, ?, ?, ?)");
                $doc_stmt->bind_param("issii", $u_id, $full_name, $phone, $age, $clinic_id);
            }
            $doc_stmt->execute();
        } else {
            $del_doc = $conn->prepare("DELETE FROM doctors WHERE user_id = ?");
            $del_doc->bind_param("i", $u_id);
            $del_doc->execute();
        }
        $message = "🎉 تم تحديث بيانات المستخدم بنجاح!";
        $status_class = "alert-success";
    }
}

// ب. تعديل بيانات عيادة طبية
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action_type']) && $_POST['action_type'] == 'edit_clinic') {
    $c_id = intval($_POST['clinic_id']);
    $clinic_name = sanitize_input($_POST['clinic_name']);
    $location = sanitize_input($_POST['location']);

    $update_clinic = $conn->prepare("UPDATE clinics SET clinic_name = ?, location = ? WHERE clinic_id = ?");
    $update_clinic->bind_param("ssi", $clinic_name, $location, $c_id);

    if ($update_clinic->execute()) {
        $message = "✨ تم تحديث بيانات العيادة بنجاح!";
        $status_class = "alert-success";
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة تحكم المدير العام</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #2c3e50;
            --secondary-color: #34495e;
            --accent-color: #1abc9c;
            --danger-color: #e74c3c;
            --success-color: #2ecc71;
            --warning-color: #f39c12;
            --info-color: #3498db;
            --bg-color: #f5f7fa;
            --text-color: #2c3e50;
        }

        * {
            box-sizing: border-box;
            font-family: 'Cairo', sans-serif;
            margin: 0;
            padding: 0;
        }

        body {
            background: var(--bg-color);
            color: var(--text-color);
            display: flex;
        }

        .sidebar {
            width: 260px;
            background: var(--primary-color);
            color: white;
            height: 100vh;
            position: fixed;
            right: 0;
            top: 0;
            padding: 25px 20px;
            box-shadow: -2px 0 5px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
            z-index: 1000;
        }

        .sidebar h2 {
            font-size: 22px;
            text-align: center;
            margin-bottom: 20px;
            font-weight: 700;
            color: var(--accent-color);
        }

        .sidebar hr {
            border: 0;
            height: 1px;
            background: rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }

        .user-welcome {
            background: var(--secondary-color);
            padding: 12px;
            border-radius: 6px;
            margin-bottom: auto;
            text-align: center;
            font-size: 14px;
        }

        .logout-btn {
            background: var(--danger-color);
            color: white;
            text-align: center;
            padding: 10px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            transition: background 0.3s;
        }

        .logout-btn:hover { background: #c0392b; }

        .main {
            margin-right: 260px;
            padding: 40px;
            width: calc(100% - 260px);
        }

        .header-title {
            margin-bottom: 30px;
            border-bottom: 3px solid var(--accent-color);
            padding-bottom: 10px;
            display: inline-block;
            font-weight: 700;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }

        .card h3 {
            margin-bottom: 20px;
            font-size: 18px;
            position: relative;
            padding-right: 15px;
            font-weight: 700;
        }

        .card h3::before {
            content: '';
            position: absolute;
            right: 0;
            top: 25%;
            height: 50%;
            width: 5px;
            background: var(--accent-color);
            border-radius: 2px;
        }

        .btn-add {
            background: var(--accent-color);
            margin-bottom: 20px;
            color: white;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            display: inline-block;
        }
        .btn-add:hover { background: #16a085; color: white; }

        .btn-action {
            padding: 5px 12px;
            font-size: 12px;
            border-radius: 4px;
            margin-left: 4px;
            font-weight: 600;
            color: white;
            border: none;
            text-decoration: none;
        }

        .btn-view { background: var(--info-color); }
        .btn-view:hover { background: #2980b9; color:white; }

        .btn-edit { background: var(--warning-color); color: #fff; }
        .btn-edit:hover { background: #d35400; color: #fff; }

        .btn-del { background: var(--danger-color); color: white; }
        .btn-del:hover { background: #c0392b; color: white; }

        .table-container { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; text-align: right; }
        th, td { padding: 12px 15px; border-bottom: 1px solid #e0e0e0; vertical-align: middle; }
        th { background-color: #f8f9fa; font-weight: 600; color: var(--secondary-color); }
        tr:hover { background-color: #fcfcfc; }
        .badge-role { padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; display: inline-block; }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>الإدارة العامة</h2>
    <hr>
    <div class="user-welcome">
        <p>مرحباً، <strong><?php echo htmlspecialchars($admin_name); ?></strong></p>
    </div>
    <a href="logout.php" class="logout-btn">تسجيل خروج</a>
</div>

<div class="main">
    <h1 class="header-title">لوحة التحكم والمتابعة</h1>

    <?php if($message): ?>
        <div class="alert <?php echo $status_class; ?> text-center fw-bold small my-3 p-2"><?php echo $message; ?></div>
    <?php endif; ?>

    <div class="card">
        <h3>إدارة العيادات الطبية</h3>
        <a href="add_clinic.php" class="btn btn-add">+ إضافة عيادة جديدة</a>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>رقم العيادة</th>
                        <th>اسم العيادة</th>
                        <th>الموقع / المقر</th>
                        <th>الإجراءات والعمليات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $clinics = $conn->query("SELECT * FROM clinics");
                    if ($clinics && $clinics->num_rows > 0) {
                        while($c = $clinics->fetch_assoc()) {
                            // جلب الأطباء التابعين للعيادة لتمريرهم في الاستعلام المنبثق
                            $doc_list = [];
                            $doc_query = $conn->query("SELECT full_name FROM doctors WHERE clinic_id = {$c['clinic_id']}");
                            while($d = $doc_query->fetch_assoc()) { $doc_list[] = "👨‍⚕️ " . $d['full_name']; }
                            $c['doctors'] = implode(', ', $doc_list);

                            $clinic_json = json_encode($c, JSON_UNESCAPED_UNICODE);

                            echo "<tr>";
                            echo "<td>" . $c['clinic_id'] . "</td>";
                            echo "<td>" . htmlspecialchars($c['clinic_name']) . "</td>";
                            echo "<td>" . htmlspecialchars($c['location'] ?? 'غير محدد') . "</td>";
                            echo "<td>
                                    <button class='btn-action btn-view' onclick='openViewClinicModal({$clinic_json})'>🔍 استعلام</button>
                                    <button class='btn-action btn-edit' onclick='openEditClinicModal({$clinic_json})'>📝 تعديل</button>
                                    <a href='admin_dashboard.php?delete_clinic_id={$c['clinic_id']}' class='btn-action btn-del' onclick='return confirmDelete(event)'>حذف</a>
                                  </td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='4' style='text-align:center; color:#95a5a6;'>لا توجد عيادات مسجلة حالياً.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h3>إدارة المستخدمين (أطباء وموظفين)</h3>
        <a href="add_user.php" class="btn btn-add">+ إضافة مستخدم جديد للنظام</a>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>رقم الحساب</th>
                        <th>اسم المستخدم</th>
                        <th>الصلاحية</th>
                        <th>الإجراءات والعمليات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // جلب البيانات الشاملة مع تفاصيل جدول الأطباء والعيادة المرتبطة
                    $query = "SELECT u.*, d.full_name, d.phone, d.age, c.clinic_name, d.clinic_id 
                              FROM users u 
                              LEFT JOIN doctors d ON u.user_id = d.user_id 
                              LEFT JOIN clinics c ON d.clinic_id = c.clinic_id";
                    $users = $conn->query($query);

                    if ($users && $users->num_rows > 0) {
                        while($u = $users->fetch_assoc()) {
                            $role_text = "غير محدد";
                            $badge_style = "";
                            
                            if($u['role_id'] == 1) {
                                $role_text = "طبيب ممارس";
                                $badge_style = "background-color: #e8f0fe; color: #1a73e8;";
                            } elseif($u['role_id'] == 2) {
                                $role_text = "مدير عام";
                                $badge_style = "background-color: #e2fbe8; color: #1e7e34;";
                            } elseif($u['role_id'] == 3) {
                                $role_text = "موظف استقبال";
                                $badge_style = "background-color: #fff3cd; color: #856404;";
                            }

                            $user_json = json_encode($u, JSON_UNESCAPED_UNICODE);

                            echo "<tr>";
                            echo "<td>" . htmlspecialchars($u['user_id']) . "</td>";
                            echo "<td><strong>" . htmlspecialchars($u['username']) . "</strong></td>";
                            echo "<td><span class='badge-role' style='{$badge_style}'>" . $role_text . "</span></td>";
                            echo "<td>
                                    <button class='btn-action btn-view' onclick='openViewUserModal({$user_json})'>🔍 استعلام</button>
                                    <button class='btn-action btn-edit' onclick='openEditUserModal({$user_json})'>📝 تعديل</button>
                                    <a href='admin_dashboard.php?delete_user_id={$u['user_id']}' class='btn-action btn-del' onclick='return confirmDelete(event)'>حذف</a>
                                  </td>";
                            echo "</tr>";
                        }
                    } else {
                        echo "<tr><td colspan='4' style='text-align:center; color:#95a5a6;'>لا يوجد مستخدمون مسجلون.</td></tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="viewUserModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-info text-white"><h5 class="modal-title fw-bold">🔍 تفاصيل ملف الحساب</h5></div>
      <div class="modal-body text-start" style="direction: rtl;">
        <table class="table table-bordered small">
            <tr><th class="bg-light">رقم الحساب (ID)</th><td id="vu_id"></td></tr>
            <tr><th class="bg-light">اسم الحساب</th><td id="vu_user"></td></tr>
            <tr><th class="bg-light">الصلاحية الوظيفية</th><td id="vu_role"></td></tr>
            <tr id="vu_doc_name_row"><th class="bg-light text-success">الاسم الطبي الكامل</th><td id="vu_doc_name"></td></tr>
            <tr id="vu_doc_phone_row"><th class="bg-light">رقم الهاتف</th><td id="vu_doc_phone"></td></tr>
            <tr id="vu_doc_clinic_row"><th class="bg-light text-primary">العيادة المسؤول عنها</th><td id="vu_doc_clinic"></td></tr>
        </table>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">إغلاق</button></div>
    </div>
  </div>
</div>

<div class="modal fade" id="editUserModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form action="" method="POST">
          <input type="hidden" name="action_type" value="edit_user">
          <input type="hidden" name="user_id" id="eu_id">
          <div class="modal-header bg-warning text-dark"><h5 class="modal-title fw-bold">📝 تعديل بيانات حساب المستخدم</h5></div>
          <div class="modal-body text-start" style="direction: rtl;">
              <div class="mb-2"><label class="form-label small fw-bold">اسم المستخدم</label><input type="text" name="username" id="eu_user" class="form-control form-control-sm" required></div>
              <div class="mb-2"><label class="form-label small">كلمة مرور جديدة (اتركها فارغة لعدم التغيير)</label><input type="password" name="password" class="form-control form-control-sm" placeholder="••••••••"></div>
              <div class="mb-3">
                  <label class="form-label small fw-bold">نوع صلاحية الحساب</label>
                  <select name="role_id" id="eu_role" class="form-select form-select-sm" onchange="toggleUserModalFields()">
                      <option value="1">طبيب ممارس</option>
                      <option value="2">مدير عام</option>
                      <option value="3">موظف استقبال</option>
                  </select>
              </div>
              <div id="u_doctor_fields" style="display:none;">
                  <hr><h6 class="fw-bold text-success mb-2">الملف الطبي المهني:</h6>
                  <div class="mb-2"><label class="form-label small">الاسم الكامل</label><input type="text" name="full_name" id="eu_doc_name" class="form-control form-control-sm u-doc-input"></div>
                  <div class="mb-2"><label class="form-label small">رقم الهاتف</label><input type="text" name="phone" id="eu_doc_phone" class="form-control form-control-sm u-doc-input"></div>
                  <div class="mb-2"><label class="form-label small">العمر</label><input type="number" name="age" id="eu_doc_age" class="form-control form-control-sm u-doc-input"></div>
                  <div class="mb-2">
                      <label class="form-label small">العيادة المعين بها</label>
                      <select name="clinic_id" id="eu_doc_clinic" class="form-select form-select-sm u-doc-input">
                          <option value="">-- اختر العيادة --</option>
                          <?php
                          $clinics_list = $conn->query("SELECT * FROM clinics");
                          while($cl = $clinics_list->fetch_assoc()) { echo "<option value='{$cl['clinic_id']}'>" . htmlspecialchars($cl['clinic_name']) . "</option>"; }
                          ?>
                      </select>
                  </div>
              </div>
          </div>
          <div class="modal-footer">
              <button type="submit" class="btn btn-success btn-sm text-white px-3">حفظ التغييرات</button>
              <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">إلغاء</button>
          </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="viewClinicModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-info text-white"><h5 class="modal-title fw-bold">🔍 تفاصيل العيادة الطبية</h5></div>
      <div class="modal-body text-start" style="direction: rtl;">
        <table class="table table-bordered small">
            <tr><th class="bg-light">رقم العيادة (ID)</th><td id="vc_id"></td></tr>
            <tr><th class="bg-light">اسم العيادة</th><td id="vc_name"></td></tr>
            <tr><th class="bg-light">الموقع المخصص</th><td id="vc_loc"></td></tr>
            <tr><th class="bg-light text-success">الأطباء العاملين بها</th><td id="vc_doctors" class="text-success fw-bold"></td></tr>
        </table>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">إغلاق</button></div>
    </div>
  </div>
</div>

<div class="modal fade" id="editClinicModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form action="" method="POST">
          <input type="hidden" name="action_type" value="edit_clinic">
          <input type="hidden" name="clinic_id" id="ec_id">
          <div class="modal-header bg-warning text-dark"><h5 class="modal-title fw-bold">📝 تعديل بيانات العيادة</h5></div>
          <div class="modal-body text-start" style="direction: rtl;">
              <div class="mb-2"><label class="form-label small fw-bold">اسم العيادة</label><input type="text" name="clinic_name" id="ec_name" class="form-control form-control-sm" required></div>
              <div class="mb-2"><label class="form-label small fw-bold">الموقع الداخلي</label><input type="text" name="location" id="ec_loc" class="form-control form-control-sm" required></div>
          </div>
          <div class="modal-footer">
              <button type="submit" class="btn btn-success btn-sm text-white px-3">تحديث العيادة 🚀</button>
              <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">إلغاء</button>
          </div>
      </form>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // تأكيد الحذف
    function confirmDelete(event) {
        if (!confirm("هل أنت متأكد تماماً من حذف هذا العنصر؟ سيتم إزالة كافة السجلات المرتبطة به بالفور.")) {
            event.preventDefault();
            return false;
        }
        return true;
    }

    // فتح نافذة استعلام مستخدم
    function openViewUserModal(data) {
        document.getElementById('vu_id').innerText = data.user_id;
        document.getElementById('vu_user').innerText = data.username;
        let rText = (data.role_id == 1) ? "طبيب ممارس" : ((data.role_id == 2) ? "مدير عام" : "موظف استقبال");
        document.getElementById('vu_role').innerText = rText;
        
        if(data.role_id == 1) {
            document.getElementById('vu_doc_name_row').style.display = '';
            document.getElementById('vu_doc_phone_row').style.display = '';
            document.getElementById('vu_doc_clinic_row').style.display = '';
            document.getElementById('vu_doc_name').innerText = data.full_name || 'غير مدرج';
            document.getElementById('vu_doc_phone').innerText = data.phone || '-';
            document.getElementById('vu_doc_clinic').innerText = data.clinic_name || 'لم تحدد بعد';
        } else {
            document.getElementById('vu_doc_name_row').style.display = 'none';
            document.getElementById('vu_doc_phone_row').style.display = 'none';
            document.getElementById('vu_doc_clinic_row').style.display = 'none';
        }
        new bootstrap.Modal(document.getElementById('viewUserModal')).show();
    }

    // فتح نافذة تعديل مستخدم
    function openEditUserModal(data) {
        document.getElementById('eu_id').value = data.user_id;
        document.getElementById('eu_user').value = data.username;
        document.getElementById('eu_role').value = data.role_id;
        
        if(data.role_id == 1) {
            document.getElementById('eu_doc_name').value = data.full_name || '';
            document.getElementById('eu_doc_phone').value = data.phone || '';
            document.getElementById('eu_doc_age').value = data.age || '';
            document.getElementById('eu_doc_clinic').value = data.clinic_id || '';
        }
        toggleUserModalFields();
        new bootstrap.Modal(document.getElementById('editUserModal')).show();
    }

    function toggleUserModalFields() {
        let role = document.getElementById('eu_role').value;
        let fields = document.getElementById('u_doctor_fields');
        let inputs = document.querySelectorAll('.u-doc-input');
        if(role == "1") {
            fields.style.display = 'block';
            inputs.forEach(i => { if(i.id !== 'eu_doc_clinic') i.setAttribute('required', 'required'); });
        } else {
            fields.style.display = 'none';
            inputs.forEach(i => i.removeAttribute('required'));
        }
    }

    // فتح نافذة استعلام عيادة
    function openViewClinicModal(data) {
        document.getElementById('vc_id').innerText = data.clinic_id;
        document.getElementById('vc_name').innerText = data.clinic_name;
        document.getElementById('vc_loc').innerText = data.location || 'غير محدد';
        document.getElementById('vc_doctors').innerText = data.doctors || 'لا يوجد أطباء حالياً';
        new bootstrap.Modal(document.getElementById('viewClinicModal')).show();
    }

    // فتح نافذة تعديل عيادة
    function openEditClinicModal(data) {
        document.getElementById('ec_id').value = data.clinic_id;
        document.getElementById('ec_name').value = data.clinic_name;
        document.getElementById('ec_loc').value = data.location || '';
        new bootstrap.Modal(document.getElementById('editClinicModal')).show();
    }
</script>
</body>
</html>