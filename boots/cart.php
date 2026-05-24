<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) { 
    header('Location: vhod.php'); 
    exit(); 
}

$user_id = $_SESSION['user_id'];
$cart_error = "";

// Удаление товара из корзины полностью
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
    $stmt->execute([(int)$_GET['delete'], $user_id]);
    header('Location: cart.php');
    exit();
}

// Получаем сгруппированные товары в корзине пользователя с их количеством
$stmt = $pdo->prepare("
    SELECT c.id as cart_id, c.quantity, p.* FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?
    ORDER BY c.id DESC
");
$stmt->execute([$user_id]);
$items = $stmt->fetchAll();

// Подсчет общего количества товаров для проверки лимита (25 шт)
$total_quantity = 0;
$total_sum = 0;
foreach ($items as $item) {
    $total_quantity += $item['quantity'];
    $total_sum += ($item['price'] * $item['quantity']);
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Корзина — Boot's</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        /* Стили для кнопок изменения количества */
        .quantity-control {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #f1f1f1;
            padding: 5px 10px;
            border-radius: 20px;
        }
        .qty-btn {
            background: #fff;
            border: 1px solid #ccc;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            cursor: pointer;
            font-weight: bold;
            font-size: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: 0.2s;
            user-select: none;
        }
        .qty-btn:hover {
            background: #000;
            color: #fff;
            border-color: #000;
        }
        .qty-num {
            font-size: 16px;
            font-weight: bold;
            min-width: 20px;
            text-align: center;
        }
        .cart-item-row {
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            border-bottom: 1px solid #eee; 
            padding: 15px 0;
        }
    </style>
</head>
<body>
    <?php include('header.php'); ?>
    <main class="container">
        <h1 class="section-title">Ваша корзина (<span id="top-cart-count"><?php echo $total_quantity; ?></span> / 25)</h1>
        
        <div class="auth-card" style="max-width: 850px; margin: 0 auto;">
            <div id="cart-alert" style="display: none; background-color: #f8d7da; color: #721c24; padding: 12px; border-radius: 8px; text-align: center; margin-bottom: 20px; border: 1px solid #f5c6cb; font-weight: bold;"></div>

            <?php if ($items): ?>
                <div id="cart-items-container">
                    <?php foreach ($items as $item): ?>
                        <div class="cart-item-row" id="row-<?php echo $item['cart_id']; ?>">
                            <img src="assets/img/<?php echo htmlspecialchars($item['image']); ?>" width="80" style="border-radius: 8px; object-fit: cover;">
                            
                            <div style="flex-grow: 1; margin-left: 20px;">
                                <strong style="font-size: 1.1rem;"><?php echo htmlspecialchars($item['name']); ?></strong>
                                <p style="color: #666; margin-top: 5px; font-size: 0.95rem;">
                                    <span class="single-price" data-price="<?php echo $item['price']; ?>"><?php echo number_format($item['price'], 0, '', ' '); ?></span> ₽ / шт.
                                </p>
                            </div>

                            <div style="margin-right: 30px;">
                                <div class="quantity-control">
                                    <button class="qty-btn" onclick="changeQuantity(<?php echo $item['cart_id']; ?>, -1)">-</button>
                                    <span class="qty-num" id="qty-<?php echo $item['cart_id']; ?>"><?php echo $item['quantity']; ?></span>
                                    <button class="qty-btn" onclick="changeQuantity(<?php echo $item['cart_id']; ?>, 1)">+</button>
                                </div>
                            </div>

                            <div style="min-width: 100px; text-align: right; margin-right: 20px;">
                                <strong style="font-size: 1.1rem;" id="item-total-<?php echo $item['cart_id']; ?>">
                                    <?php echo number_format($item['price'] * $item['quantity'], 0, '', ' '); ?> ₽
                                </strong>
                            </div>

                            <a href="cart.php?delete=<?php echo $item['cart_id']; ?>" style="color: #ff4757; text-decoration: none; font-weight: bold;" onclick="return confirm('Удалить товар?')">Удалить</a>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 25px; padding-top: 15px; border-top: 2px solid #333;">
                    <span style="font-size: 1.3rem; font-weight: bold;">Итого к оплате:</span>
                    <span style="font-size: 1.6rem; font-weight: bold; color: #005f96;"><span id="cart-final-sum"><?php echo number_format($total_sum, 0, '', ' '); ?></span> ₽</span>
                </div>

                <div style="margin-top: 30px; text-align: right;">
                    <a href="checkout.php" class="btn btn--primary" style="display: inline-block; padding: 12px 30px; text-decoration: none;">
                        Оформить заказ
                    </a>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 40px 0;">
                    <p style="color: #777; font-size: 1.2rem;">Ваша корзина пока пуста.</p>
                    <a href="index.php" class="btn btn--outline" style="display: inline-block; margin-top: 15px; text-decoration: none;">Перейти к выбору обуви</a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
    function changeQuantity(cartId, change) {
        const alertBox = document.getElementById('cart-alert');
        alertBox.style.display = 'none'; // Скрываем прошлые ошибки

        // Отправляем асинхронный запрос на сервер
        fetch('update_cart_quantity.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `cart_id=${cartId}&change=${change}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (data.action === 'deleted') {
                    // Если уменьшили до 0 — плавно удаляем строку товара из DOM
                    document.getElementById(`row-${cartId}`).remove();
                    if (data.total_quantity === 0) {
                        location.reload(); // Перезагружаем, чтобы показать «Корзина пуста»
                    }
                } else {
                    // Обновляем число количества на экране
                    document.getElementById(`qty-${cartId}`).innerText = data.item_quantity;
                    // Обновляем общую стоимость этой позиции
                    document.getElementById(`item-total-${cartId}`).innerText = data.item_total_price.toLocaleString('ru-RU') + ' ₽';
                }

                // Обновляем глобальные счетчики на странице
                document.getElementById('top-cart-count').innerText = data.total_quantity;
                document.getElementById('cart-final-sum').innerText = data.total_sum.toLocaleString('ru-RU');
            } else {
                // Если сработал лимит на 25 товаров — выводим красивую ошибку
                alertBox.innerText = data.error;
                alertBox.style.display = 'block';
            }
        })
        .catch(error => console.error('Ошибка:', error));
    }
    </script>
</body>
</html>