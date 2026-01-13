<?php
session_start();
require_once "config.php";

/* ===== 1. KIỂM TRA ĐĂNG NHẬP & QUYỀN BCH ===== */
if (!isset($_SESSION['id_nguoi_dung'])) {
    header("Location: login.php");
    exit();
}

// Kiểm tra quyền (BCH mới được vào)
$stmt = $conn->prepare("SELECT vai_tro FROM NguoiDung WHERE id_nguoi_dung = ?");
$stmt->execute([$_SESSION['id_nguoi_dung']]);
$user_check = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user_check || $user_check['vai_tro'] !== 'BCH') {
    header("Location: login.php"); // Hoặc trang index
    exit();
}

/* ===== 2. TÍNH TOÁN SỐ LIỆU TỔNG QUAN ===== */
try {
    // 1. Thống kê Hoạt động (Đếm tổng số)
    $sql_hd = "SELECT COUNT(*) FROM HoatDong";
    $count_hd = $conn->query($sql_hd)->fetchColumn();

    // 2. Thống kê Chi hội (Đếm tổng số)
    $sql_ch = "SELECT COUNT(*) FROM ChiHoi";
    $count_ch = $conn->query($sql_ch)->fetchColumn();

    // 3. Thống kê Văn kiện/Tài liệu (Đếm tổng số)
    $sql_tl = "SELECT COUNT(*) FROM TaiLieu";
    $count_tl = $conn->query($sql_tl)->fetchColumn();

} catch (PDOException $e) {
    die("Lỗi kết nối CSDL: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thống Kê Tổng Quan - BCH</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        /* --- RESET & BASIC --- */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { display: flex; background: #f1f5f9; color: #0f172a; min-height: 100vh; }
        
        /* --- LAYOUT --- */
        .main-content {
            margin-left: 90px; /* Chừa chỗ cho Taskbar */
            flex: 1;
            padding: 40px;
        }

        .page-header { margin-bottom: 40px; }
        .page-header h2 { font-size: 26px; font-weight: 700; color: #1e293b; margin-bottom: 5px; }
        .page-header p { color: #64748b; font-size: 15px; }

        /* --- GRID CONTAINER --- */
        .stats-grid {
            display: grid;
            /* Tự động chia cột, mỗi cột tối thiểu 300px */
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }

        /* --- CARD STYLE --- */
        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            text-decoration: none; /* Bỏ gạch chân link */
            color: inherit;
            box-shadow: 0 10px 20px rgba(0,0,0,0.03);
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            height: 200px;
        }

        /* Hover Effect: Nổi lên và đổi màu viền */
        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 30px rgba(0,0,0,0.08);
            border-color: currentColor; 
        }

        /* Icon lớn mờ nền */
        .stat-card i.bg-icon {
            position: absolute;
            right: -20px;
            bottom: -20px;
            font-size: 100px;
            opacity: 0.1;
            transform: rotate(-15deg);
            transition: 0.3s;
        }
        .stat-card:hover i.bg-icon {
            transform: rotate(0deg) scale(1.1);
            opacity: 0.15;
        }

        /* Icon nhỏ tiêu đề */
        .card-icon-small {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            margin-bottom: 15px;
        }

        /* Nội dung chữ */
        .card-title {
            font-size: 16px;
            font-weight: 600;
            color: #64748b;
            margin-bottom: 5px;
        }
        .card-number {
            font-size: 32px;
            font-weight: 800;
            color: #0f172a;
        }

        /* Nút giả "Xem chi tiết" */
        .view-detail {
            margin-top: auto;
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
            opacity: 0.8;
        }
        .stat-card:hover .view-detail {
            text-decoration: underline;
            opacity: 1;
        }

        /* --- MÀU SẮC RIÊNG BIỆT --- */
        
        /* 1. Hoạt động (Xanh dương) */
        .card-hd { color: #2563eb; }
        .card-hd .card-icon-small { background: #eff6ff; color: #2563eb; }

        /* 2. Chi hội (Xanh lá) */
        .card-ch { color: #16a34a; }
        .card-ch .card-icon-small { background: #dcfce7; color: #16a34a; }

        /* 3. Văn kiện (Tím) */
        .card-vk { color: #9333ea; }
        .card-vk .card-icon-small { background: #f3e8ff; color: #9333ea; }

    </style>
</head>
<body>

    <?php include "taskbarbch.php"; ?>

    <div class="main-content">
        <div class="page-header">
            <h2>Thống Kê & Báo Cáo</h2>
            <p>Chọn một danh mục để xem báo cáo chi tiết</p>
        </div>

        <div class="stats-grid">

            <a href="thongke_hoatdong.php" class="stat-card card-hd">
                <i class="fa-solid fa-calendar-check bg-icon"></i>
                <div>
                    <div class="card-icon-small"><i class="fa-solid fa-chart-line"></i></div>
                    <div class="card-title">Thống kê Hoạt Động</div>
                    <div class="card-number"><?= number_format($count_hd) ?></div>
                </div>
                <div class="view-detail">Xem chi tiết <i class="fa-solid fa-arrow-right"></i></div>
            </a>

            <a href="thongke_chihoi.php" class="stat-card card-ch">
                <i class="fa-solid fa-users bg-icon"></i>
                <div>
                    <div class="card-icon-small"><i class="fa-solid fa-sitemap"></i></div>
                    <div class="card-title">Thống kê Chi Hội</div>
                    <div class="card-number"><?= number_format($count_ch) ?></div>
                </div>
                <div class="view-detail">Xem báo cáo nhân sự <i class="fa-solid fa-arrow-right"></i></div>
            </a>

            <a href="thongke_vankien.php" class="stat-card card-vk">
                <i class="fa-solid fa-folder-open bg-icon"></i>
                <div>
                    <div class="card-icon-small"><i class="fa-solid fa-file-contract"></i></div>
                    <div class="card-title">Thống kê Văn Kiện</div>
                    <div class="card-number"><?= number_format($count_tl) ?></div>
                </div>
                <div class="view-detail">Tra cứu văn bản <i class="fa-solid fa-arrow-right"></i></div>
            </a>

        </div>
    </div>

</body>
</html>