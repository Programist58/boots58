<?php
session_start();
require 'db.php';

// Проверка прав (только продавец)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'seller') {
    die("Доступ запрещен");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['p_name']);
    $price = (int)$_POST['p_price'];
    $material = trim($_POST['p_material']);
    $description = trim($_POST['p_desc']);
    $seller_id = $_SESSION['user_id'];

    // Работа с изображением
    $image_name = time() . '_' . $_FILES['p_image']['name'];
    $target = 'assets/img/' . $image_name;

    if (move_uploaded_file($_FILES['p_image']['tmp_name'], $target)) {
        $sql = "INSERT INTO products (name, price, image, material, description, seller_id) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$name, $price, $image_name, $material, $description, $seller_id]);

        header('Location: seller.php?success=1');
    } else {
        echo "Ошибка при загрузке фото";
    }
}