<?php

function invitesSentTodayForUser(PDO $pdo, int $userId): int
{
    return (new \App\Wedding($pdo))->invitesSentToday($userId);
}

function logInviteForUser(PDO $pdo, int $userId, string $email): void
{
    (new \App\Wedding($pdo))->logInvite($userId, $email);
}
