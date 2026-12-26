<?php
namespace App;

final class Config
{
    private static ?array $config = null;
    private static ?array $env    = null;

    public static function env(string $key, ?string $default = null): ?string
    {
        if (self::$env === null) {
            $file = dirname(__DIR__) . '/.env';
            self::$env = is_file($file) ? (parse_ini_file($file, false, INI_SCANNER_RAW) ?: []) : [];
        }
        $value = self::$env[$key] ?? getenv($key);
        return ($value === false || $value === null) ? $default : (string) $value;
    }

    public static function get(string $path, mixed $default = null): mixed
    {
        self::$config ??= require dirname(__DIR__) . '/config/config.php';

        $value = self::$config;
        foreach (explode('.', $path) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }
}