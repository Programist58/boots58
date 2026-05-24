<?php
session_start();
require 'db.php'; // Подключаем базу данных

$error_message = '';

// Проверяем, если форма была отправлена
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login']);
    $password = $_POST['password'];

    // 1. Ищем пользователя по логину
    $stmt = $pdo->prepare("SELECT * FROM users WHERE login = ?");
    $stmt->execute([$login]);
    $user = $stmt->fetch();

    // 2. Проверяем существование пользователя и совпадение пароля
    if ($user && $password == $user['password']) {
        
        // 3. Записываем основные данные в сессию
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['fio'] = $user['fio'];
        
        // 4. Получаем название роли (admin, seller, user)
        $role_stmt = $pdo->prepare("SELECT role_name FROM roles WHERE id = ?");
        $role_stmt->execute([$user['role_id']]);
        $role_name = $role_stmt->fetchColumn();
        
        $_SESSION['role'] = $role_name;

        // 5. Перенаправляем на главную
        header('Location: index.php');
        exit();
    } else {
        // Если данные неверны, записываем ошибку для вывода в шаблоне
        $error_message = 'Неверный логин или пароль!';
    }
}

// Если перешли с ошибкой через старый GET-параметр ?error=1
if (isset($_GET['error']) && $_GET['error'] == 1) {
    $error_message = 'Неверный логин или пароль!';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Boot's — Магазин обуви</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

    <?php include('header.php'); ?>

    <main class="auth-page">
        <div class="container">
            <div class="auth-card">
                <h1 class="auth-title">
                    <i class="fas fa-sign-in-alt"></i> Вход в профиль
                </h1>
                
                <?php if (!empty($error_message)): ?>
                    <div style="background-color: #f8d7da; color: #721c24; padding: 12px; border-radius: 8px; text-align: center; margin-bottom: 20px; border: 1px solid #f5c6cb;">
                        <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>
                
                <form action="" method="POST" class="auth-form">
                    <div class="form-group">
                        <label for="login" class="form-label">Логин</label>
                        <input type="text" id="login" name="login" class="form-input" required placeholder="Введите ваш логин" value="<?php echo isset($login) ? htmlspecialchars($login) : ''; ?>">
                        <i class="fas fa-user form-icon"></i>
                    </div>
                    
                    <div class="form-group">
                        <label for="password" class="form-label">Пароль</label>
                        <input type="password" id="password" name="password" class="form-input" required placeholder="Введите ваш пароль">
                        <i class="fas fa-lock form-icon"></i>
                    </div>
                    
                    <div class="form-options">
                        <label class="remember-me">
                            <input type="checkbox" name="remember"> Запомнить меня
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn--primary btn--block">
                        <i class="fas fa-sign-in-alt"></i> Войти
                    </button>
                    
                    <div class="auth-divider">
                        <span>или</span>
                    </div>
                    
                    <a href="reg.php" class="btn btn--outline btn--block">
                        <i class="fas fa-user-plus"></i> Зарегистрироваться
                    </a>
                </form>
            </div>
        </div>
    </main>
    
</body>
</html>