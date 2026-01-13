<?php
session_start();
require_once "config.php";

/* 1. KIỂM TRA ĐĂNG NHẬP */
if (!isset($_SESSION['id_nguoi_dung'])) {
    header("Location: login.php");
    exit();
}

/* 2. LẤY ID TỪ SESSION */
$my_id = $_SESSION['id_nguoi_dung'];

/* 3. TRUY VẤN DỮ LIỆU CÁ NHÂN */
try {
    $sql = "SELECT nd.*, ch.ten_chi_hoi 
            FROM NguoiDung nd 
            LEFT JOIN ChiHoi ch ON nd.id_chi_hoi = ch.id_chi_hoi 
            WHERE nd.id_nguoi_dung = :id";
            
    $stmt = $conn->prepare($sql);
    $stmt->execute([':id' => $my_id]);
    $me = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$me) die("Không tìm thấy thông tin tài khoản.");
} catch (PDOException $e) {
    die("Lỗi kết nối: " . $e->getMessage());
}

/* 4. HÀM HỖ TRỢ HIỂN THỊ */
function showVal($val) { return ($val !== null && $val !== '') ? htmlspecialchars($val) : ''; }
function formatDate($date) { return ($date && $date != '0000-00-00') ? date("d/m/Y", strtotime($date)) : ''; }
function getChucVuLabel($code) {
    $map = ['CHT'=>'Chi hội trưởng', 'CHP'=>'Chi hội phó', 'UV'=>'Ủy viên BCH', 'HV'=>'Hội viên'];
    return $map[$code] ?? 'Hội viên';
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Thông tin cá nhân | <?= showVal($me['ho_ten']) ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    :root { --primary: #2563eb; --bg-body: #f8fafc; --bg-card: #ffffff; --text-main: #1e293b; --text-muted: #64748b; --border: #e2e8f0; --input-readonly: #f8fafc; }
    * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI', sans-serif; }
    body { background:var(--bg-body); color:var(--text-main); min-height:100vh; }
    
    /* --- CSS SIDEBAR --- */
    .sidebar {
        position: fixed; top: 0; left: 0;
        width: 90px; height: 100vh;
        background: linear-gradient(180deg,#ffffff,#e2e8f0);
        display: flex; flex-direction: column; align-items: center;
        padding: 20px 0; border-right: 1px solid #e5e7eb; z-index: 1000;
    }
    .sidebar .logo { font-size:28px; color:#2563eb; margin-bottom:40px; }
    .menu { display:flex; flex-direction:column; gap:25px; }
    .menu a {
        width:50px; height:50px; border-radius:14px;
        display:flex; justify-content:center; align-items:center;
        color:#64748b; text-decoration:none; position:relative; transition:.3s;
    }
    .menu a:hover, .menu a.active { background:#2563eb; color:white; }
    .menu a span {
        position:absolute; left:65px; background:#1e293b; color:white;
        padding:6px 12px; border-radius:8px; white-space:nowrap;
        opacity:0; pointer-events:none; transition:.3s; font-size: 14px;
    }
    .menu a:hover span { opacity:1; }

    /* --- MAIN CONTENT --- */
    .main { margin-left: 90px; padding: 40px; }
    
    .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
    .page-title h2 { font-size: 24px; font-weight: 800; color: #0f172a; }
    
    .card { background: var(--bg-card); padding: 40px; border-radius: 16px; box-shadow: 0 8px 20px rgba(0,0,0,.05); max-width: 1000px; margin: 0 auto; border: 1px solid var(--border); }

    .section-title { 
        font-size: 16px; font-weight: 700; color: var(--primary); text-transform: uppercase; 
        border-bottom: 2px solid #f1f5f9; padding-bottom: 10px; margin-bottom: 25px; margin-top: 35px; 
        display:flex; align-items:center; gap:8px;
    } 
    .section-title:first-child { margin-top: 0; }

    .form-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; }
    .col-2 { grid-column: span 2; } 
    .full-width { grid-column: 1 / -1; }

    .form-group label { display: block; font-size: 13px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px; }
    
    .data-field { 
        width: 100%; padding: 12px 16px; 
        background: var(--input-readonly);
        border: 1px solid var(--border); border-radius: 8px; 
        font-size: 14px; color: #334155; font-weight: 500; 
        outline: none; cursor: default;
    }
    
    .highlight-text { color: var(--primary); font-weight: 700; background: #eff6ff; border-color: #dbeafe; }
</style>
</head>
<body>

<?php include "taskbarhv.php"; ?> 

<div class="main">
    <div class="top-bar">
        <div class="page-title">
            <h2>Hồ sơ cá nhân</h2>
            <p style="color:#64748b; font-size:14px; margin-top:5px;">Thông tin lưu trữ trên hệ thống</p>
        </div>
        
        <a href="index.php" style="text-decoration:none; color:#64748b; font-weight:600; display:flex; align-items:center; gap:5px;">
            <i class="fa-solid fa-arrow-left"></i> Quay lại
        </a>
    </div>

    <div class="card">
        <div class="section-title"><i class="fa-regular fa-user"></i> Thông tin cơ bản</div>
        <div class="form-grid">
            <div class="form-group col-2">
                <label>Họ và tên</label>
                <div class="data-field highlight-text" style="font-size: 16px;"><?= showVal($me['ho_ten']) ?></div>
            </div>
            <div class="form-group">
                <label>Mã số sinh viên (ID)</label>
                <div class="data-field" style="font-family: monospace; font-weight: 700;"><?= showVal($me['id_nguoi_dung']) ?></div>
            </div>
            
            <div class="form-group">
                <label>Ngày sinh</label>
                <div class="data-field"><?= formatDate($me['ngay_sinh']) ?></div>
            </div>
            <div class="form-group">
                <label>Giới tính</label>
                <div class="data-field"><?= showVal($me['gioi_tinh']) ?></div>
            </div>
            <div class="form-group">
                <label>Dân tộc</label>
                <div class="data-field"><?= showVal($me['dan_toc']) ?></div>
            </div>
            
            <div class="form-group col-2">
                <label>Email liên hệ</label>
                <div class="data-field"><?= showVal($me['email']) ?></div>
            </div>
            </div>
        
        <div class="section-title"><i class="fa-solid fa-house-user"></i> Địa chỉ & Cư trú</div>
        <div class="form-grid">
            <div class="form-group full-width">
                <label>Quê quán</label>
                <div class="data-field"><?= showVal($me['que_quan']) ?></div>
            </div>
            <div class="form-group full-width">
                <label>Hộ khẩu thường trú</label>
                <div class="data-field"><?= showVal($me['thuong_tru']) ?></div>
            </div>
        </div>

        <div class="section-title"><i class="fa-solid fa-users-rectangle"></i> Thông tin Tổ chức</div>
        <div class="form-grid">
            <div class="form-group col-2">
                <label>Sinh hoạt tại Chi hội</label>
                <div class="data-field" style="color:#0369a1; background:#e0f2fe; border-color:#bae6fd; font-weight:700;">
                    <?= showVal($me['ten_chi_hoi']) ?>
                </div>
            </div>
            
            <div class="form-group">
                <label>Chức vụ</label>
                <div class="data-field" style="font-weight: 700; color: #b45309; background: #fffbeb;">
                    <?= getChucVuLabel($me['chuc_vu']) ?>
                </div>
            </div>
            
            <div class="form-group full-width">
                <label>Trình độ văn hóa</label>
                <div class="data-field"><?= showVal($me['trinh_do_van_hoa']) ?></div>
            </div>
        </div>
    </div>
</div>
</body>
</html>