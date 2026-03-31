<?php
/**
 * TOPBAR COMPONENT
 * Top navbar sederhana dengan profile dan logout
 */

// Pastikan session sudah dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ambil data user dari session
$user_id = $_SESSION['user_id'] ?? '';
$user_nama = $_SESSION['user_nama'] ?? '';
$user_jabatan = $_SESSION['user_jabatan'] ?? '';

// Helper function untuk initial avatar
if (!function_exists('getInitials')) {
    function getInitials($name) {
        $parts = explode(' ', trim($name));
        if (count($parts) === 1) {
            return strtoupper(substr($parts[0], 0, 2));
        }
        return strtoupper($parts[0][0] . end($parts)[0]);
    }
}

// Get status hanya jika user_id ada
$user_status = 'offline';
if (!empty($user_id)) {
    require_once __DIR__ . '/../db.php';
    $user_data = dbFetch("SELECT status FROM users WHERE id = ?", [$user_id]);
    $user_status = $user_data['status'] ?? 'offline';
}
?>

<!-- Top Navbar -->
<nav class="top-navbar">
    <div class="navbar-right">
        <div class="navbar-user-info" onclick="location.href='profile.php'" title="Lihat Profil">
            <div class="user-avatar-small">
                <?= getInitials($user_nama) ?>
            </div>
            <div class="user-details">
                <span class="user-name"><?= htmlspecialchars($user_nama) ?></span>
                <span class="user-role"><?= htmlspecialchars($user_jabatan) ?></span>
            </div>
            <div class="status-indicator <?= $user_status ?>" title="Status: <?= ucfirst($user_status) ?>"></div>
        </div>

        <a href="logout.php" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin logout?')" title="Logout">
            🚪 Logout
        </a>
    </div>
</nav>
