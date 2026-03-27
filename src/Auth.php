<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/Config.php';

class Auth
{
    /**
     * Ensure user is authenticated for the given role.
     * Redirects to login page if not authenticated.
     */
    public static function requireAuth(string $role): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        if (empty($_SESSION['auth_' . $role])) {
            if ($role === 'admin') {
                redirect('/admin/index.php');
            } else {
                redirect('/index.php');
            }
        }
    }

    /**
     * Attempt to authenticate with given role and password.
     * Returns true on success, false on failure.
     */
    public static function attempt(string $role, string $password): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        Config::load();

        $hashKey = $role === 'admin' ? 'admin_password_hash' : 'frontend_password_hash';
        $hash = Config::get($hashKey);

        if (!$hash || !password_verify($password, $hash)) {
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['auth_' . $role] = true;
        return true;
    }

    /**
     * Check if the user is authenticated for a given role.
     */
    public static function check(string $role): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        return !empty($_SESSION['auth_' . $role]);
    }

    /**
     * Log out the user for the given role.
     */
    public static function logout(string $role): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        unset($_SESSION['auth_' . $role]);

        // If no roles remain, destroy session entirely
        if (!isset($_SESSION['auth_frontend']) && !isset($_SESSION['auth_admin'])) {
            session_destroy();
        }
    }
}
