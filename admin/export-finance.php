<?php
/**
 * Export Financial Records ke Excel
 */

session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';

requireLogin();

// Cek role untuk akses - hanya super_admin
$canExport = false;
try {
    $stmt = $pdo->prepare("SELECT role FROM admins WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch();
    $canExport = ($admin['role'] === 'super_admin');
} catch(PDOException $e) {
    $canExport = false;
}

if (!$canExport) {
    header('Content-Type: application/json');
    http_response_code(403);
    echo json_encode(['error' => 'Hanya super_admin yang bisa export data keuangan']);
    exit;
}

// Get filter parameters
$type = isset($_GET['type']) ? $_GET['type'] : '';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

try {
    // Build query
    $query = "SELECT * FROM financial_records WHERE 1=1";
    $params = [];
    
    if (!empty($type)) {
        $query .= " AND type = ?";
        $params[] = $type;
    }
    
    $query .= " AND transaction_date BETWEEN ? AND ?";
    $params[] = $start_date;
    $params[] = $end_date;
    
    $query .= " ORDER BY transaction_date DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get admin names
    $admin_names = [];
    $stmt = $pdo->query("SELECT id, username FROM admins");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($admins as $a) {
        $admin_names[$a['id']] = $a['username'];
    }
    
    // Generate Excel file
    $filename = 'Laporan_Keuangan_' . date('Y-m-d_H-i-s') . '.csv';
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    // BOM untuk UTF-8 Excel
    echo "\xEF\xBB\xBF";
    
    // Header
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Laporan Keuangan DMoment Tangerang', '', '']);
    fputcsv($output, ['Periode: ' . $start_date . ' s/d ' . $end_date, '', '']);
    fputcsv($output, ['', '', '']);
    
    // Column headers
    fputcsv($output, [
        'Tanggal',
        'Tipe',
        'Kategori',
        'Deskripsi',
        'Jumlah',
        'Input Oleh',
        'Waktu Input'
    ]);
    
    // Data
    $totalIncome = 0;
    $totalExpense = 0;
    
    foreach ($records as $record) {
        $amount = floatval($record['amount']);
        if ($record['type'] === 'income') {
            $totalIncome += $amount;
        } else {
            $totalExpense += $amount;
        }
        
        fputcsv($output, [
            $record['transaction_date'],
            ucfirst($record['type']),
            $record['category'] ?? '-',
            $record['description'] ?? '-',
            $amount,
            $admin_names[$record['admin_id']] ?? 'Unknown',
            $record['created_at']
        ]);
    }
    
    // Summary
    fputcsv($output, ['', '', '', '', '', '', '']);
    fputcsv($output, ['RINGKASAN', '', '', '', '', '', '']);
    fputcsv($output, ['Total Pemasukan', '', '', '', 'Rp ' . number_format($totalIncome, 2, ',', '.'), '', '']);
    fputcsv($output, ['Total Pengeluaran', '', '', '', 'Rp ' . number_format($totalExpense, 2, ',', '.'), '', '']);
    fputcsv($output, ['Saldo Bersih', '', '', '', 'Rp ' . number_format($totalIncome - $totalExpense, 2, ',', '.'), '', '']);
    
    fclose($output);
    exit;
    
} catch(PDOException $e) {
    die("Error database: " . $e->getMessage());
}
?>
