
<?php
/**
 * =========================================================
 * MOODIFY - LOGOUT
 * File: logout.php
 * =========================================================
 */

require_once __DIR__ . '/includes/auth.php';

// Only allow logout through POST requests.
// This prevents accidental logout through ordinary links.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method Not Allowed');
}

// Verify the CSRF token before ending the session.
if (!validateCsrf()) {
    http_response_code(403);
    exit('Invalid security token. Please refresh the page and try again.');
}

// Destroy the authenticated session.
logoutUser();

// Start a fresh session so a flash message can be displayed.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

setFlash('success', 'You have been logged out successfully. See you again!');

// Return to homepage.
redirect(url('index.php'));
