<?php
session_start();

// 1. Xóa session
$_SESSION = array();
session_destroy();

// 2. Xóa cookie nếu có
if (isset($_COOKIE['remember_user'])) {
    setcookie('remember_user', '', time() - 3600, '/'); // xóa cookie
}

// 3. Chuyển về trang login
header("Location: login.php");
exit();
