<?php

require_once __DIR__ . '/../../auth/auth_check.php';
requireAdmin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $category = $_POST['category'] ?? '';
    $brand = trim($_POST['brand'] ?? '');
    $price = $_POST['price'] ?? 0;
    $stock = $_POST['stock'] ?? 0;

    if (!empty($name) && !empty($brand) && $price > 0) {
        $stmt = $pdo->prepare('INSERT INTO products (name, category, brand, price, stock) VALUES (:name, :category, :brand, :price, :stock)');
        $stmt->execute([
            'name' => $name,
            'category' => $category,
            'brand' => $brand,
            'price' => $price,
            'stock' => $stock,
        ]);
        $success = 'Product added successfully!';
    } else {
        $error = 'Please fill in all required fields with valid values.';
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="card">
    <div class="card-header">
        <h2>Add Product</h2>
        <a href="index.php" class="btn btn-sm btn-primary">Back to Products</a>
    </div>
    <div class="card-body">
        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <form method="POST" action="">
            <div class="form-row">
                <div class="form-group">
                    <label for="name">Product Name</label>
                    <input type="text" id="name" name="name" required>
                </div>
                <div class="form-group">
                    <label for="category">Category</label>
                    <select id="category" name="category" required>
                        <option value="tempered_glass">Tempered Glass</option>
                        <option value="jelly_case">Jelly Case</option>
                        <option value="other">Other</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="brand">Brand</label>
                    <input type="text" id="brand" name="brand" required>
                </div>
                <div class="form-group">
                    <label for="price">Price (₱)</label>
                    <input type="number" id="price" name="price" step="0.01" min="0" required>
                </div>
            </div>
            <div class="form-group">
                <label for="stock">Stock Quantity</label>
                <input type="number" id="stock" name="stock" min="0" required>
            </div>
            <button type="submit" class="btn btn-success">Add Product</button>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
