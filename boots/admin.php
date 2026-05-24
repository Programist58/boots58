<?php
session_start();
require 'db.php'; 

// Проверка прав (только админ)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: index.php');
    exit();
}

// Получаем список всех доступных ролей для выпадающего списка
$roles_stmt = $pdo->query("SELECT * FROM roles");
$all_roles = $roles_stmt->fetchAll();

// Обработка изменения роли (если форма была отправлена)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_role'])) {
    $target_user_id = (int)$_POST['user_id'];
    $new_role_id = (int)$_POST['role_id'];
    
    // Не даем админу снять роль с самого себя (чтобы не потерять доступ)
    if ($target_user_id !== $_SESSION['user_id']) {
        $update_stmt = $pdo->prepare("UPDATE users SET role_id = ? WHERE id = ?");
        $update_stmt->execute([$new_role_id, $target_user_id]);
        header("Location: admin.php?success=1");
        exit();
    }
}

// Получаем всех пользователей
$query = "SELECT users.id, users.fio, users.login, users.role_id, roles.role_name 
          FROM users 
          JOIN roles ON users.role_id = roles.id 
          ORDER BY users.id ASC";
$stmt = $pdo->query($query);
$users = $stmt->fetchAll();



?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ-панель — Управление</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .role-select { padding: 5px; border-radius: 4px; border: 1px solid #ccc; }
        .btn-view { background: #3498db; color: white; padding: 5px 10px; border-radius: 4px; text-decoration: none; font-size: 0.8rem; }
        .btn-update { background: #2ecc71; color: white; border: none; padding: 5px 10px; border-radius: 4px; cursor: pointer; }
    </style>
</head>
<body>
    <?php include('header.php'); ?>

    <main class="container">
        <h1 class="section-title">Панель управления пользователями</h1>
        
        <?php if(isset($_GET['success'])): ?>
            <p style="color: green; text-align: center;">Данные успешно обновлены!</p>
        <?php endif; ?>

        <div class="auth-card" style="max-width: 100%;">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>ФИО / Логин</th>
                        <th>Роль</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($users as $user): ?>
                    <tr>
                        <td><?php echo $user['id']; ?></td>
                        <td>
                            <strong><?php echo htmlspecialchars($user['fio']); ?></strong><br>
                            <small style="color: #666;"><?php echo htmlspecialchars($user['login']); ?></small>
                        </td>
                        <td>
                            <form action="admin.php" method="POST" style="display: flex; gap: 5px;">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <select name="role_id" class="role-select">
                                    <?php foreach($all_roles as $role): ?>
                                        <option value="<?php echo $role['id']; ?>" <?php echo ($role['id'] == $user['role_id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($role['role_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" name="update_role" class="btn-update" title="Обновить роль">✓</button>
                            </form>
                        </td>
                        <td>
                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                <button class="btn-delete" onclick="confirmDelete(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['fio']); ?>')">
                                    Удалить
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <div id="deleteModal" class="modal-overlay" style="display: none;">
        <div class="modal-content">
            <h2 class="auth-title" style="color: #ff4757;">Удаление аккаунта</h2>
            <p id="deleteTargetText"></p>
            <form action="delete_user.php" method="POST">
                <input type="hidden" name="user_id" id="targetUserId">
                <div class="form-group">
                    <label class="form-label">Причина:</label>
                    <textarea name="reason" class="form-input" required></textarea>
                </div>
                <div style="display: flex; gap: 15px;">
                    <button type="button" class="btn btn--outline btn--block" onclick="closeModal()">Отмена</button>
                    <button type="submit" class="btn btn--primary btn--block" style="background: #ff4757;">Удалить</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function confirmDelete(id, name) {
            document.getElementById('targetUserId').value = id;
            document.getElementById('deleteTargetText').innerText = "Удалить пользователя " + name + "?";
            document.getElementById('deleteModal').style.display = 'flex';
        }
        function closeModal() { document.getElementById('deleteModal').style.display = 'none'; }
    </script>
</body>
</html>