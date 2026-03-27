<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/helpers.php';
require_once dirname(__DIR__, 2) . '/src/Auth.php';
require_once dirname(__DIR__, 2) . '/src/TmdbClient.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

Auth::requireAuth('admin');

$query = trim($_GET['q'] ?? '');
if ($query === '' || mb_strlen($query) < 2) {
    json_response(['results' => []]);
}

try {
    $tmdb = new TmdbClient();
    $results = $tmdb->searchMovies($query);
    json_response(['results' => $results]);
} catch (RuntimeException $e) {
    json_response(['error' => $e->getMessage()], 500);
}
