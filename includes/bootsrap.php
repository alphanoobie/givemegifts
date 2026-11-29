<?php
date_default_timezone_set("Australia/Adelaide");
session_start();

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

ini_set('display_errors', 1);
error_reporting(E_ALL);
