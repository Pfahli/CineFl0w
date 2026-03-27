<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/helpers.php';
require_once dirname(__DIR__, 2) . '/src/Auth.php';
require_once dirname(__DIR__, 2) . '/src/EventStore.php';
require_once dirname(__DIR__, 2) . '/src/TmdbClient.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

Auth::requireAuth('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed'], 405);
}

csrf_check(true);

$eventId = trim($_POST['event_id'] ?? '');
$tmdbId  = (int) ($_POST['tmdb_id'] ?? 0);

if ($eventId === '' || $tmdbId === 0) {
    json_response(['error' => 'Missing required fields'], 400);
}

$event = EventStore::find($eventId);
if ($event === null) {
    json_response(['error' => 'Event not found'], 404);
}

try {
    $tmdb   = new TmdbClient();
    $detail = $tmdb->getMovieDetails($tmdbId);

    if ($detail === null) {
        json_response(['error' => 'Movie not found on TMDB'], 404);
    }

    $posterPath   = null;
    $backdropPath = null;

    if (!empty($detail['poster_path'])) {
        $posterPath = $tmdb->downloadPoster($tmdbId, $detail['poster_path']);
    }
    if (!empty($detail['backdrop_path'])) {
        $backdropPath = $tmdb->downloadBackdrop($tmdbId, $detail['backdrop_path']);
    }

    $genres = array_map(fn($g) => $g['name'], $detail['genres'] ?? []);

    $movie = [
        'tmdb_id'       => $tmdbId,
        'title'         => $detail['title'] ?? $detail['original_title'] ?? '',
        'year'          => isset($detail['release_date']) ? (int) substr($detail['release_date'], 0, 4) : null,
        'genres'        => $genres,
        'description'   => $detail['overview'] ?? '',
        'poster_path'   => $posterPath,
        'backdrop_path' => $backdropPath,
    ];

    EventStore::addMovie($eventId, $movie);

    json_response(['success' => true, 'movie' => $movie]);
} catch (RuntimeException $e) {
    json_response(['error' => $e->getMessage()], 500);
}
