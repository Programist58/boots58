<?php
session_start();
require 'db.php';

// Если не авторизован — отправляем на вход
if (!isset($_SESSION['user_id'])) {
    header('Location: vhod.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Получаем товары, которые лайкнул именно этот пользователь
$sql = "SELECT p.* FROM products p 
        JOIN favorites f ON p.id = f.product_id 
        WHERE f.user_id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$user_id]);
$favorite_products = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Моё Избранное — Boot's</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <?php include('header.php'); ?>

    <main class="container">
        <h1 class="section-title">Моё Избранное</h1>

        <?php if (count($favorite_products) > 0): ?>
            <div class="products-grid">
                <?php foreach ($favorite_products as $row): ?>
                    <div class="product-card">
                        <div class="product-image" style="background-image: url('assets/img/<?php echo htmlspecialchars($row['image']); ?>'); background-size: cover; background-position: center;">
                        </div>
                        
                        <h3 class="product-name"><?php echo htmlspecialchars($row['name']); ?></h3>
                        <p class="product-price"><?php echo number_format($row['price'], 0, '', ' '); ?> ₽</p>
                        
                        <div class="product-actions">
                            <a href="order.php?id=<?php echo $row['id']; ?>" class="buy-button" style="text-decoration: none; text-align: center; line-height: 40px;">
                                Заказать
                            </a>
                            
                            <a href="add_to_favorites.php?id=<?php echo $row['id']; ?>" class="favorite-btn active-love" title="Удалить из избранного">
                                ❤
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div style="text-align: center; margin-top: 50px;">
                <p style="color: #666; font-size: 1.2rem;">В вашем списке избранного пока пусто.</p>
                <a href="index.php" class="btn btn--primary" style="display: inline-block; margin-top: 20px; text-decoration: none;">Перейти к покупкам</a>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>