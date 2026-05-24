<?php
session_start();
require 'db.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'seller') {
    header('Location: index.php');
    exit();
}

$seller_id = $_SESSION['user_id'];
$message = "";

// --- ЛОГИКА ДОБАВЛЕНИЯ БАННЕРА В СЛАЙДЕР ---
if (isset($_POST['add_banner'])) {
    $title = trim($_POST['banner_title']);
    
    if (isset($_FILES['banner_img']) && $_FILES['banner_img']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['banner_img']['tmp_name'];
        $fileName = $_FILES['banner_img']['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        $newFileName = 'banner_' . time() . '.' . $fileExtension;
        $uploadFileDir = 'assets/img/';
        $dest_path = $uploadFileDir . $newFileName;
        
        if (move_uploaded_file($fileTmpPath, $dest_path)) {
            $stmt = $pdo->prepare("INSERT INTO banner_slider (image_path, title) VALUES (?, ?)");
            $stmt->execute([$newFileName, $title]);
            $message = "<p style='color: green;'>Баннер успешно добавлен на главную!</p>";
        } else {
            $message = "<p style='color: red;'>Ошибка при сохранении файла баннера.</p>";
        }
    } else {
        $message = "<p style='color: red;'>Пожалуйста, выберите изображение для баннера.</p>";
    }
}

// --- ЛОГИКА УДАЛЕНИЯ БАННЕРА ИЗ СЛАЙДЕРА ---
if (isset($_GET['delete_banner'])) {
    $banner_id = (int)$_GET['delete_banner'];
    $stmt = $pdo->prepare("SELECT image_path FROM banner_slider WHERE id = ?");
    $stmt->execute([$banner_id]);
    $banner = $stmt->fetch();
    
    if ($banner) {
        @unlink('assets/img/' . $banner['image_path']);
        $pdo->prepare("DELETE FROM banner_slider WHERE id = ?")->execute([$banner_id]);
        $message = "<p style='color: green;'>Баннер удален.</p>";
    }
}

// --- СТАРЫЙ ФУНКЦИОНАЛ ПРОДАВЦА (Удаление доп. фото) ---
if (isset($_GET['delete_extra_img'])) {
    $img_id = $_GET['delete_extra_img'];
    $stmt = $pdo->prepare("SELECT pi.image_path FROM product_images pi JOIN products p ON pi.product_id = p.id WHERE pi.id = ? AND p.seller_id = ?");
    $stmt->execute([$img_id, $seller_id]);
    $img = $stmt->fetch();
    if ($img) {
        @unlink('assets/img/' . $img['image_path']);
        $pdo->prepare("DELETE FROM product_images WHERE id = ?")->execute([$img_id]);
        $message = "Дополнительное фото удалено.";
    }
}

// --- ЛОГИКА ОБНОВЛЕНИЯ И ДОБАВЛЕНИЯ ТОВАРОВ ---
if (isset($_POST['update_product'])) {
    $p_id = $_POST['p_id'];
    $p_name = $_POST['p_name'];
    $p_price = $_POST['p_price'];
    $p_desc = $_POST['p_desc'];
    
    $stmt = $pdo->prepare("UPDATE products SET name = ?, price = ?, description = ? WHERE id = ? AND seller_id = ?");
    $stmt->execute([$p_name, $p_price, $p_desc, $p_id, $seller_id]);
    $message = "Товар обновлен!";
}

if (isset($_POST['add_product'])) {
    $p_name = $_POST['p_name'];
    $p_price = $_POST['p_price'];
    $p_desc = $_POST['p_desc'];
    
    // Загрузка главного фото
    $main_image = '';
    if (isset($_FILES['p_img']) && $_FILES['p_img']['error'] === UPLOAD_ERR_OK) {
        $main_image = time() . '_' . $_FILES['p_img']['name'];
        move_uploaded_file($_FILES['p_img']['tmp_name'], 'assets/img/' . $main_image);
    }
    
    $stmt = $pdo->prepare("INSERT INTO products (name, price, description, image, seller_id, is_active) VALUES (?, ?, ?, ?, ?, 1)");
    $stmt->execute([$p_name, $p_price, $p_desc, $main_image, $seller_id]);
    $new_product_id = $pdo->lastInsertId();
    
    // Загрузка дополнительных фото
    if (isset($_FILES['p_extra_imgs'])) {
        foreach ($_FILES['p_extra_imgs']['tmp_name'] as $key => $tmp_name) {
            if ($_FILES['p_extra_imgs']['error'][$key] === UPLOAD_ERR_OK) {
                $extra_name = time() . '_extra_' . $_FILES['p_extra_imgs']['name'][$key];
                if (move_uploaded_file($tmp_name, 'assets/img/' . $extra_name)) {
                    $pdo->prepare("INSERT INTO product_images (product_id, image_path) VALUES (?, ?)")->execute([$new_product_id, $extra_name]);
                }
            }
        }
    }
    $message = "Товар успешно добавлен!";
}

// Изменение товара (получение данных для формы)
$edit_product = null;
if (isset($_GET['edit_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND seller_id = ?");
    $stmt->execute([(int)$_GET['edit_id'], $seller_id]);
    $edit_product = $stmt->fetch();
}

// Получаем все товары продавца
$stmt = $pdo->prepare("SELECT * FROM products WHERE seller_id = ? AND is_active = 1 ORDER BY id DESC");
$stmt->execute([$seller_id]);

// Получаем баннеры для таблицы
$banners_list = $pdo->query("SELECT * FROM banner_slider ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Панель продавца — Boot's</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <?php include('header.php'); ?>
    
    <main class="container">
        <h1 class="section-title">Управление магазином</h1>
        <?php echo $message; ?>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; align-items: start;">
            
            <section class="auth-card" style="max-width: 100%;">
                <h2 class="auth-title"><?php echo $edit_product ? 'Редактировать товар' : 'Добавить товар'; ?></h2>
                <form action="seller.php" method="POST" enctype="multipart/form-data" class="auth-form">
                    <?php if ($edit_product): ?>
                        <input type="hidden" name="p_id" value="<?php echo $edit_product['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label class="form-label">Название обуви</label>
                        <input type="text" name="p_name" class="form-input" required value="<?php echo $edit_product ? htmlspecialchars($edit_product['name']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Цена (₽)</label>
                        <input type="number" name="p_price" class="form-input" required value="<?php echo $edit_product ? $edit_product['price'] : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Описание</label>
                        <textarea name="p_desc" class="form-input" style="height: 80px; resize: none;"><?php echo $edit_product ? htmlspecialchars($edit_product['description']) : ''; ?></textarea>
                    </div>
                    
                    <?php if (!$edit_product): ?>
                        <div class="form-group">
                            <label class="form-label">Главное фото</label>
                            <input type="file" name="p_img" accept="image/*" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Дополнительные фото (можно несколько)</label>
                            <input type="file" name="p_extra_imgs[]" accept="image/*" multiple>
                        </div>
                        <button type="submit" name="add_product" class="btn btn--primary btn--block">Выставить на продажу</button>
                    <?php else: ?>
                        <button type="submit" name="update_product" class="btn btn--primary btn--block">Сохранить изменения</button>
                        <a href="seller.php" class="btn btn--outline btn--block" style="text-align:center; text-decoration:none; line-height:40px;">Отмена</a>
                    <?php endif; ?>
                </form>
            </section>

            <section class="auth-card" style="max-width: 100%;">
                <h2 class="auth-title">Управление рекламным слайдером</h2>
                <form action="seller.php" method="POST" enctype="multipart/form-data" class="auth-form" style="margin-bottom: 20px; background: #f9f9f9; padding: 15px; border-radius: 8px;">
                    <div class="form-group">
                        <label class="form-label">Фото для фотоленты (1200x350 рекомендуемое)</label>
                        <input type="file" name="banner_img" accept="image/*" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Текст на баннере (необязательно)</label>
                        <input type="text" name="banner_title" class="form-input" placeholder="Например: Новая коллекция SABER">
                    </div>
                    <button type="submit" name="add_banner" class="btn btn--primary btn--block" style="background: #28a745;">Загрузить в слайдер</button>
                </form>

                <h3 style="margin-bottom: 10px;">Текущие баннеры в ленте:</h3>
                <table class="admin-table" style="width: 100%;">
                    <thead>
                        <tr>
                            <th>Фото</th>
                            <th>Текст</th>
                            <th>Действие</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($banners_list) > 0): ?>
                            <?php foreach ($banners_list as $b): ?>
                                <tr>
                                    <td><img src="assets/img/<?php echo $b['image_path']; ?>" width="80" style="border-radius:4px;"></td>
                                    <td style="font-size:12px;"><?php echo htmlspecialchars($b['title']); ?></td>
                                    <td>
                                        <a href="seller.php?delete_banner=<?php echo $b['id']; ?>" style="color: red; font-weight: bold; text-decoration: none;" onclick="return confirm('Удалить этот баннер?')">❌</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="3" style="text-align:center; color:#888;">Нет загруженных баннеров</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>
        </div>

        <section class="auth-card" style="max-width: 100%; margin-top: 20px;">
            <h2 class="auth-title">Активные объявления</h2>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Фото</th>
                        <th>Название</th>
                        <th>Цена</th>
                        <th>Действие</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $stmt->fetch()): ?>
                    <tr>
                        <td><img src="assets/img/<?php echo $row['image']; ?>" width="50"></td>
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td><?php echo number_format($row['price'], 0, '', ' '); ?> ₽</td>
                        <td>
                            <a href="seller.php?edit_id=<?php echo $row['id']; ?>" style="color: blue;">Изменить</a> |
                            <a href="delete_product.php?id=<?php echo $row['id']; ?>" style="color: red;" onclick="return confirm('Удалить этот товар?')">Удалить</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </section>
    </main>
</body>
</html>