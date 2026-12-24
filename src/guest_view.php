<?php
function getWeddingByToken(PDO $pdo, string $token)
{
    $stmt = $pdo->prepare("
        SELECT WeddingID, Title, WeddingDate From Weddings
        WHERE InviteToken=:token
    ");
    $stmt->execute(['token' => $token]);
    $wedding = $stmt->fetch();
    return $wedding === false ? null : $wedding;
}
;

function listGuestITEMS(PDO $pdo, int $weddingId): array
{
    $stmt = $pdo->prepare("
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
;


function getGuestTotals(PDO $pdo, int $weddingId): array
{
    $stmt = $pdo->prepare(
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

// Returns [ItemID => [['FirstName' => 'Jo'], ...]]. First names only.
function listGuestContributors(PDO $pdo, int $weddingId): array
{
    $stmt = $pdo->prepare(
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
;

function getGuestItem(PDO $pdo, int $weddingId, int $itemId): ?array
{
    $stmt = $pdo->prepare("
    SELECT ItemID, Title 
    FROM WishlistItems 
    WHERE ItemID = :item AND WeddingID = :wedding AND ArchivedAt IS NULL
    ");
    $stmt->execute(['item' => $itemId, 'wedding' => $weddingId]);
    $item = $stmt->fetch();
    return $item === false ? null : $item;
}