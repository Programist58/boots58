<?php
session_start();
require 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'seller') {
    header('Location: index.php');
    exit();
}

if (isset($_GET['id'])) {
    $product_id = $_GET['id'];
    $seller_id = $_SESSION['user_id'];

    // ВАЖНО: Здесь должен быть UPDATE, а не SELECT!
    $stmt = $pdo->prepare("UPDATE products SET is_active = 0 WHERE id = ? AND seller_id = ?");
    $stmt->execute([$product_id, $seller_id]);

    header('Location: seller.php?deleted=1');
    exit();
} else {
    header('Location: seller.php');
    exit();
}