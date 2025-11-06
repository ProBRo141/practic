<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'models/User.php';
require_once 'models/Movie.php';
require_once 'models/DownloadRequest.php';

requireAdmin();

$database = new Database();
$db = $database->getConnection();
$user = new User($db);
$movie = new Movie($db);
$downloadRequest = new DownloadRequest($db);

$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['action']) && $_GET['action'] == 'get_rating') {
    $rating_id = (int)($_GET['rating_id'] ?? 0);
    
    if ($rating_id) {
        require_once 'models/MovieRating.php';
        $movieRating = new MovieRating($db);
        $rating = $movieRating->getRatingById($rating_id);
        
        if ($rating) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'rating' => $rating]);
            exit;
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Отзыв не найден']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
            case 'update_user':
                $user_id = (int)($_POST['user_id'] ?? 0);
                $role = $_POST['role'] ?? '';
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                if ($user_id && in_array($role, [ROLE_USER, ROLE_ADMIN])) {
                    if ($user->updateUser($user_id, ['role' => $role, 'is_active' => $is_active])) {
                        $success_message = 'Пользователь обновлен успешно!';
                    } else {
                        $error_message = 'Ошибка при обновлении пользователя.';
                    }
                } else {
                    $error_message = 'Неверные данные.';
                }
                break;
                
            case 'delete_user':
                $user_id = (int)($_POST['user_id'] ?? 0);
                
                if ($user_id && $user_id != $_SESSION['user_id']) {
                    if ($user->deleteUser($user_id)) {
                        $success_message = 'Пользователь удален успешно!';
                    } else {
                        $error_message = 'Ошибка при удалении пользователя.';
                    }
                } else {
                    $error_message = 'Нельзя удалить самого себя.';
                }
                break;
                
            case 'add_movie':
                $movie_data = [
                    'title' => trim($_POST['title'] ?? ''),
                    'description' => trim($_POST['description'] ?? ''),
                    'year' => (int)($_POST['year'] ?? 0),
                    'director' => trim($_POST['director'] ?? ''),
                    'genre' => trim($_POST['genre'] ?? ''),
                    'duration' => (int)($_POST['duration'] ?? 0),
                    'poster_url' => trim($_POST['poster_url'] ?? ''),
                    'trailer_url' => trim($_POST['trailer_url'] ?? '')
                ];
                
                if ($movie_data['title'] && $movie_data['year'] && $movie_data['director']) {
                    if ($movie->addMovie($movie_data)) {
                        $success_message = 'Фильм добавлен успешно!';
                    } else {
                        $error_message = 'Ошибка при добавлении фильма.';
                    }
                } else {
                    $error_message = 'Заполните обязательные поля.';
                }
                break;
                
                case 'process_download_request':
                    $request_id = (int)($_POST['request_id'] ?? 0);
                    $status = $_POST['status'] ?? '';
                    $admin_notes = trim($_POST['admin_notes'] ?? '');

                    if ($request_id && in_array($status, [REQUEST_APPROVED, REQUEST_REJECTED])) {
                        $query = "UPDATE download_requests 
                                  SET status = :status, admin_notes = :admin_notes 
                                  WHERE id = :request_id";
                        $stmt = $db->prepare($query);
                        $stmt->bindParam(':status', $status);
                        $stmt->bindParam(':admin_notes', $admin_notes);
                        $stmt->bindParam(':request_id', $request_id);

                        if ($stmt->execute()) {
                            $requestQuery = "SELECT dr.user_id, m.title FROM download_requests dr 
                                            JOIN movies m ON dr.movie_id = m.id 
                                            WHERE dr.id = :request_id";
                            $requestStmt = $db->prepare($requestQuery);
                            $requestStmt->bindParam(':request_id', $request_id);
                            $requestStmt->execute();
                            $requestData = $requestStmt->fetch();
                            
                            if ($requestData) {
                                require_once 'models/Notification.php';
                                $notification = new Notification($db);
                                
                                $title = $status === REQUEST_APPROVED ? 'Запрос одобрен' : 'Запрос отклонен';
                                $message = $status === REQUEST_APPROVED 
                                    ? "Ваш запрос на скачивание фильма '{$requestData['title']}' был одобрен."
                                    : "Ваш запрос на скачивание фильма '{$requestData['title']}' был отклонен.";
                                
                                if (!empty($admin_notes)) {
                                    $message .= " Комментарий администратора: " . $admin_notes;
                                }
                                
                                $notificationType = $status === REQUEST_APPROVED ? NOTIFICATION_SUCCESS : NOTIFICATION_ERROR;
                                $notification->create($requestData['user_id'], $title, $message, $notificationType);
                            }
                            
                            $success_message = 'Запрос обработан успешно!';
                        } else {
                            $error_message = 'Ошибка при обработке запроса.';
                        }
                    } else {
                        $error_message = 'Неверные данные.';
                    }
                    break;

                case 'edit_user_profile':
                    $user_id = (int)($_POST['user_id'] ?? 0);
                    $username = trim($_POST['username'] ?? '');
                    $email = trim($_POST['email'] ?? '');
                    $first_name = trim($_POST['first_name'] ?? '');
                    $last_name = trim($_POST['last_name'] ?? '');
                    $role_id = (int)($_POST['role_id'] ?? 1);
                    $is_active = isset($_POST['is_active']) ? 1 : 0;
                    $ban_reason = trim($_POST['ban_reason'] ?? '');

                    if ($user_id && $username && $email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        if (!$user->isEmailUnique($email, $user_id)) {
                            $error_message = 'Email уже используется другим пользователем.';
                        } elseif (!$user->isUsernameUnique($username, $user_id)) {
                            $error_message = 'Имя пользователя уже занято.';
                        } else {
                            $update_data = [
                                'username' => $username,
                                'email' => $email,
                                'first_name' => $first_name,
                                'last_name' => $last_name,
                                'role_id' => $role_id,
                                'is_active' => $is_active
                            ];

                            if (!$is_active && !empty($ban_reason)) {
                                $update_data['ban_reason'] = $ban_reason;
                            }

                            if ($user->updateUserProfile($user_id, $update_data)) {
                                if ($user_id == $_SESSION['user_id'] && isset($update_data['role_id'])) {
                                    $_SESSION['user_role_id'] = (int)$update_data['role_id'];
                                    
                                    $query = "SELECT r.name as role_name FROM roles r WHERE r.id = :role_id";
                                    $stmt = $db->prepare($query);
                                    $stmt->bindParam(':role_id', $update_data['role_id']);
                                    $stmt->execute();
                                    $role_data = $stmt->fetch();
                                    
                                    if ($role_data) {
                                        $_SESSION['user_role_name'] = $role_data['role_name'];
                                    }
                                }
                                
                                $success_message = 'Профиль пользователя обновлен успешно!';
                            } else {
                                $error_message = 'Ошибка при обновлении профиля.';
                            }
                        }
                    } else {
                        $error_message = 'Неверные данные.';
                    }
                    break;

                case 'change_user_password':
                    $user_id = (int)($_POST['user_id'] ?? 0);
                    $new_password = trim($_POST['new_password'] ?? '');

                    if ($user_id && $new_password && strlen($new_password) >= PASSWORD_MIN_LENGTH) {
                        if ($user->changeUserPassword($user_id, $new_password)) {
                            $success_message = 'Пароль пользователя изменен успешно!';
                        } else {
                            $error_message = 'Ошибка при смене пароля.';
                        }
                    } else {
                        $error_message = 'Пароль должен содержать минимум ' . PASSWORD_MIN_LENGTH . ' символов.';
                    }
                    break;

                case 'edit_movie':
                    $movie_id = (int)($_POST['movie_id'] ?? 0);
                    $title = trim($_POST['title'] ?? '');
                    $description = trim($_POST['description'] ?? '');
                    $year = (int)($_POST['year'] ?? 0);
                    $director = trim($_POST['director'] ?? '');
                    $genre = trim($_POST['genre'] ?? '');
                    $duration = (int)($_POST['duration'] ?? 0);
                    $tmdb_id = !empty($_POST['tmdb_id']) ? (int)$_POST['tmdb_id'] : null;
                    $imdb_id = trim($_POST['imdb_id'] ?? '');
                    $imdb_rating = !empty($_POST['imdb_rating']) ? (float)$_POST['imdb_rating'] : null;
                    $plot = trim($_POST['plot'] ?? '');
                    $actors = trim($_POST['actors'] ?? '');
                    $country = trim($_POST['country'] ?? '');
                    $language = trim($_POST['language'] ?? '');
                    $awards = trim($_POST['awards'] ?? '');
                    $box_office = trim($_POST['box_office'] ?? '');
                    $is_available = isset($_POST['is_available']) ? 1 : 0;

                    if ($movie_id && $title && $year > 1900) {
                        if ($tmdb_id && !$movie->isTmdbIdUnique($tmdb_id, $movie_id)) {
                            $error_message = 'TMDB ID уже используется другим фильмом.';
                        } else {
                            $update_data = [
                                'title' => $title,
                                'description' => $description,
                                'year' => $year,
                                'director' => $director,
                                'genre' => $genre,
                                'duration' => $duration,
                                'tmdb_id' => $tmdb_id,
                                'imdb_id' => $imdb_id,
                                'imdb_rating' => $imdb_rating,
                                'plot' => $plot,
                                'actors' => $actors,
                                'country' => $country,
                                'language' => $language,
                                'awards' => $awards,
                                'box_office' => $box_office,
                                'is_available' => $is_available
                            ];

                            if ($movie->updateMovie($movie_id, $update_data)) {
                                $success_message = 'Фильм обновлен успешно!';
                            } else {
                                $error_message = 'Ошибка при обновлении фильма.';
                            }
                        }
                    } else {
                        $error_message = 'Неверные данные.';
                    }
                    break;

                case 'delete_movie':
                    $movie_id = (int)($_POST['movie_id'] ?? 0);

                    if ($movie_id) {
                        if ($movie->deleteMovie($movie_id)) {
                            $success_message = 'Фильм удален успешно!';
                        } else {
                            $error_message = 'Ошибка при удалении фильма.';
                        }
                    } else {
                        $error_message = 'Неверные данные.';
                    }
                    break;
                    
            case 'update_rating':
                $rating_id = (int)($_POST['rating_id'] ?? 0);
                $rating = (int)($_POST['rating'] ?? 0);
                $review = trim($_POST['review'] ?? '');
                
                if ($rating_id && $rating >= 1 && $rating <= 5) {
                    require_once 'models/MovieRating.php';
                    $movieRating = new MovieRating($db);
                    
                    if ($movieRating->updateRatingByAdmin($rating_id, $rating, $review)) {
                        $success_message = 'Отзыв обновлен успешно!';
                    } else {
                        $error_message = 'Ошибка при обновлении отзыва.';
                    }
                } else {
                    $error_message = 'Неверные данные.';
                }
                break;
                
            case 'delete_rating':
                $rating_id = (int)($_POST['rating_id'] ?? 0);
                
                if ($rating_id) {
                    require_once 'models/MovieRating.php';
                    $movieRating = new MovieRating($db);
                    
                    if ($movieRating->deleteRatingByAdmin($rating_id)) {
                        $success_message = 'Отзыв удален успешно!';
                    } else {
                        $error_message = 'Ошибка при удалении отзыва.';
                    }
                } else {
                    $error_message = 'Неверные данные.';
                }
                break;
        }
}

$total_users = $user->getTotalUsers();
$total_movies = $movie->getTotalMovies();
$pending_requests = $downloadRequest->getTotalRequests(REQUEST_PENDING);

$roles = $user->getAllRoles();

$movies = $movie->getAllMoviesForAdmin();

$users_page = isset($_GET['users_page']) ? (int)$_GET['users_page'] : 1;
$users_limit = 20;
$users_offset = ($users_page - 1) * $users_limit;
$users = $user->getAllUsers($users_limit, $users_offset);

$query = "SELECT dr.*, u.username, u.email, m.title as movie_title 
          FROM download_requests dr 
          JOIN users u ON dr.user_id = u.id 
          JOIN movies m ON dr.movie_id = m.id 
          WHERE dr.status = 'pending' 
          ORDER BY dr.requested_at ASC";
$stmt = $db->prepare($query);
$stmt->execute();
$download_requests = $stmt->fetchAll();

require_once 'models/MovieRating.php';
$movieRating = new MovieRating($db);

$ratings_page = isset($_GET['ratings_page']) ? (int)$_GET['ratings_page'] : 1;
$ratings_limit = 20;
$ratings_offset = ($ratings_page - 1) * $ratings_limit;
$ratings = $movieRating->getAllRatings($ratings_limit, $ratings_offset);
$total_ratings = $movieRating->getTotalRatingsCount();

$all_movies = $movie->getAllMovies(100, 0);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ-панель - <?php echo SITE_NAME; ?></title>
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
                        <i class="fas fa-user-shield"></i>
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
            <div class="admin-header">
                <h1><i class="fas fa-cog"></i> Админ-панель</h1>
                <p>Управление сайтом</p>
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

            <!-- Статистика -->
            <section class="admin-stats">
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $total_users; ?></h3>
                            <p>Пользователей</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-film"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $total_movies; ?></h3>
                            <p>Фильмов</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-download"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo count($download_requests); ?></h3>
                            <p>Запросов на скачивание</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Запросы на скачивание -->
            <?php if (!empty($download_requests)): ?>
                <section class="admin-section">
                    <h2><i class="fas fa-download"></i> Запросы на скачивание</h2>
                    <div class="requests-list">
                        <?php foreach ($download_requests as $request): ?>
                            <div class="request-item">
                                <div class="request-info">
                                    <h4><?php echo escape($request['movie_title']); ?></h4>
                                    <p><strong>Пользователь:</strong> <?php echo escape($request['username']); ?> (<?php echo escape($request['email']); ?>)</p>
                                    <p><strong>Дата запроса:</strong> <?php echo date('d.m.Y H:i', strtotime($request['requested_at'])); ?></p>
                                </div>
                                
                                <form method="POST" class="request-actions">
                                    <input type="hidden" name="action" value="process_download_request">
                                    <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                                    
                                    <div class="form-group">
                                        <label for="admin_notes_<?php echo $request['id']; ?>">Комментарий:</label>
                                        <textarea id="admin_notes_<?php echo $request['id']; ?>" 
                                                  name="admin_notes" rows="2" 
                                                  placeholder="Комментарий для пользователя..."></textarea>
                                    </div>
                                    
                                    <div class="form-actions">
                                        <button type="submit" name="status" value="<?php echo REQUEST_APPROVED; ?>" 
                                                class="btn btn-success btn-small">
                                            <i class="fas fa-check"></i> Одобрить
                                        </button>
                                        <button type="submit" name="status" value="<?php echo REQUEST_REJECTED; ?>" 
                                                class="btn btn-danger btn-small">
                                            <i class="fas fa-times"></i> Отклонить
                                        </button>
                                    </div>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <!-- Управление отзывами -->
            <section class="admin-section">
                <h2><i class="fas fa-star"></i> Управление отзывами</h2>
                <div class="table-responsive">
                    <table class="ratings-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Фильм</th>
                                <th>Пользователь</th>
                                <th>Оценка</th>
                                <th>Отзыв</th>
                                <th>Дата</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ratings as $rating): ?>
                                <tr>
                                    <td><?php echo $rating['id']; ?></td>
                                    <td><?php echo escape($rating['movie_title']); ?></td>
                                    <td><?php echo escape($rating['username']); ?></td>
                                    <td>
                                        <div class="rating-stars">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star <?php echo $i <= $rating['rating'] ? 'active' : ''; ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="review-text">
                                            <?php echo escape(substr($rating['review'], 0, 100)); ?>
                                            <?php if (strlen($rating['review']) > 100): ?>...<?php endif; ?>
                                        </div>
                                    </td>
                                    <td><?php echo date('d.m.Y H:i', strtotime($rating['created_at'])); ?></td>
                                    <td>
                                        <button class="btn btn-primary btn-small" onclick="editRating(<?php echo $rating['id']; ?>)">
                                            <i class="fas fa-edit"></i> Редактировать
                                        </button>
                                        <button class="btn btn-danger btn-small" onclick="deleteRating(<?php echo $rating['id']; ?>)">
                                            <i class="fas fa-trash"></i> Удалить
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if ($total_ratings > $ratings_limit): ?>
                    <div class="pagination">
                        <?php
                        $total_pages = ceil($total_ratings / $ratings_limit);
                        for ($i = 1; $i <= $total_pages; $i++):
                        ?>
                            <a href="?ratings_page=<?php echo $i; ?>" 
                               class="pagination-link <?php echo $i == $ratings_page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Управление пользователями -->
            <section class="admin-section">
                <h2><i class="fas fa-users"></i> Управление пользователями</h2>
                <div class="table-responsive">
                    <table class="users-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Имя пользователя</th>
                                <th>Email</th>
                                <th>Имя</th>
                                <th>Роль</th>
                                <th>Статус</th>
                                <th>Дата регистрации</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user_item): ?>
                                <tr>
                                    <td><?php echo $user_item['id']; ?></td>
                                    <td><?php echo escape($user_item['username']); ?></td>
                                    <td><?php echo escape($user_item['email']); ?></td>
                                    <td><?php echo escape($user_item['first_name'] . ' ' . $user_item['last_name']); ?></td>
                                    <td>
                                        <span class="role-badge role-<?php echo $user_item['role_id'] == 2 ? 'admin' : 'user'; ?>">
                                            <?php echo $user_item['role_id'] == 2 ? 'Администратор' : 'Пользователь'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $user_item['is_active'] ? 'active' : 'inactive'; ?>">
                                            <?php echo $user_item['is_active'] ? 'Активен' : 'Забанен'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d.m.Y', strtotime($user_item['created_at'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button type="button" class="btn btn-primary btn-small" 
                                                    onclick="editUser(<?php echo htmlspecialchars(json_encode($user_item), ENT_QUOTES, 'UTF-8'); ?>)">
                                                <i class="fas fa-edit"></i> Редактировать
                                            </button>
                                            
                                            <?php if ($user_item['id'] !== $_SESSION['user_id']): ?>
                                                <button type="button" class="btn btn-warning btn-small" 
                                                        onclick="changePassword(<?php echo $user_item['id']; ?>)">
                                                    <i class="fas fa-key"></i> Пароль
                                                </button>
                                                
                                                <form method="POST" style="display: inline-block;" 
                                                      onsubmit="return confirm('Вы уверены, что хотите удалить этого пользователя?');">
                                                    <input type="hidden" name="action" value="delete_user">
                                                    <input type="hidden" name="user_id" value="<?php echo $user_item['id']; ?>">
                                                    <button type="submit" class="btn btn-danger btn-small">
                                                        <i class="fas fa-trash"></i> Удалить
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-muted">Текущий пользователь</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Управление фильмами -->
            <section class="admin-section">
                <h2><i class="fas fa-film"></i> Управление фильмами</h2>
                <div class="table-responsive">
                    <table class="movies-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Постер</th>
                                <th>Название</th>
                                <th>Год</th>
                                <th>Режиссер</th>
                                <th>Жанр</th>
                                <th>Статус</th>
                                <th>Дата добавления</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($movies as $movie_item): ?>
                                <tr>
                                    <td><?php echo $movie_item['id']; ?></td>
                                    <td>
                                        <div class="movie-poster-small">
                                            <?php if ($movie_item['tmdb_id']): ?>
                                                <?php 
                                                require_once 'models/TMDBAPI.php';
                                                $tmdb = new TMDBAPI();
                                                $movieDetails = $tmdb->getMovieDetails($movie_item['tmdb_id']);
                                                $posterUrl = $tmdb->getImageUrl($movieDetails['poster_path'] ?? '');
                                                ?>
                                                <img src="<?php echo $posterUrl; ?>" alt="<?php echo escape($movie_item['title']); ?>" 
                                                     onerror="this.src='assets/images/no-poster.png'">
                                            <?php else: ?>
                                                <img src="assets/images/no-poster.png" alt="<?php echo escape($movie_item['title']); ?>">
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="movie-title">
                                            <strong><?php echo escape($movie_item['title']); ?></strong>
                                            <?php if ($movie_item['tmdb_id']): ?>
                                                <small class="tmdb-badge">TMDB: <?php echo $movie_item['tmdb_id']; ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td><?php echo $movie_item['year']; ?></td>
                                    <td><?php echo escape($movie_item['director']); ?></td>
                                    <td><?php echo escape($movie_item['genre']); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $movie_item['is_available'] ? 'active' : 'inactive'; ?>">
                                            <?php echo $movie_item['is_available'] ? 'Доступен' : 'Недоступен'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d.m.Y', strtotime($movie_item['created_at'])); ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <button type="button" class="btn btn-primary btn-small" 
                                                    onclick="editMovie(<?php echo htmlspecialchars(json_encode($movie_item), ENT_QUOTES, 'UTF-8'); ?>)">
                                                <i class="fas fa-edit"></i> Редактировать
                                            </button>
                                            
                                            <form method="POST" style="display: inline-block;" 
                                                  onsubmit="return confirm('Вы уверены, что хотите удалить этот фильм? Это действие нельзя отменить!');">
                                                <input type="hidden" name="action" value="delete_movie">
                                                <input type="hidden" name="movie_id" value="<?php echo $movie_item['id']; ?>">
                                                <button type="submit" class="btn btn-danger btn-small">
                                                    <i class="fas fa-trash"></i> Удалить
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Управление через API -->
            <section class="admin-section">
                <h2><i class="fas fa-cloud"></i> Управление через API</h2>
                <p>Используйте OMDb API для поиска и добавления фильмов с актуальной информацией.</p>
                <a href="movie_api.php" class="btn btn-primary">
                    <i class="fas fa-search"></i> Поиск фильмов через API
                </a>
            </section>

            <!-- Добавление фильма -->
            <section class="admin-section">
                <h2><i class="fas fa-plus"></i> Добавить фильм</h2>
                <form method="POST" class="admin-form">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="action" value="add_movie">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="title">Название фильма *</label>
                            <input type="text" id="title" name="title" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="year">Год *</label>
                            <input type="number" id="year" name="year" min="1900" max="2030" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="director">Режиссер *</label>
                            <input type="text" id="director" name="director" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="genre">Жанр</label>
                            <input type="text" id="genre" name="genre">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="duration">Длительность (минуты)</label>
                            <input type="number" id="duration" name="duration" min="1">
                        </div>
                        
                        <div class="form-group">
                            <label for="poster_url">URL постера</label>
                            <input type="url" id="poster_url" name="poster_url">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="trailer_url">URL трейлера</label>
                        <input type="url" id="trailer_url" name="trailer_url">
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Описание</label>
                        <textarea id="description" name="description" rows="4"></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Добавить фильм
                    </button>
                </form>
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
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 <?php echo SITE_NAME; ?>. Все права защищены.</p>
                <p>Разработано: <strong>Игорь Ефремов 52-03</strong></p>
            </div>
        </div>
    </footer>

    <!-- Модальное окно редактирования пользователя -->
    <div id="editUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-edit"></i> Редактирование профиля</h3>
                <span class="close" onclick="closeModal('editUserModal')">&times;</span>
            </div>
            <form id="editUserForm" method="POST">
                <input type="hidden" name="action" value="edit_user_profile">
                <input type="hidden" name="user_id" id="edit_user_id">
                
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_username">Имя пользователя *</label>
                            <input type="text" id="edit_username" name="username" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_email">Email *</label>
                            <input type="email" id="edit_email" name="email" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_first_name">Имя</label>
                            <input type="text" id="edit_first_name" name="first_name">
                        </div>
                        <div class="form-group">
                            <label for="edit_last_name">Фамилия</label>
                            <input type="text" id="edit_last_name" name="last_name">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_role_id">Роль *</label>
                            <select id="edit_role_id" name="role_id" required>
                                <?php foreach ($roles as $role): ?>
                                    <option value="<?php echo $role['id']; ?>"><?php echo escape($role['display_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" id="edit_is_active" name="is_active" value="1">
                                <span class="checkmark"></span>
                                Активен
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_ban_reason">Причина бана (если пользователь забанен)</label>
                        <textarea id="edit_ban_reason" name="ban_reason" rows="3" 
                                  placeholder="Укажите причину блокировки..."></textarea>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editUserModal')">
                        Отмена
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Сохранить изменения
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Модальное окно смены пароля -->
    <div id="changePasswordModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-key"></i> Смена пароля</h3>
                <span class="close" onclick="closeModal('changePasswordModal')">&times;</span>
            </div>
            <form id="changePasswordForm" method="POST">
                <input type="hidden" name="action" value="change_user_password">
                <input type="hidden" name="user_id" id="change_password_user_id">
                
                <div class="modal-body">
                    <div class="form-group">
                        <label for="new_password">Новый пароль *</label>
                        <input type="password" id="new_password" name="new_password" required 
                               minlength="<?php echo PASSWORD_MIN_LENGTH; ?>"
                               placeholder="Минимум <?php echo PASSWORD_MIN_LENGTH; ?> символов">
                        <small class="form-text">Пароль должен содержать минимум <?php echo PASSWORD_MIN_LENGTH; ?> символов</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Подтвердите пароль *</label>
                        <input type="password" id="confirm_password" name="confirm_password" required
                               placeholder="Повторите новый пароль">
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('changePasswordModal')">
                        Отмена
                    </button>
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-key"></i> Изменить пароль
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Модальное окно редактирования фильма -->
    <div id="editMovieModal" class="modal">
        <div class="modal-content modal-large">
            <div class="modal-header">
                <h3><i class="fas fa-film"></i> Редактирование фильма</h3>
                <span class="close" onclick="closeModal('editMovieModal')">&times;</span>
            </div>
            <form id="editMovieForm" method="POST">
                <input type="hidden" name="action" value="edit_movie">
                <input type="hidden" name="movie_id" id="edit_movie_id">
                
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_title">Название фильма *</label>
                            <input type="text" id="edit_title" name="title" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_year">Год выпуска *</label>
                            <input type="number" id="edit_year" name="year" min="1900" max="2030" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_director">Режиссер</label>
                            <input type="text" id="edit_director" name="director">
                        </div>
                        <div class="form-group">
                            <label for="edit_genre">Жанр</label>
                            <input type="text" id="edit_genre" name="genre">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_duration">Продолжительность (мин)</label>
                            <input type="number" id="edit_duration" name="duration" min="1" max="600">
                        </div>
                        <div class="form-group">
                            <label for="edit_tmdb_id">TMDB ID</label>
                            <input type="number" id="edit_tmdb_id" name="tmdb_id" min="1">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_imdb_id">IMDb ID</label>
                            <input type="text" id="edit_imdb_id" name="imdb_id" placeholder="tt1234567">
                        </div>
                        <div class="form-group">
                            <label for="edit_imdb_rating">IMDb рейтинг</label>
                            <input type="number" id="edit_imdb_rating" name="imdb_rating" min="0" max="10" step="0.1">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_description">Описание</label>
                        <textarea id="edit_description" name="description" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_plot">Сюжет</label>
                        <textarea id="edit_plot" name="plot" rows="3"></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_actors">Актеры</label>
                            <textarea id="edit_actors" name="actors" rows="2"></textarea>
                        </div>
                        <div class="form-group">
                            <label for="edit_country">Страна</label>
                            <input type="text" id="edit_country" name="country">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_language">Язык</label>
                            <input type="text" id="edit_language" name="language">
                        </div>
                        <div class="form-group">
                            <label for="edit_box_office">Кассовые сборы</label>
                            <input type="text" id="edit_box_office" name="box_office">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_awards">Награды</label>
                        <textarea id="edit_awards" name="awards" rows="2"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" id="edit_is_available" name="is_available" value="1">
                            <span class="checkmark"></span>
                            Доступен для просмотра
                        </label>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editMovieModal')">
                        Отмена
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Сохранить изменения
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Модальное окно для редактирования отзыва -->
    <div id="editRatingModal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-edit"></i> Редактирование отзыва</h3>
                <button type="button" class="modal-close" onclick="closeModal('editRatingModal')">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="action" value="update_rating">
                <input type="hidden" id="edit_rating_id" name="rating_id">
                
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit_rating_rating">Оценка</label>
                        <select id="edit_rating_rating" name="rating" required>
                            <option value="1">1 звезда</option>
                            <option value="2">2 звезды</option>
                            <option value="3">3 звезды</option>
                            <option value="4">4 звезды</option>
                            <option value="5">5 звезд</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_rating_review">Отзыв</label>
                        <textarea id="edit_rating_review" name="review" rows="5" 
                                  placeholder="Введите отзыв..."></textarea>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editRatingModal')">
                        Отмена
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Сохранить изменения
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
    <script>
        function editMovie(movieData) {
            document.getElementById('edit_movie_id').value = movieData.id;
            document.getElementById('edit_title').value = movieData.title || '';
            document.getElementById('edit_year').value = movieData.year || '';
            document.getElementById('edit_director').value = movieData.director || '';
            document.getElementById('edit_genre').value = movieData.genre || '';
            document.getElementById('edit_duration').value = movieData.duration || '';
            document.getElementById('edit_tmdb_id').value = movieData.tmdb_id || '';
            document.getElementById('edit_imdb_id').value = movieData.imdb_id || '';
            document.getElementById('edit_imdb_rating').value = movieData.imdb_rating || '';
            document.getElementById('edit_description').value = movieData.description || '';
            document.getElementById('edit_plot').value = movieData.plot || '';
            document.getElementById('edit_actors').value = movieData.actors || '';
            document.getElementById('edit_country').value = movieData.country || '';
            document.getElementById('edit_language').value = movieData.language || '';
            document.getElementById('edit_box_office').value = movieData.box_office || '';
            document.getElementById('edit_awards').value = movieData.awards || '';
            document.getElementById('edit_is_available').checked = movieData.is_available == 1;
            
            openModal('editMovieModal');
        }

        function editUser(userData) {
            document.getElementById('edit_user_id').value = userData.id;
            document.getElementById('edit_username').value = userData.username;
            document.getElementById('edit_email').value = userData.email;
            document.getElementById('edit_first_name').value = userData.first_name || '';
            document.getElementById('edit_last_name').value = userData.last_name || '';
            document.getElementById('edit_role_id').value = userData.role_id;
            document.getElementById('edit_is_active').checked = userData.is_active == 1;
            document.getElementById('edit_ban_reason').value = userData.ban_reason || '';
            
            openModal('editUserModal');
        }

        function changePassword(userId) {
            document.getElementById('change_password_user_id').value = userId;
            document.getElementById('new_password').value = '';
            document.getElementById('confirm_password').value = '';
            
            openModal('changePasswordModal');
        }

        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
            document.body.style.overflow = 'hidden';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target === modal) {
                    modal.style.display = 'none';
                    document.body.style.overflow = 'auto';
                }
            });
        }

        document.getElementById('changePasswordForm').addEventListener('submit', function(e) {
            const password = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Пароли не совпадают!');
                return false;
            }
            
            if (password.length < <?php echo PASSWORD_MIN_LENGTH; ?>) {
                e.preventDefault();
                alert('Пароль должен содержать минимум <?php echo PASSWORD_MIN_LENGTH; ?> символов!');
                return false;
            }
        });
        
        function editRating(ratingId) {
            fetch('admin.php?action=get_rating&rating_id=' + ratingId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('edit_rating_id').value = data.rating.id;
                        document.getElementById('edit_rating_rating').value = data.rating.rating;
                        document.getElementById('edit_rating_review').value = data.rating.review;
                        document.getElementById('editRatingModal').style.display = 'block';
                    } else {
                        alert('Ошибка при загрузке отзыва');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Ошибка при загрузке отзыва');
                });
        }
        
        function deleteRating(ratingId) {
            if (confirm('Вы уверены, что хотите удалить этот отзыв?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_rating">
                    <input type="hidden" name="rating_id" value="${ratingId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
    </script>
</body>
</html>
