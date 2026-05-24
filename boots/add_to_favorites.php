<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['id'])) {
    header('Location: vhod.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$product_id = (int)$_GET['id'];

// Проверяем, есть ли уже этот товар в избранном
$check = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND product_id = ?");
$check->execute([$user_id, $product_id]);

if ($check->fetch()) {
    // Если есть — удаляем
    $sql = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND product_id = ?");
    $sql->execute([$user_id, $product_id]);
} else {
    // Если нет — добавляем
    $sql = $pdo->prepare("INSERT INTO favorites (user_id, product_id) VALUES (?, ?)");
    $sql->execute([$user_id, $product_id]);
}

// Возвращаемся обратно на ту страницу, откуда пришли
header('Location: ' . $_SERVER['HTTP_REFERER']);
exit();