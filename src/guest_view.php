<?php
function getWeddingByToken(PDO $pdo, string $token)
{
    return (new \App\Wedding($pdo))->byToken($token);
}
;

function listGuestITEMS(PDO $pdo, int $weddingId): array
{

    return (new \App\Item($pdo))->listForGuest($weddingId);

}
;


function getGuestTotals(PDO $pdo, int $weddingId): array
{
    return (new \App\Item($pdo))->totalsForGuest($weddingId);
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
    return (new \App\Item($pdo))->GuestItem($weddingId, $itemId);
}