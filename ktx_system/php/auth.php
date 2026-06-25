<?php
// ============================================
// XỬ LÝ ĐĂNG NHẬP / ĐĂNG XUẤT
// File: php/auth.php
// ============================================
require_once 'config.php';

$action = $_GET['action'] ?? '';

// ---- ĐĂNG NHẬP ----
if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        setFlash('danger', 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu.');
        header('Location: ../index.php');
        exit();
    }

    $db = getDB();
    $stmt = $db->prepare("SELECT id, username, password, ho_ten, vai_tro FROM tai_khoan WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    // Mật khẩu mẫu là "password" (hash bcrypt)
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id']  = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['ho_ten']   = $user['ho_ten'];
        $_SESSION['vai_tro']  = $user['vai_tro'];
        $_SESSION['login_time'] = time();
        header('Location: ../dashboard.php');
    } else {
        setFlash('danger', 'Tên đăng nhập hoặc mật khẩu không đúng!');
        header('Location: ../index.php');
    }
    exit();
}

// ---- ĐĂNG XUẤT ----
if ($action === 'logout') {
    session_destroy();
    header('Location: ../index.php');
    exit();
}
?>
