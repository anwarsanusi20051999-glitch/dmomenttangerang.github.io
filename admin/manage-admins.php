<?php
/**
 * Admin - Manage Admins
 * Hanya super_admin yang bisa akses halaman ini
 */

session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

requireLogin();

// Cek role - hanya super_admin
$adminRole = 'guest';
try {
    $stmt = $pdo->prepare("SELECT role FROM admins WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch();
    $adminRole = $admin['role'] ?? 'guest';
} catch(PDOException $e) {
    $adminRole = 'guest';
}

if ($adminRole !== 'super_admin') {
    header('Location: index.php?error=akses_ditolak');
    exit;
}

$error = '';
$success = '';
$action = $_GET['action'] ?? '';
$admin_id_edit = intval($_GET['id'] ?? 0);

// Get all admins
$admins = [];
try {
    $stmt = $pdo->query("SELECT id, username, role, created_at FROM admins ORDER BY id ASC");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $error = "Error: " . $e->getMessage();
}

// Get admin untuk edit
$admin_to_edit = null;
if ($action === 'edit' && $admin_id_edit > 0) {
    try {
        $stmt = $pdo->prepare("SELECT id, username, role FROM admins WHERE id = ?");
        $stmt->execute([$admin_id_edit]);
        $admin_to_edit = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$admin_to_edit) {
            header('Location: manage-admins.php');
            exit;
        }
    } catch(PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Handle form submission untuk update admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'edit') {
    $new_username = $_POST['username'] ?? '';
    $new_role = $_POST['role'] ?? '';
    
    if (empty($new_username)) {
        $error = "Username tidak boleh kosong";
    } elseif (strlen($new_username) < 3) {
        $error = "Username minimal 3 karakter";
    } elseif (!in_array($new_role, ['super_admin', 'finance_manager', 'admin'])) {
        $error = "Role tidak valid";
    } else {
        // Cek apakah username sudah digunakan admin lain
        try {
            $stmt = $pdo->prepare("SELECT id FROM admins WHERE username = ? AND id != ?");
            $stmt->execute([$new_username, $admin_id_edit]);
            $existing = $stmt->fetch();
            
            if ($existing) {
                $error = "Username sudah digunakan oleh admin lain";
            } else {
                // Update username dan role
                $stmt = $pdo->prepare("UPDATE admins SET username = ?, role = ? WHERE id = ?");
                $result = $stmt->execute([$new_username, $new_role, $admin_id_edit]);
                
                if ($result) {
                    $success = "Admin berhasil diperbarui";
                    // Refresh halaman setelah update
                    header("Location: manage-admins.php?success=1");
                    exit;
                } else {
                    $error = "Gagal memperbarui admin";
                }
            }
        } catch(PDOException $e) {
            $error = "Error database: " . $e->getMessage();
        }
    }
}

// Handle delete
if ($action === 'delete' && $admin_id_edit > 0) {
    // Jangan bisa delete diri sendiri
    if ($admin_id_edit == $_SESSION['admin_id']) {
        $error = "Anda tidak bisa menghapus akun sendiri";
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ?");
            $result = $stmt->execute([$admin_id_edit]);
            
            if ($result) {
                $success = "Admin berhasil dihapus";
                header("Location: manage-admins.php?success=1");
                exit;
            } else {
                $error = "Gagal menghapus admin";
            }
        } catch(PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Handle tambah admin baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'add') {
    $new_username = $_POST['username'] ?? '';
    $new_password = $_POST['password'] ?? '';
    $new_role = $_POST['role'] ?? '';
    
    if (empty($new_username)) {
        $error = "Username tidak boleh kosong";
    } elseif (strlen($new_username) < 3) {
        $error = "Username minimal 3 karakter";
    } elseif (empty($new_password)) {
        $error = "Password tidak boleh kosong";
    } elseif (strlen($new_password) < 8) {
        $error = "Password minimal 8 karakter";
    } elseif (!in_array($new_role, ['super_admin', 'finance_manager', 'admin'])) {
        $error = "Role tidak valid";
    } else {
        // Cek username belum terdaftar
        try {
            $stmt = $pdo->prepare("SELECT id FROM admins WHERE username = ?");
            $stmt->execute([$new_username]);
            $existing = $stmt->fetch();
            
            if ($existing) {
                $error = "Username sudah terdaftar";
            } else {
                // Tambah admin baru
                $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO admins (username, password_hash, role) VALUES (?, ?, ?)");
                $result = $stmt->execute([$new_username, $password_hash, $new_role]);
                
                if ($result) {
                    $success = "Admin baru berhasil ditambahkan";
                    header("Location: manage-admins.php?success=1");
                    exit;
                } else {
                    $error = "Gagal menambahkan admin";
                }
            }
        } catch(PDOException $e) {
            $error = "Error database: " . $e->getMessage();
        }
    }
}

// Handle reset password
if ($action === 'reset-password' && $admin_id_edit > 0) {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($new_password)) {
        $error = "Password tidak boleh kosong";
    } elseif (strlen($new_password) < 8) {
        $error = "Password minimal 8 karakter";
    } elseif ($new_password !== $confirm_password) {
        $error = "Konfirmasi password tidak cocok";
    } else {
        try {
            $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE admins SET password_hash = ? WHERE id = ?");
            $result = $stmt->execute([$password_hash, $admin_id_edit]);
            
            if ($result) {
                $success = "Password admin berhasil direset";
                header("Location: manage-admins.php?success=1");
                exit;
            } else {
                $error = "Gagal mereset password";
            }
        } catch(PDOException $e) {
            $error = "Error database: " . $e->getMessage();
        }
    }
}

// Get message dari URL
if (isset($_GET['success'])) {
    $success = "Operasi berhasil dilakukan";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Admin - Admin Panel</title>
    <link rel="stylesheet" href="admin-style.css">
    <style>
        .form-section { background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); margin-bottom: 2rem; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; color: #333; font-weight: 600; font-size: 14px; }
        .form-group input, .form-group select { width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; font-family: inherit; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #2196F3; box-shadow: 0 0 5px rgba(33,150,243,0.3); }
        .form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; }
        .form-row .form-group { margin-bottom: 0; }
        .btn { padding: 0.75rem 1.5rem; border: none; border-radius: 4px; cursor: pointer; font-size: 14px; font-weight: 600; }
        .btn-primary { background: #2196F3; color: white; }
        .btn-primary:hover { background: #1976D2; }
        .btn-danger { background: #f44336; color: white; }
        .btn-danger:hover { background: #da190b; }
        .btn-secondary { background: #666; color: white; }
        .btn-secondary:hover { background: #444; }
        .btn-group { display: flex; gap: 0.5rem; }
        .alert { padding: 1rem; border-radius: 4px; margin-bottom: 1rem; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .table thead { background: #f5f5f5; }
        .table th { padding: 1rem; text-align: left; font-weight: 600; color: #333; border-bottom: 2px solid #ddd; }
        .table td { padding: 1rem; border-bottom: 1px solid #eee; }
        .table tr:hover { background: #f9f9f9; }
        .role-badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .role-badge.super_admin { background: #fce4ec; color: #c2185b; }
        .role-badge.finance_manager { background: #fff3e0; color: #e65100; }
        .role-badge.admin { background: #e8f5e9; color: #2e7d32; }
        .table-actions { display: flex; gap: 0.5rem; }
        .table-actions a, .table-actions button { padding: 0.5rem 1rem; font-size: 12px; text-decoration: none; border: none; border-radius: 4px; cursor: pointer; }
        .table-actions .edit-btn { background: #2196F3; color: white; }
        .table-actions .delete-btn { background: #f44336; color: white; }
        .back-link { display: inline-block; margin-bottom: 2rem; color: #2196F3; text-decoration: none; }
        .back-link:hover { text-decoration: underline; }
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 1000; }
        .modal-overlay.active { display: flex; justify-content: center; align-items: center; }
        .modal { background: white; padding: 2rem; border-radius: 8px; max-width: 500px; width: 90%; }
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
                <li><a href="items.php">Items</a></li>
                <li><a href="social-media.php">Sosial Media</a></li>
                <li><a href="finance-v2.php">Keuangan</a></li>
                <li><a href="manage-admins.php" class="active">Kelola Admin</a></li>
                <li><a href="settings.php">Pengaturan</a></li>
                <li><a href="../index.php" target="_blank">Lihat Website</a></li>
            </ul>
        </div>
        
        <!-- Main Content -->
        <div class="admin-content">
            <div class="admin-header">
                <h1>Kelola Admin</h1>
                <div class="user-info">
                    <span><?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                    <a href="change-password.php" style="color: #2196F3; text-decoration: none; margin-right: 15px; font-size: 14px;">Ubah Password</a>
                    <a href="logout.php" class="logout-btn">Logout</a>
                </div>
            </div>
            
            <?php if (!empty($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <!-- Tambah Admin Form -->
            <?php if ($action === 'add'): ?>
            <div class="form-section">
                <h2>Tambah Admin Baru</h2>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" required minlength="3" placeholder="Contoh: admin2">
                        <small style="color: #666; font-size: 12px;">Username harus unik minimal 3 karakter</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" required minlength="8" placeholder="Minimal 8 karakter">
                        <small style="color: #666; font-size: 12px;">Password minimal 8 karakter</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="role">Role</label>
                        <select id="role" name="role" required>
                            <option value="">-- Pilih Role --</option>
                            <option value="super_admin">Super Admin</option>
                            <option value="finance_manager">Finance Manager</option>
                            <option value="admin">Admin</option>
                        </select>
                        <small style="color: #666; font-size: 12px;">Super Admin: Akses penuh + kelola admin. Finance Manager: Kelola keuangan. Admin: Kelola konten.</small>
                    </div>
                    
                    <div style="display: flex; gap: 1rem;">
                        <button type="submit" class="btn btn-primary">Tambah Admin</button>
                        <a href="manage-admins.php" class="btn btn-secondary" style="text-decoration: none; text-align: center;">Batal</a>
                    </div>
                </form>
            </div>
            <?php endif; ?>
            
            <!-- Edit Admin Form -->
            <?php if ($action === 'edit' && $admin_to_edit): ?>
            <div class="form-section">
                <h2>Edit Admin</h2>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="edit">
                    
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($admin_to_edit['username']); ?>" required minlength="3">
                        <small style="color: #666; font-size: 12px;">Username harus unik</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="role">Role</label>
                        <select id="role" name="role" required>
                            <option value="">-- Pilih Role --</option>
                            <option value="super_admin" <?php echo ($admin_to_edit['role'] === 'super_admin') ? 'selected' : ''; ?>>Super Admin</option>
                            <option value="finance_manager" <?php echo ($admin_to_edit['role'] === 'finance_manager') ? 'selected' : ''; ?>>Finance Manager</option>
                            <option value="admin" <?php echo ($admin_to_edit['role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
                        </select>
                        <small style="color: #666; font-size: 12px;">Super Admin: Akses penuh + kelola admin. Finance Manager: Kelola keuangan. Admin: Kelola konten.</small>
                    </div>
                    
                    <div style="display: flex; gap: 1rem;">
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                        <a href="manage-admins.php" class="btn btn-secondary" style="text-decoration: none; text-align: center;">Batal</a>
                    </div>
                </form>
            </div>
            <?php endif; ?>
            
            <!-- Reset Password Form -->
            <?php if ($action === 'reset-password' && $admin_to_edit): ?>
            <div class="form-section">
                <h2>Reset Password - <?php echo htmlspecialchars($admin_to_edit['username']); ?></h2>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="reset-password">
                    
                    <div class="form-group">
                        <label for="new_password">Password Baru</label>
                        <input type="password" id="new_password" name="new_password" required minlength="8" placeholder="Minimal 8 karakter">
                        <small style="color: #666; font-size: 12px;">Password minimal 8 karakter</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Konfirmasi Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="8" placeholder="Ulangi password">
                    </div>
                    
                    <div style="display: flex; gap: 1rem;">
                        <button type="submit" class="btn btn-primary">Reset Password</button>
                        <a href="manage-admins.php" class="btn btn-secondary" style="text-decoration: none; text-align: center;">Batal</a>
                    </div>
                </form>
            </div>
            <?php endif; ?>
            
            <!-- Tombol Tambah Admin -->
            <?php if ($action !== 'add' && $action !== 'edit' && $action !== 'reset-password'): ?>
            <div style="margin-bottom: 2rem;">
                <a href="manage-admins.php?action=add" class="btn btn-primary" style="text-decoration: none;">+ Tambah Admin Baru</a>
            </div>
            <?php endif; ?>
            
            <!-- Daftar Admin -->
            <table class="table">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($admins)): ?>
                    <tr>
                        <td colspan="4" style="text-align: center; padding: 2rem;">Tidak ada admin</td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($admins as $a): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($a['username']); ?></strong><?php echo ($a['id'] == $_SESSION['admin_id']) ? ' <span style="color: #666; font-size: 12px;">(Anda)</span>' : ''; ?></td>
                            <td>
                                <span class="role-badge <?php echo htmlspecialchars($a['role']); ?>">
                                    <?php 
                                        $role_labels = [
                                            'super_admin' => 'Super Admin',
                                            'finance_manager' => 'Finance Manager',
                                            'admin' => 'Admin'
                                        ];
                                        echo $role_labels[$a['role']] ?? $a['role'];
                                    ?>
                                </span>
                            </td>
                            <td><?php echo date('d M Y', strtotime($a['created_at'])); ?></td>
                            <td>
                                <div class="table-actions" style="flex-wrap: wrap; gap: 0.25rem;">
                                    <a href="manage-admins.php?action=edit&id=<?php echo $a['id']; ?>" class="edit-btn">Edit</a>
                                    <a href="manage-admins.php?action=reset-password&id=<?php echo $a['id']; ?>" class="edit-btn" style="background: #ff9800;">Reset Pass</a>
                                    <?php if ($a['id'] != $_SESSION['admin_id']): ?>
                                    <a href="manage-admins.php?action=delete&id=<?php echo $a['id']; ?>" class="delete-btn" onclick="return confirm('Apakah Anda yakin ingin menghapus admin ini?')">Hapus</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
