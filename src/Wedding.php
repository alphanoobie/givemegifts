<?php
namespace App;

use PDO;
use Throwable;

final class Wedding
{
    public function __construct(private PDO $pdo)
    {
    }

    public function forUser(int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT w.WeddingID, w.Title, w.WeddingDate, w.InviteToken
             FROM Weddings w
             WHERE (w.OwnerID = :owner OR w.PartnerID = :partner)
             ORDER BY w.WeddingID LIMIT 1'
        );
        $stmt->execute(['owner' => $userId, 'partner' => $userId]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function byToken(string $token): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT WeddingID, Title, WeddingDate FROM Weddings WHERE InviteToken = :token'
        );
        $stmt->execute(['token' => $token]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function createWithFirstItem(int $userId, string $title, string $date, array $item): int
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO Weddings (OwnerID, Title, WeddingDate, InviteToken)
             VALUES (:owner, :title, :date, :token)'
            );
            $stmt->execute([
                'owner' => $userId,
                'title' => $title,
                'date' => $date,
                'token' => bin2hex(random_bytes(16)),
            ]);
            $weddingId = (int) $this->pdo->lastInsertId();

            $stmt = $this->pdo->prepare(
                'INSERT INTO WishlistItems (WeddingID, Title, Description, GoalCents, SortOrder)
             VALUES (:wedding, :title, :description, :goal, 1)'
            );
            $stmt->execute([
                'wedding' => $weddingId,
                'title' => $item['name'],
                'description' => $item['description'] === '' ? null : $item['description'],
                'goal' => $item['goal_cents'],
            ]);

            $this->pdo->commit();
            return $weddingId;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;          // the page decides what to show; 1062 means they already have a wedding
        }
    }

    public function invitesSentToday(int $userId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) 
        FROM InviteLog i
        JOIN Weddings w ON w.WeddingID = i.WeddingID
        WHERE (w.OwnerID = :owner OR w.PartnerID = :partner)
        AND i.SentAt>=(NOW()-INTERVAL 1 DAY)'
        );
        $stmt->execute(['owner' => $userId, 'partner' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function logInvite(int $userId, string $email): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO InviteLog (WeddingID, Email)
        SELECT w.WeddingID, :email
        FROM Weddings w
        WHERE (w.OwnerID = :owner OR w.PartnerID = :partner)
        ORDER BY w.WeddingID
        LIMIT 1'
        );
        $stmt->execute(['email' => $email, 'owner' => $userId, 'partner' => $userId]);
    }

    public static function parseInviteEmails(string $raw): array
    {
        $parts = preg_split('/[\s,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY);
        $valid = [];
        $invalid = [];
        $dupes = 0;

        foreach ($parts as $part) {
            $email = strtolower(trim($part));

            if (mb_strlen($email) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $invalid[] = $email;
                continue;
            }

            if (isset($valid[$email])) {
                $dupes++;
                continue;
            }

            $valid[$email] = true;
        }

        return ['valid' => array_keys($valid), 'invalid' => $invalid, 'duplicates' => $dupes];
    }
}