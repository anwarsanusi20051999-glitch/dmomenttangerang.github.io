<?php
/**
 * Admin - Categories Management
 */

session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$cat_id = isset($_GET['id']) ? (int)$_GET['id'] : null;

// ========== LIST CATEGORIES ==========
if ($action === 'list') {
    $stmt = $pdo->prepare("
        SELECT c.*, COUNT(i.id) as item_count
        FROM categories c
        LEFT JOIN items i ON c.id = i.category_id
        GROUP BY c.id
        ORDER BY c.created_at DESC
    ");
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kategori - Admin DMoment</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        
        header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; border-bottom: 3px solid #e91e63; padding-bottom: 15px; }
        h1 { color: #333; font-size: 28px; }
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; text-decoration: none; display: inline-block; transition: all 0.3s; }
        .btn-primary { background: #e91e63; color: white; }
        .btn-primary:hover { background: #c2185b; }
        .btn-secondary { background: #2196F3; color: white; }
        .btn-secondary:hover { background: #1976D2; }
        .btn-danger { background: #f44336; color: white; }
        .btn-danger:hover { background: #da190b; }
        .btn-sm { padding: 6px 12px; font-size: 12px; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        thead { background: #f0f0f0; }
        th { padding: 12px; text-align: left; border-bottom: 2px solid #ddd; font-weight: 600; }
        td { padding: 12px; border-bottom: 1px solid #ddd; }
        tr:hover { background: #f9f9f9; }
        
        .actions { display: flex; gap: 5px; }
        .alert { padding: 12px 15px; border-radius: 5px; margin-bottom: 20px; }
        .alert-success { background: #4caf50; color: white; }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>Kelola Kategori</h1>
            <a href="categories.php?action=create" class="btn btn-primary">+ Tambah Kategori</a>
        </header>
        
        <?php if (isset($_GET['error'])): ?>
            <div class="alert" style="background: #f44336; color: white; padding: 12px 15px; border-radius: 5px; margin-bottom: 20px;">
                <?= htmlspecialchars($_GET['error']) ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-success">
                Kategori berhasil <?= $_GET['msg'] === 'created' ? 'dibuat' : ($_GET['msg'] === 'updated' ? 'diupdate' : 'dihapus') ?>
            </div>
        <?php endif; ?>
        
        <table>
            <thead>
                <tr>
                    <th>Nama Kategori</th>
                    <th>Slug</th>
                    <th>Items</th>
                    <th>Dibuat</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($categories as $cat): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($cat['title']) ?></strong></td>
                    <td><code><?= htmlspecialchars($cat['slug']) ?></code></td>
                    <td><?= $cat['item_count'] ?> item</td>
                    <td><?= date('d-m-Y', strtotime($cat['created_at'])) ?></td>
                    <td>
                        <div class="actions">
                            <a href="categories.php?action=edit&id=<?= $cat['id'] ?>" class="btn btn-secondary btn-sm">Edit</a>
                            <a href="categories.php?action=delete&id=<?= $cat['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus kategori ini?')">Hapus</a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <?php if (empty($categories)): ?>
        <div style="text-align: center; padding: 40px; color: #999;">
            <p>Belum ada kategori. <a href="categories.php?action=create">Buat kategori baru</a></p>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
<?php
}

// ========== CREATE/EDIT CATEGORY ==========
else if ($action === 'create' || $action === 'edit') {
    $category = null;
    
    if ($action === 'edit' && $cat_id) {
        $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
        $stmt->execute([$cat_id]);
        $category = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$category) {
            header('Location: categories.php');
            exit;
        }
    }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $action === 'create' ? 'Tambah' : 'Edit' ?> Kategori - Admin DMoment</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        
        header { margin-bottom: 30px; border-bottom: 3px solid #e91e63; padding-bottom: 15px; }
        h1 { color: #333; font-size: 28px; }
        .back-link { color: #2196F3; text-decoration: none; font-size: 14px; }
        .back-link:hover { text-decoration: underline; }
        
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 5px; color: #333; font-weight: 600; }
        input, textarea, select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; font-family: inherit; }
        input:focus, textarea:focus, select:focus { outline: none; border-color: #e91e63; box-shadow: 0 0 5px rgba(233,30,99,0.3); }
        textarea { min-height: 100px; }
        
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; text-decoration: none; display: inline-block; transition: all 0.3s; }
        .btn-primary { background: #e91e63; color: white; }
        .btn-primary:hover { background: #c2185b; }
        .btn-secondary { background: #2196F3; color: white; }
        .btn-secondary:hover { background: #1976D2; }
        .btn-group { display: flex; gap: 10px; }
    </style>
</head>
<body>
    <div class="container">
    <header>
    <h1><?= $action === 'create' ? 'Tambah Kategori' : 'Edit Kategori' ?></h1>
    <a href="categories.php" class="back-link">Kembali</a>
    </header>
    
    <?php if (isset($_GET['error'])): ?>
             <div class="alert" style="background: #f44336; color: white; padding: 12px 15px; border-radius: 5px; margin-bottom: 20px;">
                 <?= htmlspecialchars($_GET['error']) ?>
             </div>
         <?php endif; ?>
         
         <form method="POST" action="process-category.php" enctype="multipart/form-data">
        <input type="hidden" name="action" value="<?= $action ?>">
        <?php if ($action === 'edit'): ?>
        <input type="hidden" name="cat_id" value="<?= $category['id'] ?>">
        <?php endif; ?>
        
        <div class="form-group">
        <label for="title">Nama Kategori *</label>
        <input type="text" name="title" id="title" value="<?= $category ? htmlspecialchars($category['title']) : '' ?>" required>
        </div>
        
        <div class="form-group">
        <label for="slug">Slug (URL friendly) *</label>
        <input type="text" name="slug" id="slug" value="<?= $category ? htmlspecialchars($category['slug']) : '' ?>" required placeholder="contoh: buket-bunga">
        <small style="color: #666;">Gunakan huruf kecil dan tanda hubung</small>
        </div>
        
        <div class="form-group">
        <label for="description">Deskripsi *</label>
        <textarea name="description" id="description" required><?= $category ? htmlspecialchars($category['description']) : '' ?></textarea>
        </div>
        
        <div class="form-group">
        <label for="color_theme">Warna Tema</label>
        <select name="color_theme" id="color_theme">
        <option value="wedding" <?= ($category && $category['color_theme'] === 'wedding') ? 'selected' : '' ?>>Wedding (Pink)</option>
        <option value="bouquet" <?= ($category && $category['color_theme'] === 'bouquet') ? 'selected' : '' ?>>Bouquet (Red)</option>
        <option value="travel" <?= ($category && $category['color_theme'] === 'travel') ? 'selected' : '' ?>>Travel (Blue)</option>
        <option value="food" <?= ($category && $category['color_theme'] === 'food') ? 'selected' : '' ?>>Food (Orange)</option>
        </select>
        </div>
             
             <div class="form-group">
                 <label for="thumbnail">Foto Kategori *</label>
                 <input type="file" name="thumbnail" id="thumbnail" accept="image/jpeg,image/png,image/gif,image/webp" style="padding: 8px;">
                 <small style="color: #666;">Format: JPG, PNG, GIF, atau WEBP (Max 5MB)</small>
                 <?php if ($category && $category['thumbnail']): ?>
                     <div style="margin-top: 10px; padding: 10px; background: #f0f0f0; border-radius: 5px;">
                         <p style="font-size: 13px; color: #666; margin: 0 0 8px 0;"><strong>Foto saat ini:</strong></p>
                         <img src="../assets/uploads/thumbnails/<?= htmlspecialchars($category['thumbnail']) ?>" alt="Thumbnail" style="max-width: 150px; max-height: 120px; border-radius: 5px; margin-bottom: 8px;">
                         <br>
                         <label>
                             <input type="checkbox" name="delete_thumbnail" value="1">
                             Hapus foto ini
                         </label>
                     </div>
                 <?php endif; ?>
             </div>
            
            <div class="form-group">
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">
                        <?= $action === 'create' ? 'Buat Kategori' : 'Simpan Perubahan' ?>
                    </button>
                    <a href="categories.php" class="btn btn-secondary">Batal</a>
                </div>
            </div>
        </form>
    </div>
</body>
</html>
<?php
}

// ========== DELETE CATEGORY ==========
else if ($action === 'delete' && $cat_id) {
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->execute([$cat_id]);
    header('Location: categories.php?msg=deleted');
    exit;
}
?>
