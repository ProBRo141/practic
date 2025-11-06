<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'models/Movie.php';

$database = new Database();
$db = $database->getConnection();
$movie = new Movie($db);

echo "<h2>🔧 ИСПРАВЛЕНИЕ РЕЙТИНГОВ ФИЛЬМОВ</h2>";

$query = "SELECT id, title FROM movies";
$stmt = $db->prepare($query);
$stmt->execute();
$movies = $stmt->fetchAll();

echo "<h3>Пересчет рейтингов:</h3>";
foreach ($movies as $movie_data) {
    $movie_id = $movie_data['id'];
    $title = $movie_data['title'];
    
    $query = "SELECT AVG(rating) as avg_rating, COUNT(*) as total_votes 
              FROM movie_ratings WHERE movie_id = :movie_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':movie_id', $movie_id);
    $stmt->execute();
    $rating_data = $stmt->fetch();
    
    $avg_rating = $rating_data['avg_rating'] ? round($rating_data['avg_rating'], 1) : 0;
    $total_votes = $rating_data['total_votes'];
    
    $movie->updateMovieRating($movie_id);
    
    echo "📽️ <strong>{$title}</strong>: {$avg_rating}/10 ({$total_votes} оценок)<br>";
}

echo "<h3>Проверка оценок пользователей:</h3>";
$query = "SELECT mr.*, u.username, u.first_name, u.last_name, m.title 
          FROM movie_ratings mr 
          JOIN users u ON mr.user_id = u.id 
          JOIN movies m ON mr.movie_id = m.id
          ORDER BY mr.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$ratings = $stmt->fetchAll();

foreach ($ratings as $rating) {
    echo "👤 <strong>{$rating['username']}</strong> ({$rating['first_name']} {$rating['last_name']}) - ";
    echo "<strong>{$rating['title']}</strong>: {$rating['rating']}/10<br>";
    echo "💬 {$rating['review']}<br>";
    echo "📅 " . date('d.m.Y H:i', strtotime($rating['created_at'])) . "<br><br>";
}

echo "<h3>✅ ИСПРАВЛЕНИЕ ЗАВЕРШЕНО!</h3>";
echo "<p><a href='index.php'>← Вернуться на главную</a></p>";
?>
