<?php
/**
 * Process Item Form Submission
 * Handle create, update, delete operations
 */

session_start();
require_once '../includes/db.php';

// Check authentication
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$action = isset($_POST['action']) ? $_POST['action'] : (isset($_GET['action']) ? $_GET['action'] : null);

// Handle AJAX caption update
if ($action === 'update_caption') {
    header('Content-Type: application/json');
    $photo_id = (int)$_POST['photo_id'];
    $caption = isset($_POST['caption']) ? trim($_POST['caption']) : '';
    
    try {
        $stmt = $pdo->prepare("UPDATE item_product_images SET caption = ? WHERE id = ?");
        $stmt->execute([$caption, $photo_id]);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

// ========== CREATE ITEM ==========
if ($action === 'create') {
        $category_id = (int)$_POST['category_id'];
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $video = isset($_POST['video']) ? trim($_POST['video']) : null;
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        if (empty($title) || empty($description) || $category_id <= 0) {
            $_SESSION['error'] = 'Title, description, dan category wajib diisi';
            header('Location: items.php?action=create');
            exit;
        }
        
        // Validasi: jika aktif, wallpaper wajib
        if ($is_active && (!isset($_FILES['wallpaper_item']) || $_FILES['wallpaper_item']['size'] === 0)) {
            $_SESSION['error'] = 'Wallpaper wajib diupload untuk item aktif';
            header('Location: items.php?action=create');
            exit;
        }
        
        $wallpaper_item = null;
        
        // Handle wallpaper upload
        if (isset($_FILES['wallpaper_item']) && $_FILES['wallpaper_item']['size'] > 0) {
            $wallpaper = $_FILES['wallpaper_item'];
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $max_size = 5 * 1024 * 1024;
            
            if (!in_array($wallpaper['type'], $allowed_types)) {
                $_SESSION['error'] = 'Format wallpaper tidak valid';
                header('Location: items.php?action=create');
                exit;
            }
            
            if ($wallpaper['size'] > $max_size) {
                $_SESSION['error'] = 'Ukuran wallpaper terlalu besar (max 5MB)';
                header('Location: items.php?action=create');
                exit;
            }
            
            if ($wallpaper['error'] !== UPLOAD_ERR_OK) {
                $_SESSION['error'] = 'Error upload wallpaper';
                header('Location: items.php?action=create');
                exit;
            }
            
            // Save wallpaper
            $upload_dir = dirname(__DIR__) . '/assets/uploads/wallpapers/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_ext = strtolower(pathinfo($wallpaper['name'], PATHINFO_EXTENSION));
            $timestamp = time();
            $random_str = bin2hex(random_bytes(4));
            $wallpaper_item = "wallpaper_{$timestamp}_{$random_str}.{$file_ext}";
            $file_path = $upload_dir . $wallpaper_item;
            
            if (!move_uploaded_file($wallpaper['tmp_name'], $file_path)) {
                $_SESSION['error'] = 'Gagal menyimpan wallpaper';
                header('Location: items.php?action=create');
                exit;
            }
        }
        
        // Insert item
        $stmt = $pdo->prepare("
            INSERT INTO items (category_id, title, description, wallpaper_item, video, is_active)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$category_id, $title, $description, $wallpaper_item, $video, $is_active]);
        $item_id = $pdo->lastInsertId();
        
        // Redirect to edit page for uploading product photos
    header('Location: items.php?action=edit&id=' . $item_id . '&msg=created');
    exit;
}

// ========== UPDATE ITEM ==========
else if ($action === 'update' || ($_POST && isset($_POST['item_id']))) {
        $item_id = (int)$_POST['item_id'];
        $category_id = (int)$_POST['category_id'];
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $video = isset($_POST['video']) ? trim($_POST['video']) : null;
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        if (empty($title) || empty($description) || $category_id <= 0) {
            $_SESSION['error'] = 'Title, description, dan category wajib diisi';
            header('Location: items.php?action=edit&id=' . $item_id);
            exit;
        }
        
        // Get current item
        $stmt = $pdo->prepare("SELECT wallpaper_item FROM items WHERE id = ?");
        $stmt->execute([$item_id]);
        $current_item = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$current_item) {
            $_SESSION['error'] = 'Item tidak ditemukan';
            header('Location: items.php');
            exit;
        }
        
        // Validasi: jika aktif dan tidak punya wallpaper, harus upload baru
        $has_wallpaper = !empty($current_item['wallpaper_item']);
        $uploading_new_wallpaper = isset($_FILES['wallpaper_item']) && $_FILES['wallpaper_item']['size'] > 0;
        
        if ($is_active && !$has_wallpaper && !$uploading_new_wallpaper) {
            $_SESSION['error'] = 'Item aktif wajib memiliki wallpaper. Silakan upload wallpaper terlebih dahulu.';
            header('Location: items.php?action=edit&id=' . $item_id);
            exit;
        }
        
        $wallpaper_item = $current_item['wallpaper_item'];
        
        // Handle wallpaper update
        if (isset($_FILES['wallpaper_item']) && $_FILES['wallpaper_item']['size'] > 0) {
            $wallpaper = $_FILES['wallpaper_item'];
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $max_size = 5 * 1024 * 1024;
            
            if (!in_array($wallpaper['type'], $allowed_types)) {
                $_SESSION['error'] = 'Format wallpaper tidak valid';
                header('Location: items.php?action=edit&id=' . $item_id);
                exit;
            }
            
            if ($wallpaper['size'] > $max_size) {
                $_SESSION['error'] = 'Ukuran wallpaper terlalu besar';
                header('Location: items.php?action=edit&id=' . $item_id);
                exit;
            }
            
            if ($wallpaper['error'] !== UPLOAD_ERR_OK) {
                $_SESSION['error'] = 'Error upload wallpaper';
                header('Location: items.php?action=edit&id=' . $item_id);
                exit;
            }
            
            // Delete old wallpaper
            if ($wallpaper_item) {
                $old_path = dirname(__DIR__) . '/assets/uploads/wallpapers/' . $wallpaper_item;
                if (file_exists($old_path)) {
                    unlink($old_path);
                }
            }
            
            // Save new wallpaper
            $upload_dir = dirname(__DIR__) . '/assets/uploads/wallpapers/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_ext = strtolower(pathinfo($wallpaper['name'], PATHINFO_EXTENSION));
            $timestamp = time();
            $random_str = bin2hex(random_bytes(4));
            $wallpaper_item = "wallpaper_{$timestamp}_{$random_str}.{$file_ext}";
            $file_path = $upload_dir . $wallpaper_item;
            
            if (!move_uploaded_file($wallpaper['tmp_name'], $file_path)) {
                $_SESSION['error'] = 'Gagal menyimpan wallpaper';
                header('Location: items.php?action=edit&id=' . $item_id);
                exit;
            }
        }
        
        // Update item
        $stmt = $pdo->prepare("
            UPDATE items 
            SET category_id = ?, title = ?, description = ?, wallpaper_item = ?, video = ?, is_active = ?
            WHERE id = ?
        ");
        $stmt->execute([$category_id, $title, $description, $wallpaper_item, $video, $is_active, $item_id]);
        
        // Handle product images upload
        if (isset($_FILES['product_images']) && count($_FILES['product_images']['name']) > 0) {
            // Check current photo count
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM item_product_images WHERE item_id = ?");
            $stmt->execute([$item_id]);
            $current_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            $upload_dir = dirname(__DIR__) . '/assets/uploads/products/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $files = $_FILES['product_images'];
            $captions = isset($_POST['product_captions']) ? $_POST['product_captions'] : [];
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $max_size = 5 * 1024 * 1024;
            $max_files = 5;
            $max_per_item = 20;
            
            $uploaded_count = 0;
            $errors = [];
            
            for ($i = 0; $i < count($files['name']); $i++) {
                if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                
                if ($current_count + $uploaded_count >= $max_per_item) {
                    $errors[] = "Maksimal 20 foto per item. Sudah mencapai batas.";
                    break;
                }
                
                if ($uploaded_count >= $max_files) {
                    $errors[] = "Maksimal 5 file per upload. Sisa akan diabaikan.";
                    break;
                }
                
                if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                    $errors[] = "File {$files['name'][$i]}: error upload";
                    continue;
                }
                
                if (!in_array($files['type'][$i], $allowed_types)) {
                    $errors[] = "File {$files['name'][$i]}: format tidak valid";
                    continue;
                }
                
                if ($files['size'][$i] > $max_size) {
                    $errors[] = "File {$files['name'][$i]}: ukuran terlalu besar";
                    continue;
                }
                
                // Save file
                $file_ext = strtolower(pathinfo($files['name'][$i], PATHINFO_EXTENSION));
                $timestamp = time();
                $random_str = bin2hex(random_bytes(4));
                $filename = "item_{$item_id}_{$timestamp}_{$random_str}.{$file_ext}";
                $file_path = $upload_dir . $filename;
                
                if (!move_uploaded_file($files['tmp_name'][$i], $file_path)) {
                    $errors[] = "File {$files['name'][$i]}: gagal menyimpan";
                    continue;
                }
                
                // Get caption for this file
                $caption = isset($captions[$i]) ? trim($captions[$i]) : '';
                
                // Insert to database
                $stmt = $pdo->prepare("
                    INSERT INTO item_product_images (item_id, filename, caption, display_order)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$item_id, $filename, $caption, $current_count + $uploaded_count]);
                $uploaded_count++;
            }
            
            if ($uploaded_count > 0 || !empty($errors)) {
                $_SESSION['upload_message'] = "Berhasil upload $uploaded_count foto.";
                if (!empty($errors)) {
                    $_SESSION['upload_errors'] = $errors;
                }
            }
        }
        
    header('Location: items.php?action=edit&id=' . $item_id . '&msg=updated');
    exit;
}

// ========== DELETE PRODUCT PHOTO ==========
else if ($action === 'delete_photo') {
        $photo_id = (int)$_GET['photo_id'];
        $item_id = (int)$_GET['item_id'];
        
        // Get photo details
        $stmt = $pdo->prepare("SELECT filename FROM item_product_images WHERE id = ?");
        $stmt->execute([$photo_id]);
        $photo = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($photo) {
            // Delete file
            $file_path = dirname(__DIR__) . '/assets/uploads/products/' . $photo['filename'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            
            // Delete from database
            $stmt = $pdo->prepare("DELETE FROM item_product_images WHERE id = ?");
            $stmt->execute([$photo_id]);
        }
        
    header('Location: items.php?action=edit&id=' . $item_id . '&msg=updated');
    exit;
}
?>
