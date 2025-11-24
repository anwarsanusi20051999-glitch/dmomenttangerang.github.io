<?php
/**
 * Item Management Functions (v2.0)
 * Memisahkan Wallpaper dan Foto Produk
 * 
 * Created: November 9, 2025
 * Purpose: Manage items with separate wallpaper and product photos
 */

// ==========================================
// WALLPAPER FUNCTIONS
// ==========================================

/**
 * Get wallpaper item
 * @param int $item_id
 * @return string|null Filename wallpaper
 */
function getWallpaperItem($item_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT wallpaper_item FROM items WHERE id = ?");
        $stmt->execute([$item_id]);
        $item = $stmt->fetch();
        return $item ? $item['wallpaper_item'] : null;
    } catch(PDOException $e) {
        return null;
    }
}

/**
 * Update wallpaper item
 * @param int $item_id
 * @param string $filename
 * @return bool
 */
function updateWallpaperItem($item_id, $filename) {
    global $pdo;
    try {
        // Simpan history wallpaper lama
        $old_wallpaper = getWallpaperItem($item_id);
        if ($old_wallpaper) {
            $stmt = $pdo->prepare("INSERT INTO wallpaper_items (item_id, filename, is_active) VALUES (?, ?, 0)");
            $stmt->execute([$item_id, $old_wallpaper]);
        }
        
        // Update dengan wallpaper baru
        $stmt = $pdo->prepare("UPDATE items SET wallpaper_item = ? WHERE id = ?");
        return $stmt->execute([$filename, $item_id]);
    } catch(PDOException $e) {
        error_log("Error updating wallpaper: " . $e->getMessage());
        return false;
    }
}

/**
 * Delete wallpaper item
 * @param int $item_id
 * @return bool
 */
function deleteWallpaperItem($item_id) {
    global $pdo;
    try {
        $wallpaper = getWallpaperItem($item_id);
        if ($wallpaper) {
            // Delete file
            $filepath = '../assets/uploads/wallpapers/' . $wallpaper;
            if (file_exists($filepath)) {
                unlink($filepath);
            }
            
            // Update database
            $stmt = $pdo->prepare("UPDATE items SET wallpaper_item = NULL WHERE id = ?");
            return $stmt->execute([$item_id]);
        }
        return true;
    } catch(PDOException $e) {
        error_log("Error deleting wallpaper: " . $e->getMessage());
        return false;
    }
}

// ==========================================
// PRODUCT PHOTO FUNCTIONS
// ==========================================

/**
 * Get all product photos for item
 * @param int $item_id
 * @return array Array of product photos
 */
function getProductPhotos($item_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT id, filename, display_order, caption 
            FROM item_product_images 
            WHERE item_id = ? 
            ORDER BY display_order ASC
        ");
        $stmt->execute([$item_id]);
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        error_log("Error getting product photos: " . $e->getMessage());
        return [];
    }
}

/**
 * Get product photo count
 * @param int $item_id
 * @return int
 */
function getProductPhotoCount($item_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM item_product_images WHERE item_id = ?");
        $stmt->execute([$item_id]);
        $result = $stmt->fetch();
        return (int)$result['count'];
    } catch(PDOException $e) {
        return 0;
    }
}

/**
 * Add product photo
 * @param int $item_id
 * @param string $filename
 * @param string|null $caption
 * @param int|null $display_order
 * @return int|bool Photo ID atau false
 */
function addProductPhoto($item_id, $filename, $caption = null, $display_order = null) {
    global $pdo;
    
    // Check photo limit (max 20)
    $count = getProductPhotoCount($item_id);
    if ($count >= 20) {
        return false;
    }
    
    try {
        // Auto-generate display order jika tidak ada
        if ($display_order === null) {
            $stmt = $pdo->prepare("SELECT MAX(display_order) as max_order FROM item_product_images WHERE item_id = ?");
            $stmt->execute([$item_id]);
            $result = $stmt->fetch();
            $display_order = ($result['max_order'] ?? -1) + 1;
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO item_product_images (item_id, filename, display_order, caption) 
            VALUES (?, ?, ?, ?)
        ");
        
        if ($stmt->execute([$item_id, $filename, $display_order, $caption])) {
            return $pdo->lastInsertId();
        }
        return false;
    } catch(PDOException $e) {
        error_log("Error adding product photo: " . $e->getMessage());
        return false;
    }
}

/**
 * Update product photo caption
 * @param int $photo_id
 * @param string $caption
 * @return bool
 */
function updateProductPhotoCaption($photo_id, $caption) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("UPDATE item_product_images SET caption = ? WHERE id = ?");
        return $stmt->execute([$caption, $photo_id]);
    } catch(PDOException $e) {
        error_log("Error updating caption: " . $e->getMessage());
        return false;
    }
}

/**
 * Delete product photo
 * @param int $photo_id
 * @return bool
 */
function deleteProductPhoto($photo_id) {
    global $pdo;
    try {
        // Get filename first
        $stmt = $pdo->prepare("SELECT item_id, filename FROM item_product_images WHERE id = ?");
        $stmt->execute([$photo_id]);
        $photo = $stmt->fetch();
        
        if (!$photo) {
            return false;
        }
        
        // Delete file
        $filepath = '../assets/uploads/products/' . $photo['filename'];
        if (file_exists($filepath)) {
            unlink($filepath);
        }
        
        // Delete from database
        $stmt = $pdo->prepare("DELETE FROM item_product_images WHERE id = ?");
        return $stmt->execute([$photo_id]);
    } catch(PDOException $e) {
        error_log("Error deleting product photo: " . $e->getMessage());
        return false;
    }
}

/**
 * Reorder product photos
 * @param array $order_data Format: [['id' => 1, 'order' => 0], ...]
 * @return bool
 */
function reorderProductPhotos($order_data) {
    global $pdo;
    try {
        foreach ($order_data as $data) {
            $stmt = $pdo->prepare("UPDATE item_product_images SET display_order = ? WHERE id = ?");
            $stmt->execute([$data['order'], $data['id']]);
        }
        return true;
    } catch(PDOException $e) {
        error_log("Error reordering photos: " . $e->getMessage());
        return false;
    }
}

// ==========================================
// ITEM FUNCTIONS (Modified)
// ==========================================

/**
 * Get item by ID (v2.0 - dengan wallpaper_item & product photos)
 * @param int $item_id
 * @return array|null
 */
function getItemByIdV2($item_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
        $stmt->execute([$item_id]);
        $item = $stmt->fetch();
        
        if ($item) {
            // Load product photos
            $item['product_photos'] = getProductPhotos($item_id);
            $item['photo_count'] = count($item['product_photos']);
        }
        
        return $item;
    } catch(PDOException $e) {
        error_log("Error getting item: " . $e->getMessage());
        return null;
    }
}

/**
 * Get items by category (v2.0)
 * @param int $category_id
 * @return array
 */
function getItemsByCategoryV2($category_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            SELECT id, category_id, title, description, wallpaper_item, status 
            FROM items 
            WHERE category_id = ? AND status = 'published'
            ORDER BY created_at DESC
        ");
        $stmt->execute([$category_id]);
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        error_log("Error getting items by category: " . $e->getMessage());
        return [];
    }
}

/**
 * Add new item (v2.0)
 * @param int $category_id
 * @param string $title
 * @param string $description
 * @param string|null $wallpaper_item
 * @return int|bool Item ID atau false
 */
function addItemV2($category_id, $title, $description, $wallpaper_item = null) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("
            INSERT INTO items (category_id, title, description, wallpaper_item, status) 
            VALUES (?, ?, ?, ?, 'published')
        ");
        
        if ($stmt->execute([$category_id, $title, $description, $wallpaper_item])) {
            return $pdo->lastInsertId();
        }
        return false;
    } catch(PDOException $e) {
        error_log("Error adding item: " . $e->getMessage());
        return false;
    }
}

/**
 * Update item (v2.0 - tidak menimpa wallpaper kecuali dipilih)
 * @param int $item_id
 * @param array $data ['title', 'description', 'wallpaper_item', 'status', ...]
 * @return bool
 */
function updateItemV2($item_id, $data) {
    global $pdo;
    try {
        // Build query dinamis
        $allowed_fields = ['category_id', 'title', 'description', 'wallpaper_item', 'status', 'video'];
        $updates = [];
        $values = [];
        
        foreach ($data as $key => $value) {
            if (in_array($key, $allowed_fields)) {
                $updates[] = "$key = ?";
                $values[] = $value;
            }
        }
        
        if (empty($updates)) {
            return false;
        }
        
        $values[] = $item_id;
        $query = "UPDATE items SET " . implode(", ", $updates) . " WHERE id = ?";
        
        $stmt = $pdo->prepare($query);
        return $stmt->execute($values);
    } catch(PDOException $e) {
        error_log("Error updating item: " . $e->getMessage());
        return false;
    }
}

/**
 * Delete item (delete juga wallpaper & semua product photos)
 * @param int $item_id
 * @return bool
 */
function deleteItemV2($item_id) {
    global $pdo;
    try {
        // Delete wallpaper file
        $wallpaper = getWallpaperItem($item_id);
        if ($wallpaper) {
            $filepath = '../assets/uploads/wallpapers/' . $wallpaper;
            if (file_exists($filepath)) {
                unlink($filepath);
            }
        }
        
        // Delete product photos files
        $photos = getProductPhotos($item_id);
        foreach ($photos as $photo) {
            $filepath = '../assets/uploads/products/' . $photo['filename'];
            if (file_exists($filepath)) {
                unlink($filepath);
            }
        }
        
        // Delete from database (CASCADE akan delete product images juga)
        $stmt = $pdo->prepare("DELETE FROM items WHERE id = ?");
        return $stmt->execute([$item_id]);
    } catch(PDOException $e) {
        error_log("Error deleting item: " . $e->getMessage());
        return false;
    }
}

// ==========================================
// VALIDATION FUNCTIONS
// ==========================================

/**
 * Validate wallpaper exists
 * @param int $item_id
 * @return bool
 */
function hasWallpaper($item_id) {
    $wallpaper = getWallpaperItem($item_id);
    return !empty($wallpaper);
}

/**
 * Validate product photos exist
 * @param int $item_id
 * @return bool
 */
function hasProductPhotos($item_id) {
    return getProductPhotoCount($item_id) > 0;
}

/**
 * Check if item is valid for publishing
 * @param int $item_id
 * @return array ['valid' => bool, 'message' => string]
 */
function validateItemForPublish($item_id) {
    $result = ['valid' => true, 'message' => ''];
    
    // Check wallpaper
    if (!hasWallpaper($item_id)) {
        $result['valid'] = false;
        $result['message'] = 'Item harus memiliki wallpaper (gambar utama).';
        return $result;
    }
    
    // Check product photos
    if (!hasProductPhotos($item_id)) {
        $result['valid'] = false;
        $result['message'] = 'Item harus memiliki minimal 1 foto produk.';
        return $result;
    }
    
    return $result;
}

/**
 * Get placeholder image
 * @return string
 */
function getPlaceholderImage() {
    return 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMzAwIiBoZWlnaHQ9IjMwMCIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMzAwIiBoZWlnaHQ9IjMwMCIgZmlsbD0iI2YwZjBmMCIvPjx0ZXh0IHg9IjUwJSIgeT0iNTAlIiBmb250LWZhbWlseT0iQXJpYWwiIGZvbnQtc2l6ZT0iMTgiIGZpbGw9IiM5OTkiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGR5PSIuM2VtIj5ObiBJbWFnZTwvdGV4dD48L3N2Zz4=';
}

// ==========================================
// HELPER FUNCTIONS
// ==========================================

/**
 * Get full URL untuk wallpaper
 * @param string|null $filename
 * @return string
 */
function getWallpaperUrl($filename) {
    if (empty($filename)) {
        return getPlaceholderImage();
    }
    return '../assets/uploads/wallpapers/' . htmlspecialchars($filename);
}

/**
 * Get full URL untuk product photo
 * @param int $item_id
 * @param string $filename
 * @return string
 */
function getProductPhotoUrl($item_id, $filename) {
    return '../assets/uploads/products/item' . $item_id . '/' . htmlspecialchars($filename);
}

/**
 * Sanitize filename untuk prevent traversal attacks
 * @param string $filename
 * @return string
 */
function sanitizeFilename($filename) {
    $filename = basename($filename);
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '', $filename);
    return $filename;
}

/**
 * Generate unique filename
 * @param string $original_filename
 * @return string
 */
function generateUniqueFilename($original_filename) {
    $ext = pathinfo($original_filename, PATHINFO_EXTENSION);
    $name = pathinfo($original_filename, PATHINFO_FILENAME);
    $name = preg_replace('/[^a-zA-Z0-9_-]/', '', $name);
    return time() . '_' . uniqid() . '.' . $ext;
}

?>
