<?php

require_once __DIR__ . '/../../auth/auth_check.php';
requireAdmin();

$search = $_GET['search'] ?? '';

$perPage = 10;
$page = max(1, (int) ($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

if (!empty($search)) {
    $countSql = 'SELECT COUNT(*) FROM products WHERE name LIKE :search OR brand LIKE :search2';
    $totalStmt = $pdo->prepare($countSql);
    $totalStmt->execute(['search' => "%$search%", 'search2' => "%$search%"]);
} else {
    $totalStmt = $pdo->query('SELECT COUNT(*) FROM products');
}
$totalProducts = (int) $totalStmt->fetchColumn();
$totalPages = (int) ceil($totalProducts / $perPage);

if (!empty($search)) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE name LIKE :search OR brand LIKE :search2 ORDER BY created_at DESC LIMIT :limit OFFSET :offset');
    $stmt->bindValue(':search', "%$search%");
    $stmt->bindValue(':search2', "%$search%");
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
} else {
    $stmt = $pdo->prepare('SELECT * FROM products ORDER BY created_at DESC LIMIT :limit OFFSET :offset');
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
}
$products = $stmt->fetchAll();

if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    include __DIR__ . '/../../includes/header.php';
?>
    <div class="card">
        <div class="card-header">
            <h2>Manage Products</h2>
            <div class="toolbar-actions">
                <form method="GET" action="" class="search-bar" id="productSearchForm">
                    <input type="text" name="search" id="productSearchInput" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
                </form>
                <a href="create.php" class="btn btn-sm btn-success">+ Add Product</a>
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($products)): ?>
                <div class="empty-state">
                    <p>No products found.</p>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Brand</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td><?php echo $product['id']; ?></td>
                                    <td><?php echo htmlspecialchars($product['name']); ?></td>
                                    <td><span class="badge badge-<?php echo $product['category']; ?>"><?php echo str_replace('_', ' ', $product['category']); ?></span></td>
                                    <td><?php echo htmlspecialchars($product['brand']); ?></td>
                                    <td>₱<?php echo number_format($product['price'], 2); ?></td>
                                    <td><?php echo $product['stock']; ?></td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="edit.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                            <a href="delete.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this product?')">Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($totalPages > 1): ?>
        <div class="card">
            <div class="pagination">
                <div class="page-info">Showing <?php echo number_format(min($offset + 1, $totalProducts)); ?>–<?php echo number_format(min($offset + $perPage, $totalProducts)); ?> of <?php echo number_format($totalProducts); ?> products</div>
                <div class="pagination-buttons">
                    <?php
                    $queryParams = $_GET;
                    unset($queryParams['page']);
                    $baseUrl = '?' . http_build_query($queryParams);
                    $baseUrl = rtrim($baseUrl, '&');
                    if ($baseUrl !== '' && $baseUrl !== '?') {
                        $baseUrl .= '&';
                    }
                    ?>
                    <?php if ($page > 1): ?>
                        <a href="<?php echo htmlspecialchars($baseUrl); ?>page=<?php echo $page - 1; ?>">&laquo; Prev</a>
                    <?php else: ?>
                        <span class="disabled">&laquo; Prev</span>
                    <?php endif; ?>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <?php if ($p === $page): ?>
                            <span class="active"><?php echo $p; ?></span>
                        <?php else: ?>
                            <a href="<?php echo htmlspecialchars($baseUrl); ?>page=<?php echo $p; ?>"><?php echo $p; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="<?php echo htmlspecialchars($baseUrl); ?>page=<?php echo $page + 1; ?>">Next &raquo;</a>
                    <?php else: ?>
                        <span class="disabled">Next &raquo;</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
    <script>
        document.getElementById('productSearchForm').addEventListener('input', function(e) {
            if (e.target.id === 'productSearchInput') {
                clearTimeout(this.searchTimeout);
                this.searchTimeout = setTimeout(() => this.submit(), 300);
            }
        });
    </script>
<?php
    include __DIR__ . '/../../includes/footer.php';
    exit;
}

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="card">
    <div class="card-header">
        <h2>Manage Products</h2>
        <div class="toolbar-actions">
            <form method="GET" action="" class="search-bar" id="productSearchForm">
                <input type="text" name="search" id="productSearchInput" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
            </form>
            <a href="create.php" class="btn btn-sm btn-success">+ Add Product</a>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($products)): ?>
            <div class="empty-state">
                <p>No products found.</p>
            </div>
        <?php else: ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Category</th>
                            <th>Brand</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td><?php echo $product['id']; ?></td>
                                <td><?php echo htmlspecialchars($product['name']); ?></td>
                                <td><span class="badge badge-<?php echo $product['category']; ?>"><?php echo str_replace('_', ' ', $product['category']); ?></span></td>
                                <td><?php echo htmlspecialchars($product['brand']); ?></td>
                                <td>₱<?php echo number_format($product['price'], 2); ?></td>
                                <td><?php echo $product['stock']; ?></td>
                                <td>
                                    <div class="btn-group">
                                        <a href="edit.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                        <a href="delete.php?id=<?php echo $product['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this product?')">Delete</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<div id="productResults">
    <?php if ($totalPages > 1): ?>
        <div class="card">
            <div class="pagination">
                <div class="page-info">Showing <?php echo number_format(min($offset + 1, $totalProducts)); ?>–<?php echo number_format(min($offset + $perPage, $totalProducts)); ?> of <?php echo number_format($totalProducts); ?> products</div>
                <div class="pagination-buttons">
                    <?php
                    $queryParams = $_GET;
                    unset($queryParams['page']);
                    $baseUrl = '?' . http_build_query($queryParams);
                    $baseUrl = rtrim($baseUrl, '&');
                    if ($baseUrl !== '' && $baseUrl !== '?') {
                        $baseUrl .= '&';
                    }
                    ?>
                    <?php if ($page > 1): ?>
                        <a href="<?php echo htmlspecialchars($baseUrl); ?>page=<?php echo $page - 1; ?>">&laquo; Prev</a>
                    <?php else: ?>
                        <span class="disabled">&laquo; Prev</span>
                    <?php endif; ?>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <?php if ($p === $page): ?>
                            <span class="active"><?php echo $p; ?></span>
                        <?php else: ?>
                            <a href="<?php echo htmlspecialchars($baseUrl); ?>page=<?php echo $p; ?>"><?php echo $p; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="<?php echo htmlspecialchars($baseUrl); ?>page=<?php echo $page + 1; ?>">Next &raquo;</a>
                    <?php else: ?>
                        <span class="disabled">Next &raquo;</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<script>
(function() {
    const form = document.getElementById('productSearchForm');
    const input = document.getElementById('productSearchInput');
    if (!form || !input) return;

    function updateResults() {
        const query = input.value;
        const url = new URL(window.location.href);
        if (query) {
            url.searchParams.set('search', query);
        } else {
            url.searchParams.delete('search');
        }
        fetch(url.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(res => res.text())
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newCardBody = doc.querySelector('.card-body');
                const currentCardBody = document.querySelector('.card-body');
                if (newCardBody && currentCardBody) {
                    currentCardBody.outerHTML = newCardBody.outerHTML;
                }
                const newPagination = doc.querySelector('.pagination');
                const currentPagination = document.querySelector('.pagination');
                if (newPagination && currentPagination) {
                    currentPagination.outerHTML = newPagination.outerHTML;
                }
            });
    }

    form.addEventListener('input', function(e) {
        if (e.target.id === 'productSearchInput') {
            clearTimeout(form.searchTimeout);
            form.searchTimeout = setTimeout(updateResults, 300);
        }
    });
})();
</script>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
