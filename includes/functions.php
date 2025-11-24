<?php
require_once 'db.php';

// Helper functions
function sanitize($data) {
    global $pdo;
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function slugify($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return empty($text) ? 'n-a' : $text;
}

function uploadFile($file, $target_dir, $allowed_types = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg', 'mp4']) {
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['success' => false, 'message' => 'Invalid file upload'];
    }

    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    if (!in_array($file_extension, $allowed_types)) {
        return ['success' => false, 'message' => 'File type not allowed'];
    }

    if ($file['size'] > 50 * 1024 * 1024) { // 50MB max
        return ['success' => false, 'message' => 'File too large'];
    }

    $new_filename = uniqid() . '.' . $file_extension;
    $target_file = $target_dir . $new_filename;

    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }

    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        return ['success' => true, 'filename' => $new_filename, 'path' => $target_file];
    } else {
        return ['success' => false, 'message' => 'Failed to upload file'];
    }
}

function getSetting($name) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT value FROM settings WHERE name = ?");
        $stmt->execute([$name]);
        $result = $stmt->fetch();
        return $result ? $result['value'] : null;
    } catch(PDOException $e) {
        return null;
    }
}

function updateSetting($name, $value) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = ?");
        $stmt->execute([$name, $value, $value]);
        return true;
    } catch(PDOException $e) {
        return false;
    }
}

function isLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

function getCategories() {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM categories ORDER BY title");
        $stmt->execute();
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        return [];
    }
}

function getItemsByCategory($category_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM items WHERE category_id = ? ORDER BY created_at DESC");
        $stmt->execute([$category_id]);
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        return [];
    }
}

function getSocialMedia() {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM social_media WHERE active = 1 ORDER BY id");
        $stmt->execute();
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        return [];
    }
}

function displayAlert($type, $message) {
    return "<div class='alert alert-$type'>$message</div>";
}

function formatPhoneNumber($number) {
    $cleaned = preg_replace('/\D/', '', $number);
    if (strpos($cleaned, '62') === 0) {
        return $cleaned;
    } elseif (strpos($cleaned, '0') === 0) {
        return '62' . substr($cleaned, 1);
    }
    return $cleaned;
}

// ========== IMAGE MANAGEMENT FUNCTIONS ==========

function getItemImages($item_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM item_images WHERE item_id = ? ORDER BY image_order ASC");
        $stmt->execute([$item_id]);
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        return [];
    }
}

function getItemById($item_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
        $stmt->execute([$item_id]);
        return $stmt->fetch();
    } catch(PDOException $e) {
        return null;
    }
}

function getCategoryById($category_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
        $stmt->execute([$category_id]);
        return $stmt->fetch();
    } catch(PDOException $e) {
        return null;
    }
}

function addItemImage($item_id, $filename, $caption = '', $order = 0) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO item_images (item_id, filename, caption, image_order) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$item_id, $filename, $caption, $order]);
    } catch(PDOException $e) {
        return false;
    }
}

function deleteItemImage($image_id) {
    global $pdo;
    try {
        // Get filename first
        $stmt = $pdo->prepare("SELECT filename FROM item_images WHERE id = ?");
        $stmt->execute([$image_id]);
        $image = $stmt->fetch();
        
        if ($image && file_exists('assets/uploads/' . $image['filename'])) {
            unlink('assets/uploads/' . $image['filename']);
        }
        
        // Delete from database
        $stmt = $pdo->prepare("DELETE FROM item_images WHERE id = ?");
        return $stmt->execute([$image_id]);
    } catch(PDOException $e) {
        return false;
    }
}

function updateImageCaption($image_id, $caption) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("UPDATE item_images SET caption = ? WHERE id = ?");
        return $stmt->execute([$caption, $image_id]);
    } catch(PDOException $e) {
        return false;
    }
}

function reorderImages($image_orders) {
    global $pdo;
    try {
        foreach ($image_orders as $position => $image_id) {
            $stmt = $pdo->prepare("UPDATE item_images SET image_order = ? WHERE id = ?");
            $stmt->execute([$position, $image_id]);
        }
        return true;
    } catch(PDOException $e) {
        return false;
    }
}

// ========== NEW: WALLPAPER & PRODUCT PHOTOS SEPARATION ==========

/**
 * Upload wallpaper item (hanya 1 per item)
 */
function uploadWallpaperItem($file, $item_id = null) {
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['success' => false, 'message' => 'File upload invalid'];
    }
    
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($file_extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
        return ['success' => false, 'message' => 'Tipe file tidak diizinkan. Gunakan JPG, PNG, WebP, atau GIF'];
    }
    
    if ($file['size'] > 50 * 1024 * 1024) { // 50MB max
        return ['success' => false, 'message' => 'File terlalu besar (max 50MB)'];
    }
    
    // Use absolute path for wallpapers
    $target_dir = dirname(__DIR__) . '/assets/uploads/wallpapers/';
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }
    
    $new_filename = uniqid() . '_wallpaper.' . $file_extension;
    $target_file = $target_dir . $new_filename;
    
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        return ['success' => true, 'filename' => $new_filename, 'path' => 'wallpapers/' . $new_filename];
    } else {
        return ['success' => false, 'message' => 'Gagal menyimpan file'];
    }
}

/**
 * Upload product photo (bisa multiple, max 20 per item)
 */
function uploadProductPhoto($file, $item_id) {
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['success' => false, 'message' => 'File upload invalid'];
    }
    
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($file_extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
        return ['success' => false, 'message' => 'Tipe file tidak diizinkan'];
    }
    
    if ($file['size'] > 50 * 1024 * 1024) {
        return ['success' => false, 'message' => 'File terlalu besar'];
    }
    
    $target_dir = 'assets/uploads/products/item' . intval($item_id) . '/';
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }
    
    $new_filename = uniqid() . '_photo.' . $file_extension;
    $target_file = $target_dir . $new_filename;
    
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        return ['success' => true, 'filename' => $new_filename, 'path' => 'products/item' . intval($item_id) . '/' . $new_filename];
    } else {
        return ['success' => false, 'message' => 'Gagal menyimpan file'];
    }
}

/**
 * Get wallpaper item
 */
function getWallpaperItem($item_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT wallpaper_item FROM items WHERE id = ?");
        $stmt->execute([$item_id]);
        $result = $stmt->fetch();
        return $result ? $result['wallpaper_item'] : null;
    } catch(PDOException $e) {
        return null;
    }
}

/**
 * Update wallpaper item
 */
function updateWallpaperItem($item_id, $wallpaper_filename) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("UPDATE items SET wallpaper_item = ? WHERE id = ?");
        return $stmt->execute([$wallpaper_filename, $item_id]);
    } catch(PDOException $e) {
        return false;
    }
}

/**
 * Delete wallpaper item (hapus file + record)
 */
function deleteWallpaperItem($item_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT wallpaper_item FROM items WHERE id = ?");
        $stmt->execute([$item_id]);
        $item = $stmt->fetch();
        
        if ($item && $item['wallpaper_item']) {
            $filepath = 'assets/uploads/' . $item['wallpaper_item'];
            if (file_exists($filepath)) {
                unlink($filepath);
            }
        }
        
        $stmt = $pdo->prepare("UPDATE items SET wallpaper_item = NULL WHERE id = ?");
        return $stmt->execute([$item_id]);
    } catch(PDOException $e) {
        return false;
    }
}

/**
 * Get all product photos untuk item
 */
function getProductPhotos($item_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM item_product_images 
            WHERE item_id = ? 
            ORDER BY display_order ASC
        ");
        $stmt->execute([$item_id]);
        return $stmt->fetchAll() ?: [];
    } catch(PDOException $e) {
        return [];
    }
}

/**
 * Add product photo ke database
 */
function addProductPhoto($item_id, $filename, $caption = '', $display_order = 0) {
    global $pdo;
    try {
        // Validasi max 20 photos
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM item_product_images WHERE item_id = ?");
        $stmt->execute([$item_id]);
        $result = $stmt->fetch();
        if ($result['count'] >= 20) {
            return false;
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO item_product_images (item_id, filename, caption, display_order) 
            VALUES (?, ?, ?, ?)
        ");
        return $stmt->execute([$item_id, $filename, $caption, $display_order]);
    } catch(PDOException $e) {
        return false;
    }
}

/**
 * Delete product photo
 */
function deleteProductPhoto($photo_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM item_product_images WHERE id = ?");
        $stmt->execute([$photo_id]);
        $photo = $stmt->fetch();
        
        if ($photo) {
            // Hapus file
            $filepath = 'assets/uploads/' . $photo['filename'];
            if (file_exists($filepath)) {
                unlink($filepath);
            }
            
            // Hapus record
            $stmt = $pdo->prepare("DELETE FROM item_product_images WHERE id = ?");
            return $stmt->execute([$photo_id]);
        }
        return false;
    } catch(PDOException $e) {
        return false;
    }
}

/**
 * Delete all product photos untuk item (saat item dihapus)
 */
function deleteAllProductPhotos($item_id) {
    global $pdo;
    try {
        $photos = getProductPhotos($item_id);
        foreach ($photos as $photo) {
            $filepath = 'assets/uploads/' . $photo['filename'];
            if (file_exists($filepath)) {
                unlink($filepath);
            }
        }
        
        $stmt = $pdo->prepare("DELETE FROM item_product_images WHERE item_id = ?");
        return $stmt->execute([$item_id]);
    } catch(PDOException $e) {
        return false;
    }
}

/**
 * Update product photo caption
 */
function updateProductPhotoCaption($photo_id, $caption) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("UPDATE item_product_images SET caption = ? WHERE id = ?");
        return $stmt->execute([$caption, $photo_id]);
    } catch(PDOException $e) {
        return false;
    }
}

/**
 * Reorder product photos
 */
function reorderProductPhotos($photo_orders) {
    global $pdo;
    try {
        foreach ($photo_orders as $position => $photo_id) {
            $stmt = $pdo->prepare("UPDATE item_product_images SET display_order = ? WHERE id = ?");
            $stmt->execute([$position, $photo_id]);
        }
        return true;
    } catch(PDOException $e) {
        return false;
    }
}
?>
