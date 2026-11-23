<?php
date_default_timezone_set("Australia/Adelaide");
session_start();

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}
?>