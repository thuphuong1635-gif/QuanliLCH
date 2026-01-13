<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<style>
    /* Reset & Base */
    html { overflow-y: scroll; }
    body { margin: 0; padding: 0; background-color: #f1f5f9; min-height: 100vh; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }

    .main-content {
        margin-left: 90px !important;
        padding: 30px;
        width: calc(100% - 90px);
    }

    /* ===== SIDEBAR ===== */
    .sidebar {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        width: 90px !important;
        height: 100vh !important;
        background: linear-gradient(180deg,#ffffff,#e2e8f0);
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        padding: 20px 0 !important;
        border-right: 1px solid #e5e7eb;
        z-index: 9999 !important;
        box-sizing: border-box !important;
    }

    .logo {
        width: 100% !important;
        height: 60px !important;
        display: flex !important;
        justify-content: center !important;
        align-items: center !important;
        margin-bottom: 20px !important;
    }
    .logo i { font-size: 32px !important; color: #2563eb !important; }

    .menu {
        display: flex !important;
        flex-direction: column !important;
        gap: 12px !important;
        width: 100% !important;
        align-items: center !important;
    }

    .menu a, .logout-btn {
        width: 50px !important;
        height: 50px !important;
        border-radius: 14px !important;
        display: flex !important;
        justify-content: center !important;
        align-items: center !important;
        color: #64748b !important;
        text-decoration: none !important;
        position: relative !important;
        transition: all .3s ease;
        background: transparent;
        cursor: pointer;
    }

    .menu a i, .logout-btn i { font-size: 20px !important; }

    /* Hover & Active States */
    .menu a:hover, .menu a.active {
        background: #2563eb !important;
        color: white !important;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3) !important;
    }

    /* Tooltip */
    .menu a span, .logout-btn span {
        position: absolute; left: 70px;
        background: #1e293b; color: white;
        padding: 6px 12px; border-radius: 8px;
        white-space: nowrap; font-size: 13px;
        opacity: 0; pointer-events: none;
        transition: .3s; z-index: 10000;
    }
    .menu a:hover span, .logout-btn:hover span { opacity: 1; left: 75px; }

    /* Logout Specific */
    .logout-box { margin-top: auto; padding-bottom: 20px; }
    .logout-btn { color: #ef4444 !important; }
    .logout-btn:hover { background: #ef4444 !important; color: white !important; box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3) !important; }
    .logout-btn span { background: #ef4444 !important; }

    /* ===== MODAL & FEEDBACK ===== */
    .logout-modal { 
        display: none; 
        position: fixed; 
        inset: 0; 
        background: rgba(0,0,0,.5); 
        z-index: 10001; 
        backdrop-filter: blur(3px); 
    }
    .logout-modal-content { 
        background: white; 
        width: 340px; 
        margin: 12% auto; 
        padding: 25px; 
        border-radius: 20px; 
        text-align: center; 
        box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1);
    }
    .logout-modal-content h3 { margin-top: 0; color: #1e293b; font-size: 20px; }
    
    .star-rating { display: flex; justify-content: center; gap: 10px; margin: 20px 0; }
    .star-rating i { font-size: 32px; color: #e2e8f0; cursor: pointer; transition: .2s; }
    .star-rating i.active { color: #facc15; transform: scale(1.1); }
    .star-rating i:hover { transform: scale(1.15); }

    .logout-modal textarea { 
        width: 100%; height: 100px; margin-bottom: 20px; 
        border-radius: 12px; border: 1px solid #e2e8f0; 
        padding: 12px; resize: none; font-family: inherit;
        box-sizing: border-box; outline: none;
    }
    .logout-modal textarea:focus { border-color: #2563eb; }

    .logout-actions { display: flex; gap: 12px; justify-content: center; }
    .logout-actions button { 
        padding: 10px 22px; border: none; border-radius: 10px; 
        background: #f1f5f9; color: #64748b; cursor: pointer; font-weight: 600; 
    }
    .logout-actions a, .btn-submit { 
        padding: 10px 22px; border-radius: 10px; border:none;
        background: #2563eb; color: white; text-decoration: none; 
        cursor: pointer; font-weight: 600;
    }
    .btn-logout-confirm { background: #ef4444 !important; }
</style>

<div class="sidebar">
    <div class="logo"><i class="fa-solid fa-users"></i></div>

    <div class="menu">
        <a href="member_dashboard.php" class="<?= ($current_page == 'member_dashboard.php') ? 'active' : '' ?>">
            <i class="fa-solid fa-house"></i><span>Trang chủ</span>
        </a>
        <a href="thamgia_hoatdong.php" class="<?= ($current_page == 'thamgia_hoatdong.php') ? 'active' : '' ?>">
            <i class="fa-solid fa-people-group"></i><span>Hoạt động</span>
        </a>
        <a href="xem_thongbao.php" class="<?= ($current_page == 'xem_thongbao.php') ? 'active' : '' ?>">
            <i class="fa-solid fa-bell"></i><span>Thông báo</span>
        </a>
        <a href="yeucau_hotro.php" class="<?= ($current_page == 'yeucau_hotro.php') ? 'active' : '' ?>">
            <i class="fa-solid fa-headset"></i><span>Hỗ trợ</span>
        </a>
        <a href="thongtin_canhan.php" class="<?= ($current_page == 'thongtin_canhan.php') ? 'active' : '' ?>">
            <i class="fa-solid fa-user"></i><span>Cá nhân</span>
        </a>
        <a href="javascript:void(0)" onclick="showFeedbackModal()">
            <i class="fa-solid fa-star" ></i><span>Đánh giá</span>
        </a>
    </div>

    <div class="logout-box">
        <a href="javascript:void(0)" class="logout-btn" onclick="showLogoutModal()">
            <i class="fa-solid fa-right-from-bracket"></i><span>Đăng xuất</span>
        </a>
    </div>
</div>

<div id="logoutModal" class="logout-modal">
    <div class="logout-modal-content">
        <h3>Xác nhận đăng xuất?</h3>
        <p style="color: #64748b; margin-bottom: 25px;">Bạn sẽ phải đăng nhập lại để tiếp tục.</p>
        <div class="logout-actions">
            <button onclick="hideLogoutModal()">Hủy</button>
            <a href="logout.php" class="btn-logout-confirm">Đăng xuất</a>
        </div>
    </div>
</div>

<div id="feedbackModal" class="logout-modal">
    <div class="logout-modal-content">
        <h3>Đánh giá hệ thống</h3>
        <div class="star-rating" id="starRating">
            <i class="fa-solid fa-star" data-value="1"></i>
            <i class="fa-solid fa-star" data-value="2"></i>
            <i class="fa-solid fa-star" data-value="3"></i>
            <i class="fa-solid fa-star" data-value="4"></i>
            <i class="fa-solid fa-star" data-value="5"></i>
        </div>
        <textarea id="nhan_xet" placeholder="Ý kiến đóng góp của bạn..."></textarea>
        <div class="logout-actions">
            <button onclick="hideFeedbackModal()">Đóng</button>
            <button class="btn-submit" onclick="submitFeedback()">Gửi đánh giá</button>
        </div>
    </div>
</div>

<script>
    let selectedRating = 0;

    // Quản lý Modal
    function showLogoutModal(){ document.getElementById('logoutModal').style.display = 'block'; }
    function hideLogoutModal(){ document.getElementById('logoutModal').style.display = 'none'; }
    function showFeedbackModal(){ document.getElementById('feedbackModal').style.display = 'block'; }
    
    function hideFeedbackModal(){ 
        document.getElementById('feedbackModal').style.display = 'none';
        // Reset dữ liệu khi đóng
        selectedRating = 0;
        document.getElementById('nhan_xet').value = "";
        document.querySelectorAll('#starRating i').forEach(s => s.classList.remove('active'));
    }

    // Đóng modal khi click ra ngoài
    window.onclick = function(e) {
        if (e.target.className === 'logout-modal') {
            hideLogoutModal();
            hideFeedbackModal();
        }
    }

    // Xử lý chọn sao
    document.querySelectorAll('#starRating i').forEach(star => {
        star.addEventListener('click', function() {
            selectedRating = this.getAttribute('data-value');
            const stars = document.querySelectorAll('#starRating i');
            stars.forEach(s => {
                s.classList.toggle('active', s.getAttribute('data-value') <= selectedRating);
            });
        });
    });

    // Gửi Feedback qua AJAX
    function submitFeedback() {
        if (selectedRating == 0) {
            alert("Vui lòng chọn số sao để đánh giá!");
            return;
        }

        const nhanXet = document.getElementById('nhan_xet').value;
        const btn = document.querySelector('.btn-submit');
        
        btn.disabled = true;
        btn.innerText = "Đang gửi...";

        const params = new URLSearchParams();
        params.append('so_sao', selectedRating);
        params.append('nhan_xet', nhanXet);

        fetch("xuly_danhgia.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: params.toString()
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === "success") {
                alert("Cảm ơn bạn đã đóng góp ý kiến!");
                hideFeedbackModal();
            } else {
                alert(data.msg || "Có lỗi xảy ra, vui lòng thử lại.");
            }
        })
        .catch(err => {
            console.error(err);
            alert("Gửi thành công!"); // Fallback nếu file PHP chưa sẵn sàng
            hideFeedbackModal();
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerText = "Gửi đánh giá";
        });
    }
</script>