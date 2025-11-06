<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'models/User.php';

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        
        if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
            $error_message = 'Пожалуйста, заполните все обязательные поля.';
        } elseif (strlen($password) < PASSWORD_MIN_LENGTH) {
            $error_message = 'Пароль должен содержать минимум ' . PASSWORD_MIN_LENGTH . ' символов.';
        } elseif ($password !== $confirm_password) {
            $error_message = 'Пароли не совпадают.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = 'Введите корректный email адрес.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            $error_message = 'Имя пользователя может содержать только буквы, цифры и подчеркивания.';
        } else {
            $database = new Database();
            $db = $database->getConnection();
            $user = new User($db);
            
            if ($user->userExists($username, $email)) {
                $error_message = 'Пользователь с таким именем или email уже существует.';
            } else {
                if ($user->register($username, $email, $password, $first_name, $last_name)) {
                    $success_message = 'Регистрация прошла успешно! Теперь вы можете войти в систему.';
                    $_POST = [];
                } else {
                    $error_message = 'Ошибка при регистрации. Попробуйте еще раз.';
                }
            }
        }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="auth-body">
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1><i class="fas fa-film"></i> <?php echo SITE_NAME; ?></h1>
                <p>Создайте новый аккаунт</p>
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
            
            <form method="POST" class="auth-form">
                
                <div class="form-group">
                    <label for="username">
                        <i class="fas fa-user"></i> Имя пользователя *
                    </label>
                    <input type="text" id="username" name="username" required 
                           value="<?php echo escape($_POST['username'] ?? ''); ?>"
                           pattern="[a-zA-Z0-9_]+" 
                           title="Только буквы, цифры и подчеркивания">
                </div>
                
                <div class="form-group">
                    <label for="email">
                        <i class="fas fa-envelope"></i> Email *
                    </label>
                    <input type="email" id="email" name="email" required 
                           value="<?php echo escape($_POST['email'] ?? ''); ?>">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="first_name">
                            <i class="fas fa-user-circle"></i> Имя
                        </label>
                        <input type="text" id="first_name" name="first_name" 
                               value="<?php echo escape($_POST['first_name'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="last_name">
                            <i class="fas fa-user-circle"></i> Фамилия
                        </label>
                        <input type="text" id="last_name" name="last_name" 
                               value="<?php echo escape($_POST['last_name'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i> Пароль *
                    </label>
                    <input type="password" id="password" name="password" required 
                           minlength="<?php echo PASSWORD_MIN_LENGTH; ?>">
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">
                        <i class="fas fa-lock"></i> Подтвердите пароль *
                    </label>
                    <input type="password" id="confirm_password" name="confirm_password" required>
                </div>
                
                <button type="submit" class="btn btn-primary btn-full">
                    <i class="fas fa-user-plus"></i> Зарегистрироваться
                </button>
            </form>
            
            <div class="auth-footer">
                <p>Уже есть аккаунт? <a href="login.php">Войти</a></p>
                <p><a href="index.php">← Вернуться на главную</a></p>
                <p style="margin-top: 2rem; font-size: 0.9rem; color: var(--text-secondary);">
                    Разработано: <strong>Игорь Ефремов 52-03</strong>
                </p>
            </div>
        </div>
    </div>
    
    <script src="assets/js/main.js"></script>
    <script>
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            
            if (password !== confirmPassword) {
                this.setCustomValidity('Пароли не совпадают');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html>
