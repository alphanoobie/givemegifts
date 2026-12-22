<?php

require_once __DIR__ . '/../includes/bootsrap.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/contributions.php';
require_once __DIR__ . '/../src/guest_view.php';
require_once __DIR__ . '/../src/stripe.php';
require_once __DIR__ . '/../src/contribution_store.php';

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

if ($wedding === null || $item === null) {
    http_response_code(404);
    exit('Not Found');
}

$result = validate_contribution($_POST);
$backUrl = 'guest.php?t=' . urlencode($token) . '#item-' . $itemId;

if ($result['errors']) {
    $_SESSION['contribute_flash'] = [
        'item' => $itemId,
        'errors' => $result['errors'],
        'old' => $result['old'],
    ];
    header('Location:' . $backUrl);
    exit;
}

try {
    $stripe = stripeClient();
} catch (RuntimeException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Payments are not availaibe right now.');
}
;

try {
    $contributionId = createPendingContribution($pdo, $itemId, $result['clean']);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Something went wrong. Please try again.');
};

$session = null;
$checkoutUrl = null;

try {
    $session = $stripe->checkout->sessions->create([
        'mode'           => 'payment',
        'line_items'     => [[
            'quantity'   => 1,
            'price_data' => [
                'currency'     => 'aud',
                'unit_amount'  => $result['clean']['amount_cents'],
                'product_data' => [
                    'name'        => $item['Title'],
                    'description' => 'Wedding gift for ' . $wedding['Title'],
                ],
            ],
        ]],
        'customer_email' => $result['clean']['email'],
        'metadata'       => ['contribution_id' => (string) $contributionId],
        'success_url'    => BASE_URL . '/contribution_success.php?t=' . urlencode($token),
        'cancel_url'     => BASE_URL . '/guest.php?t=' . urlencode($token) . '&cancelled=1',
    ], [
        'idempotency_key' => 'contribution-' . $contributionId,
    ]);

    if (!is_string($session->url) || $session->url === '') {
        throw new RuntimeException('Stripe returned no checkout URL.');
    }

    // 4. Link our row to the session
    setContributionSession($pdo, $contributionId, $session->id);
    $checkoutUrl = $session->url;
} catch (\Stripe\Exception\ApiErrorException | PDOException | RuntimeException $e) {
    error_log("Checkout failed for contribution $contributionId: " . $e->getMessage());

    try {
        markContributionFailed($pdo, $contributionId);
    } catch (PDOException $e2) {
        error_log('Could not mark contribution failed: ' . $e2->getMessage());
    }

    // If a live session was created before the failure, expire it so it can never be paid
    if ($session instanceof \Stripe\Checkout\Session) {
        try {
            $stripe->checkout->sessions->expire($session->id);
        } catch (\Stripe\Exception\ApiErrorException $e3) {
            error_log('Could not expire session: ' . $e3->getMessage());
        }
    }

    $_SESSION['contribute_flash'] = [
        'item'   => $itemId,
        'errors' => ['We could not start the payment. Please try again in a moment.'],
        'old'    => $result['old'],
    ];
    header('Location: ' . $backUrl);
    exit;
}

// 5. Off to Stripe (303 makes the browser follow with a GET)
header('Location: ' . $checkoutUrl, true, 303);
exit;