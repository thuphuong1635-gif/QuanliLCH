<?php
session_start();
require_once "config.php";

// --- 1. LẤY ID CHI HỘI TỪ URL ---
$id_chi_hoi = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_chi_hoi <= 0) die("ID Chi hội không hợp lệ");

// --- 2. XỬ LÝ CÁC CHỨC NĂNG QUẢN TRỊ (POST) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    
    $action = $_POST['action'];
    $id_hv  = isset($_POST['id_nguoi_dung']) ? trim($_POST['id_nguoi_dung']) : '';

    // A. THÊM MỚI HỘI VIÊN (Lẻ qua Form)
    if ($action == 'add') {
        $ho_ten    = trim($_POST['ho_ten']);
        $ngay_sinh = !empty($_POST['ngay_sinh']) ? $_POST['ngay_sinh'] : NULL;
        $gioi_tinh = $_POST['gioi_tinh'];
        $dan_toc   = $_POST['dan_toc'];
        $chuc_vu   = $_POST['chuc_vu'];
        $email     = trim($_POST['email'] ?? '');
        $que_quan  = trim($_POST['que_quan'] ?? '');
        $thuong_tru= trim($_POST['thuong_tru'] ?? '');
        $trinh_do  = trim($_POST['trinh_do_van_hoa'] ?? '12/12'); 
        $mat_khau_mac_dinh = $id_hv; 

        $check = $conn->prepare("SELECT COUNT(*) FROM NguoiDung WHERE id_nguoi_dung = ?");
        $check->execute([$id_hv]);
        if ($check->fetchColumn() > 0) {
            echo "<script>alert('Lỗi: Mã hội viên $id_hv đã tồn tại!');</script>";
        } else {

            $sql = "INSERT INTO NguoiDung (
                        id_nguoi_dung, ho_ten, ngay_sinh, gioi_tinh, dan_toc, 
                        email, que_quan, thuong_tru,
                        trinh_do_van_hoa, id_chi_hoi, vai_tro, chuc_vu, mat_khau
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'HV', ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                $id_hv, $ho_ten, $ngay_sinh, $gioi_tinh, $dan_toc, 
                $email, $que_quan, $thuong_tru,
                $trinh_do, $id_chi_hoi, $chuc_vu, $mat_khau_mac_dinh
            ]);
            echo "<script>alert('Thêm hội viên mới thành công!'); window.location.href=window.location.href;</script>";
        }
    }

    // B. NHẬP DANH SÁCH TỪ CSV (Khớp chính xác với ảnh Excel)
    elseif ($action == 'import_csv') {
        if (isset($_FILES['file_csv']) && $_FILES['file_csv']['error'] == 0) {
            $fileName = $_FILES['file_csv']['tmp_name'];
            
            if (($handle = fopen($fileName, "r")) !== FALSE) {
                fgetcsv($handle, 1000, ","); // Bỏ qua dòng tiêu đề
                
                $countSuccess = 0;
                $sqlImport = "INSERT INTO NguoiDung (id_nguoi_dung, ho_ten, ngay_sinh, gioi_tinh, dan_toc, chuc_vu, id_chi_hoi, mat_khau, vai_tro) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'HV')";
                $stmtImport = $conn->prepare($sqlImport);

                while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                    // Cấu trúc dựa trên ảnh Excel: 0:STT, 1:Mã SV, 2:Họ tên, 3:Ngày sinh, 4:Giới tính, 5:Dân tộc, 6:Chức vụ
                    $csv_id   = trim($data[1] ?? '');
                    $csv_name = trim($data[2] ?? '');
                    
                    // Xử lý chuyển dd/mm/yyyy sang yyyy-mm-dd
                    $raw_dob  = trim($data[3] ?? '');
                    $csv_dob  = NULL;
                    if(!empty($raw_dob)){
                        $dateParts = explode('/', $raw_dob);
                        if(count($dateParts) == 3){
                            $csv_dob = $dateParts[2].'-'.$dateParts[1].'-'.$dateParts[0];
                        }
                    }

                    $csv_sex  = trim($data[4] ?? 'Nam');
                    $csv_eth  = trim($data[5] ?? 'Kinh');
                    $csv_pos  = trim($data[6] ?? 'Hội viên');
                    $csv_pass = $csv_id; 

                    if (!empty($csv_id)) {
                        $check = $conn->prepare("SELECT COUNT(*) FROM NguoiDung WHERE id_nguoi_dung = ?");
                        $check->execute([$csv_id]);
                        
                        if ($check->fetchColumn() == 0) {
                            try {
                                $stmtImport->execute([$csv_id, $csv_name, $csv_dob, $csv_sex, $csv_eth, $csv_pos, $id_chi_hoi, $csv_pass]);
                                $countSuccess++;
                            } catch (Exception $e) { } 
                        }
                    }
                }
                fclose($handle);
                echo "<script>alert('Đã nhập thành công $countSuccess hội viên!'); window.location.href=window.location.href;</script>";
            }
        } else {
            echo "<script>alert('Vui lòng chọn file CSV hợp lệ!');</script>";
        }
    }

    // C. CẬP NHẬT NHANH
    elseif ($action == 'edit') {
        $ho_ten = trim($_POST['ho_ten']);
        $ngay_sinh = !empty($_POST['ngay_sinh']) ? $_POST['ngay_sinh'] : NULL;
        $gioi_tinh = $_POST['gioi_tinh'];
        $dan_toc = $_POST['dan_toc'];
        $chuc_vu = $_POST['chuc_vu'];
        $sql = "UPDATE NguoiDung SET ho_ten=?, ngay_sinh=?, gioi_tinh=?, dan_toc=?, chuc_vu=? WHERE id_nguoi_dung=?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$ho_ten, $ngay_sinh, $gioi_tinh, $dan_toc, $chuc_vu, $id_hv]);
    }

    // D. XÓA & RESET PASS
    elseif ($action == 'delete') {
        $stmt = $conn->prepare("DELETE FROM NguoiDung WHERE id_nguoi_dung = ?");
        $stmt->execute([$id_hv]);
    }
    elseif ($action == 'reset_pass') {
        $stmt = $conn->prepare("UPDATE NguoiDung SET mat_khau = ? WHERE id_nguoi_dung = ?");
        $stmt->execute([$id_hv, $id_hv]); 
        echo "<script>alert('Đã cấp lại mật khẩu thành công!');</script>";
    }
}

// --- 3. LẤY DỮ LIỆU ---
$stmt = $conn->prepare("SELECT * FROM ChiHoi WHERE id_chi_hoi = ?");
$stmt->execute([$id_chi_hoi]);
$chiHoi = $stmt->fetch(PDO::FETCH_ASSOC);

$keyword = isset($_GET['q']) ? trim($_GET['q']) : '';
$sql = "SELECT * FROM NguoiDung WHERE id_chi_hoi = :id";
if ($keyword) $sql .= " AND (ho_ten LIKE :kw OR id_nguoi_dung LIKE :kw)";
$sql .= " ORDER BY ho_ten ASC";

$stmt = $conn->prepare($sql);
$params = [':id' => $id_chi_hoi];
if ($keyword) $params[':kw'] = "%$keyword%";
$stmt->execute($params);
$hoiVien = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Thống kê
$tongHoiVien = count($hoiVien);
$countNam = 0; $countNu = 0; $countDanToc = 0;
foreach ($hoiVien as $hv) {
    $gt = mb_strtolower(trim($hv['gioi_tinh'] ?? ''));
    if ($gt == 'nam') $countNam++;
    elseif (in_array($gt, ['nữ', 'nu'])) $countNu++;
    $dt = mb_strtolower(trim($hv['dan_toc'] ?? ''));
    if ($dt != 'kinh' && $dt != '') $countDanToc++;
}
$namHocHienTai = "2024-2025";
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Quản lý lớp: <?= htmlspecialchars($chiHoi['ten_chi_hoi']) ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    :root { --primary: #2563eb; --bg-body: #f8fafc; --text-main: #0f172a; --border: #e2e8f0; }
    * { margin:0; padding:0; box-sizing:border-box; font-family:'Inter', sans-serif; }
    body { display:flex; background:var(--bg-body); color:var(--text-main); min-height:100vh; }
    .main { margin-left:90px; flex:1; padding:40px; width: calc(100% - 90px); }

    /* HEADER */
    .header-card { background:#fff; padding:20px 30px; border-radius:12px; box-shadow:0 2px 5px rgba(0,0,0,0.05); margin-bottom:20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:20px; }
    .header-info h2 { font-size:24px; color:#1e3a8a; margin-bottom:10px; }
    
    .stats-row { display:flex; gap:10px; flex-wrap:wrap; align-items:center; }
    .stat-badge { display:inline-flex; align-items:center; gap:6px; padding:5px 12px; border-radius:8px; font-size:13px; font-weight:600; }
    .bg-total { background:#e0f2fe; color:#0369a1; }
    .bg-male { background:#dbeafe; color:#1e40af; }
    .bg-female { background:#fce7f3; color:#be185d; }
    .bg-ethnic { background:#f0fdf4; color:#15803d; border:1px solid #dcfce7; }
    .year-badge { background: #f8fafc; border: 1px solid #e2e8f0; color: #64748b; margin-left: 10px; }

    /* TOOLBAR & BUTTONS */
    .toolbar { display:flex; gap:10px; }
    .search-box input { padding:10px 15px; border-radius:8px; border:1px solid #cbd5e1; outline:none; width:200px; }
    
    .btn-action { color:white; border:none; padding:10px 16px; border-radius:8px; font-weight:600; cursor:pointer; display:flex; align-items:center; gap:8px; font-size: 14px; text-decoration: none; transition: 0.2s; }
    .btn-add { background:var(--primary); }
    .btn-add:hover { background:#1d4ed8; }
    .btn-import { background:#10b981; }
    .btn-import:hover { background:#059669; }
    
    .btn-back { color:#64748b; text-decoration:none; font-weight:600; display:flex; align-items:center; gap:5px; margin-bottom:10px; }

    /* TABLE */
    .table-container { background:#fff; border-radius:12px; box-shadow:0 2px 5px rgba(0,0,0,0.05); overflow:hidden; }
    table { width:100%; border-collapse:collapse; }
    th { background:#f8fafc; text-align:left; padding:15px 20px; font-size:12px; font-weight:700; color:#64748b; text-transform:uppercase; border-bottom:1px solid #e2e8f0; }
    td { padding:15px 20px; border-bottom:1px solid #f1f5f9; font-size:14px; vertical-align:middle; }
    tr:last-child td { border-bottom:none; }
    tr:hover { background:#f1f5f9; }

    /* ACTIONS & MODAL */
    .action-group { display:flex; gap:8px; justify-content:flex-end; }
    .btn-icon { width:32px; height:32px; border:none; border-radius:6px; cursor:pointer; display:flex; align-items:center; justify-content:center; transition:0.2s; font-size:14px; }
    .btn-key { background:#e0f2fe; color:#0284c7; }
    .btn-edit { background:#fef3c7; color:#d97706; }
    .btn-delete { background:#fee2e2; color:#dc2626; }
    
    .role-badge { padding:3px 8px; border-radius:4px; font-size:11px; font-weight:700; text-transform:uppercase; }
    .role-lead { background:#fee2e2; color:#dc2626; }
    .role-mem { background:#f1f5f9; color:#64748b; }

    /* MODAL CHUNG */
    .modal { display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; backdrop-filter:blur(2px); }
    .modal-content { background:#fff; padding:30px; border-radius:16px; width:800px; max-height: 90vh; overflow-y: auto; animation:slideIn 0.3s ease; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); }
    .modal-mini { width: 500px; } 
    
    @keyframes slideIn { from{transform:translateY(-20px);opacity:0} to{transform:translateY(0);opacity:1} }
    
    .form-grid { display:grid; grid-template-columns: 1fr 1fr; gap:20px; }
    .form-group { margin-bottom:15px; }
    .form-group.full { grid-column: 1 / -1; }
    .form-label { display:block; font-size:13px; font-weight:600; margin-bottom:6px; color:#475569; }
    .form-input { width:100%; padding:11px; border:1px solid #cbd5e1; border-radius:8px; outline:none; transition:0.2s; }
    .form-input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
    
    .section-header { font-size:14px; font-weight:700; color:var(--primary); text-transform:uppercase; margin-top:10px; margin-bottom:15px; border-bottom:1px dashed #e2e8f0; padding-bottom:5px; }
    .modal-footer { display:flex; justify-content:flex-end; gap:12px; margin-top:25px; padding-top:20px; border-top:1px solid #f1f5f9; }
    
    .btn-save { background:var(--primary); color:white; border:none; padding:12px 25px; border-radius:8px; cursor:pointer; font-weight:600; font-size:14px; }
    .btn-cancel { background:#f1f5f9; color:#64748b; border:none; padding:12px 25px; border-radius:8px; cursor:pointer; font-weight:600; font-size:14px; }
</style>
</head>
<body>
    
    <?php include "taskbarqtv.php"; ?>

    <div class="main">
        <a href="qtv_quanly_chihoi.php" class="btn-back"><i class="fa-solid fa-arrow-left"></i> Quay lại danh sách</a>
        
        <div class="header-card">
            <div class="header-info">
                <h2><?= htmlspecialchars($chiHoi['ten_chi_hoi']) ?></h2>
                <div class="stats-row">
                    <span class="stat-badge bg-total"><i class="fa-solid fa-users"></i> <?= $tongHoiVien ?> Tổng</span>
                    <span class="stat-badge bg-male"><i class="fa-solid fa-mars"></i> <?= $countNam ?> Nam</span>
                    <span class="stat-badge bg-female"><i class="fa-solid fa-venus"></i> <?= $countNu ?> Nữ</span>
                    <span class="stat-badge bg-ethnic"><i class="fa-solid fa-leaf"></i> <?= $countDanToc ?> DT Thiểu số</span>
                    <span class="stat-badge year-badge"><i class="fa-regular fa-calendar"></i> NH: <?= $namHocHienTai ?></span>
                </div>
            </div>
            <div class="toolbar">
                <form class="search-box">
                    <input type="hidden" name="id" value="<?= $id_chi_hoi ?>">
                    <input type="text" name="q" placeholder="Tìm tên hoặc Mã ID..." value="<?= htmlspecialchars($keyword) ?>">
                </form>
                
                <button class="btn-action btn-import" onclick="document.getElementById('modalImport').style.display='flex'">
                    <i class="fa-solid fa-file-csv"></i> Import File
                </button>

                <button class="btn-action btn-add" onclick="openModal('add')">
                    <i class="fa-solid fa-user-plus"></i> Thêm Hội viên
                </button>
            </div>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>STT</th>
                        <th>Mã ID</th>
                        <th>Họ và tên</th>
                        <th>Ngày sinh</th>
                        <th>Giới tính</th>
                        <th>Dân tộc</th>
                        <th>Chức vụ</th>
                        <th style="text-align:right">Hành động</th>
                    </tr>
                </thead>
                <tbody>
                <?php if(empty($hoiVien)): ?>
                    <tr><td colspan="8" style="text-align:center; padding:30px; color:#94a3b8;">Chưa có dữ liệu</td></tr>
                <?php else: ?>
                    <?php foreach ($hoiVien as $i => $hv): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td style="font-weight:700; color:#475569; font-family:monospace"><?= $hv['id_nguoi_dung'] ?></td>
                        <td>
                             <a href="qtv_chitiet_hoivien.php?id=<?= $hv['id_nguoi_dung'] ?>" style="text-decoration:none; color:var(--primary); font-weight:600">
                                <?= htmlspecialchars($hv['ho_ten']) ?>
                            </a>
                        </td>
                        <td><?= ($hv['ngay_sinh']) ? date("d/m/Y", strtotime($hv['ngay_sinh'])) : '-' ?></td>
                        <td>
                            <?php if(mb_strtolower($hv['gioi_tinh'])=='nam') echo '<span style="color:#2563eb"><i class="fa-solid fa-mars"></i> Nam</span>'; 
                                  elseif(in_array(mb_strtolower($hv['gioi_tinh']), ['nu', 'nữ'])) echo '<span style="color:#db2777"><i class="fa-solid fa-venus"></i> Nữ</span>';
                                  else echo $hv['gioi_tinh']; ?>
                        </td>
                        <td><?= htmlspecialchars($hv['dan_toc']) ?></td>
                        <td>
                            <?php 
                                $cv = $hv['chuc_vu'] ?? 'HV';
                                if($cv != 'HV') echo '<span class="role-badge role-lead">'.$cv.'</span>';
                                else echo '<span class="role-badge role-mem">HV</span>';
                            ?>
                        </td>
                        <td>
                            <div class="action-group">
                                <form method="POST" style="margin:0" onsubmit="return confirm('Cấp lại mật khẩu mặc định (<?= $hv['id_nguoi_dung'] ?>)?');">
                                    <input type="hidden" name="action" value="reset_pass">
                                    <input type="hidden" name="id_nguoi_dung" value="<?= $hv['id_nguoi_dung'] ?>">
                                    <button type="submit" class="btn-icon btn-key" title="Cấp lại mật khẩu"><i class="fa-solid fa-key"></i></button>
                                </form>

                                <button class="btn-icon btn-edit" title="Sửa nhanh" onclick='openModal("edit", <?= json_encode($hv) ?>)'>
                                    <i class="fa-solid fa-pen"></i>
                                </button>

                                <form method="POST" style="margin:0" onsubmit="return confirm('Xóa hội viên này?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id_nguoi_dung" value="<?= $hv['id_nguoi_dung'] ?>">
                                    <button type="submit" class="btn-icon btn-delete" title="Xóa"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="modalImport" class="modal">
        <div class="modal-content modal-mini">
            <h3>Nhập danh sách từ Excel/CSV</h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="import_csv">
                
                <div style="background:#f1f5f9; padding:15px; border-radius:8px; margin-bottom:20px; font-size:14px; color:#334155; line-height:1.6;">
                    <p><strong>Cấu trúc file .CSV mẫu:</strong></p>
                    <p>STT | Mã SV | Họ tên | Ngày sinh | Giới tính | Dân tộc | Chức vụ</p>
                    <p style="color:#ef4444; font-size:12px;">* Ngày sinh định dạng: dd/mm/yyyy</p>
                </div>

                <div class="form-group">
                    <label class="form-label">Chọn file .CSV (UTF-8)</label>
                    <input type="file" name="file_csv" class="form-input" accept=".csv" required style="padding:10px;">
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="document.getElementById('modalImport').style.display='none'">Hủy</button>
                    <button type="submit" class="btn-save" style="background:#10b981;">
                        <i class="fa-solid fa-cloud-arrow-up"></i> Tải lên ngay
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div id="modalForm" class="modal">
        <div class="modal-content">
            <h3 id="modalTitle">Thêm Hội viên mới</h3>
            <form method="POST">
                <input type="hidden" name="action" id="formAction" value="add">
                
                <div class="section-header">1. Thông tin cơ bản</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Mã số sinh viên (ID)</label>
                        <input type="text" name="id_nguoi_dung" id="inputID" class="form-input" required placeholder="VD: 450110...">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Họ và tên</label>
                        <input type="text" name="ho_ten" id="inputName" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Ngày sinh</label>
                        <input type="date" name="ngay_sinh" id="inputDob" class="form-input">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Giới tính</label>
                        <select name="gioi_tinh" id="inputGender" class="form-input">
                            <option value="Nam">Nam</option>
                            <option value="Nữ">Nữ</option>
                            <option value="Khác">Khác</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Dân tộc</label>
                        <input type="text" name="dan_toc" id="inputEthnic" class="form-input" value="Kinh">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Chức vụ</label>
                        <select name="chuc_vu" id="inputPos" class="form-input">
                            <option value="Hội viên">Hội viên</option>
                            <option value="Chi hội trưởng">Chi hội trưởng</option>
                            <option value="Chi hội phó">Chi hội phó</option>
                            <option value="Ủy viên">Ủy viên</option>
                        </select>
                    </div>
                </div>

                <div id="extendedInfo">
                    <div class="section-header">2. Định danh & Liên hệ</div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" id="inputEmail" class="form-input">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Trình độ văn hóa</label>
                            <input type="text" name="trinh_do_van_hoa" id="inputTrinhDo" class="form-input" value="12/12">
                        </div>
                        <div class="form-group full">
                            <label class="form-label">Quê quán</label>
                            <input type="text" name="que_quan" id="inputQueQuan" class="form-input">
                        </div>
                        <div class="form-group full">
                            <label class="form-label">Thường trú</label>
                            <input type="text" name="thuong_tru" id="inputThuongTru" class="form-input">
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="document.getElementById('modalForm').style.display='none'">Hủy</button>
                    <button type="submit" class="btn-save">Lưu lại</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('modalForm');
        const title = document.getElementById('modalTitle');
        const action = document.getElementById('formAction');
        const inputID = document.getElementById('inputID');
        const extendedInfo = document.getElementById('extendedInfo');

        function openModal(mode, data = null) {
            modal.style.display = 'flex';
            if(mode === 'edit' && data) {
                title.innerText = 'Cập nhật thông tin cơ bản';
                action.value = 'edit';
                extendedInfo.style.display = 'none'; 
                inputID.value = data.id_nguoi_dung;
                inputID.readOnly = true; 
                inputID.style.backgroundColor = '#f1f5f9';
                document.getElementById('inputName').value = data.ho_ten;
                document.getElementById('inputDob').value = data.ngay_sinh;
                document.getElementById('inputGender').value = data.gioi_tinh;
                document.getElementById('inputEthnic').value = data.dan_toc;
                document.getElementById('inputPos').value = data.chuc_vu;
            } else {
                title.innerText = 'Thêm Hội viên mới';
                action.value = 'add';
                extendedInfo.style.display = 'block';
                inputID.value = '';
                inputID.readOnly = false;
                inputID.style.backgroundColor = '#fff';
                document.getElementById('inputName').value = '';
                document.getElementById('inputDob').value = '';
                document.getElementById('inputPos').value = 'Hội viên';
                document.getElementById('inputEmail').value = '';
                document.getElementById('inputTrinhDo').value = '12/12';
                document.getElementById('inputQueQuan').value = '';
                document.getElementById('inputThuongTru').value = '';
            }
        }
            
        window.onclick = function(e) {
            if (e.target == modal) modal.style.display = 'none';
            if (e.target == document.getElementById('modalImport')) document.getElementById('modalImport').style.display='none';
        }
    </script>
</body>
</html>