<?php
/**
 * SIDEBAR COMPONENT
 * Navigasi sidebar untuk semua halaman
 */

// Pastikan session sudah dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ambil data user dari session
$user_nama = $_SESSION['user_nama'] ?? '';
$user_jabatan = $_SESSION['user_jabatan'] ?? '';
$user_role = $_SESSION['user_role'] ?? '';

// Hitung unread messages hanya jika user sudah login
$pesan_belum_dibaca = 0;
if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
    require_once __DIR__ . '/../db.php';
    $pesan_belum_dibaca = dbFetch(
        "SELECT COUNT(*) as count FROM messages WHERE to_user_id = ? AND is_read = 0",
        [$_SESSION['user_id']]
    )['count'] ?? 0;
}

// Helper function untuk active state
if (!function_exists('isActive')) {
    function isActive($page) {
        $current = basename($_SERVER['PHP_SELF'], '.php');
        return $current === $page ? 'active' : '';
    }
}

// Helper functions untuk permission
if (!function_exists('canManageAnnouncements')) {
    function canManageAnnouncements() {
        return in_array($_SESSION['user_jabatan'] ?? '', ['Manager', 'HRD']);
    }
}

if (!function_exists('canManageReports')) {
    function canManageReports() {
        return in_array($_SESSION['user_jabatan'] ?? '', ['Manager', 'HRD']) || ($_SESSION['user_role'] ?? '') === 'admin';
    }
}

if (!function_exists('isAdmin')) {
    function isAdmin() {
        return ($_SESSION['user_role'] ?? '') === 'admin';
    }
}
?>

<!-- Sidebar -->
<aside class="sidebar">
    <div class="sidebar-header">
        <button class="sidebar-toggle" onclick="toggleSidebar()" title="Toggle Menu">
            ☰
        </button>
        <a href="dashboard.php" class="sidebar-brand">
            <div class="logo-icon">🏢</div>
            <span>Portal Karyawan</span>
        </a>
        <button class="sidebar-close" onclick="toggleSidebar()" title="Tutup Menu">✕</button>
    </div>

    <nav class="sidebar-nav">
        <!-- Main Menu -->
        <div class="nav-section">
            <div class="nav-section-title">📌 Menu Utama</div>

            <a href="dashboard.php" class="sidebar-link <?= isActive('dashboard') ?>">
                <span class="link-icon">🏠</span>
                <span>Dashboard</span>
            </a>

            <a href="employees.php" class="sidebar-link <?= isActive('employees') ?>">
                <span class="link-icon">👥</span>
                <span>Karyawan</span>
            </a>

            <a href="chat.php" class="sidebar-link <?= isActive('chat') ?>">
                <span class="link-icon">💬</span>
                <span>Pesan</span>
                <?php if ($pesan_belum_dibaca > 0): ?>
                    <span class="badge"><?= $pesan_belum_dibaca ?></span>
                <?php endif; ?>
            </a>

            <a href="announcements.php" class="sidebar-link <?= isActive('announcements') ?>">
                <span class="link-icon">📢</span>
                <span>Pengumuman</span>
            </a>

            <a href="calendar.php" class="sidebar-link <?= isActive('calendar') ?>">
                <span class="link-icon">📅</span>
                <span>Kalender</span>
            </a>

            <a href="reports.php" class="sidebar-link <?= isActive('reports') ?>">
                <span class="link-icon">📊</span>
                <span>Laporan</span>
            </a>
        </div>

        <!-- Management Menu (Conditional) -->
        <?php if (canManageAnnouncements() || canManageReports() || isAdmin()): ?>
        <div class="nav-section">
            <div class="nav-section-title">⚙️ Kelola</div>

            <?php if (canManageAnnouncements()): ?>
            <a href="manage_announcements.php" class="sidebar-link <?= isActive('manage_announcements') ?>">
                <span class="link-icon">📋</span>
                <span>Kelola Pengumuman</span>
            </a>

            <a href="manage_calendar.php" class="sidebar-link <?= isActive('manage_calendar') ?>">
                <span class="link-icon">📆</span>
                <span>Kelola Event</span>
            </a>
            <?php endif; ?>

            <?php if (canManageReports()): ?>
            <a href="manage_reports.php" class="sidebar-link <?= isActive('manage_reports') ?>">
                <span class="link-icon">📁</span>
                <span>Kelola Laporan</span>
            </a>
            <?php endif; ?>

            <?php if (isAdmin()): ?>
            <a href="admin_panel.php" class="sidebar-link <?= isActive('admin_panel') ?>">
                <span class="link-icon">👑</span>
                <span>Admin Panel</span>
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </nav>
</aside>

<!-- Sidebar Overlay (for mobile) -->
<div class="sidebar-overlay" onclick="toggleSidebar()"></div>
