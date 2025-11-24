<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

requireLogin();

// Get user role
$user_role = '';
try {
    $stmt = $pdo->prepare("SELECT role FROM admins WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch();
    $user_role = $admin['role'] ?? '';
} catch(Exception $e) {
    $user_role = '';
}

// Get statistics
$stats = [
    'categories' => 0,
    'items' => 0,
    'social_media' => 0,
    'balance' => 0,
    'income' => 0,
    'expense' => 0
];

global $pdo;
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM categories");
    $stats['categories'] = $stmt->fetch()['count'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM items");
    $stats['items'] = $stmt->fetch()['count'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM social_media WHERE active = 1");
    $stats['social_media'] = $stmt->fetch()['count'];
    
    // Get financial data (with error handling)
    try {
        $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) as total FROM financial_records WHERE type = 'income'");
        $stats['income'] = floatval($stmt->fetch()['total'] ?? 0);
        
        $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) as total FROM financial_records WHERE type = 'expense'");
        $stats['expense'] = floatval($stmt->fetch()['total'] ?? 0);
        
        $stats['balance'] = $stats['income'] - $stats['expense'];
    } catch(Exception $e) {
        // Table might not exist yet, that's ok
        $stats['income'] = 0;
        $stats['expense'] = 0;
        $stats['balance'] = 0;
    }
} catch(PDOException $e) {
    // Handle error gracefully
}

// Get recent items
$recent_items = [];
try {
    $stmt = $pdo->query("
        SELECT i.*, c.title as category_title 
        FROM items i 
        LEFT JOIN categories c ON i.category_id = c.id 
        ORDER BY i.created_at DESC 
        LIMIT 5
    ");
    $recent_items = $stmt->fetchAll();
} catch(PDOException $e) {
    // Handle error gracefully
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Admin Panel</title>
    <link rel="stylesheet" href="admin-style.css">
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <div class="admin-sidebar">
            <h3>DMoment Admin</h3>
            <ul class="admin-nav">
                <li><a href="index.php" class="active">Dashboard</a></li>
                <li><a href="categories.php">Kategori</a></li>
                <li><a href="items.php">Items</a></li>
                <li><a href="social-media.php">Sosial Media</a></li>
                <?php if ($user_role === 'super_admin'): ?>
                <li><a href="finance-v2.php">Keuangan</a></li>
                <li><a href="manage-admins.php">Kelola Admin</a></li>
                <?php endif; ?>
                 <li><a href="settings.php">Pengaturan</a></li>
                <li><a href="../index.php" target="_blank">Lihat Website</a></li>
            </ul>
        </div>
        
        <!-- Main Content -->
        <div class="admin-content">
            <div class="admin-header">
                <h1>Selamat datang, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>!</h1>
                <div class="user-info">
                    <span><?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                    <a href="change-password.php" style="color: #2196F3; text-decoration: none; margin-right: 15px; font-size: 14px;">Ubah Password</a>
                    <a href="logout.php" class="logout-btn">Logout</a>
                </div>
            </div>
            
            <!-- Dashboard Cards -->
            <div class="dashboard-cards">
                <div class="card">
                    <h3>Kategori</h3>
                    <div class="number"><?php echo $stats['categories']; ?></div>
                    <p>Total kategori aktif</p>
                </div>
                
                <div class="card">
                    <h3>Items</h3>
                    <div class="number"><?php echo $stats['items']; ?></div>
                    <p>Total semua items</p>
                </div>
                
                <div class="card">
                    <h3>Sosial Media</h3>
                    <div class="number"><?php echo $stats['social_media']; ?></div>
                    <p>Akun aktif</p>
                </div>
                
                <div class="card">
                    <h3>Saldo Kas</h3>
                    <div class="number" style="color: #2196F3;">Rp <?php echo number_format($stats['balance'], 0, ',', '.'); ?></div>
                    <p>Total keuangan<?php echo ($user_role === 'super_admin') ? '' : ' (Info saja)'; ?></p>
                    <?php if ($user_role !== 'super_admin'): ?>
                    <small style="color: #999; font-size: 12px;">Kelola di menu Keuangan (hanya super_admin)</small>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Recent Items -->
            <div class="data-table">
                <h2 style="padding: 1.5rem; margin-bottom: 0;">Item Terbaru</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Judul</th>
                            <th>Kategori</th>
                            <th>Tanggal Dibuat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_items)): ?>
                            <tr>
                                <td colspan="4" style="text-align: center; padding: 2rem;">Belum ada item</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recent_items as $item): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['title']); ?></td>
                                    <td><?php echo htmlspecialchars($item['category_title'] ?? 'Tidak ada kategori'); ?></td>
                                    <td><?php echo date('d M Y, H:i', strtotime($item['created_at'])); ?></td>
                                    <td>
                                        <div class="table-actions">
                                            <a href="items.php?action=edit&id=<?php echo $item['id']; ?>" class="edit-btn">Edit</a>
                                            <a href="items.php?action=delete&id=<?php echo $item['id']; ?>" class="delete-btn" onclick="return confirm('Apakah Anda yakin ingin menghapus item ini?')">Hapus</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Quick Actions -->
            <div style="margin-top: 2rem;">
                <h2 style="margin-bottom: 1rem;">Aksi Cepat</h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
                    <a href="categories.php?action=add" class="btn" style="text-align: center;">Tambah Kategori</a>
                    <a href="items.php?action=add" class="btn" style="text-align: center;">Tambah Item</a>
                    <a href="social-media.php?action=add" class="btn" style="text-align: center;">Tambah Sosial Media</a>
                    <a href="settings.php" class="btn" style="text-align: center;">Pengaturan</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>