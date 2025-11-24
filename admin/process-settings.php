<?php
/**
 * Process Settings Form Submission
 */

session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$tab = isset($_POST['tab']) ? $_POST['tab'] : 'site';

try {
    // ========== SITE TAB ==========
    if ($tab === 'site') {
    // Handle video upload
    $video_file = null;
    $old_video = null;
    
    // Get old video name
    $stmt = $pdo->prepare("SELECT value FROM settings WHERE name = 'hero_video'");
    $stmt->execute();
    $old_video = $stmt->fetch(PDO::FETCH_ASSOC)['value'] ?? null;
    
    // Check if delete video
    if (isset($_POST['delete_hero_video']) && $_POST['delete_hero_video'] == 1) {
    if ($old_video) {
    $video_path = '../assets/videos/' . $old_video;
    if (file_exists($video_path)) {
    unlink($video_path);
    }
    }
    $video_file = '';
    }
    
    // Handle new video upload
    if (isset($_FILES['hero_video']) && $_FILES['hero_video']['size'] > 0) {
    $file = $_FILES['hero_video'];
    $allowed_ext = ['mp4', 'webm', 'ogg'];
    $allowed_mime = ['video/mp4', 'video/webm', 'video/ogg'];
    
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $mime = mime_content_type($file['tmp_name']);
    
    if (!in_array($ext, $allowed_ext)) {
    throw new Exception('Hanya format MP4, WebM, atau OGG yang diizinkan');
    }
    
    if (!in_array($mime, $allowed_mime)) {
    throw new Exception('File yang di-upload bukan file video');
    }
    
    if ($file['size'] > 100 * 1024 * 1024) {
    throw new Exception('Ukuran file terlalu besar (max 100MB)');
    }
    
    // Create directory if not exists
    if (!is_dir('../assets/videos')) {
    mkdir('../assets/videos', 0755, true);
    }
    
    // Generate unique filename
    $new_filename = 'hero_' . time() . '.' . $ext;
    $target_path = '../assets/videos/' . $new_filename;
    
    if (move_uploaded_file($file['tmp_name'], $target_path)) {
    // Delete old file
    if ($old_video) {
    $old_path = '../assets/videos/' . $old_video;
    if (file_exists($old_path)) {
    unlink($old_path);
    }
    }
    $video_file = $new_filename;
    } else {
    throw new Exception('Gagal upload video');
    }
    } elseif ($video_file === null) {
    // Keep old video if no new upload
    $video_file = $old_video;
    }
    
    // Handle about image upload
    $about_image = null;
    $old_about_image = null;
    
    $stmt = $pdo->prepare("SELECT value FROM settings WHERE name = 'about_image'");
    $stmt->execute();
    $old_about_image = $stmt->fetch(PDO::FETCH_ASSOC)['value'] ?? null;
    
    if (isset($_POST['delete_about_image']) && $_POST['delete_about_image'] == 1) {
        if ($old_about_image) {
        if (file_exists('../' . $old_about_image)) {
                unlink('../' . $old_about_image);
            }
        }
    $about_image = '';
    }
    
    if (isset($_FILES['about_image']) && $_FILES['about_image']['size'] > 0) {
        $file = $_FILES['about_image'];
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($ext, $allowed_ext)) {
            throw new Exception('Hanya format JPG, PNG, GIF, atau WEBP yang diizinkan');
        }
        
        if ($file['size'] > 5 * 1024 * 1024) {
       throw new Exception('Ukuran file terlalu besar (max 5MB)');
    }
    
    $uploads_dir = '../assets/uploads';
    if (!is_dir($uploads_dir)) {
    mkdir($uploads_dir, 0755, true);
    }
    
    $new_filename = 'about_' . time() . '.' . $ext;
    $target_path = $uploads_dir . '/' . $new_filename;
    
    if (move_uploaded_file($file['tmp_name'], $target_path)) {
    if ($old_about_image && file_exists('../' . $old_about_image)) {
       unlink('../' . $old_about_image);
    }
    $about_image = 'assets/uploads/' . $new_filename;
    } else {
    throw new Exception('Gagal upload foto tentang kami');
    }
    } elseif ($about_image === null) {
    $about_image = $old_about_image;
    }
         
         // Handle help image upload
         $help_image = null;
         $old_help_image = null;
         
         $stmt = $pdo->prepare("SELECT value FROM settings WHERE name = 'help_image'");
         $stmt->execute();
         $old_help_image = $stmt->fetch(PDO::FETCH_ASSOC)['value'] ?? null;
         
         if (isset($_POST['delete_help_image']) && $_POST['delete_help_image'] == 1) {
             if ($old_help_image) {
                 if (file_exists('../' . $old_help_image)) {
                     unlink('../' . $old_help_image);
                 }
             }
             $help_image = '';
         }
         
         if (isset($_FILES['help_image']) && $_FILES['help_image']['size'] > 0) {
             $file = $_FILES['help_image'];
             $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
             
             $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
             
             if (!in_array($ext, $allowed_ext)) {
                 throw new Exception('Hanya format JPG, PNG, GIF, atau WEBP yang diizinkan');
             }
             
             if ($file['size'] > 5 * 1024 * 1024) {
                 throw new Exception('Ukuran file terlalu besar (max 5MB)');
             }
             
             $uploads_dir = '../assets/uploads';
             if (!is_dir($uploads_dir)) {
                 mkdir($uploads_dir, 0755, true);
             }
             
             $new_filename = 'help_' . time() . '.' . $ext;
             $target_path = $uploads_dir . '/' . $new_filename;
             
             if (move_uploaded_file($file['tmp_name'], $target_path)) {
                 if ($old_help_image && file_exists('../' . $old_help_image)) {
                     unlink('../' . $old_help_image);
                 }
                 $help_image = 'assets/uploads/' . $new_filename;
             } else {
                 throw new Exception('Gagal upload foto proses');
             }
         } elseif ($help_image === null) {
             $help_image = $old_help_image;
         }
         
         // Handle feature images upload (1, 2, 3)
         $feature_images = [];
         for ($i = 1; $i <= 3; $i++) {
             $feature_var = 'feature' . $i . '_image';
             $delete_var = 'delete_feature' . $i . '_image';
             $file_var = 'feature' . $i . '_image';
             
             ${$feature_var} = null;
             $old_feature_image = null;
             
             $stmt = $pdo->prepare("SELECT value FROM settings WHERE name = ?");
             $stmt->execute([$feature_var]);
             $old_feature_image = $stmt->fetch(PDO::FETCH_ASSOC)['value'] ?? null;
             
             if (isset($_POST[$delete_var]) && $_POST[$delete_var] == 1) {
                 if ($old_feature_image && file_exists('../' . $old_feature_image)) {
                     unlink('../' . $old_feature_image);
                 }
                 ${$feature_var} = '';
             }
             
             if (isset($_FILES[$file_var]) && $_FILES[$file_var]['size'] > 0) {
                 $file = $_FILES[$file_var];
                 $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                 
                 $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                 
                 if (!in_array($ext, $allowed_ext)) {
                     throw new Exception('Hanya format JPG, PNG, GIF, atau WEBP yang diizinkan');
                 }
                 
                 if ($file['size'] > 5 * 1024 * 1024) {
                     throw new Exception('Ukuran file terlalu besar (max 5MB)');
                 }
                 
                 $uploads_dir = '../assets/uploads';
                 if (!is_dir($uploads_dir)) {
                     mkdir($uploads_dir, 0755, true);
                 }
                 
                 $new_filename = 'feature' . $i . '_' . time() . '.' . $ext;
                 $target_path = $uploads_dir . '/' . $new_filename;
                 
                 if (move_uploaded_file($file['tmp_name'], $target_path)) {
                     if ($old_feature_image && file_exists('../' . $old_feature_image)) {
                         unlink('../' . $old_feature_image);
                     }
                     ${$feature_var} = 'assets/uploads/' . $new_filename;
                 } else {
                     throw new Exception('Gagal upload foto fitur ' . $i);
                 }
             } elseif (${$feature_var} === null) {
                 ${$feature_var} = $old_feature_image;
             }
             
             if (${$feature_var} !== null) {
                 $feature_images[$feature_var] = ${$feature_var};
             }
         }
         
         $settings = [
             'site_title' => trim($_POST['site_title'] ?? ''),
             'navbar_title' => trim($_POST['navbar_title'] ?? ''),
             'site_logo' => trim($_POST['site_logo'] ?? ''),
             'site_description' => trim($_POST['site_description'] ?? ''),
             'hero_tagline' => trim($_POST['hero_tagline'] ?? ''),
             'hero_subtitle' => trim($_POST['hero_subtitle'] ?? ''),
         ];
         
         // Add files only if they changed
         if ($video_file !== null) {
             $settings['hero_video'] = $video_file;
         }
         if ($about_image !== null) {
             $settings['about_image'] = $about_image;
         }
         if ($help_image !== null) {
             $settings['help_image'] = $help_image;
         }
         
         // Add feature images
         foreach ($feature_images as $key => $value) {
             $settings[$key] = $value;
         }
         
         foreach ($settings as $key => $value) {
             // Check if exists
             $stmt = $pdo->prepare("SELECT id FROM settings WHERE name = ?");
             $stmt->execute([$key]);
             $exists = $stmt->fetch();
             
             if ($exists) {
                 // Update
                 $stmt = $pdo->prepare("UPDATE settings SET value = ? WHERE name = ?");
                 $stmt->execute([$value, $key]);
             } else {
                 // Insert
                 $stmt = $pdo->prepare("INSERT INTO settings (name, value) VALUES (?, ?)");
                 $stmt->execute([$key, $value]);
             }
         }
     }
    
    // ========== CONTACT TAB ==========
    else if ($tab === 'contact') {
        $settings = [
            'address' => trim($_POST['address'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'whatsapp_number' => trim($_POST['whatsapp_number'] ?? ''),
        ];
        
        foreach ($settings as $key => $value) {
            $stmt = $pdo->prepare("SELECT id FROM settings WHERE name = ?");
            $stmt->execute([$key]);
            $exists = $stmt->fetch();
            
            if ($exists) {
                $stmt = $pdo->prepare("UPDATE settings SET value = ? WHERE name = ?");
                $stmt->execute([$value, $key]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO settings (name, value) VALUES (?, ?)");
                $stmt->execute([$key, $value]);
            }
        }
    }
    
    // ========== SOCIAL MEDIA TAB ==========
    else if ($tab === 'social') {
        // Update social media
        if (isset($_POST['social_url'])) {
            foreach ($_POST['social_url'] as $sm_id => $url) {
                $sm_id = (int)$sm_id;
                $url = trim($url);
                $icon = isset($_POST['social_icon'][$sm_id]) ? trim($_POST['social_icon'][$sm_id]) : '';
                $active = isset($_POST['social_active'][$sm_id]) ? 1 : 0;
                
                $stmt = $pdo->prepare("
                    UPDATE social_media
                    SET url = ?, icon = ?, active = ?
                    WHERE id = ?
                ");
                $stmt->execute([$url, $icon, $active, $sm_id]);
            }
        }
    }
    
    header('Location: settings.php?msg=saved');
    exit;
    
} catch (Exception $e) {
    header('Location: settings.php?error=' . urlencode($e->getMessage()));
    exit;
}
?>
