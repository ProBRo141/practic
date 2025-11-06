<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'models/TMDBAPI.php';
require_once 'models/Movie.php';

requireAdmin();

$database = new Database();
$db = $database->getConnection();
$movieAPI = new TMDBAPI();
$movieModel = new Movie($db);

$message = '';
$error = '';

if ($_POST && isset($_POST['search_movies'])) {
    $query = trim($_POST['search_query']);
    if (!empty($query)) {
        $error = 'Поиск фильмов отключен. Требуется API ключ TMDB.';
    }
}

if ($_POST && isset($_POST['add_movie'])) {
    $tmdbId = $_POST['tmdb_id'];
    $movieData = $movieAPI->getMovieDetails($tmdbId);
    
    if ($movieData) {
        $movieId = $movieAPI->saveMovieToDatabase($movieData, $db);
        if ($movieId) {
            $message = "Фильм успешно добавлен!";
        } else {
            $error = "Фильм уже существует в базе данных.";
        }
    } else {
        $error = "Не удалось получить информацию о фильме.";
    }
}

if ($_POST && isset($_POST['update_movie'])) {
    $tmdbId = $_POST['tmdb_id'];
    $movieData = $movieAPI->getMovieDetails($tmdbId);
    
    if ($movieData) {
        $success = $movieAPI->updateMovieInDatabase($movieData, $db);
        if ($success) {
            $message = "Информация о фильме обновлена!";
        } else {
            $error = "Не удалось обновить информацию о фильме.";
        }
    } else {
        $error = "Не удалось получить информацию о фильме.";
    }
}

$movies = $movieModel->getAllMovies(50, 0);
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление фильмами через API | <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <!-- Шапка -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <a href="index.php">
                        <i class="fas fa-film"></i>
                        <?php echo SITE_NAME; ?>
                    </a>
                </div>
                
                <nav class="nav">
                    <a href="index.php">Главная</a>
                    <a href="admin.php">Админ-панель</a>
                    <a href="logout.php">Выйти</a>
                </nav>
            </div>
        </div>
    </header>

    <main class="main">
        <div class="container">
            <div class="page-header">
                <h1><i class="fas fa-search"></i> Управление фильмами через API</h1>
                <p>Поиск и добавление фильмов из базы данных OMDb</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo escape($message); ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo escape($error); ?>
                </div>
            <?php endif; ?>

            <!-- Популярные фильмы -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-star"></i> Популярные фильмы</h2>
                </div>
                <div class="card-body">
                    <p>Добавьте популярные фильмы одним кликом:</p>
                    
                    <div class="movies-grid">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            <strong>Популярные фильмы отключены</strong><br>
                            Для получения популярных фильмов требуется API ключ TMDB.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Поиск фильмов -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-search"></i> Поиск фильмов</h2>
                </div>
                <div class="card-body">
                    <form method="POST" class="form">
                        <div class="form-group">
                            <label for="search_query">Название фильма:</label>
                            <input type="text" id="search_query" name="search_query" 
                                   placeholder="Введите название фильма..." required>
                        </div>
                        <button type="submit" name="search_movies" class="btn btn-primary">
                            <i class="fas fa-search"></i> Найти фильмы
                        </button>
                    </form>
                </div>
            </div>

            <!-- Результаты поиска -->
            <?php if (isset($searchResults) && !empty($searchResults)): ?>
                <div class="card">
                    <div class="card-header">
                        <h2><i class="fas fa-list"></i> Результаты поиска</h2>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            <strong>Поиск отключен</strong><br>
                            Для поиска фильмов требуется API ключ TMDB.
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Обновление существующих фильмов -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-sync"></i> Обновление фильмов</h2>
                </div>
                <div class="card-body">
                    <p>Выберите фильм для обновления информации из API:</p>
                    
                    <div class="movies-grid">
                        <?php foreach ($movies as $movie): ?>
                            <?php if (!empty($movie['imdb_id'])): ?>
                                <div class="movie-card">
                                    <div class="movie-poster">
                                        <img src="<?php echo escape($movie['poster_url']); ?>" 
                                             alt="<?php echo escape($movie['title']); ?>"
                                             onerror="this.src='assets/images/no-poster.svg'">
                                    </div>
                                    <div class="movie-info">
                                        <h3><?php echo escape($movie['title']); ?></h3>
                                        <p class="movie-year"><?php echo escape($movie['year']); ?></p>
                                        <p class="movie-rating">
                                            <i class="fas fa-star"></i>
                                            <?php echo escape($movie['imdb_rating']); ?>
                                        </p>
                                        
                                        <div class="movie-actions">
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="imdb_id" value="<?php echo escape($movie['imdb_id']); ?>">
                                                <button type="submit" name="update_movie" class="btn btn-outline btn-small">
                                                    <i class="fas fa-sync"></i> Обновить
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Информация об API -->
            <div class="card">
                <div class="card-header">
                    <h2><i class="fas fa-info-circle"></i> Информация об API</h2>
                </div>
                <div class="card-body">
                    <p><strong>TMDB API</strong> - The Movie Database работает без ключей!</p>
                    <ul>
                        <li>✅ Поиск фильмов по названию</li>
                        <li>✅ Популярные и топ-рейтинговые фильмы</li>
                        <li>✅ Высококачественные постеры</li>
                        <li>✅ Актуальные рейтинги и описания</li>
                        <li>✅ Работает сразу без настройки</li>
                        <li>✅ Не требует API ключей</li>
                        <li>✅ Русская локализация</li>
                    </ul>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <strong>Готово к использованию!</strong> Все картинки и данные загружаются из TMDB.
                    </div>
                    <p><a href="https://www.themoviedb.org/" target="_blank" class="btn btn-outline">
                        <i class="fas fa-external-link-alt"></i> Посетить TMDB
                    </a></p>
                </div>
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
                        <li><a href="admin.php">Админ-панель</a></li>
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
