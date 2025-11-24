<?php
/**
 * ItemPhotoManager.php - PDO Version
 * Mengelola pemisahan Wallpaper dan FotoProduk item
 */

class ItemPhotoManager {
    private $pdo;
    private $wallpaper_dir = '../assets/uploads/wallpapers/';
    private $product_dir = '../assets/uploads/products/';
    private $max_product_photos = 20;
    private $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Upload WallpaperItem
     */
    public function uploadWallpaper($item_id, $file_upload) {
        try {
            if (!isset($file_upload['tmp_name']) || empty($file_upload['tmp_name'])) {
                return ['success' => false, 'message' => 'File tidak ditemukan'];
            }
            
            $file_ext = strtolower(pathinfo($file_upload['name'], PATHINFO_EXTENSION));
            if (!in_array($file_ext, $this->allowed_extensions)) {
                return ['success' => false, 'message' => 'Format file tidak didukung'];
            }
            
            if ($file_upload['size'] > 5 * 1024 * 1024) {
                return ['success' => false, 'message' => 'Ukuran file terlalu besar (max 5MB)'];
            }
            
            if (!is_dir($this->wallpaper_dir)) {
                mkdir($this->wallpaper_dir, 0755, true);
            }
            
            $filename = $this->generateFilename('wallpaper', $item_id, $file_ext);
            $filepath = $this->wallpaper_dir . $filename;
            
            if (!move_uploaded_file($file_upload['tmp_name'], $filepath)) {
                return ['success' => false, 'message' => 'Gagal mengupload file'];
            }
            
            $old_wallpaper = $this->getItemWallpaper($item_id);
            
            $stmt = $this->pdo->prepare("UPDATE items SET wallpaper_item = ? WHERE id = ?");
            if (!$stmt->execute([$filename, $item_id])) {
                unlink($filepath);
                return ['success' => false, 'message' => 'Gagal menyimpan ke database'];
            }
            
            $this->recordWallpaperHistory($item_id, $old_wallpaper, $filename);
            
            if ($old_wallpaper && file_exists($this->wallpaper_dir . $old_wallpaper)) {
                unlink($this->wallpaper_dir . $old_wallpaper);
            }
            
            return [
                'success' => true,
                'message' => 'Wallpaper berhasil diupload',
                'filename' => $filename,
                'url' => $this->wallpaper_dir . $filename
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Upload multiple product photos
     */
    public function uploadProductPhotos($item_id, $files_upload) {
        try {
            if (!is_array($files_upload) || empty($files_upload['name'][0])) {
                return ['success' => false, 'message' => 'Tidak ada file yang dipilih'];
            }
            
            $existing_count = $this->getProductPhotoCount($item_id);
            
            if ($existing_count >= $this->max_product_photos) {
                return ['success' => false, 'message' => "Maksimal {$this->max_product_photos} foto"];
            }
            
            if (!is_dir($this->product_dir)) {
                mkdir($this->product_dir, 0755, true);
            }
            
            $uploaded_photos = [];
            
            for ($i = 0; $i < count($files_upload['name']); $i++) {
                if (empty($files_upload['tmp_name'][$i]) || $files_upload['error'][$i] !== UPLOAD_ERR_OK) {
                    continue;
                }
                
                $file_ext = strtolower(pathinfo($files_upload['name'][$i], PATHINFO_EXTENSION));
                if (!in_array($file_ext, $this->allowed_extensions)) {
                    return ['success' => false, 'message' => "Format tidak didukung"];
                }
                
                if ($files_upload['size'][$i] > 5 * 1024 * 1024) {
                    return ['success' => false, 'message' => "File terlalu besar"];
                }
                
                $filename = $this->generateFilename('product', $item_id, $file_ext);
                $filepath = $this->product_dir . $filename;
                
                if (!move_uploaded_file($files_upload['tmp_name'][$i], $filepath)) {
                    return ['success' => false, 'message' => "Gagal upload"];
                }
                
                $display_order = $existing_count + count($uploaded_photos);
                $stmt = $this->pdo->prepare("INSERT INTO item_product_images (item_id, filename, display_order) VALUES (?, ?, ?)");
                
                if (!$stmt->execute([$item_id, $filename, $display_order])) {
                    unlink($filepath);
                    return ['success' => false, 'message' => 'Gagal simpan ke database'];
                }
                
                $uploaded_photos[] = [
                    'id' => $this->pdo->lastInsertId(),
                    'filename' => $filename,
                    'url' => $this->product_dir . $filename
                ];
            }
            
            return [
                'success' => true,
                'message' => count($uploaded_photos) . ' foto berhasil diupload',
                'photos' => $uploaded_photos
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Hapus satu product photo
     */
    public function deleteProductPhoto($photo_id, $item_id) {
        try {
            $stmt = $this->pdo->prepare("SELECT filename FROM item_product_images WHERE id = ? AND item_id = ?");
            $stmt->execute([$photo_id, $item_id]);
            $photo = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$photo) {
                return ['success' => false, 'message' => 'Foto tidak ditemukan'];
            }
            
            $stmt = $this->pdo->prepare("DELETE FROM item_product_images WHERE id = ?");
            if (!$stmt->execute([$photo_id])) {
                return ['success' => false, 'message' => 'Gagal hapus'];
            }
            
            $this->reorderDisplayOrder($item_id);
            
            $filepath = $this->product_dir . $photo['filename'];
            if (file_exists($filepath)) {
                unlink($filepath);
            }
            
            return ['success' => true, 'message' => 'Foto berhasil dihapus'];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Hapus wallpaper item
     */
    public function deleteWallpaper($item_id) {
        try {
            $old_wallpaper = $this->getItemWallpaper($item_id);
            
            if (!$old_wallpaper) {
                return ['success' => false, 'message' => 'Tidak ada wallpaper'];
            }
            
            $stmt = $this->pdo->prepare("UPDATE items SET wallpaper_item = NULL WHERE id = ?");
            if (!$stmt->execute([$item_id])) {
                return ['success' => false, 'message' => 'Gagal hapus'];
            }
            
            $this->recordWallpaperHistory($item_id, $old_wallpaper, NULL);
            
            $filepath = $this->wallpaper_dir . $old_wallpaper;
            if (file_exists($filepath)) {
                unlink($filepath);
            }
            
            return ['success' => true, 'message' => 'Wallpaper berhasil dihapus'];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Ambil wallpaper item
     */
    public function getItemWallpaper($item_id) {
        try {
            $stmt = $this->pdo->prepare("SELECT wallpaper_item FROM items WHERE id = ?");
            $stmt->execute([$item_id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ? $row['wallpaper_item'] : null;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Ambil semua product photos
     */
    public function getProductPhotos($item_id) {
        try {
            $stmt = $this->pdo->prepare("SELECT id, filename, caption, display_order FROM item_product_images WHERE item_id = ? ORDER BY display_order ASC");
            $stmt->execute([$item_id]);
            $photos = [];
            
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $photos[] = [
                    'id' => $row['id'],
                    'filename' => $row['filename'],
                    'url' => $this->product_dir . $row['filename'],
                    'caption' => $row['caption'],
                    'display_order' => $row['display_order']
                ];
            }
            
            return $photos;
        } catch (Exception $e) {
            return [];
        }
    }

    /**
     * Hitung jumlah product photos
     */
    public function getProductPhotoCount($item_id) {
        try {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) as count FROM item_product_images WHERE item_id = ?");
            $stmt->execute([$item_id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row['count'] ?? 0;
        } catch (Exception $e) {
            return 0;
        }
    }

    /**
     * Update caption
     */
    public function updatePhotoCaption($photo_id, $caption, $item_id) {
        try {
            $stmt = $this->pdo->prepare("UPDATE item_product_images SET caption = ? WHERE id = ? AND item_id = ?");
            if ($stmt->execute([$caption, $photo_id, $item_id])) {
                return ['success' => true, 'message' => 'Caption diupdate'];
            }
            return ['success' => false, 'message' => 'Gagal update'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error'];
        }
    }

    /**
     * Reorder display_order
     */
    private function reorderDisplayOrder($item_id) {
        try {
            $stmt = $this->pdo->prepare("SELECT id FROM item_product_images WHERE item_id = ? ORDER BY display_order ASC");
            $stmt->execute([$item_id]);
            
            $order = 0;
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $update = $this->pdo->prepare("UPDATE item_product_images SET display_order = ? WHERE id = ?");
                $update->execute([$order, $row['id']]);
                $order++;
            }
        } catch (Exception $e) {
            // Silent fail
        }
    }

    /**
     * Generate unique filename
     */
    private function generateFilename($type, $item_id, $extension) {
        $timestamp = time();
        $random = substr(md5(uniqid()), 0, 8);
        $filename = "{$type}_{$item_id}_{$timestamp}_{$random}.{$extension}";
        
        $dir = ($type === 'wallpaper') ? $this->wallpaper_dir : $this->product_dir;
        
        while (file_exists($dir . $filename)) {
            $random = substr(md5(uniqid()), 0, 8);
            $filename = "{$type}_{$item_id}_{$timestamp}_{$random}.{$extension}";
        }
        
        return $filename;
    }

    /**
     * Record wallpaper history
     */
    private function recordWallpaperHistory($item_id, $old_wallpaper, $new_wallpaper) {
        try {
            $stmt = $this->pdo->prepare("INSERT INTO item_wallpaper_history (item_id, old_wallpaper, new_wallpaper) VALUES (?, ?, ?)");
            $stmt->execute([$item_id, $old_wallpaper, $new_wallpaper]);
        } catch (Exception $e) {
            // Silent fail - history optional
        }
    }

    /**
     * Delete all item photos
     */
    public function deleteAllItemPhotos($item_id) {
        try {
            $wallpaper = $this->getItemWallpaper($item_id);
            if ($wallpaper && file_exists($this->wallpaper_dir . $wallpaper)) {
                unlink($this->wallpaper_dir . $wallpaper);
            }
            
            $photos = $this->getProductPhotos($item_id);
            foreach ($photos as $photo) {
                $filepath = $this->product_dir . $photo['filename'];
                if (file_exists($filepath)) {
                    unlink($filepath);
                }
            }
            
            $stmt = $this->pdo->prepare("DELETE FROM item_product_images WHERE item_id = ?");
            $stmt->execute([$item_id]);
            
            return ['success' => true, 'message' => 'Semua foto dihapus'];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error'];
        }
    }
}
?>
