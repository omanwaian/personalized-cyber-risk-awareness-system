<?php
/**
 * PCRAS - Assessment Results
 * Shows the score, risk level and personalized recommendations for a single
 * assessment. Students may only view their own results; admins may view any.
 */
require_once __DIR__ . '/../includes/functions.php';
require_login();

$assessmentId = (int) ($_GET['id'] ?? 0);
if ($assessmentId <= 0) {
    set_flash('danger', 'No assessment specified.');
    redirect(BASE_URL . '/student/dashboard.php');
}

// Fetch the assessment (with access control).
$stmt = $conn->prepare(
    'SELECT a.*, u.fullname, u.email
     FROM assessments a JOIN users u ON u.id = a.user_id
     WHERE a.id = ? LIMIT 1'
);
$stmt->bind_param('i', $assessmentId);
$stmt->execute();
$assessment = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$assessment) {
    set_flash('danger', 'Assessment not found.');
    redirect(BASE_URL . '/student/dashboard.php');
}
if (!is_admin() && (int) $assessment['user_id'] !== current_user_id()) {
    set_flash('danger', 'You are not allowed to view that assessment.');
    redirect(BASE_URL . '/student/dashboard.php');
}

// Recommendations for this assessment.
$recommendations = [];
$stmt = $conn->prepare(
    'SELECT r.recommendation_text, r.risk_level, r.category
     FROM user_recommendations ur
     JOIN recommendations r ON r.id = ur.recommendation_id
     WHERE ur.assessment_id = ?
     ORDER BY (r.category IS NULL) DESC, r.category'
);
$stmt->bind_param('i', $assessmentId);
$stmt->execute();
$rres = $stmt->get_result();
while ($row = $rres->fetch_assoc()) {
    $recommendations[] = $row;
}
$stmt->close();

// Per-category score breakdown.
$breakdown = [];
$stmt = $conn->prepare(
    'SELECT q.category, SUM(rsp.score) AS cat_score, COUNT(*) AS num
     FROM responses rsp JOIN questions q ON q.id = rsp.question_id
     WHERE rsp.assessment_id = ?
     GROUP BY q.category ORDER BY cat_score DESC'
);
$stmt->bind_param('i', $assessmentId);
$stmt->execute();
$bres = $stmt->get_result();
while ($row = $bres->fetch_assoc()) {
    $breakdown[] = $row;
}
$stmt->close();

$level = $assessment['risk_level'];
$color = risk_color($level);
$score = (int) $assessment['total_score'];

$pageTitle = 'Assessment Results';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <h1 class="h3 fw-bold mb-0">Your Results</h1>
    <div class="no-print">
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
            <i class="fa-solid fa-print me-1"></i> Print
        </button>
        <a href="<?= e(BASE_URL) ?>/student/questionnaire.php" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-rotate-right me-1"></i> Retake
        </a>
    </div>
</div>

<div class="row g-4 mb-2">
    <!-- Score card -->
    <div class="col-md-5">
        <div class="card text-center h-100">
            <div class="card-body py-4">
                <p class="text-muted mb-1">Risk Score</p>
                <div class="risk-gauge text-<?= e($color) ?>"><?= $score ?></div>
                <span class="badge bg-<?= e($color) ?> fs-6 mt-2"><?= e($level) ?> Risk</span>
                <p class="text-muted small mt-3 mb-0">
                    Assessed on <?= e(format_date($assessment['assessment_date'])) ?>
                </p>
            </div>
        </div>
    </div>

    <!-- Category breakdown -->
    <div class="col-md-7">
        <div class="card h-100">
            <div class="card-header">Score by Category</div>
            <div class="card-body">
                <?php
                $maxCat = 0;
                foreach ($breakdown as $b) { $maxCat = max($maxCat, (int) $b['cat_score']); }
                foreach ($breakdown as $b):
                    $catScore = (int) $b['cat_score'];
                    $pct = $maxCat > 0 ? round(($catScore / $maxCat) * 100) : 0;
                    $barColor = $catScore == 0 ? 'success' : ($pct >= 60 ? 'danger' : 'warning');
                ?>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small">
                            <span class="fw-semibold"><?= e($b['category']) ?></span>
                            <span><?= $catScore ?> pts</span>
                        </div>
                        <div class="progress" style="height:8px;">
                            <div class="progress-bar bg-<?= $barColor ?>" style="width:<?= $pct ?>%"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Recommendations -->
<div class="card mt-2">
    <div class="card-header">
        <i class="fa-solid fa-lightbulb text-warning me-1"></i> Personalized Recommendations
    </div>
    <div class="card-body">
        <?php if (empty($recommendations)): ?>
            <p class="mb-0 text-muted">No specific recommendations &mdash; keep up the good habits!</p>
        <?php else: ?>
            <ul class="list-group list-group-flush">
                <?php foreach ($recommendations as $rec): ?>
                    <li class="list-group-item d-flex">
                        <i class="fa-solid fa-circle-check text-success me-2 mt-1"></i>
                        <div>
                            <?= e($rec['recommendation_text']) ?>
                            <?php if (!empty($rec['category'])): ?>
                                <span class="badge category-badge ms-1"><?= e($rec['category']) ?></span>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<div class="text-center mt-4 no-print">
    <a href="<?= e(BASE_URL) ?>/student/dashboard.php" class="btn btn-link">Back to dashboard</a>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
