<?php
session_start();
require 'db.php'; // Подключаем файл с настройками базы данных

// 1. Проверка: если пользователь не вошел, отправляем на страницу входа
if (!isset($_SESSION['user_id'])) {
    header('Location: vhod.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";

// 2. Обработка формы обновления данных
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $new_fio = trim($_POST['fio']);
    $new_phone = trim($_POST['phone']);

    if (!empty($new_fio)) {
        $update_stmt = $pdo->prepare("UPDATE users SET fio = ?, phone = ? WHERE id = ?");
        if ($update_stmt->execute([$new_fio, $new_phone, $user_id])) {
            $_SESSION['fio'] = $new_fio; // Обновляем имя в сессии для хедера
            $message = "<p style='color: green; margin-bottom: 15px;'>Данные успешно обновлены!</p>";
        }
    } else {
        $message = "<p style='color: red; margin-bottom: 15px;'>ФИО не может быть пустым</p>";
    }
}

// 3. Получаем актуальные данные пользователя из БД
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Личный кабинет — Boot's</title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

    <?php include('header.php'); ?>

    <main class="container" style="margin-top: 50px;">
        <div class="auth-card" style="margin: 0 auto;">
            <h1 class="auth-title">
                <i class="fas fa-user-circle"></i> Личный кабинет
            </h1>
            
            <?php echo $message; ?>

            <form action="myprofile.php" method="POST" class="auth-form">
                <div class="form-group">
                    <label class="form-label">Ваш логин (нельзя изменить)</label>
                    <input type="text" class="form-input" value="<?php echo htmlspecialchars($user['login']); ?>" disabled style="background: #eee;">
                </div>

                <div class="form-group">
                    <label for="fio" class="form-label">Фамилия Имя Отчество</label>
                    <input type="text" id="fio" name="fio" class="form-input" 
                           value="<?php echo htmlspecialchars($user['fio']); ?>" required>
                    <i class="fas fa-id-card form-icon"></i>
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">E-mail</label>
                    <input type="email" class="form-input" value="<?php echo htmlspecialchars($user['email']); ?>" disabled style="background: #eee;">
                    <i class="fas fa-envelope form-icon"></i>
                </div>

                <div class="form-group">
                    <label for="phone" class="form-label">Номер телефона</label>
                    <input type="text" id="phone" name="phone" class="form-input" 
                           value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="+7 (999) 000-00-00">
                    <i class="fas fa-phone form-icon"></i>
                </div>

                <div class="form-group">
                    <label class="form-label">Ваша роль</label>
                    <span class="role-badge <?php echo 'role-'.$_SESSION['role']; ?>">
                        <?php echo $_SESSION['role']; ?>
                    </span>
                </div>

                <button type="submit" name="update_profile" class="btn btn--primary btn--block">
                    <i class="fas fa-save"></i> Сохранить изменения
                </button>

                <div class="auth-divider" style="margin-top: 20px;"></div>
                
                <a href="logout.php" class="btn btn--outline btn--block" style="color: #ff4757; border-color: #ff4757;">
                    <i class="fas fa-sign-out-alt"></i> Выйти из аккаунта
                </a>
            </form>
        </div>
    </main>

</body>
</html> 