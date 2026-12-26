<?php

const BASE_URL = 'http://localhost:8000';

function guestUrl(string $token): string
{
    return BASE_URL . '/guest.php?t=' . urlencode($token);
}
;

const MIN_CONTRIBUTION_CENTS = 500;      // $5.00
const MAX_CONTRIBUTION_CENTS = 500000;   // $5,000.00