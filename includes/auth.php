
<?php

require_once __DIR__ . '/functions.php';

/**
 * Require logged-in user
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        setFlash('error', 'Please log in to continue.');
        redirect('login.php');
    }
}

/**
 * Require administrator
 */
function requireAdmin(): void
{
    requireLogin();

    if (!isAdmin()) {
        http_response_code(403);
        exit('Access denied. Administrator permission required.');
    }
}

/**
 * Require guest
 */
function requireGuest(): void
{
    if (isLoggedIn()) {
        redirect('pages/dashboard.php');
    }
}
