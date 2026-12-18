<?php

require __DIR__ . '/../includes/bootsrap.php';
require __DIR__ . '/../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$old = [
    $email = trim($_POST['email'] ?? ''),
    $password = $_POST['password']
];

// Validate

$errors = [];

if ($errors) {
    $_SESSION['login_flash'] = ['errors' => $errors, 'old' => $old];
    header('Location: login.php');
    exit;
}

try {
    $stmt = $pdo->prepare(
        "SELECT UserID, Email, PasswordHash FROM Users WHERE Email = :email"

    );
    $stmt->execute(["email" => $old["email"]]);
    $user = $stmt->fetch();
    if (password_verify($old['password'], $user['Password'])) {
        $_SESSION['user_id'] = $user['UserID'];
        header('Location: create-wishlist.php');
        exit;
    } else {
        http_response_code(500);
        exit('Something went wrong. Please try again.');
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Something went wrong. Please try again.');
}


