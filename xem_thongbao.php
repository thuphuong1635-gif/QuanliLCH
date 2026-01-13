<?php
// 1. KHỞI ĐỘNG SESSION & KẾT NỐI
session_start();
require_once "config.php"; 

// 2. KIỂM TRA ĐĂNG NHẬP (Bắt buộc)
if (!isset($_SESSION['id_nguoi_dung'])) {
    header("Location: login.php");
    exit();
}

// 3. XỬ LÝ TÌM KIẾM & LẤY DANH SÁCH THÔNG BÁO
$notification_list = [];
$search_keyword = isset($_GET['tim_kiem']) ? trim($_GET['tim_kiem']) : '';

try {
    $sql = "SELECT tb.*, nd.ho_ten, nd.chuc_vu 
            FROM ThongBao tb 
            JOIN NguoiDung nd ON tb.id_nguoi_dung = nd.id_nguoi_dung ";

    if (!empty($search_keyword)) {
        $sql .= " WHERE tb.noi_dung LIKE :keyword ";
    }
    
    $sql .= " ORDER BY tb.ngay_tao DESC"; 

    $stmt = $conn->prepare($sql);
    
    if (!empty($search_keyword)) {
        $stmt->execute([':keyword' => "%$search_keyword%"]);
    } else {
        $stmt->execute();
    }
    
    $notification_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // Xử lý lỗi
}

// 4. HÀM LẤY FILE ĐÍNH KÈM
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

function getChucVuLabel($chuc_vu) {
    if ($chuc_vu == 'QTV' || $chuc_vu == 'BCHLCH' || $chuc_vu == 'CHT') return 'Ban Chấp Hành';
    return 'Thành viên';
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Bảng Tin Thông Báo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        body { background-color: #f1f5f9; font-family: 'Segoe UI', sans-serif; color: #334155; }
        .main-content { margin-left: 90px; padding: 40px; }
        .container-feed { max-width: 800px; margin: 0 auto; }
        .search-box { background: white; padding: 20px; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); margin-bottom: 30px; }
        .feed-item { background: white; border-radius: 16px; padding: 25px; margin-bottom: 25px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); border: 1px solid #f1f5f9; }
        .feed-header { display: flex; align-items: flex-start; margin-bottom: 15px; }
        .sender-avatar { width: 45px; height: 45px; background-color: #e0f2fe; color: #0284c7; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 18px; margin-right: 15px; }
        .sender-info h6 { margin: 0; font-weight: 700; color: #0f172a; }
        .post-time { margin-left: auto; font-size: 0.85rem; color: #94a3b8; }
        .feed-body { font-size: 1rem; line-height: 1.6; color: #1e293b; margin-bottom: 15px; }
        
        /* File đính kèm */
        .attachment-box { background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 10px 15px; display: inline-flex; align-items: center; margin-top: 10px; margin-right: 10px; text-decoration: none; color: #334155; font-size: 0.9rem; cursor: pointer; transition: 0.2s; }
        .attachment-box:hover { background-color: #e0f2fe; border-color: #bae6fd; color: #0369a1; }
        
        /* Modal Style */
        .modal-pdf { background: rgba(15, 23, 42, 0.9); }
        .modal-pdf .modal-content { border-radius: 16px; border: none; height: 90vh; }
        .pdf-iframe { width: 100%; height: 100%; border-radius: 0 0 16px 16px; }

        .badge-new { background: #ef4444; color: white; font-size: 0.7rem; padding: 2px 8px; border-radius: 4px; margin-left: 8px; animation: pulse 2s infinite; }
        @keyframes pulse { 0% { opacity: 1; } 50% { opacity: 0.7; } 100% { opacity: 1; } }
        .page-title { font-size: 24px; font-weight: 800; color: #1e293b; margin-bottom: 5px; }
    </style>
</head>
<body>

    <?php include "taskbarhv.php"; ?>

    <div class="main-content">
        <div class="container-feed">
            <div class="text-center">
                <div class="page-title">Bảng Tin Thông Báo</div>
                <p class="text-muted">Cập nhật tin tức mới nhất từ Ban Chấp Hành</p>
            </div>

            <div class="search-box">
                <form action="" method="GET">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 ps-3 rounded-start-pill text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                        <input type="text" name="tim_kiem" class="form-control border-start-0 py-2 rounded-end-pill shadow-none" placeholder="Tìm kiếm nội dung..." value="<?php echo htmlspecialchars($search_keyword); ?>">
                    </div>
                </form>
            </div>

            <div class="feed-list">
                <?php if (empty($notification_list)): ?>
                    <div class="text-center py-5 text-muted"><p>Không tìm thấy thông báo nào.</p></div>
                <?php else: ?>
                    <?php foreach ($notification_list as $tb): ?>
                        <?php 
                            $date = date_create($tb['ngay_tao']);
                            $files = getAttachments($conn, $tb['id_thong_bao']); 
                            $is_new = (time() - strtotime($tb['ngay_tao'])) < (3 * 86400);
                            $avatar_char = mb_substr($tb['ho_ten'], 0, 1);
                        ?>

                        <div class="feed-item">
                            <div class="feed-header">
                                <div class="sender-avatar"><?php echo $avatar_char; ?></div>
                                <div class="sender-info">
                                    <h6><?php echo htmlspecialchars($tb['ho_ten']); ?><?php if($is_new) echo '<span class="badge-new">MỚI</span>'; ?></h6>
                                    <span><?php echo getChucVuLabel($tb['chuc_vu']); ?></span>
                                </div>
                                <div class="post-time"><?php echo date_format($date, "d/m/Y"); ?></div>
                            </div>

                            <div class="feed-body"><?php echo nl2br(htmlspecialchars($tb['noi_dung'])); ?></div>

                            <?php if (!empty($files)): ?>
                                <div class="border-top pt-3 mt-3">
                                    <div class="small fw-bold text-muted mb-2"><i class="fa-solid fa-paperclip me-1"></i>Tài liệu đính kèm:</div>
                                    <div class="d-flex flex-wrap">
                                        <?php foreach ($files as $file): ?>
                                            <?php 
                                                $ext = strtolower(pathinfo($file['duong_dan_tep'], PATHINFO_EXTENSION));
                                                $is_pdf = ($ext === 'pdf');
                                            ?>
                                            <?php if ($is_pdf): ?>
                                                <div class="attachment-box" onclick="previewPDF('<?php echo $file['duong_dan_tep']; ?>', '<?php echo htmlspecialchars($file['ten_tai_lieu']); ?>')">
                                                    <i class="fa-regular fa-file-pdf me-2 text-danger"></i>
                                                    <?php echo htmlspecialchars($file['ten_tai_lieu']); ?>
                                                    <i class="fa-solid fa-eye ms-2 small text-muted"></i>
                                                </div>
                                            <?php else: ?>
                                                <a href="<?php echo $file['duong_dan_tep']; ?>" target="_blank" class="attachment-box">
                                                    <i class="fa-regular fa-file me-2 text-primary"></i>
                                                    <?php echo htmlspecialchars($file['ten_tai_lieu']); ?>
                                                </a>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="modal fade modal-pdf" id="pdfModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="pdfTitle">Xem tài liệu</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-0">
                    <iframe id="pdfFrame" class="pdf-iframe" src=""></iframe>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function previewPDF(fileUrl, fileName) {
            const modal = new bootstrap.Modal(document.getElementById('pdfModal'));
            const frame = document.getElementById('pdfFrame');
            document.getElementById('pdfTitle').innerText = fileName;
            
            // Sử dụng thư viện PDF.js Viewer miễn phí từ Cloudflare để hiển thị file PDF chuyên nghiệp
            // Ghi chú: Nếu file của bạn cùng tên miền, dùng fileUrl trực tiếp.
            // Để ổn định nhất, chúng ta nạp vào trình xem của trình duyệt.
            frame.src = fileUrl;
            
            modal.show();
        }

        // Xóa src khi đóng modal để giải phóng tài nguyên
        document.getElementById('pdfModal').addEventListener('hidden.bs.modal', function () {
            document.getElementById('pdfFrame').src = '';
        });
    </script>
</body>
</html>