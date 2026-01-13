<?php
session_start();
require_once "config.php";

/* ===== 1. KIỂM TRA ĐĂNG NHẬP ===== */
if (!isset($_SESSION['id_nguoi_dung'])) {
    // header("Location: login.php");
}

/* ===== 2. LẤY ID TỪ URL ===== */
$id = isset($_GET['id']) ? $_GET['id'] : '';

if (!$id) {
    die("Không tìm thấy ID hội viên!");
}

/* ===== 3. TRUY VẤN DỮ LIỆU ===== */
try {
    // JOIN bảng ChiHoi để lấy tên chi hội
    $sql = "SELECT nd.*, ch.ten_chi_hoi 
            FROM NguoiDung nd 
            LEFT JOIN ChiHoi ch ON nd.id_chi_hoi = ch.id_chi_hoi 
            WHERE nd.id_nguoi_dung = :id";
            
    $stmt = $conn->prepare($sql);
    $stmt->execute([':id' => $id]);
    $hv = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$hv) {
        die("<div style='text-align:center; padding:40px; color:#64748b;'>Hội viên không tồn tại.<br><a href='javascript:history.back()'>Quay lại</a></div>");
    }
} catch (PDOException $e) {
    die("Lỗi kết nối: " . $e->getMessage());
}

/* ===== HÀM HỖ TRỢ HIỂN THỊ ===== */
function showData($data, $key) {
    if (isset($data[$key]) && $data[$key] !== null && $data[$key] !== '') {
        return htmlspecialchars($data[$key]);
    }
    return '<span style="color:#cbd5e1; font-style:italic">Chưa cập nhật</span>';
}

function formatDate($data, $key) {
    if (isset($data[$key]) && $data[$key] && $data[$key] != '0000-00-00') {
        return date("d/m/Y", strtotime($data[$key]));
    }
    return '<span style="color:#cbd5e1; font-style:italic">Chưa cập nhật</span>';
}

/* ===== HÀM MAP CHỨC VỤ (Đồng bộ với ENUM mới) ===== */
function getChucVuLabel($code) {
    $map = [
        'CHT' => 'Chi hội trưởng',
        'CHP' => 'Chi hội phó',
        'UV' => 'Ủy viên BCH',
        'BCHHSV' => 'BCH Hội Sinh viên',
        'BCHLCH' => 'BCH Liên Chi hội',
        'HV' => 'Hội viên'
    ];
    return $map[$code] ?? 'Hội viên';
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Hồ sơ: <?= htmlspecialchars($hv['ho_ten']) ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    :root { --primary: #2563eb; --bg-body: #f8fafc; --bg-card: #ffffff; --text-main: #1e293b; --text-muted: #64748b; --border: #e2e8f0; --input-readonly: #f1f5f9; }
    * { margin:0; padding:0; box-sizing:border-box; font-family:'Inter', sans-serif; }
    body { display:flex; background:var(--bg-body); color:var(--text-main); min-height:100vh; }
    .main { margin-left: 90px; flex: 1; padding: 40px; }
    .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
    .page-title h2 { font-size: 24px; font-weight: 800; color: #0f172a; }
    .btn-back { text-decoration: none; color: var(--text-main); font-weight: 600; font-size: 14px; display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; border-radius: 8px; background: white; border: 1px solid var(--border); transition:0.2s; }
    .btn-back:hover { border-color: var(--primary); color: var(--primary); }
    .card { background: var(--bg-card); padding: 40px; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); max-width: 1000px; margin: 0 auto; }
    .section-title { font-size: 15px; font-weight: 700; color: var(--primary); text-transform: uppercase; border-bottom: 2px solid #f1f5f9; padding-bottom: 10px; margin-bottom: 25px; margin-top: 35px; } .section-title:first-child { margin-top: 0; }
    .form-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; }
    @media (max-width: 768px) { .form-grid { grid-template-columns: 1fr; } }
    .form-group label { display: block; font-size: 13px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px; }
    .data-field { width: 100%; padding: 12px 16px; background: var(--input-readonly); border-radius: 8px; font-size: 14px; color: #334155; font-weight: 500; min-height: 46px; display: flex; align-items: center; border: 1px solid transparent; }
    .col-2 { grid-column: span 2; } .full-width { grid-column: 1 / -1; }
    
    /* BADGE CHỨC VỤ */
    .role-badge { padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 700; text-transform: uppercase; display: inline-block; }
    .role-lead { background: #fee2e2; color: #dc2626; } /* CHT, CHP... */
    .role-mem { background: #dbeafe; color: #1e40af; } /* HV */
</style>
</head>
<body>
<?php include "taskbarbch.php"; ?>
<div class="main">
    <div class="top-bar">
        <div class="page-title">
            <h2>Hồ sơ chi tiết</h2>
            <p><i class="fa-solid fa-lock"></i> Ban Chấp hành (Chế độ xem)</p>
        </div>
        <a href="javascript:history.back()" class="btn-back"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    </div>

    <div class="card">
        <div class="section-title"><i class="fa-regular fa-user"></i> Thông tin cá nhân</div>
        <div class="form-grid">
            <div class="form-group col-2"><label>Họ và tên</label><div class="data-field" style="font-weight: 700; font-size: 16px;"><?= showData($hv, 'ho_ten') ?></div></div>
            <div class="form-group"><label>Mã số (ID)</label><div class="data-field" style="font-family: monospace; font-weight: 700;"><?= showData($hv, 'id_nguoi_dung') ?></div></div>
            
            <div class="form-group"><label>Ngày sinh</label><div class="data-field"><?= formatDate($hv, 'ngay_sinh') ?></div></div>
            <div class="form-group"><label>Giới tính</label><div class="data-field"><?= showData($hv, 'gioi_tinh') ?></div></div>
            <div class="form-group"><label>Dân tộc</label><div class="data-field"><?= showData($hv, 'dan_toc') ?></div></div>
            

            <div class="form-group col-2"><label>Email</label><div class="data-field"><?= showData($hv, 'email') ?></div></div>
        </div>
        
        <div class="section-title"><i class="fa-solid fa-location-dot"></i> Thông tin Cư trú</div>
        <div class="form-grid">
            <div class="form-group full-width"><label>Quê quán</label><div class="data-field"><?= showData($hv, 'que_quan') ?></div></div>
            <div class="form-group full-width"><label>Thường trú</label><div class="data-field"><?= showData($hv, 'thuong_tru') ?></div></div>
        </div>

        <div class="section-title"><i class="fa-solid fa-users-rectangle"></i> Thông tin Tổ chức</div>
        <div class="form-grid">
            <div class="form-group col-2">
                <label>Chi hội sinh hoạt</label>
                <div class="data-field" style="color:#0369a1; background:#e0f2fe; font-weight:600;">
                    <?= showData($hv, 'ten_chi_hoi') ?>
                </div>
            </div>
            
            <div class="form-group">
                <label>Chức vụ</label>
                <div class="data-field">
                    <?php 
                        $chuc_vu = $hv['chuc_vu'] ?? 'HV';
                        $label = getChucVuLabel($chuc_vu);
                        // Tô màu đỏ cho cán bộ, xanh cho hội viên
                        if(in_array($chuc_vu, ['CHT', 'CHP', 'UV', 'BCHHSV', 'BCHLCH'])) {
                            echo '<span class="role-badge role-lead">'.$label.'</span>';
                        } else {
                            echo '<span class="role-badge role-mem">'.$label.'</span>';
                        }
                    ?>
                </div>
            </div>
            
            <div class="form-group full-width">
                <label>Trình độ văn hóa</label>
                <div class="data-field">
                    <i class="fa-solid fa-graduation-cap" style="margin-right: 8px; color: #64748b;"></i>
                    <?= showData($hv, 'trinh_do_van_hoa') ?>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>