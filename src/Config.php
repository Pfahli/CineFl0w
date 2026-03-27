<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

class Config
{
    private static string $path;
    private static array $data = [];
    private static bool $loaded = false;

    private static array $defaults = [
        'frontend_password_hash' => '',
        'admin_password_hash'    => '',
        'tmdb_api_key'           => '',
        'logo_path'              => null,
        'app_name'               => 'CineFl0w',
    ];

    public static function load(): void
    {
        if (self::$loaded) {
            return;
        }

        self::$path = base_path('data/config.json');

        if (!file_exists(self::$path)) {
            self::createDefaults();
        } else {
            $json = file_get_contents(self::$path);
            self::$data = json_decode($json, true) ?? [];
            // Merge in any missing keys
            self::$data = array_merge(self::$defaults, self::$data);
        }

        self::$loaded = true;
    }

    private static function createDefaults(): void
    {
        $dir = dirname(self::$path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        self::$data = self::$defaults;
        self::$data['frontend_password_hash'] = password_hash('cineflow', PASSWORD_BCRYPT, ['cost' => 12]);
        self::$data['admin_password_hash']    = password_hash('admin',    PASSWORD_BCRYPT, ['cost' => 12]);

        self::persist();
    }

    public static function get(string $key): mixed
    {
        self::load();
        return self::$data[$key] ?? null;
    }

    public static function set(string $key, mixed $value): void
    {
        self::load();
        self::$data[$key] = $value;
        self::persist();
    }

    private static function persist(): void
    {
        $fp = fopen(self::$path, 'c');
        if ($fp === false) {
            throw new RuntimeException('Cannot open config.json for writing.');
        }
        if (flock($fp, LOCK_EX)) {
            ftruncate($fp, 0);
            fwrite($fp, json_encode(self::$data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            fflush($fp);
            flock($fp, LOCK_UN);
        }
        fclose($fp);
    }
}
