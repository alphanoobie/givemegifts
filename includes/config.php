<?php

const BASE_URL = 'http://localhost:8000';

function guestUrl(string $token): string
{
    return BASE_URL.'/guest.php?t='.urlencode($token);
};