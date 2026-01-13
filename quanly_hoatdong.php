<?php
session_start();
require_once "config.php";

// --- 1. KIỂM TRA ĐĂNG NHẬP & QUYỀN ---
if (!isset($_SESSION['id_nguoi_dung'])) {
    header("Location: login.php");
    exit();
}

$id_nguoi_dung = $_SESSION['id_nguoi_dung'];
$msg = "";

// --- 2. XỬ LÝ: XÓA HOẠT ĐỘNG ---
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $id_xoa = $_GET['id'];
    // Do CSDL đã có ON DELETE CASCADE ở bảng ThamGiaHoatDong, nên chỉ cần xóa bảng HoatDong là sạch
    $stmt_del = $conn->prepare("DELETE FROM HoatDong WHERE id_hoat_dong = ?");
    if ($stmt_del->execute([$id_xoa])) {
        $msg = "<div class='alert success'>Đã xóa hoạt động thành công!</div>";
    } else {
        $msg = "<div class='alert error'>Lỗi: Không thể xóa hoạt động này.</div>";
    }
}

// --- 3. XỬ LÝ: THÊM HOẠT ĐỘNG MỚI (ĐÃ SỬA CHO CSDL MỚI) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['btn_them_hoat_dong'])) {
    $ten = $_POST['ten_hoat_dong'];
    $mo_ta = $_POST['mo_ta'];
    $dia_diem = $_POST['dia_diem'];
    $so_luong = $_POST['so_luong']; 
    
    // Cập nhật lấy 2 mốc thời gian
    $tg_bat_dau = $_POST['thoi_gian_bat_dau'];
    $tg_ket_thuc = $_POST['thoi_gian_ket_thuc'];
    
    $tg_mo_dk = $_POST['thoi_gian_mo_dang_ky'];
    $tg_dong_dk = $_POST['thoi_gian_dong_dang_ky'];

    // Kiểm tra logic thời gian cơ bản
    if (strtotime($tg_bat_dau) > strtotime($tg_ket_thuc)) {
        $msg = "<div class='alert error'>Lỗi: Thời gian kết thúc phải sau thời gian bắt đầu.</div>";
    } else {
        // SQL Insert cập nhật cột thoi_gian_bat_dau, thoi_gian_ket_thuc
        $sql_add = "INSERT INTO HoatDong (ten_hoat_dong, mo_ta, dia_diem, so_luong, thoi_gian_bat_dau, thoi_gian_ket_thuc, thoi_gian_mo_dang_ky, thoi_gian_dong_dang_ky) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt_add = $conn->prepare($sql_add);
        
        if ($stmt_add->execute([$ten, $mo_ta, $dia_diem, $so_luong, $tg_bat_dau, $tg_ket_thuc, $tg_mo_dk, $tg_dong_dk])) {
            $msg = "<div class='alert success'>Thêm hoạt động thành công!</div>";
        } else {
            $msg = "<div class='alert error'>Lỗi khi thêm hoạt động vào CSDL.</div>";
        }
    }
}

// --- 4. XỬ LÝ: TÌM KIẾM & LẤY DANH SÁCH ---
$keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';

// SQL Select cập nhật: Sắp xếp theo thoi_gian_bat_dau
$sql_get = "
    SELECT 
        hd.*,
        (SELECT COUNT(*) FROM ThamGiaHoatDong WHERE id_hoat_dong = hd.id_hoat_dong AND trang_thai = 'Da_Tham_Gia') as so_tham_gia,
        (SELECT COUNT(*) FROM ThamGiaHoatDong WHERE id_hoat_dong = hd.id_hoat_dong AND trang_thai IN ('Vang_Phep', 'Vang_Khong_Phep')) as so_vang,
        (SELECT COUNT(*) FROM ThamGiaHoatDong WHERE id_hoat_dong = hd.id_hoat_dong) as tong_dang_ky
    FROM HoatDong hd 
    WHERE hd.ten_hoat_dong LIKE ? 
    ORDER BY hd.thoi_gian_bat_dau DESC
";

$stmt = $conn->prepare($sql_get);
$stmt->execute(["%$keyword%"]);
$activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản Lý Hoạt Động - BCH</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        /* --- GIỮ NGUYÊN CSS CŨ CỦA BẠN --- */
        :root { --primary-color: #2563eb; --secondary-color: #64748b; --bg-color: #f8fafc; --white: #ffffff; --text-dark: #0f172a; }
        * { box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { display: flex; background: var(--bg-color); margin: 0; color: var(--text-dark); }
        .main-content { margin-left: 90px; flex: 1; padding: 30px 40px; }
        .page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .page-title h2 { margin: 0; font-size: 24px; color: var(--text-dark); }
        .page-title p { margin: 5px 0 0; color: var(--secondary-color); font-size: 14px; }
        .btn-add { background: var(--primary-color); color: white; padding: 12px 24px; border: none; border-radius: 12px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 8px; transition: 0.3s; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2); }
        .btn-add:hover { background: #1d4ed8; transform: translateY(-2px); }
        .toolbar { background: var(--white); padding: 20px; border-radius: 16px; box-shadow: 0 4px 15px rgba(0,0,0,0.03); display: flex; gap: 15px; margin-bottom: 25px; align-items: center; }
        .search-box { flex: 1; position: relative; }
        .search-box input { width: 100%; padding: 12px 15px 12px 45px; border: 1px solid #e2e8f0; border-radius: 10px; font-size: 14px; outline: none; transition: 0.3s; }
        .search-box input:focus { border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1); }
        .search-box i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #94a3b8; }
        .table-container { background: var(--white); border-radius: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); overflow: hidden; padding: 20px; }
        table { width: 100%; border-collapse: collapse; }
        thead th { text-align: left; padding: 15px 20px; color: var(--secondary-color); font-weight: 600; font-size: 13px; text-transform: uppercase; border-bottom: 2px solid #f1f5f9; }
        tbody td { padding: 16px 20px; border-bottom: 1px solid #f1f5f9; font-size: 14px; vertical-align: middle; }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover { background: #f8fafc; }
        .time-badge { display: inline-flex; align-items: center; gap: 5px; font-size: 12px; background: #f1f5f9; padding: 4px 10px; border-radius: 20px; color: #475569; margin-bottom: 4px; }
        .time-badge.reg { background: #eff6ff; color: #3b82f6; }
        .stat-item { display: block; font-size: 13px; margin-bottom: 4px; }
        .stat-item i { width: 20px; text-align: center; margin-right: 5px; }
        .stat-label { color: #64748b; font-size: 12px; }
        .stat-val { font-weight: 700; }
        .val-limit { color: #0f172a; } .val-join { color: #16a34a; } .val-absent { color: #ef4444; }
        .activity-name { font-weight: 600; color: var(--text-dark); font-size: 15px; display: block; margin-bottom: 5px; }
        .activity-meta { font-size: 13px; color: #64748b; }
        .actions { display: flex; gap: 8px; }
        .btn-icon { width: 36px; height: 36px; border-radius: 8px; border: none; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: 0.2s; text-decoration: none; font-size: 14px; }
        .btn-attendance { background: #dbeafe; color: #2563eb; } .btn-attendance:hover { background: #2563eb; color: white; }
        .btn-review { background: #fef3c7; color: #d97706; } .btn-review:hover { background: #d97706; color: white; }
        .btn-edit { background: #f3f4f6; color: #4b5563; } .btn-edit:hover { background: #4b5563; color: white; }
        .btn-delete { background: #fee2e2; color: #ef4444; } .btn-delete:hover { background: #ef4444; color: white; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); justify-content: center; align-items: center; opacity: 0; transition: opacity 0.3s ease; }
        .modal.show { display: flex; opacity: 1; }
        .modal-content { background: white; padding: 30px; border-radius: 20px; width: 600px; max-width: 90%; transform: translateY(-20px); transition: transform 0.3s ease; position: relative;}
        .modal.show .modal-content { transform: translateY(0); }
        .close-btn { position: absolute; right: 20px; top: 20px; font-size: 24px; cursor: pointer; color: #94a3b8; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; font-size: 14px; }
        .form-group input, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #e2e8f0; border-radius: 8px; outline: none; }
        .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .btn-submit { width: 100%; background: var(--primary-color); color: white; padding: 12px; border: none; border-radius: 10px; font-weight: 600; cursor: pointer; margin-top: 10px; }
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; }
        .alert.success { background: #d1fae5; color: #065f46; }
        .alert.error { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>

    <?php include "taskbarbch.php"; ?>

    <div class="main-content">
        <div class="page-header">
            <div class="page-title">
                <h2>Quản Lý Hoạt Động</h2>
                <p>Theo dõi, tổ chức và đánh giá các hoạt động hội</p>
            </div>
            <button class="btn-add" onclick="toggleModal(true)">
                <i class="fa-solid fa-plus"></i> Thêm hoạt động mới
            </button>
        </div>

        <?= $msg ?>

        <div class="toolbar">
            <form action="" method="GET" class="search-box">
                <i class="fa-solid fa-search"></i>
                <input type="text" name="keyword" placeholder="Tìm kiếm tên hoạt động..." value="<?= htmlspecialchars($keyword) ?>">
            </form>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th width="30%">Tên hoạt động / Địa điểm</th>
                        <th width="20%">Thời gian diễn ra</th>
                        <th width="20%">Thời gian đăng ký</th>
                        <th width="15%">Thống kê tham gia</th> 
                        <th width="15%">Chức năng</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($activities) > 0): ?>
                        <?php foreach ($activities as $row): ?>
                            <tr>
                                <td>
                                    <span class="activity-name"><?= htmlspecialchars($row['ten_hoat_dong']) ?></span>
                                    <span class="activity-meta"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($row['dia_diem']) ?></span>
                                </td>
                                <td>
                                    <div class="time-badge">
                                        <i class="fa-regular fa-calendar-plus"></i> 
                                        Bắt đầu: <?= date('d/m/Y H:i', strtotime($row['thoi_gian_bat_dau'])) ?>
                                    </div><br>
                                    <div class="time-badge">
                                        <i class="fa-regular fa-calendar-check"></i> 
                                        Kết thúc: <?= date('d/m/Y H:i', strtotime($row['thoi_gian_ket_thuc'])) ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="time-badge reg">
                                        <i class="fa-solid fa-clock-rotate-left"></i> Mở: <?= date('d/m H:i', strtotime($row['thoi_gian_mo_dang_ky'])) ?>
                                    </div><br>
                                    <div class="time-badge reg">
                                        <i class="fa-solid fa-circle-stop"></i> Đóng: <?= date('d/m H:i', strtotime($row['thoi_gian_dong_dang_ky'])) ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="stat-item">
                                        <span class="stat-label">Giới hạn: </span>
                                        <span class="stat-val val-limit"><?= number_format($row['so_luong']) ?></span>
                                    </div>
                                    <div class="stat-item">
                                        <span class="stat-label">Đã ĐK: </span>
                                        <span class="stat-val"><?= number_format($row['tong_dang_ky']) ?></span>
                                    </div>
                                    <div class="stat-item">
                                        <i class="fa-solid fa-check" style="color:#16a34a"></i>
                                        <span class="stat-val val-join"><?= number_format($row['so_tham_gia']) ?></span> <span class="stat-label">Có mặt</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="actions">
                                        <a href="diem_danh.php?id=<?= $row['id_hoat_dong'] ?>" class="btn-icon btn-attendance" title="Điểm danh">
                                            <i class="fa-solid fa-clipboard-check"></i>
                                        </a>
                                        <a href="xem_danh_gia.php?id=<?= $row['id_hoat_dong'] ?>" class="btn-icon btn-review" title="Xem đánh giá">
                                            <i class="fa-solid fa-star"></i>
                                        </a>
                                        <a href="sua_hoat_dong.php?id=<?= $row['id_hoat_dong'] ?>" class="btn-icon btn-edit" title="Chỉnh sửa">
                                            <i class="fa-solid fa-pen"></i>
                                        </a>
                                        <a href="quanly_hoatdong.php?action=delete&id=<?= $row['id_hoat_dong'] ?>" 
                                           class="btn-icon btn-delete" 
                                           title="Xóa hoạt động"
                                           onclick="return confirm('CẢNH BÁO: Bạn có chắc chắn muốn xóa hoạt động này? Mọi dữ liệu điểm danh sẽ bị xóa theo!');">
                                            <i class="fa-solid fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align:center; padding: 30px; color: #94a3b8;">
                                Không tìm thấy hoạt động nào.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="addModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="toggleModal(false)">&times;</span>
            <h3 style="margin-top:0; margin-bottom: 20px;">Thêm Hoạt Động Mới</h3>
            <form method="POST" action="">
                <div class="form-group">
                    <label>Tên hoạt động</label>
                    <input type="text" name="ten_hoat_dong" required placeholder="Nhập tên hoạt động...">
                </div>
                <div class="row-2">
                    <div class="form-group">
                        <label>Địa điểm</label>
                        <input type="text" name="dia_diem" required>
                    </div>
                    <div class="form-group">
                        <label>Số lượng giới hạn</label>
                        <input type="number" name="so_luong" value="50">
                    </div>
                </div>
                
                <div class="row-2">
                    <div class="form-group">
                        <label>Thời gian bắt đầu</label>
                        <input type="datetime-local" name="thoi_gian_bat_dau" required>
                    </div>
                    <div class="form-group">
                        <label>Thời gian kết thúc</label>
                        <input type="datetime-local" name="thoi_gian_ket_thuc" required>
                    </div>
                </div>

                <div class="row-2">
                    <div class="form-group">
                        <label>Mở đăng ký</label>
                        <input type="datetime-local" name="thoi_gian_mo_dang_ky" required>
                    </div>
                    <div class="form-group">
                        <label>Đóng đăng ký</label>
                        <input type="datetime-local" name="thoi_gian_dong_dang_ky" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Mô tả chi tiết</label>
                    <textarea name="mo_ta" rows="3"></textarea>
                </div>
                <button type="submit" name="btn_them_hoat_dong" class="btn-submit">
                    <i class="fa-solid fa-check"></i> Tạo Hoạt Động
                </button>
            </form>
        </div>
    </div>

    <script>
        function toggleModal(show) {
            const modal = document.getElementById('addModal');
            if (show) { modal.style.display = 'flex'; setTimeout(() => modal.classList.add('show'), 10); } 
            else { modal.classList.remove('show'); setTimeout(() => modal.style.display = 'none', 300); }
        }
        window.onclick = function(event) {
            const modal = document.getElementById('addModal');
            if (event.target == modal) toggleModal(false);
        }
    </script>
</body>
</html>