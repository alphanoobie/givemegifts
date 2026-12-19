<?php
// The access rule is (w.OwnerID = :owner OR w.PartnerID = :partner).
// It is written out in every query on purpose, so keep it identical everywhere.
// If you decided owner-only, delete the OR clause and the :partner placeholder.

function getWeddingForUser(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT w.WeddingID, w.Title, w.WeddingDate, w.InviteToken
         FROM Weddings w
         WHERE (w.OwnerID = :owner OR w.PartnerID = :partner)
         ORDER BY w.WeddingID
         LIMIT 1'
    );
    $stmt->execute(['owner' => $userId, 'partner' => $userId]);
    $wedding = $stmt->fetch();

    return $wedding === false ? null : $wedding;
}

// Creates the wedding and its first item together, or neither.
// $item is the array validate_item() returns: name, description, goal_cents.
function createWeddingWithFirstItem(
    PDO $pdo, int $userId, string $title, string $date, array $item
): int {
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO Weddings (OwnerID, Title, WeddingDate, InviteToken)
             VALUES (:owner, :title, :date, :token)'
        );
        $stmt->execute([
            'owner' => $userId,
            'title' => $title,
            'date'  => $date,
            'token' => bin2hex(random_bytes(16)),
        ]);
        $weddingId = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare(
            'INSERT INTO WishlistItems (WeddingID, Title, Description, GoalCents, SORT_ORDER)
             VALUES (:wedding, :title, :description, :goal, 1)'
        );
        $stmt->execute([
            'wedding'     => $weddingId,
            'title'       => $item['name'],
            'description' => $item['description'] === '' ? null : $item['description'],
            'goal'        => $item['goal_cents'],
        ]);

        $pdo->commit();
        return $weddingId;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;          // the page decides what to show; 1062 means they already have a wedding
    }
}