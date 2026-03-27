<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/helpers.php';
require_once dirname(__DIR__, 2) . '/src/Auth.php';
require_once dirname(__DIR__, 2) . '/src/EventStore.php';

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

try {
    EventStore::removeMovie($eventId, $tmdbId);
    json_response(['success' => true]);
} catch (RuntimeException $e) {
    json_response(['error' => $e->getMessage()], 500);
}
