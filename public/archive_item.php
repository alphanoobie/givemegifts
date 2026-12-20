<?php
require_once __DIR__ . '/../includes/bootsrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../src/wishlist_items.php';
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
    $archived = archiveItemForUser($pdo, currentUserId(), $itemId);
    $_SESSION['flash_message'] = $archived
        ? 'Item archived.'
        : 'Item not found or already archived.';
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Something went wrong. Please try again.');
}

header('Location: wishlist.php');
exit;