<?php
/**
 * PCRAS - Database Connection
 * -----------------------------------------------------------------------------
 * Creates a single MySQLi connection ($conn) using prepared-statement friendly
 * settings. Default credentials match a standard XAMPP installation
 * (user "root" with an empty password).
 *
 * Edit DB_USER / DB_PASS if your MySQL server uses different credentials.
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'pcras');
define('DB_PORT', 3306);

// Throw exceptions on MySQLi errors so we can handle them gracefully.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    // Avoid leaking sensitive details to the end user.
    http_response_code(500);
    die(
        '<div style="font-family:sans-serif;max-width:640px;margin:60px auto;'
        . 'padding:24px;border:1px solid #DC2626;border-radius:8px;color:#1E293B">'
        . '<h2 style="color:#DC2626">Database connection failed</h2>'
        . '<p>The application could not connect to the MySQL database <code>'
        . htmlspecialchars(DB_NAME) . '</code>.</p>'
        . '<p>Please make sure <strong>MySQL is running in XAMPP</strong> and that '
        . 'you have imported <code>database/pcras.sql</code>.</p>'
        . '</div>'
    );
}
