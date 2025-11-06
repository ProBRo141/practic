<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'models/Movie.php';

header('Content-Type: application/json');

$database = new Database();
$db = $database->getConnection();
$movie = new Movie($db);

$query = $_GET['q'] ?? '';
$limit = 10;

if (strlen($query) >= 2) {
    $movies = $movie->getAllMovies($limit, 0, $query);
    
    $results = [];
    foreach ($movies as $movie_item) {
        $results[] = [
            'id' => $movie_item['id'],
            'title' => $movie_item['title'],
            'year' => $movie_item['year'],
            'genre' => $movie_item['genre'],
            'rating' => $movie_item['rating'],
            'url' => 'movie.php?id=' . $movie_item['id']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'results' => $results,
        'count' => count($results)
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Минимум 2 символа для поиска'
    ]);
}
?>
