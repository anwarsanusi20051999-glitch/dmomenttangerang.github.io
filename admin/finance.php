<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

requireLogin();

// Cek role untuk akses Tambah Transaksi
$canAddCash = false;
$adminRole = '';

try {
    $stmt = $pdo->prepare("SELECT role FROM admins WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch();
    
    if ($admin) {
        $adminRole = $admin['role'];
        $canAddCash = ($adminRole === 'super_admin' || $adminRole === 'finance_manager');
    }
} catch(Exception $e) {
    error_log("Error checking role: " . $e->getMessage());
}

// Handle form submission
$message = '';
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canAddCash) {
    $type = $_POST['type'] ?? '';
    $amount = floatval($_POST['amount'] ?? 0);
    $description = $_POST['description'] ?? '';
    $category = $_POST['category'] ?? '';
    $transaction_date = $_POST['transaction_date'] ?? date('Y-m-d');
    
    // Validasi
    if (empty($type)) {
        $errorMsg = "Tipe transaksi harus dipilih";
    } elseif ($amount <= 0) {
        $errorMsg = "Jumlah harus lebih dari 0";
    } elseif (empty($transaction_date)) {
        $errorMsg = "Tanggal harus diisi";
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO financial_records (admin_id, type, amount, description, category, transaction_date)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $_SESSION['admin_id'],
                $type,
                $amount,
                $description,
                $category,
                $transaction_date
            ]);
            
            $message = "Transaksi berhasil ditambahkan";
        } catch(Exception $e) {
            $errorMsg = "Error: " . substr($e->getMessage(), 0, 150);
            error_log("Insert error: " . $e->getMessage());
        }
    }
}

// Get totals
$totalIncome = 0;
$totalExpense = 0;
$totalBalance = 0;

try {
    $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) as total FROM financial_records WHERE type = 'income'");
    $result = $stmt->fetch();
    $totalIncome = floatval($result['total'] ?? 0);
    
    $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) as total FROM financial_records WHERE type = 'expense'");
    $result = $stmt->fetch();
    $totalExpense = floatval($result['total'] ?? 0);
    
    $totalBalance = $totalIncome - $totalExpense;
} catch(Exception $e) {
    error_log("Error fetching totals: " . $e->getMessage());
}

// Get records
$records = [];
$page = intval($_GET['page'] ?? 1);
if ($page < 1) $page = 1;

$limit = 20;
$offset = ($page - 1) * $limit;

try {
    $stmt = $pdo->query("SELECT fr.*, a.username FROM financial_records fr LEFT JOIN admins a ON fr.admin_id = a.id ORDER BY fr.transaction_date DESC, fr.created_at DESC LIMIT $limit OFFSET $offset");
    $records = $stmt->fetchAll();
} catch(Exception $e) {
    error_log("Error fetching records: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Keuangan - Admin</title>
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
            font-size: 1.8rem;
            font-weight: bold;
            color: #2196F3;
        }
        
        .finance-card.income .amount {
            color: #4caf50;
        }
        
        .finance-card.expense .amount {
            color: #f44336;
        }
        
        .form-section {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: 600;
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
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
        
        .form-row .form-group {
            margin-bottom: 0;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 4px;
            margin-bottom: 1rem;
            border-left: 4px solid;
        }
        
        .alert.success {
            background: #d4edda;
            color: #155724;
            border-color: #28a745;
        }
        
        .alert.error {
            background: #f8d7da;
            color: #721c24;
            border-color: #f5c6cb;
        }
        
        .btn-submit {
            background: #2196F3;
            color: white;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            transition: background 0.3s;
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
        
        .records-section h2 {
            padding: 1.5rem;
            margin: 0;
            border-bottom: 1px solid #eee;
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
            padding: 0.3rem 0.8rem;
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
        
        .no-data {
            padding: 2rem;
            text-align: center;
            color: #999;
        }
        
        .restricted {
            background: #fff3cd;
            border: 1px solid #ffc107;
            padding: 1.5rem;
            border-radius: 4px;
            color: #856404;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <div class="admin-sidebar">
            <h3>DMoment Admin</h3>
            <ul class="admin-nav">
                <li><a href="index.php">Dashboard</a></li>
                <li><a href="categories.php">Kategori</a></li>
                <li><a href="items.php">Items</a></li>
                <li><a href="social-media.php">Sosial Media</a></li>
                <li><a href="settings.php">Pengaturan</a></li>
                <li><a href="../index.php" target="_blank">Lihat Website</a></li>
            </ul>
        </div>
        
        <div class="admin-content">
            <div class="admin-header">
                <h1>Manajemen Keuangan</h1>
                <div class="user-info">
                    <span><?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                    <a href="logout.php" class="logout-btn">Logout</a>
                </div>
            </div>
            
            <!-- Summary Cards -->
            <div class="finance-container">
                <div class="finance-card income">
                    <h3>Pemasukan</h3>
                    <div class="amount">Rp <?php echo number_format($totalIncome, 0, ',', '.'); ?></div>
                </div>
                
                <div class="finance-card expense">
                    <h3>Pengeluaran</h3>
                    <div class="amount">Rp <?php echo number_format($totalExpense, 0, ',', '.'); ?></div>
                </div>
                
                <div class="finance-card">
                    <h3>Saldo Kas</h3>
                    <div class="amount">Rp <?php echo number_format($totalBalance, 0, ',', '.'); ?></div>
                </div>
            </div>
            
            <!-- Form Transaksi -->
            <?php if ($canAddCash): ?>
                <?php if (!empty($message)): ?>
                    <div class="alert success"><?php echo $message; ?></div>
                <?php endif; ?>
                
                <?php if (!empty($errorMsg)): ?>
                    <div class="alert error"><?php echo $errorMsg; ?></div>
                <?php endif; ?>
                
                <div class="form-section">
                    <h2>Tambah Transaksi Keuangan</h2>
                    <form method="POST" action="">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Tipe Transaksi</label>
                                <select name="type" required>
                                    <option value="">-- Pilih --</option>
                                    <option value="income">Pemasukan</option>
                                    <option value="expense">Pengeluaran</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Jumlah</label>
                                <input type="number" name="amount" step="0.01" min="1" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Kategori</label>
                                <input type="text" name="category" placeholder="Penjualan, Biaya, dll">
                            </div>
                            
                            <div class="form-group">
                                <label>Tanggal</label>
                                <input type="date" name="transaction_date" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Keterangan</label>
                            <textarea name="description" placeholder="Deskripsi transaksi..."></textarea>
                        </div>
                        
                        <button type="submit" class="btn-submit">Tambah Transaksi</button>
                    </form>
                </div>
            <?php else: ?>
                <div class="restricted">
                    Anda tidak memiliki akses untuk menambah transaksi. Hanya admin tertentu yang dapat mengakses fitur ini.
                </div>
            <?php endif; ?>
            
            <!-- Records Table -->
            <div class="records-section">
                <h2>Riwayat Transaksi</h2>
                <?php if (empty($records)): ?>
                    <div class="no-data">Belum ada transaksi</div>
                <?php else: ?>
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
                                        <span class="badge <?php echo $record['type']; ?>">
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
