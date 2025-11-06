<?php require_once 'config/config.php'; ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Доступ запрещен | <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .error-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #000000;
            position: relative;
            overflow: hidden;
        }
        
        .error-page::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="50" cy="50" r="1" fill="%23ffffff" opacity="0.05"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            animation: float 20s ease-in-out infinite;
        }
        
        .error-content {
            text-align: center;
            position: relative;
            z-index: 1;
            animation: fadeInUp 1s ease;
        }
        
        .error-code {
            font-size: 8rem;
            font-weight: bold;
            background: linear-gradient(45deg, var(--warning-color), var(--error-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 1rem;
            animation: glow 2s ease-in-out infinite;
        }
        
        .error-title {
            font-size: 2rem;
            color: var(--text-primary);
            margin-bottom: 1rem;
            animation: fadeInUp 1s ease 0.2s both;
        }
        
        .error-message {
            font-size: 1.125rem;
            color: var(--text-secondary);
            margin-bottom: 2rem;
            max-width: 600px;
            animation: fadeInUp 1s ease 0.4s both;
        }
        
        .error-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
            animation: fadeInUp 1s ease 0.6s both;
        }
        
        .floating-elements {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            pointer-events: none;
        }
        
        .floating-element {
            position: absolute;
            color: var(--warning-color);
            opacity: 0.1;
            animation: floatElement 15s linear infinite;
        }
        
        .floating-element:nth-child(1) { top: 10%; left: 10%; animation-delay: 0s; }
        .floating-element:nth-child(2) { top: 20%; right: 10%; animation-delay: 2s; }
        .floating-element:nth-child(3) { bottom: 20%; left: 20%; animation-delay: 4s; }
        .floating-element:nth-child(4) { bottom: 10%; right: 20%; animation-delay: 6s; }
        .floating-element:nth-child(5) { top: 50%; left: 5%; animation-delay: 8s; }
        .floating-element:nth-child(6) { top: 30%; right: 5%; animation-delay: 10s; }
        
        @keyframes glow {
            0%, 100% { text-shadow: 0 0 20px var(--warning-color); }
            50% { text-shadow: 0 0 30px var(--warning-color), 0 0 40px var(--warning-color); }
        }
        
        @keyframes floatElement {
            0% { transform: translateY(0px) rotate(0deg); opacity: 0.1; }
            50% { transform: translateY(-20px) rotate(180deg); opacity: 0.3; }
            100% { transform: translateY(0px) rotate(360deg); opacity: 0.1; }
        }
        
        @media (max-width: 768px) {
            .error-code { font-size: 6rem; }
            .error-title { font-size: 1.5rem; }
            .error-message { font-size: 1rem; }
            .error-actions { flex-direction: column; align-items: center; }
        }
    </style>
</head>
<body>
    <div class="error-page">
        <div class="floating-elements">
            <div class="floating-element"><i class="fas fa-lock"></i></div>
            <div class="floating-element"><i class="fas fa-shield-alt"></i></div>
            <div class="floating-element"><i class="fas fa-ban"></i></div>
            <div class="floating-element"><i class="fas fa-user-slash"></i></div>
            <div class="floating-element"><i class="fas fa-key"></i></div>
            <div class="floating-element"><i class="fas fa-eye-slash"></i></div>
        </div>
        
        <div class="error-content">
            <div class="error-code">403</div>
            <h1 class="error-title">Доступ запрещен</h1>
            <p class="error-message">
                У вас нет прав для доступа к этой странице. 
                Возможно, требуется авторизация или у вас недостаточно прав.
            </p>
            
            <div class="error-actions">
                <a href="index.php" class="btn btn-primary btn-large">
                    <i class="fas fa-home"></i> На главную
                </a>
                <a href="login.php" class="btn btn-outline btn-large">
                    <i class="fas fa-sign-in-alt"></i> Войти
                </a>
            </div>
        </div>
    </div>
</body>
</html>
