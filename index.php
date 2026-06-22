<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نظام العيادة الذكي</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;600;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Cairo', sans-serif;
            background-color: #f8f9fa;
        }
        /* خلفية Hero عصرية وجذابة تعتمد على ألوان الرعاية الطبية */
        .hero { 
            background: linear-gradient(135deg, #1e3c72, #2a5298); 
            color: white; 
            padding: 120px 0;
            border-bottom-left-radius: 50px;
            border-bottom-right-radius: 50px;
        }
        .card-custom { 
            border: none;
            border-radius: 20px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.08); 
            background: white;
            transition: transform 0.3s ease;
        }
        .card-custom:hover {
            transform: translateY(-5px);
        }
        .btn-custom {
            padding: 12px;
            font-weight: 600;
            border-radius: 10px;
            transition: all 0.3s ease;
        }
        .btn-guest {
            background-color: #1abc9c;
            color: white;
            border: none;
        }
        .btn-guest:hover {
            background-color: #16a085;
            color: white;
        }
        .navbar-brand {
            color: #1e3c72 !important;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm py-3">
    <div class="container">
        <a class="navbar-brand fw-bold fs-4" href="#">🏥 عيادتي الرقمية</a>
    </div>
</nav>

<header class="hero text-center shadow-sm">
    <div class="container">
        <h1 class="display-4 fw-bold mb-3">أهلاً بك في نظام العيادة الذكي</h1>
        <p class="lead opacity-75 max-width-600 mx-auto">نظام متكامل ومترابط لإدارة العيادات، حجوزات المرضى، وجدولة المواعيد بكل سهولة واحترافية.</p>
    </div>
</header>

<section class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card card-custom p-4 p-md-5 text-center">
                <h4 class="mb-4 fw-bold text-secondary">البوابة الرقمية</h4>
                <div class="d-grid gap-3">
                    <a href="book_appointment.php" class="btn btn-custom btn-guest btn-lg">📅 حجز موعد مباشر (بدون حساب)</a>
                    
                    <hr class="my-2 opacity-25">
                    
                    <a href="login.php" class="btn btn-primary btn-custom btn-lg">تسجيل الدخول (Log In)</a>
                    <a href="signup.php" class="btn btn-outline-primary btn-custom btn-lg">إنشاء حساب مريض (Sign Up)</a>
                </div>
                
                <hr class="my-4 opacity-25">
                <p class="small text-muted mb-0">نظام محمي ومتصل بقاعدة البيانات الذكية لمركزك الطبي</p>
            </div>
        </div>
    </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>