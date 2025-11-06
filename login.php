<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'models/User.php';

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error_message = 'Пожалуйста, заполните все поля.';
    } else {
        $database = new Database();
        $db = $database->getConnection();
        $user = new User($db);
        
        $result = $user->login($username, $password);
        
        if ($result['success']) {
            $_SESSION['user_id'] = $result['user']['id'];
            $_SESSION['username'] = $result['user']['username'];
            $_SESSION['user_role_id'] = (int)$result['user']['role_id']; // Приводим к int
            $_SESSION['user_role_name'] = $result['user']['role_name'];
            $_SESSION['user_email'] = $result['user']['email'];
            $_SESSION['user_name'] = $result['user']['first_name'] . ' ' . $result['user']['last_name'];
            
            redirect('index.php');
        } else {
            if ($result['message'] === 'banned') {
                redirect('banned.php');
            } else {
                $error_message = 'Неверное имя пользователя или пароль.';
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
    <title>Вход - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="auth-body">
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h1><i class="fas fa-film"></i> <?php echo SITE_NAME; ?></h1>
                <p>Войдите в свой аккаунт</p>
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
                        <i class="fas fa-user"></i> Имя пользователя или Email
                    </label>
                    <input type="text" id="username" name="username" required 
                           value="<?php echo escape($_POST['username'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i> Пароль
                    </label>
                    <input type="password" id="password" name="password" required>
                </div>
                
                <button type="submit" class="btn btn-primary btn-full">
                    <i class="fas fa-sign-in-alt"></i> Войти
                </button>
            </form>
            
            <div class="auth-footer">
                <p>Нет аккаунта? <a href="register.php">Зарегистрироваться</a></p>
                <p><a href="index.php">← Вернуться на главную</a></p>
                <p style="margin-top: 2rem; font-size: 0.9rem; color: var(--text-secondary);">
                    Разработано: <strong>Игорь Ефремов 52-03</strong>
                </p>
            </div>
        </div>
    </div>
    
    <script src="assets/js/main.js"></script>
</body>
</html>
