<?php
/**
 * UPLOAD REPORT - UPLOAD LAPORAN KERJA
 * Halaman upload laporan baru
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

$success = '';
$error = '';

// Konfigurasi upload
$MAX_FILE_SIZE = 50 * 1024 * 1024; // 50 MB
$ALLOWED_EXTENSIONS = [
    // Dokumen
    'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'odp',
    // Gambar
    'jpg', 'jpeg', 'png', 'gif', 'webp',
    // Video
    'mp4', 'avi', 'mov', 'wmv', 'mkv', 'flv',
    // Archive
    'zip', 'rar', '7z'
];
$ALLOWED_MIME_TYPES = [
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'application/vnd.ms-powerpoint',
    'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'image/jpeg',
    'image/png',
    'image/gif',
    'image/webp',
    'video/mp4',
    'video/x-msvideo',
    'video/quicktime',
    'video/x-ms-wmv',
    'video/x-matroska',
    'application/zip',
    'application/x-rar-compressed',
    'application/x-7z-compressed',
    'application/octet-stream'
];

// Proses upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category = $_POST['category'] ?? 'other';
    
    // Validasi input
    if (empty($title)) {
        $error = "Judul laporan harus diisi";
    } elseif (!isset($_FILES['file']) || $_FILES['file']['error'] === UPLOAD_ERR_NO_FILE) {
        $error = "File harus diupload";
    } else {
        $file = $_FILES['file'];
        
        // Cek error upload
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $upload_errors = [
                UPLOAD_ERR_INI_SIZE => 'Ukuran file melebihi batas server',
                UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas form',
                UPLOAD_ERR_PARTIAL => 'File hanya terupload sebagian',
                UPLOAD_ERR_NO_FILE => 'Tidak ada file yang diupload',
                UPLOAD_ERR_NO_TMP_DIR => 'Folder temporary tidak ditemukan',
                UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk',
                UPLOAD_ERR_EXTENSION => 'Upload dibatalkan oleh extension'
            ];
            $error = "Error upload: " . ($upload_errors[$file['error']] ?? 'Unknown error');
        } else {
            // Cek ukuran file
            if ($file['size'] > $MAX_FILE_SIZE) {
                $error = "Ukuran file terlalu besar! Maksimal 50 MB";
            } else {
                // Get file extension
                $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                
                // Cek extension
                if (!in_array($file_ext, $ALLOWED_EXTENSIONS)) {
                    $error = "Tipe file tidak diizinkan! Ekstensi yang diperbolehkan: " . implode(', ', $ALLOWED_EXTENSIONS);
                } else {
                    // Cek MIME type
                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime_type = finfo_file($finfo, $file['tmp_name']);
                    finfo_close($finfo);
                    
                    if (!in_array($mime_type, $ALLOWED_MIME_TYPES)) {
                        $error = "Tipe file tidak diizinkan berdasarkan MIME type!";
                    } else {
                        // Generate unique filename
                        $upload_dir = __DIR__ . '/uploads/reports/' . $user_id . '/';
                        
                        // Create directory if not exists
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }
                        
                        // Generate filename: timestamp_randomstring_originalname.ext
                        $timestamp = time();
                        $random_string = bin2hex(random_bytes(8));
                        $safe_name = preg_replace('/[^a-zA-Z0-9._-]/', '', pathinfo($file['name'], PATHINFO_FILENAME));
                        $new_filename = $timestamp . '_' . $random_string . '_' . $safe_name . '.' . $file_ext;
                        $file_path = $upload_dir . $new_filename;
                        $relative_path = 'uploads/reports/' . $user_id . '/' . $new_filename;
                        
                        // Move uploaded file
                        if (move_uploaded_file($file['tmp_name'], $file_path)) {
                            // Insert to database
                            $insertSql = "INSERT INTO reports (user_id, title, description, file_name, file_path, file_type, file_size, category) 
                                          VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                            
                            $report_id = dbInsert($insertSql, [
                                $user_id,
                                $title,
                                $description,
                                $file['name'],
                                $relative_path,
                                $file_ext,
                                $file['size'],
                                $category
                            ]);
                            
                            if ($report_id) {
                                $success = "Laporan berhasil diupload!";
                                // Reset form
                                $_POST = [];
                            } else {
                                $error = "Gagal menyimpan data ke database";
                                // Delete file
                                @unlink($file_path);
                            }
                        } else {
                            $error = "Gagal menyimpan file";
                        }
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Laporan - Portal Karyawan</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .upload-container {
            max-width: 700px;
            margin: 0 auto;
        }
        .upload-card {
            background: var(--white);
            border-radius: 12px;
            padding: 32px;
            box-shadow: var(--shadow);
        }
        .upload-info {
            background: var(--gray-50);
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 24px;
        }
        .upload-info h4 {
            font-size: 14px;
            font-weight: 600;
            color: var(--gray-700);
            margin-bottom: 8px;
        }
        .upload-info ul {
            font-size: 13px;
            color: var(--gray-600);
            padding-left: 20px;
            line-height: 1.8;
        }
        .file-input-wrapper {
            position: relative;
            margin-bottom: 20px;
        }
        .file-input-wrapper input[type="file"] {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }
        .file-input-label {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            border: 2px dashed var(--gray-300);
            border-radius: 8px;
            background: var(--gray-50);
            transition: all 0.3s ease;
            text-align: center;
        }
        .file-input-wrapper:hover .file-input-label {
            border-color: var(--primary-color);
            background: rgba(102, 126, 234, 0.05);
        }
        .file-input-icon {
            font-size: 48px;
            margin-bottom: 16px;
        }
        .file-input-text {
            font-size: 16px;
            color: var(--gray-600);
            margin-bottom: 8px;
        }
        .file-input-hint {
            font-size: 13px;
            color: var(--gray-400);
        }
        .file-selected {
            margin-top: 12px;
            padding: 12px;
            background: var(--success-color);
            color: white;
            border-radius: 8px;
            font-size: 14px;
            display: none;
        }
        .file-selected.show {
            display: block;
        }
        .progress-container {
            display: none;
            margin-top: 16px;
        }
        .progress-bar {
            height: 8px;
            background: var(--gray-200);
            border-radius: 4px;
            overflow: hidden;
        }
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            width: 0%;
            transition: width 0.3s ease;
        }
        .progress-text {
            font-size: 13px;
            color: var(--gray-500);
            margin-top: 8px;
            text-align: center;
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
                <h1>⬆️ Upload Laporan Kerja</h1>
                <p>Upload laporan kerja Anda dalam format PDF, Word, Excel, Video, dll</p>
            </div>
            
            <div class="upload-container">
                <?php if ($success): ?>
                    <div class="alert alert-success mb-4">
                        <?= htmlspecialchars($success) ?>
                    </div>
                    <div class="text-center mt-4">
                        <a href="my_reports.php" class="btn btn-primary">Lihat Laporan Saya</a>
                        <a href="upload_report.php" class="btn btn-secondary ml-2">Upload Lagi</a>
                    </div>
                <?php else: ?>
                    <div class="upload-card">
                        <?php if ($error): ?>
                            <div class="alert alert-error mb-4"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>
                        
                        <div class="upload-info">
                            <h4>📎 Format File yang Diizinkan</h4>
                            <ul>
                                <li><strong>Dokumen:</strong> PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX</li>
                                <li><strong>Gambar:</strong> JPG, PNG, GIF, WEBP</li>
                                <li><strong>Video:</strong> MP4, AVI, MOV, WMV, MKV</li>
                                <li><strong>Archive:</strong> ZIP, RAR, 7Z</li>
                                <li><strong>Ukuran maksimal:</strong> 50 MB</li>
                            </ul>
                        </div>
                        
                        <form method="POST" action="" enctype="multipart/form-data" id="uploadForm">
                            <div class="form-group">
                                <label for="title">Judul Laporan *</label>
                                <input 
                                    type="text" 
                                    id="title" 
                                    name="title" 
                                    class="form-control" 
                                    required
                                    placeholder="Contoh: Laporan Harian - Maintenance Server"
                                    value="<?= htmlspecialchars($_POST['title'] ?? '') ?>"
                                >
                            </div>
                            
                            <div class="form-group">
                                <label for="category">Kategori *</label>
                                <select id="category" name="category" class="form-control" required>
                                    <option value="">Pilih Kategori</option>
                                    <option value="daily" <?= ($_POST['category'] ?? '') === 'daily' ? 'selected' : '' ?>>📋 Laporan Harian</option>
                                    <option value="weekly" <?= ($_POST['category'] ?? '') === 'weekly' ? 'selected' : '' ?>>📅 Laporan Mingguan</option>
                                    <option value="monthly" <?= ($_POST['category'] ?? '') === 'monthly' ? 'selected' : '' ?>>📆 Laporan Bulanan</option>
                                    <option value="project" <?= ($_POST['category'] ?? '') === 'project' ? 'selected' : '' ?>>📁 Laporan Proyek</option>
                                    <option value="other" <?= ($_POST['category'] ?? '') === 'other' ? 'selected' : '' ?>>📄 Lainnya</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="description">Deskripsi</label>
                                <textarea 
                                    id="description" 
                                    name="description" 
                                    class="form-control auto-resize"
                                    placeholder="Jelaskan isi laporan Anda..."
                                ><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label>File Laporan *</label>
                                <div class="file-input-wrapper">
                                    <input 
                                        type="file" 
                                        id="file" 
                                        name="file" 
                                        accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.webp,.mp4,.avi,.mov,.wmv,.mkv,.zip,.rar,.7z"
                                        required
                                        onchange="showFileName(this)"
                                    >
                                    <div class="file-input-label">
                                        <div class="file-input-icon">📁</div>
                                        <div class="file-input-text">Klik atau drag & drop file di sini</div>
                                        <div class="file-input-hint">Maksimal 50 MB</div>
                                    </div>
                                </div>
                                <div id="fileSelected" class="file-selected"></div>
                            </div>
                            
                            <div class="progress-container" id="progressContainer">
                                <div class="progress-bar">
                                    <div class="progress-fill" id="progressFill"></div>
                                </div>
                                <div class="progress-text" id="progressText">Uploading...</div>
                            </div>
                            
                            <div class="d-flex gap-2" style="margin-top: 24px;">
                                <button type="submit" class="btn btn-primary btn-block" id="submitBtn">
                                    📤 Upload Laporan
                                </button>
                                <a href="my_reports.php" class="btn btn-secondary">
                                    Batal
                                </a>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="script.js"></script>
    <script>
        function showFileName(input) {
            const fileSelected = document.getElementById('fileSelected');
            if (input.files && input.files[0]) {
                const file = input.files[0];
                const size = (file.size / 1024 / 1024).toFixed(2);
                fileSelected.textContent = '✅ ' + file.name + ' (' + size + ' MB)';
                fileSelected.classList.add('show');
            } else {
                fileSelected.classList.remove('show');
            }
        }
        
        // Simple progress simulation
        document.getElementById('uploadForm').addEventListener('submit', function(e) {
            const fileInput = document.getElementById('file');
            if (fileInput.files && fileInput.files[0]) {
                const progressContainer = document.getElementById('progressContainer');
                const progressFill = document.getElementById('progressFill');
                const progressText = document.getElementById('progressText');
                const submitBtn = document.getElementById('submitBtn');
                
                progressContainer.style.display = 'block';
                submitBtn.disabled = true;
                submitBtn.textContent = 'Mengupload...';
                
                let progress = 0;
                const interval = setInterval(function() {
                    progress += Math.random() * 20;
                    if (progress >= 100) {
                        progress = 100;
                        clearInterval(interval);
                    }
                    progressFill.style.width = progress + '%';
                    progressText.textContent = 'Mengupload... ' + Math.round(progress) + '%';
                }, 200);
            }
        });
    </script>
</body>
</html>
