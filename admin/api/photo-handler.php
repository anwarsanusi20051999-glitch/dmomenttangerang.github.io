<?php
/**
 * photo-handler.php
 * API endpoint untuk manajemen foto item
 * Endpoints:
 * - POST /admin/api/photo-handler.php?action=upload_wallpaper
 * - POST /admin/api/photo-handler.php?action=upload_photos
 * - POST /admin/api/photo-handler.php?action=delete_photo
 * - POST /admin/api/photo-handler.php?action=delete_wallpaper
 * - GET  /admin/api/photo-handler.php?action=get_photos&item_id=X
 */

header('Content-Type: application/json');
session_start();

// Check session admin
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Include database connection
require_once '../../includes/db.php';
require_once '../includes/ItemPhotoManager.php';

// Initialize photo manager
$photo_manager = new ItemPhotoManager($pdo);

$action = $_GET['action'] ?? '';
$response = ['success' => false, 'message' => 'Action not found'];

try {
    switch ($action) {
        case 'upload_wallpaper':
            $item_id = $_POST['item_id'] ?? 0;
            
            if (!$item_id) {
                $response = ['success' => false, 'message' => 'Item ID tidak valid'];
                break;
            }
            
            if (!isset($_FILES['wallpaper'])) {
                $response = ['success' => false, 'message' => 'File wallpaper tidak ditemukan'];
                break;
            }
            
            $response = $photo_manager->uploadWallpaper($item_id, $_FILES['wallpaper']);
            break;

        case 'upload_photos':
            $item_id = $_POST['item_id'] ?? 0;
            
            if (!$item_id) {
                $response = ['success' => false, 'message' => 'Item ID tidak valid'];
                break;
            }
            
            if (!isset($_FILES['photos'])) {
                $response = ['success' => false, 'message' => 'File foto tidak ditemukan'];
                break;
            }
            
            $response = $photo_manager->uploadProductPhotos($item_id, $_FILES['photos']);
            break;

        case 'delete_photo':
            $photo_id = $_POST['photo_id'] ?? 0;
            $item_id = $_POST['item_id'] ?? 0;
            
            if (!$photo_id || !$item_id) {
                $response = ['success' => false, 'message' => 'Parameter tidak valid'];
                break;
            }
            
            $response = $photo_manager->deleteProductPhoto($photo_id, $item_id);
            break;

        case 'delete_wallpaper':
            $item_id = $_POST['item_id'] ?? 0;
            
            if (!$item_id) {
                $response = ['success' => false, 'message' => 'Item ID tidak valid'];
                break;
            }
            
            $response = $photo_manager->deleteWallpaper($item_id);
            break;

        case 'get_photos':
            $item_id = $_GET['item_id'] ?? 0;
            
            if (!$item_id) {
                $response = ['success' => false, 'message' => 'Item ID tidak valid'];
                break;
            }
            
            $wallpaper = $photo_manager->getItemWallpaper($item_id);
            $photos = $photo_manager->getProductPhotos($item_id);
            $count = $photo_manager->getProductPhotoCount($item_id);
            
            $response = [
                'success' => true,
                'wallpaper' => $wallpaper ? [
                    'filename' => $wallpaper,
                    'url' => 'assets/uploads/wallpapers/' . $wallpaper
                ] : null,
                'photos' => $photos,
                'total_photos' => $count,
                'remaining_slots' => 20 - $count
            ];
            break;

        case 'update_caption':
            $photo_id = $_POST['photo_id'] ?? 0;
            $item_id = $_POST['item_id'] ?? 0;
            $caption = $_POST['caption'] ?? '';
            
            if (!$photo_id || !$item_id) {
                $response = ['success' => false, 'message' => 'Parameter tidak valid'];
                break;
            }
            
            $response = $photo_manager->updatePhotoCaption($photo_id, $caption, $item_id);
            break;

        default:
            $response = ['success' => false, 'message' => 'Action tidak dikenali'];
    }
} catch (Exception $e) {
    $response = ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
}

echo json_encode($response);
?>
