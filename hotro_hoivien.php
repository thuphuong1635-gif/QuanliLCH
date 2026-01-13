<?php
// 1. KẾT NỐI & LOGIC (PHẦN NÀY QUAN TRỌNG - KHÔNG ĐƯỢC XÓA)
session_start();
require_once 'config.php';

$msg = "";
$msg_type = "";

// XỬ LÝ UPDATE (Khi admin nhấn Lưu trong modal xử lý)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn_update'])) {
    $id = $_POST['id_ho_tro'] ?? '';
    $status = $_POST['trang_thai'] ?? 'cho_xu_ly';
    $reply = trim($_POST['phan_hoi'] ?? '');

    if (!empty($id)) {
        try {
            $sql = "UPDATE HoTro SET trang_thai = ?, phan_hoi = ?, ngay_phan_hoi = NOW() WHERE id_ho_tro = ?";
            $stmt = $conn->prepare($sql);
            if ($stmt->execute([$status, $reply, $id])) {
                $msg = "Đã cập nhật yêu cầu #$id thành công!";
                $msg_type = "success";
            } else {
                $msg = "Lỗi SQL.";
                $msg_type = "error";
            }
        } catch (PDOException $e) {
            $msg = "Lỗi: " . $e->getMessage();
            $msg_type = "error";
        }
    }
}

// LẤY DANH SÁCH + THỐNG KÊ (ĐÂY LÀ ĐOẠN ĐANG BỊ THIẾU GÂY RA LỖI)
$stats = ['total'=>0, 'pending'=>0, 'done'=>0];
$tickets = [];

try {
    // Đếm số lượng
    $stats['total'] = $conn->query("SELECT COUNT(*) FROM HoTro")->fetchColumn();
    $stats['pending'] = $conn->query("SELECT COUNT(*) FROM HoTro WHERE trang_thai = 'cho_xu_ly'")->fetchColumn();
    $stats['done'] = $conn->query("SELECT COUNT(*) FROM HoTro WHERE trang_thai = 'da_xong'")->fetchColumn();

    // Lấy danh sách
    $sql_list = "SELECT h.*, n.ho_ten FROM HoTro h 
                 LEFT JOIN NguoiDung n ON h.id_nguoi_dung = n.id_nguoi_dung 
                 ORDER BY FIELD(h.trang_thai, 'cho_xu_ly', 'dang_xu_ly', 'da_xong'), h.thoi_gian_gui DESC";
    $tickets = $conn->query($sql_list)->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Nếu lỗi kết nối thì để mảng rỗng để không bị crash trang
    $tickets = [];
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Hỗ trợ hội viên</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* CSS NỘI DUNG CHÍNH */
        :root { --primary: #2563eb; --bg: #f1f5f9; --text: #1e293b; --white: #fff; --radius: 12px; }
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Inter',sans-serif; }
        body { background:var(--bg); color:var(--text); }
        
        .main-content { margin-left:90px; padding:30px 40px; min-height:100vh; }

        .stats { display:grid; grid-template-columns: repeat(3, 1fr); gap:20px; margin-bottom:30px; }
        .stat-box { background:var(--white); padding:20px; border-radius:12px; display:flex; justify-content:space-between; align-items:center; box-shadow:0 2px 4px rgba(0,0,0,0.05); }
        .stat-num { font-size:24px; font-weight:700; margin-top:5px; }
        
        .table-box { background:var(--white); padding:20px; border-radius:12px; box-shadow:0 2px 4px rgba(0,0,0,0.05); }
        table { width:100%; border-collapse:collapse; }
        th, td { padding:15px; text-align:left; border-bottom:1px solid #f1f5f9; }
        th { background:#f8fafc; color:#64748b; }
        
        .badge { padding:5px 12px; border-radius:20px; font-size:12px; font-weight:600; }
        .bg-cho_xu_ly { background:#fef9c3; color:#a16207; }
        .bg-dang_xu_ly { background:#dbeafe; color:#1e40af; }
        .bg-da_xong { background:#dcfce7; color:#166534; }
        
        .btn-act { background:var(--primary); color:white; border:none; padding:6px 12px; border-radius:6px; cursor:pointer; }
        
        /* Modal riêng của trang này */
        .process-modal { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:1000; }
        .process-modal-content { background:white; width:600px; margin:5% auto; padding:25px; border-radius:16px; animation:slide 0.3s; }
        @keyframes slide { from{transform:translateY(-20px);opacity:0;} to{transform:translateY(0);opacity:1;} }
        
        .info-row { margin-bottom:15px; }
        .lbl { font-size:12px; color:#64748b; font-weight:600; text-transform:uppercase; }
        .val { font-size:15px; font-weight:500; margin-top:4px; }
        .val-box { background:#f1f5f9; padding:10px; border-radius:8px; margin-top:4px; }
        
        .form-ctrl { width:100%; padding:10px; margin-top:5px; border:1px solid #cbd5e1; border-radius:8px; }
        .btn-submit { background:var(--primary); color:white; border:none; padding:10px 25px; border-radius:8px; float:right; cursor:pointer; font-weight:600; margin-top:15px; }
        
        .alert { padding:15px; border-radius:10px; margin-bottom:20px; }
        .alert-success { background:#dcfce7; color:#166534; }
        .alert-error { background:#fee2e2; color:#991b1b; }
    </style>
</head>
<body>

    <?php include 'taskbarbch.php'; ?>

    <div class="main-content">
        <h2>Quản Lý Yêu Cầu Hỗ Trợ</h2>
        
        <?php if($msg): ?>
            <div class="alert <?= $msg_type == 'success' ? 'alert-success' : 'alert-error' ?>">
                <?= $msg ?>
            </div>
        <?php endif; ?>

        <div class="stats">
            <div class="stat-box">
                <div><div class="lbl">Tổng yêu cầu</div><div class="stat-num"><?= $stats['total'] ?></div></div>
                <i class="fa-solid fa-folder-open" style="font-size:24px; color:#2563eb"></i>
            </div>
            <div class="stat-box">
                <div><div class="lbl">Chờ xử lý</div><div class="stat-num"><?= $stats['pending'] ?></div></div>
                <i class="fa-solid fa-clock" style="font-size:24px; color:#d97706"></i>
            </div>
            <div class="stat-box">
                <div><div class="lbl">Đã xong</div><div class="stat-num"><?= $stats['done'] ?></div></div>
                <i class="fa-solid fa-check-double" style="font-size:24px; color:#166534"></i>
            </div>
        </div>

        <div class="table-box">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Người gửi</th>
                        <th>Tiêu đề</th>
                        <th>Ngày gửi</th>
                        <th>Trạng thái</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($tickets)): ?>
                        <tr><td colspan="6" style="text-align:center;">Không có yêu cầu nào.</td></tr>
                    <?php else: ?>
                        <?php foreach($tickets as $r): ?>
                        <tr>
                            <td>#<?= $r['id_ho_tro'] ?></td>
                            <td>
                                <b><?= htmlspecialchars($r['ho_ten'] ?? 'Ẩn danh') ?></b><br>
                                <small>ID: <?= $r['id_nguoi_dung'] ?></small>
                            </td>
                            <td><?= htmlspecialchars($r['tieu_de']) ?></td>
                            <td><?= date('d/m H:i', strtotime($r['thoi_gian_gui'])) ?></td>
                            <td><span class="badge bg-<?= $r['trang_thai'] ?>"><?= $r['trang_thai'] ?></span></td>
                            <td>
                                <button class="btn-act"
                                    onclick="openProcessModal(this)"
                                    data-id="<?= $r['id_ho_tro'] ?>"
                                    data-ten="<?= htmlspecialchars($r['ho_ten'] ?? 'Ẩn danh') ?>"
                                    data-tieude="<?= htmlspecialchars($r['tieu_de']) ?>"
                                    data-noidung="<?= htmlspecialchars($r['noi_dung_ho_tro']) ?>"
                                    data-ngay="<?= date('d/m/Y H:i', strtotime($r['thoi_gian_gui'])) ?>"
                                    data-trangthai="<?= $r['trang_thai'] ?>"
                                    data-phanhoi="<?= htmlspecialchars($r['phan_hoi'] ?? '') ?>"
                                >
                                    <i class="fa-solid fa-pen"></i> Xử lý
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="modalProcess" class="process-modal">
        <div class="process-modal-content">
            <h3 style="margin-bottom:20px; border-bottom:1px solid #eee; padding-bottom:10px;">
                Xử lý yêu cầu #<span id="txtIdDisplay"></span>
                <span style="float:right; cursor:pointer;" onclick="closeProcessModal()">&times;</span>
            </h3>

            <form method="POST">
                <input type="hidden" name="id_ho_tro" id="inpId">

                <div class="info-row">
                    <div class="lbl">Người gửi:</div>
                    <div class="val" id="txtTen"></div>
                </div>
                <div class="info-row">
                    <div class="lbl">Tiêu đề:</div>
                    <div class="val" id="txtTieuDe" style="color:#2563eb;"></div>
                </div>
                <div class="info-row">
                    <div class="lbl">Nội dung:</div>
                    <div class="val-box" id="txtNoiDung"></div>
                </div>

                <div style="border-top:1px solid #eee; margin-top:20px; padding-top:20px;">
                    <div class="lbl">Trạng thái</div>
                    <select name="trang_thai" id="selTrangThai" class="form-ctrl">
                        <option value="cho_xu_ly">⏳ Chờ xử lý</option>
                        <option value="dang_xu_ly">⚙️ Đang xử lý</option>
                        <option value="da_xong">✅ Đã hoàn thành</option>
                    </select>

                    <div class="lbl" style="margin-top:10px;">Phản hồi</div>
                    <textarea name="phan_hoi" id="txtPhanHoi" class="form-ctrl" rows="4" placeholder="Nhập câu trả lời..."></textarea>

                    <button type="submit" name="btn_update" class="btn-submit">Lưu & Gửi</button>
                    <div style="clear:both;"></div>
                </div>
            </form>
        </div>
    </div>

    <script>
        // SCRIPT XỬ LÝ MODAL CỦA TRANG NÀY
        const modalProcess = document.getElementById("modalProcess");

        function openProcessModal(btn) {
            const id = btn.getAttribute('data-id');
            const ten = btn.getAttribute('data-ten');
            const tieuDe = btn.getAttribute('data-tieude');
            const noiDung = btn.getAttribute('data-noidung');
            const trangThai = btn.getAttribute('data-trangthai');
            const phanHoi = btn.getAttribute('data-phanhoi');

            document.getElementById("inpId").value = id;
            document.getElementById("txtIdDisplay").innerText = id;
            document.getElementById("txtTen").innerText = ten;
            document.getElementById("txtTieuDe").innerText = tieuDe;
            document.getElementById("txtNoiDung").innerText = noiDung;
            
            document.getElementById("selTrangThai").value = trangThai;
            document.getElementById("txtPhanHoi").value = phanHoi;

            modalProcess.style.display = "block";
        }

        function closeProcessModal() {
            modalProcess.style.display = "none";
        }

        window.onclick = function(e) {
            if(e.target == modalProcess) closeProcessModal();
        }
    </script>
</body>
</html>