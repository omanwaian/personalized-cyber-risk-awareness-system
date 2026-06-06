<?php
/**
 * PCRAS - Student Dashboard
 * Overview of the student's latest risk score, history and trend chart.
 */
require_once __DIR__ . '/../includes/functions.php';
require_login();
if (is_admin()) {
    redirect(BASE_URL . '/admin/dashboard.php');
}

$userId = current_user_id();

// Latest assessment.
$stmt = $conn->prepare(
    'SELECT * FROM assessments WHERE user_id = ? ORDER BY assessment_date DESC LIMIT 1'
);
$stmt->bind_param('i', $userId);
$stmt->execute();
$latest = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Total assessments count.
$stmt = $conn->prepare('SELECT COUNT(*) AS c FROM assessments WHERE user_id = ?');
$stmt->bind_param('i', $userId);
$stmt->execute();
$totalAssessments = (int) $stmt->get_result()->fetch_assoc()['c'];
$stmt->close();

// Trend data (oldest -> newest, last 10).
$trendLabels = [];
$trendScores = [];
$stmt = $conn->prepare(
    'SELECT total_score, assessment_date FROM assessments
     WHERE user_id = ? ORDER BY assessment_date DESC LIMIT 10'
);
$stmt->bind_param('i', $userId);
$stmt->execute();
$tres = $stmt->get_result();
$trendRows = [];
while ($row = $tres->fetch_assoc()) { $trendRows[] = $row; }
$stmt->close();
$trendRows = array_reverse($trendRows);
foreach ($trendRows as $row) {
    $trendLabels[] = date('d M', strtotime($row['assessment_date']));
    $trendScores[] = (int) $row['total_score'];
}

// Latest recommendations.
$recommendations = [];
if ($latest) {
    $stmt = $conn->prepare(
        'SELECT r.recommendation_text, r.category
         FROM user_recommendations ur JOIN recommendations r ON r.id = ur.recommendation_id
         WHERE ur.assessment_id = ? ORDER BY (r.category IS NULL) DESC LIMIT 6'
    );
    $stmt->bind_param('i', $latest['id']);
    $stmt->execute();
    $rres = $stmt->get_result();
    while ($row = $rres->fetch_assoc()) { $recommendations[] = $row; }
    $stmt->close();
}

$pageTitle = 'Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="mb-4">
    <h1 class="h3 fw-bold mb-1">Welcome back, <?= e(current_user_name()) ?> 👋</h1>
    <p class="text-muted mb-0">Here is your personal cybersecurity risk overview.</p>
</div>

<?php if (!$latest): ?>
    <div class="card text-center p-5">
        <div class="mb-3"><i class="fa-solid fa-clipboard-list fa-3x text-primary"></i></div>
        <h2 class="h4 fw-bold">You haven't taken an assessment yet</h2>
        <p class="text-muted">Complete your first cybersecurity self-assessment to see your risk score.</p>
        <div>
            <a href="<?= e(BASE_URL) ?>/student/questionnaire.php" class="btn btn-primary btn-lg">
                <i class="fa-solid fa-play me-1"></i> Start Assessment
            </a>
        </div>
    </div>
<?php else:
    $color = risk_color($latest['risk_level']);
?>
    <!-- Stat cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card stat-card bg-grad-primary h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-value"><?= (int) $latest['total_score'] ?></div>
                        <div class="stat-label">Current Risk Score</div>
                    </div>
                    <i class="fa-solid fa-gauge-high stat-icon"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card bg-grad-<?= $color === 'warning' ? 'warning' : ($color === 'danger' ? 'danger' : 'success') ?> h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-value"><?= e($latest['risk_level']) ?></div>
                        <div class="stat-label">Risk Level</div>
                    </div>
                    <i class="fa-solid fa-shield-halved stat-icon"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card stat-card bg-grad-dark h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-value"><?= $totalAssessments ?></div>
                        <div class="stat-label">Assessments Taken</div>
                    </div>
                    <i class="fa-solid fa-list-check stat-icon"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Trend chart -->
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Risk Score Trend</span>
                    <a href="<?= e(BASE_URL) ?>/student/history.php" class="small">View history</a>
                </div>
                <div class="card-body">
                    <?php if (count($trendScores) < 2): ?>
                        <p class="text-muted text-center my-5">
                            Take more assessments to see your trend over time.
                        </p>
                    <?php else: ?>
                        <canvas id="trendChart" height="160"></canvas>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recommendations -->
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header">
                    <i class="fa-solid fa-lightbulb text-warning me-1"></i> Top Recommendations
                </div>
                <div class="card-body">
                    <?php if (empty($recommendations)): ?>
                        <p class="text-muted mb-0">No recommendations &mdash; great habits!</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($recommendations as $rec): ?>
                                <li class="list-group-item d-flex px-0">
                                    <i class="fa-solid fa-angle-right text-primary me-2 mt-1"></i>
                                    <span class="small"><?= e($rec['recommendation_text']) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <a href="<?= e(BASE_URL) ?>/student/results.php?id=<?= (int) $latest['id'] ?>"
                           class="btn btn-sm btn-outline-primary mt-3">View full results</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="text-center mt-4">
        <a href="<?= e(BASE_URL) ?>/student/questionnaire.php" class="btn btn-primary">
            <i class="fa-solid fa-rotate-right me-1"></i> Take a New Assessment
        </a>
    </div>

    <?php
    $pageScripts = '<script>
        renderTrendChart("trendChart", '
        . json_encode($trendLabels) . ', '
        . json_encode($trendScores) . ');
    </script>';
    ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
