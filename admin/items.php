<?php
/**
 * Admin - Items Management
 * Create, Read, Update, Delete items dengan pisah wallpaper & product photos
 */

session_start();
require_once '../includes/db.php';

// Check authentication
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$item_id = isset($_GET['id']) ? (int)$_GET['id'] : null;

// ========== LIST ITEMS ==========
if ($action === 'list') {
    $stmt = $pdo->prepare("
        SELECT i.id, i.category_id, i.title, i.wallpaper_item, i.is_active, i.created_at, c.title as category_title,
               (SELECT COUNT(*) FROM item_product_images WHERE item_id = i.id) as photo_count
        FROM items i
        LEFT JOIN categories c ON i.category_id = c.id
        ORDER BY i.created_at DESC
    ");
    $stmt->execute();
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("SELECT id, title FROM categories ORDER BY title");
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Items - Admin DMoment</title>
    <link rel="stylesheet" href="admin-style.css">
    <style>
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        thead { background: #f0f0f0; }
        th { padding: 12px; text-align: left; border-bottom: 2px solid #ddd; font-weight: 600; color: #333; }
        td { padding: 12px; border-bottom: 1px solid #ddd; }
        tr:hover { background: #f9f9f9; }
        
        .status { display: inline-block; padding: 4px 8px; border-radius: 3px; font-size: 12px; font-weight: 600; }
        .status.active { background: #4caf50; color: white; }
        .status.inactive { background: #f44336; color: white; }
        
        .actions { display: flex; gap: 5px; }
        .thumbnail { width: 60px; height: 60px; object-fit: cover; border-radius: 4px; }
        
        .alert { padding: 12px 15px; border-radius: 5px; margin-bottom: 20px; }
        .alert-success { background: #4caf50; color: white; }
        .alert-info { background: #2196F3; color: white; }
        
        .data-table {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .data-table h2 {
            padding: 1.5rem;
            margin: 0;
            border-bottom: 1px solid #eee;
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <div class="admin-sidebar">
            <h3>DMoment Admin</h3>
            <ul class="admin-nav">
            <li><a href="index.php">Dashboard</a></li>
            <li><a href="categories.php">Kategori</a></li>
            <li><a href="items.php" class="active">Items</a></li>
            <li><a href="social-media.php">Sosial Media</a></li>
            <li><a href="finance.php">Keuangan</a></li>
            <li><a href="settings.php">Pengaturan</a></li>
                <li><a href="../index.php" target="_blank">Lihat Website</a></li>
             </ul>
        </div>
        
        <!-- Main Content -->
        <div class="admin-content">
            <div class="admin-header">
                <h1>Kelola Items</h1>
                <div class="user-info">
                    <span><?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                    <a href="logout.php" class="logout-btn">Logout</a>
                </div>
            </div>
            
            <div style="margin-bottom: 1.5rem;">
                <a href="items.php?action=create" class="btn" style="background: #2196F3; color: white; padding: 0.75rem 1.5rem; border-radius: 4px; text-decoration: none; display: inline-block;">Tambah Item Baru</a>
            </div>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger" style="background: #f44336; color: white; padding: 12px 15px; border-radius: 5px; margin-bottom: 20px;">
                <?= htmlspecialchars($_SESSION['error']) ?>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        
        <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-<?= $_GET['msg'] === 'created' ? 'success' : 'info' ?>">
                <?php
                    switch($_GET['msg']) {
                        case 'created': echo 'Item berhasil dibuat'; break;
                        case 'updated': echo 'Item berhasil diupdate'; break;
                        case 'deleted': echo 'Item berhasil dihapus'; break;
                    }
                ?>
            </div>
        <?php endif; ?>
        
        <table>
            <thead>
                <tr>
                    <th>Wallpaper</th>
                    <th>Judul</th>
                    <th>Kategori</th>
                    <th>Foto Produk</th>
                    <th>Status</th>
                    <th>Dibuat</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($items as $item): ?>
                <tr>
                    <td>
                        <?php if ($item['wallpaper_item']): ?>
                            <img src="../assets/uploads/wallpapers/<?= htmlspecialchars($item['wallpaper_item']) ?>" alt="Wallpaper" class="thumbnail">
                        <?php else: ?>
                            <span style="color: #999; font-size: 12px;">Belum ada</span>
                        <?php endif; ?>
                    </td>
                    <td><strong><?= htmlspecialchars($item['title']) ?></strong></td>
                    <td><?= htmlspecialchars($item['category_title']) ?></td>
                    <td><?= $item['photo_count'] ?> foto</td>
                    <td><span class="status <?= $item['is_active'] ? 'active' : 'inactive' ?>"><?= $item['is_active'] ? 'AKTIF' : 'NONAKTIF' ?></span></td>
                    <td><?= date('d-m-Y', strtotime($item['created_at'])) ?></td>
                    <td>
                        <div class="actions">
                        <a href="items.php?action=edit&id=<?= $item['id'] ?>" style="background: #2196F3; color: white; padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 12px;">Edit</a>
                        <a href="items.php?action=delete&id=<?= $item['id'] ?>" style="background: #f44336; color: white; padding: 6px 12px; border-radius: 4px; text-decoration: none; font-size: 12px;" onclick="return confirm('Hapus item ini?')">Hapus</a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            </table>
            
            <?php if (empty($items)): ?>
            <div style="text-align: center; padding: 40px; color: #999;">
                <p>Belum ada items. <a href="items.php?action=create">Buat item baru</a></p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
<?php
}

// ========== CREATE/EDIT ITEM FORM ==========
else if ($action === 'create' || $action === 'edit') {
    $item = null;
    $product_images = [];
    
    if ($action === 'edit' && $item_id) {
        $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
        $stmt->execute([$item_id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$item) {
            header('Location: items.php');
            exit;
        }
        
        $stmt = $pdo->prepare("SELECT * FROM item_product_images WHERE item_id = ? ORDER BY display_order");
        $stmt->execute([$item_id]);
        $product_images = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    $stmt = $pdo->prepare("SELECT id, title FROM categories ORDER BY title");
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $action === 'create' ? 'Tambah' : 'Edit' ?> Item - Admin DMoment</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        
        header { margin-bottom: 30px; border-bottom: 3px solid #e91e63; padding-bottom: 15px; }
        h1 { color: #333; font-size: 28px; }
        .back-link { color: #2196F3; text-decoration: none; font-size: 14px; }
        .back-link:hover { text-decoration: underline; }
        
        .form-section { margin-bottom: 30px; }
        .form-section h3 { color: #333; font-size: 18px; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #f0f0f0; }
        
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; color: #333; font-weight: 600; }
        input[type="text"], input[type="email"], textarea, select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; font-family: inherit; }
        input[type="text"]:focus, textarea:focus, select:focus { outline: none; border-color: #e91e63; box-shadow: 0 0 5px rgba(233,30,99,0.3); }
        textarea { min-height: 100px; resize: vertical; }
        
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; text-decoration: none; display: inline-block; transition: all 0.3s; }
        .btn-primary { background: #e91e63; color: white; }
        .btn-primary:hover { background: #c2185b; }
        .btn-secondary { background: #2196F3; color: white; }
        .btn-secondary:hover { background: #1976D2; }
        .btn-danger { background: #f44336; color: white; }
        .btn-danger:hover { background: #da190b; }
        .btn-group { display: flex; gap: 10px; }
        
        .wallpaper-section { background: #f9f9f9; padding: 15px; border-radius: 5px; }
        .wallpaper-preview { width: 200px; height: 150px; border: 2px dashed #ccc; border-radius: 5px; overflow: hidden; margin-bottom: 10px; }
        .wallpaper-preview img { width: 100%; height: 100%; object-fit: cover; }
        
        .file-input-wrapper { position: relative; overflow: hidden; display: inline-block; }
        .file-input-wrapper input[type="file"] { position: absolute; left: -9999px; }
        .file-input-wrapper label { cursor: pointer; }
        
        .alert { padding: 12px 15px; border-radius: 5px; margin-bottom: 15px; }
        .alert-warning { background: #ff9800; color: white; }
        .alert-danger { background: #f44336; color: white; }
        
        .photo-list { margin-top: 15px; }
        .photo-item { display: flex; justify-content: space-between; align-items: center; padding: 10px; background: #f0f0f0; border-radius: 5px; margin-bottom: 8px; }
        .photo-thumb { width: 60px; height: 60px; border-radius: 4px; overflow: hidden; }
        .photo-thumb img { width: 100%; height: 100%; object-fit: cover; }
        .photo-info { flex: 1; margin: 0 15px; }
        .photo-caption { font-size: 12px; color: #666; }
        .btn-sm { padding: 6px 12px; font-size: 12px; }
        
        .checkbox { margin-right: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1><?= $action === 'create' ? 'Tambah Item Baru' : 'Edit Item' ?></h1>
            <a href="items.php" class="back-link">Kembali ke daftar items</a>
        </header>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger" style="background: #f44336; color: white; padding: 12px 15px; border-radius: 5px; margin-bottom: 20px;">
                <?= htmlspecialchars($_SESSION['error']) ?>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        
        <form method="POST" action="process-item.php" enctype="multipart/form-data">
            <input type="hidden" name="action" value="<?= $action ?>">
            <?php if ($action === 'edit'): ?>
                <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
            <?php endif; ?>
            
            <!-- Basic Info Section -->
            <div class="form-section">
                <h3>Informasi Dasar</h3>
                
                <div class="form-group">
                    <label for="category_id">Kategori *</label>
                    <select name="category_id" id="category_id" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= ($item && $item['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="title">Judul Item *</label>
                    <input type="text" name="title" id="title" value="<?= $item ? htmlspecialchars($item['title']) : '' ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="description">Deskripsi *</label>
                    <textarea name="description" id="description" required><?= $item ? htmlspecialchars($item['description']) : '' ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="video">Link Video (opsional)</label>
                    <input type="text" name="video" id="video" placeholder="Contoh: https://youtube.com/watch?v=..." value="<?= $item ? htmlspecialchars($item['video'] ?? '') : '' ?>">
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="is_active" value="1" <?= ($item && $item['is_active']) ? 'checked' : 'checked' ?>>
                        Item Aktif (ditampilkan di halaman publik)
                    </label>
                </div>
            </div>
            
            <!-- Wallpaper Section -->
            <div class="form-section wallpaper-section">
                <h3>Gambar Utama (Wallpaper)</h3>
                <p style="font-size: 12px; color: #666; margin-bottom: 10px;">Gambar ini akan tampil sebagai sampul item. Ukuran ideal: 800x600px</p>
                
                <?php if (!$item || !$item['wallpaper_item']): ?>
                    <div class="alert alert-warning" style="margin-bottom: 15px;">
                        <strong>Perhatian:</strong> Item aktif WAJIB memiliki wallpaper. Jika Anda mencentang "Item Aktif", Anda harus upload wallpaper.
                    </div>
                <?php endif; ?>
                
                <?php if ($item && $item['wallpaper_item']): ?>
                    <div class="wallpaper-preview">
                        <img src="../assets/uploads/wallpapers/<?= htmlspecialchars($item['wallpaper_item']) ?>" alt="Wallpaper">
                    </div>
                    <p style="font-size: 12px; color: #666; margin-bottom: 10px;">
                        File: <strong><?= htmlspecialchars($item['wallpaper_item']) ?></strong>
                    </p>
                <?php else: ?>
                    <div class="wallpaper-preview" id="preview-wallpaper" style="display: none;">
                        <img src="" alt="Preview">
                    </div>
                    <p style="font-size: 12px; color: #666; margin-bottom: 10px;">Preview wallpaper akan muncul di sini</p>
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="wallpaper_item">Upload Wallpaper Baru (opsional)</label>
                    <input type="file" name="wallpaper_item" id="wallpaper_item" accept="image/*">
                    <small style="color: #666;">Format: JPG, PNG, GIF, WEBP. Max 5MB</small>
                </div>
            </div>
            
            <!-- Product Photos Section (Edit only) -->
            <?php if ($action === 'edit'): ?>
            <div class="form-section">
                <h3>Foto-Foto Produk</h3>
                <p style="font-size: 12px; color: #666; margin-bottom: 10px;">Maksimal 20 foto per item</p>
                
                <?php if (count($product_images) >= 20): ?>
                    <div class="alert alert-warning">
                        Anda sudah mencapai batas maksimal 20 foto. Hapus salah satu untuk menambah foto baru.
                    </div>
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="product_images">Upload Foto Produk Baru</label>
                    <input type="file" name="product_images[]" id="product_images" accept="image/*" multiple>
                    <small style="color: #666;">Bisa upload multiple file sekaligus. Max 5 file per kali upload, masing-masing max 5MB</small>
                </div>
                
                <div class="form-group" id="captions-container" style="display: none; margin-top: 20px; padding: 15px; background: #f9f9f9; border-radius: 5px;">
                    <label>Keterangan untuk foto yang diupload:</label>
                    <p style="font-size: 12px; color: #666; margin-bottom: 10px;">Masukkan keterangan untuk setiap foto (opsional)</p>
                    <div id="captions-list"></div>
                </div>
                
                <?php if (!empty($product_images)): ?>
                <div class="photo-list">
                <h4 style="margin-bottom: 10px;">Foto yang sudah diupload (<?= count($product_images) ?> / 20)</h4>
                <?php foreach($product_images as $img): ?>
                <div class="photo-item">
                <div class="photo-thumb">
                <img src="../assets/uploads/products/<?= htmlspecialchars($img['filename']) ?>" alt="Foto">
                </div>
                <div class="photo-info">
                <p style="margin-bottom: 4px; font-size: 12px;">
                <strong><?= htmlspecialchars($img['filename']) ?></strong>
                </p>
                <p style="margin-bottom: 8px;">
                <input type="text" class="photo-caption-input" data-photo-id="<?= $img['id'] ?>" 
                           value="<?= htmlspecialchars($img['caption'] ?? '') ?>" 
                           placeholder="Masukkan keterangan foto..." 
                               style="width: 100%; padding: 6px; border: 1px solid #ddd; border-radius: 3px; font-size: 12px;">
                    </p>
                 <small style="color: #999;">Diunggah: <?= date('d-m-Y H:i', strtotime($img['created_at'])) ?></small>
                </div>
                    <div style="display: flex; gap: 5px;">
                            <button type="button" class="btn btn-secondary btn-sm save-caption" data-photo-id="<?= $img['id'] ?>" data-item-id="<?= $item['id'] ?>">Simpan Caption</button>
                                <a href="process-item.php?action=delete_photo&photo_id=<?= $img['id'] ?>&item_id=<?= $item['id'] ?>" 
                                       class="btn btn-danger btn-sm" 
                                   onclick="return confirm('Hapus foto ini?')">Hapus</a>
                                </div>
                             </div>
                         <?php endforeach; ?>
                     </div>
                 <?php else: ?>
                     <p style="text-align: center; color: #999; padding: 20px;">Belum ada foto produk. Upload foto pertama Anda.</p>
                 <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <!-- Submit Buttons -->
            <div class="form-group" style="margin-top: 30px;">
                <div class="btn-group">
                    <button type="submit" class="btn btn-primary">
                        <?= $action === 'create' ? 'Buat Item' : 'Simpan Perubahan' ?>
                    </button>
                    <a href="items.php" class="btn btn-secondary">Batal</a>
                </div>
            </div>
        </form>
    </div>
    
    <script>
    // Preview wallpaper
    document.getElementById('wallpaper_item')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
    const reader = new FileReader();
    reader.onload = function(event) {
    document.getElementById('preview-wallpaper').style.display = 'block';
    document.getElementById('preview-wallpaper').querySelector('img').src = event.target.result;
    };
    reader.readAsDataURL(file);
    }
    });
        
         // Handle photo captions for new uploads
         document.getElementById('product_images')?.addEventListener('change', function(e) {
             const files = e.target.files;
             const container = document.getElementById('captions-container');
             const captionsList = document.getElementById('captions-list');
             
             if (files.length > 0) {
                 container.style.display = 'block';
                 captionsList.innerHTML = '';
                 
                 Array.from(files).forEach((file, index) => {
                     const div = document.createElement('div');
                     div.style.marginBottom = '10px';
                     div.innerHTML = `
                         <label style="display: block; margin-bottom: 4px; font-size: 12px;">
                             <strong>${file.name}</strong>
                         </label>
                         <input type="text" class="photo-caption-new" name="product_captions[]" 
                                placeholder="Keterangan untuk ${file.name}..." 
                                style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px; font-size: 12px;">
                     `;
                     captionsList.appendChild(div);
                 });
             } else {
                 container.style.display = 'none';
             }
         });
         
         // Save caption for existing photos
         document.querySelectorAll('.save-caption').forEach(btn => {
             btn.addEventListener('click', function() {
                 const photoId = this.dataset.photoId;
                 const itemId = this.dataset.itemId;
                 const captionInput = document.querySelector(`.photo-caption-input[data-photo-id="${photoId}"]`);
                 const caption = captionInput.value;
                 
                 const formData = new FormData();
                 formData.append('action', 'update_caption');
                 formData.append('photo_id', photoId);
                 formData.append('caption', caption);
                 
                 fetch('process-item.php', {
                     method: 'POST',
                     body: formData
                 })
                 .then(response => response.json())
                 .then(data => {
                     if (data.success) {
                         alert('Keterangan foto berhasil disimpan');
                         this.textContent = 'Simpan Caption';
                     } else {
                         alert('Error: ' + (data.error || 'Gagal menyimpan'));
                     }
                 })
                 .catch(error => {
                     console.error('Error:', error);
                     alert('Error: ' + error.message);
                 });
             });
         });
         
         // Mark caption as changed
         document.querySelectorAll('.photo-caption-input').forEach(input => {
             input.addEventListener('change', function() {
                 const btn = this.parentElement.parentElement.querySelector('.save-caption');
                 btn.style.background = '#ff9800';
                 btn.textContent = 'Ada perubahan - Simpan';
             });
         });
     </script>
</body>
</html>
<?php
}

// ========== DELETE ITEM ==========
else if ($action === 'delete' && $item_id) {
    $stmt = $pdo->prepare("SELECT wallpaper_item FROM items WHERE id = ?");
    $stmt->execute([$item_id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($item) {
        // Delete wallpaper file
        if ($item['wallpaper_item']) {
            $file_path = dirname(__DIR__) . '/assets/uploads/wallpapers/' . $item['wallpaper_item'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }
        
        // Delete product images (cascaded by foreign key, but delete files too)
        $stmt = $pdo->prepare("SELECT filename FROM item_product_images WHERE item_id = ?");
        $stmt->execute([$item_id]);
        $images = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($images as $img) {
            $file_path = dirname(__DIR__) . '/assets/uploads/products/' . $img['filename'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }
        
        // Delete from database
        $stmt = $pdo->prepare("DELETE FROM items WHERE id = ?");
        $stmt->execute([$item_id]);
    }
    
    header('Location: items.php?msg=deleted');
    exit;
}
?>
