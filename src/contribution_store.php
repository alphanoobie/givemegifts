<?php
function createPendingContribution(PDO $pdo, int $itemId, array $clean)
{
    $stmt = $pdo->prepare("
        INSERT INTO Contributions
            (ItemID, GuestName, GuestEmail, AmountCents, Message, Status)
        VALUES 
            (:item , :name, :email, :amount, :message, 'pending')    
    ");
    $stmt->execute(
        [
            'item' => $itemId,
            'name' => $clean['name'],
            'email' => $clean['email'],
            'amount' => $clean['amount_cents'],
            'message' => $clean['message']
        ]
    );
    return (int) $pdo->lastInsertId();
}
;

function setContributionSession(PDO $pdo, int $contributionId, string $sessionId)
{
    $stmt = $pdo->prepare("
        UPDATE Contributions SET StripeSessionID = :session
        WHERE ContributionID = :id AND STATUS = 'pending' AND StripeSessionID IS NULL
    ");
    $stmt->execute(['session' => $sessionId, 'id' => $contributionId]);
}
;

function markContributionFailed(PDO $pdo, int $contributionId): void
{
    $stmt = $pdo->prepare(
        'UPDATE Contributions SET Status = :failed
         WHERE ContributionID = :id AND Status = :pending'
    );
    $stmt->execute([
        'failed'  => 'failed',
        'pending' => 'pending',
        'id'      => $contributionId,
    ]);
}

