<?php
/**
 * CHAT LIST
 * Daftar percakapan chat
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

// Redirect ke chat detail jika ada parameter 'to'
if (isset($_GET['to'])) {
    $to_user_id = (int)$_GET['to'];
    header("Location: chat_detail.php?to_user_id=$to_user_id");
    exit;
}

// Ambil daftar percakapan
$chat_list = dbFetchAll(
    "SELECT 
        u.id,
        u.nama,
        u.jabatan,
        u.status,
        u.foto,
        (SELECT message FROM messages 
         WHERE (from_user_id = ? AND to_user_id = u.id) 
            OR (from_user_id = u.id AND to_user_id = ?) 
         ORDER BY created_at DESC LIMIT 1) as last_message,
        (SELECT created_at FROM messages 
         WHERE (from_user_id = ? AND to_user_id = u.id) 
            OR (from_user_id = u.id AND to_user_id = ?) 
         ORDER BY created_at DESC LIMIT 1) as last_message_time,
        (SELECT COUNT(*) FROM messages 
         WHERE from_user_id = u.id AND to_user_id = ? AND is_read = 0) as unread_count
     FROM users u
     WHERE u.id != ?
     AND EXISTS (
         SELECT 1 FROM messages 
         WHERE (from_user_id = ? AND to_user_id = u.id) 
            OR (from_user_id = u.id AND to_user_id = ?)
     )
     ORDER BY last_message_time DESC",
    [$user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id]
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

function formatTime($datetime) {
    $now = new DateTime();
    $dt = new DateTime($datetime);
    $diff = $now->diff($dt);

    if ($diff->days === 0) {
        return $dt->format('H:i');
    } elseif ($diff->days === 1) {
        return 'Kemarin';
    } elseif ($diff->days < 7) {
        return $dt->format('D');
    } else {
        return $dt->format('d/m');
    }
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
    <title>Chat - Portal Karyawan</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="sidebar-layout">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-wrapper">
        <?php include 'includes/topbar.php'; ?>
        
        <!-- Main Content -->
        <div class="page-content">
        <div class="page-header">
            <h1>💬 Chat Internal</h1>
            <p>Berkomunikasi dengan rekan kerja Anda</p>
        </div>
        
        <div class="chat-container" style="display: block;">
            <div class="chat-list" style="max-height: none;">
                <div class="chat-list-header">
                    <h3>Daftar Percakapan</h3>
                </div>
                
                <div class="chat-items">
                    <?php if (empty($chat_list)): ?>
                        <div style="padding: 40px; text-align: center;">
                            <p class="text-muted">Belum ada percakapan</p>
                            <a href="employees.php" class="btn btn-primary mt-3">
                                👥 Mulai Chat dengan Karyawan
                            </a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($chat_list as $chat): ?>
                            <a href="chat_detail.php?to_user_id=<?= $chat['id'] ?>" class="chat-item">
                                <div class="chat-item-avatar">
                                    <?= getInitials($chat['nama']) ?>
                                    <div class="employee-status <?= getStatusClass($chat['status']) ?>" 
                                         style="position: absolute; bottom: 2px; right: 2px; width: 12px; height: 12px; border: 2px solid white;"></div>
                                </div>
                                <div class="chat-item-content">
                                    <div class="chat-item-name"><?= htmlspecialchars($chat['nama']) ?></div>
                                    <div class="chat-item-message">
                                        <?= htmlspecialchars($chat['last_message'] ?? 'Belum ada pesan') ?>
                                    </div>
                                </div>
                                <div class="chat-item-meta">
                                    <div class="chat-item-time">
                                        <?= formatTime($chat['last_message_time']) ?>
                                    </div>
                                    <?php if ($chat['unread_count'] > 0): ?>
                                        <div class="chat-item-badge"><?= $chat['unread_count'] ?></div>
                                    <?php endif; ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    </div>
    
    <script src="script.js"></script>
</body>
</html>
