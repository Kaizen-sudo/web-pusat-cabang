<?php
/**
 * CHAT DETAIL
 * Halaman chat dengan user tertentu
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

$to_user_id = (int)($_GET['to_user_id'] ?? 0);

// Validasi to_user_id
if (!$to_user_id) {
    header('Location: chat.php');
    exit;
}

// Ambil data user yang dituju
$to_user = dbFetch("SELECT * FROM users WHERE id = ?", [$to_user_id]);
if (!$to_user) {
    header('Location: chat.php');
    exit;
}

// Proses kirim pesan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $message = trim($_POST['message']);
    
    if (!empty($message)) {
        $insertSql = "INSERT INTO messages (from_user_id, to_user_id, message) VALUES (?, ?, ?)";
        dbInsert($insertSql, [$user_id, $to_user_id, $message]);
        
        // Redirect untuk mencegah resubmit
        header("Location: chat_detail.php?to_user_id=$to_user_id");
        exit;
    }
}

// Mode AJAX untuk refresh pesan
$is_ajax = isset($_GET['ajax']) && $_GET['ajax'] == 1;

if ($is_ajax) {
    // Ambil pesan untuk AJAX refresh
    $messages = dbFetchAll(
        "SELECT m.*, 
                CASE WHEN m.from_user_id = ? THEN 'sent' ELSE 'received' END as message_type
         FROM messages m
         WHERE (m.from_user_id = ? AND m.to_user_id = ?) 
            OR (m.from_user_id = ? AND m.to_user_id = ?)
         ORDER BY m.created_at ASC",
        [$user_id, $user_id, $to_user_id, $to_user_id, $user_id]
    );
    
    // Mark messages as read
    dbExecute(
        "UPDATE messages SET is_read = 1 WHERE from_user_id = ? AND to_user_id = ? AND is_read = 0",
        [$to_user_id, $user_id]
    );
    
    // Render hanya messages untuk AJAX
    foreach ($messages as $msg):
        $is_sent = $msg['message_type'] === 'sent';
    ?>
        <div class="message <?= $is_sent ? 'sent' : '' ?>">
            <div class="message-avatar">
                <?= strtoupper(substr($is_sent ? $user_nama : $to_user['nama'], 0, 1)) ?>
            </div>
            <div class="message-content">
                <div class="message-text"><?= htmlspecialchars($msg['message']) ?></div>
                <div class="message-time"><?= date('H:i', strtotime($msg['created_at'])) ?></div>
            </div>
        </div>
    <?php
    endforeach;
    exit;
}

// Ambil semua pesan (untuk initial load)
$messages = dbFetchAll(
    "SELECT m.*, 
            CASE WHEN m.from_user_id = ? THEN 'sent' ELSE 'received' END as message_type
     FROM messages m
     WHERE (m.from_user_id = ? AND m.to_user_id = ?) 
        OR (m.from_user_id = ? AND m.to_user_id = ?)
     ORDER BY m.created_at ASC",
    [$user_id, $user_id, $to_user_id, $to_user_id, $user_id]
);

// Mark messages as read
dbExecute(
    "UPDATE messages SET is_read = 1 WHERE from_user_id = ? AND to_user_id = ? AND is_read = 0",
    [$to_user_id, $user_id]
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
    <title>Chat dengan <?= htmlspecialchars($to_user['nama']) ?> - Portal Karyawan</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="sidebar-layout">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-wrapper">
        <?php include 'includes/topbar.php'; ?>
        
        <!-- Main Content -->
        <div class="page-content" style="padding: 0; max-width: none;">
        <div class="chat-container">
            <!-- Chat List Sidebar -->
            <div class="chat-list">
                <div class="chat-list-header">
                    <h3>💬 Percakapan</h3>
                </div>
                <div class="chat-items">
                    <a href="chat_detail.php?to_user_id=<?= $to_user_id ?>" class="chat-item active">
                        <div class="chat-item-avatar">
                            <?= getInitials($to_user['nama']) ?>
                            <div class="employee-status <?= getStatusClass($to_user['status']) ?>" 
                                 style="position: absolute; bottom: 2px; right: 2px; width: 12px; height: 12px; border: 2px solid white;"></div>
                        </div>
                        <div class="chat-item-content">
                            <div class="chat-item-name"><?= htmlspecialchars($to_user['nama']) ?></div>
                            <div class="chat-item-message"><?= htmlspecialchars($to_user['jabatan']) ?></div>
                        </div>
                    </a>
                    
                    <?php
                    // Ambil chat list lainnya
                    $other_chats = dbFetchAll(
                        "SELECT 
                            u.id, u.nama, u.jabatan, u.status,
                            (SELECT COUNT(*) FROM messages 
                             WHERE from_user_id = u.id AND to_user_id = ? AND is_read = 0) as unread_count
                         FROM users u
                         WHERE u.id != ? AND u.id != ?
                         AND EXISTS (
                             SELECT 1 FROM messages 
                             WHERE (from_user_id = ? AND to_user_id = u.id) 
                                OR (from_user_id = u.id AND to_user_id = ?)
                         )
                         ORDER BY u.nama ASC
                         LIMIT 10",
                        [$user_id, $user_id, $to_user_id, $user_id, $user_id]
                    );
                    
                    foreach ($other_chats as $chat):
                    ?>
                        <a href="chat_detail.php?to_user_id=<?= $chat['id'] ?>" class="chat-item">
                            <div class="chat-item-avatar">
                                <?= getInitials($chat['nama']) ?>
                                <div class="employee-status <?= getStatusClass($chat['status']) ?>" 
                                     style="position: absolute; bottom: 2px; right: 2px; width: 12px; height: 12px; border: 2px solid white;"></div>
                            </div>
                            <div class="chat-item-content">
                                <div class="chat-item-name"><?= htmlspecialchars($chat['nama']) ?></div>
                                <div class="chat-item-message"><?= htmlspecialchars($chat['jabatan']) ?></div>
                            </div>
                            <?php if ($chat['unread_count'] > 0): ?>
                                <div class="chat-item-badge"><?= $chat['unread_count'] ?></div>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                    
                    <a href="employees.php" class="chat-item" style="justify-content: center; color: var(--primary-color);">
                        👥 Lihat Semua Karyawan
                    </a>
                </div>
            </div>
            
            <!-- Chat Detail -->
            <div class="chat-detail">
                <div class="chat-detail-header">
                    <div class="chat-item-avatar" style="width: 40px; height: 40px; font-size: 16px;">
                        <?= getInitials($to_user['nama']) ?>
                    </div>
                    <div>
                        <h4 style="font-size: 16px; font-weight: 600;"><?= htmlspecialchars($to_user['nama']) ?></h4>
                        <p style="font-size: 13px; color: var(--gray-500);">
                            <?= htmlspecialchars($to_user['jabatan']) ?> • 
                            <span class="status-indicator <?= getStatusClass($to_user['status']) ?>" style="display: inline-block; width: 8px; height: 8px; vertical-align: middle;"></span>
                            <?= ucfirst($to_user['status']) ?>
                        </p>
                    </div>
                </div>
                
                <div class="chat-messages" data-to-user-id="<?= $to_user_id ?>">
                    <?php foreach ($messages as $msg): ?>
                        <?php $is_sent = $msg['message_type'] === 'sent'; ?>
                        <div class="message <?= $is_sent ? 'sent' : '' ?>">
                            <div class="message-avatar">
                                <?= strtoupper(substr($is_sent ? $user_nama : $to_user['nama'], 0, 1)) ?>
                            </div>
                            <div class="message-content">
                                <div class="message-text"><?= htmlspecialchars($msg['message']) ?></div>
                                <div class="message-time"><?= date('H:i', strtotime($msg['created_at'])) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="chat-input-area">
                    <form method="POST" action="" style="display: flex; gap: 12px; flex: 1;" id="chatForm">
                        <input 
                            type="text" 
                            name="message" 
                            class="chat-input"
                            placeholder="Ketik pesan Anda..."
                            autocomplete="off"
                            required
                        >
                        <button type="submit" class="chat-send-btn">
                            ➤
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="script.js"></script>
    <script>
        // Auto scroll to bottom
        document.addEventListener('DOMContentLoaded', function() {
            const chatMessages = document.querySelector('.chat-messages');
            if (chatMessages) {
                chatMessages.scrollTop = chatMessages.scrollHeight;
            }
            
            // Auto refresh setiap 5 detik
            let lastMessageCount = <?= count($messages) ?>;
            
            setInterval(function() {
                fetch('chat_detail.php?to_user_id=<?= $to_user_id ?>&ajax=1')
                    .then(response => response.text())
                    .then(html => {
                        const tempDiv = document.createElement('div');
                        tempDiv.innerHTML = html;
                        const newMessageCount = tempDiv.children.length;
                        
                        if (newMessageCount > lastMessageCount) {
                            document.querySelector('.chat-messages').innerHTML = html;
                            document.querySelector('.chat-messages').scrollTop = document.querySelector('.chat-messages').scrollHeight;
                            lastMessageCount = newMessageCount;
                        }
                    })
                    .catch(error => console.error('Error:', error));
            }, 5000);
        });
        
        // Focus ke input
        document.querySelector('.chat-input').focus();
    </script>
    
    </div>
    
</body>
</html>
