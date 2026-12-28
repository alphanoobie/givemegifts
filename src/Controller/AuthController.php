<?php
namespace App\Controller;

use App\Auth;
use App\Db;
use App\User;
use PDOException;

final class AuthController
{
    // Any valid bcrypt hash. Verifying against it when the email is unknown keeps the
    // response time similar, so timing does not reveal which emails have accounts.
    private const DUMMY_HASH = '$2y$10$dqzZFbvEdkVtmfJUcS28JuM8Le/R8oR/RbCo5hn8vkH.wZ68aRbl6';

    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect('/create-wishlist.php');
        }

        $flash = $_SESSION['login_flash'] ?? [];
        unset($_SESSION['login_flash']);

        render('login', [
            'pageTitle'  => 'Log in',
            'layoutMode' => 'fx',
            'errors'     => $flash['errors'] ?? [],
            'old'        => $flash['old'] ?? [],
        ]);
    }

    public function login(): void
    {
        $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? ''); // not trimmed

        if ($email === '' || $password === '' || strlen($password) > 72) {
            $this->failLogin($email);
        }

        try {
            $users = new User(Db::pdo());
            $user  = $users->findByEmail($email);

            $valid = password_verify($password, $user['PasswordHash'] ?? self::DUMMY_HASH)
                && $user !== null;

            if (!$valid) {
                $this->failLogin($email);
            }

            if (password_needs_rehash($user['PasswordHash'], PASSWORD_DEFAULT)) {
                $users->updatePasswordHash((int) $user['UserID'], password_hash($password, PASSWORD_DEFAULT));
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            abort(500);
        }

        Auth::login((int) $user['UserID']);
        redirect('/create-wishlist.php');
    }

    public function showSignup(): void
    {
        if (Auth::check()) {
            redirect('/create-wishlist.php');
        }

        $flash = $_SESSION['signup_flash'] ?? [];
        unset($_SESSION['signup_flash']);

        render('signup', [
            'pageTitle'  => 'Sign up',
            'layoutMode' => 'fx',
            'errors'     => $flash['errors'] ?? [],
            'old'        => $flash['old'] ?? [],
        ]);
    }

    public function signup(): void
    {
        $old = [
            'firstName' => trim((string) ($_POST['firstName'] ?? '')),
            'lastName'  => trim((string) ($_POST['lastName'] ?? '')),
            'email'     => strtolower(trim((string) ($_POST['email'] ?? ''))),
        ];
        $password = (string) ($_POST['password'] ?? ''); // never trimmed, never sent back

        $errors = [];

        if ($old['firstName'] === '' || mb_strlen($old['firstName']) > 100) {
            $errors[] = 'First name is required (max 100 characters).';
        }
        if ($old['lastName'] === '' || mb_strlen($old['lastName']) > 100) {
            $errors[] = 'Last name is required (max 100 characters).';
        }
        if (filter_var($old['email'], FILTER_VALIDATE_EMAIL) === false || mb_strlen($old['email']) > 255) {
            $errors[] = 'Enter a valid email address.';
        }
        if (mb_strlen($password) < 10) {
            $errors[] = 'Password must be at least 10 characters.';
        }
        if (strlen($password) > 72) {
            $errors[] = 'Password is too long (max 72 bytes).';
        }

        if ($errors) {
            $_SESSION['signup_flash'] = ['errors' => $errors, 'old' => $old];
            redirect('/signup.php');
        }

        try {
            $users  = new User(Db::pdo());
            $userId = $users->create(
                $old['firstName'],
                $old['lastName'],
                $old['email'],
                password_hash($password, PASSWORD_DEFAULT)
            );
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                $_SESSION['signup_flash'] = [
                    'errors' => ['That email is already registered.'],
                    'old'    => $old,
                ];
                redirect('/signup.php');
            }
            error_log($e->getMessage());
            abort(500);
        }

        Auth::login($userId);
        redirect('/create-wishlist.php');
    }

    public function logout(): void
    {
        Auth::logout();
        redirect('/login.php');
    }

    private function failLogin(string $email): never
    {
        $_SESSION['login_flash'] = [
            'errors' => ['Email or password is wrong.'],
            'old'    => ['email' => $email],
        ];
        redirect('/login.php');
    }
}
