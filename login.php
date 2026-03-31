<?php
session_start();
require_once 'db.php';

// Kalau sudah login
if(isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";
$success = "";

// Proses login
if($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Cari user - pakai dbFetch (dari db.php)
    $sql = "SELECT * FROM users WHERE email = ? AND password = MD5(?)";
    $user = dbFetch($sql, [$email, $password]);

    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_nama'] = $user['nama'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_jabatan'] = $user['jabatan'];
        $_SESSION['user_role'] = $user['role'];

        // Update status
        dbExecute("UPDATE users SET status = 'online', last_login = NOW() WHERE id = ?", [$user['id']]);

        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Email atau password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Portal Karyawan</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <h1>🏢 Portal Karyawan</h1>
                <p>Silakan login untuk melanjutkan</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>
            
            <form class="login-form" method="POST" action="">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        placeholder="nama@cabang.local"
                        value="<?= htmlspecialchars($email ?? '') ?>"
                        required 
                        autofocus
                    >
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        placeholder="Masukkan password"
                        required
                    >
                </div>
                
                <button type="submit" class="btn">
                    🔐 Login
                </button>
            </form>
            
            <div class="text-center mt-4">
                <p style="font-size: 13px; color: var(--gray-500);">
                    Demo: budi@cabang.local / 123456
                </p>
            </div>
        </div>
    </div>
</body>
</html>
