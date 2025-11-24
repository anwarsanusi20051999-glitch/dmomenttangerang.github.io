<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

requireLogin();

// Cek role untuk akses halaman
$adminRole = 'guest';
try {
    $stmt = $pdo->prepare("SELECT role FROM admins WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch();
    $adminRole = $admin['role'] ?? 'guest';
} catch(PDOException $e) {
    $adminRole = 'guest';
}

// Hanya super_admin yang bisa akses halaman ini
if ($adminRole !== 'super_admin') {
    header('Location: index.php?error=akses_ditolak');
    exit;
}

// Cek koneksi database
if (!isset($pdo)) {
    die("Error: Koneksi database gagal");
}

// Cek apakah table financial_records ada
$tableExists = false;
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'financial_records'");
    $tableExists = ($stmt->rowCount() > 0);
    
    if (!$tableExists) {
        // Coba buat table
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS financial_records (
                id INT PRIMARY KEY AUTO_INCREMENT,
                admin_id INT NOT NULL,
                type ENUM('income', 'expense') NOT NULL,
                amount DECIMAL(15,2) NOT NULL,
                description VARCHAR(255),
                category VARCHAR(100),
                transaction_date DATE NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (admin_id) REFERENCES admins(id)
            )
        ");
        $tableExists = true;
    }
} catch(Exception $e) {
    $tableExists = false;
}

// Sudah di-cek di atas, jadi yang sampai sini adalah super_admin
$canAddCash = true;
$canExport = true;

// Handle form submission
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canAddCash && $tableExists) {
    $type = $_POST['type'] ?? '';
    $amount = floatval($_POST['amount'] ?? 0);
    $description = $_POST['description'] ?? '';
    $category = $_POST['category'] ?? '';
    $transaction_date = $_POST['transaction_date'] ?? date('Y-m-d');
    
    if (!empty($type) && $amount > 0 && !empty($transaction_date)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO financial_records (admin_id, type, amount, description, category, transaction_date)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $result = $stmt->execute([
                $_SESSION['admin_id'],
                $type,
                $amount,
                $description,
                $category,
                $transaction_date
            ]);
            
            if ($result) {
                $message = "Transaksi berhasil ditambahkan";
            } else {
                $error = "Gagal menambahkan transaksi";
            }
        } catch(PDOException $e) {
            $error = "Error Database: " . substr($e->getMessage(), 0, 100);
        } catch(Exception $e) {
            $error = "Error: " . substr($e->getMessage(), 0, 100);
        }
    } else {
        $error = "Semua field harus diisi dengan benar (Tipe, Jumlah, Tanggal)";
    }
}

// Get total balance
$totalIncome = 0;
$totalExpense = 0;
$records = [];
$totalRecords = 0;
$totalPages = 1;

if ($tableExists) {
    try {
        $stmt = $pdo->query("SELECT SUM(amount) as total FROM financial_records WHERE type = 'income'");
        $result = $stmt->fetch();
        $totalIncome = floatval($result['total'] ?? 0);
        
        $stmt = $pdo->query("SELECT SUM(amount) as total FROM financial_records WHERE type = 'expense'");
        $result = $stmt->fetch();
        $totalExpense = floatval($result['total'] ?? 0);
        
        // Get pagination
        $page = intval($_GET['page'] ?? 1);
        if ($page < 1) $page = 1;
        
        $limit = 20;
        $offset = ($page - 1) * $limit;
        
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM financial_records");
        $totalRecords = intval($stmt->fetch()['count'] ?? 0);
        $totalPages = ceil($totalRecords / $limit);
        
        if ($page > $totalPages && $totalPages > 0) $page = $totalPages;
        
        $stmt = $pdo->query("
            SELECT fr.*, a.username 
            FROM financial_records fr 
            LEFT JOIN admins a ON fr.admin_id = a.id
            ORDER BY fr.transaction_date DESC, fr.created_at DESC
            LIMIT $limit OFFSET $offset
        ");
        $records = $stmt->fetchAll();
    } catch(Exception $e) {
        $error = "Error membaca data: " . substr($e->getMessage(), 0, 100);
    }
}

$totalBalance = $totalIncome - $totalExpense;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Keuangan - Admin Panel</title>
    <link rel="stylesheet" href="admin-style.css">
    <style>
        .finance-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .finance-card {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .finance-card h3 {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
        }
        
        .finance-card .amount {
            font-size: 1.5rem;
            font-weight: bold;
            color: #333;
        }
        
        .finance-card.income .amount {
            color: #4caf50;
        }
        
        .finance-card.expense .amount {
            color: #f44336;
        }
        
        .finance-card.balance .amount {
            color: #2196F3;
        }
        
        .form-section {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-family: inherit;
            font-size: 1rem;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        .form-row .form-group {
            margin-bottom: 0;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }
        
        .alert.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .btn-submit {
            background: #2196F3;
            color: white;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 500;
        }
        
        .btn-submit:hover {
            background: #1976D2;
        }
        
        .records-section {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table thead {
            background: #f5f5f5;
        }
        
        .table th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #ddd;
            font-size: 0.95rem;
        }
        
        .table td {
            padding: 1rem;
            border-bottom: 1px solid #eee;
        }
        
        .table tr:hover {
            background: #f9f9f9;
        }
        
        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .badge.income {
            background: #c8e6c9;
            color: #2e7d32;
        }
        
        .badge.expense {
            background: #ffcdd2;
            color: #c62828;
        }
        
        .amount-positive {
            color: #4caf50;
            font-weight: 600;
        }
        
        .amount-negative {
            color: #f44336;
            font-weight: 600;
        }
        
        .no-access {
            background: #fff3cd;
            border: 1px solid #ffc107;
            padding: 1rem;
            border-radius: 4px;
            color: #856404;
        }
        
        .warning {
            background: #fff3cd;
            border: 1px solid #ffc107;
            padding: 1rem;
            border-radius: 4px;
            color: #856404;
            margin-bottom: 1rem;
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
                <li><a href="items.php">Items</a></li>
                <li><a href="social-media.php">Sosial Media</a></li>
                <li><a href="finance-v2.php" class="active">Keuangan</a></li>
                <li><a href="manage-admins.php">Kelola Admin</a></li>
                <li><a href="settings.php">Pengaturan</a></li>
                <li><a href="../index.php" target="_blank">Lihat Website</a></li>
            </ul>
        </div>
        
        <!-- Main Content -->
        <div class="admin-content">
            <div class="admin-header">
                <h1>Manajemen Keuangan</h1>
                <div class="user-info">
                    <span><?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                    <a href="change-password.php" style="color: #2196F3; text-decoration: none; margin-right: 15px; font-size: 14px;">Ubah Password</a>
                    <a href="logout.php" class="logout-btn">Logout</a>
                </div>
            </div>
            
            <?php if (!$tableExists): ?>
                <div class="warning">
                    <strong>Perhatian:</strong> Database keuangan belum disetup. Jalankan terlebih dahulu: <a href="setup-final.php" style="color: #856404; font-weight: bold;">setup-final.php</a>
                </div>
            <?php endif; ?>
            
            <!-- Summary Cards -->
            <div class="finance-container">
                <div class="finance-card income">
                    <h3>Total Pemasukan</h3>
                    <div class="amount">Rp <?php echo number_format($totalIncome, 0, ',', '.'); ?></div>
                </div>
                
                <div class="finance-card expense">
                    <h3>Total Pengeluaran</h3>
                    <div class="amount">Rp <?php echo number_format($totalExpense, 0, ',', '.'); ?></div>
                </div>
                
                <div class="finance-card balance">
                    <h3>Saldo Kas</h3>
                    <div class="amount">Rp <?php echo number_format($totalBalance, 0, ',', '.'); ?></div>
                </div>
            </div>
            
            <!-- Form Transaksi -->
            <?php if ($canAddCash && $tableExists): ?>
                <?php if (!empty($message)): ?>
                    <div class="alert success"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>
                
                <?php if (!empty($error)): ?>
                    <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <div class="form-section">
                    <h2>Tambah Transaksi Keuangan</h2>
                    <form method="POST" action="">
                        <div class="form-row">
                            <div class="form-group">
                                <label for="type">Tipe Transaksi</label>
                                <select id="type" name="type" required>
                                    <option value="">-- Pilih Tipe --</option>
                                    <option value="income">Pemasukan</option>
                                    <option value="expense">Pengeluaran</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="amount">Jumlah</label>
                                <input type="number" id="amount" name="amount" step="0.01" min="0" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="category">Kategori</label>
                                <input type="text" id="category" name="category" placeholder="Contoh: Penjualan, Biaya Operasional">
                            </div>
                            
                            <div class="form-group">
                                <label for="transaction_date">Tanggal Transaksi</label>
                                <input type="date" id="transaction_date" name="transaction_date" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Keterangan</label>
                            <textarea id="description" name="description" placeholder="Deskripsi transaksi..."></textarea>
                        </div>
                        
                        <button type="submit" class="btn-submit">Tambah Transaksi</button>
                    </form>
                </div>
            <?php elseif (!$canAddCash): ?>
                <div class="no-access">
                    <strong>Akses Terbatas</strong><br>
                    Anda tidak memiliki izin untuk menambahkan transaksi keuangan. Hanya admin tertentu yang dapat mengakses fitur ini.
                </div>
            <?php endif; ?>
            
            <!-- Records Table -->
            <div class="records-section">
                <div style="padding: 1.5rem; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center;">
                    <h2 style="margin: 0;">Riwayat Transaksi</h2>
                    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                    <?php if ($tableExists && $canExport): ?>
                    <a href="export-finance.php" class="btn" style="background: #4caf50; color: white; padding: 0.5rem 1rem; border-radius: 4px; text-decoration: none; font-size: 0.9rem; cursor: pointer;">
                    Export ke Excel
                    </a>
                    <?php elseif (!$tableExists): ?>
                        <button class="btn" style="background: #ccc; color: #666; padding: 0.5rem 1rem; border-radius: 4px; font-size: 0.9rem; border: none; cursor: not-allowed;" disabled>
                             Export (Database belum siap)
                         </button>
                    <?php elseif (!$canExport): ?>
                        <button class="btn" style="background: #ccc; color: #666; padding: 0.5rem 1rem; border-radius: 4px; font-size: 0.9rem; border: none; cursor: not-allowed;" disabled title="Hanya super_admin dan finance_manager yang bisa export">
                             Export (Akses terbatas)
                         </button>
                         <?php endif; ?>
                     </div>
                </div>
                <?php if ($tableExists && empty($records)): ?>
                    <div style="padding: 2rem; text-align: center; color: #999;">
                        Belum ada transaksi
                    </div>
                <?php elseif ($tableExists): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Tipe</th>
                                <th>Kategori</th>
                                <th>Jumlah</th>
                                <th>Keterangan</th>
                                <th>Oleh</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $record): ?>
                                <tr>
                                    <td><?php echo date('d M Y', strtotime($record['transaction_date'])); ?></td>
                                    <td>
                                        <span class="badge <?php echo htmlspecialchars($record['type']); ?>">
                                            <?php echo $record['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($record['category'] ?? '-'); ?></td>
                                    <td>
                                        <span class="<?php echo $record['type'] === 'income' ? 'amount-positive' : 'amount-negative'; ?>">
                                            <?php echo ($record['type'] === 'income' ? '+' : '-') . 'Rp ' . number_format($record['amount'], 0, ',', '.'); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($record['description'] ?? '-'); ?></td>
                                    <td><?php echo htmlspecialchars($record['username'] ?? 'System'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
