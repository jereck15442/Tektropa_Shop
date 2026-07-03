<?php

require_once __DIR__ . '/../auth/auth_check.php';

$search = $_GET['search'] ?? '';

$perPage = 10;
$page = max(1, (int) ($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

if (isAdmin()) {
    if (!empty($search)) {
        $countSql = 'SELECT COUNT(*) FROM transactions t JOIN users u ON t.user_id = u.id WHERE t.customer_name LIKE :search OR u.full_name LIKE :search2';
        $totalStmt = $pdo->prepare($countSql);
        $totalStmt->execute(['search' => "%$search%", 'search2' => "%$search%"]);
    } else {
        $countSql = 'SELECT COUNT(*) FROM transactions';
        $totalStmt = $pdo->query($countSql);
    }

    if (!empty($search)) {
        $stmt = $pdo->prepare('
            SELECT t.id, t.total_amount, t.transaction_date, t.customer_name, u.full_name AS staff_name
            FROM transactions t
            JOIN users u ON t.user_id = u.id
            WHERE t.customer_name LIKE :search OR u.full_name LIKE :search2
            ORDER BY t.created_at DESC
            LIMIT :limit OFFSET :offset
        ');
        $stmt->bindValue(':search', "%$search%");
        $stmt->bindValue(':search2', "%$search%");
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
    } else {
        $stmt = $pdo->prepare('
            SELECT t.id, t.total_amount, t.transaction_date, t.customer_name, u.full_name AS staff_name
            FROM transactions t
            JOIN users u ON t.user_id = u.id
            ORDER BY t.created_at DESC
            LIMIT :limit OFFSET :offset
        ');
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
    }
} else {
    if (!empty($search)) {
        $countSql = 'SELECT COUNT(*) FROM transactions WHERE user_id = :user_id AND customer_name LIKE :search';
        $totalStmt = $pdo->prepare($countSql);
        $totalStmt->execute(['user_id' => $_SESSION['user_id'], 'search' => "%$search%"]);
    } else {
        $countSql = 'SELECT COUNT(*) FROM transactions WHERE user_id = :user_id';
        $totalStmt = $pdo->prepare($countSql);
        $totalStmt->execute(['user_id' => $_SESSION['user_id']]);
    }

    if (!empty($search)) {
        $stmt = $pdo->prepare('
            SELECT t.id, t.total_amount, t.transaction_date, t.customer_name
            FROM transactions t
            WHERE t.user_id = :user_id AND t.customer_name LIKE :search
            ORDER BY t.created_at DESC
            LIMIT :limit OFFSET :offset
        ');
        $stmt->bindValue(':user_id', $_SESSION['user_id']);
        $stmt->bindValue(':search', "%$search%");
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
    } else {
        $stmt = $pdo->prepare('
            SELECT t.id, t.total_amount, t.transaction_date, t.customer_name
            FROM transactions t
            WHERE t.user_id = :user_id
            ORDER BY t.created_at DESC
            LIMIT :limit OFFSET :offset
        ');
        $stmt->bindValue(':user_id', $_SESSION['user_id']);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
    }
}

$transactions = $stmt->fetchAll();
$totalTransactions = (int) $totalStmt->fetchColumn();
$totalPages = (int) ceil($totalTransactions / $perPage);

if (!isAdmin()) {
    $totalSalesStmt = $pdo->prepare('SELECT SUM(total_amount) FROM transactions WHERE user_id = :user_id');
    $totalSalesStmt->execute(['user_id' => $_SESSION['user_id']]);
    $staffTotalSales = $totalSalesStmt->fetchColumn() ?: 0;
} else {
    $adminTotalSalesStmt = $pdo->query('SELECT COALESCE(SUM(total_amount), 0) FROM transactions');
    $adminTotalSales = $adminTotalSalesStmt->fetchColumn();
}

if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    include __DIR__ . '/../includes/header.php';
?>
    <div class="card">
        <div class="card-header">
            <h2>Sales Transactions</h2>
            <div class="toolbar-actions">
                <form method="GET" action="" class="search-bar" id="salesSearchForm">
                    <input type="text" name="search" id="salesSearchInput" placeholder="Search by customer name..." value="<?php echo htmlspecialchars($search); ?>">
                </form>
                <a href="create.php" class="btn btn-sm btn-success">+ New Sale</a>
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($transactions)): ?>
                <div class="empty-state"><p>No transactions found.</p></div>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Customer</th>
                                <?php if (isAdmin()): ?>
                                    <th>Staff</th>
                                <?php endif; ?>
                                <th>Amount</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $txn): ?>
                                <tr>
                                    <td><?php echo $txn['id']; ?></td>
                                    <td><?php echo htmlspecialchars($txn['customer_name']); ?></td>
                                    <?php if (isAdmin()): ?>
                                        <td><?php echo htmlspecialchars($txn['staff_name']); ?></td>
                                    <?php endif; ?>
                                    <td>₱<?php echo number_format($txn['total_amount'], 2); ?></td>
                                    <td><?php echo date('M d, Y g:i A', strtotime($txn['transaction_date'])); ?></td>
                                    <td>
                                        <div class="btn-group">
                                            <a href="view.php?id=<?php echo $txn['id']; ?>" class="btn btn-sm btn-primary">View</a>
                                            <?php if (isAdmin()): ?>
                                                <a href="edit.php?id=<?php echo $txn['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                                <a href="delete.php?id=<?php echo $txn['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this transaction?')">Delete</a>
                                            <?php endif; ?>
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
                <div class="page-info">Showing <?php echo number_format(min($offset + 1, $totalTransactions)); ?>–<?php echo number_format(min($offset + $perPage, $totalTransactions)); ?> of <?php echo number_format($totalTransactions); ?> transactions</div>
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
<?php
    include __DIR__ . '/../includes/footer.php';
    exit;
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <div class="card-header">
        <h2>Sales Transactions</h2>
        <div class="toolbar-actions">
            <form method="GET" action="" class="search-bar" id="salesSearchForm">
                <input type="text" name="search" id="salesSearchInput" placeholder="Search by customer name..." value="<?php echo htmlspecialchars($search); ?>">
            </form>
            <a href="create.php" class="btn btn-sm btn-success">+ New Sale</a>
        </div>
    </div>
    <div class="card-body">
        <?php if (isAdmin()): ?>
            <div class="stats-grid" style="margin-bottom: 20px;">
                <div class="stat-card">
                    <div class="stat-value">₱<?php echo number_format($adminTotalSales, 2); ?></div>
                    <div class="stat-label">Total Sales</div>
                </div>
            </div>
        <?php endif; ?>
        <?php if (empty($transactions)): ?>
            <div class="empty-state"><p>No transactions found.</p></div>
        <?php else: ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Customer</th>
                            <?php if (isAdmin()): ?>
                                <th>Staff</th>
                            <?php endif; ?>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $txn): ?>
                            <tr>
                                <td><?php echo $txn['id']; ?></td>
                                <td><?php echo htmlspecialchars($txn['customer_name']); ?></td>
                                <?php if (isAdmin()): ?>
                                    <td><?php echo htmlspecialchars($txn['staff_name']); ?></td>
                                <?php endif; ?>
                                <td>₱<?php echo number_format($txn['total_amount'], 2); ?></td>
                                <td><?php echo date('M d, Y g:i A', strtotime($txn['transaction_date'])); ?></td>
                                <td>
                                    <div class="btn-group">
                                        <a href="view.php?id=<?php echo $txn['id']; ?>" class="btn btn-sm btn-primary">View</a>
                                        <?php if (isAdmin()): ?>
                                            <a href="edit.php?id=<?php echo $txn['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                            <a href="delete.php?id=<?php echo $txn['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this transaction?')">Delete</a>
                                        <?php endif; ?>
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
<div id="salesResults">
<?php if ($totalPages > 1): ?>
    <div class="card">
        <div class="pagination">
            <div class="page-info">Showing <?php echo number_format(min($offset + 1, $totalTransactions)); ?>–<?php echo number_format(min($offset + $perPage, $totalTransactions)); ?> of <?php echo number_format($totalTransactions); ?> transactions</div>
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
    const form = document.getElementById('salesSearchForm');
    const input = document.getElementById('salesSearchInput');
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
        if (e.target.id === 'salesSearchInput') {
            clearTimeout(form.searchTimeout);
            form.searchTimeout = setTimeout(updateResults, 300);
        }
    });
})();
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
