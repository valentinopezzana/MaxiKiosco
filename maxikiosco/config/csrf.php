<?php

function tokenCsrfMaxikiosco(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function exigirTokenCsrfMaxikiosco($token): void
{
    if (!is_string($token) || empty($_SESSION['csrf_token'])
        || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('La sesión del formulario venció. Recarga la página e inténtalo nuevamente.');
    }
}
