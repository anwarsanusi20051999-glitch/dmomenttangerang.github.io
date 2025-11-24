<?php
/**
 * API untuk mengelola Wallpaper Item dan Product Photos
 * Endpoint: admin/api-wallpaper-photos.php
 * 
 * Actions:
 * - upload-wallpaper: Upload wallpaper item (1 per item)
 * - delete-wallpaper: Hapus wallpaper item
 * - upload-product-photo: Upload product photo (max 20 per item)
 * - delete-product-photo: Hapus product photo
 * - reorder-product-photos: Ubah urutan product photos
 * - update-product-photo-caption: Edit caption product photo
 */

session_start();
require_once '../includes/functions.php';

// Check admin
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    json_response(false, 'Unauthorized');
    exit;
}

function json_response($success, $message, $data = []) {
    header('Content-Type: application/json');
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit;
}

$action = $_GET['action'] ?? '';

// ============================================
// UPLOAD WALLPAPER ITEM
// ============================================
if ($action === 'upload-wallpaper') {
    $item_id = $_POST['item_id'] ?? 0;
    
    if (!$item_id || !isset($_FILES['wallpaper'])) {
        json_response(false, 'Missing parameters');
    }
    
    // Validasi item exists
    global $pdo;
    $stmt = $pdo->prepare("SELECT id FROM items WHERE id = ?");
    $stmt->execute([$item_id]);
    if (!$stmt->fetch()) {
        json_response(false, 'Item not found');
    }
    
    // Upload file
    $upload_result = uploadWallpaperItem($_FILES['wallpaper']);
    
    if (!$upload_result['success']) {
        json_response(false, $upload_result['message']);
    }
    
    // Simpan ke database
    if (updateWallpaperItem($item_id, $upload_result['path'])) {
        json_response(true, 'Wallpaper berhasil diupload', ['filename' => $upload_result['path']]);
    } else {
        json_response(false, 'Gagal menyimpan wallpaper ke database');
    }
}

// ============================================
// DELETE WALLPAPER ITEM
// ============================================
if ($action === 'delete-wallpaper') {
    $item_id = $_POST['item_id'] ?? 0;
    
    if (!$item_id) {
        json_response(false, 'Missing item ID');
    }
    
    if (deleteWallpaperItem($item_id)) {
        json_response(true, 'Wallpaper berhasil dihapus');
    } else {
        json_response(false, 'Gagal menghapus wallpaper');
    }
}

// ============================================
// UPLOAD PRODUCT PHOTO
// ============================================
if ($action === 'upload-product-photo') {
    $item_id = $_POST['item_id'] ?? 0;
    
    if (!$item_id || !isset($_FILES['photo'])) {
        json_response(false, 'Missing parameters');
    }
    
    // Validasi item exists
    $stmt = $pdo->prepare("SELECT id FROM items WHERE id = ?");
    $stmt->execute([$item_id]);
    if (!$stmt->fetch()) {
        json_response(false, 'Item not found');
    }
    
    // Cek jumlah photo
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM item_product_images WHERE item_id = ?");
    $stmt->execute([$item_id]);
    $result = $stmt->fetch();
    if ($result['count'] >= 20) {
        json_response(false, 'Maksimal 20 foto produk per item');
    }
    
    // Upload file
    $upload_result = uploadProductPhoto($_FILES['photo'], $item_id);
    
    if (!$upload_result['success']) {
        json_response(false, $upload_result['message']);
    }
    
    // Get highest display_order
    $stmt = $pdo->prepare("SELECT MAX(display_order) as max_order FROM item_product_images WHERE item_id = ?");
    $stmt->execute([$item_id]);
    $order_result = $stmt->fetch();
    $next_order = ($order_result['max_order'] ?? -1) + 1;
    
    // Simpan ke database
    if (addProductPhoto($item_id, $upload_result['path'], '', $next_order)) {
        json_response(true, 'Foto produk berhasil diupload', ['filename' => $upload_result['path']]);
    } else {
        json_response(false, 'Gagal menyimpan foto ke database');
    }
}

// ============================================
// DELETE PRODUCT PHOTO
// ============================================
if ($action === 'delete-product-photo') {
    $photo_id = $_POST['photo_id'] ?? 0;
    
    if (!$photo_id) {
        json_response(false, 'Missing photo ID');
    }
    
    if (deleteProductPhoto($photo_id)) {
        json_response(true, 'Foto produk berhasil dihapus');
    } else {
        json_response(false, 'Gagal menghapus foto');
    }
}

// ============================================
// REORDER PRODUCT PHOTOS
// ============================================
if ($action === 'reorder-product-photos') {
    $photo_orders = json_decode($_POST['orders'] ?? '[]', true);
    
    if (empty($photo_orders)) {
        json_response(false, 'Invalid order data');
    }
    
    // Convert to format: position => photo_id
    $orders = [];
    foreach ($photo_orders as $item) {
        $orders[$item['position']] = $item['photoId'];
    }
    
    if (reorderProductPhotos($orders)) {
        json_response(true, 'Urutan foto berhasil diperbarui');
    } else {
        json_response(false, 'Gagal mengupdate urutan');
    }
}

// ============================================
// UPDATE PRODUCT PHOTO CAPTION
// ============================================
if ($action === 'update-product-photo-caption') {
    $photo_id = $_POST['photo_id'] ?? 0;
    $caption = $_POST['caption'] ?? '';
    
    if (!$photo_id) {
        json_response(false, 'Missing photo ID');
    }
    
    if (updateProductPhotoCaption($photo_id, $caption)) {
        json_response(true, 'Caption berhasil diperbarui');
    } else {
        json_response(false, 'Gagal memperbarui caption');
    }
}

// Default
json_response(false, 'Unknown action');
?>
