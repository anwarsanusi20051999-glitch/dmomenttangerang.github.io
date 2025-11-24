<?php
// Script untuk menghapus data testing
// PERHATIAN: Ini akan menghapus semua data testing dari database

// Cegah akses langsung
if (basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    require_once '../includes/db.php';
    
    try {
        // Hapus data testing dari tabel products
        $stmt = $pdo->prepare("DELETE FROM products WHERE name LIKE ?");
        $stmt->execute(['%test%']);
        $deleted_products = $stmt->rowCount();
        
        // Hapus data testing dari tabel categories
        $stmt = $pdo->prepare("DELETE FROM categories WHERE name LIKE ?");
        $stmt->execute(['%test%']);
        $deleted_categories = $stmt->rowCount();
        
        // Hapus data testing dari tabel finance (jika ada)
        $stmt = $pdo->prepare("DELETE FROM finance WHERE description LIKE ?");
        $stmt->execute(['%test%']);
        $deleted_finance = $stmt->rowCount();
        
        echo "✓ Cleanup selesai:\n";
        echo "- Products dihapus: {$deleted_products}\n";
        echo "- Categories dihapus: {$deleted_categories}\n";
        echo "- Finance dihapus: {$deleted_finance}\n";
        
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage();
    }
}
?>
