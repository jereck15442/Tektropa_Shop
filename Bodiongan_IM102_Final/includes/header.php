<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$currentPage = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tektropa Shop</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/Bodiongan_IM102_Final/assets/css/style.css">
</head>

<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">
                <a href="/Bodiongan_IM102_Final/index.php">Tektropa Shop</a>
            </div>
            <button class="nav-toggle" aria-label="Toggle navigation" onclick="this.nextElementSibling.classList.toggle('is-open')">&#9776;</button>
            <div class="nav-menu">
                <?php if (isset($_SESSION['role'])): ?>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <a href="/Bodiongan_IM102_Final/admin/dashboard.php" class="nav-link">Dashboard</a>
                        <a href="/Bodiongan_IM102_Final/admin/products/index.php" class="nav-link">Products</a>
                        <a href="/Bodiongan_IM102_Final/admin/users/index.php" class="nav-link">Users</a>
                    <?php else: ?>
                        <a href="/Bodiongan_IM102_Final/staff/dashboard.php" class="nav-link">Dashboard</a>
                        <a href="/Bodiongan_IM102_Final/staff/products/index.php" class="nav-link">Products</a>
                    <?php endif; ?>
                    <a href="/Bodiongan_IM102_Final/report.php" class="nav-link">Report</a>
                    <a href="/Bodiongan_IM102_Final/sales/index.php" class="nav-link">Sales</a>
                    <span class="nav-user">👤 <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                        (<?php echo $_SESSION['role']; ?>)</span>
                    <a href="/Bodiongan_IM102_Final/auth/logout.php" class="nav-link nav-logout">Logout</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    <main class="main-container">