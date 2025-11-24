<?php
/**
 * Delete Product Image
 * Removes image from database and filesystem
 */

session_start();
require_once '../includes/db.php';

header('Content-Type: application/json');

// Check authentication
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

if (!isset($_POST['image_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing image_id']);
    exit;
}

$image_id = (int)$_POST['image_id'];

try {
    // Get image details
    $stmt = $pdo->prepare("SELECT filename FROM item_product_images WHERE id = ?");
    $stmt->execute([$image_id]);
    $image = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$image) {
        http_response_code(404);
        echo json_encode(['success' => false, 'error' => 'Image not found']);
        exit;
    }
    
    // Delete from filesystem
    $file_path = dirname(__DIR__) . '/assets/uploads/products/' . $image['filename'];
    if (file_exists($file_path)) {
        unlink($file_path);
    }
    
    // Delete from database
    $stmt = $pdo->prepare("DELETE FROM item_product_images WHERE id = ?");
    $stmt->execute([$image_id]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Image deleted successfully'
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
