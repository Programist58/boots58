<?php
session_start();
require 'db.php';

// ОПРЕДЕЛЯЕМ РЕЖИМ РАБОТЫ (Действие)
$action = isset($_GET['action']) ? $_GET['action'] : 'search';

// ==========================================
// 1. ПОДПРОГРАММА: УДАЛЕНИЕ ТОВАРA (Мягкое)
// ==========================================
if ($action === 'delete') {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'seller') {
        header('Location: index.php');
        exit();
    }

    if (isset($_GET['id'])) {
        $product_id = $_GET['id'];
        $seller_id = $_SESSION['user_id'];

        $stmt = $pdo->prepare("UPDATE products SET is_active = 0 WHERE id = ? AND seller_id = ?");
        $stmt->execute([$product_id, $seller_id]);

        header('Location: seller.php?deleted=1');
        exit();
    } else {
        header('Location: seller.php');
        exit();
    }
}

// ==========================================
// ПОДГОТОВКА ДАННЫХ ДЛЯ ОТОБРАЖЕНИЯ ИНТЕРФЕЙСА
// ==========================================

// Получаем избранное текущего пользователя (нужно и для поиска, и для списка избранного)
$user_favs = [];
if (isset($_SESSION['user_id'])) {
    $fav_query = $pdo->prepare("SELECT product_id FROM favorites WHERE user_id = ?");
    $fav_query->execute([$_SESSION['user_id']]);
    $user_favs = $fav_query->fetchAll(PDO::FETCH_COLUMN);
}

$favorite_url = isset($_SESSION['user_id']) ? 'add_to_favorites.php' : 'vhod.php';
$results = [];
$page_title = '';

// ==========================================
// 2. РЕЖИМ: СПИСОК ИЗБРАННОГО
// ==========================================
if ($action === 'favorites') {
    if (!isset($_SESSION['user_id'])) {
        header('Location: vhod.php');
        exit();
    }

    $user_id = $_SESSION['user_id'];
    $page_title = 'Моё Избранное';

    // Получаем товары в избранном с поддержкой дополнительных картинок
    $sql = "SELECT p.*, 
            (SELECT GROUP_CONCAT(image_path SEPARATOR '|') FROM product_images WHERE product_id = p.id) as extra_images
            FROM products p 
            JOIN favorites f ON p.id = f.product_id 
            WHERE f.user_id = ? AND p.is_active = 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user_id]);
    $results = $stmt->fetchAll();

// ==========================================
// 3. РЕЖИМ по умолчанию: ПОИСК / ВСЕ ТОВАРЫ
// ==========================================
} else {
    $searchQuery = isset($_GET['query']) ? trim($_GET['query']) : '';
    $page_title = 'Результаты поиска: «' . ($searchQuery ?: 'Все товары') . '»';

    if (!empty($searchQuery)) {
        $words = preg_split('/\s+/', $searchQuery);
        $conditions = [];
        $params = [];
        
        foreach ($words as $word) {
            if (strlen($word) > 0) {
                $conditions[] = "(name LIKE ? OR description LIKE ?)";
                $params[] = "%$word%";
                $params[] = "%$word%";
            }
        }
        
        if (count($conditions) > 0) {
            $sql = "SELECT p.*, 
                    (SELECT GROUP_CONCAT(image_path SEPARATOR '|') FROM product_images WHERE product_id = p.id) as extra_images
                    FROM products p 
                    WHERE p.is_active = 1 
                    AND (" . implode(" AND ", $conditions) . ")
                    ORDER BY p.id DESC";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $results = $stmt->fetchAll();
        } else {
            $sql = "SELECT p.*, 
                    (SELECT GROUP_CONCAT(image_path SEPARATOR '|') FROM product_images WHERE product_id = p.id) as extra_images
                    FROM products p 
                    WHERE p.is_active = 1 
                    ORDER BY p.id DESC";
            $stmt = $pdo->query($sql);
            $results = $stmt->fetchAll();
        }
    } else {
        $sql = "SELECT p.*, 
                (SELECT GROUP_CONCAT(image_path SEPARATOR '|') FROM product_images WHERE product_id = p.id) as extra_images
                FROM products p 
                WHERE p.is_active = 1 
                ORDER BY p.id DESC";
        $stmt = $pdo->query($sql);
        $results = $stmt->fetchAll();
    }
}
?>

<?php include('header.php'); ?>

<link rel="stylesheet" href="assets/style.css">

<main class="container">
    <h1 class="section-title">
        <?php echo htmlspecialchars($page_title); ?>
    </h1>
    
    <?php if (count($results) > 0): ?>
        <?php if ($action === 'search' && !empty($searchQuery)): ?>
            <p style="text-align: center; margin-bottom: 30px; color: #666;">
                Найдено товаров: <?php echo count($results); ?>
            </p>
        <?php endif; ?>

        <div class="products-grid">
            <?php foreach ($results as $row): 
                // Подготавливаем массив всех изображений
                $all_images = [$row['image']];
                if (!empty($row['extra_images'])) {
                    $extra = explode('|', $row['extra_images']);
                    $all_images = array_merge($all_images, $extra);
                }
                $all_images = array_filter($all_images);
            ?>
                <div class="product-card">
                    <div class="product-image">
                        <?php if (!empty($row['image'])): ?>
                            <img src="assets/img/<?php echo htmlspecialchars($row['image']); ?>" alt="<?php echo htmlspecialchars($row['name']); ?>">
                        <?php else: ?>
                            <div style="padding: 50px; text-align: center; color: #ccc;">Нет фото</div>
                        <?php endif; ?>
                    </div>
                    
                    <h3 class="product-name"><?php echo htmlspecialchars($row['name']); ?></h3>
                    <p class="product-price"><?php echo number_format($row['price'], 0, '', ' '); ?> ₽</p>
                    
                    <div class="product-actions">
                        <button class="buy-button" onclick='openModal(<?php echo json_encode($row, JSON_UNESCAPED_UNICODE); ?>, <?php echo json_encode($all_images); ?>)'>
                            Заказать
                        </button>
                        
                        <?php 
                            $is_fav = in_array($row['id'], $user_favs);
                            $fav_class = $is_fav ? 'favorite-btn active-love' : 'favorite-btn';
                            // Если мы в режиме избранного, кнопка ведет обратно на удаление, если в поиске — на переключение
                        ?>
                        <a href="<?php echo $favorite_url; ?>?id=<?php echo $row['id']; ?>" class="<?php echo $fav_class; ?>" title="В избранное">
                            ❤
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div style="text-align: center; padding: 60px 20px; background: white; border-radius: 12px;">
            <?php if ($action === 'favorites'): ?>
                <h3 style="font-size: 24px; color: #333; margin-bottom: 10px;">💔 В избранном пусто</h3>
                <p style="color: #666;">Вы еще не добавили ни одного товара в свой список желаний.</p>
            <?php else: ?>
                <h3 style="font-size: 24px; color: #333; margin-bottom: 10px;">😕 Ничего не найдено</h3>
                <p style="color: #666;">По запросу "<?php echo htmlspecialchars($searchQuery); ?>" ничего не найдено</p>
            <?php endif; ?>
            <a href="index.php" style="display: inline-block; margin-top: 20px; color: #005f96; text-decoration: none;">← Вернуться на главную</a>
        </div>
    <?php endif; ?>
</main>

<div id="productModal" class="modal-overlay" style="display:none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 9999; justify-content: center; align-items: center;">
    <div class="modal-content" style="background: #fff; padding: 25px; border-radius: 15px; width: 90%; max-width: 500px; position: relative;">
        <span class="close-modal" onclick="closeModal()" style="position: absolute; right: 15px; top: 10px; font-size: 30px; cursor: pointer;">&times;</span>
        
        <div class="modal-slider" style="position: relative; text-align: center; margin-bottom: 20px;">
            <button onclick="prevSlide()" id="prevBtn" style="position: absolute; left: 0; top: 50%; transform: translateY(-50%); background: rgba(0,0,0,0.5); color: #fff; border: none; padding: 10px; border-radius: 0 5px 5px 0; cursor: pointer; z-index: 10;">❮</button>
            <img id="sliderImg" src="" style="width: 100%; height: 300px; object-fit: contain; border-radius: 10px;">
            <button onclick="nextSlide()" id="nextBtn" style="position: absolute; right: 0; top: 50%; transform: translateY(-50%); background: rgba(0,0,0,0.5); color: #fff; border: none; padding: 10px; border-radius: 5px 0 0 5px; cursor: pointer; z-index: 10;">❯</button>
            <div id="imageCounter" style="margin-top: 5px; font-size: 12px; color: #888;"></div>
        </div>

        <div id="modalData"></div>
    </div>
</div>

<script>
let currentImages = [];
let currentIdx = 0;

function openModal(product, images) {
    const modal = document.getElementById('productModal');
    const container = document.getElementById('modalData');
    
    currentImages = images;
    currentIdx = 0;
    
    updateSlider();

    container.innerHTML = `
        <h2 style="margin-top:0;">${product.name}</h2>
        <p style="margin: 10px 0;"><strong>Материал:</strong> ${product.material || 'Не указан'}</p>
        <p style="color: #666; font-size: 0.9rem;">${product.description || 'Описание отсутствует'}</p>
        <p class="product-price" style="font-size: 1.5rem; margin: 15px 0;">${new Intl.NumberFormat('ru-RU').format(product.price)} ₽</p>
        <a href="add_to_cart.php?id=${product.id}" class="btn btn--primary btn--block" style="text-decoration:none; display:block; text-align:center; padding: 12px; background: #000; color: #fff; border-radius: 8px;">
            Добавить в корзину
        </a>
    `;
    modal.style.display = 'flex';
}

function updateSlider() {
    const img = document.getElementById('sliderImg');
    const counter = document.getElementById('imageCounter');
    const prevBtn = document.getElementById('prevBtn');
    const nextBtn = document.getElementById('nextBtn');

    if (currentImages.length > 0 && currentImages[currentIdx]) {
        img.src = 'assets/img/' + currentImages[currentIdx];
    }
    counter.innerText = `${currentIdx + 1} / ${currentImages.length}`;

    if (currentImages.length <= 1) {
        prevBtn.style.display = 'none';
        nextBtn.style.display = 'none';
    } else {
        prevBtn.style.display = 'block';
        nextBtn.style.display = 'block';
    }
}

function nextSlide() {
    currentIdx = (currentIdx + 1) % currentImages.length;
    updateSlider();
}

function prevSlide() {
    currentIdx = (currentIdx - 1 + currentImages.length) % currentImages.length;
    updateSlider();
}

function closeModal() {
    document.getElementById('productModal').style.display = 'none';
}

window.onclick = function(event) {
    const modal = document.getElementById('productModal');
    if (event.target == modal) {
        closeModal();
    }
}
</script>

<?php $pdo = null; // Корректное закрытие PDO соединения ?>