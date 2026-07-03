<?php

session_start();

require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /Bodiongan_IM102_Final/auth/login.php');
    exit;
}

function isAdmin(): bool {
    return $_SESSION['role'] === 'admin';
}

function isStaff(): bool {
    return $_SESSION['role'] === 'staff';
}

function requireAdmin(): void {
    if (!isAdmin()) {
        header('Location: /Bodiongan_IM102_Final/staff/dashboard.php');
        exit;
    }
}
