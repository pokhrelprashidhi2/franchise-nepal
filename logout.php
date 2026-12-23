
<?php

require_once __DIR__ . '/includes/functions.php';

// Only allow logout through a valid POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf()) {
    http_response_code(403);
    exit('Invalid logout request.');
}

// Clear all session variables
$_SESSION = [];

// Destroy the current session
if (session_status() === PHP_SESSION_ACTIVE) {
    session_destroy();
}

// Return to homepage
header('Location: ' . url('index.php'));
exit;
