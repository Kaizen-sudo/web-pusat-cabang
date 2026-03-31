<?php
/**
 * Database Connection
 * Koneksi ke database MariaDB via Docker link
 */

// Konfigurasi database
define('DB_HOST', 'db-a');
define('DB_NAME', 'cabang');
define('DB_USER', 'root');
define('DB_PASS', 'admin123');
define('DB_CHARSET', 'utf8mb4');

/**
 * Fungsi untuk mendapatkan koneksi database
 * @return PDO|null
 */
function getDbConnection() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            return null;
        }
    }
    
    return $pdo;
}

/**
 * Fungsi untuk execute query dengan prepared statement
 * @param string $sql
 * @param array $params
 * @return PDOStatement|false
 */
function dbQuery($sql, $params = []) {
    $pdo = getDbConnection();
    if ($pdo === null) {
        return false;
    }
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        error_log("Query failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Fungsi untuk mendapatkan single row
 * @param string $sql
 * @param array $params
 * @return array|false
 */
function dbFetch($sql, $params = []) {
    $stmt = dbQuery($sql, $params);
    if ($stmt) {
        return $stmt->fetch();
    }
    return false;
}

/**
 * Fungsi untuk mendapatkan semua rows
 * @param string $sql
 * @param array $params
 * @return array
 */
function dbFetchAll($sql, $params = []) {
    $stmt = dbQuery($sql, $params);
    if ($stmt) {
        return $stmt->fetchAll();
    }
    return [];
}

/**
 * Fungsi untuk insert dan mendapatkan last insert ID
 * @param string $sql
 * @param array $params
 * @return int|false
 */
function dbInsert($sql, $params = []) {
    $pdo = getDbConnection();
    if ($pdo === null) {
        return false;
    }
    
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log("Insert failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Fungsi untuk update/delete dan mendapatkan affected rows
 * @param string $sql
 * @param array $params
 * @return int|false
 */
function dbExecute($sql, $params = []) {
    $stmt = dbQuery($sql, $params);
    if ($stmt) {
        return $stmt->rowCount();
    }
    return false;
}
?>
