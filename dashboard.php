<?php
/**
 * DASHBOARD
 * Halaman utama setelah login
 */

session_start();

// Cek apakah sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'db.php';

$user_id = $_SESSION['user_id'];
$user_nama = $_SESSION['user_nama'];
$user_jabatan = $_SESSION['user_jabatan'];
$user_role = $_SESSION['user_role'];

// Ambil statistik
$total_karyawan = dbFetch("SELECT COUNT(*) as count FROM users")['count'] ?? 0;
$user_online = dbFetch("SELECT COUNT(*) as count FROM users WHERE status = 'online'")['count'] ?? 0;
$pesan_belum_dibaca = dbFetch("SELECT COUNT(*) as count FROM messages WHERE to_user_id = ? AND is_read = 0", [$user_id])['count'] ?? 0;

// Event hari ini
$today = date('Y-m-d');
$event_hari_ini = dbFetchAll(
    "SELECT * FROM events WHERE DATE(start_date) = ? ORDER BY start_date",
    [$today]
);

// 3 Pengumuman terbaru
$announcements = dbFetchAll(
    "SELECT a.*, u.nama as creator_name 
     FROM announcements a 
     JOIN users u ON a.created_by = u.id 
     ORDER BY a.created_at DESC 
     LIMIT 3"
);

// Fungsi helper untuk permission
function canManageAnnouncements() {
    return in_array($_SESSION['user_jabatan'], ['Manager', 'HRD']);
}

function canManageReports() {
    return in_array($_SESSION['user_jabatan'], ['Manager', 'HRD']) || $_SESSION['user_role'] === 'admin';
}

function isAdmin() {
    return $_SESSION['user_role'] === 'admin';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Portal Karyawan</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="sidebar-layout">
    <?php include 'includes/sidebar.php'; ?>

    <div class="main-wrapper">
        <?php include 'includes/topbar.php'; ?>

        <!-- Main Content -->
        <div class="page-content">
            <div class="page-header">
                <h1>Selamat Datang, <?= htmlspecialchars($user_nama) ?>! 👋</h1>
                <p><?= htmlspecialchars($user_jabatan) ?> - <?= htmlspecialchars($user_departemen ?? '-') ?></p>
            </div>
        
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon primary">👥</div>
                <div class="stat-content">
                    <div class="stat-value"><?= $total_karyawan ?></div>
                    <div class="stat-label">Total Karyawan</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon success">🟢</div>
                <div class="stat-content">
                    <div class="stat-value"><?= $user_online ?></div>
                    <div class="stat-label">Online Sekarang</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon warning">💬</div>
                <div class="stat-content">
                    <div class="stat-value"><?= $pesan_belum_dibaca ?></div>
                    <div class="stat-label">Pesan Belum Dibaca</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon info">📅</div>
                <div class="stat-content">
                    <div class="stat-value"><?= count($event_hari_ini) ?></div>
                    <div class="stat-label">Event Hari Ini</div>
                </div>
            </div>
        </div>
        
        <!-- Content Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 24px;">
            <!-- Pengumuman Terbaru -->
            <div class="card">
                <div class="card-header">
                    <h3>📢 Pengumuman Terbaru</h3>
                    <a href="announcements.php" class="btn btn-sm btn-primary">Lihat Semua</a>
                </div>
                <div class="card-body">
                    <?php if (empty($announcements)): ?>
                        <p class="text-muted text-center">Belum ada pengumuman</p>
                    <?php else: ?>
                        <?php foreach ($announcements as $announcement): ?>
                            <div class="announcement-card">
                                <h4 class="announcement-title"><?= htmlspecialchars($announcement['title']) ?></h4>
                                <p class="announcement-content">
                                    <?= htmlspecialchars(substr($announcement['content'], 0, 150)) ?>...
                                </p>
                                <div class="announcement-meta">
                                    <span>👤 <?= htmlspecialchars($announcement['creator_name']) ?></span>
                                    <span>📅 <?= date('d M Y', strtotime($announcement['created_at'])) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Event Hari Ini -->
            <div class="card">
                <div class="card-header">
                    <h3>📅 Event Hari Ini</h3>
                    <a href="calendar.php" class="btn btn-sm btn-primary">Lihat Kalender</a>
                </div>
                <div class="card-body">
                    <?php if (empty($event_hari_ini)): ?>
                        <p class="text-muted text-center">Tidak ada event hari ini</p>
                    <?php else: ?>
                        <?php foreach ($event_hari_ini as $event): ?>
                            <div class="event-card">
                                <h4 class="event-title"><?= htmlspecialchars($event['title']) ?></h4>
                                <p class="event-description"><?= htmlspecialchars($event['description']) ?></p>
                                <div class="event-meta">
                                    <span>🕐 <?= date('H:i', strtotime($event['start_date'])) ?> - <?= date('H:i', strtotime($event['end_date'])) ?></span>
                                    <span>📍 <?= htmlspecialchars($event['location']) ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Quick Links -->
        <div class="quick-links">
            <a href="employees.php" class="quick-link-card">
                <div class="quick-link-icon primary">👥</div>
                <div class="quick-link-text">
                    <div class="quick-link-title">Direktori Karyawan</div>
                    <div class="quick-link-desc">Lihat profil rekan kerja</div>
                </div>
            </a>
            
            <a href="chat.php" class="quick-link-card">
                <div class="quick-link-icon success">💬</div>
                <div class="quick-link-text">
                    <div class="quick-link-title">Chat Internal</div>
                    <div class="quick-link-desc">Berkomunikasi dengan tim</div>
                </div>
            </a>
            
            <a href="profile.php" class="quick-link-card">
                <div class="quick-link-icon warning">👤</div>
                <div class="quick-link-text">
                    <div class="quick-link-title">Profil Saya</div>
                    <div class="quick-link-desc">Kelola profil Anda</div>
                </div>
            </a>
            
            <a href="announcements.php" class="quick-link-card">
                <div class="quick-link-icon info">📢</div>
                <div class="quick-link-text">
                    <div class="quick-link-title">Pengumuman</div>
                    <div class="quick-link-desc">Info terbaru perusahaan</div>
                </div>
            </a>
        </div>
        </div>
    </div>

    <script src="script.js"></script>
</body>
</html>
