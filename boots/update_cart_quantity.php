<?php
// Очищаем буфер вывода, чтобы никакие случайные Warning-и от PHP не попали в JSON-ответ
ob_start();

session_start();
require 'db.php';

// Принудительно устанавливаем заголовок JSON
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Пользователь не авторизован']);
    exit();
}

$user_id = $_SESSION['user_id'];
$cart_id = isset($_POST['cart_id']) ? (int)$_POST['cart_id'] : 0;
$change = isset($_POST['change']) ? (int)$_POST['change'] : 0;

if ($cart_id <= 0 || ($change !== 1 && $change !== -1)) {
    echo json_encode(['success' => false, 'error' => 'Неверные параметры запроса']);
    exit();
}

try {
    // Получаем текущие данные этой записи в корзине
    $stmt = $pdo->prepare("SELECT c.*, p.price FROM cart c JOIN products p ON c.product_id = p.id WHERE c.id = ? AND c.user_id = ?");
    $stmt->execute([$cart_id, $user_id]);
    $current_item = $stmt->fetch();

    if (!$current_item) {
        echo json_encode(['success' => false, 'error' => 'Товар не найден в корзине']);
        exit();
    }

    // Считаем текущее ОБЩЕЕ число товаров у пользователя во ВСЕЙ корзине
    $total_qty_stmt = $pdo->prepare("SELECT SUM(quantity) FROM cart WHERE user_id = ?");
    $total_qty_stmt->execute([$user_id]);
    $total_quantity = (int)$total_qty_stmt->fetchColumn();

    $new_item_quantity = $current_item['quantity'] + $change;

    // ПРОВЕРКА ЛИМИТОВ
    if ($change === 1 && $total_quantity >= 25) {
        echo json_encode(['success' => false, 'error' => 'Нельзя добавить больше 25 товаров в корзину!']);
        exit();
    }

    $action = 'updated';

    if ($new_item_quantity <= 0) {
        // Если количество упало до нуля — удаляем товар
        $delete_stmt = $pdo->prepare("DELETE FROM cart WHERE id = ?");
        $delete_stmt->execute([$cart_id]);
        $action = 'deleted';
        $new_item_quantity = 0;
    } else {
        // Обновляем количество в БД
        $update_stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
        $update_stmt->execute([$new_item_quantity, $cart_id]);
    }

    // Пересчитываем новые финальные значения для всей корзины
    $recalc_stmt = $pdo->prepare("
        SELECT c.quantity, p.price 
        FROM cart c 
        JOIN products p ON c.product_id = p.id 
        WHERE c.user_id = ?
    ");
    $recalc_stmt->execute([$user_id]);
    $all_items = $recalc_stmt->fetchAll();

    $final_total_quantity = 0;
    $final_total_sum = 0;
    foreach ($all_items as $item) {
        $final_total_quantity += $item['quantity'];
        $final_total_sum += ($item['price'] * $item['quantity']);
    }

    // Очищаем буфер вывода (если туда попал PHP Warning, он сотрется)
    ob_end_clean();

    // Отправляем чистый ответ JavaScript'у
    echo json_encode([
        'success' => true,
        'action' => $action,
        'item_quantity' => $new_item_quantity,
        'item_total_price' => $new_item_quantity * $current_item['price'],
        'total_quantity' => $final_total_quantity,
        'total_sum' => $final_total_sum
    ]);
    exit();

} catch (Exception $e) {
    ob_end_clean();
    echo json_encode(['success' => false, 'error' => 'Ошибка базы данных: ' . $e->getMessage()]);
    exit();
}