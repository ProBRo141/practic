<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'models/Movie.php';
require_once 'models/TMDBAPI.php';

$database = new Database();
$db = $database->getConnection();

if (isset($_SESSION['user_id'])) {
    refreshUserSession($db);
}

$movie = new Movie($db);
$tmdbAPI = new TMDBAPI();

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = MOVIES_PER_PAGE;
$offset = ($page - 1) * $limit;

$search = $_GET['search'] ?? '';
$genre = $_GET['genre'] ?? '';
$year = $_GET['year'] ?? '';

$movies = $movie->getAllMovies($limit, $offset, $search, $genre, $year);
$total_movies = $movie->getTotalMovies($search, $genre, $year);
$total_pages = ceil($total_movies / $limit);

$genres = $movie->getGenres();
$years = $movie->getYears();

$top_movies = $movie->getTopMovies(5);

$tmdb_cache = [];
$all_movies = array_merge($top_movies, $movies);
foreach ($all_movies as $movie_item) {
    if ($movie_item['tmdb_id']) {
        $tmdb_cache[$movie_item['tmdb_id']] = $tmdbAPI->getMovieDetails($movie_item['tmdb_id']);
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Лучшие фильмы онлайн</title>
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
            
            <div class="nav-search">
                <div class="search-container">
                    <input type="text" id="search-input" placeholder="Поиск фильмов..." 
                           value="<?php echo escape($search); ?>">
                    <button type="button" id="search-btn"><i class="fas fa-search"></i></button>
                    <div id="search-results" class="search-results"></div>
                </div>
            </div>
            
            <div class="nav-menu">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <div class="nav-user">
                        <span class="user-name">
                            <i class="fas fa-user"></i>
                            <?php echo escape($_SESSION['username']); ?>
                        </span>
                        <div class="user-menu">
                            <a href="profile.php"><i class="fas fa-user-circle"></i> Профиль</a>
                            <a href="notifications.php">
                                <i class="fas fa-bell"></i> Уведомления
                                <?php if (isset($_SESSION['unread_notifications']) && $_SESSION['unread_notifications'] > 0): ?>
                                    <span class="badge"><?php echo $_SESSION['unread_notifications']; ?></span>
                                <?php endif; ?>
                            </a>
                            <?php if (isset($_SESSION['user_role_id']) && (int)$_SESSION['user_role_id'] === ROLE_ADMIN): ?>
                                <a href="admin.php"><i class="fas fa-cog"></i> Админ-панель</a>
                            <?php endif; ?>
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

    <!-- Главный контент -->
    <main class="main-content">
        <!-- Героический баннер -->
        <section class="hero-section fade-in">
            <div class="hero-content">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php
                    $hour = (int)date('H');
                    $greeting = '';
                    if ($hour < 6) {
                        $greeting = 'Доброй ночи';
                    } elseif ($hour < 12) {
                        $greeting = 'Доброе утро';
                    } elseif ($hour < 18) {
                        $greeting = 'Добрый день';
                    } else {
                        $greeting = 'Добрый вечер';
                    }
                    ?>
                    <h1><?php echo $greeting; ?>, <?php echo escape(trim($_SESSION['user_name']) ?: $_SESSION['username']); ?>!</h1>
                    <p>Добро пожаловать обратно в мир кино</p>
                <?php else: ?>
                    <h1>Добро пожаловать в мир кино</h1>
                    <p>Откройте для себя лучшие фильмы всех времен</p>
                <?php endif; ?>
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <div class="hero-actions">
                        <a href="register.php" class="btn btn-primary btn-large">
                            <i class="fas fa-user-plus"></i> Присоединиться
                        </a>
                        <a href="login.php" class="btn btn-outline btn-large">
                            <i class="fas fa-sign-in-alt"></i> Войти
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Фильтры -->
        <section class="filters-section">
            <div class="container">
                <form method="GET" class="filters-form">
                    <input type="hidden" name="search" value="<?php echo escape($search); ?>">
                    
                    <div class="filter-group">
                        <label for="genre">Жанр:</label>
                        <select name="genre" id="genre">
                            <option value="">Все жанры</option>
                            <?php foreach ($genres as $g): ?>
                                <option value="<?php echo escape($g); ?>" 
                                        <?php echo $genre === $g ? 'selected' : ''; ?>>
                                    <?php echo escape($g); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="year">Год:</label>
                        <select name="year" id="year">
                            <option value="">Все годы</option>
                            <?php foreach ($years as $y): ?>
                                <option value="<?php echo $y; ?>" 
                                        <?php echo $year == $y ? 'selected' : ''; ?>>
                                    <?php echo $y; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Применить
                    </button>
                    
                    <?php if ($search || $genre || $year): ?>
                        <a href="index.php" class="btn btn-outline">
                            <i class="fas fa-times"></i> Сбросить
                        </a>
                    <?php endif; ?>
                </form>
            </div>
        </section>

        <!-- Топ фильмы -->
        <?php if (!empty($top_movies) && !$search && !$genre && !$year): ?>
            <section class="top-movies-section">
                <div class="container">
                    <h2><i class="fas fa-star"></i> Топ фильмы</h2>
                    <div class="movies-grid top-movies fade-in">
                        <?php foreach ($top_movies as $top_movie): ?>
                            <div class="movie-card">
                                <div class="movie-poster">
                                    <?php if ($top_movie['tmdb_id']): ?>
                                        <?php 
                                        $movieDetails = $tmdb_cache[$top_movie['tmdb_id']] ?? null;
                                        $posterUrl = $movieDetails ? $tmdbAPI->getImageUrl($movieDetails['poster_path']) : $tmdbAPI->getDefaultPoster();
                                        ?>
                                        <img src="<?php echo escape($posterUrl); ?>" 
                                             alt="<?php echo escape($top_movie['title']); ?>"
                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <div class="no-poster" style="display: none;">
                                            <i class="fas fa-film"></i>
                                        </div>
                                    <?php else: ?>
                                        <div class="no-poster">
                                            <i class="fas fa-film"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div class="movie-rating">
                                        <i class="fas fa-star"></i>
                                        <?php echo number_format($top_movie['rating'], 1); ?>
                                    </div>
                                </div>
                                <div class="movie-info">
                                    <h3><?php echo escape($top_movie['title']); ?></h3>
                                    <p class="movie-year"><?php echo $top_movie['year']; ?></p>
                                    <p class="movie-genre"><?php echo escape($top_movie['genre']); ?></p>
                                </div>
                                <div class="movie-actions">
                                    <a href="movie.php?id=<?php echo $top_movie['id']; ?>" 
                                       class="btn btn-primary btn-small">
                                        <i class="fas fa-eye"></i> Подробнее
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <!-- Список фильмов -->
        <section class="movies-section">
            <div class="container">
                <div class="section-header">
                    <h2>
                        <?php if ($search): ?>
                            Результаты поиска: "<?php echo escape($search); ?>"
                        <?php elseif ($genre || $year): ?>
                            Фильтрованные фильмы
                        <?php else: ?>
                            Все фильмы
                        <?php endif; ?>
                    </h2>
                    <p>Найдено фильмов: <?php echo $total_movies; ?></p>
                </div>

                <?php if (empty($movies)): ?>
                    <div class="no-results">
                        <i class="fas fa-search"></i>
                        <h3>Фильмы не найдены</h3>
                        <p>Попробуйте изменить параметры поиска</p>
                    </div>
                <?php else: ?>
                    <div class="movies-grid fade-in">
                        <?php foreach ($movies as $movie_item): ?>
                            <div class="movie-card">
                                <div class="movie-poster">
                                    <?php if ($movie_item['tmdb_id']): ?>
                                        <?php 
                                        $movieDetails = $tmdb_cache[$movie_item['tmdb_id']] ?? null;
                                        $posterUrl = $movieDetails ? $tmdbAPI->getImageUrl($movieDetails['poster_path']) : $tmdbAPI->getDefaultPoster();
                                        ?>
                                        <img src="<?php echo escape($posterUrl); ?>" 
                                             alt="<?php echo escape($movie_item['title']); ?>"
                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <div class="no-poster" style="display: none;">
                                            <i class="fas fa-film"></i>
                                        </div>
                                    <?php else: ?>
                                        <div class="no-poster">
                                            <i class="fas fa-film"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div class="movie-rating">
                                        <i class="fas fa-star"></i>
                                        <?php echo number_format($movie_item['rating'], 1); ?>
                                    </div>
                                </div>
                                <div class="movie-info">
                                    <h3><?php echo escape($movie_item['title']); ?></h3>
                                    <p class="movie-year"><?php echo $movie_item['year']; ?></p>
                                    <p class="movie-genre"><?php echo escape($movie_item['genre']); ?></p>
                                    <p class="movie-director">Режиссер: <?php echo escape($movie_item['director']); ?></p>
                                </div>
                                <div class="movie-actions">
                                    <a href="movie.php?id=<?php echo $movie_item['id']; ?>" 
                                       class="btn btn-primary btn-small">
                                        <i class="fas fa-eye"></i> Подробнее
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Пагинация -->
                    <?php if ($total_pages > 1): ?>
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&genre=<?php echo urlencode($genre); ?>&year=<?php echo urlencode($year); ?>" 
                                   class="btn btn-outline">
                                    <i class="fas fa-chevron-left"></i> Назад
                                </a>
                            <?php endif; ?>
                            
                            <span class="pagination-info">
                                Страница <?php echo $page; ?> из <?php echo $total_pages; ?>
                            </span>
                            
                            <?php if ($page < $total_pages): ?>
                                <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&genre=<?php echo urlencode($genre); ?>&year=<?php echo urlencode($year); ?>" 
                                   class="btn btn-outline">
                                    Вперед <i class="fas fa-chevron-right"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </section>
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
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <li><a href="profile.php">Профиль</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Контакты</h4>
                    <p>Email: igor716uik@gmail.com</p>
                    <p>Телефон: +7 911 816 93 73</p>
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
        let searchTimeout;
        const searchInput = document.getElementById('search-input');
        const searchResults = document.getElementById('search-results');
        const searchBtn = document.getElementById('search-btn');

        searchInput.addEventListener('input', function() {
            const query = this.value.trim();
            
            clearTimeout(searchTimeout);
            
            if (query.length >= 2) {
                searchTimeout = setTimeout(() => {
                    performSearch(query);
                }, 300);
            } else {
                searchResults.innerHTML = '';
                searchResults.style.display = 'none';
            }
        });

        searchBtn.addEventListener('click', function() {
            const query = searchInput.value.trim();
            if (query) {
                window.location.href = `index.php?search=${encodeURIComponent(query)}`;
            }
        });

        function performSearch(query) {
            fetch(`search_api.php?q=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.results.length > 0) {
                        displayResults(data.results);
                    } else {
                        searchResults.innerHTML = '<div class="no-results">Фильмы не найдены</div>';
                        searchResults.style.display = 'block';
                    }
                })
                .catch(error => {
                    console.error('Ошибка поиска:', error);
                });
        }

        function displayResults(results) {
            let html = '<div class="search-results-list">';
            results.forEach(movie => {
                html += `
                    <div class="search-result-item" onclick="window.location.href='${movie.url}'">
                        <div class="result-title">${movie.title}</div>
                        <div class="result-meta">${movie.year} • ${movie.genre} • ⭐ ${movie.rating}</div>
                    </div>
                `;
            });
            html += '</div>';
            searchResults.innerHTML = html;
            searchResults.style.display = 'block';
        }

        document.addEventListener('click', function(e) {
            if (!e.target.closest('.search-container')) {
                searchResults.style.display = 'none';
            }
        });
    </script>
    <script src="assets/js/animations.js"></script>
</body>
</html>
