<?php
require_once __DIR__ . '/../includes/bootsrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../src/wishlist_items.php';
require_once __DIR__ . '/../includes/uploads.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
// Build 4: verifyCsrf();
verifyCsrf();

$itemId = filter_var($_POST['item'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($itemId === false) {
    http_response_code(400);
    exit('Bad request.');
}

try {
    $item = getItemForUser($pdo, currentUserId(), $itemId);
    $deleted = deleteItemForUser($pdo, currentUserId(), $itemId);

    if ($deleted && $item !== null) {
        deleteStoredImage($item['ImagePath'] ?? null);
    }
    $_SESSION['flash_message'] = $deleted ? 'Item deleted.' : 'Item not found.';
} catch (PDOException $e) {
    if ((int) ($e->errorInfo[1] ?? 0) === 1451) {
        $_SESSION['flash_message'] =
            'This item has contributions, so it cannot be deleted. Archive it instead.';
    } else {
        error_log($e->getMessage());
        http_response_code(500);
        exit('Something went wrong. Please try again.');
    }
}

header('Location: wishlist.php');
exit;