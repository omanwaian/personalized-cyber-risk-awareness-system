<?php
/**
 * PCRAS - Landing Page
 * Public homepage describing the system with calls to action.
 */
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Home';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero ------------------------------------------------------------------ -->
<section class="pcras-hero text-center mb-5" style="margin:-1.5rem -12px 2rem;">
    <div class="container">
        <h1 class="display-5 mb-3">Know Your Cyber Risk.<br>Stay One Step Ahead.</h1>
        <p class="lead mb-4 mx-auto" style="max-width:680px;">
            The Personalized Cyber Risk Awareness and Self-Assessment System (PCRAS)
            evaluates your online behaviour, calculates your personal cybersecurity
            risk score, and gives you tailored recommendations to stay safe.
        </p>
        <?php if (!is_logged_in()): ?>
            <a href="<?= e(BASE_URL) ?>/auth/register.php" class="btn btn-light btn-lg fw-semibold me-2">
                <i class="fa-solid fa-user-plus me-1"></i> Get Started
            </a>
            <a href="<?= e(BASE_URL) ?>/auth/login.php" class="btn btn-outline-light btn-lg fw-semibold">
                Log in
            </a>
        <?php else: ?>
            <a href="<?= e(BASE_URL) ?>/student/questionnaire.php" class="btn btn-light btn-lg fw-semibold">
                <i class="fa-solid fa-clipboard-check me-1"></i> Take the Assessment
            </a>
        <?php endif; ?>
    </div>
</section>

<!-- Features -------------------------------------------------------------- -->
<section class="mb-5">
    <h2 class="h3 text-center fw-bold mb-4">How it works</h2>
    <div class="row g-4">
        <div class="col-md-4">
            <div class="card h-100 text-center p-4">
                <div class="feature-icon mx-auto mb-3"><i class="fa-solid fa-clipboard-question"></i></div>
                <h3 class="h5 fw-bold">1. Answer the Questionnaire</h3>
                <p class="text-muted mb-0">Complete a short questionnaire covering passwords,
                    phishing, safe browsing, updates and social media.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 text-center p-4">
                <div class="feature-icon mx-auto mb-3"><i class="fa-solid fa-gauge-high"></i></div>
                <h3 class="h5 fw-bold">2. Get Your Risk Score</h3>
                <p class="text-muted mb-0">A weighted scoring engine calculates your score and
                    classifies you as Low, Medium or High risk.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 text-center p-4">
                <div class="feature-icon mx-auto mb-3"><i class="fa-solid fa-lightbulb"></i></div>
                <h3 class="h5 fw-bold">3. Receive Recommendations</h3>
                <p class="text-muted mb-0">Get personalized, rule-based advice to fix your weak
                    areas and track your progress over time.</p>
            </div>
        </div>
    </div>
</section>

<!-- Categories ------------------------------------------------------------ -->
<section class="mb-4">
    <div class="card">
        <div class="card-body p-4">
            <h2 class="h4 fw-bold mb-3 text-center">What we assess</h2>
            <div class="row text-center g-3">
                <div class="col-6 col-md">
                    <i class="fa-solid fa-key fa-2x text-primary mb-2"></i>
                    <p class="mb-0 fw-semibold">Password Security</p>
                </div>
                <div class="col-6 col-md">
                    <i class="fa-solid fa-fish fa-2x text-primary mb-2"></i>
                    <p class="mb-0 fw-semibold">Phishing Awareness</p>
                </div>
                <div class="col-6 col-md">
                    <i class="fa-solid fa-globe fa-2x text-primary mb-2"></i>
                    <p class="mb-0 fw-semibold">Safe Browsing</p>
                </div>
                <div class="col-6 col-md">
                    <i class="fa-solid fa-arrows-rotate fa-2x text-primary mb-2"></i>
                    <p class="mb-0 fw-semibold">Software Updates</p>
                </div>
                <div class="col-6 col-md">
                    <i class="fa-solid fa-share-nodes fa-2x text-primary mb-2"></i>
                    <p class="mb-0 fw-semibold">Social Media</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
