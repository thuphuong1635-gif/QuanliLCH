<?php
// 1. KẾT NỐI DATABASE
session_start();
require_once 'config.php';

$msg = "";
$msg_type = "";

// XỬ LÝ THÊM THÀNH VIÊN
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn_add_member'])) {
    // Lấy dữ liệu cơ bản
    $ho_ten = trim($_POST['ho_ten'] ?? '');
    $id_nguoi_dung = trim($_POST['id_auto'] ?? '');
    $chuc_vu = $_POST['chuc_vu'] ?? 'Uỷ Viên BCH';
    $email = trim($_POST['email'] ?? '');
    
    // Các trường hồ sơ cá nhân (ĐÃ BỎ CCCD)
    $sdt = trim($_POST['sdt'] ?? '');
    $que_quan = trim($_POST['que_quan'] ?? '');
    $thuong_tru = trim($_POST['thuong_tru'] ?? '');
    
    // Trình độ văn hóa
    $trinh_do = trim($_POST['trinh_do_van_hoa'] ?? '12/12');

    // Validate
    if (strpos($email, 'bch') === false) {
        $msg = "Email phải có đuôi 'bch'!";
        $msg_type = "error";
    } else {
        try {
            // Kiểm tra trùng ID
            $check = $conn->prepare("SELECT COUNT(*) FROM NguoiDung WHERE id_nguoi_dung = ?");
            $check->execute([$id_nguoi_dung]);
            
            if ($check->fetchColumn() > 0) {
                $msg = "ID $id_nguoi_dung đã tồn tại!";
                $msg_type = "error";
            } else {
                $pass_hash = password_hash($id_nguoi_dung, PASSWORD_DEFAULT);
                
                // INSERT DỮ LIỆU (Đã bỏ các cột cccd, ngay_cap_cccd, noi_cap_cccd)
                $sql = "INSERT INTO NguoiDung (
                            id_nguoi_dung, ho_ten, email, mat_khau, chuc_vu, sdt, 
                            que_quan, thuong_tru, trinh_do_van_hoa
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt = $conn->prepare($sql);
                $result = $stmt->execute([
                    $id_nguoi_dung, $ho_ten, $email, $pass_hash, $chuc_vu, $sdt,
                    $que_quan, $thuong_tru, $trinh_do
                ]);
                
                if ($result) {
                    $msg = "Thêm thành viên thành công!";
                    $msg_type = "success";
                } else {
                    $msg = "Lỗi SQL: Không thể lưu dữ liệu.";
                    $msg_type = "error";
                }
            }
        } catch (PDOException $e) {
            $msg = "Lỗi hệ thống: " . $e->getMessage();
            $msg_type = "error";
        }
    }
}

// LẤY DANH SÁCH
$members = [];
try {
    $sql_get = "SELECT * FROM NguoiDung WHERE chuc_vu IN ('LCH Trưởng', 'LCH Phó', 'Uỷ Viên BCH') ORDER BY chuc_vu ASC";
    $members = $conn->query($sql_get)->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Thành viên BCH</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #2563eb; --bg: #f1f5f9; --text: #1e293b; --white: #fff; }
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Inter',sans-serif; }
        body { background:var(--bg); color:var(--text); }
        .main-content { margin-left:90px; padding:30px 40px; min-height:100vh; }
        .btn-add { background:var(--primary); color:white; padding:12px 20px; border-radius:8px; border:none; font-weight:600; cursor:pointer; margin-bottom:20px; display:inline-flex; align-items:center; gap:8px; }
        .table-box { background:var(--white); padding:20px; border-radius:12px; box-shadow:0 2px 4px rgba(0,0,0,0.05); overflow-x:auto; }
        table { width:100%; border-collapse:collapse; min-width: 900px; }
        th, td { padding:15px; text-align:left; border-bottom:1px solid #f1f5f9; white-space:nowrap; }
        th { background:#f8fafc; color:#64748b; font-weight:600; font-size:12px; text-transform:uppercase; }
        .badge { padding:6px 12px; border-radius:20px; font-size:12px; font-weight:600; }
        .role-truong { background:#fee2e2; color:#991b1b; }
        .role-pho { background:#fef3c7; color:#92400e; }
        .role-uv { background:#dbeafe; color:#1e40af; }
        
        /* Modal Styles */
        .modal { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center; }
        .modal-content { background:white; width:700px; padding:30px; border-radius:16px; position:relative; max-height:90vh; overflow-y:auto; }
        .grid-2 { display:grid; grid-template-columns: 1fr 1fr; gap:15px; }
        .form-group { margin-bottom:15px; }
        .form-label { display:block; margin-bottom:6px; font-weight:500; font-size:14px; }
        .form-control { width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:8px; }
        .form-control[readonly] { background:#e2e8f0; color:#475569; font-weight:600; cursor:not-allowed; }
        .btn-submit { width:100%; background:var(--primary); color:white; padding:12px; border-radius:8px; border:none; font-weight:600; cursor:pointer; margin-top:10px; }
        .close-btn { position:absolute; top:20px; right:20px; font-size:24px; cursor:pointer; }
        .alert { padding:15px; border-radius:8px; margin-bottom:20px; }
        .alert-success { background:#dcfce7; color:#166534; }
        .alert-error { background:#fee2e2; color:#991b1b; }
    </style>
</head>
<body>

    <?php include 'taskbarqtv.php'; ?>

    <div class="main-content">
        <h2>Hồ sơ Ban Chấp Hành</h2>
        <p style="color:#64748b; margin-bottom:20px;">Quản lý thông tin và chức vụ các thành viên.</p>

        <?php if($msg): ?>
            <div class="alert <?= $msg_type == 'success' ? 'alert-success' : 'alert-error' ?>">
                <?= $msg ?>
            </div>
        <?php endif; ?>

        <button class="btn-add" onclick="openAddModal()">
            <i class="fa-solid fa-plus"></i> Thêm thành viên
        </button>

        <div class="table-box">
            <table>
                <thead>
                    <tr>
                        <th>Họ tên</th>
                        <th>ID</th>
                        <th>Chức vụ</th>
                        <th>SĐT</th>
                        <th>Trình độ</th> <th>Quê quán</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($members)): ?>
                        <tr><td colspan="6" style="text-align:center;">Chưa có dữ liệu</td></tr>
                    <?php else: ?>
                        <?php foreach($members as $m): ?>
                            <?php 
                                $badge = 'role-uv';
                                if($m['chuc_vu'] == 'LCH Trưởng') $badge = 'role-truong';
                                else if($m['chuc_vu'] == 'LCH Phó') $badge = 'role-pho';
                            ?>
                        <tr>
                            <td><b><?= htmlspecialchars($m['ho_ten']) ?></b></td>
                            <td>#<?= htmlspecialchars($m['id_nguoi_dung']) ?></td>
                            <td><span class="badge <?= $badge ?>"><?= htmlspecialchars($m['chuc_vu']) ?></span></td>
                            <td><?= htmlspecialchars($m['sdt'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($m['trinh_do_van_hoa'] ?? '12/12') ?></td>
                            <td><?= htmlspecialchars($m['que_quan'] ?? '-') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="addModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="closeAddModal()">&times;</span>
            <h3 style="margin-bottom:20px;">Thêm Thành Viên Mới</h3>
            
            <form method="POST">
                <h4 style="margin-bottom:10px; color:var(--primary); border-bottom:1px solid #eee; padding-bottom:5px;">1. Thông tin tài khoản</h4>
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Họ và Tên</label>
                        <input type="text" name="ho_ten" class="form-control" required placeholder="Nhập họ tên...">
                    </div>
                    <div class="form-group">
                        <label class="form-label">ID (Tự động)</label>
                        <input type="text" name="id_auto" id="inpIdAuto" class="form-control" readonly>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Chức vụ</label>
                        <select name="chuc_vu" class="form-control">
                            <option value="Uỷ Viên BCH">Uỷ Viên BCH</option>
                            <option value="LCH Phó">LCH Phó</option>
                            <option value="LCH Trưởng">LCH Trưởng</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email (Tự động)</label>
                        <input type="email" name="email" id="inpEmail" class="form-control" readonly>
                    </div>
                </div>

                <h4 style="margin-top:15px; margin-bottom:10px; color:var(--primary); border-bottom:1px solid #eee; padding-bottom:5px;">2. Hồ sơ cá nhân</h4>
                
                <div class="grid-2">
                    <div class="form-group">
                        <label class="form-label">Trình độ văn hóa</label>
                        <input type="text" name="trinh_do_van_hoa" class="form-control" value="12/12">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Số điện thoại</label>
                        <input type="text" name="sdt" class="form-control">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Quê quán</label>
                    <input type="text" name="que_quan" class="form-control">
                </div>
                <div class="form-group">
                    <label class="form-label">Địa chỉ thường trú</label>
                    <input type="text" name="thuong_tru" class="form-control">
                </div>

                <button type="submit" name="btn_add_member" class="btn-submit">Lưu Hồ Sơ</button>
            </form>
        </div>
    </div>

    <script>
        const addModal = document.getElementById("addModal");
        function openAddModal() {
            // Sinh ID ngẫu nhiên 6 số
            const randomID = Math.floor(100000 + Math.random() * 900000);
            document.getElementById('inpIdAuto').value = randomID;
            document.getElementById('inpEmail').value = randomID + ".bch@st.qnu.edu.vn";
            addModal.style.display = "flex";
        }
        function closeAddModal() { addModal.style.display = "none"; }
        window.onclick = function(e) { if(e.target == addModal) closeAddModal(); }
    </script>
</body>
</html>