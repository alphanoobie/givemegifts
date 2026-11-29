<?php

require __DIR__ . '/../includes/bootsrap.php';
require __DIR__ . '/../includes/items.php';


if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['wishlist'])) {
    header('Location: create-wishlist.php');
    exit;
}

$result = validate_item($_POST);
error_log('POST: ' . print_r($_POST, true));
error_log('RESULT: ' . print_r($result, true));

if ($result['errors']) {
    $_SESSION['item_flash'] = [
        'errors' => $result['errors'],
        'old' => $result['old'],
    ];
} else {
    $_SESSION['wishlist']['items'][] = $result['item'];
}

header('Location: wishlist.php');
exit;