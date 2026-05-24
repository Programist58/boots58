<?php
session_start();
require 'db.php';

// Проверяем, авторизован ли пользователь
if (!isset($_SESSION['user_id'])) {
    header('Location: vhod.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Определяем, какое действие нужно выполнить
$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {
    
    // ==========================================
    // 1. ИЗБРАННОЕ (Переключение: добавить/удалить)
    // ==========================================
    case 'favorite':
        if (!isset($_GET['id'])) {
            header('Location: index.php');
            exit();
        }
        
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
        $redirect = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'index.php';
        header('Location: ' . $redirect);
        exit();

    // ==========================================
    // 2. КОРЗИНА (Добавление товара)
    // ==========================================
    case 'cart':
        if (!isset($_GET['id'])) {
            header('Location: index.php');
            exit();
        }

        $product_id = (int)$_GET['id'];

        $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id) VALUES (?, ?)");
        $stmt->execute([$user_id, $product_id]);

        header('Location: cart.php'); // После добавления идем в корзину
        exit();

    // ==========================================
    // 3. ДОБАВЛЕНИЕ ТОВАРА (Только для продавцов)
    // ==========================================
    case 'add_product':
        // Проверка прав (только продавец)
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'seller') {
            die("Доступ запрещен");
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['p_name']);
            $price = (int)$_POST['p_price'];
            $material = trim($_POST['p_material']);
            $description = trim($_POST['p_desc']);

            // Работа с изображением
            $image_name = time() . '_' . $_FILES['p_image']['name'];
            $target = 'assets/img/' . $image_name;

            if (move_uploaded_file($_FILES['p_image']['tmp_name'], $target)) {
                $sql = "INSERT INTO products (name, price, image, material, description, seller_id) VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$name, $price, $image_name, $material, $description, $user_id]);

                header('Location: seller.php?success=1');
                exit();
            } else {
                echo "Ошибка при загрузке фото";
            }
        }
        break;

    // ==========================================
    // Если action не передан или не совпадает
    // ==========================================
    default:
        header('Location: index.php');
        exit();
}