<?php
session_start(); // Запускаем сессию, чтобы иметь к ней доступ

// Удаляем все переменные сессии (id пользователя, роль, имя)
$_SESSION = array();

// Если используются куки сессии, их тоже желательно сбросить
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Полностью уничтожаем сессию на сервере
session_destroy();

// Перенаправляем пользователя на главную страницу или на страницу входа
header("Location: index.php");
exit();
?>