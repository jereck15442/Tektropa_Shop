<?php

require_once __DIR__ . '/../auth/auth_check.php';

$id = $_GET['id'] ?? 0;

$stmt = $pdo->prepare('
    SELECT t.id, t.total_amount, t.transaction_date, t.created_at,
           t.customer_name,
           u.full_name AS staff_name
    FROM transactions t

    JOIN users u ON t.user_id = u.id
    WHERE t.id = :id
');
$stmt->execute(['id' => $id]);
$transaction = $stmt->fetch();

if (!$transaction) {
    header('Location: index.php');
    exit;
}

$stmtItems = $pdo->prepare('
    SELECT ti.*, p.name AS product_name, p.brand
    FROM transaction_items ti
    JOIN products p ON ti.product_id = p.id
    WHERE ti.transaction_id = :transaction_id
');
$stmtItems->execute(['transaction_id' => $id]);
$items = $stmtItems->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-header">
        <h2>Transaction #<?php echo $id; ?> - Invoice</h2>
        <a href="index.php" class="btn btn-sm btn-primary">Back to Sales</a>
    </div>
    <div class="card-body">
        <div class="view-header">
            <div>
                <h3 class="section-heading">Customer Information</h3>
                <p><strong>Name:</strong> <?php echo htmlspecialchars($transaction['customer_name']); ?></p>
            </div>
            <div>
                <h3 class="section-heading">Transaction Details</h3>
                <p><strong>Staff:</strong> <?php echo htmlspecialchars($transaction['staff_name']); ?></p>
                <p><strong>Date:</strong> <?php echo date('F d, Y g:i A', strtotime($transaction['transaction_date'])); ?></p>
            </div>
        </div>
                <h3 class="section-heading">Items Purchased</h3>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Product</th>
                        <th>Brand</th>
                        <th>Quantity</th>
                        <th>Unit Price</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $count = 1; ?>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?php echo $count++; ?></td>
                            <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                            <td><?php echo htmlspecialchars($item['brand']); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td>₱<?php echo number_format($item['unit_price'], 2); ?></td>
                            <td>₱<?php echo number_format($item['subtotal'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td class="amount-display" colspan="5">Total:</td>
                        <td class="amount-display">₱<?php echo number_format($transaction['total_amount'], 2); ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="action-center">
            <button onclick="window.print()" class="btn btn-primary">Print Invoice</button>
            <?php if (isAdmin()): ?>
                <a href="edit.php?id=<?php echo $id; ?>" class="btn btn-warning">Edit</a>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>





