<?php
function createPendingContribution(PDO $pdo, int $itemId, array $clean)
{
    return (new \App\Contribution($pdo))->createPending($itemId, $clean);
}
;

function setContributionSession(PDO $pdo, int $contributionId, string $sessionId)
{
    return (new \App\Contribution($pdo))->setSession($contributionId, $sessionId);
}
;

function markContributionFailed(PDO $pdo, int $contributionId): void
{
    (new \App\Contribution($pdo))->markFailed($contributionId);
}

