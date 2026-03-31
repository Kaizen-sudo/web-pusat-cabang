<?php
/**
 * MANAGE REPORTS - KELOLA LAPORAN
 * Halaman approve/reject laporan (khusus Manager/HRD/Admin)
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Cek apakah Manager, HRD, atau Admin
if (!in_array($_SESSION['user_jabatan'], ['Manager', 'HRD']) && $_SESSION['user_role'] !== 'admin') {
    header('Location: reports.php');
    exit;
}

require_once 'db.php';

$user_id = $_SESSION['user_id'];
$user_nama = $_SESSION['user_nama'];
$user_jabatan = $_SESSION['user_jabatan'];
$user_role = $_SESSION['user_role'];

$success = '';
$error = '';

// Proses approve/reject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $report_id = (int)($_POST['report_id'] ?? 0);
    
    // Cek apakah laporan ada
    $report = dbFetch("SELECT * FROM reports WHERE id = ?", [$report_id]);
    
    if (!$report) {
        $error = "Laporan tidak ditemukan";
    } else {
        if ($_POST['action'] === 'approve') {
            // Approve laporan
            $updateSql = "UPDATE reports SET status = 'approved', approved_by = ?, approved_at = NOW() WHERE id = ?";
            if (dbExecute($updateSql, [$user_id, $report_id])) {
                $success = "Laporan berhasil di-approve";
            } else {
                $error = "Gagal meng-approve laporan";
            }
        }
        
        if ($_POST['action'] === 'reject') {
            // Reject laporan
            $rejection_reason = trim($_POST['rejection_reason'] ?? '');
            if (empty($rejection_reason)) {
                $error = "Alasan rejection harus diisi";
            } else {
                $updateSql = "UPDATE reports SET status = 'rejected', approved_by = ?, approved_at = NOW(), rejection_reason = ? WHERE id = ?";
                if (dbExecute($updateSql, [$user_id, $rejection_reason, $report_id])) {
                    $success = "Laporan di-reject";
                } else {
                    $error = "Gagal menolak laporan";
                }
            }
        }
    }
}

// Filter
$status_filter = $_GET['status'] ?? '';
$category_filter = $_GET['category'] ?? '';
$user_filter = $_GET['user_id'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$sql = "SELECT r.*, u.nama as user_name, u.jabatan, u.departemen,
               a.nama as approved_by_name
        FROM reports r
        JOIN users u ON r.user_id = u.id
        LEFT JOIN users a ON r.approved_by = a.id
        WHERE 1=1";

$params = [];

if ($status_filter) {
    $sql .= " AND r.status = ?";
    $params[] = $status_filter;
}

if ($category_filter) {
    $sql .= " AND r.category = ?";
    $params[] = $category_filter;
}

if ($user_filter) {
    $sql .= " AND r.user_id = ?";
    $params[] = $user_filter;
}

if ($search) {
    $sql .= " AND (r.title LIKE ? OR r.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY r.created_at DESC";

$reports = dbFetchAll($sql, $params);

// Ambil daftar user untuk filter
$users = dbFetchAll("SELECT id, nama, jabatan FROM users ORDER BY nama ASC");

// Statistik
$total_reports = dbFetch("SELECT COUNT(*) as count FROM reports")['count'] ?? 0;
$pending_count = dbFetch("SELECT COUNT(*) as count FROM reports WHERE status = 'pending'")['count'] ?? 0;
$approved_count = dbFetch("SELECT COUNT(*) as count FROM reports WHERE status = 'approved'")['count'] ?? 0;
$rejected_count = dbFetch("SELECT COUNT(*) as count FROM reports WHERE status = 'rejected'")['count'] ?? 0;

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
    <title>Kelola Laporan - Portal Karyawan</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: var(--white);
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: var(--shadow);
        }
        .stat-card-value {
            font-size: 28px;
            font-weight: 700;
            color: var(--gray-800);
        }
        .stat-card-label {
            font-size: 13px;
            color: var(--gray-500);
            margin-top: 4px;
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
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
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
        .report-table {
            width: 100%;
            border-collapse: collapse;
        }
        .report-table th,
        .report-table td {
            padding: 12px 16px;
            text-align: left;
            border-bottom: 1px solid var(--gray-200);
        }
        .report-table th {
            background: var(--gray-50);
            font-weight: 600;
            font-size: 13px;
            color: var(--gray-600);
            text-transform: uppercase;
        }
        .report-table tr:hover {
            background: var(--gray-50);
        }
        .report-table td {
            font-size: 14px;
        }
        .file-cell {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .action-cell {
            display: flex;
            gap: 8px;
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
            <h1>📋 Kelola Laporan Karyawan</h1>
            <p>Approve atau reject laporan yang masuk</p>
        </div>
        
        <?php if ($success): ?>
            <div class="alert alert-success mb-4"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error mb-4"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <!-- Stats -->
        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-card-value"><?= $total_reports ?></div>
                <div class="stat-card-label">Total Laporan</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-value" style="color: var(--warning-color);"><?= $pending_count ?></div>
                <div class="stat-card-label">⏳ Pending</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-value" style="color: var(--success-color);"><?= $approved_count ?></div>
                <div class="stat-card-label">✓ Approved</div>
            </div>
            <div class="stat-card">
                <div class="stat-card-value" style="color: var(--danger-color);"><?= $rejected_count ?></div>
                <div class="stat-card-label">✗ Rejected</div>
            </div>
        </div>
        
        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" action="" class="filter-form">
                <div class="form-group">
                    <label>🔍 Cari</label>
                    <input type="text" name="search" placeholder="Judul laporan..." value="<?= htmlspecialchars($search) ?>">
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
                    <label>👤 User</label>
                    <select name="user_id">
                        <option value="">Semua User</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= $u['id'] ?>" <?= $user_filter == $u['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($u['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary btn-block">Filter</button>
                </div>
            </form>
        </div>
        
        <!-- Reports Table -->
        <?php if (empty($reports)): ?>
            <div class="card">
                <div class="card-body text-center" style="padding: 60px 20px;">
                    <p class="text-muted" style="font-size: 16px;">Tidak ada laporan</p>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="report-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Judul</th>
                                    <th>Kategori</th>
                                    <th>Pengupload</th>
                                    <th>File</th>
                                    <th>Tanggal</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reports as $report): ?>
                                    <tr>
                                        <td><?= $report['id'] ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($report['title']) ?></strong>
                                        </td>
                                        <td><?= getCategoryName($report['category']) ?></td>
                                        <td>
                                            <div style="display: flex; align-items: center; gap: 8px;">
                                                <div style="width: 28px; height: 28px; border-radius: 50%; background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); display: flex; align-items: center; justify-content: center; color: white; font-size: 11px; font-weight: 600;">
                                                    <?= strtoupper(substr($report['user_name'], 0, 1)) ?>
                                                </div>
                                                <div>
                                                    <div style="font-weight: 600; font-size: 13px;"><?= htmlspecialchars($report['user_name']) ?></div>
                                                    <div style="font-size: 11px; color: var(--gray-400);"><?= htmlspecialchars($report['jabatan']) ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="file-cell">
                                                <span><?= getFileIcon($report['file_type']) ?></span>
                                                <span style="font-size: 12px; color: var(--gray-500);"><?= formatFileSize($report['file_size']) ?></span>
                                            </div>
                                        </td>
                                        <td><?= date('d/m/Y H:i', strtotime($report['created_at'])) ?></td>
                                        <td><?= getStatusBadge($report['status']) ?></td>
                                        <td>
                                            <div class="action-cell">
                                                <a href="report_detail.php?id=<?= $report['id'] ?>" class="btn btn-sm btn-primary" title="Detail">
                                                    👁️
                                                </a>
                                                <?php if ($report['status'] === 'pending'): ?>
                                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Approve laporan ini?')">
                                                        <input type="hidden" name="action" value="approve">
                                                        <input type="hidden" name="report_id" value="<?= $report['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-success" title="Approve">
                                                            ✓
                                                        </button>
                                                    </form>
                                                    <button onclick="openRejectModal(<?= $report['id'] ?>)" class="btn btn-sm btn-danger" title="Reject">
                                                        ✗
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Reject Modal -->
    <div id="rejectModal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h3>❌ Reject Laporan</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="reject">
                <input type="hidden" name="report_id" id="reject_report_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="rejection_reason">Alasan Rejection *</label>
                        <textarea 
                            id="rejection_reason" 
                            name="rejection_reason" 
                            class="form-control auto-resize"
                            required
                            placeholder="Jelaskan alasan laporan ini direject..."
                        ></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('rejectModal')">Batal</button>
                    <button type="submit" class="btn btn-danger">Reject Laporan</button>
                </div>
            </form>
        </div>
    </div>

    <script src="script.js"></script>
    <script>
        function openRejectModal(reportId) {
            document.getElementById('reject_report_id').value = reportId;
            openModal('rejectModal');
        }
    </script>
    
    </div>
    
</body>
</html>
