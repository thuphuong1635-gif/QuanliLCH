<?php
session_start();
require_once "config.php";

// --- CẤU HÌNH ĐUÔI EMAIL ---
$duoi_email = "@student.quy.edu.vn"; // Sửa đuôi email trường bạn tại đây

// 1. LẤY ID TỪ URL
$id = isset($_GET['id']) ? $_GET['id'] : '';
if (!$id) {
    die("Không tìm thấy ID hội viên!");
}

// 2. XỬ LÝ LƯU DỮ LIỆU
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Lấy dữ liệu từ form
    $ho_ten = $_POST['ho_ten'];
    $ngay_sinh = $_POST['ngay_sinh'];
    $gioi_tinh = $_POST['gioi_tinh'];
    $dan_toc = $_POST['dan_toc'];
 
    
    // TỰ ĐỘNG CHUẨN HÓA EMAIL THEO ID (Không lấy từ form để tránh sai lệch)
    $email = $id . $duoi_email;

    // Đã bỏ lấy dữ liệu CCCD tại đây

    $que_quan = $_POST['que_quan'];
    $thuong_tru = $_POST['thuong_tru'];
    $id_chi_hoi = $_POST['id_chi_hoi'];
    $chuc_vu = $_POST['chuc_vu'];
    $trinh_do = $_POST['trinh_do_van_hoa'];

    // Câu lệnh Update (Đã bỏ các trường cccd, ngay_cap_cccd, noi_cap_cccd)
    $sql = "UPDATE NguoiDung SET 
            ho_ten = ?, ngay_sinh = ?, gioi_tinh = ?, dan_toc = ?,
             email = ?, 
            que_quan = ?, thuong_tru = ?, id_chi_hoi = ?, chuc_vu = ?, 
            trinh_do_van_hoa = ?
            WHERE id_nguoi_dung = ?";
    
    try {
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $ho_ten, $ngay_sinh, $gioi_tinh, $dan_toc, 
            $email, 
            $que_quan, $thuong_tru, $id_chi_hoi, $chuc_vu, 
            $trinh_do, $id
        ]);
        echo "<script>alert('Lưu thay đổi thành công! Email đã được chuẩn hóa.'); window.location.href=window.location.href;</script>";
    } catch(PDOException $e) {
        echo "<script>alert('Lỗi: " . $e->getMessage() . "');</script>";
    }
}

// 3. LẤY THÔNG TIN HỘI VIÊN
$stmt = $conn->prepare("SELECT * FROM NguoiDung WHERE id_nguoi_dung = ?");
$stmt->execute([$id]);
$hv = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$hv) die("Hội viên không tồn tại.");

// 4. LẤY DANH SÁCH CHI HỘI
$dsChiHoi = $conn->query("SELECT * FROM ChiHoi ORDER BY ten_chi_hoi ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Chỉnh sửa: <?= htmlspecialchars($hv['ho_ten']) ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
    :root {
        --primary: #2563eb;
        --bg-body: #f8fafc;
        --bg-card: #ffffff;
        --text-main: #1e293b;
        --text-muted: #64748b;
        --border: #e2e8f0;
    }
    * { margin:0; padding:0; box-sizing:border-box; font-family:'Inter', sans-serif; }
    body { display:flex; background:var(--bg-body); color:var(--text-main); min-height:100vh; }
    
    /* MAIN CONTENT */
    .main { 
        margin-left: 90px; 
        flex: 1; 
        padding: 40px; 
        width: calc(100% - 90px);
    }

    /* HEADER */
    .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
    .page-title h2 { font-size: 24px; font-weight: 800; color: #0f172a; }
    .page-title p { color: var(--text-muted); font-size: 14px; margin-top: 4px; }
    
    .btn-back {
        text-decoration: none; color: var(--text-main); font-weight: 600; font-size: 14px;
        display: inline-flex; align-items: center; gap: 8px; padding: 10px 20px; 
        border-radius: 10px; background: white; border: 1px solid var(--border); transition:0.2s;
    }
    .btn-back:hover { background: #f1f5f9; }

    /* CARD FORM */
    .card {
        background: var(--bg-card); padding: 40px; border-radius: 16px;
        box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); max-width: 1000px; margin: 0 auto;
    }

    .section-title {
        font-size: 15px; font-weight: 700; color: var(--primary); text-transform: uppercase;
        letter-spacing: 0.5px; border-bottom: 2px solid #f1f5f9; padding-bottom: 10px; 
        margin-bottom: 25px; margin-top: 35px; display: flex; align-items: center; gap: 8px;
    }
    .section-title:first-child { margin-top: 0; }

    /* GRID LAYOUT */
    .form-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; }
    .col-2 { grid-column: span 2; }
    .full-width { grid-column: 1 / -1; }

    /* INPUT STYLES */
    .form-group label { display: block; font-size: 13px; font-weight: 600; color: var(--text-muted); margin-bottom: 8px; }
    
    .form-control {
        width: 100%; padding: 12px 16px; border-radius: 8px; font-size: 14px;
        border: 1px solid var(--border); background: #fff; outline: none; transition: 0.2s;
        color: #334155; font-weight: 500;
    }
    .form-control:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
    
    /* Style cho ô Readonly (ID và Email) */
    .form-control[readonly] { 
        background-color: #f1f5f9; 
        cursor: not-allowed; 
        border-color: #e2e8f0; 
        color: #64748b;
    }

    /* BUTTONS FOOTER */
    .form-actions { 
        margin-top: 40px; padding-top: 20px; border-top: 1px solid #f1f5f9; 
        display: flex; justify-content: flex-end; gap: 15px; 
    }
    
    .btn-save {
        background: var(--primary); color: white; border: none; padding: 12px 30px;
        border-radius: 10px; font-weight: 600; cursor: pointer; font-size: 15px;
        box-shadow: 0 4px 6px rgba(37, 99, 235, 0.2); transition: 0.2s;
    }
    .btn-save:hover { background: #1d4ed8; transform: translateY(-2px); }

    .btn-cancel {
        background: #f1f5f9; color: #64748b; border: 1px solid #e2e8f0; padding: 12px 25px;
        border-radius: 10px; font-weight: 600; text-decoration: none; font-size: 15px; transition: 0.2s;
    }
    .btn-cancel:hover { background: #e2e8f0; color: #334155; }

</style>
</head>

<body>

    <?php include "taskbarqtv.php"; ?>

    <div class="main">
        <div class="top-bar">
            <div class="page-title">
                <h2>Chỉnh sửa hồ sơ</h2>
                <p><i class="fa-solid fa-user-gear"></i> Quản trị viên</p>
            </div>
            <a href="qtv_chitiet_chihoi.php?id=<?= $hv['id_chi_hoi'] ?>" class="btn-back">
                <i class="fa-solid fa-arrow-left"></i> Quay lại
            </a>
        </div>

        <form method="POST" class="card">
            
            <div class="section-title"><i class="fa-regular fa-user"></i> Thông tin cá nhân</div>
            <div class="form-grid">
                <div class="form-group col-2">
                    <label>Họ và tên</label>
                    <input type="text" name="ho_ten" class="form-control" value="<?= htmlspecialchars($hv['ho_ten']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Mã số (Không thể sửa)</label>
                    <input type="text" value="<?= $hv['id_nguoi_dung'] ?>" class="form-control" readonly>
                </div>
                
                <div class="form-group">
                    <label>Ngày sinh</label>
                    <input type="date" name="ngay_sinh" class="form-control" value="<?= $hv['ngay_sinh'] ?>">
                </div>
                <div class="form-group">
                    <label>Giới tính</label>
                    <select name="gioi_tinh" class="form-control">
                        <option value="Nam" <?= $hv['gioi_tinh'] == 'Nam' ? 'selected' : '' ?>>Nam</option>
                        <option value="Nu" <?= $hv['gioi_tinh'] == 'Nu' ? 'selected' : '' ?>>Nữ</option>
                        <option value="Khac" <?= $hv['gioi_tinh'] == 'Khac' ? 'selected' : '' ?>>Khác</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Dân tộc</label>
                    <input type="text" name="dan_toc" class="form-control" value="<?= htmlspecialchars($hv['dan_toc'] ?? '') ?>">
                </div>
                
                
                <div class="form-group col-2">
                    <label>Email Nhà trường (Tự động theo ID)</label>
                    <input type="email" class="form-control" value="<?= $hv['id_nguoi_dung'] . $duoi_email ?>" readonly>
                </div>
            </div>

            <div class="section-title"><i class="fa-solid fa-location-dot"></i> Thông tin cư trú</div>
            <div class="form-grid">
                <div class="form-group full-width">
                    <label>Quê quán</label>
                    <input type="text" name="que_quan" class="form-control" value="<?= htmlspecialchars($hv['que_quan'] ?? '') ?>">
                </div>
                <div class="form-group full-width">
                    <label>Thường trú</label>
                    <input type="text" name="thuong_tru" class="form-control" value="<?= htmlspecialchars($hv['thuong_tru'] ?? '') ?>">
                </div>
            </div>

            <div class="section-title"><i class="fa-solid fa-users-rectangle"></i> Tổ chức & Chuyên môn</div>
            <div class="form-grid">
                <div class="form-group col-2">
                    <label>Sinh hoạt tại Chi hội (Lớp)</label>
                    <select name="id_chi_hoi" class="form-control" style="background-color: #f0f9ff; border-color: #bae6fd;">
                        <?php foreach($dsChiHoi as $ch): ?>
                            <option value="<?= $ch['id_chi_hoi'] ?>" <?= $ch['id_chi_hoi'] == $hv['id_chi_hoi'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($ch['ten_chi_hoi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Chức vụ hiện tại</label>
                    <select name="chuc_vu" class="form-control">
                        <option value="HV" <?= ($hv['chuc_vu'] ?? '') == 'HV' ? 'selected' : '' ?>>Hội viên</option>
                        <option value="CHT" <?= ($hv['chuc_vu'] ?? '') == 'CHT' ? 'selected' : '' ?>>Chi hội trưởng</option>
                        <option value="CHP" <?= ($hv['chuc_vu'] ?? '') == 'CHP' ? 'selected' : '' ?>>Chi hội phó</option>
                        <option value="UV" <?= ($hv['chuc_vu'] ?? '') == 'UV' ? 'selected' : '' ?>>Ủy viên BCH</option>
                    </select>
                </div>
                
                <div class="form-group full-width">
                    <label>Trình độ văn hóa</label>
                    <input type="text" name="trinh_do_van_hoa" class="form-control" value="<?= htmlspecialchars($hv['trinh_do_van_hoa'] ?? '12/12') ?>">
                </div>
            </div>

            <div class="form-actions">
                <a href="qtv_chitiet_chihoi.php?id=<?= $hv['id_chi_hoi'] ?>" class="btn-cancel">Hủy</a>
                
                <button type="submit" class="btn-save">
                    <i class="fa-solid fa-floppy-disk"></i> Lưu thay đổi
                </button>
            </div>

        </form>
    </div>

</body>
</html>