<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/Config.php';

class TmdbClient
{
    private const BASE_URL   = 'https://api.themoviedb.org/3';
    private const IMAGE_BASE = 'https://image.tmdb.org/t/p/';
    private const POSTER_SIZE   = 'w342';
    private const BACKDROP_SIZE = 'w780';

    private string $apiKey;

    public function __construct()
    {
        Config::load();
        $this->apiKey = (string) Config::get('tmdb_api_key');
        if ($this->apiKey === '') {
            throw new RuntimeException('TMDB API key is not configured.');
        }
    }

    /**
     * Search movies by query string. Returns simplified array of results.
     */
    public function searchMovies(string $query): array
    {
        $genreMap = $this->getGenreMap();

        $url = self::BASE_URL . '/search/movie?' . http_build_query([
            'api_key'       => $this->apiKey,
            'query'         => $query,
            'language'      => 'de-DE',
            'include_adult' => 'false',
            'page'          => 1,
        ]);

        $response = $this->httpGet($url);
        $data = json_decode($response, true);

        if (!isset($data['results'])) {
            return [];
        }

        $results = [];
        foreach (array_slice($data['results'], 0, 10) as $movie) {
            $results[] = [
                'tmdb_id'     => $movie['id'],
                'title'       => $movie['title'] ?? $movie['original_title'] ?? '',
                'year'        => isset($movie['release_date']) ? (int) substr($movie['release_date'], 0, 4) : null,
                'genres'      => array_values(array_filter(
                    array_map(fn($id) => $genreMap[$id] ?? null, $movie['genre_ids'] ?? [])
                )),
                'description' => $movie['overview'] ?? '',
                'poster_url'  => $movie['poster_path']
                    ? self::IMAGE_BASE . self::POSTER_SIZE . $movie['poster_path']
                    : null,
            ];
        }

        return $results;
    }

    /**
     * Download the poster image for a given TMDB movie.
     * Returns the local relative path (uploads/posters/...) or null.
     */
    public function downloadPoster(int $tmdbId, string $posterPath): ?string
    {
        return $this->downloadImage(
            self::IMAGE_BASE . self::POSTER_SIZE . $posterPath,
            $tmdbId . '_poster.jpg'
        );
    }

    /**
     * Download the backdrop image for a given TMDB movie.
     * Returns the local relative path or null.
     */
    public function downloadBackdrop(int $tmdbId, string $backdropPath): ?string
    {
        return $this->downloadImage(
            self::IMAGE_BASE . self::BACKDROP_SIZE . $backdropPath,
            $tmdbId . '_backdrop.jpg'
        );
    }

    /**
     * Fetch full movie details from TMDB including genres.
     */
    public function getMovieDetails(int $tmdbId): ?array
    {
        $url = self::BASE_URL . '/movie/' . $tmdbId . '?' . http_build_query([
            'api_key'  => $this->apiKey,
            'language' => 'de-DE',
        ]);

        $response = $this->httpGet($url);
        $movie = json_decode($response, true);

        if (!isset($movie['id'])) {
            return null;
        }

        return $movie;
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Returns genre id => name map, cached in session.
     */
    private function getGenreMap(): array
    {
        if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['tmdb_genre_map'])) {
            return $_SESSION['tmdb_genre_map'];
        }

        $url = self::BASE_URL . '/genre/movie/list?' . http_build_query([
            'api_key'  => $this->apiKey,
            'language' => 'de-DE',
        ]);

        try {
            $response = $this->httpGet($url);
            $data = json_decode($response, true);
            $map = [];
            foreach ($data['genres'] ?? [] as $genre) {
                $map[$genre['id']] = $genre['name'];
            }
        } catch (RuntimeException) {
            $map = [];
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['tmdb_genre_map'] = $map;
        }

        return $map;
    }

    /**
     * Download an image from TMDB (only from image.tmdb.org).
     */
    private function downloadImage(string $url, string $filename): ?string
    {
        // Security: only allow downloads from image.tmdb.org
        $parsed = parse_url($url);
        if (!isset($parsed['host']) || $parsed['host'] !== 'image.tmdb.org') {
            throw new RuntimeException('Only image.tmdb.org downloads are allowed.');
        }

        $dir = base_path('public/uploads/posters');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $localPath = $dir . '/' . $filename;
        $relativePath = 'uploads/posters/' . $filename;

        // Skip download if already exists
        if (file_exists($localPath)) {
            return $relativePath;
        }

        $data = $this->httpGet($url);
        if ($data === '') {
            return null;
        }

        file_put_contents($localPath, $data);
        return $relativePath;
    }

    /**
     * Perform an HTTP GET request using cURL.
     */
    private function httpGet(string $url): string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_USERAGENT      => 'CineFl0w/1.0',
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($response === false || $error !== '') {
            throw new RuntimeException('HTTP request failed: ' . $error);
        }

        if ($httpCode >= 400) {
            throw new RuntimeException('HTTP error ' . $httpCode . ' for URL: ' . $url);
        }

        return (string) $response;
    }
}
