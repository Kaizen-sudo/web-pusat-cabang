<?php
/**
 * EMPLOYEES DIRECTORY
 * Direktori semua karyawan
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

// Ambil semua karyawan kecuali diri sendiri
$employees = dbFetchAll(
    "SELECT * FROM users WHERE id != ? ORDER BY nama ASC",
    [$user_id]
);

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
    <title>Direktori Karyawan - Portal Karyawan</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="sidebar-layout">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-wrapper">
        <?php include 'includes/topbar.php'; ?>
        
        <!-- Main Content -->
        <div class="page-content">
        <div class="page-header">
            <h1>👥 Direktori Karyawan</h1>
            <p>Temukan dan terhubung dengan rekan kerja Anda</p>
        </div>
        
        <!-- Search Box -->
        <div class="search-box">
            <input 
                type="text" 
                class="search-input" 
                placeholder="🔍 Cari karyawan berdasarkan nama, jabatan, atau departemen..."
            >
        </div>
        
        <!-- Employee Grid -->
        <div class="employee-grid">
            <?php if (empty($employees)): ?>
                <div class="card" style="grid-column: 1 / -1; text-align: center; padding: 40px;">
                    <p class="text-muted">Belum ada karyawan lain</p>
                </div>
            <?php else: ?>
                <?php foreach ($employees as $emp): ?>
                    <div class="employee-card">
                        <div class="employee-avatar">
                            <?= getInitials($emp['nama']) ?>
                            <div class="employee-status <?= getStatusClass($emp['status']) ?>"></div>
                        </div>
                        <h3 class="employee-name"><?= htmlspecialchars($emp['nama']) ?></h3>
                        <p class="employee-position"><?= htmlspecialchars($emp['jabatan']) ?></p>
                        <p class="employee-dept"><?= htmlspecialchars($emp['departemen']) ?></p>
                        <div class="employee-actions">
                            <a href="chat.php?to=<?= $emp['id'] ?>" class="btn btn-primary btn-sm">
                                💬 Chat
                            </a>
                            <a href="profile.php?view=<?= $emp['id'] ?>" class="btn btn-secondary btn-sm">
                                👤 Profil
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    </div>
    
    <script src="script.js"></script>
</body>
</html>
