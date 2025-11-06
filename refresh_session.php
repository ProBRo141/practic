<?php
session_start();
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'models/User.php';

if (!isset($_SESSION['user_id'])) {
    echo "❌ Пользователь не авторизован";
    exit;
}

$database = new Database();
$db = $database->getConnection();
$user = new User($db);

$query = "SELECT u.id, u.username, u.email, u.role_id, u.first_name, u.last_name, u.is_active,
                 r.name as role_name
          FROM users u
          LEFT JOIN roles r ON u.role_id = r.id
          WHERE u.id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$user_data = $stmt->fetch();

if ($user_data) {
    $_SESSION['user_id'] = $user_data['id'];
    $_SESSION['username'] = $user_data['username'];
    $_SESSION['user_email'] = $user_data['email'];
    $_SESSION['user_role_id'] = (int)$user_data['role_id'];
    $_SESSION['user_role_name'] = $user_data['role_name'];
    $_SESSION['user_name'] = trim($user_data['first_name'] . ' ' . $user_data['last_name']);
    
    echo "<h2>✅ СЕССИЯ ОБНОВЛЕНА!</h2>";
    echo "<h3>Новые данные:</h3>";
    echo "👤 Пользователь: " . $user_data['username'] . "<br>";
    echo "🆔 ID: " . $user_data['id'] . "<br>";
    echo "👑 Роль ID: " . $user_data['role_id'] . "<br>";
    echo "📝 Название роли: " . $user_data['role_name'] . "<br>";
    echo "📧 Email: " . $user_data['email'] . "<br>";
    echo "✅ Активен: " . ($user_data['is_active'] ? 'Да' : 'Нет') . "<br>";
    
    echo "<h3>Проверка доступа к админ-панели:</h3>";
    if ((int)$user_data['role_id'] === ROLE_ADMIN) {
        echo "✅ <strong>ДОСТУП К АДМИН-ПАНЕЛИ РАЗРЕШЕН</strong><br>";
        echo "<a href='admin.php' style='background: green; color: white; padding: 10px; text-decoration: none; border-radius: 5px; margin-top: 10px; display: inline-block;'>Перейти в админ-панель</a><br>";
    } else {
        echo "❌ Доступ к админ-панели запрещен<br>";
    }
    
    echo "<p><a href='index.php'>← Вернуться на главную</a></p>";
} else {
    echo "❌ Пользователь не найден в БД";
}
?>
