<?php
session_start();
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') header("Location: admin.php");
    else header("Location: dashboard.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CyberGuard IRS — Login</title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Segoe UI', sans-serif; background: #0a1628; min-height: 100vh; display: flex; align-items: center; justify-content: center; }
.login-wrap { width: 100%; max-width: 420px; padding: 2rem; }
.logo { text-align: center; margin-bottom: 2rem; }
.logo-icon { width: 60px; height: 60px; background: #e24b4a; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 28px; margin: 0 auto 12px; }
.logo h1 { color: #fff; font-size: 22px; font-weight: 600; }
.logo p { color: #64748b; font-size: 13px; margin-top: 4px; }
.card { background: #0f1f38; border: 1px solid #1e3050; border-radius: 16px; padding: 2rem; }
.form-group { margin-bottom: 1.2rem; }
label { display: block; font-size: 13px; color: #94a3b8; margin-bottom: 6px; }
input { width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid #1e3050; background: #0a1628; color: #fff; font-size: 14px; outline: none; transition: border 0.2s; }
input:focus { border-color: #185fa5; }
.btn-login { width: 100%; padding: 12px; background: #185fa5; color: #fff; border: none; border-radius: 8px; font-size: 15px; font-weight: 500; cursor: pointer; transition: background 0.2s; margin-top: 0.5rem; }
.btn-login:hover { background: #0c447c; }
.error { background: rgba(226,75,74,0.15); border: 1px solid rgba(226,75,74,0.3); color: #f09595; padding: 10px 14px; border-radius: 8px; font-size: 13px; margin-bottom: 1rem; }
.demo-accounts { margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #1e3050; }
.demo-accounts p { color: #64748b; font-size: 12px; text-align: center; margin-bottom: 10px; }
.demo-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
.demo-btn { background: #1e293b; border: 1px solid #1e3050; color: #94a3b8; padding: 8px; border-radius: 8px; font-size: 11px; cursor: pointer; text-align: center; transition: all 0.2s; }
.demo-btn:hover { border-color: #185fa5; color: #60a5fa; }
</style>
</head>
<body>
<div class="login-wrap">
    <div class="logo">
        <div class="logo-icon">🛡</div>
        <h1>CyberGuard IRS</h1>
        <p>Incident Reporting & Threat Alert System</p>
    </div>
    <div class="card">
        <?php if (isset($_GET['error'])): ?>
            <div class="error">Invalid username or password. Please try again.</div>
        <?php endif; ?>
        <form method="POST" action="auth/login.php">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" id="uname" placeholder="Enter username" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" id="upass" placeholder="Enter password" required>
            </div>
            <button type="submit" class="btn-login">Sign In</button>
        </form>
        <div class="demo-accounts">
            <p>Demo Accounts (click to fill)</p>
            <div class="demo-grid">
                <div class="demo-btn" onclick="fill('admin','admin123')">👤 Admin<br><small>admin / admin123</small></div>
                <div class="demo-btn" onclick="fill('ahmed','emp123')">👤 Employee<br><small>ahmed / emp123</small></div>
            </div>
        </div>
    </div>
</div>
<script>
function fill(u, p) {
    document.getElementById('uname').value = u;
    document.getElementById('upass').value = p;
}
</script>
</body>
</html>
