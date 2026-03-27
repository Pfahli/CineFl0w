<?php
declare(strict_types=1);

/**
 * Returns the absolute path to a file relative to the project root.
 */
function base_path(string $path = ''): string
{
    $root = dirname(__DIR__);
    return $path === '' ? $root : $root . DIRECTORY_SEPARATOR . ltrim($path, '/\\');
}

/**
 * Sends a JSON response and exits.
 */
function json_response(mixed $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Redirects to a URL and exits.
 */
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/**
 * Generates or retrieves the CSRF token for the current session.
 */
function csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validates the CSRF token from POST or a custom header.
 * Calls json_response with 403 or redirects on failure.
 */
function csrf_check(bool $isApi = false): void
{
    $token = $_POST['csrf_token']
        ?? $_SERVER['HTTP_X_CSRF_TOKEN']
        ?? '';

    if (!hash_equals(csrf_token(), $token)) {
        if ($isApi) {
            json_response(['error' => 'Invalid CSRF token'], 403);
        } else {
            http_response_code(403);
            exit('Forbidden: invalid CSRF token.');
        }
    }
}

/**
 * Returns a hidden CSRF input field HTML string.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token()) . '">';
}

/**
 * Escapes a string for safe HTML output.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Formats a datetime string for display.
 */
function format_datetime(string $datetime): string
{
    $dt = new DateTimeImmutable($datetime);
    return $dt->format('d.m.Y, H:i') . ' Uhr';
}
