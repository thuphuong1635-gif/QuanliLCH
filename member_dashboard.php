<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['id_nguoi_dung'])) {
    header("Location: login.php");
    exit();
}

$id_nguoi_dung = $_SESSION['id_nguoi_dung'];

$stmt = $conn->prepare("
    SELECT 
        nd.ho_ten,
        nd.chuc_vu,
        ch.ten_chi_hoi
    FROM NguoiDung nd
    LEFT JOIN ChiHoi ch ON nd.id_chi_hoi = ch.id_chi_hoi
    WHERE nd.id_nguoi_dung = ?
");
$stmt->execute([$id_nguoi_dung]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) die("Không tìm thấy hội viên");

function hienThiChucVu($chuc_vu) {
    switch ($chuc_vu) {
        case 'CHT': return 'Chi hội trưởng';
        case 'CHP': return 'Chi hội phó';
        case 'UVBCH': return 'Ủy viên Ban Chấp hành Liên Chi hội';
        case 'HV':
        default: return 'Hội viên';
    }
}

$chuc_vu_hien_thi = hienThiChucVu($user['chuc_vu']);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Dashboard Hội viên</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',sans-serif;}
body{background:#f8fafc;color:#0f172a;}

/* ===== SIDEBAR ===== */
.sidebar{
    position: fixed;
    top: 0;
    left: 0;

    width: 90px;
    height: 100vh;

    background: linear-gradient(180deg,#ffffff,#e2e8f0);
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 20px 0;
    border-right: 1px solid #e5e7eb;
    z-index: 1000;
}

.sidebar .logo{
    font-size:28px;
    color:#2563eb;
    margin-bottom:40px;
}
.menu{
    display:flex;
    flex-direction:column;
    gap:25px;
}
.menu a{
    width:50px;
    height:50px;
    border-radius:14px;
    display:flex;
    justify-content:center;
    align-items:center;
    color:#64748b;
    text-decoration:none;
    position:relative;
    transition:.3s;
}
.menu a:hover,
.menu a.active{
    background:#2563eb;
    color:white;
}
.menu a span{
    position:absolute;
    left:65px;
    background:#1e293b;
    color:white;
    padding:6px 12px;
    border-radius:8px;
    white-space:nowrap;
    opacity:0;
    pointer-events:none;
    transition:.3s;
}
.menu a:hover span{
    opacity:1;
}

/* ===== MAIN ===== */
.main{
    margin-left: 90px;   /* 👈 QUAN TRỌNG */
    padding: 30px 40px;
}
.topbar{margin-bottom:30px;}
.user-box{
    background:white;
    padding:16px 22px;
    border-radius:16px;
    box-shadow:0 8px 20px rgba(0,0,0,.05);
    display:block; /* Thay inline-block bằng block */
    width:100%;    /* Kéo dài full chiều ngang */
}

.user-box h3{font-size:18px;}
.user-box p{font-size:13px;color:#64748b;}

/* CONTENT */
.section-title{font-size:22px;margin-bottom:20px;}
.cards{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(260px,1fr));
    gap:25px;
}
.card{
    background:white;
    border-radius:20px;
    padding:30px;
    transition:.4s;
    cursor:pointer;
    text-decoration:none;
    color:#0f172a;
    position:relative;
    overflow:hidden;
    box-shadow:0 12px 30px rgba(0,0,0,.06);
}
/* Giữ họa tiết góc trên ô */
.card::after{
    content:'';
    position:absolute;
    top:-60px;
    right:-60px;
    width:120px;
    height:120px;
    background:rgba(37,99,235,0.15);
    border-radius:50%;
}
.card:hover{
    transform:translateY(-10px);
    box-shadow:0 20px 40px rgba(0,0,0,.12);
}
.card i{font-size:42px;margin-bottom:18px;color:#2563eb;}
.card h4{margin-bottom:8px;font-size:18px;}
.card p{font-size:14px;color:#475569;}
</style>
</head>
<body>

<?php include "taskbarhv.php"; ?>

<div class="main">
    <div class="topbar">
        <div class="user-box">
            <h3><?= htmlspecialchars($user['ho_ten']) ?></h3>
            <p>
                <?= htmlspecialchars($chuc_vu_hien_thi) ?><br>
                <span style="font-size:12px;color:#64748b;">
                    <?= htmlspecialchars($user['ten_chi_hoi'] ?? 'Chưa phân Chi hội') ?>
                </span>
            </p>
        </div>
    </div>

    <div class="section-title">Chức năng hội viên</div>

    <div class="cards">
        <a href="thamgia_hoatdong.php" class="card">
            <i class="fa-solid fa-calendar-check"></i>
            <h4>Tham gia hoạt động</h4>
            <p>Đăng ký – theo dõi – điểm danh hoạt động</p>
        </a>

        <a href="xem_thongbao.php" class="card">
            <i class="fa-solid fa-envelope-open-text"></i>
            <h4>Nhận thông báo</h4>
            <p>Xem thông báo từ Chi hội & BCH</p>
        </a>

        <a href="yeucau_hotro.php" class="card">
            <i class="fa-solid fa-life-ring"></i>
            <h4>Yêu cầu hỗ trợ</h4>
            <p>Gửi yêu cầu hỗ trợ – phản hồi</p>
        </a>

        <a href="thongtin_canhan.php" class="card">
            <i class="fa-solid fa-id-card"></i>
            <h4>Thông tin cá nhân</h4>
            <p>Xem & cập nhật hồ sơ hội viên</p>
        </a>
    </div>
</div>
</body>
</html>
