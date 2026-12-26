<?php
// Every function takes $userId, and every query joins Weddings and filters on it.
// No function in this file looks an item up by ItemID alone.

function listItemsForUser(PDO $pdo, int $userId): array
{
    return (new \App\Item($pdo))->listForUser($userId);
}

function getItemForUser(PDO $pdo, int $userId, int $itemId): ?array
{
    return (new \App\Item($pdo))->ForUser($userId, $itemId);

}

// Adds to the user's own wedding, so no wedding ID comes from the request.
// Returns false when the user has no wedding.
function addItemForUser(
    PDO $pdo,
    int $userId,
    string $title,
    ?string $description,
    int $goalCents,
    ?string $imagePath = null
): bool {
    return (new \App\Item($pdo))->addForUser($userId, $title, $description, $goalCents, $imagePath = null);
}

// The caller has already fetched the item with getItemForUser(), so a 0 row
// count (nothing changed) is not an error. The ownership join still guards the write.
function updateItemForUser(
    PDO $pdo,
    int $userId,
    int $itemId,
    string $title,
    ?string $description,
    int $goalCents,
    ?string $imagePath,
    bool $replaceImage
): void {
    (new \APP\Item($pdo))->update(
        $userId,
        $itemId,
        $title,
        $description,
        $goalCents,
        $imagePath,
        $replaceImage
    );
}

// Throws PDOException (error 1451) when the item has contributions. The page catches it.
function deleteItemForUser(PDO $pdo, int $userId, int $itemId): bool
{
    return (new \App\Item($pdo))->delete($userId, $itemId);
}

function archiveItemForUser(PDO $pdo, int $userId, int $itemId): bool
{
    return (new \App\Item($pdo))->archive($userId, $itemId);
}

// Totals: the ownership filter sits once in the outer query, and the two subqueries
// read each table separately, which avoids the fan-out trap.
function getTotalsForUser(PDO $pdo, int $userId): array
{
    return (new \App\Item($pdo))->totalsForUser($userId);
}

// Paid contributions, grouped by item in the caller. No emails are selected.
function listContributorsForUser(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare(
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