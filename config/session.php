<?php
/**
 * PCRAS - Session Bootstrap
 * -----------------------------------------------------------------------------
 * Starts a hardened PHP session and ensures a CSRF token exists. Include this
 * file at the very top of every page that needs session access.
 */

require_once __DIR__ . '/constants.php';

if (session_status() === PHP_SESSION_NONE) {
    // Harden session cookie settings before the session starts.
    $cookieParams = [
        'lifetime' => 0,           // expires when the browser closes
        'path'     => '/',
        'httponly' => true,        // not accessible via JavaScript (XSS defence)
        'samesite' => 'Lax',       // CSRF mitigation
    ];
    // Mark cookie "secure" automatically when served over HTTPS.
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        $cookieParams['secure'] = true;
    }
    session_set_cookie_params($cookieParams);
    session_name(SESSION_NAME);
    session_start();
}

// Generate a CSRF token for the session if one does not already exist.
if (empty($_SESSION[CSRF_TOKEN_NAME])) {
    $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
}
