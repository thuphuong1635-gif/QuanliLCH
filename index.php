<?php
session_start();
require_once 'config.php'; // Kết nối CSDL để lấy số liệu (nếu cần)

// Kiểm tra xem đã đăng nhập chưa
$is_logged_in = isset($_SESSION['user_id']);
$user_name = $is_logged_in ? $_SESSION['user_name'] : '';
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liên Chi Hội Khoa Sư phạm</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">

    <style>
        body {
            font-family: 'Nunito', sans-serif; /* Áp dụng font mới */
            background-color: #f0f2f5;
            color: #333;
        }

        /* Navbar kính mờ */
        .navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 15px rgba(0,0,0,0.05);
        }
        .navbar-brand {
            font-weight: 800;
            color: #0d6efd !important;
            font-size: 1.5rem;
        }

        /* Hero Section (Phần đầu trang) */
        .hero-section {
            background: linear-gradient(120deg, #2980b9, #8e44ad); /* Màu gradient tím xanh thời thượng */
            color: white;
            padding: 100px 0 80px;
            position: relative;
            overflow: hidden;
            border-radius: 0 0 50px 50px;
        }
        
        /* Hiệu ứng bong bóng trang trí nền */
        .hero-section::before {
            content: '';
            position: absolute;
            top: -50px; right: -50px;
            width: 300px; height: 300px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
        }
        .hero-section::after {
            content: '';
            position: absolute;
            bottom: -50px; left: -50px;
            width: 200px; height: 200px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
        }

        .hero-btn {
            background: white;
            color: #2980b9;
            font-weight: 700;
            padding: 12px 35px;
            border-radius: 50px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            transition: all 0.3s;
        }
        .hero-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.3);
            background: #fff;
            color: #8e44ad;
        }

        /* Cards tính năng */
        .feature-box {
            background: white;
            border-radius: 20px;
            padding: 30px;
            border: none;
            transition: all 0.3s ease;
            height: 100%;
            position: relative;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }
        .feature-box:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }
        .icon-circle {
            width: 60px; height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 20px;
        }
        
        /* Màu riêng cho từng icon */
        .bg-blue-light { background: #e3f2fd; color: #0d6efd; }
        .bg-green-light { background: #e8f5e9; color: #198754; }
        .bg-orange-light { background: #fff3e0; color: #fd7e14; }

        /* Thống kê số liệu */
        .stat-card {
            background: linear-gradient(135deg, #0d6efd, #0dcaf0);
            color: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-light fixed-top">
        <div class="container">
            <a class="navbar-brand" href="#"><i class="bi bi-mortarboard-fill"></i> HỆ THỐNG QUẢN LÍ LIÊN CHI HỘI KHOA SƯ PHẠM</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                <ul class="navbar-nav align-items-center">
                    <li class="nav-item"><a class="nav-link fw-bold" href="#">Trang chủ</a></li>
                    <li class="nav-item ms-3">
                        <?php if ($is_logged_in): ?>
                            <div class="dropdown">
                                <button class="btn btn-outline-primary dropdown-toggle rounded-pill px-4" type="button" data-bs-toggle="dropdown">
                                    Xin chào, <b><?php echo htmlspecialchars($user_name); ?></b>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="dashboard.php">Vào trang quản trị</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item text-danger" href="logout.php">Đăng xuất</a></li>
                                </ul>
                            </div>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-primary rounded-pill px-4 shadow-sm">
                                <i class="bi bi-box-arrow-in-right"></i> Đăng nhập
                            </a>
                        <?php endif; ?>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <header class="hero-section text-center">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <span class="badge bg-light text-primary rounded-pill px-3 py-2 mb-3 shadow-sm">
                        <i class="bi bi-stars"></i> Hệ thống Quản lí Liên Chi hội
                    </span>
                    <h1 class="display-4 fw-bolder mb-3">Kết Nối Sinh Viên & <br>Nâng Tầm Hoạt Động Hội</h1>
                    <p class="lead mb-4" style="opacity: 0.9;">
                        Nền tảng số hóa giúp quản lý hồ sơ, đăng ký sự kiện và theo dõi điểm rèn luyện một cách thông minh, nhanh chóng và chính xác.
                    </p>
                    
                    <div class="d-flex justify-content-center gap-3">
                        <?php if (!$is_logged_in): ?>
                            <a href="login.php" class="btn hero-btn btn-lg">
                                Tham gia ngay <i class="bi bi-arrow-right"></i>
                            </a>
                        <?php else: ?>
                             <a href="dashboard.php" class="btn hero-btn btn-lg">
                                Vào Dashboard <i class="bi bi-speedometer2"></i>
                            </a>
                        <?php endif; ?>
                        <a href="#features" class="btn btn-outline-light btn-lg rounded-pill px-4" style="border-width: 2px;">
                            Tìm hiểu thêm
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="container mt-n5" style="margin-top: -40px; position: relative; z-index: 10;">
        <div class="row g-4 justify-content-center">
            <div class="col-md-3 col-6">
                <div class="stat-card shadow">
                    <h2 class="fw-bold mb-0">2,300+</h2>
                    <small>Hội viên</small>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card shadow" style="background: linear-gradient(135deg, #198754, #20c997);">
                    <h2 class="fw-bold mb-0">50+</h2>
                    <small>Hoạt động/Năm</small>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="stat-card shadow" style="background: linear-gradient(135deg, #fd7e14, #ffc107);">
                    <h2 class="fw-bold mb-0">98%</h2>
                    <small>Tích cực</small>
                </div>
            </div>
        </div>
    </div>

    <section id="features" class="py-5 mt-5">
        <div class="container">
            <div class="text-center mb-5">
                <h6 class="text-primary fw-bold text-uppercase">Tính năng nổi bật</h6>
                <h2 class="fw-bold">Tại sao nên sử dụng hệ thống?</h2>
            </div>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="feature-box">
                        <div class="icon-circle bg-blue-light">
                            <i class="bi bi-calendar-check"></i>
                        </div>
                        <h4>Đăng Ký Hoạt Động</h4>
                        <p class="text-muted">Xem danh sách hoạt động sắp diễn ra và đăng ký tham gia chỉ với 1 cú click chuột.</p>
                        <a href="#" class="text-decoration-none fw-bold">Xem chi tiết &rarr;</a>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-box">
                        <div class="icon-circle bg-green-light">
                            <i class="bi bi-person-vcard"></i>
                        </div>
                        <h4>Hồ Sơ Điện Tử</h4>
                        <p class="text-muted">Lưu trữ thông tin cá nhân, quá trình phấn đấu và lịch sử tham gia phong trào.</p>
                        <a href="#" class="text-decoration-none fw-bold text-success">Xem chi tiết &rarr;</a>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="feature-box">
                        <div class="icon-circle bg-orange-light">
                            <i class="bi bi-trophy"></i>
                        </div>
                        <h4>Nhận thông báo</h4>
                        <p class="text-muted">Nhận thông báo sớm nhất từ BCH Liên Chi hội, yêu cầu hỗ trợ khi cần thiết</p>
                        <a href="#" class="text-decoration-none fw-bold text-warning">Xem chi tiết &rarr;</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="bg-white py-4 mt-5 border-top">
        <div class="container text-center">
            <p class="mb-0 text-muted">© 2026 Hệ thống Quản lý Liên Chi Hội. Phát triển bởi <strong>Nguyễn Quang Huy - Nguyễn Thị Phương Hoàn - Hoàng Diệp Khang - Nguyễn Hoàng Ksơr - Nguyễn Thị Phu Phương</strong>.</p>
            <small class="text-muted">Lớp Sư phạm Tin học K46 - Khoa Sư phạm - Trường Đại học Quy Nhơn</small>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>