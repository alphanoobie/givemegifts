<?php
// The access rule is (w.OwnerID = :owner OR w.PartnerID = :partner).
// It is written out in every query on purpose, so keep it identical everywhere.
// If you decided owner-only, delete the OR clause and the :partner placeholder.

function getWeddingForUser(PDO $pdo, int $userId): ?array
{
    return (new \App\Wedding($pdo))->forUser($userId);
}

// Creates the wedding and its first item together, or neither.
// $item is the array validate_item() returns: name, description, goal_cents.
function createWeddingWithFirstItem(
    PDO $pdo,
    int $userId,
    string $title,
    string $date,
    array $item
): int {
    return (new \App\Wedding($pdo))->createWithFirstItem($userId, $title, $date, $item);
}