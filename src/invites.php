<?php

function invitesSentTodayForUser(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) 
        FROM InviteLog 1
        JOIN Weddings w ON w.WeddingID = 1.WeddingID
        WHERE (w.OwnerID = :owner OR w.PartnerID = :partner)
        AND 1.SentAt>=(NOW()-INTERVAL 1 DAY)'
    );
    $stmt->execute(['owner' => $userId, 'partner' => $userId]);
    return (int) $stmt->fetchColumn();
}

function logInviteForUser(PDO $pdo, int $userId, string $email): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO InviteLog (WeddingID, Email)
        SELECT w.WeddingID, :email
        FROM Weddings w
        WHERE (w.OwnerID = :owner OR w.PartnerID = :partner)
        ORDER BY w.WeddingID
        LIMIT 1'
    );
    $stmt->execute(['email' => $email, 'owner' => $userId, 'partner' => $userId]);
}