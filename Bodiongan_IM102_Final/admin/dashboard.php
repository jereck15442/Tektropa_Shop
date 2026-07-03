<?php

require_once __DIR__ . '/../auth/auth_check.php';
requireAdmin();

$totalProducts = $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$totalSales = $pdo->query('SELECT COUNT(*) FROM transactions')->fetchColumn();
$totalRevenue = $pdo->query('SELECT COALESCE(SUM(total_amount), 0) FROM transactions')->fetchColumn();
$recentTransactions = $pdo->query('
    SELECT t.id, t.total_amount, t.transaction_date, t.customer_name, u.full_name AS staff_name
    FROM transactions t
    JOIN users u ON t.user_id = u.id
    ORDER BY t.created_at DESC LIMIT 5
')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-header">
        <h2>Admin Dashboard</h2>
        <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</span>
    </div>
</div>
<div class="stats-grid">
    <div class="stat-card">

        <div class="stat-value"><?php echo number_format($totalProducts); ?></div>
        <div class="stat-label">Total Products</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?php echo number_format($totalSales); ?></div>
        <div class="stat-label">Total Sales</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">₱<?php echo number_format($totalRevenue, 2); ?></div>
        <div class="stat-label">Total Revenue</div>
    </div>
</div>
<div class="card">
    <div class="card-header">
        <h2>Recent Transactions</h2>
        <a href="/Bodiongan_IM102_Final/sales/index.php" class="btn btn-sm btn-primary">View All</a>
    </div>
    <div class="card-body">
        <?php if (empty($recentTransactions)): ?>
            <div class="empty-state"><p>No transactions yet.</p></div>
        <?php else: ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Customer</th>
                            <th>Staff</th>
                            <th>Amount</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentTransactions as $txn): ?>
                            <tr>
                                <td><?php echo $txn['id']; ?></td>
                                <td><?php echo htmlspecialchars($txn['customer_name']); ?></td>
                                <td><?php echo htmlspecialchars($txn['staff_name']); ?></td>
                                <td>₱<?php echo number_format($txn['total_amount'], 2); ?></td>
                                <td><?php echo date('M d, Y g:i A', strtotime($txn['transaction_date'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
