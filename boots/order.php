<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: vhod.php');
    exit();
}

if (isset($_GET['id'])) {
    $user_id = $_SESSION['user_id'];
    $product_id = (int)$_GET['id'];

    $stmt = $pdo->prepare("INSERT INTO orders (user_id, product_id) VALUES (?, ?)");
    if ($stmt->execute([$user_id, $product_id])) {
        // Можно перенаправить на страницу с сообщением об успехе
        header('Location: index.php?ordered=success');
    }
}