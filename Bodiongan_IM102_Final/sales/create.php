<?php

require_once __DIR__ . '/../auth/auth_check.php';

$products = $pdo->query('SELECT id, name, price, stock FROM products ORDER BY name')->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_name = trim($_POST['customer_name'] ?? '');
    $product_ids = $_POST['product_id'] ?? [];
    $quantities = $_POST['quantity'] ?? [];
    $total_amount = 0;

    if (!empty($customer_name) && !empty(array_filter($product_ids))) {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('INSERT INTO transactions (user_id, customer_name, total_amount) VALUES (:user_id, :customer_name, :total_amount)');
            $stmt->execute([
                'user_id' => $_SESSION['user_id'],
                'customer_name' => $customer_name,
                'total_amount' => 0,
            ]);
            $transaction_id = $pdo->lastInsertId();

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
                            'transaction_id' => $transaction_id,
                            'product_id' => $product_id,
                            'quantity' => $quantity,
                            'unit_price' => $unit_price,
                            'subtotal' => $subtotal,
                        ]);
                    }
                }
            }

            $updateStmt = $pdo->prepare('UPDATE transactions SET total_amount = :total_amount WHERE id = :id');
            $updateStmt->execute(['total_amount' => $total_amount, 'id' => $transaction_id]);

            $pdo->commit();
            $success = "Sale created successfully! <a href='view.php?id=$transaction_id'>View transaction</a>";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Error creating transaction.';
        }
    } else {
        $error = 'Please enter a customer name and at least one product.';
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-header">
        <h2>New Sale</h2>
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
                <input type="text" id="customer_name" name="customer_name" required placeholder="Enter customer name">
            </div>
            <h3 class="section-heading">Items</h3>
            <div id="itemsContainer">
                <div class="form-row item-row">
                    <div class="form-group product-autocomplete-group">
                        <label>Product</label>
                        <div class="autocomplete-wrapper">
                            <input type="text" class="product-search" placeholder="Search products..." autocomplete="off" required>
                            <input type="hidden" name="product_id[]" class="product-id" value="">
                            <div class="autocomplete-dropdown"></div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Quantity</label>
                        <input type="number" name="quantity[]" class="item-quantity" min="1" value="1" required>
                    </div>
                    <div class="form-group item-subtotal-group">
                        <label>Subtotal</label>
                        <input type="text" class="item-subtotal" value="₱0.00" disabled>
                    </div>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-primary" onclick="addItem()">+ Add Item</button>
            <div class="total-display">
                Total: <span id="totalDisplay">₱0.00</span>
            </div>
            <button type="submit" class="btn btn-success">Create Sale</button>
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
    row.innerHTML = '<div class="form-group product-autocomplete-group"><label>Product</label><div class="autocomplete-wrapper"><input type="text" class="product-search" placeholder="Search products..." autocomplete="off" required><input type="hidden" name="product_id[]" class="product-id" value=""><div class="autocomplete-dropdown"></div></div></div><div class="form-group"><label>Quantity</label><input type="number" name="quantity[]" class="item-quantity" min="1" value="1" required></div><div class="form-group item-subtotal-group"><label>Subtotal</label><input type="text" class="item-subtotal" value="₱0.00" disabled></div>';
    container.appendChild(row);
    attachListeners(row);
}

function attachListeners(row) {
    const searchInput = row.querySelector('.product-search');
    const hiddenInput = row.querySelector('.product-id');
    const dropdown = row.querySelector('.autocomplete-dropdown');
    const qty = row.querySelector('.item-quantity');
    const sub = row.querySelector('.item-subtotal');
    function update() {
        const productId = parseInt(hiddenInput.value) || 0;
        const product = products.find(p => p.id === productId);
        const price = product ? parseFloat(product.price) : 0;
        const q = parseInt(qty.value) || 0;
        sub.value = '₱' + (price * q).toFixed(2);
        updateTotal();
    }
    searchInput.addEventListener('input', function() {
        const query = this.value.toLowerCase().trim();
        dropdown.innerHTML = '';
        if (query.length === 0) {
            dropdown.style.display = 'none';
            return;
        }
        const matches = products.filter(p => p.name.toLowerCase().includes(query));
        if (matches.length === 0) {
            dropdown.style.display = 'none';
            return;
        }
        matches.forEach(p => {
            const item = document.createElement('div');
            item.className = 'autocomplete-item';
            item.textContent = p.name + ' - ₱' + parseFloat(p.price).toFixed(2);
            item.addEventListener('mousedown', function(e) {
                e.preventDefault();
                hiddenInput.value = p.id;
                searchInput.value = p.name + ' - ₱' + parseFloat(p.price).toFixed(2);
                dropdown.style.display = 'none';
                update();
            });
            dropdown.appendChild(item);
        });
        dropdown.style.display = 'block';
    });
    searchInput.addEventListener('blur', function() {
        setTimeout(() => { dropdown.style.display = 'none'; }, 150);
    });
    searchInput.addEventListener('focus', function() {
        if (this.value.trim().length > 0) {
            this.dispatchEvent(new Event('input'));
        }
    });
    qty.addEventListener('input', update);
}

function updateTotal() {
    let total = 0;
    document.querySelectorAll('.item-row').forEach(row => {
        const hiddenInput = row.querySelector('.product-id');
        const qty = row.querySelector('.item-quantity');
        const productId = parseInt(hiddenInput.value) || 0;
        const product = products.find(p => p.id === productId);
        const price = product ? parseFloat(product.price) : 0;
        const q = parseInt(qty.value) || 0;
        total += price * q;
    });
    document.getElementById('totalDisplay').textContent = '₱' + total.toFixed(2);
}

document.querySelectorAll('.item-row').forEach(row => attachListeners(row));
</script>
<style>
.autocomplete-wrapper { position: relative; }
.autocomplete-dropdown { position: absolute; top: 100%; left: 0; right: 0; background: var(--bg-surface); border: 1px solid var(--border); border-top: none; border-radius: 0 0 var(--radius-sm) var(--radius-sm); box-shadow: var(--shadow-md); max-height: 200px; overflow-y: auto; z-index: 50; display: none; }
.autocomplete-item { padding: var(--space-3) var(--space-4); cursor: pointer; font-size: 0.95rem; color: var(--text-primary); transition: background 0.15s ease; }
.autocomplete-item:hover { background: var(--accent-soft); }
</style>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>








