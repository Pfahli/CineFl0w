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

$id       = trim($_POST['id'] ?? '');
$title    = trim($_POST['title'] ?? '');
$datetime = trim($_POST['datetime'] ?? '');

if ($title === '' || $datetime === '') {
    json_response(['error' => 'Title and datetime are required'], 400);
}

// Validate datetime format
try {
    $dt = new DateTimeImmutable($datetime);
} catch (Exception) {
    json_response(['error' => 'Invalid datetime format'], 400);
}

// Generate id from date + slug if creating new
if ($id === '') {
    $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $title));
    $slug = trim($slug, '-');
    $id   = $dt->format('Ymd') . '-' . $slug;
}

$existing = EventStore::find($id);

$event = [
    'id'         => $id,
    'title'      => $title,
    'datetime'   => $dt->format('c'),
    'movies'     => $existing['movies'] ?? [],
    'votes'      => $existing['votes'] ?? [],
    'created_at' => $existing['created_at'] ?? '',
];

EventStore::save($event);

json_response(['success' => true, 'id' => $id]);
