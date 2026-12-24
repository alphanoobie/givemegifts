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

// An oversized request arrives with $_POST emptied, so the CSRF check below would fail.
// Say what really happened instead.
if (postTooLarge()) {
    $_SESSION['item_flash'] = [
        'errors' => ['That upload is too large. Images can be up to 3 MB.'],
        'old' => [],
    ];
    header('Location: wishlist.php');
    exit;
}
// Build 4: verifyCsrf();
verifyCsrf();

$result = validate_item($_POST);
$image = validateImageUpload($_FILES['image'] ?? null);

$errors = $result['errors'];
if ($image['error'] !== null) {
    $errors[] = $image['error'];
}

if ($errors) {
    $_SESSION['item_flash'] = ['errors' => $errors, 'old' => $result['old']];
    header('Location: wishlist.php');
    exit;
}

$stored = null;
if ($image['upload'] !== null) {
    $stored = saveUploadedImage($image['upload']);
    if ($stored === null) {
        $_SESSION['item_flash'] = [
            'errors' => ['The image could not be processed. Try a different file.'],
            'old' => $result['old']
        ];
        header('Location:wishlist.php');
        exit;
    }
}

try {
    $added = addItemForUser(
        $pdo,
        currentUserId(),
        $result['item']['name'],
        $result['item']['description'] === '' ? null : $result['item']['description'],
        $result['item']['goal_cents'],
        $stored
    );
} catch (PDOException $e) {
    deleteStoredImage($stored);
    error_log($e->getMessage());
    http_response_code(500);
    exit('Something went wrong. Please try again.');
}

if (!$added) {    
    deleteStoredImage($stored);                   // the user has no wedding yet
    header('Location: create-wishlist.php');
    exit;
}

$_SESSION['flash_message'] = 'Item added.';
header('Location: wishlist.php');
exit;