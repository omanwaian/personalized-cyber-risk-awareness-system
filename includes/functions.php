<?php
/**
 * PCRAS - Shared Functions Library
 * -----------------------------------------------------------------------------
 * Reusable helper functions for security, authentication, scoring,
 * recommendations and general utilities. Include this once per page after the
 * session and database have been loaded.
 */

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';

/* ===========================================================================
 * SECURITY & SANITIZATION
 * ========================================================================= */

/**
 * Escape a value for safe output in HTML (XSS prevention).
 */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Trim and normalise raw user input. (Does NOT make values SQL-safe; always
 * use prepared statements for that.)
 */
function clean_input($value): string
{
    return trim((string) $value);
}

/**
 * Validate an email address.
 */
function is_valid_email(string $email): bool
{
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validate password strength. Returns an array of error messages (empty if OK).
 * Rule: minimum length plus at least one letter and one number.
 */
function password_errors(string $password): array
{
    $errors = [];
    if (strlen($password) < PASSWORD_MIN_LENGTH) {
        $errors[] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long.';
    }
    if (!preg_match('/[A-Za-z]/', $password)) {
        $errors[] = 'Password must contain at least one letter.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain at least one number.';
    }
    return $errors;
}

/* ----- CSRF protection ---------------------------------------------------- */

/**
 * Return the current CSRF token.
 */
function csrf_token(): string
{
    return $_SESSION[CSRF_TOKEN_NAME] ?? '';
}

/**
 * Output a hidden CSRF input field for use inside forms.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . e(csrf_token()) . '">';
}

/**
 * Verify the CSRF token from a submitted form. Aborts the request on failure.
 */
function verify_csrf(): void
{
    $submitted = $_POST[CSRF_TOKEN_NAME] ?? '';
    if (!hash_equals(csrf_token(), (string) $submitted)) {
        http_response_code(419);
        die('Invalid or expired form token (CSRF). Please go back and try again.');
    }
}

/* ===========================================================================
 * AUTHENTICATION & ACCESS CONTROL
 * ========================================================================= */

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function is_admin(): bool
{
    return is_logged_in() && ($_SESSION['role'] ?? '') === 'admin';
}

function current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

function current_user_name(): string
{
    return $_SESSION['fullname'] ?? 'User';
}

/**
 * Require a logged-in user; redirect to login otherwise.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Please log in to continue.');
        redirect(BASE_URL . '/auth/login.php');
    }
}

/**
 * Require an admin user; redirect non-admins.
 */
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        set_flash('danger', 'You do not have permission to access that area.');
        redirect(BASE_URL . '/student/dashboard.php');
    }
}

/**
 * Log a user into the session and regenerate the session id.
 */
function login_user(array $user): void
{
    session_regenerate_id(true); // prevent session fixation
    $_SESSION['user_id']  = (int) $user['id'];
    $_SESSION['fullname'] = $user['fullname'];
    $_SESSION['email']    = $user['email'];
    $_SESSION['role']     = $user['role'];
}

/**
 * Destroy the current session completely (secure logout).
 */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

/* ===========================================================================
 * UTILITIES
 * ========================================================================= */

/**
 * Redirect to a URL and stop execution.
 */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * Store a one-time flash message.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/**
 * Render and clear any stored flash messages as Bootstrap alerts.
 */
function render_flash(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $html = '';
    foreach ($_SESSION['flash'] as $flash) {
        $type = e($flash['type']);
        $html .= '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">'
            . e($flash['message'])
            . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>'
            . '</div>';
    }
    unset($_SESSION['flash']);
    return $html;
}

/**
 * Write an entry to the audit log.
 */
function log_action(?int $userId, string $action): void
{
    global $conn;
    $stmt = $conn->prepare('INSERT INTO audit_logs (user_id, action) VALUES (?, ?)');
    $stmt->bind_param('is', $userId, $action);
    $stmt->execute();
    $stmt->close();
}

/* ===========================================================================
 * RISK SCORING ENGINE
 * ========================================================================= */

/**
 * Convert a numeric total score into a risk level using the configurable
 * thresholds defined in constants.php.
 */
function calculate_risk_level(int $score): string
{
    if ($score <= RISK_LOW_MAX) {
        return RISK_LOW;
    }
    if ($score <= RISK_MEDIUM_MAX) {
        return RISK_MEDIUM;
    }
    return RISK_HIGH;
}

/**
 * Return a Bootstrap colour context for a given risk level.
 */
function risk_color(string $level): string
{
    switch ($level) {
        case RISK_LOW:    return 'success';
        case RISK_MEDIUM: return 'warning';
        case RISK_HIGH:   return 'danger';
        default:          return 'secondary';
    }
}

/* ===========================================================================
 * RECOMMENDATION ENGINE (rule-based, no AI)
 * ========================================================================= */

/**
 * Map a question + selected choice to recommendation trigger keywords.
 *
 * The engine inspects each risky answer (score > 0) and, based on the
 * question's category and text, returns trigger keywords that match
 * recommendations stored in the database.
 *
 * @param array $question  Row from questions (id, category, question_text)
 * @param int   $score     Score of the selected choice
 * @return string[]        Matching trigger keywords
 */
function recommendation_triggers_for(array $question, int $score): array
{
    if ($score <= 0) {
        return []; // safe answer, no recommendation needed
    }

    $text = strtolower($question['question_text']);
    $triggers = [];

    // Password Security ----------------------------------------------------
    if (strpos($text, 'reuse') !== false)            { $triggers[] = 'password_reuse'; $triggers[] = 'password_manager'; }
    if (strpos($text, 'mfa') !== false || strpos($text, '2fa') !== false) { $triggers[] = 'mfa'; }
    if (strpos($text, 'password manager') !== false) { $triggers[] = 'password_manager'; }
    if (strpos($text, 'share') !== false && strpos($text, 'password') !== false) { $triggers[] = 'password_sharing'; }
    if (strpos($text, 'strong') !== false && strpos($text, 'password') !== false) { $triggers[] = 'weak_password'; }

    // Phishing Awareness ---------------------------------------------------
    if (strpos($text, 'sender') !== false)           { $triggers[] = 'phishing_sender'; }
    if (strpos($text, 'click') !== false && strpos($text, 'link') !== false) { $triggers[] = 'phishing_links'; $triggers[] = 'phishing_training'; }
    if (strpos($text, 'attachment') !== false)       { $triggers[] = 'phishing_attachment'; }
    if (strpos($text, 'phishing') !== false)         { $triggers[] = 'phishing_training'; }
    if (strpos($text, 'login details') !== false)    { $triggers[] = 'phishing_links'; }

    // Safe Browsing --------------------------------------------------------
    if (strpos($text, 'https') !== false)            { $triggers[] = 'https'; }
    if (strpos($text, 'public wi-fi') !== false || strpos($text, 'public wifi') !== false) { $triggers[] = 'public_wifi'; $triggers[] = 'vpn'; }
    if (strpos($text, 'vpn') !== false)              { $triggers[] = 'vpn'; }
    if (strpos($text, 'download') !== false)         { $triggers[] = 'unknown_downloads'; }

    // Software Updates -----------------------------------------------------
    if (strpos($text, 'update') !== false)           { $triggers[] = 'updates'; }
    if (strpos($text, 'antivirus') !== false)        { $triggers[] = 'antivirus'; }
    if (strpos($text, 'back up') !== false || strpos($text, 'backup') !== false) { $triggers[] = 'backup'; }

    // Social Media Security ------------------------------------------------
    if (strpos($text, 'overshare') !== false || strpos($text, 'personal information') !== false) { $triggers[] = 'oversharing'; }
    if (strpos($text, 'friend') !== false || strpos($text, 'connection request') !== false) { $triggers[] = 'unknown_requests'; }
    if (strpos($text, 'privacy settings') !== false) { $triggers[] = 'privacy_settings'; }
    if (strpos($text, 'location') !== false)         { $triggers[] = 'oversharing'; }

    return array_unique($triggers);
}

/**
 * Build the full list of recommendation IDs for an assessment, combining:
 *   1. General advice for the overall risk band.
 *   2. Rule-based advice triggered by individual risky answers.
 *
 * @param mysqli $conn
 * @param string $riskLevel        Overall risk level (Low/Medium/High)
 * @param array  $answeredQuestions Array of ['question'=>row, 'score'=>int]
 * @return int[] Unique recommendation IDs
 */
function build_recommendations(mysqli $conn, string $riskLevel, array $answeredQuestions): array
{
    $recoIds = [];

    // 1. General band-level recommendations.
    $stmt = $conn->prepare('SELECT id FROM recommendations WHERE risk_level = ?');
    $stmt->bind_param('s', $riskLevel);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $recoIds[] = (int) $row['id'];
    }
    $stmt->close();

    // 2. Gather trigger keywords from risky answers.
    $triggers = [];
    foreach ($answeredQuestions as $aq) {
        foreach (recommendation_triggers_for($aq['question'], (int) $aq['score']) as $t) {
            $triggers[$t] = true;
        }
    }

    // 3. Map triggers to category recommendations.
    if (!empty($triggers)) {
        $keywords = array_keys($triggers);
        $placeholders = implode(',', array_fill(0, count($keywords), '?'));
        $types = str_repeat('s', count($keywords));
        $sql = "SELECT id FROM recommendations
                WHERE risk_level = 'Category' AND trigger_keyword IN ($placeholders)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$keywords);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $recoIds[] = (int) $row['id'];
        }
        $stmt->close();
    }

    return array_values(array_unique($recoIds));
}

/* ===========================================================================
 * FORMATTING HELPERS
 * ========================================================================= */

function format_date(?string $datetime, string $format = 'd M Y, H:i'): string
{
    if (empty($datetime)) {
        return '-';
    }
    $ts = strtotime($datetime);
    return $ts ? date($format, $ts) : e($datetime);
}
