<?php
/**
 * PCRAS - Application Constants
 * -----------------------------------------------------------------------------
 * Central place for configurable values such as risk thresholds, scoring
 * weights and application metadata. Editing values here changes behaviour
 * across the whole system.
 */

// ---- Application metadata --------------------------------------------------
define('APP_NAME', 'PCRAS');
define('APP_FULL_NAME', 'Personalized Cyber Risk Awareness and Self-Assessment System');
define('APP_VERSION', '1.0.0');

/**
 * Base URL of the application as served by XAMPP/Apache.
 * If you place the project in htdocs/PCRAS the default below is correct.
 * Change it if you use a different folder name or a virtual host.
 */
define('BASE_URL', '/personalized-cyber-risk-awareness-system');

// ---- Risk scoring: choice score values ------------------------------------
// Used as a reference for question authoring (stored per-choice in DB).
define('SCORE_SAFE', 0);
define('SCORE_MODERATE', 2);
define('SCORE_RISKY', 5);
define('SCORE_CRITICAL', 10);

// ---- Risk level thresholds (configurable) ---------------------------------
// Low Risk:    0  - 30
// Medium Risk: 31 - 60
// High Risk:   61 and above
define('RISK_LOW_MAX', 30);     // inclusive upper bound for Low risk
define('RISK_MEDIUM_MAX', 60);  // inclusive upper bound for Medium risk

// ---- Risk level labels -----------------------------------------------------
define('RISK_LOW', 'Low');
define('RISK_MEDIUM', 'Medium');
define('RISK_HIGH', 'High');

// ---- Security / session settings ------------------------------------------
define('SESSION_NAME', 'PCRAS_SESSION');
define('CSRF_TOKEN_NAME', 'csrf_token');
define('PASSWORD_MIN_LENGTH', 8);

// ---- Pagination ------------------------------------------------------------
define('RECORDS_PER_PAGE', 10);
