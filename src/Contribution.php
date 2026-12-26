<?php

namespace App;

use PDO;
use Throwable;

final class Contribution
{
    public function __construct(private PDO $pdo)
    {
    }

    public function paidByItemForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT c.ItemID, c.GuestName, c.Message, c.CreatedAt
         FROM Contributions c
         JOIN WishlistItems i ON i.ItemID = c.ItemID
         JOIN Weddings w ON w.WeddingID = i.WeddingID
         WHERE (w.OwnerID = :owner OR w.PartnerID = :partner)
           AND i.ArchivedAt IS NULL
           AND c.Status = 'paid'
         ORDER BY c.CreatedAt DESC, c.ContributionID DESC"
        );
        $stmt->execute(['owner' => $userId, 'partner' => $userId]);

        $byItem = [];
        foreach ($stmt->fetchAll() as $row) {
            $byItem[(int) $row['ItemID']][] = $row;
        }
        return $byItem;
    }

    public function firstNamesByItem(int $weddingId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT c.ItemID, SUBSTRING_INDEX(TRIM(c.GuestName), ' ', 1) AS FirstName
         FROM Contributions c
         JOIN WishlistItems i ON i.ItemID = c.ItemID
         WHERE i.WeddingID = :wedding
           AND i.ArchivedAt IS NULL
           AND c.Status = 'paid'
         ORDER BY c.CreatedAt DESC, c.ContributionID DESC"
        );
        $stmt->execute(['wedding' => $weddingId]);

        $byItem = [];
        foreach ($stmt->fetchAll() as $row) {
            $byItem[(int) $row['ItemID']][] = $row;
        }
        return $byItem;
    }

    public function createPending(int $itemId, array $clean)
    {
        $stmt = $this->pdo->prepare("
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
        return (int) $this->pdo->lastInsertId();
    }


    public function setSession(int $contributionId, string $sessionId)
    {
        $stmt = $this->pdo->prepare("
        UPDATE Contributions SET StripeSessionID = :session
        WHERE ContributionID = :id AND STATUS = 'pending' AND StripeSessionID IS NULL
    ");
        $stmt->execute(['session' => $sessionId, 'id' => $contributionId]);
    }


    public function markFailed(int $contributionId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE Contributions SET Status = :failed
         WHERE ContributionID = :id AND Status = :pending'
        );
        $stmt->execute([
            'failed' => 'failed',
            'pending' => 'pending',
            'id' => $contributionId,
        ]);
    }

    public function claimThankYou(int $contributionId): bool
    {
        $stmt = $this->pdo->prepare(
            'Update Contributions SET ThankYouSentAt = NOW()
        WHERE ContributionID = :id AND Status = :paid AND ThankYouSentAt IS NULL'
        );
        $stmt->execute(['id' => $contributionId, 'paid' => 'paid']);
        return $stmt->rowCount() === 1;

    }

    public function releaseThankYou(int $contributionId): void
    {
        $stmt = $this->pdo->prepare('UPDATE Contributions SET ThankYouSentAt = NULL WHERE ContributionID = :id');
        $stmt->execute(['id' => $contributionId]);
    }

    public function getThankYouDetails(int $contributionId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT c.GuestName, c.GuestEmail, c.AmountCents,
                i.Title AS ItemTitle, w.Title AS WeddingTitle
         FROM Contributions c
         JOIN WishlistItems i ON i.ItemID = c.ItemID
         JOIN Weddings w ON w.WeddingID = i.WeddingID
         WHERE c.ContributionID = :id'
        );
        $stmt->execute(['id' => $contributionId]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }
}
