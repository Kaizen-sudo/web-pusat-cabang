<?php
/**
 * MANAGE ANNOUNCEMENTS
 * Halaman kelola pengumuman (khusus Manager/HRD)
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Cek apakah Manager atau HRD
if (!in_array($_SESSION['user_jabatan'], ['Manager', 'HRD'])) {
    header('Location: dashboard.php');
    exit;
}

require_once 'db.php';

$user_id = $_SESSION['user_id'];
$user_nama = $_SESSION['user_nama'];
$user_jabatan = $_SESSION['user_jabatan'];
$user_role = $_SESSION['user_role'];

$success = '';
$error = '';

// Proses tambah pengumuman
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        
        if (!empty($title) && !empty($content)) {
            $insertSql = "INSERT INTO announcements (title, content, created_by) VALUES (?, ?, ?)";
            if (dbInsert($insertSql, [$title, $content, $user_id])) {
                $success = "Pengumuman berhasil ditambahkan";
            } else {
                $error = "Gagal menambahkan pengumuman";
            }
        } else {
            $error = "Judul dan isi pengumuman harus diisi";
        }
    }
    
    // Proses hapus pengumuman
    if ($_POST['action'] === 'delete') {
        $delete_id = (int)($_POST['announcement_id'] ?? 0);
        
        if ($delete_id) {
            if (dbExecute("DELETE FROM announcements WHERE id = ?", [$delete_id])) {
                $success = "Pengumuman berhasil dihapus";
            } else {
                $error = "Gagal menghapus pengumuman";
            }
        } else {
            $error = "ID pengumuman tidak valid";
        }
    }
}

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
    <title>Kelola Pengumuman - Portal Karyawan</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="sidebar-layout">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-wrapper">
        <?php include 'includes/topbar.php'; ?>
        
        <!-- Main Content -->
        <div class="page-content">
        <div class="page-header">
            <h1>📢 Kelola Pengumuman</h1>
            <p>Tambah, edit, dan hapus pengumuman perusahaan</p>
        </div>
        
        <?php if ($success): ?>
            <div class="alert alert-success mb-4"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error mb-4"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <div class="mb-4">
            <button onclick="openModal('addAnnouncementModal')" class="btn btn-primary">
                ➕ Tambah Pengumuman Baru
            </button>
            <a href="announcements.php" class="btn btn-secondary">
                👁️ Lihat Semua Pengumuman
            </a>
        </div>
        
        <!-- Announcements List -->
        <div class="card">
            <div class="card-header">
                <h3>Daftar Pengumuman (<?= count($announcements) ?>)</h3>
            </div>
            <div class="card-body" style="padding: 0;">
                <?php if (empty($announcements)): ?>
                    <div style="padding: 40px; text-align: center;">
                        <p class="text-muted">Belum ada pengumuman</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Judul</th>
                                    <th>Isi</th>
                                    <th>Dibuat Oleh</th>
                                    <th>Tanggal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($announcements as $ann): ?>
                                    <tr>
                                        <td><?= $ann['id'] ?></td>
                                        <td><?= htmlspecialchars($ann['title']) ?></td>
                                        <td style="max-width: 300px;">
                                            <?= htmlspecialchars(substr($ann['content'], 0, 80)) ?>...
                                        </td>
                                        <td><?= htmlspecialchars($ann['creator_name']) ?></td>
                                        <td><?= date('d/m/Y H:i', strtotime($ann['created_at'])) ?></td>
                                        <td>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="announcement_id" value="<?= $ann['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-danger btn-delete" 
                                                        data-confirm="Apakah Anda yakin ingin menghapus pengumuman ini?">
                                                    🗑️ Hapus
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Modal Tambah Pengumuman -->
    <div id="addAnnouncementModal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h3>➕ Tambah Pengumuman Baru</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="title">Judul Pengumuman *</label>
                        <input type="text" id="title" name="title" class="form-control" required 
                               placeholder="Contoh: Libur Nasional">
                    </div>
                    
                    <div class="form-group">
                        <label for="content">Isi Pengumuman *</label>
                        <textarea id="content" name="content" class="form-control auto-resize" required 
                                  placeholder="Tulis isi pengumuman di sini..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addAnnouncementModal')">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        📢 Publish Pengumuman
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    </div>
    
    <script src="script.js"></script>
</body>
</html>
