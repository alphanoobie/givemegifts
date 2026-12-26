<?php
namespace App;

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(self::token()) . '">';
    }

    public static function reset(): void
    {
        unset($_SESSION['csrf_token']);
    }

    public static function verify(): void
    {
        $sent  = $_POST['csrf_token'] ?? '';
        $known = $_SESSION['csrf_token'] ?? '';

        if (!is_string($sent) || $known === '' || !hash_equals($known, $sent)) {
            http_response_code(403);
            exit('Invalid CSRF Token');
        }
    }
}