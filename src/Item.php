<?php
namespace App;

use PDO;
use Throwable;

final class Item
{
    public function __construct(private PDO $pdo)
    {
    }

    public static function validate(array $input): array
    {
        $old = [
            'item_name' => trim($input['item_name'] ?? ''),
            'item_description' => trim($input['item_description'] ?? ''),
            'goal_amount' => trim($input['goal_amount'] ?? ''),

        ];

        $errors = [];

        if ($old['item_name'] === '' || mb_strlen($old['item_name']) > 150) {
            $errors[] = 'Item name is required (MAx 150 characters).';
        }

        if (mb_strlen($old['item_description']) > 1000) {
            $errors[] = 'Description is too long (Max 1000 characters)';
        }

        $goal = filter_var($old['goal_amount'], FILTER_VALIDATE_FLOAT);

        if ($goal === false || $goal <= 0) {
            $errors[] = 'Invalid goal amount.';
        }

        $item = $errors ? null : [
            'name' => $old['item_name'],
            'description' => $old['item_description'],
            'goal_cents' => (int) ($goal * 100),
        ];

        return ['errors' => $errors, 'old' => $old, 'item' => $item];
    }

    public function listForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT i.ItemID, i.Title, i.Description, i.GoalCents, i.ImagePath,
                COALESCE(SUM(CASE WHEN c.Status = 'paid' THEN c.AmountCents END), 0) AS RaisedCents,
                COUNT(CASE WHEN c.Status = 'paid' THEN c.ContributionID END) AS ContributorCount,
                COUNT(c.ContributionID) AS ContributionCount
         FROM WishlistItems i
         JOIN Weddings w ON w.WeddingID = i.WeddingID
         LEFT JOIN Contributions c ON c.ItemID = i.ItemID
         WHERE (w.OwnerID = :owner OR w.PartnerID = :partner)
           AND i.ArchivedAt IS NULL
         GROUP BY i.ItemID
         ORDER BY i.SortOrder, i.ItemID"
        );
        $stmt->execute(['owner' => $userId, 'partner' => $userId]);
        return $stmt->fetchAll();
    }

    public function ForUser(int $userId, int $itemId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT i.ItemID, i.WeddingID, i.Title, i.Description, i.GoalCents, i.ImagePath
         FROM WishlistItems i
         JOIN Weddings w ON w.WeddingID = i.WeddingID
         WHERE i.ItemID = :item
           AND (w.OwnerID = :owner OR w.PartnerID = :partner)
           AND i.ArchivedAt IS NULL'
        );
        $stmt->execute(['item' => $itemId, 'owner' => $userId, 'partner' => $userId]);
        $item = $stmt->fetch();

        return $item === false ? null : $item;
    }

    // Adds to the user's own wedding, so no wedding ID comes from the request.
// Returns false when the user has no wedding.
    public function addForUser(
        int $userId,
        string $title,
        ?string $description,
        int $goalCents,
        ?string $imagePath = null
    ): bool {
        $stmt = $this->pdo->prepare(
            'INSERT INTO WishlistItems (WeddingID, Title, Description, GoalCents, ImagePath, SortOrder)
         SELECT w.WeddingID, :title, :description, :goal, :image,
                COALESCE((SELECT MAX(x.SortOrder) FROM WishlistItems x
                          WHERE x.WeddingID = w.WeddingID), 0) + 1
         FROM Weddings w
         WHERE (w.OwnerID = :owner OR w.PartnerID = :partner)
         ORDER BY w.WeddingID
         LIMIT 1'
        );
        $stmt->execute([
            'title' => $title,
            'description' => $description,
            'goal' => $goalCents,
            'image' => $imagePath,
            'owner' => $userId,
            'partner' => $userId,
        ]);
        return $stmt->rowCount() === 1;
    }

    // The caller has already fetched the item with getItemForUser(), so a 0 row
// count (nothing changed) is not an error. The ownership join still guards the write.
    public function update(
        int $userId,
        int $itemId,
        string $title,
        ?string $description,
        int $goalCents,
        ?string $imagePath,
        bool $replaceImage
    ): void {
        $stmt = $this->pdo->prepare(
            'UPDATE WishlistItems i
         JOIN Weddings w ON w.WeddingID = i.WeddingID
         SET i.Title = :title, i.Description = :description, i.GoalCents = :goal,
         i.ImagePath = IF(:replace = 1, :image, i.ImagePath)
         WHERE i.ItemID = :item
           AND (w.OwnerID = :owner OR w.PartnerID = :partner)
           AND i.ArchivedAt IS NULL'
        );
        $stmt->execute([
            'title' => $title,
            'description' => $description,
            'goal' => $goalCents,
            'replace' => $replaceImage ? 1 : 0,
            'image' => $imagePath,
            'item' => $itemId,
            'owner' => $userId,
            'partner' => $userId,
        ]);
    }

    // Throws$this->pdoException (error 1451) when the item has contributions. The page catches it.
    public function delete(int $userId, int $itemId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE i FROM WishlistItems i
         JOIN Weddings w ON w.WeddingID = i.WeddingID
         WHERE i.ItemID = :item
           AND (w.OwnerID = :owner OR w.PartnerID = :partner)
           AND i.ArchivedAt IS NULL'
        );
        $stmt->execute(['item' => $itemId, 'owner' => $userId, 'partner' => $userId]);
        return $stmt->rowCount() === 1;
    }

    public function archive(int $userId, int $itemId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE WishlistItems i
         JOIN Weddings w ON w.WeddingID = i.WeddingID
         SET i.ArchivedAt = NOW()
         WHERE i.ItemID = :item
           AND (w.OwnerID = :owner OR w.PartnerID = :partner)
           AND i.ArchivedAt IS NULL'
        );
        $stmt->execute(['item' => $itemId, 'owner' => $userId, 'partner' => $userId]);
        return $stmt->rowCount() === 1;
    }

    // Totals: the ownership filter sits once in the outer query, and the two subqueries
// read each table separately, which avoids the fan-out trap.
    public function totalsForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
           (SELECT COALESCE(SUM(i.GoalCents), 0) FROM WishlistItems i
            WHERE i.WeddingID = w.WeddingID AND i.ArchivedAt IS NULL) AS TotalGoalCents,
           (SELECT COALESCE(SUM(c.AmountCents), 0) FROM Contributions c
            JOIN WishlistItems i ON i.ItemID = c.ItemID
            WHERE i.WeddingID = w.WeddingID AND c.Status = 'paid') AS TotalRaisedCents
         FROM Weddings w
         WHERE (w.OwnerID = :owner OR w.PartnerID = :partner)
         ORDER BY w.WeddingID
         LIMIT 1"
        );
        $stmt->execute(['owner' => $userId, 'partner' => $userId]);
        $row = $stmt->fetch();

        return [
            'goal' => (int) ($row['TotalGoalCents'] ?? 0),
            'raised' => (int) ($row['TotalRaisedCents'] ?? 0),
        ];
    }

    public function listForGuest(int $weddingId): array
    {
        $stmt = $this->pdo->prepare("
        SELECT i.ItemID, i.Title, i.Description, i.GoalCents, i.ImagePath,
                COALESCE(SUM(c.AmountCents), 0) AS RaisedCents,
                COUNT(c.ContributionID) AS ContributorCount
        FROM WishlistItems i
        LEFT JOIN Contributions c ON c.ItemID = i.ItemID AND c.Status = 'paid'
        WHERE i.WeddingID = :wedding AND i.ArchivedAt IS NULL
        GROUP BY i.ItemID
        ORDER BY SortOrder, i.ItemID;
    ");
        $stmt->execute(['wedding' => $weddingId]);
        return $stmt->fetchAll();

    }



    public function totalsForGuest(int $weddingId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
           (SELECT COALESCE(SUM(GoalCents), 0) FROM WishlistItems
            WHERE WeddingID = :w1 AND ArchivedAt IS NULL) AS TotalGoalCents,
           (SELECT COALESCE(SUM(c.AmountCents), 0) FROM Contributions c
            JOIN WishlistItems i ON i.ItemID = c.ItemID
            WHERE i.WeddingID = :w2 AND c.Status = 'paid') AS TotalRaisedCents"
        );
        $stmt->execute(['w1' => $weddingId, 'w2' => $weddingId]);
        $row = $stmt->fetch();

        return [
            'goal' => (int) ($row['TotalGoalCents'] ?? 0),
            'raised' => (int) ($row['TotalRaisedCents'] ?? 0),
        ];
    }


    public function GuestItem(int $weddingId, int $itemId): ?array
    {
        $stmt = $this->pdo->prepare("
    SELECT ItemID, Title 
    FROM WishlistItems 
    WHERE ItemID = :item AND WeddingID = :wedding AND ArchivedAt IS NULL
    ");
        $stmt->execute(['item' => $itemId, 'wedding' => $weddingId]);
        $item = $stmt->fetch();
        return $item === false ? null : $item;
    }
}
