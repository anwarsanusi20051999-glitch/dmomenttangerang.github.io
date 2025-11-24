<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

requireLogin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'File upload failed']);
    exit;
}

$file = $_FILES['file'];
$item_id = $_POST['item_id'] ?? null;

// Validasi file type
$file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$allowed_types = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

if (!in_array($file_extension, $allowed_types)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Tipe file tidak diizinkan. Gunakan JPG, PNG, WebP, atau GIF']);
    exit;
}

if ($file['size'] > 50 * 1024 * 1024) { // 50MB max
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'File terlalu besar (max 50MB)']);
    exit;
}

// Create upload directory
$target_dir = '../assets/uploads/wallpapers/';
if (!is_dir($target_dir)) {
    mkdir($target_dir, 0755, true);
}

// Generate unique filename
$new_filename = uniqid() . '_wallpaper_' . time() . '.' . $file_extension;
$target_file = $target_dir . $new_filename;

if (move_uploaded_file($file['tmp_name'], $target_file)) {
    // If item_id provided, update database
    if ($item_id) {
        global $pdo;
        try {
            $stmt = $pdo->prepare("UPDATE items SET wallpaper_item = ? WHERE id = ?");
            $stmt->execute([$new_filename, $item_id]);
        } catch(PDOException $e) {
            // File uploaded but DB update failed - still return success but warn
            echo json_encode([
                'success' => true,
                'filename' => $new_filename,
                'message' => 'Upload berhasil, tapi database update gagal. Silakan refresh halaman.'
            ]);
            exit;
        }
    }
    
    echo json_encode([
        'success' => true,
        'filename' => $new_filename,
        'message' => 'Wallpaper berhasil diupload'
    ]);
} else {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Gagal menyimpan file'
    ]);
}
?>
