<?php
require_once __DIR__ . '/../includes/bootsrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/items.php';       // validate_item()
require_once __DIR__ . '/../src/weddings.php';
requireLogin();
$userId = currentUserId();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: create-wishlist.php');
    exit;
}
// Build 4: verifyCsrf();

// Hiding the form is not enough: someone can POST here directly
if (getWeddingForUser($pdo, $userId) !== null) {
    $_SESSION['flash_message'] = 'You already have a wishlist.';
    header('Location: wishlist.php');
    exit;
}

// 1. Collect and validate
$old = [
    'couple_names' => trim($_POST['couple_names'] ?? ''),
    'wedding_date' => trim($_POST['wedding_date'] ?? ''),
];
$errors = [];

if ($old['couple_names'] === '' || mb_strlen($old['couple_names']) > 150) {
    $errors[] = 'Couple names are required (max 150 characters).';
}

$date = DateTime::createFromFormat('Y-m-d', $old['wedding_date']);
if (!$date || $date->format('Y-m-d') !== $old['wedding_date']) {
    $errors[] = 'Enter a valid wedding date.';
} elseif ($date < new DateTime('today')) {
    $errors[] = 'Wedding date cannot be in the past.';
}

// The item fields reuse the same rules as add and edit
$itemResult = validate_item($_POST);
$errors = array_merge($errors, $itemResult['errors']);
$old = array_merge($old, $itemResult['old']);

if ($errors) {
    $_SESSION['flash'] = ['errors' => $errors, 'old' => $old];
    header('Location: create-wishlist.php');
    exit;
}

// 2. Save both rows together, owned by the logged-in user
try {
    $weddingId = createWeddingWithFirstItem(
        $pdo,
        $userId,
        $old['couple_names'],
        $old['wedding_date'],
        $itemResult['item']
    );
} catch (PDOException $e) {
    // 1062 = duplicate key: UNIQUE (OwnerID) fired because they already have a wedding
    if ((int) ($e->errorInfo[1] ?? 0) === 1062 && getWeddingForUser($pdo, $userId) !== null) {
        $_SESSION['flash_message'] = 'You already have a wishlist.';
        header('Location: wishlist.php');
        exit;
    }
    error_log($e->getMessage());
    print_r($e->getMessage());
    http_response_code(500);
    exit('Something went wrong. Please try again.');
}

$_SESSION['flash_message'] = 'Your wishlist has been created.';
header('Location: wishlist.php?wedding=' . $weddingId);   // drop ?wedding= once wishlist.php finds it from the session
exit;