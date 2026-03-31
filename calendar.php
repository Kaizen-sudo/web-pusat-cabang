<?php
/**
 * CALENDAR
 * Halaman lihat semua event/kalender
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

// Filter bulan/tahun
$month = (int)($_GET['month'] ?? date('n'));
$year = (int)($_GET['year'] ?? date('Y'));

// Validasi
if ($month < 1 || $month > 12) $month = date('n');
if ($year < 2000 || $year > 2100) $year = date('Y');

// Ambil semua event
$events = dbFetchAll(
    "SELECT e.*, u.nama as creator_name 
     FROM events e 
     JOIN users u ON e.created_by = u.id 
     ORDER BY e.start_date ASC"
);

// Ambil event untuk bulan yang dipilih
$month_events = dbFetchAll(
    "SELECT e.*, u.nama as creator_name 
     FROM events e 
     JOIN users u ON e.created_by = u.id 
     WHERE YEAR(e.start_date) = ? AND MONTH(e.start_date) = ?
     ORDER BY e.start_date ASC",
    [$year, $month]
);

// Nama bulan dalam bahasa Indonesia
$month_names = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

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

// Navigasi bulan
$prev_month = $month - 1;
$prev_year = $year;
if ($prev_month < 1) {
    $prev_month = 12;
    $prev_year--;
}

$next_month = $month + 1;
$next_year = $year;
if ($next_month > 12) {
    $next_month = 1;
    $next_year++;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kalender Event - Portal Karyawan</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="sidebar-layout">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-wrapper">
        <?php include 'includes/topbar.php'; ?>
        
        <!-- Main Content -->
        <div class="page-content">
        <div class="page-header">
            <h1>📅 Kalender Event</h1>
            <p>Jadwal dan agenda perusahaan</p>
        </div>
        
        <?php if (canManageAnnouncements()): ?>
            <div class="mb-4">
                <a href="manage_calendar.php" class="btn btn-primary">
                    ➕ Tambah Event Baru
                </a>
            </div>
        <?php endif; ?>
        
        <!-- Month Navigation -->
        <div class="card mb-4">
            <div class="card-header">
                <a href="?month=<?= $prev_month ?>&year=<?= $prev_year ?>" class="btn btn-sm btn-secondary">
                    ← Bulan Sebelumnya
                </a>
                <h3 style="margin: 0;"><?= $month_names[$month] ?> <?= $year ?></h3>
                <a href="?month=<?= $next_month ?>&year=<?= $next_year ?>" class="btn btn-sm btn-secondary">
                    Bulan Berikutnya →
                </a>
            </div>
        </div>
        
        <!-- Events List -->
        <?php if (empty($month_events)): ?>
            <div class="card">
                <div class="card-body text-center" style="padding: 60px 20px;">
                    <p class="text-muted" style="font-size: 16px;">Tidak ada event di bulan ini</p>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($month_events as $event): ?>
                <div class="event-card">
                    <h3 class="event-title"><?= htmlspecialchars($event['title']) ?></h3>
                    <p class="event-description"><?= nl2br(htmlspecialchars($event['description'])) ?></p>
                    <div class="event-meta">
                        <span>
                            📅 <?= date('d F Y', strtotime($event['start_date'])) ?>
                        </span>
                        <span>
                            🕐 <?= date('H:i', strtotime($event['start_date'])) ?> - <?= date('H:i', strtotime($event['end_date'])) ?>
                        </span>
                        <span>
                            📍 <?= htmlspecialchars($event['location']) ?>
                        </span>
                        <span>
                            👤 <?= htmlspecialchars($event['creator_name']) ?>
                        </span>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <!-- All Events Section -->
        <?php if (!empty($events) && count($events) !== count($month_events)): ?>
            <div class="mt-5">
                <h2 style="color: white; margin-bottom: 16px;">📋 Semua Event</h2>
                <?php foreach ($events as $event): ?>
                    <?php
                    $event_month = (int)date('n', strtotime($event['start_date']));
                    if ($event_month === $month) continue; // Skip yang sudah ditampilkan
                    ?>
                    <div class="event-card">
                        <h3 class="event-title"><?= htmlspecialchars($event['title']) ?></h3>
                        <p class="event-description"><?= nl2br(htmlspecialchars($event['description'])) ?></p>
                        <div class="event-meta">
                            <span>
                                📅 <?= date('d F Y', strtotime($event['start_date'])) ?>
                            </span>
                            <span>
                                🕐 <?= date('H:i', strtotime($event['start_date'])) ?> - <?= date('H:i', strtotime($event['end_date'])) ?>
                            </span>
                            <span>
                                📍 <?= htmlspecialchars($event['location']) ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    </div>
    
    <script src="script.js"></script>
</body>
</html>
