<?php
require __DIR__ . '/../includes/bootsrap.php';
require __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$intOptions = ['options' => ['min_range' => 1]];
$weddingId = filter_var($_POST['wedding'] ?? null, FILTER_VALIDATE_INT, $intOptions);
$itemId = filter_var($_POST['item'] ?? null, FILTER_VALIDATE_INT, $intOptions);

if ($weddingId === false || $itemId === false) {
    http_response_code(400);
    exit('Bad request.');
}

try {
    $stmt = $pdo->prepare(
        'UPDATE WishlistItems
         SET ArchivedAt = NOW()
         WHERE ItemID = :item AND WeddingID = :wedding AND ArchivedAt IS NULL'
    );
    $stmt->execute(['item' => $itemId, 'wedding' => $weddingId]);

    $_SESSION['flash_message'] = $stmt->rowCount() === 1
        ? 'Item archived.'
        : 'Item not found or already archived.';
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Something went wrong. Please try again.');
}

header('Location: wishlist.php?wedding=' . $weddingId);
exit;