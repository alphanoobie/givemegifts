<?php

use Stripe\Exception\SignatureVerificationException;

ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/php-error.log');

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../src/thankyou.php';

function stripeLog(string $eventId, string $type, string $outcome)
{
    $dir = __DIR__ . '/../logs';
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    $line = sprintf("%s %s %s %s\n", date('Y-m-d H:i:s'), $eventId, $type, $outcome);
    file_put_contents($dir . '/stripe.log', $line, FILE_APPEND | LOCK_EX);
}

function respond(int $code, string $body = ''): void
{
    http_response_code($code);
    header('Content-Type: text/plain');
    echo $body;
    exit;
}

function handleCompleted(PDO $pdo, \Stripe\StripeObject $session, int $contributionId, string $sessionId): string
{
    if (($session->payment_status ?? '') !== 'paid') {
        return 'ignored: payment status is' . ($session->payment_status);

    }

    $stmt = $pdo->prepare(
        "
            SELECT AmountCents, StripeSessionID FROM Contributions
            WHERE ContributionID = :id
        "
    );
    $stmt->execute(['id' => $contributionId]);
    $row = $stmt->fetch();

    if ($row === false) {
        return 'Ignored: no such contribution';
    }

    if ($row['StripeSessionID'] !== $sessionId) {
        return 'Rejected: session id does not match the row';
    }

    if ((int) $session->amount_total !== (int) $row['AmountCents'] || strtolower((string) $session->currency) !== 'aud') {
        return 'Rejected: Amount or currency mismatch';
    }

    $stmt = $pdo->prepare(
        "
            UPDATE Contributions SET Status = 'paid'
            WHERE ContributionID = :id AND StripeSessionID = :session AND Status = 'pending'
        "
    );
    $stmt->execute(['id' => $contributionId, 'session' => $sessionId]);

    if ($stmt->rowCount() === 1) {
        return 'updatedd:paid';
    }

    $stmt = $pdo->prepare('SELECT Status FROM Contributions WHERE ContributionID = :id');
    $stmt->execute(['id' => $contributionId]);
    $status = $stmt->fetchColumn();

    return $status === 'paid' ? 'already processed' : 'ANOMALY: paid on stripe but the status is' . $status;

}

function handleExpired(PDO $pdo, int $contributionId, string $sessionId): string
{
    $stmt = $pdo->prepare("
    UPDATE Contributions SET Status = 'failed' 
    WHERE ContributionID = :id AND StripeSessionID = :session AND Status = 'pending' 
    ");
    $stmt->execute(['id' => $contributionId, 'session' => $sessionId]);

    return $stmt->rowCount() === 1 ? 'updated:dailed' : 'already processed or not pending ';
}

// --------------------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405);
}

$secret = env('STRIPE_WEBHOOK_SECRET');

if ($secret === null || $secret === '') {
    error_log('STRIPE_WEBHOOK_SECRET is not set');
    stripeLog('-', '-', 'error: webhook secret missing');
    respond(500);
}

$payload = (string) file_get_contents('php://input');
$sig = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

try {
    $event = \Stripe\Webhook::constructEvent($payload, $sig, $secret);
} catch (\UnexpectedValueException | \Stripe\Exception\SignatureVerificationException $e) {
    stripeLog('-', '-', 'rejected: ' . ($e instanceof \UnexpectedValueException ? 'bad payload' : 'bad signature'));
    respond(400);
}

$type = (string) $event->type;

if (!in_array($type, ['checkout.session.completed', 'checkout.session.expired'], true)) {
    stripeLog($event->id, $type, 'ignored: event type not handled');
    respond(200);
}

$session = $event->data->object;
$sessionId = (string) ($session->id ?? '');
$meta = isset($session->metadata) ? $session->metadata->toArray() : [];
$contributionId = filter_var(
    $meta['contribution_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($contributionId === false || $sessionId === '') {
    stripeLog($event->id, $type, 'ignored: no contribution_id in metadata');
    respond(200);
}


try {
    $outcome = $type === 'checkout.session.completed'
        ? handleCompleted($pdo, $session, $contributionId, $sessionId)
        : handleExpired($pdo, $contributionId, $sessionId);
} catch (PDOException $e) {
    error_log('Webhook database error: ' . $e->getMessage());
    stripeLog($event->id, $type, 'error: database failure, Stripe will retry');
    respond(500);                                    // a 5xx makes Stripe try again later
}

stripeLog($event->id, $type, $outcome);

if ($type === 'checkout.session.completed') {
    // The status update above has already committed (autocommit), so this runs after it
    stripeLog($event->id, $type, 'thank-you: ' . thankYouOutcome($pdo, $contributionId));
}

respond(200, 'ok');