<?php
session_start();
require_once 'config.php'; 

// --- 1. KIỂM TRA ĐĂNG NHẬP ---
if (!isset($_SESSION['id_nguoi_dung'])) {
    header("Location: login.php");
    exit();
}
$id_nguoi_dung = $_SESSION['id_nguoi_dung'];

$message = "";
$msg_type = "";

// --- 2. XỬ LÝ GỬI YÊU CẦU ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn_gui_hotro'])) {
    // Đã bỏ dòng lấy $_POST['loai_ho_tro']
    $tieu_de = trim($_POST['tieu_de']);
    $noi_dung = trim($_POST['noi_dung']);

    if (empty($tieu_de) || empty($noi_dung)) {
        $message = "Vui lòng nhập tiêu đề và nội dung!";
        $msg_type = "error";
    } else {
        try {
            // Cập nhật câu lệnh SQL: Bỏ cột 'loai_ho_tro'
            $sql = "INSERT INTO HoTro (id_nguoi_dung, tieu_de, noi_dung_ho_tro, trang_thai, thoi_gian_gui) 
                    VALUES (?, ?, ?, 'cho_xu_ly', NOW())";
            $stmt = $conn->prepare($sql);
            
            // Bỏ biến $loai trong hàm execute
            if ($stmt->execute([$id_nguoi_dung, $tieu_de, $noi_dung])) {
                $message = "Gửi yêu cầu thành công! Vui lòng chờ phản hồi.";
                $msg_type = "success";
            } else {
                $message = "Lỗi hệ thống không thể gửi yêu cầu.";
                $msg_type = "error";
            }
        } catch (PDOException $e) {
            $message = "Lỗi Database: " . $e->getMessage();
            $msg_type = "error";
        }
    }
}

// --- 3. LẤY DANH SÁCH LỊCH SỬ ---
$history = [];
try {
    $sql_get = "SELECT * FROM HoTro WHERE id_nguoi_dung = ? ORDER BY thoi_gian_gui DESC";
    $stmt_get = $conn->prepare($sql_get);
    $stmt_get->execute([$id_nguoi_dung]);
    $history = $stmt_get->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gửi Yêu Cầu Hỗ Trợ</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        /* ===== CSS GLOBAL & RESET ===== */
        :root { --primary: #2563eb; --bg: #f1f5f9; --text: #1e293b; --white: #ffffff; --radius: 12px; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: var(--bg); color: var(--text); }

        /* ===== MAIN CONTENT ===== */
        .main-content { margin-left: 90px; padding: 30px 40px; min-height: 100vh; }
        
        .page-header h2 { font-size: 26px; font-weight: 700; color: var(--text); margin-bottom: 5px; }
        .page-header p { color: #64748b; font-size: 14px; }

        /* ===== GRID LAYOUT ===== */
        .content-grid { display: grid; grid-template-columns: 1fr 1.5fr; gap: 30px; margin-top: 30px; }
        @media (max-width: 992px) { .content-grid { grid-template-columns: 1fr; } }

        /* ===== CARD & FORM ===== */
        .card { background: var(--white); border-radius: 16px; padding: 25px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; }
        .card-header { font-size: 16px; font-weight: 600; color: var(--primary); padding-bottom: 15px; border-bottom: 2px solid #f1f5f9; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; font-size: 14px; }
        .input-box { position: relative; }
        .input-box i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #94a3b8; }
        .form-control { width: 100%; padding: 12px 15px 12px 40px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 14px; transition: all 0.3s; background: #f8fafc; }
        .form-control:focus { outline: none; border-color: var(--primary); background: white; box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
        textarea.form-control { padding: 15px; min-height: 120px; resize: vertical; }

        .btn-send { width: 100%; padding: 14px; background: linear-gradient(135deg, #2563eb, #1d4ed8); color: white; border: none; border-radius: 12px; font-weight: 600; cursor: pointer; display: flex; justify-content: center; align-items: center; gap: 8px; transition: 0.3s; box-shadow: 0 4px 12px rgba(37,99,235,0.3); }
        .btn-send:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(37,99,235,0.4); }

        /* ===== TABLE ===== */
        .table-responsive { overflow-x: auto; }
        .history-table { width: 100%; border-collapse: collapse; font-size: 14px; }
        .history-table th { text-align: left; padding: 12px; background: #f8fafc; color: #64748b; font-weight: 600; white-space: nowrap; }
        .history-table td { padding: 15px 12px; border-bottom: 1px solid #f1f5f9; color: #334155; vertical-align: top; }
        .history-table tr:hover td { background: #f8fafc; }
        
        /* STATUS BADGE */
        .badge { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; white-space: nowrap; }
        .status-cho_xu_ly { background: #fef9c3; color: #a16207; }
        .status-dang_xu_ly { background: #dbeafe; color: #1e40af; }
        .status-da_xong { background: #dcfce7; color: #15803d; }

        /* ALERT */
        .alert { padding: 15px; border-radius: 10px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; font-size: 14px; }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        
        .reply-box { margin-top: 8px; padding: 10px; background: #f0fdf4; border: 1px dashed #86efac; border-radius: 8px; font-size: 13px; color: #15803d; }
    </style>
</head>
<body>

    <?php include "taskbarhv.php"; ?>

    <div class="main-content">
        <div class="page-header">
            <h2>Hỗ Trợ Hội Viên</h2>
            <p>Gửi thắc mắc hoặc báo cáo sự cố đến Ban Chấp Hành.</p>
        </div>

        <?php if ($message): ?>
            <div class="alert <?= $msg_type == 'success' ? 'alert-success' : 'alert-error' ?>">
                <i class="fa-solid <?= $msg_type == 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
                <span><?= $message ?></span>
            </div>
        <?php endif; ?>

        <div class="content-grid">
            <div class="card">
                <div class="card-header"><i class="fa-regular fa-paper-plane"></i> Tạo yêu cầu mới</div>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Tiêu đề</label>
                        <div class="input-box">
                            <i class="fa-solid fa-heading"></i>
                            <input type="text" name="tieu_de" class="form-control" placeholder="Tóm tắt vấn đề..." required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Nội dung chi tiết</label>
                        <textarea name="noi_dung" class="form-control" placeholder="Mô tả chi tiết..." required></textarea>
                    </div>
                    <button type="submit" name="btn_gui_hotro" class="btn-send">Gửi yêu cầu <i class="fa-solid fa-arrow-right"></i></button>
                </form>
            </div>

            <div class="card">
                <div class="card-header"><i class="fa-solid fa-clock-rotate-left"></i> Lịch sử gửi hỗ trợ</div>
                <div class="table-responsive">
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th>Tiêu đề</th>
                                <th>Ngày gửi</th>
                                <th>Trạng thái</th>
                                <th>Nội dung / Phản hồi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($history) > 0): foreach($history as $row): ?>
                                <tr>
                                    <td style="font-weight: 600; color: var(--primary);"><?= htmlspecialchars($row['tieu_de']) ?></td>
                                    <td><?= date("d/m/Y H:i", strtotime($row['thoi_gian_gui'])) ?></td>
                                    <td>
                                        <?php 
                                            $stt_map = ['cho_xu_ly' => 'Chờ xử lý', 'dang_xu_ly' => 'Đang xử lý', 'da_xong' => 'Đã xong'];
                                            $stt_text = $stt_map[$row['trang_thai']] ?? $row['trang_thai'];
                                        ?>
                                        <span class="badge status-<?= $row['trang_thai'] ?>"><?= $stt_text ?></span>
                                    </td>
                                    <td>
                                        <div style="font-style:italic; margin-bottom: 5px;">"<?= htmlspecialchars($row['noi_dung_ho_tro']) ?>"</div>
                                        <?php if(!empty($row['phan_hoi'])): ?>
                                            <div class="reply-box">
                                                <i class="fa-solid fa-reply"></i> <b>BCH trả lời:</b> <?= htmlspecialchars($row['phan_hoi']) ?>
                                                <div style="font-size: 11px; margin-top:2px; color:#14532d;">(<?= date("d/m/Y H:i", strtotime($row['ngay_phan_hoi'])) ?>)</div>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; else: ?>
                                <tr><td colspan="4" style="text-align:center; padding: 20px;">Bạn chưa gửi yêu cầu nào.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div> 
    </div>
</body>
</html>