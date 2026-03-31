<?php
/**
 * LOGOUT HANDLER
 * Proses logout dan update status user menjadi offline
 */

session_start();

require_once 'db.php';

// Update status menjadi offline
if (isset($_SESSION['user_id'])) {
    $sql = "UPDATE users SET status = 'offline' WHERE id = ?";
    dbExecute($sql, [$_SESSION['user_id']]);
}

// Hapus semua session
session_destroy();

// Redirect ke login page
header('Location: login.php?logout=1');
exit;
?>
