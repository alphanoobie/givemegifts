<?php

use App\Contribution;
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
    return (new App\Contribution($pdo))->firstNamesByItem($weddingId);
}
;

function getGuestItem(PDO $pdo, int $weddingId, int $itemId): ?array
{
    return (new \App\Item($pdo))->GuestItem($weddingId, $itemId);
}