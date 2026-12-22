<?php

require_once __DIR__ . '/../includes/bootsrap.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/contributions.php';
require_once __DIR__ . '/../src/guest_view.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}
;

verifyCsrf();

$token = $_POST['t'] ?? '';
$itemId = filter_var($_POST['item'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if (!is_string($token) || !preg_match('/^[0-9a-f]{32}$/D', $token) || $itemId === false) {
    http_response_code(404);
    exit('Not found.');
}
;


try {
    $wedding = getWeddingByToken($pdo, $token);
    $item = $wedding === null ? null : getGuestItem($pdo, (int) $wedding['WeddingID'], $itemId);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Something went wrong. Please try again.');
}

if ($wedding===null || $item === null){
    http_response_code(404);
    exit('Not Found');
}

$result = validate_contribution($_POST);
$backUrl = 'guest.php?t='.urlencode($token).'#item-'.$itemId;

if($result['errors']){
    $_SESSION['contribute_flash'] = [
        'item' => $itemId,
        'errors' => $result['errors'],
        'old' => $result['old'],
    ];
    header('Location:'.$backUrl);
    exit;
}

$_SESSION['guest_notice'] = 'Looks good. Payment gets wired up in Build 2.';
header('Location: ' . $backUrl);
exit;