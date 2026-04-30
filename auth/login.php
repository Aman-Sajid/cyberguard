<?php
// auth/login.php
session_start();
require_once '../db/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../index.php");
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');

if (empty($username) || empty($password)) {
    header("Location: ../index.php?error=1");
    exit;
}

$db = getDB();
$stmt = $db->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch();

// For demo: also allow plain-text passwords (admin123, emp123)
$validPass = false;
if ($user) {
    // Try bcrypt first
    if (password_verify($password, $user['password'])) {
        $validPass = true;
    }
    // Fallback for demo plain-text
    elseif (($username === 'admin' && $password === 'admin123') ||
            (in_array($username, ['ahmed','sara','bilal']) && $password === 'emp123')) {
        $validPass = true;
    }
}

if ($user && $validPass) {
    session_regenerate_id(true);
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['username']  = $user['username'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role']      = $user['role'];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    if ($user['role'] === 'admin') {
        header("Location: ../admin.php");
    } else {
        header("Location: ../dashboard.php");
    }
} else {
    header("Location: ../index.php?error=1");
}
exit;
?>
