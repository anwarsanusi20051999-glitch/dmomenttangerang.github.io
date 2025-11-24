<?php
session_start();
require_once '../includes/functions.php';

requireLogin();

// Handle CRUD operations
$action = $_GET['action'] ?? '';
$message = '';
$error = '';

// Handle Add/Edit/Delete
if ($action === 'add' || $action === 'edit') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $platform = sanitize($_POST['platform'] ?? '');
        $url = sanitize($_POST['url'] ?? '');
        $active = isset($_POST['active']) ? 1 : 0;
        
        if (empty($platform) || empty($url)) {
            $error = 'Platform dan URL wajib diisi.';
        } else {
            global $pdo;
            
            try {
                // Handle icon upload
                $icon = '';
                if (isset($_FILES['icon']) && $_FILES['icon']['error'] === UPLOAD_ERR_OK) {
                    $upload_result = uploadFile($_FILES['icon'], '../assets/uploads/', ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg', 'ico']);
                    if ($upload_result['success']) {
                        $icon = $upload_result['filename'];
                    } else {
                        $error = 'Gagal upload icon: ' . $upload_result['message'];
                    }
                }
                
                if (empty($error)) {
                    if ($action === 'add') {
                        $stmt = $pdo->prepare("INSERT INTO social_media (platform, icon, url, active) VALUES (?, ?, ?, ?)");
                        $stmt->execute([$platform, $icon, $url, $active]);
                        $message = 'Sosial media berhasil ditambahkan!';
                    } else {
                        $id = $_POST['id'] ?? '';
                        if ($icon) {
                            $stmt = $pdo->prepare("UPDATE social_media SET platform = ?, icon = ?, url = ?, active = ? WHERE id = ?");
                            $stmt->execute([$platform, $icon, $url, $active, $id]);
                        } else {
                            $stmt = $pdo->prepare("UPDATE social_media SET platform = ?, url = ?, active = ? WHERE id = ?");
                            $stmt->execute([$platform, $url, $active, $id]);
                        }
                        $message = 'Sosial media berhasil diperbarui!';
                    }
                    
                    header('Location: social-media.php?message=' . urlencode($message));
                    exit();
                }
            } catch(PDOException $e) {
                $error = 'Terjadi kesalahan: ' . $e->getMessage();
            }
        }
    }
    
    // Get social media data for edit
    $social = null;
    if ($action === 'edit') {
        $id = $_GET['id'] ?? '';
        if ($id) {
            global $pdo;
            try {
                $stmt = $pdo->prepare("SELECT * FROM social_media WHERE id = ?");
                $stmt->execute([$id]);
                $social = $stmt->fetch();
            } catch(PDOException $e) {
                $error = 'Sosial media tidak ditemukan.';
            }
        }
    }
    
    // Show form
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo $action === 'add' ? 'Tambah' : 'Edit'; ?> Sosial Media - Admin Panel</title>
        <link rel="stylesheet" href="admin-style.css">
    </head>
    <body>
        <div class="admin-layout">
            <div class="admin-sidebar">
                <h3>DMoment Admin</h3>
                <ul class="admin-nav">
                <li><a href="index.php">Dashboard</a></li>
                <li><a href="categories.php">Kategori</a></li>
                <li><a href="items.php">Items</a></li>
                <li><a href="social-media.php" class="active">Sosial Media</a></li>
                <li><a href="finance.php">Keuangan</a></li>
                <li><a href="settings.php">Pengaturan</a></li>
                    <li><a href="../index.php" target="_blank">Lihat Website</a></li>
                 </ul>
            </div>
            
            <div class="admin-content">
                <div class="admin-header">
                    <h1><?php echo $action === 'add' ? 'Tambah' : 'Edit'; ?> Sosial Media</h1>
                    <a href="social-media.php" class="btn">← Kembali</a>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <div class="admin-form">
                    <form method="POST" enctype="multipart/form-data">
                        <?php if ($action === 'edit'): ?>
                            <input type="hidden" name="id" value="<?php echo $social['id']; ?>">
                        <?php endif; ?>
                        
                        <div class="form-group">
                            <label for="platform">Platform *</label>
                            <input type="text" id="platform" name="platform" required value="<?php echo $social['platform'] ?? ''; ?>" placeholder="Contoh: Instagram, Facebook, TikTok">
                        </div>
                        
                        <div class="form-group">
                            <label for="url">URL *</label>
                            <input type="url" id="url" name="url" required value="<?php echo $social['url'] ?? ''; ?>" placeholder="https://instagram.com/username">
                        </div>
                        
                        <div class="form-group">
                        <label for="icon">Icon</label>
                        <div class="file-upload">
                        <input type="file" id="icon" name="icon" accept="image/*">
                        <label for="icon" class="file-upload-label">
                        Klik untuk upload icon (PNG, SVG, ICO)
                        </label>
                        </div>
                            <?php if ($social && $social['icon']): ?>
                                <p>Icon saat ini: <img src="../assets/uploads/<?php echo $social['icon']; ?>" alt="Current icon" style="max-width: 50px; margin-top: 10px; border-radius: 5px;"></p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label style="display: flex; align-items: center; gap: 10px;">
                                <input type="checkbox" name="active" value="1" <?php echo (isset($social['active']) && $social['active']) ? 'checked' : ''; ?>>
                                <span>Aktif</span>
                            </label>
                            <small>Hanya sosial media yang aktif akan ditampilkan di website</small>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-success">
                                <?php echo $action === 'add' ? 'Tambah Sosial Media' : 'Update Sosial Media'; ?>
                            </button>
                            <a href="social-media.php" class="btn">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}

// Handle Delete
if ($action === 'delete') {
    $id = $_GET['id'] ?? '';
    if ($id) {
        global $pdo;
        try {
            $stmt = $pdo->prepare("DELETE FROM social_media WHERE id = ?");
            $stmt->execute([$id]);
            $message = 'Sosial media berhasil dihapus!';
        } catch(PDOException $e) {
            $error = 'Gagal menghapus sosial media: ' . $e->getMessage();
        }
    }
    header('Location: social-media.php?message=' . urlencode($message ?? '') . '&error=' . urlencode($error ?? ''));
    exit();
}

// Show social media list
global $pdo;
$social_media = [];
try {
    $stmt = $pdo->query("SELECT * FROM social_media ORDER BY platform");
    $social_media = $stmt->fetchAll();
} catch(PDOException $e) {
    $error = 'Gagal mengambil data sosial media.';
}

$message = $_GET['message'] ?? '';
$error = $_GET['error'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sosial Media - Admin Panel</title>
    <link rel="stylesheet" href="admin-style.css">
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <div class="admin-sidebar">
        <h3>DMoment Admin</h3>
        <ul class="admin-nav">
        <li><a href="index.php">Dashboard</a></li>
        <li><a href="categories.php">Kategori</a></li>
        <li><a href="items.php">Items</a></li>
        <li><a href="social-media.php" class="active">Sosial Media</a></li>
        <li><a href="settings.php">Pengaturan</a></li>
        <li><a href="../index.php" target="_blank">Lihat Website</a></li>
        </ul>
        </div>
        
        <!-- Main Content -->
        <div class="admin-content">
            <div class="admin-header">
            <h1>Manajemen Sosial Media</h1>
            <a href="social-media.php?action=add" class="btn btn-success">Tambah Sosial Media</a>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <div class="data-table">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Icon</th>
                            <th>Platform</th>
                            <th>URL</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($social_media)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 2rem;">Belum ada sosial media</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($social_media as $social): ?>
                                <tr>
                                    <td><?php echo $social['id']; ?></td>
                                    <td>
                                        <?php if ($social['icon']): ?>
                                            <img src="../assets/uploads/<?php echo $social['icon']; ?>" alt="<?php echo htmlspecialchars($social['platform']); ?>" style="width: 30px; height: 30px; object-fit: contain;">
                                        <?php else: ?>
                                            <span style="color: #999;">No icon</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($social['platform']); ?></td>
                                    <td>
                                        <a href="<?php echo htmlspecialchars($social['url']); ?>" target="_blank" style="color: #667eea; text-decoration: none;">
                                            <?php echo htmlspecialchars(substr($social['url'], 0, 30)); ?>...
                                        </a>
                                    </td>
                                    <td>
                                    <?php if ($social['active']): ?>
                                    <span style="color: #27ae60;">Aktif</span>
                                    <?php else: ?>
                                    <span style="color: #e74c3c;">Tidak Aktif</span>
                                    <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="table-actions">
                                            <a href="social-media.php?action=edit&id=<?php echo $social['id']; ?>" class="edit-btn">Edit</a>
                                            <a href="social-media.php?action=delete&id=<?php echo $social['id']; ?>" class="delete-btn" onclick="return confirm('Apakah Anda yakin ingin menghapus sosial media ini?')">Hapus</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Preview Section -->
            <div style="margin-top: 2rem;">
                <h2>Preview Footer</h2>
                <div style="background: #2c3e50; color: white; padding: 2rem; border-radius: 10px;">
                    <h3 style="color: #f39c12; margin-bottom: 1rem;">Sosial Media</h3>
                    <div class="social-links" style="display: flex; gap: 1rem; flex-wrap: wrap;">
                        <?php 
                        $active_social = array_filter($social_media, function($s) { return $s['active']; });
                        foreach ($active_social as $social): 
                        ?>
                            <a href="<?php echo htmlspecialchars($social['url']); ?>" target="_blank" class="social-link" style="display: inline-block; width: 40px; height: 40px; background: #f39c12; border-radius: 50%; display: flex; align-items: center; justify-content: center; text-decoration: none;" title="<?php echo htmlspecialchars($social['platform']); ?>">
                                <?php if ($social['icon']): ?>
                                    <img src="../assets/uploads/<?php echo $social['icon']; ?>" alt="<?php echo htmlspecialchars($social['platform']); ?>" style="width: 20px; height: 20px; filter: brightness(0) invert(1);">
                                <?php else: ?>
                                    <span style="color: white; font-size: 12px;"><?php echo strtoupper(substr($social['platform'], 0, 2)); ?></span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                        <?php if (empty($active_social)): ?>
                            <span style="opacity: 0.7;">Tidak ada sosial media aktif</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>