<?php
session_start();
require_once '../includes/functions.php';
require_once 'config.php';

requireLogin();

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$item_id = $_GET['item_id'] ?? $_POST['item_id'] ?? null;
$photo_id = $_GET['photo_id'] ?? $_POST['photo_id'] ?? null;

if (!$item_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Item ID diperlukan']);
    exit;
}

global $pdo;

// GET: Fetch all product photos
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'list') {
    try {
        $stmt = $pdo->prepare("
            SELECT id, filename, caption, display_order, uploaded_at 
            FROM item_product_images 
            WHERE item_id = ? 
            ORDER BY display_order ASC
        ");
        $stmt->execute([$item_id]);
        $photos = $stmt->fetchAll();
        
        echo json_encode([
            'success' => true,
            'photos' => $photos
        ]);
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
    exit;
}

// DELETE: Delete single product photo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'delete') {
    if (!$photo_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Photo ID diperlukan']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT filename FROM item_product_images WHERE id = ? AND item_id = ?");
        $stmt->execute([$photo_id, $item_id]);
        $photo = $stmt->fetch();
        
        if ($photo) {
            $filepath = '../assets/uploads/products/item' . intval($item_id) . '/' . $photo['filename'];
            if (file_exists($filepath)) {
                unlink($filepath);
            }
            
            $stmt = $pdo->prepare("DELETE FROM item_product_images WHERE id = ?");
            $stmt->execute([$photo_id]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Foto produk berhasil dihapus'
            ]);
        } else {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Foto tidak ditemukan']);
        }
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
    exit;
}

// POST: Reorder photos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'reorder') {
    $order = $_POST['order'] ?? [];
    
    if (empty($order)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Order data diperlukan']);
        exit;
    }
    
    try {
        foreach ($order as $position => $id) {
            $stmt = $pdo->prepare("UPDATE item_product_images SET display_order = ? WHERE id = ? AND item_id = ?");
            $stmt->execute([$position, $id, $item_id]);
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Urutan foto berhasil diperbarui'
        ]);
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
    exit;
}

// POST: Update caption
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'update-caption') {
    if (!$photo_id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Photo ID diperlukan']);
        exit;
    }
    
    $caption = $_POST['caption'] ?? '';
    
    try {
        $stmt = $pdo->prepare("UPDATE item_product_images SET caption = ? WHERE id = ? AND item_id = ?");
        $stmt->execute([$caption, $photo_id, $item_id]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Caption berhasil diperbarui'
        ]);
    } catch(PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed']);
?>
