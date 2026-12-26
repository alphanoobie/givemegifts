<?php

namespace App;

use PDO;

final class Contribution
{
    public function __construct(private PDO $pdo)
    {
    }

    public static function validate(array $input): array
    {
        $field = static fn(string $key): string => is_string($input[$key] ?? null) ? trim($input[$key]) : '';

        $old = [
            'guest_name'  => $field('guest_name'),
            'guest_email' => strtolower($field('guest_email')),
            'message'     => $field('message'),
            'amount'      => $field('amount'),
        ];

        $errors = [];

        if ($old['guest_name'] === '' || mb_strlen($old['guest_name']) > 100) {
            $errors[] = 'Your name is required (max 100 characters).';
        }

        if (mb_strlen($old['guest_email']) > 255 || filter_var($old['guest_email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Enter a valid email.';
        }

        if (mb_strlen($old['message']) > 500) {
            $errors[] = 'Your message is too long (max 500 characters).';
        }

        $minCents = (int) Config::get('limits.min_contribution_cents');
        $maxCents = (int) Config::get('limits.max_contribution_cents');

        $cents = Money::toCents($old['amount']);
        $min   = '$' . number_format($minCents / 100, 2);
        $max   = '$' . number_format($maxCents / 100, 2);

        if ($cents === null) {
            $errors[] = 'Enter an amount.';
        } elseif ($cents < $minCents) {
            $errors[] = "The minimum contribution is {$min}.";
        } elseif ($cents > $maxCents) {
            $errors[] = "The maximum contribution is {$max}.";
        }

        $clean = $errors ? null : [
            'name'         => $old['guest_name'],
            'email'        => $old['guest_email'],
            'message'      => $old['message'] === '' ? null : $old['message'],
            'amount_cents' => $cents,
        ];

        return ['errors' => $errors, 'old' => $old, 'clean' => $clean];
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

    public function createPending(int $itemId, array $clean): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO Contributions
                (ItemID, GuestName, GuestEmail, AmountCents, Message, Status)
             VALUES
                (:item, :name, :email, :amount, :message, 'pending')"
        );
        $stmt->execute([
            'item'    => $itemId,
            'name'    => $clean['name'],
            'email'   => $clean['email'],
            'amount'  => $clean['amount_cents'],
            'message' => $clean['message'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function setSession(int $contributionId, string $sessionId): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE Contributions SET StripeSessionID = :session
             WHERE ContributionID = :id AND Status = 'pending' AND StripeSessionID IS NULL"
        );
        $stmt->execute(['session' => $sessionId, 'id' => $contributionId]);
    }

    public function markFailed(int $contributionId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE Contributions SET Status = :failed
             WHERE ContributionID = :id AND Status = :pending'
        );
        $stmt->execute([
            'failed'  => 'failed',
            'pending' => 'pending',
            'id'      => $contributionId,
        ]);
    }

    public function markPaidFromStripe(int $contributionId, string $sessionId, int $amountTotal, string $currency): string
    {
        $stmt = $this->pdo->prepare(
            'SELECT AmountCents, StripeSessionID FROM Contributions
             WHERE ContributionID = :id'
        );
        $stmt->execute(['id' => $contributionId]);
        $row = $stmt->fetch();

        if ($row === false) {
            return 'ignored: no such contribution';
        }

        if ($row['StripeSessionID'] !== $sessionId) {
            return 'rejected: session id does not match the row';
        }

        if ($amountTotal !== (int) $row['AmountCents'] || strtolower($currency) !== 'aud') {
            return 'rejected: amount or currency mismatch';
        }

        $stmt = $this->pdo->prepare(
            "UPDATE Contributions SET Status = 'paid'
             WHERE ContributionID = :id AND StripeSessionID = :session AND Status = 'pending'"
        );
        $stmt->execute(['id' => $contributionId, 'session' => $sessionId]);

        if ($stmt->rowCount() === 1) {
            return 'updated: paid';
        }

        $stmt = $this->pdo->prepare('SELECT Status FROM Contributions WHERE ContributionID = :id');
        $stmt->execute(['id' => $contributionId]);
        $status = $stmt->fetchColumn();

        return $status === 'paid'
            ? 'already processed'
            : 'ANOMALY: paid on stripe but status is ' . $status;
    }

    public function markExpiredFromStripe(int $contributionId, string $sessionId): string
    {
        $stmt = $this->pdo->prepare(
            "UPDATE Contributions SET Status = 'failed'
             WHERE ContributionID = :id AND StripeSessionID = :session AND Status = 'pending'"
        );
        $stmt->execute(['id' => $contributionId, 'session' => $sessionId]);

        return $stmt->rowCount() === 1 ? 'updated: failed' : 'already processed or not pending';
    }

    public function claimThankYou(int $contributionId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE Contributions SET ThankYouSentAt = NOW()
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
