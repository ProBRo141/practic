<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'models/Movie.php';
require_once 'models/User.php';
require_once 'models/TMDBAPI.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect('index.php');
}

$movie_id = (int)$_GET['id'];

$database = new Database();
$db = $database->getConnection();

if (isset($_SESSION['user_id'])) {
    refreshUserSession($db);
}

$movie = new Movie($db);
$tmdbAPI = new TMDBAPI();

if (!$movie->getMovieById($movie_id)) {
    redirect('index.php');
}

$movieDetails = null;
$posterUrl = null;
if ($movie->tmdb_id) {
    $movieDetails = $tmdbAPI->getMovieDetails($movie->tmdb_id);
    if ($movieDetails && isset($movieDetails['poster_path'])) {
        $posterUrl = $tmdbAPI->getImageUrl($movieDetails['poster_path']);
    } else {
        $posterUrl = $tmdbAPI->getDefaultPoster();
    }
} else {
    $posterUrl = $tmdbAPI->getDefaultPoster();
}

$error_message = '';
$success_message = '';

if (isset($_GET['deleted']) && $_GET['deleted'] == 1) {
    $success_message = 'Ваш отзыв успешно удалён!';
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    requireAuth();
        $action = $_POST['action'];
        
        if ($action === 'rate') {
            $rating = (int)($_POST['rating'] ?? 0);
            $review = trim($_POST['review'] ?? '');
            
            if ($rating < MIN_RATING || $rating > MAX_RATING) {
                $error_message = 'Оценка должна быть от ' . MIN_RATING . ' до ' . MAX_RATING . '.';
            } else {
                $query = "SELECT id FROM movie_ratings WHERE user_id = :user_id AND movie_id = :movie_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':user_id', $_SESSION['user_id']);
                $stmt->bindParam(':movie_id', $movie_id);
                $stmt->execute();
                
                if ($stmt->rowCount() > 0) {
                    $query = "UPDATE movie_ratings SET rating = :rating, review = :review 
                              WHERE user_id = :user_id AND movie_id = :movie_id";
                } else {
                    $query = "INSERT INTO movie_ratings (user_id, movie_id, rating, review) 
                              VALUES (:user_id, :movie_id, :rating, :review)";
                }
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':user_id', $_SESSION['user_id']);
                $stmt->bindParam(':movie_id', $movie_id);
                $stmt->bindParam(':rating', $rating);
                $stmt->bindParam(':review', $review);
                
                if ($stmt->execute()) {
                    $query = "UPDATE movies SET 
                              rating = (SELECT AVG(rating) FROM movie_ratings WHERE movie_id = :movie_id),
                              total_votes = (SELECT COUNT(*) FROM movie_ratings WHERE movie_id = :movie_id)
                              WHERE id = :movie_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':movie_id', $movie_id);
                    $stmt->execute();
                    
                    $success_message = 'Ваша оценка сохранена!';
                } else {
                    $error_message = 'Ошибка при сохранении оценки.';
                }
            }
        } elseif ($action === 'request_download') {
            $query = "SELECT id FROM download_requests WHERE user_id = :user_id AND movie_id = :movie_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $stmt->bindParam(':movie_id', $movie_id);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $error_message = 'Вы уже отправили запрос на скачивание этого фильма.';
            } else {
                $query = "INSERT INTO download_requests (user_id, movie_id) VALUES (:user_id, :movie_id)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':user_id', $_SESSION['user_id']);
                $stmt->bindParam(':movie_id', $movie_id);
                
                if ($stmt->execute()) {
                    require_once 'models/Notification.php';
                    $notification = new Notification($db);
                    
                    $adminQuery = "SELECT id FROM users WHERE role = 'admin'";
                    $adminStmt = $db->prepare($adminQuery);
                    $adminStmt->execute();
                    $admins = $adminStmt->fetchAll();
                    
                    foreach ($admins as $admin) {
                        $notification->create(
                            $admin['id'],
                            'Новый запрос на скачивание',
                            "Пользователь запросил скачивание фильма '{$movie->title}'",
                            NOTIFICATION_INFO
                        );
                    }
                    
                    $success_message = 'Запрос на скачивание отправлен администратору!';
                } else {
                    $error_message = 'Ошибка при отправке запроса.';
                }
            }
        } elseif ($action === 'delete_review') {
            $query = "SELECT id FROM movie_ratings WHERE user_id = :user_id AND movie_id = :movie_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $stmt->bindParam(':movie_id', $movie_id);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                $query = "DELETE FROM movie_ratings WHERE user_id = :user_id AND movie_id = :movie_id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':user_id', $_SESSION['user_id']);
                $stmt->bindParam(':movie_id', $movie_id);
                
                if ($stmt->execute()) {
                    $query = "UPDATE movies SET 
                              rating = COALESCE((SELECT AVG(rating) FROM movie_ratings WHERE movie_id = :movie_id), 0),
                              total_votes = (SELECT COUNT(*) FROM movie_ratings WHERE movie_id = :movie_id)
                              WHERE id = :movie_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':movie_id', $movie_id);
                    $stmt->execute();
                    
                    $success_message = 'Ваш отзыв удалён!';
                    header("Location: movie.php?id=$movie_id&deleted=1");
                    exit();
                } else {
                    $error_message = 'Ошибка при удалении отзыва.';
                }
            } else {
                $error_message = 'Отзыв не найден.';
            }
        }
}

$query = "SELECT mr.*, u.username, u.first_name, u.last_name 
          FROM movie_ratings mr 
          JOIN users u ON mr.user_id = u.id 
          WHERE mr.movie_id = :movie_id 
          ORDER BY mr.created_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':movie_id', $movie_id);
$stmt->execute();
$ratings = $stmt->fetchAll();

$user_rating = null;
if (isset($_SESSION['user_id'])) {
    $query = "SELECT * FROM movie_ratings WHERE user_id = :user_id AND movie_id = :movie_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->bindParam(':movie_id', $movie_id);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $user_rating = $stmt->fetch();
    }
}

$has_download_request = false;
if (isset($_SESSION['user_id'])) {
    $query = "SELECT status FROM download_requests WHERE user_id = :user_id AND movie_id = :movie_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->bindParam(':movie_id', $movie_id);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $request = $stmt->fetch();
        $has_download_request = $request['status'];
    }
}

?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escape($movie->title); ?> - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/animations.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <!-- Плавающие элементы для фона -->
    <div class="floating-elements">
        <div class="floating-element"></div>
        <div class="floating-element"></div>
        <div class="floating-element"></div>
    </div>
    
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
                <?php if (isset($_SESSION['user_id'])): ?>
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
                <?php else: ?>
                    <div class="nav-auth">
                        <a href="login.php" class="btn btn-outline">Войти</a>
                        <a href="register.php" class="btn btn-primary">Регистрация</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Основной контент -->
    <main class="main-content">
        <div class="container">
            <!-- Хлебные крошки -->
            <nav class="breadcrumbs">
                <a href="index.php">Главная</a>
                <span>/</span>
                <span><?php echo escape($movie->title); ?></span>
            </nav>

            <!-- Информация о фильме -->
            <section class="movie-detail">
                <div class="movie-detail-content">
                    <div class="movie-poster-large">
                        <img src="<?php echo escape($posterUrl); ?>" 
                             alt="<?php echo escape($movie->title); ?>"
                             onerror="this.src='<?php echo $tmdbAPI->getDefaultPoster(); ?>'">
                    </div>
                    
                    <div class="movie-info-large">
                        <h1><?php echo escape($movie->title); ?></h1>
                        
                        <div class="movie-meta">
                            <div class="meta-item">
                                <i class="fas fa-calendar"></i>
                                <span><?php echo $movie->year; ?></span>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-user"></i>
                                <span><?php echo escape($movie->director); ?></span>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-tag"></i>
                                <span><?php echo escape($movie->genre); ?></span>
                            </div>
                            <div class="meta-item">
                                <i class="fas fa-clock"></i>
                                <span><?php echo $movie->duration; ?> мин</span>
                            </div>
                        </div>
                        
                        <div class="movie-rating-large">
                            <div class="rating-stars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <?php if ($i <= ($movie->rating / 2)): ?>
                                        <i class="fas fa-star"></i>
                                    <?php elseif ($i - 0.5 <= ($movie->rating / 2)): ?>
                                        <i class="fas fa-star-half-alt"></i>
                                    <?php else: ?>
                                        <i class="far fa-star"></i>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-value"><?php echo number_format($movie->rating, 1); ?></span>
                            <span class="rating-votes">(<?php echo $movie->total_votes; ?> оценок)</span>
                        </div>
                        
                        <!-- Кнопка СМОТРЕТЬ с анимацией блеска -->
                        <div class="watch-button-container">
                            <a href="https://files.facepunch.com/Alistair/04/28/7P50f1/chrome_oaubctvtFq.mp4" 
                               target="_blank" class="watch-button">
                                <span class="watch-icon">
                                    <i class="fas fa-play"></i>
                                </span>
                                <span class="watch-text">СМОТРЕТЬ</span>
                                <div class="shine-effect"></div>
                            </a>
                        </div>
                        
                        <div class="movie-description">
                            <h3>Описание</h3>
                            <p><?php echo escape($movie->description); ?></p>
                        </div>
                        
                        <?php if ($movie->trailer_url): ?>
                            <div class="movie-trailer">
                                <a href="<?php echo escape($movie->trailer_url); ?>" 
                                   target="_blank" class="btn btn-primary">
                                    <i class="fas fa-play"></i> Смотреть трейлер
                                </a>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <div class="movie-actions">
                                <?php if (!$has_download_request): ?>
                                    <form method="POST" class="inline-form">
                                        <input type="hidden" name="action" value="request_download">
                                        <button type="submit" class="btn btn-success">
                                            <i class="fas fa-download"></i> Запросить скачивание
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <div class="download-status">
                                        <?php if ($has_download_request === 'pending'): ?>
                                            <span class="status-pending">
                                                <i class="fas fa-clock"></i> Запрос на рассмотрении
                                            </span>
                                        <?php elseif ($has_download_request === 'approved'): ?>
                                            <span class="status-approved">
                                                <i class="fas fa-check"></i> Запрос одобрен
                                            </span>
                                        <?php elseif ($has_download_request === 'rejected'): ?>
                                            <span class="status-rejected">
                                                <i class="fas fa-times"></i> Запрос отклонен
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <!-- Форма оценки -->
            <?php if (isset($_SESSION['user_id'])): ?>
                <section class="rating-section">
                    <h2>Оценить фильм</h2>
                    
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
                    
                    <form method="POST" class="rating-form">
                        <input type="hidden" name="action" value="rate">
                        
                        <div class="form-group">
                            <label for="rating">Ваша оценка:</label>
                            <div class="rating-input">
                                <?php for ($i = MIN_RATING; $i <= MAX_RATING; $i++): ?>
                                    <input type="radio" id="rating_<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>"
                                           <?php echo ($user_rating && $user_rating['rating'] == $i) ? 'checked' : ''; ?>>
                                    <label for="rating_<?php echo $i; ?>"><?php echo $i; ?></label>
                                <?php endfor; ?>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="review">Отзыв (необязательно):</label>
                            <textarea id="review" name="review" rows="4" 
                                      placeholder="Поделитесь своими впечатлениями о фильме..."><?php echo escape($user_rating['review'] ?? ''); ?></textarea>
                        </div>
                        
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-star"></i> 
                                <?php echo $user_rating ? 'Обновить оценку' : 'Оценить фильм'; ?>
                            </button>
                            
                            <?php if ($user_rating): ?>
                                <button type="button" class="btn btn-danger" onclick="confirmDeleteReview()">
                                    <i class="fas fa-trash"></i> Удалить отзыв
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>
                </section>
            <?php endif; ?>

            <!-- Отзывы -->
            <?php if (!empty($ratings)): ?>
                <section class="reviews-section">
                    <h2>Отзывы пользователей</h2>
                    <div class="reviews-list">
                        <?php foreach ($ratings as $rating): ?>
                            <div class="review-item">
                                <div class="review-header">
                                    <div class="reviewer-info">
                                        <strong><?php echo escape($rating['username']); ?></strong>
                                        <?php if ($rating['first_name'] || $rating['last_name']): ?>
                                            <span class="reviewer-name">
                                                (<?php echo escape(trim($rating['first_name'] . ' ' . $rating['last_name'])); ?>)
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="review-rating">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <?php if ($i <= ($rating['rating'] / 2)): ?>
                                                <i class="fas fa-star"></i>
                                            <?php elseif ($i - 0.5 <= ($rating['rating'] / 2)): ?>
                                                <i class="fas fa-star-half-alt"></i>
                                            <?php else: ?>
                                                <i class="far fa-star"></i>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                        <span class="rating-number"><?php echo $rating['rating']; ?></span>
                                    </div>
                                </div>
                                
                                <?php if ($rating['review']): ?>
                                    <div class="review-content">
                                        <p><?php echo escape($rating['review']); ?></p>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="review-date">
                                    <i class="fas fa-clock"></i>
                                    <?php echo date('d.m.Y H:i', strtotime($rating['created_at'])); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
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
                        <li><a href="index.php">Все фильмы</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 <?php echo SITE_NAME; ?>. Все права защищены.</p>
                <p>Разработано: <strong>Игорь Ефремов 52-03</strong></p>
            </div>
        </div>
    </footer>

    <!-- Скрытая форма для удаления отзыва -->
    <form id="deleteReviewForm" method="POST" style="display: none;">
        <input type="hidden" name="action" value="delete_review">
    </form>

    <script src="assets/js/main.js"></script>
    <script src="assets/js/animations.js"></script>
    <script>
        function confirmDeleteReview() {
            if (confirm('Вы уверены, что хотите удалить свой отзыв?\n\nЭто действие нельзя будет отменить.')) {
                document.getElementById('deleteReviewForm').submit();
            }
        }
    </script>
</body>
</html>
