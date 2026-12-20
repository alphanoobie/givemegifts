<?php

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    ;
    return $_SESSION['csrf_token'];
}
;

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}
;

function verifyCsrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    $known = $_SESSION['csrf_token'] ?? '';

    if (!is_string($sent) || $known === '' || !hash_equals($sent, $known)) {
        http_response_code(403);
        exit('Invalid CSRF Token');
    }
    ;
}
;