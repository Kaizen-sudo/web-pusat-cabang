<?php
/**
 * PROFILE PAGE
 * Halaman profil karyawan
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'db.php';

$user_id = $_SESSION['user_id'];
$user_nama = $_SESSION['user_nama'];
$user_jabatan = $_SESSION['user_jabatan'];
$user_role = $_SESSION['user_role'];

// Cek apakah melihat profil orang lain
$view_user_id = $_GET['view'] ?? null;
$is_own_profile = true;

if ($view_user_id) {
    $profile_user = dbFetch("SELECT * FROM users WHERE id = ?", [$view_user_id]);
    if (!$profile_user) {
        header('Location: profile.php');
        exit;
    }
    $is_own_profile = false;
} else {
    $profile_user = dbFetch("SELECT * FROM users WHERE id = ?", [$user_id]);
}

// Proses update profil (hanya untuk profil sendiri)
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_own_profile) {
    $no_hp = trim($_POST['no_hp'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    
    $updateSql = "UPDATE users SET no_hp = ?, bio = ? WHERE id = ?";
    if (dbExecute($updateSql, [$no_hp, $bio, $user_id]) !== false) {
        $success = 'Profil berhasil diupdate';
        $_SESSION['user_nama'] = $profile_user['nama'];
        // Refresh data
        $profile_user = dbFetch("SELECT * FROM users WHERE id = ?", [$user_id]);
    } else {
        $error = 'Gagal mengupdate profil';
    }
}

// Helper functions
function canManageAnnouncements() {
    return in_array($_SESSION['user_jabatan'], ['Manager', 'HRD']);
}

function canManageReports() {
    return in_array($_SESSION['user_jabatan'], ['Manager', 'HRD']) || $_SESSION['user_role'] === 'admin';
}

function isAdmin() {
    return $_SESSION['user_role'] === 'admin';
}

function getStatusClass($status) {
    return $status === 'online' ? 'online' : ($status === 'away' ? 'away' : 'offline');
}

function getInitials($name) {
    $parts = explode(' ', trim($name));
    if (count($parts) === 1) {
        return strtoupper(substr($parts[0], 0, 2));
    }
    return strtoupper($parts[0][0] . end($parts)[0]);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - Portal Karyawan</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="sidebar-layout">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-wrapper">
        <?php include 'includes/topbar.php'; ?>
        
        <!-- Main Content -->
        <div class="page-content">
        <div class="page-header">
            <h1>
                <?= $is_own_profile ? '👤 Profil Saya' : '👤 Profil Karyawan' ?>
            </h1>
            <p><?= $is_own_profile ? 'Kelola informasi profil Anda' : 'Informasi profil karyawan' ?></p>
        </div>
        
        <?php if ($success): ?>
            <div class="alert alert-success mb-4"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error mb-4"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <div class="profile-container">
            <!-- Sidebar -->
            <div class="profile-sidebar">
                <div class="profile-avatar-large">
                    <?= getInitials($profile_user['nama']) ?>
                    <div class="employee-status <?= getStatusClass($profile_user['status']) ?>" 
                         style="position: absolute; bottom: 8px; right: 8px; width: 16px; height: 16px; border: 3px solid white;"></div>
                </div>
                <h2 class="profile-name"><?= htmlspecialchars($profile_user['nama']) ?></h2>
                <p class="profile-position"><?= htmlspecialchars($profile_user['jabatan']) ?></p>
                <div class="profile-status">
                    <div class="status-indicator <?= getStatusClass($profile_user['status']) ?>"></div>
                    <span><?= ucfirst($profile_user['status']) ?></span>
                </div>
                
                <?php if (!$is_own_profile): ?>
                    <div class="mt-4">
                        <a href="chat.php?to=<?= $profile_user['id'] ?>" class="btn btn-primary btn-block">
                            💬 Kirim Pesan
                        </a>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Content -->
            <div class="profile-content">
                <?php if ($is_own_profile): ?>
                    <!-- Edit Form -->
                    <div class="profile-section">
                        <h3>✏️ Edit Profil</h3>
                        <form method="POST" action="">
                            <div class="form-group">
                                <label for="no_hp">Nomor HP</label>
                                <input 
                                    type="text" 
                                    id="no_hp" 
                                    name="no_hp" 
                                    class="form-control"
                                    value="<?= htmlspecialchars($profile_user['no_hp'] ?? '') ?>"
                                    placeholder="08xxxxxxxxxx"
                                >
                            </div>
                            
                            <div class="form-group">
                                <label for="bio">Bio</label>
                                <textarea 
                                    id="bio" 
                                    name="bio" 
                                    class="form-control auto-resize"
                                    placeholder="Ceritakan tentang diri Anda..."
                                ><?= htmlspecialchars($profile_user['bio'] ?? '') ?></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                💾 Simpan Perubahan
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
                
                <!-- Profile Info -->
                <div class="profile-section">
                    <h3>📋 Informasi Pribadi</h3>
                    
                    <div class="profile-info-row">
                        <span class="profile-info-label">Nama Lengkap</span>
                        <span class="profile-info-value"><?= htmlspecialchars($profile_user['nama']) ?></span>
                    </div>
                    
                    <div class="profile-info-row">
                        <span class="profile-info-label">Email</span>
                        <span class="profile-info-value"><?= htmlspecialchars($profile_user['email']) ?></span>
                    </div>
                    
                    <div class="profile-info-row">
                        <span class="profile-info-label">Jabatan</span>
                        <span class="profile-info-value"><?= htmlspecialchars($profile_user['jabatan']) ?></span>
                    </div>
                    
                    <div class="profile-info-row">
                        <span class="profile-info-label">Departemen</span>
                        <span class="profile-info-value"><?= htmlspecialchars($profile_user['departemen']) ?></span>
                    </div>
                    
                    <div class="profile-info-row">
                        <span class="profile-info-label">Nomor HP</span>
                        <span class="profile-info-value"><?= htmlspecialchars($profile_user['no_hp'] ?? '-') ?></span>
                    </div>
                    
                    <div class="profile-info-row">
                        <span class="profile-info-label">Bio</span>
                        <span class="profile-info-value"><?= nl2br(htmlspecialchars($profile_user['bio'] ?? 'Belum ada bio')) ?></span>
                    </div>
                    
                    <div class="profile-info-row">
                        <span class="profile-info-label">Bergabung</span>
                        <span class="profile-info-value"><?= date('d F Y', strtotime($profile_user['created_at'])) ?></span>
                    </div>
                    
                    <div class="profile-info-row">
                        <span class="profile-info-label">Login Terakhir</span>
                        <span class="profile-info-value">
                            <?= $profile_user['last_login'] ? date('d F Y H:i', strtotime($profile_user['last_login'])) : '-' ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    </div>
    
    <script src="script.js"></script>
</body>
</html>
