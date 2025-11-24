<?php
/**
 * PhotoHelper.php
 * Helper functions untuk menampilkan wallpaper dan foto produk di public pages
 */

class PhotoHelper {
    private $wallpaper_dir = 'assets/uploads/wallpapers/';
    private $product_dir = 'assets/uploads/items/';
    private $default_image = 'assets/images/no-image.jpg';
    
    /**
     * Get wallpaper URL dengan fallback ke image default
     */
    public static function getWallpaperUrl($wallpaper_filename) {
        if (!$wallpaper_filename) {
            return 'assets/images/no-image.jpg';
        }
        
        $path = 'assets/uploads/wallpapers/' . htmlspecialchars($wallpaper_filename);
        
        if (file_exists($path)) {
            return $path;
        }
        
        return 'assets/images/no-image.jpg';
    }
    
    /**
     * Get product photo URL
     */
    public static function getProductPhotoUrl($filename) {
        return 'assets/uploads/items/' . htmlspecialchars($filename);
    }
    
    /**
     * Validate wallpaper exists
     */
    public static function wallpaperExists($wallpaper_filename) {
        if (!$wallpaper_filename) {
            return false;
        }
        
        $path = 'assets/uploads/wallpapers/' . htmlspecialchars($wallpaper_filename);
        return file_exists($path);
    }
    
    /**
     * Get wallpaper HTML tag with lazy loading
     */
    public static function getWallpaperImg($wallpaper_filename, $alt_text = '', $class = '') {
        $url = self::getWallpaperUrl($wallpaper_filename);
        $alt = htmlspecialchars($alt_text ?: 'Image');
        
        return "<img 
            src='{$url}' 
            alt='{$alt}' 
            class='wallpaper-img {$class}' 
            loading='lazy'
        >";
    }
    
    /**
     * Get product photo HTML with clickable modal
     */
    public static function getProductPhotoImg($filename, $alt_text = '', $data_id = '') {
        $url = self::getProductPhotoUrl($filename);
        $alt = htmlspecialchars($alt_text ?: 'Product Photo');
        $data_attr = $data_id ? "data-photo-id='{$data_id}'" : '';
        
        return "<img 
            src='{$url}' 
            alt='{$alt}' 
            class='product-photo' 
            {$data_attr}
            loading='lazy'
            onclick='openPhotoModal(this)'
        >";
    }
    
    /**
     * Display validation message for admin
     */
    public static function getValidationMessage($message, $type = 'info') {
        $class = match ($type) {
            'error' => 'alert alert-danger',
            'warning' => 'alert alert-warning',
            'success' => 'alert alert-success',
            default => 'alert alert-info'
        };
        
        return "<div class='{$class}' role='alert'>{$message}</div>";
    }
}

/**
 * Quick function untuk digunakan di template
 */
function wallpaper($filename, $alt = '', $class = '') {
    return PhotoHelper::getWallpaperImg($filename, $alt, $class);
}

function product_photo($filename, $alt = '', $id = '') {
    return PhotoHelper::getProductPhotoImg($filename, $alt, $id);
}
?>
