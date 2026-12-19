<?php
require __DIR__ . '/../includes/bootsrap.php';
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/items.php';
require_once __DIR__ . '/../includes/auth.php';
requireLogin();

// Only a form submission is allowed
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

// The wedding comes from a hidden input in the add form
$weddingId = filter_var(
    $_POST['wedding'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($weddingId === false) {
    http_response_code(400);
    exit('Bad request.');
}

$result = validate_item($_POST);

// Validation failed: keep the errors and what was typed, go back to the list
if ($result['errors']) {
    $_SESSION['item_flash'] = [
        'errors' => $result['errors'],
        'old'    => $result['old'],
    ];
    header('Location: wishlist.php?wedding=' . $weddingId);
    exit;
}

try {
    // SORT_ORDER = current highest for this wedding + 1, calculated in the same statement
    $stmt = $pdo->prepare(
        'INSERT INTO WishlistItems (WeddingID, Title, Description, GoalCents, SORT_ORDER)
         SELECT :wedding, :title, :description, :goal, COALESCE(MAX(SORT_ORDER), 0) + 1
         FROM WishlistItems
         WHERE WeddingID = :wedding_sort'
    );
    $stmt->execute([
        'wedding'      => $weddingId,
        'title'        => $result['item']['name'],
        'description'  => $result['item']['description'] === '' ? null : $result['item']['description'],
        'goal'         => $result['item']['goal_cents'],
        'wedding_sort' => $weddingId,
    ]);

    $_SESSION['flash_message'] = 'Item added.';
} catch (PDOException $e) {
    if ((int) ($e->errorInfo[1] ?? 0) === 1452) {
        // foreign key failed: no such wedding
        http_response_code(404);
        exit('Wedding not found.');
    }
    error_log($e->getMessage());
    http_response_code(500);
    exit('Something went wrong. Please try again.');
}

header('Location: wishlist.php?wedding=' . $weddingId);
exit;