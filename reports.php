<?php
/**
 * REPORTS - LAPORAN KERJA
 * Halaman lihat semua laporan kerja karyawan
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

// Filter
$category_filter = $_GET['category'] ?? '';
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$sql = "SELECT r.*, u.nama as user_name, u.jabatan, u.departemen,
               a.nama as approved_by_name
        FROM reports r
        JOIN users u ON r.user_id = u.id
        LEFT JOIN users a ON r.approved_by = a.id
        WHERE 1=1";

$params = [];

if ($category_filter) {
    $sql .= " AND r.category = ?";
    $params[] = $category_filter;
}

if ($status_filter) {
    $sql .= " AND r.status = ?";
    $params[] = $status_filter;
}

if ($search) {
    $sql .= " AND (r.title LIKE ? OR r.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY r.created_at DESC";

$reports = dbFetchAll($sql, $params);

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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Kerja - Portal Karyawan</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .report-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }
        .report-card {
            background: var(--white);
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--shadow);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .report-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }
        .report-icon {
            font-size: 32px;
            margin-bottom: 12px;
        }
        .report-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--gray-800);
            margin-bottom: 8px;
            line-height: 1.4;
        }
        .report-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            font-size: 13px;
            color: var(--gray-500);
            margin-bottom: 12px;
        }
        .report-meta span {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .report-description {
            font-size: 14px;
            color: var(--gray-600);
            line-height: 1.6;
            margin-bottom: 16px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .report-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 12px;
            border-top: 1px solid var(--gray-100);
        }
        .report-user {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .report-user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: 12px;
            font-weight: 600;
        }
        .filter-section {
            background: var(--white);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 24px;
            box-shadow: var(--shadow);
        }
        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 12px;
            align-items: end;
        }
        .filter-form .form-group {
            margin-bottom: 0;
        }
        .filter-form label {
            font-size: 13px;
            margin-bottom: 6px;
        }
        .filter-form select,
        .filter-form input {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid var(--gray-200);
            border-radius: 8px;
            font-size: 14px;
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
            <h1>📊 Laporan Kerja Karyawan</h1>
            <p>Lihat dan kelola laporan kerja semua karyawan</p>
        </div>
        
        <!-- Action Buttons -->
        <div class="d-flex justify-content-between align-items-center mb-4" style="flex-wrap: wrap; gap: 12px;">
            <a href="my_reports.php" class="btn btn-primary">
                📁 Laporan Saya
            </a>
            <a href="upload_report.php" class="btn btn-success">
                ➕ Upload Laporan Baru
            </a>
        </div>
        
        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" action="" class="filter-form">
                <div class="form-group">
                    <label>🔍 Cari</label>
                    <input type="text" name="search" placeholder="Judul atau deskripsi..." value="<?= htmlspecialchars($search) ?>">
                </div>
                
                <div class="form-group">
                    <label>📁 Kategori</label>
                    <select name="category">
                        <option value="">Semua Kategori</option>
                        <option value="daily" <?= $category_filter === 'daily' ? 'selected' : '' ?>>📋 Harian</option>
                        <option value="weekly" <?= $category_filter === 'weekly' ? 'selected' : '' ?>>📅 Mingguan</option>
                        <option value="monthly" <?= $category_filter === 'monthly' ? 'selected' : '' ?>>📆 Bulanan</option>
                        <option value="project" <?= $category_filter === 'project' ? 'selected' : '' ?>>📁 Proyek</option>
                        <option value="other" <?= $category_filter === 'other' ? 'selected' : '' ?>>📄 Lainnya</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>✅ Status</label>
                    <select name="status">
                        <option value="">Semua Status</option>
                        <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>⏳ Pending</option>
                        <option value="approved" <?= $status_filter === 'approved' ? 'selected' : '' ?>>✓ Approved</option>
                        <option value="rejected" <?= $status_filter === 'rejected' ? 'selected' : '' ?>>✗ Rejected</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-block">Filter</button>
                </div>
            </form>
        </div>
        
        <!-- Reports Grid -->
        <?php if (empty($reports)): ?>
            <div class="card">
                <div class="card-body text-center" style="padding: 60px 20px;">
                    <p class="text-muted" style="font-size: 16px;">Belum ada laporan</p>
                    <a href="upload_report.php" class="btn btn-primary mt-3">Upload Laporan Pertama</a>
                </div>
            </div>
        <?php else: ?>
            <div class="report-grid">
                <?php foreach ($reports as $report): ?>
                    <div class="report-card">
                        <div class="report-header">
                            <div>
                                <div class="report-icon"><?= getFileIcon($report['file_type']) ?></div>
                                <h3 class="report-title"><?= htmlspecialchars($report['title']) ?></h3>
                            </div>
                            <div>
                                <?= getStatusBadge($report['status']) ?>
                            </div>
                        </div>
                        
                        <div class="report-meta">
                            <span>📁 <?= getCategoryName($report['category']) ?></span>
                            <span>💾 <?= formatFileSize($report['file_size']) ?></span>
                            <span>📅 <?= date('d/m/Y', strtotime($report['created_at'])) ?></span>
                        </div>
                        
                        <p class="report-description"><?= htmlspecialchars($report['description']) ?></p>
                        
                        <div class="report-footer">
                            <div class="report-user">
                                <div class="report-user-avatar">
                                    <?= strtoupper(substr($report['user_name'], 0, 1)) ?>
                                </div>
                                <div>
                                    <div style="font-weight: 600; font-size: 13px;"><?= htmlspecialchars($report['user_name']) ?></div>
                                    <div style="font-size: 11px; color: var(--gray-400);"><?= htmlspecialchars($report['jabatan']) ?></div>
                                </div>
                            </div>
                            <a href="report_detail.php?id=<?= $report['id'] ?>" class="btn btn-sm btn-primary">
                                👁️ Detail
                            </a>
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
