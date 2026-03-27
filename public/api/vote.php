<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/helpers.php';
require_once dirname(__DIR__, 2) . '/src/Auth.php';
require_once dirname(__DIR__, 2) . '/src/EventStore.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

Auth::requireAuth('frontend');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'Method not allowed'], 405);
}

csrf_check(true);

$eventId   = trim($_POST['event_id'] ?? '');
$voterName = trim($_POST['voter_name'] ?? '');
$tmdbId    = (int) ($_POST['tmdb_id'] ?? 0);

if ($eventId === '' || $voterName === '' || $tmdbId === 0) {
    json_response(['error' => 'Missing required fields'], 400);
}

if (mb_strlen($voterName) > 50) {
    json_response(['error' => 'Name too long'], 400);
}

$event = EventStore::find($eventId);
if ($event === null) {
    json_response(['error' => 'Event not found'], 404);
}

// Check event is still in the future
$now = new DateTimeImmutable();
$eventTime = new DateTimeImmutable($event['datetime']);
if ($eventTime < $now) {
    json_response(['error' => 'Voting has closed for this event'], 403);
}

// Check movie exists in event
$movieExists = false;
foreach ($event['movies'] as $movie) {
    if ($movie['tmdb_id'] === $tmdbId) {
        $movieExists = true;
        break;
    }
}
if (!$movieExists) {
    json_response(['error' => 'Movie not in event'], 400);
}

// Record vote in session (prevent double voting)
if (!isset($_SESSION['voted_events'])) {
    $_SESSION['voted_events'] = [];
}
if (in_array($eventId, $_SESSION['voted_events'], true)) {
    json_response(['error' => 'Already voted for this event'], 409);
}

$results = EventStore::addVote($eventId, $voterName, $tmdbId);

$_SESSION['voted_events'][] = $eventId;

json_response(['success' => true, 'results' => $results]);
