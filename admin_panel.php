<?php
/**
 * ADMIN PANEL
 * Halaman admin untuk mengelola user
 * Hanya bisa diakses oleh user dengan role='admin'
 */

session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Cek apakah admin
if ($_SESSION['user_role'] !== 'admin') {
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

// Proses tambah user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_user') {
        $nama = trim($_POST['nama'] ?? '');
        $jabatan = trim($_POST['jabatan'] ?? '');
        $departemen = trim($_POST['departemen'] ?? '');
        
        if (!empty($nama)) {
            // Generate email dari nama
            $email = strtolower(str_replace(' ', '.', $nama)) . '@cabang.local';
            $password = md5('123456'); // Default password
            
            // Cek apakah email sudah ada
            $existing = dbFetch("SELECT id FROM users WHERE email = ?", [$email]);
            
            if ($existing) {
                // Jika email sudah ada, tambahkan angka
                $counter = 1;
                do {
                    $email = strtolower(str_replace(' ', '.', $nama)) . $counter . '@cabang.local';
                    $existing = dbFetch("SELECT id FROM users WHERE email = ?", [$email]);
                    $counter++;
                } while ($existing && $counter < 100);
            }
            
            $insertSql = "INSERT INTO users (nama, email, password, jabatan, departemen, role) 
                          VALUES (?, ?, ?, ?, ?, 'user')";
            
            if (dbInsert($insertSql, [$nama, $email, $password, $jabatan, $departemen])) {
                $success = "User berhasil ditambahkan dengan email: $email (password: 123456)";
            } else {
                $error = "Gagal menambahkan user";
            }
        } else {
            $error = "Nama harus diisi";
        }
    }
    
    // Proses reset password
    if ($_POST['action'] === 'reset_password') {
        $reset_id = (int)($_POST['user_id'] ?? 0);
        
        if ($reset_id && $reset_id != 1) { // Tidak bisa reset admin utama (ID=1)
            $new_password = md5('123456');
            if (dbExecute("UPDATE users SET password = ? WHERE id = ?", [$new_password, $reset_id])) {
                $success = "Password user berhasil direset ke 123456";
            } else {
                $error = "Gagal mereset password";
            }
        } else {
            $error = "Tidak dapat mereset password admin utama";
        }
    }
    
    // Proses hapus user
    if ($_POST['action'] === 'delete_user') {
        $delete_id = (int)($_POST['user_id'] ?? 0);
        
        if ($delete_id && $delete_id != 1) { // Tidak bisa hapus admin utama (ID=1)
            if (dbExecute("DELETE FROM users WHERE id = ?", [$delete_id])) {
                $success = "User berhasil dihapus";
            } else {
                $error = "Gagal menghapus user";
            }
        } else {
            $error = "Tidak dapat menghapus admin utama";
        }
    }
}

// Ambil semua users
$users = dbFetchAll("SELECT * FROM users ORDER BY id ASC");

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

function getStatusClass($status) {
    return $status === 'online' ? 'online' : ($status === 'away' ? 'away' : 'offline');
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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Portal Karyawan</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="sidebar-layout">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-wrapper">
        <?php include 'includes/topbar.php'; ?>
        
        <!-- Main Content -->
        <div class="page-content">
        <div class="page-header">
            <h1>👑 Admin Panel</h1>
            <p>Kelola data karyawan dan user</p>
        </div>
        
        <?php if ($success): ?>
            <div class="alert alert-success mb-4"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error mb-4"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <!-- Add User Button -->
        <div class="mb-4">
            <button onclick="openModal('addUserModal')" class="btn btn-primary">
                ➕ Tambah User Baru
            </button>
        </div>
        
        <!-- Users Table -->
        <div class="card">
            <div class="card-header">
                <h3>Daftar User (<?= count($users) ?> user)</h3>
            </div>
            <div class="card-body" style="padding: 0;">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama</th>
                                <th>Email</th>
                                <th>Jabatan</th>
                                <th>Departemen</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Last Login</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td><?= $u['id'] ?></td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 8px;">
                                            <div class="user-avatar" style="width: 32px; height: 32px; font-size: 12px;">
                                                <?= getInitials($u['nama']) ?>
                                            </div>
                                            <?= htmlspecialchars($u['nama']) ?>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($u['email']) ?></td>
                                    <td><?= htmlspecialchars($u['jabatan']) ?></td>
                                    <td><?= htmlspecialchars($u['departemen']) ?></td>
                                    <td>
                                        <span class="badge" style="background: <?= $u['role'] === 'admin' ? 'var(--primary-color)' : 'var(--gray-400)' ?>; color: white; padding: 4px 8px; border-radius: 4px; font-size: 12px;">
                                            <?= ucfirst($u['role']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-indicator <?= getStatusClass($u['status']) ?>" 
                                              style="display: inline-block; width: 10px; height: 10px; border-radius: 50%;"></span>
                                        <?= ucfirst($u['status']) ?>
                                    </td>
                                    <td>
                                        <?= $u['last_login'] ? date('d/m/Y H:i', strtotime($u['last_login'])) : '-' ?>
                                    </td>
                                    <td>
                                        <?php if ($u['id'] != 1): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="reset_password">
                                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-warning" 
                                                        onclick="return confirm('Reset password user ini ke 123456?')">
                                                    🔄 Reset PW
                                                </button>
                                            </form>
                                            
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="delete_user">
                                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-danger btn-delete" 
                                                        data-confirm="Apakah Anda yakin ingin menghapus user ini?">
                                                    🗑️ Hapus
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted" style="font-size: 12px;">Admin Utama</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal Tambah User -->
    <div id="addUserModal" class="modal-overlay">
        <div class="modal">
            <div class="modal-header">
                <h3>➕ Tambah User Baru</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add_user">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="nama">Nama Lengkap *</label>
                        <input type="text" id="nama" name="nama" class="form-control" required 
                               placeholder="Contoh: John Doe">
                        <small class="text-muted">Email akan digenerate otomatis: john.doe@cabang.local</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="jabatan">Jabatan *</label>
                        <input type="text" id="jabatan" name="jabatan" class="form-control" required 
                               placeholder="Contoh: Staff Marketing">
                    </div>
                    
                    <div class="form-group">
                        <label for="departemen">Departemen *</label>
                        <input type="text" id="departemen" name="departemen" class="form-control" required 
                               placeholder="Contoh: Pemasaran">
                    </div>
                    
                    <div class="alert alert-success" style="margin-top: 16px;">
                        <strong>Default Password:</strong> 123456<br>
                        User dapat mengubah password setelah login
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addUserModal')">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        💾 Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    </div>
    
    <script src="script.js"></script>
</body>
</html>
