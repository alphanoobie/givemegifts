<?php

ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/php-error.log');

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

function stripeLog(string $eventId, string $type, string $outcome)
{
    $dir = __DIR__ . '/../logs';
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    $line = sprintf("%s %s %s %s\n", date('Y-m-d H:i:s'), $eventId, $type, $outcome);
    file_put_contents($dir . 'stripe.log', $line, FILE_APPEND | LOCK_EX);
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

    $stmt = $pdo->prepare('SELECT Status FROM COntributions WHERE ContributionID = :id');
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

