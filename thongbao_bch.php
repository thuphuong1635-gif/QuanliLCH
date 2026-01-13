<?php
// 1. KHỞI ĐỘNG SESSION & KẾT NỐI
session_start();
require_once "config.php"; 

// 2. KIỂM TRA ĐĂNG NHẬP
if (!isset($_SESSION['id_nguoi_dung'])) {
    header("Location: login.php");
    exit();
}
$current_user_id = $_SESSION['id_nguoi_dung'];

$message = "";
$msg_type = "";

// --- LẤY DANH SÁCH TÀI LIỆU ---
$list_tailieu = [];
try {
    $sql_tl = "SELECT id_tai_lieu, ten_tai_lieu FROM TaiLieu ORDER BY thoi_gian_tai DESC";
    $stmt_tl = $conn->prepare($sql_tl);
    $stmt_tl->execute();
    $list_tailieu = $stmt_tl->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

// 3. XỬ LÝ GỬI THÔNG BÁO
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['btn_gui_thong_bao'])) {
    $noi_dung = trim($_POST['noi_dung']);
    $tai_lieu_ids = isset($_POST['dinh_kem']) ? $_POST['dinh_kem'] : [];

    if (!empty($noi_dung)) {
        try {
            $conn->beginTransaction();

            // Insert Thông Báo
            $sql = "INSERT INTO ThongBao (noi_dung, id_nguoi_dung) VALUES (:noi_dung, :id_nguoi_dung)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([':noi_dung' => $noi_dung, ':id_nguoi_dung' => $current_user_id]);
            $id_thong_bao_moi = $conn->lastInsertId();

            // Insert Đính Kèm
            if (!empty($tai_lieu_ids)) {
                $sql_dk = "INSERT INTO ThongBao_TaiLieu (id_thong_bao, id_tai_lieu) VALUES (:id_tb, :id_tl)";
                $stmt_dk = $conn->prepare($sql_dk);
                foreach ($tai_lieu_ids as $id_tl) {
                    $stmt_dk->execute([':id_tb' => $id_thong_bao_moi, ':id_tl' => $id_tl]);
                }
            }

            $conn->commit();
            $message = "Đã gửi thông báo thành công!";
            $msg_type = "success";

        } catch (PDOException $e) {
            $conn->rollBack();
            $message = "Lỗi hệ thống: " . $e->getMessage();
            $msg_type = "danger";
        }
    } else {
        $message = "Nội dung không được để trống.";
        $msg_type = "warning";
    }
}

// 4. LẤY LỊCH SỬ
$history_list = [];
$search_keyword = isset($_GET['tim_kiem']) ? trim($_GET['tim_kiem']) : '';

try {
    if (!empty($search_keyword)) {
        $sql_get = "SELECT * FROM ThongBao WHERE noi_dung LIKE :keyword ORDER BY ngay_tao DESC";
        $stmt = $conn->prepare($sql_get);
        $stmt->execute([':keyword' => "%$search_keyword%"]);
    } else {
        $sql_get = "SELECT * FROM ThongBao ORDER BY ngay_tao DESC";
        $stmt = $conn->prepare($sql_get);
        $stmt->execute();
    }
    $history_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {}

function getAttachments($conn, $id_thong_bao) {
    try {
        $sql = "SELECT tl.ten_tai_lieu, tl.duong_dan_tep 
                FROM ThongBao_TaiLieu tbtl
                JOIN TaiLieu tl ON tbtl.id_tai_lieu = tl.id_tai_lieu
                WHERE tbtl.id_thong_bao = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$id_thong_bao]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) { return []; }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản Lý Thông Báo - BCH</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        body { background-color: #f8fafc; font-family: 'Segoe UI', sans-serif; color: #0f172a; }
        .main-content { margin-left: 90px; padding: 30px 40px; }
        .card-modern { background: white; border-radius: 20px; padding: 30px; border: none; box-shadow: 0 12px 30px rgba(0,0,0,0.06); height: 100%; }
        
        .form-floating > .form-control { border: 2px solid #e2e8f0; border-radius: 12px; resize: none; }
        .form-floating > .form-control:focus { border-color: #3b82f6; box-shadow: none; }
        
        .btn-send { background-color: #2563eb; color: white; border-radius: 10px; padding: 12px 24px; font-weight: 600; border: none; transition: 0.3s; }
        .btn-send:hover { background-color: #1d4ed8; }

        .attachment-select-box { border: 2px solid #e2e8f0; border-radius: 12px; max-height: 150px; overflow-y: auto; padding: 10px; background: #f8fafc; }
        .form-check-input:checked { background-color: #2563eb; border-color: #2563eb; }

        .timeline { border-left: 2px solid #e2e8f0; padding-left: 25px; margin-left: 10px; margin-top: 20px; }
        .timeline-item { position: relative; margin-bottom: 30px; }
        .timeline-dot { position: absolute; left: -31px; top: 5px; width: 14px; height: 14px; border-radius: 50%; background-color: #2563eb; border: 3px solid #fff; box-shadow: 0 0 0 2px #e2e8f0; }
        .timeline-content { background: #f1f5f9; padding: 15px 20px; border-radius: 12px; }
        .time-label { font-size: 0.85rem; color: #64748b; margin-bottom: 6px; display: block; }
        
        .attachment-tag { display: inline-block; background: #fff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 4px 10px; margin-top: 8px; margin-right: 5px; font-size: 0.85rem; color: #334155; text-decoration: none; transition: all 0.2s; }
        .attachment-tag:hover { background: #e2e8f0; color: #0f172a; }

        .search-mini .input-group-text { background: #f8fafc; border: 1px solid #e2e8f0; border-right: 0; color: #94a3b8; }
        .search-mini .form-control { background: #f8fafc; border: 1px solid #e2e8f0; border-left: 0; font-size: 0.95rem; }
        .search-mini:focus-within .input-group-text, .search-mini:focus-within .form-control { border-color: #3b82f6; background: #fff; }
        .page-title { font-size: 24px; font-weight: bold; margin-bottom: 25px; color: #1e293b; }
        
        /* Hiệu ứng mờ dần cho Alert */
        .alert.fade-out {
            opacity: 0;
            transition: opacity 0.5s ease-out;
        }
    </style>
</head>
<body>

    <?php include "taskbarbch.php"; ?>

    <div class="main-content">
        <div class="page-title"><i class="fa-solid fa-bullhorn me-2 text-primary"></i>Quản Lý Thông Báo</div>

        <?php if (!empty($message)): ?>
            <div id="auto-dismiss-alert" class="alert alert-<?php echo $msg_type; ?> border-0 rounded-3 shadow-sm d-flex align-items-center mb-4" role="alert">
                <i class="<?php echo ($msg_type == 'success') ? 'fa-solid fa-circle-check' : 'fa-solid fa-triangle-exclamation'; ?> me-2 fs-5"></i>
                <div><?php echo $message; ?></div>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-5">
                <div class="card-modern">
                    <h5 class="fw-bold mb-4 text-dark">Soạn thông báo mới</h5>
                    <form action="" method="POST">
                        <div class="form-floating mb-3">
                            <textarea class="form-control" placeholder="Nội dung..." id="floatingTextarea" name="noi_dung" style="height: 200px" required></textarea>
                            <label for="floatingTextarea" class="text-secondary">Nội dung chi tiết...</label>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold small text-muted"><i class="fa-solid fa-paperclip me-1"></i>Đính kèm tài liệu</label>
                            <div class="attachment-select-box">
                                <?php if(empty($list_tailieu)): ?>
                                    <div class="text-center small text-muted py-3">Chưa có tài liệu.</div>
                                <?php else: ?>
                                    <?php foreach ($list_tailieu as $tl): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="dinh_kem[]" value="<?php echo $tl['id_tai_lieu']; ?>" id="file_<?php echo $tl['id_tai_lieu']; ?>">
                                            <label class="form-check-label text-truncate w-100" for="file_<?php echo $tl['id_tai_lieu']; ?>">
                                                <i class="fa-regular fa-file-lines me-1 text-secondary"></i><?php echo htmlspecialchars($tl['ten_tai_lieu']); ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center">
                            <div class="text-muted small"><i class="fa-solid fa-earth-americas me-1"></i>Công khai</div>
                            <button type="submit" name="btn_gui_thong_bao" class="btn-send w-50">
                                <i class="fa-regular fa-paper-plane me-2"></i>Gửi ngay
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card-modern">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0 text-dark">Lịch sử gửi tin</h5>
                        <span class="badge bg-primary rounded-pill"><?php echo count($history_list); ?></span>
                    </div>

                    <form action="" method="GET" class="mb-2">
                        <div class="input-group search-mini">
                            <span class="input-group-text rounded-start-pill ps-3"><i class="fa-solid fa-magnifying-glass"></i></span>
                            <input type="text" name="tim_kiem" class="form-control rounded-end-pill py-2" placeholder="Tìm kiếm..." value="<?php echo htmlspecialchars($search_keyword); ?>">
                        </div>
                    </form>

                    <div style="max-height: 550px; overflow-y: auto; padding-right: 10px;">
                        <?php if (empty($history_list)): ?>
                            <div class="text-center text-muted py-5">
                                <i class="fa-regular fa-folder-open fa-3x mb-3 opacity-25"></i>
                                <p><?php echo empty($search_keyword) ? 'Chưa có thông báo.' : 'Không tìm thấy kết quả.'; ?></p>
                            </div>
                        <?php else: ?>
                            <div class="timeline">
                                <?php foreach ($history_list as $tb): ?>
                                    <?php 
                                        $date = date_create($tb['ngay_tao']);
                                        $files = getAttachments($conn, $tb['id_thong_bao']); 
                                    ?>
                                    <div class="timeline-item">
                                        <div class="timeline-dot"></div>
                                        <div class="time-label">
                                            <i class="fa-regular fa-clock me-1"></i><?php echo date_format($date, "H:i - d/m/Y"); ?>
                                        </div>
                                        <div class="timeline-content text-dark">
                                            <div class="mb-2"><?php echo nl2br(htmlspecialchars($tb['noi_dung'])); ?></div>
                                            <?php if (!empty($files)): ?>
                                                <div class="border-top pt-2 mt-2">
                                                    <small class="text-muted d-block mb-1"><i class="fa-solid fa-paperclip"></i> Tài liệu đính kèm:</small>
                                                    <?php foreach ($files as $file): ?>
                                                        <a href="<?php echo $file['duong_dan_tep']; ?>" target="_blank" class="attachment-tag">
                                                            <i class="fa-regular fa-file-pdf text-danger me-1"></i><?php echo htmlspecialchars($file['ten_tai_lieu']); ?>
                                                        </a>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // Lấy phần tử thông báo
            var alertBox = document.getElementById('auto-dismiss-alert');
            
            // Nếu thông báo tồn tại
            if (alertBox) {
                setTimeout(function() {
                    // Thêm class để kích hoạt hiệu ứng mờ dần (CSS fade-out)
                    alertBox.classList.add('fade-out');
                    
                    // Sau khi mờ xong (0.5s) thì xóa hẳn khỏi DOM
                    setTimeout(function() {
                        alertBox.remove();
                    }, 500); // Thời gian chờ khớp với transition trong CSS
                    
                }, 5000); // 5000ms = 5 giây
            }
        });
    </script>
</body>
</html>