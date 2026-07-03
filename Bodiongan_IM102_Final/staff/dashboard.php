<?php

require_once __DIR__ . '/../auth/auth_check.php';

$totalProducts = $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$mySales = $pdo->prepare('SELECT COUNT(*) FROM transactions WHERE user_id = :user_id');
$mySales->execute(['user_id' => $_SESSION['user_id']]);
$mySalesCount = $mySales->fetchColumn();

$recentTransactions = $pdo->prepare('
    SELECT t.id, t.total_amount, t.transaction_date, t.customer_name
    FROM transactions t
    WHERE t.user_id = :user_id
    ORDER BY t.created_at DESC LIMIT 5
');
$recentTransactions->execute(['user_id' => $_SESSION['user_id']]);
$myRecentTransactions = $recentTransactions->fetchAll();

$totalSales = $pdo->prepare('SELECT SUM(total_amount) FROM transactions WHERE user_id = :user_id');
$totalSales->execute(['user_id' => $_SESSION['user_id']]);
$myTotalSales = $totalSales->fetchColumn() ?: 0;

require_once __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-header">
        <h2>Staff Dashboard</h2>
        <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</span>
    </div>
</div>
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-value"><?php echo number_format($totalProducts); ?></div>
        <div class="stat-label">Available Products</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?php echo number_format($mySalesCount); ?></div>
        <div class="stat-label">My Transactions</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">₱<?php echo number_format($myTotalSales, 2); ?></div>
        <div class="stat-label">Total Sales</div>
    </div>
</div>
<div class="card">
    <div class="card-header">
        <h2>My Recent Transactions</h2>
        <a href="/Bodiongan_IM102_Final/sales/index.php" class="btn btn-sm btn-primary">View All</a>
    </div>
    <div class="card-body">
        <?php if (empty($myRecentTransactions)): ?>
            <div class="empty-state"><p>No transactions yet.</p></div>
        <?php else: ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($myRecentTransactions as $txn): ?>
                            <tr>
                                <td><?php echo $txn['id']; ?></td>
                                <td><?php echo htmlspecialchars($txn['customer_name']); ?></td>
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
