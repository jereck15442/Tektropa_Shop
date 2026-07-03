<?php

require_once __DIR__ . '/../../auth/auth_check.php';
requireAdmin();

$search = $_GET['search'] ?? '';

$perPage = 10;
$page = max(1, (int) ($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

if (!empty($search)) {
    $countSql = 'SELECT COUNT(*) FROM users WHERE username LIKE :search OR full_name LIKE :search2';
    $totalStmt = $pdo->prepare($countSql);
    $totalStmt->execute(['search' => "%$search%", 'search2' => "%$search%"]);
} else {
    $totalStmt = $pdo->query('SELECT COUNT(*) FROM users');
}
$totalUsers = (int) $totalStmt->fetchColumn();
$totalPages = (int) ceil($totalUsers / $perPage);

if (!empty($search)) {
    $stmt = $pdo->prepare('SELECT id, username, full_name, role, created_at FROM users WHERE username LIKE :search OR full_name LIKE :search2 ORDER BY created_at DESC LIMIT :limit OFFSET :offset');
    $stmt->bindValue(':search', "%$search%");
    $stmt->bindValue(':search2', "%$search%");
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
} else {
    $stmt = $pdo->prepare('SELECT id, username, full_name, role, created_at FROM users ORDER BY created_at DESC LIMIT :limit OFFSET :offset');
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
}
$users = $stmt->fetchAll();

if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest') {
    include __DIR__ . '/../../includes/header.php';
?>
    <div class="card">
        <div class="card-header">
            <h2>Manage Users</h2>
            <div class="toolbar-actions">
                <form method="GET" action="" class="search-bar" id="userSearchForm">
                    <input type="text" name="search" id="userSearchInput" placeholder="Search users..." value="<?php echo htmlspecialchars($search); ?>">
                </form>
                <a href="create.php" class="btn btn-sm btn-success">+ Add User</a>
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($users)): ?>
                <div class="empty-state"><p>No users found.</p></div>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Full Name</th>
                                <th>Role</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                    <td><span class="badge badge-<?php echo $user['role']; ?>"><?php echo ucfirst($user['role']); ?></span></td>
                                    <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <a href="edit.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-warning">Edit Role</a>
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
                <div class="page-info">Showing <?php echo number_format(min($offset + 1, $totalUsers)); ?>–<?php echo number_format(min($offset + $perPage, $totalUsers)); ?> of <?php echo number_format($totalUsers); ?> users</div>
                <div class="pagination-buttons">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>">&laquo; Prev</a>
                    <?php else: ?>
                        <span class="disabled">&laquo; Prev</span>
                    <?php endif; ?>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <?php if ($p === $page): ?>
                            <span class="active"><?php echo $p; ?></span>
                        <?php else: ?>
                            <a href="?page=<?php echo $p; ?>"><?php echo $p; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>">Next &raquo;</a>
                    <?php else: ?>
                        <span class="disabled">Next &raquo;</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
    <script>
        document.getElementById('userSearchForm').addEventListener('input', function(e) {
            if (e.target.id === 'userSearchInput') {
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
        <h2>Manage Users</h2>
        <div class="toolbar-actions">
            <form method="GET" action="" class="search-bar" id="userSearchForm">
                <input type="text" name="search" id="userSearchInput" placeholder="Search users..." value="<?php echo htmlspecialchars($search); ?>">
            </form>
            <a href="create.php" class="btn btn-sm btn-success">+ Add User</a>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($users)): ?>
            <div class="empty-state"><p>No users found.</p></div>
        <?php else: ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Full Name</th>
                            <th>Role</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                <td><span class="badge badge-<?php echo $user['role']; ?>"><?php echo ucfirst($user['role']); ?></span></td>
                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <a href="edit.php?id=<?php echo $user['id']; ?>" class="btn btn-sm btn-warning">Edit Role</a>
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
            <div class="page-info">Showing <?php echo number_format(min($offset + 1, $totalUsers)); ?>–<?php echo number_format(min($offset + $perPage, $totalUsers)); ?> of <?php echo number_format($totalUsers); ?> users</div>
            <div class="pagination-buttons">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>">&laquo; Prev</a>
                <?php else: ?>
                    <span class="disabled">&laquo; Prev</span>
                <?php endif; ?>
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <?php if ($p === $page): ?>
                        <span class="active"><?php echo $p; ?></span>
                    <?php else: ?>
                        <a href="?page=<?php echo $p; ?>"><?php echo $p; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?php echo $page + 1; ?>">Next &raquo;</a>
                <?php else: ?>
                    <span class="disabled">Next &raquo;</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>
<script>
(function() {
    const form = document.getElementById('userSearchForm');
    const input = document.getElementById('userSearchInput');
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
        if (e.target.id === 'userSearchInput') {
            clearTimeout(form.searchTimeout);
            form.searchTimeout = setTimeout(updateResults, 300);
        }
    });
})();
</script>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>