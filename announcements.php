<?php
/**
 * ANNOUNCEMENTS
 * Halaman lihat semua pengumuman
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

// Ambil semua pengumuman
$announcements = dbFetchAll(
    "SELECT a.*, u.nama as creator_name 
     FROM announcements a 
     JOIN users u ON a.created_by = u.id 
     ORDER BY a.created_at DESC"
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

// Hitung total unread messages
$total_unread = dbFetch(
    "SELECT COUNT(*) as count FROM messages WHERE to_user_id = ? AND is_read = 0",
    [$user_id]
)['count'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengumuman - Portal Karyawan</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="sidebar-layout">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-wrapper">
        <?php include 'includes/topbar.php'; ?>
        
        <!-- Main Content -->
        <div class="page-content">
        <div class="page-header">
            <h1>📢 Pengumuman</h1>
            <p>Informasi dan berita terbaru dari perusahaan</p>
        </div>
        
        <?php if (canManageAnnouncements()): ?>
            <div class="mb-4">
                <a href="manage_announcements.php" class="btn btn-primary">
                    ➕ Tambah Pengumuman Baru
                </a>
            </div>
        <?php endif; ?>
        
        <!-- Announcements List -->
        <?php if (empty($announcements)): ?>
            <div class="card">
                <div class="card-body text-center" style="padding: 60px 20px;">
                    <p class="text-muted" style="font-size: 16px;">Belum ada pengumuman</p>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($announcements as $announcement): ?>
                <div class="announcement-card">
                    <h3 class="announcement-title"><?= htmlspecialchars($announcement['title']) ?></h3>
                    <p class="announcement-content"><?= nl2br(htmlspecialchars($announcement['content'])) ?></p>
                    <div class="announcement-meta">
                        <span>👤 <?= htmlspecialchars($announcement['creator_name']) ?></span>
                        <span>📅 <?= date('d F Y, H:i', strtotime($announcement['created_at'])) ?> WIB</span>
                        <?php if ($announcement['updated_at']): ?>
                            <span>✏️ Updated: <?= date('d F Y, H:i', strtotime($announcement['updated_at'])) ?> WIB</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    </div>
    
    <script src="script.js"></script>
</body>
</html>
