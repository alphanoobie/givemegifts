<?php
namespace App;

final class Auth
{
    public const LOGIN_URL = '/login.php';     // becomes /login in Build 5

    public static function id(): int
    {
        return (int) ($_SESSION['user_id'] ?? 0);
    }

    public static function check(): bool
    {
        return self::id() > 0;
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            redirect(self::LOGIN_URL);
        }
    }

    public static function login(int $userId): void
    {
        session_regenerate_id(true);           // prevents session fixation
        Csrf::reset();
        $_SESSION['user_id'] = $userId;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
}