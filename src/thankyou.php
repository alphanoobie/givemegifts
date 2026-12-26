<?php

require_once __DIR__ . '/../includes/helpers.php';

function claimThankYou(PDO $pdo, int $contributionId): bool
{
    return (new \App\Contribution($pdo))->claimThankYou($contributionId);

}

function releaseThankYou(PDO $pdo, int $contributionId): void
{
    (new \App\Contribution($pdo))->releaseThankYou($contributionId);

}

function getThankYouDetails(PDO $pdo, int $contributionId): ?array
{
    return (new \App\Contribution($pdo))->getThankYouDetails($contributionId);
}

function sendThankYouEmail(array $d): void
{
    (new \App\Mailer())->thankYou($d);
}

// Never throws and never includes an email address in what it returns
function thankYouOutcome(PDO $pdo, int $contributionId): string
{
    $claimed = false;

    try {
        $claimed = claimThankYou($pdo, $contributionId);
        if (!$claimed) {
            return 'skipped: not paid, or already sent';
        }

        $details = getThankYouDetails($pdo, $contributionId);
        if ($details === null) {
            throw new RuntimeException('contribution details not found');
        }

        sendThankYouEmail($details);
        return 'sent';
    } catch (Throwable $e) {                           // Throwable also catches errors, not just exceptions
        error_log("Thank-you for contribution {$contributionId} failed: " . $e->getMessage());

        if ($claimed) {
            try {
                releaseThankYou($pdo, $contributionId);
            } catch (Throwable $e2) {
                error_log('Could not release thank-you claim: ' . $e2->getMessage());
            }
        }
        return 'failed: ' . get_class($e);
    }
}