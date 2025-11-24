<?php
/**
 * Process Category Form Submission
 */

session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$action = isset($_POST['action']) ? $_POST['action'] : null;

try {
// Handle thumbnail upload
$thumbnail_file = null;

if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['size'] > 0) {
$file = $_FILES['thumbnail'];
$allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

if (!in_array($ext, $allowed_ext)) {
    throw new Exception('Hanya format JPG, PNG, GIF, atau WEBP yang diizinkan');
}

if ($file['size'] > 5 * 1024 * 1024) {
throw new Exception('Ukuran file terlalu besar (max 5MB)');
}

$uploads_dir = '../assets/uploads/thumbnails';
if (!is_dir($uploads_dir)) {
mkdir($uploads_dir, 0755, true);
}

$new_filename = 'cat_' . time() . '.' . $ext;
$target_path = $uploads_dir . '/' . $new_filename;

    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        $thumbnail_file = $new_filename;
    } else {
    throw new Exception('Gagal upload foto kategori');
}
}

if ($action === 'create') {
$title = trim($_POST['title']);
$slug = trim($_POST['slug']);
$description = trim($_POST['description']);
$color_theme = isset($_POST['color_theme']) ? trim($_POST['color_theme']) : 'wedding';

if (empty($title) || empty($slug) || empty($description)) {
    throw new Exception('Semua field wajib diisi');
}

if (!$thumbnail_file) {
    throw new Exception('Foto kategori wajib diupload');
}

// Check slug uniqueness
$stmt = $pdo->prepare("SELECT id FROM categories WHERE slug = ?");
$stmt->execute([$slug]);
if ($stmt->fetch()) {
    throw new Exception('Slug sudah digunakan');
}

$stmt = $pdo->prepare("
        INSERT INTO categories (title, slug, description, color_theme, thumbnail)
             VALUES (?, ?, ?, ?, ?)
         ");
         $stmt->execute([$title, $slug, $description, $color_theme, $thumbnail_file]);
         
         header('Location: categories.php?msg=created');
         exit;
     }
     
     else if ($action === 'edit') {
         $cat_id = (int)$_POST['cat_id'];
         $title = trim($_POST['title']);
         $slug = trim($_POST['slug']);
         $description = trim($_POST['description']);
         $color_theme = isset($_POST['color_theme']) ? trim($_POST['color_theme']) : 'wedding';
         
         if (empty($title) || empty($slug) || empty($description)) {
             throw new Exception('Semua field wajib diisi');
         }
         
         // Check slug uniqueness (except current)
         $stmt = $pdo->prepare("SELECT id FROM categories WHERE slug = ? AND id != ?");
         $stmt->execute([$slug, $cat_id]);
         if ($stmt->fetch()) {
             throw new Exception('Slug sudah digunakan');
         }
         
         // Get old thumbnail
         $stmt = $pdo->prepare("SELECT thumbnail FROM categories WHERE id = ?");
         $stmt->execute([$cat_id]);
         $old_cat = $stmt->fetch(PDO::FETCH_ASSOC);
         $old_thumbnail = $old_cat['thumbnail'] ?? null;
         
         // Handle delete thumbnail
         if (isset($_POST['delete_thumbnail']) && $_POST['delete_thumbnail'] == 1) {
             if ($old_thumbnail && file_exists('../assets/uploads/thumbnails/' . $old_thumbnail)) {
                 unlink('../assets/uploads/thumbnails/' . $old_thumbnail);
             }
             $thumbnail_file = '';
         } elseif ($thumbnail_file) {
             // Delete old if upload new
             if ($old_thumbnail && file_exists('../assets/uploads/thumbnails/' . $old_thumbnail)) {
                 unlink('../assets/uploads/thumbnails/' . $old_thumbnail);
             }
         } else {
             // Keep old thumbnail
             $thumbnail_file = $old_thumbnail;
         }
         
         $stmt = $pdo->prepare("
             UPDATE categories
             SET title = ?, slug = ?, description = ?, color_theme = ?, thumbnail = ?
             WHERE id = ?
         ");
         $stmt->execute([$title, $slug, $description, $color_theme, $thumbnail_file, $cat_id]);
         
         header('Location: categories.php?msg=updated');
         exit;
     }
    
} catch (Exception $e) {
    header('Location: categories.php?error=' . urlencode($e->getMessage()));
    exit;
}
?>
