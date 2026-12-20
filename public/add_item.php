<?php
require_once __DIR__ . '/../includes/bootsrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/items.php';
require_once __DIR__ . '/../src/wishlist_items.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
// Build 4: verifyCsrf();
verifyCsrf();

$result = validate_item($_POST);

if ($result['errors']) {
    $_SESSION['item_flash'] = ['errors' => $result['errors'], 'old' => $result['old']];
    header('Location: wishlist.php');
    exit;
}

try {
    $added = addItemForUser(
        $pdo,
        currentUserId(),
        $result['item']['name'],
        $result['item']['description'] === '' ? null : $result['item']['description'],
        $result['item']['goal_cents']
    );
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Something went wrong. Please try again.');
}

if (!$added) {                       // the user has no wedding yet
    header('Location: create-wishlist.php');
    exit;
}

$_SESSION['flash_message'] = 'Item added.';
header('Location: wishlist.php');
exit;