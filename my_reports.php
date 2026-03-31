<?php
/**
 * MY REPORTS - LAPORAN SAYA
 * Halaman lihat dan kelola laporan sendiri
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

$success = '';
$error = '';

// Proses hapus laporan
if (isset($_POST['action']) && $_POST['action'] === 'delete') {
    $report_id = (int)($_POST['report_id'] ?? 0);
    
    // Cek apakah laporan milik user ini
    $report = dbFetch("SELECT * FROM reports WHERE id = ? AND user_id = ?", [$report_id, $user_id]);
    
    if ($report) {
        // Hanya bisa hapus jika status pending atau rejected
        if (in_array($report['status'], ['pending', 'rejected'])) {
            // Hapus file fisik
            $file_path = $report['file_path'];
            if (file_exists($file_path)) {
                @unlink($file_path);
            }
            
            // Hapus dari database
            if (dbExecute("DELETE FROM reports WHERE id = ? AND user_id = ?", [$report_id, $user_id])) {
                $success = "Laporan berhasil dihapus";
            } else {
                $error = "Gagal menghapus laporan";
            }
        } else {
            $error = "Laporan yang sudah approved tidak dapat dihapus";
        }
    } else {
        $error = "Laporan tidak ditemukan";
    }
}

// Ambil semua laporan user ini
$reports = dbFetchAll(
    "SELECT r.*, a.nama as approved_by_name
     FROM reports r
     LEFT JOIN users a ON r.approved_by = a.id
     WHERE r.user_id = ?
     ORDER BY r.created_at DESC",
    [$user_id]
);

// Helper functions
function canManageAnnouncements() {
    return in_array($_SESSION['user_jabatan'], ['Manager', 'HRD']);
}

function isAdmin() {
    return $_SESSION['user_role'] === 'admin';
}

function canManageReports() {
    return in_array($_SESSION['user_jabatan'], ['Manager', 'HRD']) || $_SESSION['user_role'] === 'admin';
}

function getStatusBadge($status) {
    $colors = [
        'pending' => 'var(--warning-color)',
        'approved' => 'var(--success-color)',
        'rejected' => 'var(--danger-color)'
    ];
    $color = $colors[$status] ?? 'var(--gray-400)';
    return "<span style='background: $color; color: white; padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: 500;'>" . ucfirst($status) . "</span>";
}

function getCategoryName($category) {
    $names = [
        'daily' => '📋 Harian',
        'weekly' => '📅 Mingguan',
        'monthly' => '📆 Bulanan',
        'project' => '📁 Proyek',
        'other' => '📄 Lainnya'
    ];
    return $names[$category] ?? $category;
}

function getFileIcon($file_type) {
    $icons = [
        'pdf' => '📄 PDF',
        'doc' => '📝 Word',
        'docx' => '📝 Word',
        'xls' => '📊 Excel',
        'xlsx' => '📊 Excel',
        'ppt' => '📽️ PPT',
        'pptx' => '📽️ PPT',
        'jpg' => '🖼️ Gambar',
        'jpeg' => '🖼️ Gambar',
        'png' => '🖼️ Gambar',
        'gif' => '🖼️ Gambar',
        'webp' => '🖼️ Gambar',
        'mp4' => '🎥 Video',
        'avi' => '🎥 Video',
        'mov' => '🎥 Video',
        'wmv' => '🎥 Video',
        'mkv' => '🎥 Video',
        'zip' => '📦 ZIP',
        'rar' => '📦 RAR'
    ];
    
    $type = strtolower($file_type);
    foreach ($icons as $ext => $icon) {
        if (strpos($type, $ext) !== false) {
            return $icon;
        }
    }
    return '📎 File';
}

function formatFileSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, 2) . ' ' . $units[$pow];
}

// Hitung total unread messages
$total_unread = dbFetch(
    "SELECT COUNT(*) as count FROM messages WHERE to_user_id = ? AND is_read = 0",
    [$user_id]
)['count'] ?? 0;

// Statistik
$total_reports = count($reports);
$pending_count = count(array_filter($reports, fn($r) => $r['status'] === 'pending'));
$approved_count = count(array_filter($reports, fn($r) => $r['status'] === 'approved'));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Saya - Portal Karyawan</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .stat-mini {
            background: var(--white);
            border-radius: 10px;
            padding: 16px;
            text-align: center;
            box-shadow: var(--shadow);
        }
        .stat-mini-value {
            font-size: 24px;
            font-weight: 700;
            color: var(--gray-800);
        }
        .stat-mini-label {
            font-size: 12px;
            color: var(--gray-500);
            margin-top: 4px;
        }
        .report-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .report-item {
            background: var(--white);
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 16px;
            transition: transform 0.2s ease;
        }
        .report-item:hover {
            transform: translateX(4px);
        }
        .report-item-icon {
            font-size: 40px;
            flex-shrink: 0;
        }
        .report-item-content {
            flex: 1;
            min-width: 0;
        }
        .report-item-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--gray-800);
            margin-bottom: 6px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .report-item-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            font-size: 13px;
            color: var(--gray-500);
        }
        .report-item-actions {
            display: flex;
            gap: 8px;
            flex-shrink: 0;
        }
    </style>
</head>
<body class="sidebar-layout">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-wrapper">
        <?php include 'includes/topbar.php'; ?>
        
        <!-- Main Content -->
        <div class="page-content">
        <div class="page-header">
            <h1>📁 Laporan Saya</h1>
            <p>Kelola dan lihat riwayat laporan kerja Anda</p>
        </div>
        
        <?php if ($success): ?>
            <div class="alert alert-success mb-4"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error mb-4"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <!-- Stats -->
        <div class="stats-row">
            <div class="stat-mini">
                <div class="stat-mini-value"><?= $total_reports ?></div>
                <div class="stat-mini-label">Total Laporan</div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-value" style="color: var(--warning-color);"><?= $pending_count ?></div>
                <div class="stat-mini-label">⏳ Pending</div>
            </div>
            <div class="stat-mini">
                <div class="stat-mini-value" style="color: var(--success-color);"><?= $approved_count ?></div>
                <div class="stat-mini-label">✓ Approved</div>
            </div>
            <div class="stat-mini">
                <a href="upload_report.php" class="btn btn-primary btn-block" style="height: 100%; display: flex; align-items: center; justify-content: center;">
                    ➕ Upload Baru
                </a>
            </div>
        </div>
        
        <!-- Reports List -->
        <?php if (empty($reports)): ?>
            <div class="card">
                <div class="card-body text-center" style="padding: 60px 20px;">
                    <p class="text-muted" style="font-size: 16px;">Anda belum memiliki laporan</p>
                    <a href="upload_report.php" class="btn btn-primary mt-3">Upload Laporan Pertama</a>
                </div>
            </div>
        <?php else: ?>
            <div class="report-list">
                <?php foreach ($reports as $report): ?>
                    <div class="report-item">
                        <div class="report-item-icon"><?= getFileIcon($report['file_type']) ?></div>
                        <div class="report-item-content">
                            <h3 class="report-item-title"><?= htmlspecialchars($report['title']) ?></h3>
                            <div class="report-item-meta">
                                <span>📁 <?= getCategoryName($report['category']) ?></span>
                                <span>💾 <?= formatFileSize($report['file_size']) ?></span>
                                <span>📅 <?= date('d/m/Y H:i', strtotime($report['created_at'])) ?></span>
                                <?php if ($report['status'] === 'approved' && $report['approved_at']): ?>
                                    <span>✓ Approved: <?= date('d/m/Y', strtotime($report['approved_at'])) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="report-item-actions">
                            <?= getStatusBadge($report['status']) ?>
                            <a href="report_detail.php?id=<?= $report['id'] ?>" class="btn btn-sm btn-primary">
                                👁️
                            </a>
                            <?php if ($report['status'] !== 'approved'): ?>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Hapus laporan ini?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="report_id" value="<?= $report['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">
                                        🗑️
                                    </button>
                                </form>
                            <?php endif; ?>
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
