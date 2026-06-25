<?php

define('DB_HOST', 'localhost');
define('DB_USER', 'root');         
define('DB_PASS', '');             
define('DB_NAME', 'ktx_db');
define('DB_CHARSET', 'utf8mb4');

// Kết nối database
function getDB() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die(json_encode(['error' => 'Lỗi kết nối database: ' . $conn->connect_error]));
        }
        $conn->set_charset(DB_CHARSET);
    }
    return $conn;
}


define('APP_NAME', 'Hệ Thống Quản Lý Ký Túc Xá');
define('APP_VERSION', '1.0.0');
define('SESSION_TIMEOUT', 3600); // 1 giờ

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ../index.php');
        exit();
    }
}

function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function formatMoney($amount) {
    return number_format($amount, 0, ',', '.') . ' đ';
}

function generateCode($prefix, $length = 6) {
    return $prefix . date('Y') . str_pad(rand(1, pow(10, $length) - 1), $length, '0', STR_PAD_LEFT);
}

function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
?>
