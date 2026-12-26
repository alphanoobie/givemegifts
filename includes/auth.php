<?php
require_once __DIR__ . '/bootsrap.php';

function requireLogin(): void
{
    \App\Auth::requireLogin();
}

function currentUserId(): int
{
    return \App\Auth::id();
}