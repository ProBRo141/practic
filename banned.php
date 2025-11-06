<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'models/User.php';

$database = new Database();
$db = $database->getConnection();
$user = new User($db);

$user_id = $_SESSION['user_id'] ?? null;
$ban_info = null;

if ($user_id) {
    $user->getUserById($user_id);
    if (!$user->is_active) {
        $stmt = $db->prepare("
            SELECT u.ban_reason, u.banned_at, u.banned_by, 
                   admin.username as banned_by_username,
                   admin.first_name as banned_by_first_name,
                   admin.last_name as banned_by_last_name
            FROM users u 
            LEFT JOIN users admin ON u.banned_by = admin.id 
            WHERE u.id = ?
        ");
        $stmt->execute([$user_id]);
        $ban_info = $stmt->fetch();
    }
}

if (!$ban_info) {
    redirect('index.php');
}

?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Доступ ограничен - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/animations.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .ban-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #1a1a1a 0%, #2d1b1b 50%, #1a1a1a 100%);
            position: relative;
            overflow: hidden;
        }

        .ban-content {
            text-align: center;
            max-width: 600px;
            padding: 2rem;
            background: rgba(0, 0, 0, 0.8);
            border-radius: 20px;
            border: 2px solid #e50914;
            box-shadow: 0 20px 40px rgba(229, 9, 20, 0.3);
            position: relative;
            z-index: 10;
        }

        .ban-icon {
            font-size: 5rem;
            color: #e50914;
            margin-bottom: 1rem;
            animation: pulse 2s infinite;
        }

        .ban-title {
            font-size: 2.5rem;
            color: #ffffff;
            margin-bottom: 1rem;
            background: linear-gradient(45deg, #e50914, #ff6b6b, #e50914);
            background-size: 200% 200%;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: textShine 3s ease-in-out infinite;
        }

        .ban-subtitle {
            font-size: 1.2rem;
            color: #b3b3b3;
            margin-bottom: 2rem;
        }

        .ban-reason {
            background: rgba(229, 9, 20, 0.1);
            border: 1px solid #e50914;
            border-radius: 10px;
            padding: 1.5rem;
            margin: 2rem 0;
            text-align: left;
        }

        .ban-reason h3 {
            color: #e50914;
            margin-bottom: 1rem;
            font-size: 1.3rem;
        }

        .ban-reason p {
            color: #ffffff;
            line-height: 1.6;
            margin: 0;
        }

        .ban-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin: 2rem 0;
        }

        .ban-detail {
            background: rgba(255, 255, 255, 0.05);
            padding: 1rem;
            border-radius: 10px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .ban-detail-label {
            color: #b3b3b3;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        .ban-detail-value {
            color: #ffffff;
            font-weight: bold;
        }

        .ban-actions {
            margin-top: 2rem;
        }

        .btn-logout {
            background: linear-gradient(45deg, #e50914, #ff6b6b);
            color: white;
            padding: 1rem 2rem;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-logout:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(229, 9, 20, 0.4);
        }

        .floating-particles {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 1;
        }

        .particle {
            position: absolute;
            background: rgba(229, 9, 20, 0.1);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
        }

        .particle:nth-child(1) {
            width: 80px;
            height: 80px;
            top: 20%;
            left: 10%;
            animation-delay: 0s;
        }

        .particle:nth-child(2) {
            width: 120px;
            height: 120px;
            top: 60%;
            left: 80%;
            animation-delay: 2s;
        }

        .particle:nth-child(3) {
            width: 60px;
            height: 60px;
            top: 80%;
            left: 20%;
            animation-delay: 4s;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-20px) rotate(180deg); }
        }

        @media (max-width: 768px) {
            .ban-details {
                grid-template-columns: 1fr;
            }
            
            .ban-title {
                font-size: 2rem;
            }
            
            .ban-content {
                margin: 1rem;
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="ban-container">
        <!-- Плавающие частицы -->
        <div class="floating-particles">
            <div class="particle"></div>
            <div class="particle"></div>
            <div class="particle"></div>
        </div>

        <div class="ban-content fade-in">
            <div class="ban-icon">
                <i class="fas fa-ban"></i>
            </div>
            
            <h1 class="ban-title">Доступ ограничен</h1>
            <p class="ban-subtitle">Ваш аккаунт был заблокирован администрацией</p>
            
            <div class="ban-reason">
                <h3><i class="fas fa-exclamation-triangle"></i> Причина блокировки:</h3>
                <p><?php echo escape($ban_info['ban_reason']); ?></p>
            </div>
            
            <div class="ban-details">
                <div class="ban-detail">
                    <div class="ban-detail-label">Дата блокировки:</div>
                    <div class="ban-detail-value">
                        <?php echo date('d.m.Y H:i', strtotime($ban_info['banned_at'])); ?>
                    </div>
                </div>
                
                <div class="ban-detail">
                    <div class="ban-detail-label">Заблокировал:</div>
                    <div class="ban-detail-value">
                        <?php 
                        if ($ban_info['banned_by_username']) {
                            echo escape($ban_info['banned_by_first_name'] . ' ' . $ban_info['banned_by_last_name']);
                        } else {
                            echo 'Система';
                        }
                        ?>
                    </div>
                </div>
            </div>
            
            <div class="ban-actions">
                <a href="logout.php" class="btn-logout">
                    <i class="fas fa-sign-out-alt"></i> Выйти из аккаунта
                </a>
            </div>
            
            <div style="margin-top: 2rem; font-size: 0.9rem; color: #666;">
                <p>Если вы считаете, что блокировка была применена по ошибке, обратитесь к администратору.</p>
                <p>Email: igor716uik@gmail.com</p>
            </div>
        </div>
    </div>

    <script src="assets/js/animations.js"></script>
</body>
</html>
