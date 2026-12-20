<?php
require __DIR__ . '/../includes/bootsrap.php';
require __DIR__ . '/../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: signup.php');
    exit;
}
// Build 4 will add verifyCsrf() here
verifyCsrf();

// 1. Collect
$old = [
    'firstName' => trim($_POST['firstName'] ?? ''),
    'lastName'  => trim($_POST['lastName'] ?? ''),
    'email'     => strtolower(trim($_POST['email'] ?? '')),
];
$password = $_POST['password'] ?? '';     // never trimmed, never sent back to the page

// 2. Validate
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
if (strlen($password) > 72) {            // strlen counts bytes, which is what bcrypt limits
    $errors[] = 'Password is too long (max 72 bytes).';
}

if ($errors) {
    $_SESSION['signup_flash'] = ['errors' => $errors, 'old' => $old];
    header('Location: signup.php');
    exit;
}

// 3. Insert, and let the UNIQUE constraint catch duplicate emails
try {
    $stmt = $pdo->prepare(
        'INSERT INTO Users (FirstName, LastName, Email, PasswordHash)
         VALUES (:first, :last, :email, :hash)'
    );
    $stmt->execute([
        'first' => $old['firstName'],
        'last'  => $old['lastName'],
        'email' => $old['email'],
        'hash'  => password_hash($password, PASSWORD_DEFAULT),
    ]);
    $userId = (int) $pdo->lastInsertId();
} catch (PDOException $e) {
    if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
        $_SESSION['signup_flash'] = [
            'errors' => ['That email is already registered.'],
            'old'    => $old,
        ];
        header('Location: signup.php');
        exit;
    }
    error_log($e->getMessage());
    http_response_code(500);
    exit('Something went wrong. Please try again.');
}

// 4. Log them in
session_regenerate_id(true);
unset($_SESSION['csrf_token']);
$_SESSION['user_id'] = $userId;

header('Location: create-wishlist.php');
exit;