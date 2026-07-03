<?php

require_once __DIR__ . '/../auth/auth_check.php';

$id = $_GET['id'] ?? 0;

if (!isAdmin()) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('DELETE FROM transactions WHERE id = :id');
$stmt->execute(['id' => $id]);

header('Location: index.php');
exit;
