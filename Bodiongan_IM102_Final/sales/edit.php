<?php

require_once __DIR__ . '/../auth/auth_check.php';

$id = $_GET['id'] ?? 0;

$stmt = $pdo->prepare('SELECT * FROM transactions WHERE id = :id');
$stmt->execute(['id' => $id]);
$transaction = $stmt->fetch();

if (!$transaction) {
    header('Location: index.php');
    exit;
}

$products = $pdo->query('SELECT id, name, price, stock FROM products ORDER BY name')->fetchAll();

$stmtItems = $pdo->prepare('SELECT ti.*, p.name AS product_name FROM transaction_items ti JOIN products p ON ti.product_id = p.id WHERE ti.transaction_id = :transaction_id');
$stmtItems->execute(['transaction_id' => $id]);
$currentItems = $stmtItems->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_name = trim($_POST['customer_name'] ?? '');
    $product_ids = $_POST['product_id'] ?? [];
    $quantities = $_POST['quantity'] ?? [];
    $total_amount = 0;

    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM transaction_items WHERE transaction_id = :transaction_id')->execute(['transaction_id' => $id]);

        foreach ($product_ids as $index => $product_id) {
            $quantity = (int)($quantities[$index] ?? 0);
            if ($product_id > 0 && $quantity > 0) {
                $prodStmt = $pdo->prepare('SELECT price FROM products WHERE id = :id');
                $prodStmt->execute(['id' => $product_id]);
                $product = $prodStmt->fetch();

                if ($product) {
                    $unit_price = $product['price'];
                    $subtotal = $unit_price * $quantity;
                    $total_amount += $subtotal;

                    $itemStmt = $pdo->prepare('INSERT INTO transaction_items (transaction_id, product_id, quantity, unit_price, subtotal) VALUES (:transaction_id, :product_id, :quantity, :unit_price, :subtotal)');
                    $itemStmt->execute([
                        'transaction_id' => $id,
                        'product_id' => $product_id,
                        'quantity' => $quantity,
                        'unit_price' => $unit_price,
                        'subtotal' => $subtotal,
                    ]);
                }
            }
        }

        $updateStmt = $pdo->prepare('UPDATE transactions SET customer_name = :customer_name, total_amount = :total_amount WHERE id = :id');
        $updateStmt->execute([
            'customer_name' => $customer_name,
            'total_amount' => $total_amount,
            'id' => $id,
        ]);

        $pdo->commit();
        $success = 'Transaction updated successfully!';
        $transaction['customer_name'] = $customer_name;
        $transaction['total_amount'] = $total_amount;
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = 'Error updating transaction.';
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-header">
        <h2>Edit Transaction #<?php echo $id; ?></h2>
        <a href="index.php" class="btn btn-sm btn-primary">Back to Sales</a>
    </div>
    <div class="card-body">
        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <form method="POST" action="" id="transactionForm">
            <div class="form-group">
                <label for="customer_name">Customer Name</label>
                <input type="text" id="customer_name" name="customer_name" required placeholder="Enter customer name" value="<?php echo htmlspecialchars($transaction['customer_name'] ?? ''); ?>">
            </div>
            <h3 class="section-heading">Items</h3>
            <div id="itemsContainer">
                <?php foreach ($currentItems as $item): ?>
                    <div class="form-row item-row">
                        <div class="form-group">
                            <label>Product</label>
                            <select name="product_id[]" class="product-select" required>
                                <option value="">Select product...</option>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?php echo $product['id']; ?>" data-price="<?php echo $product['price']; ?>" <?php echo $product['id'] == $item['product_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($product['name']); ?> - ₱<?php echo number_format($product['price'], 2); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Quantity</label>
                            <input type="number" name="quantity[]" class="item-quantity" min="1" value="<?php echo $item['quantity']; ?>" required>
                        </div>
                        <div class="form-group item-subtotal-group">
                            <label>Subtotal</label>
                            <input type="text" class="item-subtotal" value="₱<?php echo number_format($item['subtotal'], 2); ?>" disabled>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-sm btn-primary" onclick="addItem()">+ Add Item</button>
            <div class="total-display">
                Total: <span id="totalDisplay">₱<?php echo number_format($transaction['total_amount'], 2); ?></span>
            </div>
            <button type="submit" class="btn btn-warning">Update Transaction</button>
        </form>
    </div>
</div>
<script>
    const products = <?php echo json_encode($products); ?>;

    function addItem() {
        const container = document.getElementById('itemsContainer');
        const row = document.createElement('div');
        row.className = 'form-row item-row';
        row.style.marginBottom = '';
        let options = '<option value="">Select product...</option>';
        products.forEach(p => {
            options += '<option value="' + p.id + '" data-price="' + p.price + '">' + p.name + ' - ₱' + parseFloat(p.price).toFixed(2) + '</option>';
        });
        row.innerHTML = '<div class="form-group"><label>Product</label><select name="product_id[]" class="product-select" required>' + options + '</select></div><div class="form-group"><label>Quantity</label><input type="number" name="quantity[]" class="item-quantity" min="1" value="1" required></div><div class="form-group item-subtotal-group"><label>Subtotal</label><input type="text" class="item-subtotal" value="₱0.00" disabled></div>';
        container.appendChild(row);
        attachListeners(row);
    }

    function attachListeners(row) {
        const select = row.querySelector('.product-select');
        const qty = row.querySelector('.item-quantity');
        const sub = row.querySelector('.item-subtotal');

        function update() {
            const price = parseFloat(select.options[select.selectedIndex]?.dataset?.price || 0);
            const q = parseInt(qty.value) || 0;
            sub.value = '₱' + (price * q).toFixed(2);
            updateTotal();
        }
        select.addEventListener('change', update);
        qty.addEventListener('input', update);
    }

    function updateTotal() {
        let total = 0;
        document.querySelectorAll('.item-row').forEach(row => {
            const select = row.querySelector('.product-select');
            const qty = row.querySelector('.item-quantity');
            const price = parseFloat(select.options[select.selectedIndex]?.dataset?.price || 0);
            const q = parseInt(qty.value) || 0;
            total += price * q;
        });
        document.getElementById('totalDisplay').textContent = '₱' + total.toFixed(2);
    }

    document.querySelectorAll('.item-row').forEach(row => attachListeners(row));
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>