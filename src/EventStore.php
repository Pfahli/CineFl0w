<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

class EventStore
{
    private static string $eventsDir;

    private static function dir(): string
    {
        if (!isset(self::$eventsDir)) {
            self::$eventsDir = base_path('data/events');
            if (!is_dir(self::$eventsDir)) {
                mkdir(self::$eventsDir, 0755, true);
            }
        }
        return self::$eventsDir;
    }

    private static function pathFor(string $id): string
    {
        // Sanitize id: only alphanumeric, dash, underscore
        $safe = preg_replace('/[^a-z0-9\-_]/i', '', $id);
        return self::dir() . '/' . $safe . '.json';
    }

    /**
     * Returns all events, sorted by datetime descending.
     */
    public static function all(): array
    {
        $events = [];
        foreach (glob(self::dir() . '/*.json') as $file) {
            $data = self::readFile($file);
            if ($data !== null) {
                $events[] = $data;
            }
        }
        usort($events, fn($a, $b) => strcmp($b['datetime'], $a['datetime']));
        return $events;
    }

    /**
     * Returns upcoming events (datetime >= now), sorted ascending.
     */
    public static function upcoming(): array
    {
        $now = (new DateTimeImmutable())->format('c');
        $events = array_filter(self::all(), fn($e) => $e['datetime'] >= $now);
        usort($events, fn($a, $b) => strcmp($a['datetime'], $b['datetime']));
        return array_values($events);
    }

    /**
     * Find event by id. Returns null if not found.
     */
    public static function find(string $id): ?array
    {
        $path = self::pathFor($id);
        if (!file_exists($path)) {
            return null;
        }
        return self::readFile($path);
    }

    /**
     * Save (create or update) an event.
     */
    public static function save(array $event): void
    {
        if (empty($event['id'])) {
            throw new InvalidArgumentException('Event must have an id.');
        }
        $event['updated_at'] = (new DateTimeImmutable())->format('c');
        if (empty($event['created_at'])) {
            $event['created_at'] = $event['updated_at'];
        }
        if (!isset($event['movies'])) {
            $event['movies'] = [];
        }
        if (!isset($event['votes'])) {
            $event['votes'] = [];
        }
        self::writeFile(self::pathFor($event['id']), $event);
    }

    /**
     * Delete an event by id.
     */
    public static function delete(string $id): bool
    {
        $path = self::pathFor($id);
        if (file_exists($path)) {
            return unlink($path);
        }
        return false;
    }

    /**
     * Add a vote to an event.
     */
    public static function addVote(string $eventId, string $voterName, int $tmdbId): array
    {
        $event = self::find($eventId);
        if ($event === null) {
            throw new RuntimeException('Event not found: ' . $eventId);
        }

        $vote = [
            'voter_name' => $voterName,
            'tmdb_id'    => $tmdbId,
            'voted_at'   => (new DateTimeImmutable())->format('c'),
        ];
        $event['votes'][] = $vote;
        self::save($event);

        return self::getResults($event);
    }

    /**
     * Add a movie to an event.
     */
    public static function addMovie(string $eventId, array $movie): void
    {
        $event = self::find($eventId);
        if ($event === null) {
            throw new RuntimeException('Event not found: ' . $eventId);
        }

        // Prevent duplicates
        foreach ($event['movies'] as $m) {
            if ($m['tmdb_id'] === $movie['tmdb_id']) {
                return;
            }
        }

        $event['movies'][] = $movie;
        self::save($event);
    }

    /**
     * Remove a movie from an event by tmdb_id.
     */
    public static function removeMovie(string $eventId, int $tmdbId): void
    {
        $event = self::find($eventId);
        if ($event === null) {
            throw new RuntimeException('Event not found: ' . $eventId);
        }

        $event['movies'] = array_values(
            array_filter($event['movies'], fn($m) => $m['tmdb_id'] !== $tmdbId)
        );
        self::save($event);
    }

    /**
     * Returns aggregated vote results for an event.
     * Returns array keyed by tmdb_id with count and movie info.
     */
    public static function getResults(array $event): array
    {
        $results = [];

        foreach ($event['movies'] as $movie) {
            $results[$movie['tmdb_id']] = [
                'movie' => $movie,
                'count' => 0,
            ];
        }

        foreach ($event['votes'] as $vote) {
            $id = $vote['tmdb_id'];
            if (isset($results[$id])) {
                $results[$id]['count']++;
            }
        }

        uasort($results, fn($a, $b) => $b['count'] - $a['count']);

        return array_values($results);
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    private static function readFile(string $path): ?array
    {
        $fp = fopen($path, 'r');
        if ($fp === false) {
            return null;
        }
        $data = null;
        if (flock($fp, LOCK_SH)) {
            $json = stream_get_contents($fp);
            flock($fp, LOCK_UN);
            $data = json_decode($json, true);
        }
        fclose($fp);
        return $data;
    }

    private static function writeFile(string $path, array $data): void
    {
        $fp = fopen($path, 'c');
        if ($fp === false) {
            throw new RuntimeException('Cannot open event file for writing: ' . $path);
        }
        if (flock($fp, LOCK_EX)) {
            ftruncate($fp, 0);
            fwrite($fp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            fflush($fp);
            flock($fp, LOCK_UN);
        }
        fclose($fp);
    }
}
