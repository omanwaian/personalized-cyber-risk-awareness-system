<?php
/**
 * PCRAS - Secure Logout
 * Destroys the session and returns the user to the login page.
 */
require_once __DIR__ . '/../includes/functions.php';

if (is_logged_in()) {
    log_action(current_user_id(), 'Logged out');
}

logout_user();

// Start a fresh session only to carry the flash message.
session_start();
set_flash('success', 'You have been logged out successfully.');
redirect(BASE_URL . '/auth/login.php');
