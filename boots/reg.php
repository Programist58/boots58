<?php
session_start();
require 'db.php';

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fio = trim($_POST['fio']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone'] ?? '');
    $login = trim($_POST['login']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];

    // Валидация данных
    if ($password !== $confirmPassword) {
        $error_message = "Пароли не совпадают!";
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE login = ? OR email = ?");
        $check->execute([$login, $email]);
        if ($check->fetch()) {
            $error_message = "Пользователь с таким логином или почтой уже существует!";
        }
    }

    // Если ошибок нет, выполняем регистрацию
    if (empty($error_message)) {
        $sql = "INSERT INTO users (fio, email, phone, login, password, role_id) VALUES (?, ?, ?, ?, ?, 1)";
        $stmt = $pdo->prepare($sql);
        
        if ($stmt->execute([$fio, $email, $phone, $login, $password])) {
            
            // === ОТПРАВКА ПИСЬМА НА ПОЧТУ ===
            $to = $email;  // Отправляем пользователю
            $to_admin = 'Ramil.xan.1400@gmail.com';  // Отправляем вам
            
            $subject = "Добро пожаловать в Boot's!";
            
            // HTML письмо для пользователя
            $message_user = "
            <html>
            <head>
                <title>Добро пожаловать в Boot's</title>
                <meta charset='UTF-8'>
            </head>
            <body style='font-family: Arial, sans-serif;'>
                <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e0e0e0; border-radius: 10px;'>
                    <div style='text-align: center; margin-bottom: 20px;'>
                        <img src='http://localhost/boots/assets/img/kjuj.png' alt='Boots Logo' style='height: 80px;'>
                    </div>
                    <h2 style='color: #005f96; text-align: center;'>Добро пожаловать в Boot's!</h2>
                    <p>Здравствуйте, <strong>" . htmlspecialchars($fio) . "</strong>!</p>
                    <p>Спасибо, что присоединились к нашему магазину обуви <strong>Boot's</strong>.</p>
                    <p>Ваши данные для входа:</p>
                    <ul style='background: #f5f5f5; padding: 15px; border-radius: 8px; list-style: none;'>
                        <li><strong>👤 Логин:</strong> " . htmlspecialchars($login) . "</li>
                        <li><strong>📧 Email:</strong> " . htmlspecialchars($email) . "</li>
                        <li><strong>📞 Телефон:</strong> " . htmlspecialchars($phone) . "</li>
                    </ul>
                    <p>Вы можете войти в свой аккаунт и начать покупки прямо сейчас!</p>
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='http://localhost/boots/vhod.php' style='background: #005f96; color: white; padding: 12px 30px; text-decoration: none; border-radius: 8px;'>Войти в аккаунт</a>
                    </div>
                    <hr style='border: none; border-top: 1px solid #e0e0e0; margin: 20px 0;'>
                    <p style='color: #888; font-size: 12px; text-align: center;'>
                        С уважением, команда Boot's<br>
                        Магазин качественной обуви
                    </p>
                </div>
            </body>
            </html>
            ";
            
            // Письмо для администратора (вам)
            $message_admin = "
            <html>
            <head>
                <title>Новый пользователь на Boot's</title>
                <meta charset='UTF-8'>
            </head>
            <body style='font-family: Arial, sans-serif;'>
                <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e0e0e0; border-radius: 10px;'>
                    <h2 style='color: #005f96;'>🔔 Новый пользователь зарегистрировался!</h2>
                    <p><strong>ФИО:</strong> " . htmlspecialchars($fio) . "</p>
                    <p><strong>Логин:</strong> " . htmlspecialchars($login) . "</p>
                    <p><strong>Email:</strong> " . htmlspecialchars($email) . "</p>
                    <p><strong>Телефон:</strong> " . htmlspecialchars($phone) . "</p>
                    <hr>
                    <p style='color: #888; font-size: 12px;'>Время регистрации: " . date('Y-m-d H:i:s') . "</p>
                </div>
            </body>
            </html>
            ";
            
            $headers = "MIME-Version: 1.0\r\n";
            $headers .= "Content-type:text/html;charset=UTF-8\r\n";
            $headers .= "From: Boot's <noreply@localhost>\r\n";
            $headers .= "Reply-To: $email\r\n";
            
            // Отправляем письма
            mail($to, $subject, $message_user, $headers);
            mail($to_admin, "Новый пользователь на Boot's - $login", $message_admin, $headers);
            
            // Авторизуем пользователя автоматически
            $_SESSION['user_id'] = $pdo->lastInsertId();
            $_SESSION['fio'] = $fio;
            $_SESSION['role'] = 'user';
            
            header('Location: index.php?registered=1');
            exit();
        } else {
            $error_message = "Ошибка базы данных при регистрации!";
        }
    }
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
                    <i class="fas fa-user-plus"></i> Создать аккаунт
                </h1>
                
                <?php if (!empty($error_message)): ?>
                    <div style="background-color: #f8d7da; color: #721c24; padding: 12px; border-radius: 8px; text-align: center; margin-bottom: 20px; border: 1px solid #f5c6cb;">
                        <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>
                
                <form action="" method="POST" class="auth-form" id="registrationForm">
                    <div class="form-group">
                        <label for="fio" class="form-label">ФИО</label>
                        <input type="text" minlength="6" id="fio" name="fio" class="form-input" required placeholder="Иванов Иван Иванович" value="<?php echo isset($fio) ? htmlspecialchars($fio) : ''; ?>">
                        <i class="fas fa-user form-icon"></i>
                    </div>
                    
                    <div class="form-group">
                        <label for="email" class="form-label">E-mail</label>
                        <input type="email" id="email" name="email" class="form-input" required placeholder="example@mail.ru" value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>">
                        <i class="fas fa-envelope form-icon"></i>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone" class="form-label">Номер телефона</label>
                        <input type="tel" id="phone" name="phone" class="form-input" required placeholder="+7 (999) 123-45-67" value="<?php echo isset($phone) ? htmlspecialchars($phone) : ''; ?>">
                        <i class="fas fa-phone form-icon"></i>
                    </div>
                    
                    <div class="form-group">
                        <label for="login" class="form-label">Логин</label>
                        <input type="text" minlength="6" id="login" name="login" class="form-input" required placeholder="Придумайте логин" value="<?php echo isset($login) ? htmlspecialchars($login) : ''; ?>">
                        <i class="fas fa-at form-icon"></i>
                    </div>
                    
                    <div class="form-group">
                        <label for="password" class="form-label">Пароль</label>
                        <input type="password" id="password" name="password" class="form-input" required placeholder="Не менее 8 символов">
                        <i class="fas fa-lock form-icon"></i>
                        <div class="password-strength">
                            <span class="strength-bar"></span>
                            <span class="strength-bar"></span>
                            <span class="strength-bar"></span>
                            <span class="strength-text">Сложность пароля</span>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirmPassword" class="form-label">Подтвердите пароль</label>
                        <input type="password" id="confirmPassword" name="confirmPassword" class="form-input" required placeholder="Повторите пароль">
                        <i class="fas fa-lock form-icon"></i>
                    </div>
                    
                    <div class="form-agreement">
                        <input type="checkbox" id="agreement" name="agreement" required>
                        <label for="agreement">Я согласен с <a href="#">правилами магазина</a> и <a href="#">политикой конфиденциальности</a></label>
                    </div>
                    
                    <button type="submit" class="btn btn--primary btn--block">
                        <i class="fas fa-user-plus"></i> Зарегистрироваться
                    </button>
                    
                    <div class="auth-divider">
                        <span>Уже есть аккаунт?</span>
                    </div>
                    
                    <a href="vhod.php" class="btn btn--outline btn--block">
                        <i class="fas fa-sign-in-alt"></i> Войти
                    </a>
                </form>
            </div>
        </div>
    </main>

</body>
</html>