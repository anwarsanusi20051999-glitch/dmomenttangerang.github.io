<?php
session_start();
require_once 'functions.php';

// Check if admin
$is_admin = isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);

// Get action from query
$action = $_GET['action'] ?? '';

// JSON response helper
function json_response($success, $message, $data = []) {
    header('Content-Type: application/json');
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit;
}

// ============================================
// ACTION: ADD IMAGE
// ============================================
if ($action === 'add-image') {
    if (!$is_admin) {
        json_response(false, 'Unauthorized');
    }
    
    $item_id = $_POST['item_id'] ?? 0;
    
    if (!$item_id || !isset($_FILES['image'])) {
        json_response(false, 'Missing parameters');
    }
    
    // Validate item exists
    global $pdo;
    $stmt = $pdo->prepare("SELECT id FROM items WHERE id = ?");
    $stmt->execute([$item_id]);
    if (!$stmt->fetch()) {
        json_response(false, 'Item not found');
    }
    
    // Upload file
    $upload_result = uploadFile($_FILES['image'], 'assets/uploads/', ['jpg', 'jpeg', 'png', 'webp', 'gif']);
    
    if (!$upload_result['success']) {
        json_response(false, $upload_result['message']);
    }
    
    // Add to database
    if (addItemImage($item_id, $upload_result['filename'])) {
        json_response(true, 'Image uploaded successfully', ['filename' => $upload_result['filename']]);
    } else {
        json_response(false, 'Failed to save image to database');
    }
}

// ============================================
// ACTION: DELETE IMAGE
// ============================================
if ($action === 'delete-image') {
    if (!$is_admin) {
        json_response(false, 'Unauthorized');
    }
    
    $image_id = $_POST['image_id'] ?? 0;
    
    if (!$image_id) {
        json_response(false, 'Missing image ID');
    }
    
    if (deleteItemImage($image_id)) {
        json_response(true, 'Image deleted successfully');
    } else {
        json_response(false, 'Failed to delete image');
    }
}

// ============================================
// ACTION: REORDER IMAGES
// ============================================
if ($action === 'reorder-images') {
    if (!$is_admin) {
        json_response(false, 'Unauthorized');
    }
    
    $image_order = json_decode($_POST['image_order'] ?? '[]', true);
    
    if (empty($image_order)) {
        json_response(false, 'Invalid image order data');
    }
    
    // Create array: position => image_id
    $orders = [];
    foreach ($image_order as $item) {
        $orders[$item['position']] = $item['imageId'];
    }
    
    if (reorderImages($orders)) {
        json_response(true, 'Images reordered successfully');
    } else {
        json_response(false, 'Failed to reorder images');
    }
}

// ============================================
// ACTION: UPDATE IMAGE CAPTION
// ============================================
if ($action === 'update-image-caption') {
    if (!$is_admin) {
        json_response(false, 'Unauthorized');
    }
    
    $image_id = $_POST['image_id'] ?? 0;
    $caption = $_POST['caption'] ?? '';
    
    if (!$image_id) {
        json_response(false, 'Missing image ID');
    }
    
    if (updateImageCaption($image_id, $caption)) {
        json_response(true, 'Caption updated successfully');
    } else {
        json_response(false, 'Failed to update caption');
    }
}

// ============================================
// ACTION: UPDATE COLLECTION
// ============================================
if ($action === 'update-collection') {
    if (!$is_admin) {
        json_response(false, 'Unauthorized');
    }
    
    $item_id = $_POST['item_id'] ?? 0;
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    
    if (!$item_id || !$title || !$description) {
        json_response(false, 'Missing required fields');
    }
    
    global $pdo;
    try {
        $stmt = $pdo->prepare("UPDATE items SET title = ?, description = ? WHERE id = ?");
        $stmt->execute([$title, $description, $item_id]);
        json_response(true, 'Collection updated successfully');
    } catch (PDOException $e) {
        json_response(false, 'Database error: ' . $e->getMessage());
    }
}

// ============================================
// ACTION: GET COLLECTION IMAGES
// ============================================
if ($action === 'get-collection-images') {
    $item_id = $_GET['item_id'] ?? 0;
    
    if (!$item_id) {
        json_response(false, 'Missing item ID');
    }
    
    $images = getItemImages($item_id);
    json_response(true, 'Images retrieved', ['images' => $images]);
}

// Default response
json_response(false, 'Unknown action');
?>
