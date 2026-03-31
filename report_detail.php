<?php
/**
 * REPORT DETAIL - DETAIL LAPORAN
 * Halaman detail dan download laporan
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

$report_id = (int)($_GET['id'] ?? 0);

if (!$report_id) {
    header('Location: reports.php');
    exit;
}

// Ambil detail laporan
$report = dbFetch(
    "SELECT r.*, u.nama as user_name, u.jabatan, u.departemen, u.email,
            a.nama as approved_by_name
     FROM reports r
     JOIN users u ON r.user_id = u.id
     LEFT JOIN users a ON r.approved_by = a.id
     WHERE r.id = ?",
    [$report_id]
);

if (!$report) {
    header('Location: reports.php');
    exit;
}

// Cek akses - user biasa hanya bisa lihat laporan sendiri atau yang sudah approved
if ($user_role !== 'admin' && !in_array($user_jabatan, ['Manager', 'HRD'])) {
    if ($report['user_id'] != $user_id && $report['status'] !== 'approved') {
        header('Location: reports.php');
        exit;
    }
}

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
    return "<span style='background: $color; color: white; padding: 6px 14px; border-radius: 12px; font-size: 13px; font-weight: 600;'>" . ucfirst($status) . "</span>";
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
        'pdf' => '📄',
        'doc' => '📝',
        'docx' => '📝',
        'xls' => '📊',
        'xlsx' => '📊',
        'ppt' => '📽️',
        'pptx' => '📽️',
        'jpg' => '🖼️',
        'jpeg' => '🖼️',
        'png' => '🖼️',
        'gif' => '🖼️',
        'webp' => '🖼️',
        'mp4' => '🎥',
        'avi' => '🎥',
        'mov' => '🎥',
        'wmv' => '🎥',
        'mkv' => '🎥',
        'zip' => '📦',
        'rar' => '📦'
    ];
    
    $type = strtolower($file_type);
    foreach ($icons as $ext => $icon) {
        if (strpos($type, $ext) !== false) {
            return $icon;
        }
    }
    return '📎';
}

function formatFileSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, 2) . ' ' . $units[$pow];
}

function getInitials($name) {
    $parts = explode(' ', trim($name));
    if (count($parts) === 1) {
        return strtoupper(substr($parts[0], 0, 2));
    }
    return strtoupper($parts[0][0] . end($parts)[0]);
}

// Hitung total unread messages
$total_unread = dbFetch(
    "SELECT COUNT(*) as count FROM messages WHERE to_user_id = ? AND is_read = 0",
    [$user_id]
)['count'] ?? 0;

// Cek apakah bisa edit/delete (owner dan status pending/rejected)
$can_edit = ($report['user_id'] == $user_id && in_array($report['status'], ['pending', 'rejected']));
$can_manage = canManageReports();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($report['title']) ?> - Detail Laporan</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .detail-container {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 24px;
        }
        .detail-main {
            background: var(--white);
            border-radius: 12px;
            padding: 32px;
            box-shadow: var(--shadow);
        }
        .detail-sidebar {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .detail-card {
            background: var(--white);
            border-radius: 12px;
            padding: 20px;
            box-shadow: var(--shadow);
        }
        .report-title {
            font-size: 24px;
            font-weight: 700;
            color: var(--gray-800);
            margin-bottom: 16px;
            line-height: 1.4;
        }
        .report-status-badge {
            display: inline-block;
            margin-bottom: 16px;
        }
        .report-meta-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
            margin-bottom: 24px;
            padding: 20px;
            background: var(--gray-50);
            border-radius: 10px;
        }
        .meta-item {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .meta-label {
            font-size: 12px;
            color: var(--gray-500);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .meta-value {
            font-size: 15px;
            color: var(--gray-800);
            font-weight: 600;
        }
        .report-description {
            font-size: 15px;
            line-height: 1.8;
            color: var(--gray-700);
            margin-bottom: 24px;
        }
        .file-preview {
            margin-top: 24px;
            padding: 24px;
            background: var(--gray-50);
            border-radius: 10px;
            text-align: center;
        }
        .file-preview-icon {
            font-size: 64px;
            margin-bottom: 16px;
        }
        .file-preview-name {
            font-size: 16px;
            font-weight: 600;
            color: var(--gray-800);
            margin-bottom: 8px;
            word-break: break-all;
        }
        .file-preview-size {
            font-size: 14px;
            color: var(--gray-500);
            margin-bottom: 16px;
        }
        .user-card {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px;
            background: var(--gray-50);
            border-radius: 10px;
        }
        .user-card-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--white);
            font-size: 18px;
            font-weight: 600;
            flex-shrink: 0;
        }
        .user-card-info {
            flex: 1;
            min-width: 0;
        }
        .user-card-name {
            font-weight: 600;
            font-size: 15px;
            color: var(--gray-800);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .user-card-role {
            font-size: 13px;
            color: var(--gray-500);
        }
        .action-buttons {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .rejection-box {
            background: #fed7d7;
            border: 1px solid #feb2b2;
            border-radius: 8px;
            padding: 16px;
            margin-top: 16px;
        }
        .rejection-box-title {
            font-weight: 600;
            color: #c53030;
            margin-bottom: 8px;
            font-size: 14px;
        }
        .rejection-box-text {
            font-size: 14px;
            color: #742a2a;
        }
        @media (max-width: 900px) {
            .detail-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="sidebar-layout">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-wrapper">
        <?php include 'includes/topbar.php'; ?>
        
        <!-- Main Content -->
        <div class="page-content">
        <div class="detail-container">
            <!-- Main Content -->
            <div class="detail-main">
                <div class="report-status-badge">
                    <?= getStatusBadge($report['status']) ?>
                    <span style="margin-left: 8px; color: var(--gray-500); font-size: 14px;">
                        <?= getCategoryName($report['category']) ?>
                    </span>
                </div>
                
                <h1 class="report-title"><?= htmlspecialchars($report['title']) ?></h1>
                
                <div class="report-meta-grid">
                    <div class="meta-item">
                        <span class="meta-label">📅 Tanggal Upload</span>
                        <span class="meta-value"><?= date('d F Y, H:i', strtotime($report['created_at'])) ?> WIB</span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">💾 Ukuran File</span>
                        <span class="meta-value"><?= formatFileSize($report['file_size']) ?></span>
                    </div>
                    <div class="meta-item">
                        <span class="meta-label">📄 Tipe File</span>
                        <span class="meta-value"><?= strtoupper($report['file_type']) ?></span>
                    </div>
                    <?php if ($report['status'] === 'approved' && $report['approved_at']): ?>
                    <div class="meta-item">
                        <span class="meta-label">✓ Approved</span>
                        <span class="meta-value"><?= date('d F Y, H:i', strtotime($report['approved_at'])) ?> WIB</span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <h3 style="margin-bottom: 12px; font-size: 16px;">📝 Deskripsi</h3>
                <div class="report-description">
                    <?= nl2br(htmlspecialchars($report['description'] ?? 'Tidak ada deskripsi')) ?>
                </div>
                
                <?php if ($report['status'] === 'rejected' && $report['rejection_reason']): ?>
                <div class="rejection-box">
                    <div class="rejection-box-title">❌ Alasan Rejection</div>
                    <div class="rejection-box-text"><?= nl2br(htmlspecialchars($report['rejection_reason'])) ?></div>
                </div>
                <?php endif; ?>
                
                <!-- File Preview -->
                <div class="file-preview">
                    <div class="file-preview-icon"><?= getFileIcon($report['file_type']) ?></div>
                    <div class="file-preview-name"><?= htmlspecialchars($report['file_name']) ?></div>
                    <div class="file-preview-size"><?= formatFileSize($report['file_size']) ?></div>
                    <a href="<?= htmlspecialchars($report['file_path']) ?>" download class="btn btn-primary">
                        ⬇️ Download File
                    </a>
                </div>
            </div>
            
            <!-- Sidebar -->
            <div class="detail-sidebar">
                <!-- Uploaded By -->
                <div class="detail-card">
                    <h4 style="margin-bottom: 16px; font-size: 14px; color: var(--gray-500); text-transform: uppercase;">Diupload Oleh</h4>
                    <div class="user-card">
                        <div class="user-card-avatar"><?= getInitials($report['user_name']) ?></div>
                        <div class="user-card-info">
                            <div class="user-card-name"><?= htmlspecialchars($report['user_name']) ?></div>
                            <div class="user-card-role"><?= htmlspecialchars($report['jabatan']) ?></div>
                        </div>
                    </div>
                    <?php if ($report['user_id'] != $user_id): ?>
                        <a href="chat.php?to=<?= $report['user_id'] ?>" class="btn btn-sm btn-primary btn-block mt-3">
                            💬 Kirim Pesan
                        </a>
                    <?php endif; ?>
                </div>
                
                <!-- Approved By -->
                <?php if ($report['status'] === 'approved' && $report['approved_by_name']): ?>
                <div class="detail-card">
                    <h4 style="margin-bottom: 16px; font-size: 14px; color: var(--gray-500); text-transform: uppercase;">Disetujui Oleh</h4>
                    <div class="user-card">
                        <div class="user-card-avatar"><?= getInitials($report['approved_by_name']) ?></div>
                        <div class="user-card-info">
                            <div class="user-card-name"><?= htmlspecialchars($report['approved_by_name']) ?></div>
                            <div class="user-card-role">Manager/HRD</div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Actions -->
                <?php if ($can_manage && $report['status'] === 'pending'): ?>
                <div class="detail-card">
                    <h4 style="margin-bottom: 16px; font-size: 14px; color: var(--gray-500); text-transform: uppercase;">Aksi</h4>
                    <div class="action-buttons">
                        <form method="POST" action="manage_reports.php" onsubmit="return confirm('Approve laporan ini?')">
                            <input type="hidden" name="action" value="approve">
                            <input type="hidden" name="report_id" value="<?= $report['id'] ?>">
                            <button type="submit" class="btn btn-success btn-block">✓ Approve</button>
                        </form>
                        <button onclick="openRejectModal()" class="btn btn-danger btn-block">✗ Reject</button>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Back Button -->
                <div class="detail-card">
                    <a href="reports.php" class="btn btn-secondary btn-block">
                        ← Kembali ke Daftar Laporan
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Reject Modal -->
    <div id="rejectModal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h3>❌ Reject Laporan</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="manage_reports.php">
                <input type="hidden" name="action" value="reject">
                <input type="hidden" name="report_id" value="<?= $report['id'] ?>">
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
        function openRejectModal() {
            openModal('rejectModal');
        }
    </script>
    
    </div>
    
</body>
</html>
