<?php
session_start();
require_once "config.php";

/* 1. KIỂM TRA ĐĂNG NHẬP & QUYỀN QTV */
if (!isset($_SESSION['id_nguoi_dung'])) {
    header("Location: login.php");
    exit();
}

$id_nguoi_dung = $_SESSION['id_nguoi_dung'];

// Lấy thông tin người dùng để hiển thị (tùy chọn)
$stmt = $conn->prepare("SELECT vai_tro FROM NguoiDung WHERE id_nguoi_dung = ?");
$stmt->execute([$id_nguoi_dung]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || $user['vai_tro'] !== 'QTV') {
    header("Location: login.php");
    exit();
}

/* 2. XỬ LÝ DỮ LIỆU THỐNG KÊ (BACKEND) */

// A. Thống kê Chi Hội
$sql_chihoi = "SELECT COUNT(*) as tong_chi_hoi FROM ChiHoi";
$stmt_chihoi = $conn->prepare($sql_chihoi);
$stmt_chihoi->execute();
$stat_chihoi = $stmt_chihoi->fetch(PDO::FETCH_ASSOC);

// B. Thống kê Người Dùng (Tổng, Nam, Nữ, BCH, Hội viên)
$sql_user = "
    SELECT 
        COUNT(*) as tong_nguoi_dung,
        SUM(CASE WHEN gioi_tinh = 'Nam' THEN 1 ELSE 0 END) as tong_nam,
        SUM(CASE WHEN gioi_tinh = 'Nu' THEN 1 ELSE 0 END) as tong_nu,
        SUM(CASE WHEN vai_tro IN ('BCH', 'QTV') OR chuc_vu IN ('CHT', 'CHP', 'UV', 'BCHHSV', 'BCHLCH') THEN 1 ELSE 0 END) as tong_bch,
        SUM(CASE WHEN vai_tro = 'HV' AND chuc_vu = 'HV' THEN 1 ELSE 0 END) as tong_hv
    FROM NguoiDung
";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->execute();
$stat_user = $stmt_user->fetch(PDO::FETCH_ASSOC);

// C. Thống kê Hoạt Động
$sql_hd = "SELECT COUNT(*) as tong_hoat_dong FROM HoatDong";
$stmt_hd = $conn->prepare($sql_hd);
$stmt_hd->execute();
$stat_hd = $stmt_hd->fetch(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Thống Kê Hệ Thống</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
    /* --- CSS GỘP --- */
    :root {
        --primary: #2563eb;
        --secondary: #475569;
        --bg: #f8fafc;
        --card-bg: #ffffff;
        --gradient-1: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        --gradient-2: linear-gradient(135deg, #2af598 0%, #009efd 100%);
        --gradient-3: linear-gradient(135deg, #ff9a9e 0%, #fecfef 99%, #fecfef 100%);
    }

    * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
    body { display: flex; background: var(--bg); color: #1e293b; min-height: 100vh; }

    /* Layout chính */
    .main-content {
        margin-left: 90px;
        flex: 1;
        padding: 30px 40px;
        overflow-y: auto;
    }

    .page-header { margin-bottom: 30px; }
    .page-header h2 { font-size: 24px; font-weight: 700; color: #0f172a; margin-bottom: 5px; }
    .page-header p { color: #64748b; font-size: 14px; }

    /* Grid Layout cho 3 mục thống kê */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 30px;
    }

    /* Card thiết kế chung */
    .stat-card {
        background: var(--card-bg);
        border-radius: 20px;
        padding: 25px;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        position: relative;
        overflow: hidden;
        border: 1px solid #e2e8f0;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 20px 30px -5px rgba(0, 0, 0, 0.1);
    }

    /* Icon trang trí mờ phía sau */
    .bg-icon {
        position: absolute;
        right: -20px;
        bottom: -20px;
        font-size: 120px;
        opacity: 0.05;
        z-index: 0;
        transform: rotate(-15deg);
    }

    /* Header của Card */
    .card-header {
        display: flex;
        align-items: center;
        gap: 15px;
        margin-bottom: 20px;
        position: relative;
        z-index: 1;
    }
    
    .icon-box {
        width: 60px;
        height: 60px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        color: white;
        box-shadow: 0 8px 15px rgba(0,0,0,0.1);
    }

    .card-title h3 { font-size: 18px; font-weight: 600; color: #334155; }
    .card-title span { font-size: 13px; color: #94a3b8; }

    /* Nội dung số liệu */
    .stat-number {
        font-size: 42px;
        font-weight: 800;
        color: #0f172a;
        margin-bottom: 15px;
        position: relative;
        z-index: 1;
    }

    /* Chi tiết bên dưới số liệu */
    .stat-details {
        position: relative;
        z-index: 1;
        padding-top: 15px;
        border-top: 1px dashed #e2e8f0;
    }

    .detail-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 8px;
        font-size: 14px;
        color: #64748b;
    }
    .detail-row span.val { font-weight: 600; color: #334155; }

    /* Màu sắc riêng cho từng loại */
    .type-chihoi .icon-box { background: var(--gradient-1); }
    .type-user .icon-box { background: var(--gradient-2); }
    .type-activity .icon-box { background: var(--gradient-3); }
    
    /* Responsive */
    @media (max-width: 768px) {
        .main-content { padding: 20px; }
        .stats-grid { grid-template-columns: 1fr; }
    }
</style>
</head>
<body>

    <?php include "taskbarqtv.php"; ?>

    <div class="main-content">
        <div class="page-header">
            <h2><i class="fa-solid fa-chart-pie"></i> Báo Cáo Thống Kê</h2>
            <p>Tổng quan số liệu về Chi hội, Nhân sự và Hoạt động của Liên chi hội</p>
        </div>

        <div class="stats-grid">
            
            <div class="stat-card type-chihoi">
                <i class="fa-solid fa-sitemap bg-icon"></i>
                <div class="card-header">
                    <div class="icon-box">
                        <i class="fa-solid fa-sitemap"></i>
                    </div>
                    <div class="card-title">
                        <h3>Chi Hội Trực Thuộc</h3>
                        <span>Quản lý tổ chức</span>
                    </div>
                </div>
                <div class="stat-number">
                    <?= number_format($stat_chihoi['tong_chi_hoi']) ?>
                </div>
                <div class="stat-details">
                    <div class="detail-row">
                        <span>Đơn vị trực thuộc</span>
                        <span class="val">LCH Khoa</span>
                    </div>
                    <div class="detail-row">
                        <span>Trạng thái</span>
                        <span class="val" style="color:green">Đang hoạt động</span>
                    </div>
                </div>
            </div>

            <div class="stat-card type-user">
                <i class="fa-solid fa-users bg-icon"></i>
                <div class="card-header">
                    <div class="icon-box">
                        <i class="fa-solid fa-users"></i>
                    </div>
                    <div class="card-title">
                        <h3>Người Dùng</h3>
                        <span>Hội viên & BCH</span>
                    </div>
                </div>
                <div class="stat-number">
                    <?= number_format($stat_user['tong_nguoi_dung']) ?>
                </div>
                <div class="stat-details">
                    <div class="detail-row">
                        <span><i class="fa-solid fa-user-tie"></i> Ban chấp hành</span>
                        <span class="val"><?= number_format($stat_user['tong_bch']) ?></span>
                    </div>
                    <div class="detail-row">
                        <span><i class="fa-solid fa-user"></i> Hội viên</span>
                        <span class="val"><?= number_format($stat_user['tong_hv']) ?></span>
                    </div>
                    <div style="margin-top:5px; height:1px; background:#f1f5f9; margin-bottom:5px;"></div>
                    <div class="detail-row">
                        <span>Nam / Nữ</span>
                        <span class="val"><?= $stat_user['tong_nam'] ?> / <?= $stat_user['tong_nu'] ?></span>
                    </div>
                </div>
            </div>

            <div class="stat-card type-activity">
                <i class="fa-solid fa-calendar-check bg-icon"></i>
                <div class="card-header">
                    <div class="icon-box">
                        <i class="fa-solid fa-bullhorn"></i>
                    </div>
                    <div class="card-title">
                        <h3>Hoạt Động</h3>
                        <span>Phong trào & Sự kiện</span>
                    </div>
                </div>
                <div class="stat-number">
                    <?= number_format($stat_hd['tong_hoat_dong']) ?>
                </div>
                <div class="stat-details">
                    <div class="detail-row">
                        <span>Tổng số sự kiện</span>
                        <span class="val">Đã tổ chức</span>
                    </div>
                    <div class="detail-row">
                        <span>Quy mô</span>
                        <span class="val">Cấp Khoa/Trường</span>
                    </div>
                </div>
            </div>

        </div>
    </div>

</body>
</html>