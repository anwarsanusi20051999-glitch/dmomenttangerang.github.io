<?php
/**
 * Get Product Images for Item
 * Returns all product images for an item
 */

require_once '../includes/db.php';

header('Content-Type: application/json');

if (!isset($_GET['item_id'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing item_id']);
    exit;
}

$item_id = (int)$_GET['item_id'];

try {
    $stmt = $pdo->prepare("
        SELECT id, item_id, filename, caption, display_order, created_at
        FROM item_product_images
        WHERE item_id = ?
        ORDER BY display_order ASC, created_at ASC
    ");
    $stmt->execute([$item_id]);
    $images = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $images,
        'count' => count($images)
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
