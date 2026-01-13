<?php
// 1. KẾT NỐI & CẤU HÌNH
session_start();
require_once 'config.php'; 

// Cấu hình upload
$upload_dir = "uploads/"; 
$max_file_size = 20 * 1024 * 1024; // 20MB
$allowed_types = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'rar', 'jpg', 'png', 'txt'];

if (!file_exists($upload_dir)) { mkdir($upload_dir, 0777, true); }

$msg = ""; $msg_type = "";
if (!isset($_SESSION['id_nguoi_dung'])) { $_SESSION['id_nguoi_dung'] = 10000; }
$current_user_id = $_SESSION['id_nguoi_dung'];

// --- HÀM UPLOAD ---
function uploadFile($file, $upload_dir, $allowed_types, $max_file_size) {
    if ($file['error'] !== 0) return ['status' => false, 'msg' => "Lỗi upload: " . $file['error']];
    if ($file['size'] > $max_file_size) return ['status' => false, 'msg' => "File quá lớn (Max 20MB)."];
    
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed_types)) return ['status' => false, 'msg' => "Định dạng .$ext không cho phép."];

    $clean_name = preg_replace('/[^a-zA-Z0-9._-]/', '', basename($file['name']));
    $target_name = time() . "_" . rand(100,999) . "_" . $clean_name;
    $target_file = $upload_dir . $target_name;

    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        return ['status' => true, 'path' => $target_file];
    }
    return ['status' => false, 'msg' => "Lỗi lưu file server."];
}

// --- XỬ LÝ FORM ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // THÊM MỚI
    if (isset($_POST['btn_add'])) {
        $ten = trim($_POST['ten_tai_lieu']);
        $mo_ta = trim($_POST['mo_ta']);
        $ghi_chu = trim($_POST['ghi_chu']);
        
        if (isset($_FILES['file_upload']) && $_FILES['file_upload']['name'] != '') {
            $upload = uploadFile($_FILES['file_upload'], $upload_dir, $allowed_types, $max_file_size);
            if ($upload['status']) {
                try {
                    $sql = "INSERT INTO TaiLieu (ten_tai_lieu, duong_dan_tep, mo_ta, ghi_chu, id_nguoi_dung, thoi_gian_tai) VALUES (?, ?, ?, ?, ?, NOW())";
                    $stmt = $conn->prepare($sql);
                    $stmt->execute([$ten, $upload['path'], $mo_ta ?: null, $ghi_chu ?: null, $current_user_id]);
                    $msg = "Thêm thành công!"; $msg_type = "success";
                } catch (PDOException $e) {
                    $msg = "Lỗi DB: " . $e->getMessage(); $msg_type = "error";
                    if(file_exists($upload['path'])) unlink($upload['path']);
                }
            } else { $msg = $upload['msg']; $msg_type = "error"; }
        } else { $msg = "Chưa chọn file."; $msg_type = "error"; }
    }

    // CẬP NHẬT
    if (isset($_POST['btn_edit'])) {
        $id = $_POST['id_tai_lieu'];
        $ten = trim($_POST['ten_tai_lieu']);
        $mo_ta = trim($_POST['mo_ta']);
        $ghi_chu = trim($_POST['ghi_chu']);
        $new_path = $_POST['old_file_path'];
        $upload_ok = true;

        if (isset($_FILES['file_upload']) && $_FILES['file_upload']['name'] != '') {
            $upload = uploadFile($_FILES['file_upload'], $upload_dir, $allowed_types, $max_file_size);
            if ($upload['status']) {
                $new_path = $upload['path'];
                if ($_POST['old_file_path'] && file_exists($_POST['old_file_path'])) unlink($_POST['old_file_path']);
            } else { $msg = $upload['msg']; $msg_type = "error"; $upload_ok = false; }
        }

        if ($upload_ok) {
            try {
                $sql = "UPDATE TaiLieu SET ten_tai_lieu=?, duong_dan_tep=?, mo_ta=?, ghi_chu=? WHERE id_tai_lieu=?";
                $stmt = $conn->prepare($sql);
                $stmt->execute([$ten, $new_path, $mo_ta ?: null, $ghi_chu ?: null, $id]);
                $msg = "Cập nhật thành công!"; $msg_type = "success";
            } catch (PDOException $e) { $msg = "Lỗi DB: " . $e->getMessage(); $msg_type = "error"; }
        }
    }
}

// XÓA
if (isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    try {
        $stmt = $conn->prepare("SELECT duong_dan_tep FROM TaiLieu WHERE id_tai_lieu = ?");
        $stmt->execute([$id]);
        $file = $stmt->fetchColumn();
        $conn->prepare("DELETE FROM TaiLieu WHERE id_tai_lieu = ?")->execute([$id]);
        if ($file && file_exists($file)) unlink($file);
        $msg = "Đã xóa!"; $msg_type = "success";
    } catch (PDOException $e) { $msg = "Lỗi: " . $e->getMessage(); $msg_type = "error"; }
}

// LẤY DANH SÁCH
$keyword = $_GET['search'] ?? '';
$sql = "SELECT t.*, n.ho_ten FROM TaiLieu t LEFT JOIN NguoiDung n ON t.id_nguoi_dung = n.id_nguoi_dung 
        WHERE t.ten_tai_lieu LIKE ? OR t.mo_ta LIKE ? ORDER BY t.thoi_gian_tai DESC";
$stmt = $conn->prepare($sql);
$stmt->execute(["%$keyword%", "%$keyword%"]);
$docs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Văn Kiện</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <script src="https://unpkg.com/jszip/dist/jszip.min.js"></script>
    <script src="https://unpkg.com/docx-preview/dist/docx-preview.min.js"></script>
    <script src="https://unpkg.com/xlsx/dist/xlsx.full.min.js"></script>

    <style>
        :root { --primary: #2563eb; --bg: #f8fafc; --text: #334155; --white: #fff; --radius: 8px; }
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Inter',sans-serif; }
        body { background:var(--bg); color:var(--text); font-size: 14px; }
        .main-content { margin-left:90px; padding:30px; min-height:100vh; transition: 0.3s; }
        @media(max-width: 992px) { .main-content { margin-left: 0; } }

        /* UI COMPONENTS */
        .page-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:25px; background: var(--white); padding: 20px; border-radius: var(--radius); box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .page-header h2 { font-size:24px; font-weight:700; color: #1e293b; }
        .btn { padding:10px 18px; border-radius:6px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:8px; border:none; transition:0.2s; text-decoration:none; font-size: 13px; }
        .btn-add { background:var(--primary); color:white; }
        .btn-add:hover { filter: brightness(0.9); }
        
        .toolbar { background:var(--white); padding:15px; border-radius:var(--radius); margin-bottom:20px; display:flex; gap:15px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
        .search-box { flex:1; position:relative; }
        .search-box i { position:absolute; left:12px; top:50%; transform:translateY(-50%); color:#94a3b8; }
        .form-ctrl-search { width:100%; padding:10px 10px 10px 35px; border:1px solid #e2e8f0; border-radius:6px; outline:none; }
        
        /* TABLE */
        .table-wrapper { background:var(--white); border-radius:var(--radius); overflow-x:auto; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        table { width:100%; border-collapse:collapse; min-width: 800px; }
        th, td { padding:14px 20px; text-align:left; border-bottom:1px solid #f1f5f9; vertical-align: middle; }
        th { background:#f8fafc; color:#64748b; font-weight:600; text-transform:uppercase; font-size:11px; }
        tr:hover { background:#f8fafc; }

        .file-info { display:flex; align-items:center; gap: 12px; }
        .file-icon-box { width: 40px; height: 40px; background: #eff6ff; color: var(--primary); display: flex; align-items: center; justify-content: center; border-radius: 8px; font-size: 18px; }
        
        .actions { display:flex; gap:6px; }
        .btn-icon { width:32px; height:32px; border-radius:6px; display:flex; justify-content:center; align-items:center; border:none; cursor:pointer; text-decoration:none; transition:0.2s; }
        .btn-view { background:#e0f2fe; color:#0284c7; }
        .btn-down { background:#dcfce7; color:#15803d; }
        .btn-edit { background:#f3f4f6; color:#4b5563; }
        .btn-del { background:#fef2f2; color:#b91c1c; }
        .btn-icon:hover { transform: translateY(-2px); }

        .alert { padding:12px 16px; border-radius:6px; margin-bottom:20px; display:flex; align-items:center; gap:10px; font-weight: 500; }
        .alert-success { background:#ecfdf5; color:#047857; border: 1px solid #a7f3d0; }
        .alert-error { background:#fef2f2; color:#b91c1c; border: 1px solid #fecaca; }

        /* MODAL */
        .modal { display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:1000; backdrop-filter:blur(2px); align-items: center; justify-content: center; }
        .modal-form { background:white; width:90%; max-width:500px; padding:25px; border-radius:12px; animation:slideDown 0.3s; position:relative; }
        
        /* PREVIEW MODAL */
        .modal-preview { background:white; width:95%; height:95%; border-radius:8px; display:flex; flex-direction:column; overflow:hidden; animation:zoomIn 0.2s; position:relative; }
        
        @keyframes slideDown { from{transform:translateY(-20px);opacity:0} to{transform:translateY(0);opacity:1} }
        @keyframes zoomIn { from{transform:scale(0.95);opacity:0} to{transform:scale(1);opacity:1} }
        
        .close-btn { position:absolute; right:15px; top:15px; font-size:24px; cursor:pointer; color:#64748b; z-index:100; }
        .close-btn:hover { color: #ef4444; }

        .preview-header { padding: 15px; border-bottom: 1px solid #e2e8f0; background: #f1f5f9; display: flex; justify-content: space-between; align-items: center; }
        .preview-body { flex: 1; overflow: auto; background: #e5e7eb; display: flex; justify-content: center; padding: 20px; }
        
        /* Containers for Preview */
        #docx-container { background: white; padding: 40px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); width: 100%; max-width: 900px; min-height: 100%; }
        #excel-container { background: white; padding: 20px; width: 100%; overflow: auto; }
        #excel-container table { width: auto; border-collapse: collapse; }
        #excel-container td, #excel-container th { border: 1px solid #cbd5e1; padding: 4px 8px; font-size: 12px; }
        iframe.preview-frame { width: 100%; height: 100%; border: none; background: white; }
        img.preview-img { max-width: 100%; max-height: 100%; object-fit: contain; }

        .form-group { margin-bottom:15px; }
        .form-group label { display:block; margin-bottom:6px; font-weight:500; font-size:13px; color:#475569; }
        .modal-input { width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:6px; outline:none; }
        .btn-submit { width:100%; padding:12px; background:var(--primary); color:white; border:none; border-radius:6px; font-weight:600; cursor:pointer; margin-top:10px; }
        .file-upload-wrapper { border: 2px dashed #cbd5e1; padding: 25px; text-align: center; border-radius: 8px; cursor: pointer; color: #64748b; background: #f8fafc; }
    </style>
</head>
<body>

    <?php include 'taskbarbch.php'; ?>

    <div class="main-content">
        <div class="page-header">
            <div>
                <h2>Quản Lý Văn Kiện</h2>
                <p style="color:#64748b; font-size: 13px; margin-top: 4px;">Kho lưu trữ và chia sẻ tài liệu nội bộ.</p>
            </div>
            <button class="btn btn-add" onclick="openForm('add')"><i class="fa-solid fa-cloud-arrow-up"></i> Tải Tài Liệu</button>
        </div>

        <?php if ($msg): ?>
            <div class="alert <?= $msg_type == 'success' ? 'alert-success' : 'alert-error' ?>">
                <i class="fa-solid <?= $msg_type == 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i> <?= $msg ?>
            </div>
        <?php endif; ?>

        <form method="GET" class="toolbar">
            <div class="search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="search" class="form-ctrl-search" placeholder="Tìm kiếm..." value="<?= htmlspecialchars($keyword) ?>">
            </div>
            <button type="submit" class="btn" style="background: #e2e8f0; color: #475569;">Tìm</button>
        </form>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th style="width: 35%;">Tên Tài Liệu</th>
                        <th style="width: 25%;">Mô Tả</th>
                        <th style="width: 15%;">Người Đăng</th>
                        <th style="width: 15%;">Ngày Đăng</th>
                        <th style="width: 10%;">Thao Tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($docs) > 0): foreach($docs as $d): 
                        $path = $d['duong_dan_tep'] ?? '';
                        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
                        
                        $icon = 'fa-file';
                        if(in_array($ext, ['doc','docx'])) $icon = 'fa-file-word';
                        elseif(in_array($ext, ['xls','xlsx'])) $icon = 'fa-file-excel';
                        elseif($ext == 'pdf') $icon = 'fa-file-pdf';
                        elseif(in_array($ext, ['jpg','png'])) $icon = 'fa-file-image';
                    ?>
                    <tr>
                        <td>
                            <div class="file-info">
                                <div class="file-icon-box"><i class="fa-regular <?= $icon ?>"></i></div>
                                <div>
                                    <div style="font-weight: 600; color: #334155;"><?= htmlspecialchars($d['ten_tai_lieu'] ?? '') ?></div>
                                    <?php if(!empty($d['ghi_chu'])): ?>
                                        <div style="font-size:11px; color:#ef4444; margin-top:2px;">
                                            <i class="fa-solid fa-circle-info"></i> <?= htmlspecialchars($d['ghi_chu'] ?? '') ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td style="color:#64748b; font-size: 13px;"><?= htmlspecialchars($d['mo_ta'] ?? '') ?></td>
                        <td><span style="background: #f1f5f9; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 500;"><?= htmlspecialchars($d['ho_ten'] ?? 'Unknown') ?></span></td>
                        <td style="color:#64748b; font-size: 13px;"><?= date('d/m/Y H:i', strtotime($d['thoi_gian_tai'])) ?></td>
                        <td>
                            <div class="actions">
                                <button class="btn-icon btn-view" onclick="previewFile('<?= $path ?>', '<?= $ext ?>')" title="Xem trước"><i class="fa-solid fa-eye"></i></button>
                                <a href="<?= $path ?>" download class="btn-icon btn-down" title="Tải xuống"><i class="fa-solid fa-download"></i></a>
                                <button class="btn-icon btn-edit" onclick="openForm('edit', this)" 
                                    data-id="<?= $d['id_tai_lieu'] ?>" 
                                    data-ten="<?= htmlspecialchars($d['ten_tai_lieu'] ?? '') ?>" 
                                    data-mota="<?= htmlspecialchars($d['mo_ta'] ?? '') ?>" 
                                    data-ghichu="<?= htmlspecialchars($d['ghi_chu'] ?? '') ?>" 
                                    data-file="<?= $path ?>">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <a href="?delete_id=<?= $d['id_tai_lieu'] ?>" class="btn-icon btn-del" onclick="return confirm('Xóa tài liệu này?')" title="Xóa"><i class="fa-solid fa-trash"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="5" style="text-align:center; padding:30px; color:#94a3b8;">Trống</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="modalForm" class="modal">
        <div class="modal-form">
            <span class="close-btn" onclick="closeModal('modalForm')">&times;</span>
            <h3 id="formTitle" style="margin-bottom: 20px; color: var(--primary);">Thêm Tài Liệu</h3>
            <form method="POST" enctype="multipart/form-data" id="frmDoc">
                <input type="hidden" name="id_tai_lieu" id="inpId">
                <input type="hidden" name="old_file_path" id="inpOldFile">
                <div class="form-group">
                    <label>Tên tài liệu <span style="color:red">*</span></label>
                    <input type="text" name="ten_tai_lieu" id="inpTen" class="modal-input" required>
                </div>
                <div class="form-group">
                    <label>File đính kèm</label>
                    <div class="file-upload-wrapper" onclick="document.getElementById('inpFile').click()">
                        <i class="fa-solid fa-cloud-arrow-up" style="font-size:24px;"></i><br>
                        <span id="fileName">Chọn file (PDF, Word, Excel, Ảnh)</span>
                    </div>
                    <input type="file" name="file_upload" id="inpFile" style="display:none;" onchange="updateFile(this)">
                </div>
                <div class="form-group"><label>Mô tả</label><input type="text" name="mo_ta" id="inpMoTa" class="modal-input"></div>
                <div class="form-group"><label>Ghi chú</label><input type="text" name="ghi_chu" id="inpGhiChu" class="modal-input"></div>
                <button type="submit" name="btn_add" id="btnSubmit" class="btn-submit">Lưu</button>
            </form>
        </div>
    </div>

    <div id="modalPreview" class="modal">
        <div class="modal-preview">
            <div class="preview-header">
                <h3 style="font-size:16px; margin:0;"><i class="fa-solid fa-eye"></i> Xem trước tài liệu</h3>
                <span class="close-btn" onclick="closeModal('modalPreview')" style="position:static;">&times;</span>
            </div>
            <div class="preview-body" id="previewContent">
                </div>
        </div>
    </div>

    <script>
        const modalForm = document.getElementById('modalForm');
        const modalPreview = document.getElementById('modalPreview');
        const previewContent = document.getElementById('previewContent');

        function updateFile(input) {
            if(input.files[0]) document.getElementById('fileName').innerText = input.files[0].name;
        }

        function openForm(mode, btn = null) {
            modalForm.style.display = 'flex';
            const form = document.getElementById('frmDoc');
            if (mode === 'add') {
                document.getElementById('formTitle').innerText = 'Thêm Mới';
                document.getElementById('btnSubmit').name = 'btn_add';
                document.getElementById('btnSubmit').innerText = 'Tải Lên';
                form.reset(); document.getElementById('fileName').innerText = 'Chọn file...';
                document.getElementById('inpId').value = '';
                document.getElementById('inpFile').required = true;
            } else {
                document.getElementById('formTitle').innerText = 'Cập Nhật';
                document.getElementById('btnSubmit').name = 'btn_edit';
                document.getElementById('btnSubmit').innerText = 'Lưu Thay Đổi';
                document.getElementById('inpFile').required = false;
                
                document.getElementById('inpId').value = btn.dataset.id;
                document.getElementById('inpTen').value = btn.dataset.ten;
                document.getElementById('inpMoTa').value = btn.dataset.mota;
                document.getElementById('inpGhiChu').value = btn.dataset.ghichu;
                document.getElementById('inpOldFile').value = btn.dataset.file;
                document.getElementById('fileName').innerText = 'Đang giữ: ' + btn.dataset.file.split('/').pop();
            }
        }

        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
            if(id === 'modalPreview') previewContent.innerHTML = ''; // Clear preview data
        }

        // --- XỬ LÝ PREVIEW CAO CẤP ---
        async function previewFile(url, ext) {
            modalPreview.style.display = 'flex';
            previewContent.innerHTML = '<div style="text-align:center; padding-top:50px; color:#64748b;"><i class="fa-solid fa-spinner fa-spin fa-2x"></i><br>Đang tải tài liệu...</div>';
            
            // 1. Nếu là DOCX (WORD)
            if (ext === 'docx') {
                try {
                    const response = await fetch(url);
                    const blob = await response.blob();
                    previewContent.innerHTML = '<div id="docx-container"></div>';
                    docx.renderAsync(blob, document.getElementById("docx-container"))
                        .then(x => console.log("Docx rendered"));
                } catch (e) {
                    previewContent.innerHTML = '<p style="color:red">Lỗi tải file Word: '+e.message+'</p>';
                }
            } 
            // 2. Nếu là XLSX (EXCEL)
            else if (ext === 'xlsx' || ext === 'xls') {
                try {
                    const response = await fetch(url);
                    const arrayBuffer = await response.arrayBuffer();
                    const workbook = XLSX.read(arrayBuffer, {type: 'array'});
                    const firstSheetName = workbook.SheetNames[0];
                    const worksheet = workbook.Sheets[firstSheetName];
                    const html = XLSX.utils.sheet_to_html(worksheet);
                    previewContent.innerHTML = '<div id="excel-container">' + html + '</div>';
                } catch (e) {
                    previewContent.innerHTML = '<p style="color:red">Lỗi tải file Excel: '+e.message+'</p>';
                }
            }
            // 3. Nếu là ẢNH
            else if (['jpg','jpeg','png','gif','bmp'].includes(ext)) {
                previewContent.innerHTML = `<img src="${url}" class="preview-img">`;
            }
            // 4. Nếu là PDF hoặc Text
            else if (['pdf','txt'].includes(ext)) {
                previewContent.innerHTML = `<iframe src="${url}" class="preview-frame"></iframe>`;
            }
            // 5. Khác
            else {
                previewContent.innerHTML = `
                    <div style="text-align:center; padding-top:50px;">
                        <i class="fa-solid fa-file-circle-question" style="font-size:50px; color:#cbd5e1;"></i>
                        <p style="margin-top:15px; color:#475569;">Định dạng <b>.${ext}</b> chưa hỗ trợ xem trước.</p>
                        <a href="${url}" download class="btn btn-add" style="margin-top:10px;">Tải về máy</a>
                    </div>`;
            }
        }

        window.onclick = function(e) {
            if (e.target == modalForm) closeModal('modalForm');
            if (e.target == modalPreview) closeModal('modalPreview');
        }
    </script>
</body>
</html>