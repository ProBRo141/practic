<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'models/Notification.php';

requireAuth();

$database = new Database();
$db = $database->getConnection();
$notification = new Notification($db);

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'mark_read':
                $notification_id = (int)($_POST['notification_id'] ?? 0);
                if ($notification_id && $notification->markAsRead($notification_id, $_SESSION['user_id'])) {
                    $success_message = 'Уведомление отмечено как прочитанное.';
                } else {
                    $error_message = 'Ошибка при обновлении уведомления.';
                }
                break;
                
            case 'mark_all_read':
                if ($notification->markAllAsRead($_SESSION['user_id'])) {
                    $success_message = 'Все уведомления отмечены как прочитанные.';
                } else {
                    $error_message = 'Ошибка при обновлении уведомлений.';
                }
                break;
                
            case 'delete':
                $notification_id = (int)($_POST['notification_id'] ?? 0);
                if ($notification_id && $notification->delete($notification_id, $_SESSION['user_id'])) {
                    $success_message = 'Уведомление удалено.';
                } else {
                    $error_message = 'Ошибка при удалении уведомления.';
                }
                break;
        }
}

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = NOTIFICATIONS_PER_PAGE;
$offset = ($page - 1) * $limit;

$notifications = $notification->getUserNotifications($_SESSION['user_id'], $limit, $offset);
$unread_count = $notification->getUnreadCount($_SESSION['user_id']);

$_SESSION['unread_notifications'] = $unread_count;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Уведомления - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <!-- Навигация -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">
                <a href="index.php">
                    <i class="fas fa-film"></i>
                    <?php echo SITE_NAME; ?>
                </a>
            </div>
            
            <div class="nav-menu">
                <a href="index.php" class="nav-link">
                    <i class="fas fa-home"></i> Главная
                </a>
                <div class="nav-user">
                    <span class="user-name">
                        <i class="fas fa-user"></i>
                        <?php echo escape($_SESSION['username']); ?>
                    </span>
                    <div class="user-menu">
                        <a href="profile.php"><i class="fas fa-user-circle"></i> Профиль</a>
                        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Выход</a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Основной контент -->
    <main class="main-content">
        <div class="container">
            <div class="page-header">
                <h1><i class="fas fa-bell"></i> Уведомления</h1>
                <p>Ваши уведомления и сообщения</p>
            </div>

            <?php if ($error_message): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo escape($error_message); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success_message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo escape($success_message); ?>
                </div>
            <?php endif; ?>

            <!-- Статистика уведомлений -->
            <div class="notifications-stats">
                <div class="stat-item">
                    <i class="fas fa-bell"></i>
                    <span>Всего уведомлений: <?php echo count($notifications); ?></span>
                </div>
                <div class="stat-item">
                    <i class="fas fa-bell-slash"></i>
                    <span>Непрочитанных: <?php echo $unread_count; ?></span>
                </div>
            </div>

            <!-- Действия с уведомлениями -->
            <?php if (!empty($notifications)): ?>
                <div class="notifications-actions">
                    <form method="POST" class="inline-form">
                        <input type="hidden" name="action" value="mark_all_read">
                        <button type="submit" class="btn btn-primary btn-small">
                            <i class="fas fa-check-double"></i> Отметить все как прочитанные
                        </button>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Список уведомлений -->
            <section class="notifications-section">
                <?php if (empty($notifications)): ?>
                    <div class="no-notifications">
                        <i class="fas fa-bell-slash"></i>
                        <h3>Уведомлений нет</h3>
                        <p>У вас пока нет уведомлений</p>
                    </div>
                <?php else: ?>
                    <div class="notifications-list">
                        <?php foreach ($notifications as $notif): ?>
                            <div class="notification-item <?php echo $notif['is_read'] ? 'read' : 'unread'; ?>">
                                <div class="notification-icon">
                                    <?php
                                    $icon_class = 'fas fa-info-circle';
                                    switch ($notif['type']) {
                                        case NOTIFICATION_SUCCESS:
                                            $icon_class = 'fas fa-check-circle';
                                            break;
                                        case NOTIFICATION_WARNING:
                                            $icon_class = 'fas fa-exclamation-triangle';
                                            break;
                                        case NOTIFICATION_ERROR:
                                            $icon_class = 'fas fa-times-circle';
                                            break;
                                    }
                                    ?>
                                    <i class="<?php echo $icon_class; ?>"></i>
                                </div>
                                
                                <div class="notification-content">
                                    <div class="notification-header">
                                        <h3><?php echo escape($notif['title']); ?></h3>
                                        <span class="notification-date">
                                            <?php echo date('d.m.Y H:i', strtotime($notif['created_at'])); ?>
                                        </span>
                                    </div>
                                    
                                    <div class="notification-message">
                                        <p><?php echo escape($notif['message']); ?></p>
                                    </div>
                                    
                                    <div class="notification-actions">
                                        <?php if (!$notif['is_read']): ?>
                                            <form method="POST" class="inline-form">
                                                <input type="hidden" name="action" value="mark_read">
                                                <input type="hidden" name="notification_id" value="<?php echo $notif['id']; ?>">
                                                <button type="submit" class="btn btn-outline btn-small">
                                                    <i class="fas fa-check"></i> Отметить как прочитанное
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <form method="POST" class="inline-form" 
                                              onsubmit="return confirm('Вы уверены, что хотите удалить это уведомление?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="notification_id" value="<?php echo $notif['id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-small">
                                                <i class="fas fa-trash"></i> Удалить
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <!-- Футер -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3><?php echo SITE_NAME; ?></h3>
                    <p>Лучшие фильмы онлайн</p>
                </div>
                <div class="footer-section">
                    <h4>Навигация</h4>
                    <ul>
                        <li><a href="index.php">Главная</a></li>
                        <li><a href="profile.php">Профиль</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 <?php echo SITE_NAME; ?>. Все права защищены.</p>
                <p>Разработано: <strong>Игорь Ефремов 52-03</strong></p>
            </div>
        </div>
    </footer>

    <script src="assets/js/main.js"></script>
</body>
</html>
