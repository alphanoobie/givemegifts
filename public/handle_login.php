<?php
require __DIR__ . '/../includes/bootsrap.php';
require __DIR__ . '/../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}
// Build 4 will add verifyCsrf() here
verifyCsrf();

// Any valid bcrypt hash. Verifying against it when the email is unknown keeps the
// response time similar, so timing does not reveal which emails have accounts.
const DUMMY_HASH = '$2y$10$dqzZFbvEdkVtmfJUcS28JuM8Le/R8oR/RbCo5hn8vkH.wZ68aRbl6';

function failLogin(string $email): void
{
    $_SESSION['login_flash'] = [
        'errors' => ['Email or password is wrong.'],   // identical for every failure
        'old' => ['email' => $email],               // never the password
    ];
    header('Location: login.php');
    exit;
}

$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';                  // not trimmed

if ($email === '' || $password === '' || strlen($password) > 72) {
    failLogin($email);
}

try {
    $stmt = $pdo->prepare(
        'SELECT UserID, PasswordHash FROM Users WHERE Email = :email'
    );
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();                            // false when there is no such email

    $valid = password_verify($password, $user['PasswordHash'] ?? DUMMY_HASH)
        && $user !== false;

    if (!$valid) {
        failLogin($email);
    }

    // Upgrade the stored hash if PHP's default has been strengthened
    if (password_needs_rehash($user['PasswordHash'], PASSWORD_DEFAULT)) {
        $upd = $pdo->prepare('UPDATE Users SET PasswordHash = :hash WHERE UserID = :id');
        $upd->execute([
            'hash' => password_hash($password, PASSWORD_DEFAULT),
            'id' => $user['UserID'],
        ]);
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Something went wrong. Please try again.');
}

session_regenerate_id(true);
unset($_SESSION['csrf_token']);                // prevents session fixation
$_SESSION['user_id'] = (int) $user['UserID'];

header('Location: create-wishlist.php');
exit;