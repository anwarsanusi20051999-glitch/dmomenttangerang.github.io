<?php
/**
 * Widget Saldo Keuangan untuk ditampilkan di halaman Admin
 */

function getFinancialSummary() {
    global $pdo;
    try {
        $stmt = $pdo->query("SELECT SUM(amount) as total FROM financial_records WHERE type = 'income'");
        $income = $stmt->fetch()['total'] ?? 0;
        
        $stmt = $pdo->query("SELECT SUM(amount) as total FROM financial_records WHERE type = 'expense'");
        $expense = $stmt->fetch()['total'] ?? 0;
        
        return [
            'income' => $income,
            'expense' => $expense,
            'balance' => $income - $expense
        ];
    } catch(PDOException $e) {
        return [
            'income' => 0,
            'expense' => 0,
            'balance' => 0
        ];
    }
}

function displayFinanceWidget() {
    $data = getFinancialSummary();
    ?>
    <div style="background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); margin-bottom: 2rem;">
        <h3 style="color: #333; margin-bottom: 1rem; font-size: 1rem; text-transform: uppercase; font-weight: 600;">Saldo Keuangan Saat Ini</h3>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem;">
            <div style="padding: 1rem; background: #f5f5f5; border-radius: 6px; border-left: 4px solid #4caf50;">
                <div style="color: #666; font-size: 0.85rem; margin-bottom: 0.5rem;">Pemasukan</div>
                <div style="color: #4caf50; font-weight: 600; font-size: 1.2rem;">Rp <?php echo number_format($data['income'], 0, ',', '.'); ?></div>
            </div>
            <div style="padding: 1rem; background: #f5f5f5; border-radius: 6px; border-left: 4px solid #f44336;">
                <div style="color: #666; font-size: 0.85rem; margin-bottom: 0.5rem;">Pengeluaran</div>
                <div style="color: #f44336; font-weight: 600; font-size: 1.2rem;">Rp <?php echo number_format($data['expense'], 0, ',', '.'); ?></div>
            </div>
            <div style="padding: 1rem; background: #f5f5f5; border-radius: 6px; border-left: 4px solid #2196F3;">
                <div style="color: #666; font-size: 0.85rem; margin-bottom: 0.5rem;">Saldo Kas</div>
                <div style="color: #2196F3; font-weight: 600; font-size: 1.2rem;">Rp <?php echo number_format($data['balance'], 0, ',', '.'); ?></div>
            </div>
        </div>
    </div>
    <?php
}
?>
