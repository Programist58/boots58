<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: vhod.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($product_id > 0) {
    // Считаем общее число товаров в корзине на текущий момент
    $count_stmt = $pdo->prepare("SELECT SUM(quantity) FROM cart WHERE user_id = ?");
    $count_stmt->execute([$user_id]);
    $total_items = (int)$count_stmt->fetchColumn();
    
    if ($total_items >= 25) {
        // Если лимит в 25 штук уже превышен — перенаправляем с уведомлением в GET
        header('Location: cart.php?add_id=error');
        exit();
    }
    
    // Проверяем, лежит ли уже ТОЧНО ТАКОЙ ЖЕ товар в корзине
    $check_stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
    $check_stmt->execute([$user_id, $product_id]);
    $existing_item = $check_stmt->fetch();
    
    if ($existing_item) {
        // Если есть — просто прибавляем единицу к количеству
        $update_stmt = $pdo->prepare("UPDATE cart SET quantity = quantity + 1 WHERE id = ?");
        $update_stmt->execute([$existing_item['id']]);
    } else {
        // Если нет — вставляем новую запись
        $add_stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, 1)");
        $add_stmt->execute([$user_id, $product_id]);
    }
}

header('Location: cart.php');
exit();