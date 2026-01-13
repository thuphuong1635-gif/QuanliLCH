<?php
session_start();
require_once "config.php";

// --- 1. XỬ LÝ LOGIC (THÊM / SỬA / XÓA CHI HỘI) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    
    $ten = trim($_POST['ten_chi_hoi']);
    $id  = isset($_POST['id_chi_hoi']) ? (int)$_POST['id_chi_hoi'] : 0;

    // THÊM & SỬA
    if ($_POST['action'] == 'save') {
        if (!empty($ten)) {
            if ($id > 0) {
                // Update
                $stmt = $conn->prepare("UPDATE ChiHoi SET ten_chi_hoi = ? WHERE id_chi_hoi = ?");
                $stmt->execute([$ten, $id]);
            } else {
                // Insert
                $stmt = $conn->prepare("INSERT INTO ChiHoi (ten_chi_hoi) VALUES (?)");
                $stmt->execute([$ten]);
            }
        }
    } 
    // XÓA
    elseif ($_POST['action'] == 'delete' && $id > 0) {
        $stmt = $conn->prepare("DELETE FROM ChiHoi WHERE id_chi_hoi = ?");
        $stmt->execute([$id]);
    }
    
    // Refresh trang
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// --- 2. LẤY DANH SÁCH CHI HỘI + ĐẾM SỐ LƯỢNG ---
$keyword = isset($_GET['q']) ? trim($_GET['q']) : '';
$sql = "SELECT ch.*, COUNT(nd.id_nguoi_dung) as so_luong 
        FROM ChiHoi ch 
        LEFT JOIN NguoiDung nd ON ch.id_chi_hoi = nd.id_chi_hoi 
        WHERE ch.ten_chi_hoi LIKE ? 
        GROUP BY ch.id_chi_hoi ORDER BY ch.id_chi_hoi DESC";
$stmt = $conn->prepare($sql);
$stmt->execute(["%$keyword%"]);
$listChiHoi = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Quản lý Chi hội | Admin</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    :root {
        --primary: #2563eb; 
        --bg-body: #f8fafc; 
        --bg-card: #ffffff; 
        --text-main: #0f172a; 
        --text-muted: #64748b; 
        --border: #e2e8f0;
    }
    * { margin:0; padding:0; box-sizing:border-box; font-family:'Inter', sans-serif; }
    body { display:flex; background:var(--bg-body); color:var(--text-main); min-height:100vh; }
    
    /* --- MAIN CONTENT (ĐÃ CHỈNH LỀ ĐỂ TRÁNH SIDEBAR) --- */
    .main { 
        margin-left: 90px; /* Khớp với chiều rộng Sidebar của bạn */
        flex: 1; 
        padding: 40px; 
        width: calc(100% - 90px); /* Đảm bảo không bị tràn ngang */
    }

    /* HEADER */
    .page-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:30px; flex-wrap: wrap; gap: 20px; }
    .page-title h2 { font-size:28px; font-weight:800; color:#1e3a8a; }
    .page-title p { color:var(--text-muted); font-size:14px; margin-top:5px; }

    /* TOOLBAR */
    .toolbar { display:flex; gap:12px; }
    .search-box { position:relative; }
    .search-box input { width:300px; padding:12px 20px 12px 40px; border-radius:99px; border:1px solid #cbd5e1; outline:none; transition:0.2s; }
    .search-box input:focus { border-color:var(--primary); box-shadow:0 0 0 3px rgba(37,99,235,0.1); }
    .search-icon { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:#94a3b8; }
    
    .btn-add { background:#10b981; color:white; border:none; padding:10px 20px; border-radius:99px; cursor:pointer; font-weight:600; display:flex; align-items:center; gap:8px; box-shadow:0 4px 6px rgba(16, 185, 129, 0.2); transition:0.2s; }
    .btn-add:hover { background:#059669; transform:translateY(-2px); }

    /* GRID CARDS */
    .grid-container { display:grid; grid-template-columns:repeat(auto-fill, minmax(320px, 1fr)); gap:24px; }
    
    .card {
        background:var(--bg-card); border-radius:16px; padding:24px;
        box-shadow:0 4px 6px -1px rgba(0,0,0,0.05); border:1px solid var(--border);
        transition:0.3s; display:flex; flex-direction:column; justify-content:space-between;
        position: relative; overflow: hidden;
    }
    .card:hover { transform:translateY(-5px); box-shadow:0 15px 20px -5px rgba(0,0,0,0.1); border-color:#bfdbfe; }
    
    /* Họa tiết trang trí */
    .card::after { content:''; position:absolute; top:-30px; right:-30px; width:80px; height:80px; background:linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%); border-radius:50%; z-index:0; opacity: 0.5; }
    
    .card-content { position:relative; z-index:1; }
    
    .card-title { 
        font-size:18px; font-weight:700; margin-bottom:15px; color:#1e293b; 
        display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; height: 50px; line-height: 1.4;
    }
    .card-meta { font-size:13px; color:#64748b; margin-bottom:20px; display:flex; align-items:center; gap:10px; }
    .badge { background:#f1f5f9; padding:4px 8px; border-radius:6px; font-weight:600; font-size:12px; color: #475569; }

    /* FOOTER CARD */
    .card-actions { 
        border-top:1px solid #f1f5f9; padding-top:15px; margin-top:10px;
        display:flex; justify-content:space-between; align-items:center; position:relative; z-index:1;
    }

    .btn-view { 
        text-decoration:none; color:var(--primary); font-weight:600; font-size:14px; 
        display:flex; align-items:center; gap:5px; transition:0.2s;
    }
    .btn-view:hover { gap:8px; }

    .action-group { display:flex; gap:8px; }
    .btn-icon { width:32px; height:32px; border:none; border-radius:8px; cursor:pointer; display:flex; align-items:center; justify-content:center; transition:0.2s; font-size:14px; background: #f8fafc; color:#64748b; }
    .btn-edit:hover { background:#fef3c7; color:#d97706; }
    .btn-delete:hover { background:#fee2e2; color:#dc2626; }

    /* MODAL */
    .modal { display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center; backdrop-filter:blur(2px); }
    .modal-content { background:#fff; padding:30px; border-radius:20px; width:420px; box-shadow:0 20px 25px -5px rgba(0,0,0,0.1); animation:slideDown 0.3s ease; }
    @keyframes slideDown { from{transform:translateY(-20px);opacity:0} to{transform:translateY(0);opacity:1} }
    
    .form-group { margin-bottom:20px; }
    .form-label { display:block; font-size:14px; font-weight:600; margin-bottom:8px; color:#334155; }
    .form-input { width:100%; padding:12px; border:1px solid #cbd5e1; border-radius:10px; outline:none; transition:0.2s; }
    .form-input:focus { border-color:var(--primary); box-shadow:0 0 0 3px rgba(37,99,235,0.1); }
    
    .modal-footer { display:flex; justify-content:flex-end; gap:10px; margin-top:25px; }
    .btn-cancel { padding:10px 20px; border:none; background:#f1f5f9; color:#64748b; border-radius:8px; cursor:pointer; font-weight:600; }
    .btn-save { padding:10px 20px; border:none; background:var(--primary); color:white; border-radius:8px; cursor:pointer; font-weight:600; }

</style>
</head>

<body>

    <?php include "taskbarqtv.php"; ?>

    <div class="main">
        <div class="page-header">
            <div class="page-title">
                <h2>Quản lý Chi hội</h2>
                <p>Danh sách các đơn vị và công cụ quản trị.</p>
            </div>
            
            <div class="toolbar">
                <form class="search-box" method="get">
                    <i class="fa-solid fa-magnifying-glass search-icon"></i>
                    <input type="text" name="q" placeholder="Tìm kiếm Chi hội..." value="<?= htmlspecialchars($keyword) ?>">
                </form>
                
                <button class="btn-add" onclick="openModal('add')">
                    <i class="fa-solid fa-plus"></i> Thêm mới
                </button>
            </div>
        </div>

        <div class="grid-container">
            <?php if(empty($listChiHoi)): ?>
                <div style="grid-column:1/-1; text-align:center; padding:50px; color:#64748b;">
                    <i class="fa-solid fa-folder-open" style="font-size:40px; margin-bottom:15px; opacity:0.5;"></i><br>
                    Không tìm thấy Chi hội nào.
                </div>
            <?php else: ?>
                <?php foreach ($listChiHoi as $ch): ?>
                    <div class="card">
                        <div class="card-content">
                            <div class="card-title">
                                <a href="qtv_chitiet_chihoi.php?id=<?= $ch['id_chi_hoi'] ?>" style="text-decoration:none; color:inherit;">
                                    <?= htmlspecialchars($ch['ten_chi_hoi']) ?>
                                </a>
                            </div>
                            
                            <div class="card-meta">
                                <span class="badge"><i class="fa-solid fa-hashtag"></i> ID: <?= $ch['id_chi_hoi'] ?></span>
                                <span><i class="fa-solid fa-users"></i> <strong><?= $ch['so_luong'] ?></strong> thành viên</span>
                            </div>
                        </div>

                        <div class="card-actions">
                            <a href="qtv_chitiet_chihoi.php?id=<?= $ch['id_chi_hoi'] ?>" class="btn-view">
                                Xem chi tiết <i class="fa-solid fa-arrow-right"></i>
                            </a>

                            <div class="action-group">
                                <button class="btn-icon btn-edit" title="Chỉnh sửa"
                                        onclick="openModal('edit', '<?= $ch['id_chi_hoi'] ?>', '<?= htmlspecialchars($ch['ten_chi_hoi']) ?>')">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                
                                <form method="POST" onsubmit="return confirm('CẢNH BÁO: Xóa Chi hội này sẽ xóa liên kết của các hội viên bên trong!\n\nBạn có chắc chắn?');" style="margin:0;">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id_chi_hoi" value="<?= $ch['id_chi_hoi'] ?>">
                                    <button type="submit" class="btn-icon btn-delete" title="Xóa">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div id="modalForm" class="modal">
        <div class="modal-content">
            <h3 id="modalTitle" style="margin-bottom:20px; font-size:20px; color:#1e293b;">Thêm Chi hội mới</h3>
            <form method="POST">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id_chi_hoi" id="inputId">

                <div class="form-group">
                    <label class="form-label">Tên Chi hội</label>
                    <input type="text" name="ten_chi_hoi" id="inputName" class="form-input" required placeholder="Ví dụ: Kỹ thuật Phần mềm K46...">
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal()">Hủy</button>
                    <button type="submit" class="btn-save">Lưu thay đổi</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('modalForm');
        const modalTitle = document.getElementById('modalTitle');
        const inputId = document.getElementById('inputId');
        const inputName = document.getElementById('inputName');

        function openModal(mode, id = '', name = '') {
            modal.style.display = 'flex';
            if (mode === 'edit') {
                modalTitle.innerText = 'Cập nhật Chi hội';
                inputId.value = id;
                inputName.value = name;
            } else {
                modalTitle.innerText = 'Thêm Chi hội mới';
                inputId.value = '';
                inputName.value = '';
            }
            setTimeout(() => inputName.focus(), 100);
        }

        function closeModal() {
            modal.style.display = 'none';
        }

        window.onclick = function(event) {
            if (event.target == modal) closeModal();
        }
    </script>
</body>
</html>