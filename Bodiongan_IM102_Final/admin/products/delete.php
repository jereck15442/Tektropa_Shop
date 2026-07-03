<?php

require_once __DIR__ . '/../../auth/auth_check.php';
requireAdmin();

$id = $_GET['id'] ?? 0;

$stmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
$stmt->execute(['id' => $id]);

header('Location: index.php');
exit;
