<?php
/**
 * MANAGE CALENDAR
 * Halaman kelola event/kalender (khusus Manager/HRD)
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

// Proses tambah event
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $start_date = $_POST['start_date'] ?? '';
        $end_date = $_POST['end_date'] ?? '';
        $location = trim($_POST['location'] ?? '');
        
        if (!empty($title) && !empty($start_date)) {
            $insertSql = "INSERT INTO events (title, description, start_date, end_date, location, created_by) 
                          VALUES (?, ?, ?, ?, ?, ?)";
            if (dbInsert($insertSql, [$title, $description, $start_date, $end_date, $location, $user_id])) {
                $success = "Event berhasil ditambahkan";
            } else {
                $error = "Gagal menambahkan event";
            }
        } else {
            $error = "Judul dan tanggal mulai harus diisi";
        }
    }
    
    // Proses hapus event
    if ($_POST['action'] === 'delete') {
        $delete_id = (int)($_POST['event_id'] ?? 0);
        
        if ($delete_id) {
            if (dbExecute("DELETE FROM events WHERE id = ?", [$delete_id])) {
                $success = "Event berhasil dihapus";
            } else {
                $error = "Gagal menghapus event";
            }
        } else {
            $error = "ID event tidak valid";
        }
    }
}

// Ambil semua event
$events = dbFetchAll(
    "SELECT e.*, u.nama as creator_name 
     FROM events e 
     JOIN users u ON e.created_by = u.id 
     ORDER BY e.start_date ASC"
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
    <title>Kelola Kalender - Portal Karyawan</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="sidebar-layout">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-wrapper">
        <?php include 'includes/topbar.php'; ?>
        
        <!-- Main Content -->
        <div class="page-content">
        <div class="page-header">
            <h1>📅 Kelola Kalender Event</h1>
            <p>Tambah, edit, dan hapus event perusahaan</p>
        </div>
        
        <?php if ($success): ?>
            <div class="alert alert-success mb-4"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error mb-4"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <div class="mb-4">
            <button onclick="openModal('addEventModal')" class="btn btn-primary">
                ➕ Tambah Event Baru
            </button>
            <a href="calendar.php" class="btn btn-secondary">
                👁️ Lihat Kalender
            </a>
        </div>
        
        <!-- Events List -->
        <div class="card">
            <div class="card-header">
                <h3>Daftar Event (<?= count($events) ?>)</h3>
            </div>
            <div class="card-body" style="padding: 0;">
                <?php if (empty($events)): ?>
                    <div style="padding: 40px; text-align: center;">
                        <p class="text-muted">Belum ada event</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Judul</th>
                                    <th>Deskripsi</th>
                                    <th>Mulai</th>
                                    <th>Selesai</th>
                                    <th>Lokasi</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($events as $event): ?>
                                    <tr>
                                        <td><?= $event['id'] ?></td>
                                        <td><?= htmlspecialchars($event['title']) ?></td>
                                        <td style="max-width: 200px;">
                                            <?= htmlspecialchars(substr($event['description'] ?? '', 0, 50)) ?><?= strlen($event['description'] ?? '') > 50 ? '...' : '' ?>
                                        </td>
                                        <td><?= date('d/m/Y H:i', strtotime($event['start_date'])) ?></td>
                                        <td>
                                            <?= $event['end_date'] ? date('d/m/Y H:i', strtotime($event['end_date'])) : '-' ?>
                                        </td>
                                        <td><?= htmlspecialchars($event['location']) ?></td>
                                        <td>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="event_id" value="<?= $event['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-danger btn-delete" 
                                                        data-confirm="Apakah Anda yakin ingin menghapus event ini?">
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
    
    <!-- Modal Tambah Event -->
    <div id="addEventModal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h3>➕ Tambah Event Baru</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="title">Judul Event *</label>
                        <input type="text" id="title" name="title" class="form-control" required 
                               placeholder="Contoh: Meeting Tahunan">
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Deskripsi</label>
                        <textarea id="description" name="description" class="form-control auto-resize" 
                                  placeholder="Deskripsi event..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="start_date">Tanggal & Waktu Mulai *</label>
                        <input type="datetime-local" id="start_date" name="start_date" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="end_date">Tanggal & Waktu Selesai</label>
                        <input type="datetime-local" id="end_date" name="end_date" class="form-control">
                    </div>
                    
                    <div class="form-group">
                        <label for="location">Lokasi</label>
                        <input type="text" id="location" name="location" class="form-control" 
                               placeholder="Contoh: Aula Utama">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addEventModal')">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        📅 Tambah Event
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="script.js"></script>
    <script>
        // Set default end date to be after start date
        document.addEventListener('DOMContentLoaded', function() {
            const startDateInput = document.getElementById('start_date');
            const endDateInput = document.getElementById('end_date');
            
            startDateInput.addEventListener('change', function() {
                if (this.value && !endDateInput.value) {
                    // Set end date to 1 hour after start date by default
                    const startDate = new Date(this.value);
                    startDate.setHours(startDate.getHours() + 1);
                    endDateInput.value = startDate.toISOString().slice(0, 16);
                }
            });
        });
    </script>
    
    </div>
    
</body>
</html>
