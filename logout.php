<?php
session_start();
$_SESSION = []; // Xóa sạch mảng dữ liệu Session

// Xóa cookie PHPSESSID trên trình duyệt
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $p['path'],
        $p['domain'],
        $p['secure'],
        $p['httponly']
    );
}

session_destroy(); // Hủy phiên trên server
header("Location: trangchu.php");
exit();
