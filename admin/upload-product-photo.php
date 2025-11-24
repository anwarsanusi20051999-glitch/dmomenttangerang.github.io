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

if (!$item_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Item ID diperlukan']);
    exit;
}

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

// Check max 20 product photos
global $pdo;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM item_product_images WHERE item_id = ?");
    $stmt->execute([$item_id]);
    $result = $stmt->fetch();
    if ($result['count'] >= 20) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => '⚠️ Maksimal 20 foto produk per item']);
        exit;
    }
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

// Create upload directory
$target_dir = '../assets/uploads/products/item' . intval($item_id) . '/';
if (!is_dir($target_dir)) {
    mkdir($target_dir, 0755, true);
}

// Generate unique filename
$new_filename = uniqid() . '_photo_' . time() . '.' . $file_extension;
$target_file = $target_dir . $new_filename;

if (move_uploaded_file($file['tmp_name'], $target_file)) {
    // Add to database
    try {
        $stmt = $pdo->prepare("
            INSERT INTO item_product_images (item_id, filename, display_order) 
            VALUES (?, ?, (SELECT COALESCE(MAX(display_order), -1) + 1 FROM item_product_images WHERE item_id = ?))
        ");
        $stmt->execute([$item_id, $new_filename, $item_id]);
        $photo_id = $pdo->lastInsertId();
        
        echo json_encode([
            'success' => true,
            'id' => $photo_id,
            'filename' => $new_filename,
            'message' => 'Foto produk berhasil diupload'
        ]);
    } catch(PDOException $e) {
        // File uploaded but DB insert failed
        unlink($target_file); // Delete file
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal menyimpan file']);
}
?>
