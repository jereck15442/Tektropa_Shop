<?php

date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/auth/auth_check.php';

$avgPrice = (float) $pdo->query('SELECT COALESCE(AVG(price), 0) FROM products')->fetchColumn();
$totalCategories = (int) $pdo->query('SELECT COUNT(DISTINCT category) FROM products')->fetchColumn();
$totalBrands = (int) $pdo->query('SELECT COUNT(DISTINCT brand) FROM products')->fetchColumn();

$categoryBreakdown = $pdo->query('
    SELECT
        category,
        COUNT(*) AS product_count,
        COALESCE(SUM(stock), 0) AS total_stock,
        COALESCE(SUM(price * stock), 0) AS total_value,
        COALESCE(AVG(price), 0) AS average_price
    FROM products
    GROUP BY category
    ORDER BY category ASC
')->fetchAll();

$brandBreakdown = $pdo->query('
    SELECT
        brand,
        COUNT(*) AS product_count,
        COALESCE(SUM(stock), 0) AS total_stock
    FROM products
    GROUP BY brand
    ORDER BY product_count DESC, brand ASC
')->fetchAll();

function formatCategory(string $category): string
{
    return ucwords(str_replace('_', ' ', $category));
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="card">
    <div class="card-header">
        <h2>Inventory Report</h2>
        <span>As of <?php echo date('F d, Y g:i A'); ?></span>
    </div>
</div>
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-value">₱<?php echo number_format($avgPrice, 2); ?></div>
        <div class="stat-label">Average Price</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?php echo number_format($totalCategories); ?></div>
        <div class="stat-label">Total Categories</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?php echo number_format($totalBrands); ?></div>
        <div class="stat-label">Total Brands</div>
    </div>
</div>
<div class="card">
    <div class="card-header">
        <h2>Per-Category Breakdown</h2>
    </div>
    <div class="card-body">
        <?php if (empty($categoryBreakdown)): ?>
            <div class="empty-state"><p>No category data available.</p></div>
        <?php else: ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Product Count</th>
                            <th>Total Stock</th>
                            <th>Total Value</th>
                            <th>Average Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categoryBreakdown as $row): ?>
                            <tr>
                                <td><span class="badge badge-<?php echo htmlspecialchars($row['category']); ?>"><?php echo formatCategory($row['category']); ?></span></td>
                                <td><?php echo number_format($row['product_count']); ?></td>
                                <td><?php echo number_format($row['total_stock']); ?></td>
                                <td>₱<?php echo number_format((float) $row['total_value'], 2); ?></td>
                                <td>₱<?php echo number_format((float) $row['average_price'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<div class="card">
    <div class="card-header">
        <h2>Per-Supplier Breakdown</h2>
        <span>Grouped by brand</span>
    </div>
    <div class="card-body">
        <?php if (empty($brandBreakdown)): ?>
            <div class="empty-state"><p>No supplier data available.</p></div>
        <?php else: ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Brand</th>
                            <th>Product Count</th>
                            <th>Total Stock</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($brandBreakdown as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['brand']); ?></td>
                                <td><?php echo number_format($row['product_count']); ?></td>
                                <td><?php echo number_format($row['total_stock']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
