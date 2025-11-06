<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'models/User.php';
require_once 'models/Movie.php';
require_once 'models/MovieRating.php';
require_once 'models/DownloadRequest.php';
require_once 'models/Notification.php';

requireAuth();

$database = new Database();
$db = $database->getConnection();
$user = new User($db);
$movie = new Movie($db);
$rating = new MovieRating($db);
$request = new DownloadRequest($db);
$notification = new Notification($db);

$error_message = '';
$success_message = '';

$user->getUserById($_SESSION['user_id']);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'update_profile') {
            $first_name = trim($_POST['first_name'] ?? '');
            $last_name = trim($_POST['last_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            
            if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error_message = 'Введите корректный email адрес.';
            } else {
                $update_data = [
                    'first_name' => $first_name,
                    'last_name' => $last_name,
                    'email' => $email
                ];
                
                if ($user->updateUser($_SESSION['user_id'], $update_data)) {
                    $_SESSION['user_email'] = $email;
                    $_SESSION['user_name'] = trim($first_name . ' ' . $last_name);
                    $success_message = 'Профиль обновлен успешно!';
                } else {
                    $error_message = 'Ошибка при обновлении профиля.';
                }
            }
        } elseif ($action === 'change_password') {
            $current_password = $_POST['current_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            
            if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                $error_message = 'Заполните все поля для смены пароля.';
            } elseif (strlen($new_password) < PASSWORD_MIN_LENGTH) {
                $error_message = 'Новый пароль должен содержать минимум ' . PASSWORD_MIN_LENGTH . ' символов.';
            } elseif ($new_password !== $confirm_password) {
                $error_message = 'Новые пароли не совпадают.';
            } else {
                $query = "SELECT password_hash FROM users WHERE id = :user_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':user_id', $_SESSION['user_id']);
                $stmt->execute();
                
                if ($stmt->rowCount() > 0) {
                    $row = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if (password_verify($current_password, $row['password_hash'])) {
                        $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                        
                        $query = "UPDATE users SET password_hash = :password_hash WHERE id = :user_id";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':password_hash', $new_password_hash);
                        $stmt->bindParam(':user_id', $_SESSION['user_id']);
                        
                        if ($stmt->execute()) {
                            $success_message = 'Пароль изменен успешно!';
                        } else {
                            $error_message = 'Ошибка при изменении пароля.';
                        }
                    } else {
                        $error_message = 'Неверный текущий пароль.';
                    }
                } else {
                    $error_message = 'Пользователь не найден.';
                }
            }
        }
}

$user_ratings = $rating->getMovieRatings($_SESSION['user_id'], 10, 0);
$user_requests = $request->getUserRequests($_SESSION['user_id'], 10, 0);
$unread_notifications = $notification->getUnreadCount($_SESSION['user_id']);

$_SESSION['unread_notifications'] = $unread_notifications;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Профиль - <?php echo SITE_NAME; ?></title>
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
                        <a href="notifications.php">
                            <i class="fas fa-bell"></i> Уведомления
                            <?php if ($unread_notifications > 0): ?>
                                <span class="badge"><?php echo $unread_notifications; ?></span>
                            <?php endif; ?>
                        </a>
                        <?php if (isset($_SESSION['user_role_id']) && (int)$_SESSION['user_role_id'] === ROLE_ADMIN): ?>
                            <a href="admin.php"><i class="fas fa-cog"></i> Админ-панель</a>
                        <?php endif; ?>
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
                <h1><i class="fas fa-user-circle"></i> Мой профиль</h1>
                <p>Управление вашим аккаунтом</p>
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

            <div class="profile-content">
                <!-- Информация о пользователе -->
                <section class="profile-section">
                    <h2><i class="fas fa-user"></i> Информация о пользователе</h2>
                    <div class="profile-info">
                        <div class="info-grid">
                            <div class="info-item">
                                <label>Имя пользователя:</label>
                                <span><?php echo escape($user->username); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Email:</label>
                                <span><?php echo escape($user->email); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Роль:</label>
                                <span class="role-badge role-<?php echo $user->role; ?>">
                                    <?php 
                                    $role_names = [
                                        ROLE_USER => 'Пользователь',
                                        ROLE_ADMIN => 'Администратор'
                                    ];
                                    echo $role_names[$user->role];
                                    ?>
                                </span>
                            </div>
                            <div class="info-item">
                                <label>Дата регистрации:</label>
                                <span><?php echo date('d.m.Y', strtotime($user->created_at)); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Последний вход:</label>
                                <span><?php echo $user->last_login ? date('d.m.Y H:i', strtotime($user->last_login)) : 'Никогда'; ?></span>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Обновление профиля -->
                <section class="profile-section">
                    <h2><i class="fas fa-edit"></i> Редактировать профиль</h2>
                    <form method="POST" class="profile-form">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="first_name">Имя</label>
                                <input type="text" id="first_name" name="first_name" 
                                       value="<?php echo escape($user->first_name); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="last_name">Фамилия</label>
                                <input type="text" id="last_name" name="last_name" 
                                       value="<?php echo escape($user->last_name); ?>">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" required 
                                   value="<?php echo escape($user->email); ?>">
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Сохранить изменения
                        </button>
                    </form>
                </section>

                <!-- Смена пароля -->
                <section class="profile-section">
                    <h2><i class="fas fa-lock"></i> Смена пароля</h2>
                    <form method="POST" class="profile-form">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="form-group">
                            <label for="current_password">Текущий пароль</label>
                            <input type="password" id="current_password" name="current_password" required>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="new_password">Новый пароль</label>
                                <input type="password" id="new_password" name="new_password" required 
                                       minlength="<?php echo PASSWORD_MIN_LENGTH; ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm_password">Подтвердите пароль</label>
                                <input type="password" id="confirm_password" name="confirm_password" required>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-key"></i> Изменить пароль
                        </button>
                    </form>
                </section>

                <!-- Статистика -->
                <section class="profile-section">
                    <h2><i class="fas fa-chart-bar"></i> Статистика</h2>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-star"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?php echo count($user_ratings); ?></h3>
                                <p>Оценок фильмов</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-download"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?php echo count($user_requests); ?></h3>
                                <p>Запросов на скачивание</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-bell"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?php echo $unread_notifications; ?></h3>
                                <p>Непрочитанных уведомлений</p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Мои оценки -->
                <?php if (!empty($user_ratings)): ?>
                    <section class="profile-section">
                        <h2><i class="fas fa-star"></i> Мои оценки</h2>
                        <div class="ratings-list">
                            <?php foreach ($user_ratings as $rating_item): ?>
                                <div class="rating-item">
                                    <div class="rating-movie">
                                        <h4><?php echo escape($rating_item['title'] ?? 'Неизвестный фильм'); ?></h4>
                                        <div class="rating-stars">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <?php if ($i <= ($rating_item['rating'] / 2)): ?>
                                                    <i class="fas fa-star"></i>
                                                <?php elseif ($i - 0.5 <= ($rating_item['rating'] / 2)): ?>
                                                    <i class="fas fa-star-half-alt"></i>
                                                <?php else: ?>
                                                    <i class="far fa-star"></i>
                                                <?php endif; ?>
                                            <?php endfor; ?>
                                            <span class="rating-number"><?php echo $rating_item['rating']; ?></span>
                                        </div>
                                    </div>
                                    
                                    <?php if ($rating_item['review']): ?>
                                        <div class="rating-review">
                                            <p><?php echo escape($rating_item['review']); ?></p>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <div class="rating-date">
                                        <i class="fas fa-clock"></i>
                                        <?php echo date('d.m.Y', strtotime($rating_item['created_at'])); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <!-- Мои запросы на скачивание -->
                <?php if (!empty($user_requests)): ?>
                    <section class="profile-section">
                        <h2><i class="fas fa-download"></i> Мои запросы на скачивание</h2>
                        <div class="requests-list">
                            <?php foreach ($user_requests as $request_item): ?>
                                <div class="request-item">
                                    <div class="request-movie">
                                        <h4><?php echo escape($request_item['movie_title']); ?></h4>
                                        <div class="request-status status-<?php echo $request_item['status']; ?>">
                                            <?php
                                            $status_names = [
                                                'pending' => 'На рассмотрении',
                                                'approved' => 'Одобрен',
                                                'rejected' => 'Отклонен'
                                            ];
                                            echo $status_names[$request_item['status']];
                                            ?>
                                        </div>
                                    </div>
                                    
                                    <div class="request-info">
                                        <p><strong>Дата запроса:</strong> <?php echo date('d.m.Y H:i', strtotime($request_item['requested_at'])); ?></p>
                                        
                                        <?php if ($request_item['processed_at']): ?>
                                            <p><strong>Дата обработки:</strong> <?php echo date('d.m.Y H:i', strtotime($request_item['processed_at'])); ?></p>
                                        <?php endif; ?>
                                        
                                        <?php if ($request_item['admin_notes']): ?>
                                            <p><strong>Комментарий администратора:</strong> <?php echo escape($request_item['admin_notes']); ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>
            </div>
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
                        <li><a href="notifications.php">Уведомления</a></li>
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
    <script>
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            
            if (newPassword !== confirmPassword) {
                this.setCustomValidity('Пароли не совпадают');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html>
