<?php
/**
 * PCRAS - Admin Dashboard
 * High-level statistics, risk distribution, monthly assessments and recent
 * activity for administrators.
 */
require_once __DIR__ . '/../includes/functions.php';
require_admin();

// --- Headline counts ---
$totalUsers       = (int) $conn->query("SELECT COUNT(*) c FROM users WHERE role='student'")->fetch_assoc()['c'];
$totalAssessments = (int) $conn->query('SELECT COUNT(*) c FROM assessments')->fetch_assoc()['c'];

// Risk distribution (based on each user's most recent assessment? -> here we
// count all assessments by level, which is simpler to explain in viva).
$riskCounts = ['Low' => 0, 'Medium' => 0, 'High' => 0];
$res = $conn->query('SELECT risk_level, COUNT(*) c FROM assessments GROUP BY risk_level');
while ($row = $res->fetch_assoc()) {
    $riskCounts[$row['risk_level']] = (int) $row['c'];
}

// Monthly assessments (last 6 months).
$monthLabels = [];
$monthValues = [];
$res = $conn->query(
    "SELECT DATE_FORMAT(assessment_date, '%Y-%m') ym,
            DATE_FORMAT(assessment_date, '%b %Y') label,
            COUNT(*) c
     FROM assessments
     WHERE assessment_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
     GROUP BY ym, label ORDER BY ym"
);
while ($row = $res->fetch_assoc()) {
    $monthLabels[] = $row['label'];
    $monthValues[] = (int) $row['c'];
}

// Question category risk analysis (average score contributed per category).
$catLabels = [];
$catValues = [];
$res = $conn->query(
    'SELECT q.category, ROUND(AVG(r.score), 1) avg_score
     FROM responses r JOIN questions q ON q.id = r.question_id
     GROUP BY q.category ORDER BY avg_score DESC'
);
while ($row = $res->fetch_assoc()) {
    $catLabels[] = $row['category'];
    $catValues[] = (float) $row['avg_score'];
}

// Recent users.
$recentUsers = [];
$res = $conn->query(
    "SELECT id, fullname, email, created_at FROM users
     WHERE role='student' ORDER BY created_at DESC LIMIT 5"
);
while ($row = $res->fetch_assoc()) { $recentUsers[] = $row; }

// Recent assessments.
$recentAssessments = [];
$res = $conn->query(
    'SELECT a.id, a.total_score, a.risk_level, a.assessment_date, u.fullname
     FROM assessments a JOIN users u ON u.id = a.user_id
     ORDER BY a.assessment_date DESC LIMIT 5'
);
while ($row = $res->fetch_assoc()) { $recentAssessments[] = $row; }

$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 fw-bold mb-1">Admin Dashboard</h1>
<p class="text-muted">System overview and analytics.</p>

<!-- Stat cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg">
        <div class="card stat-card bg-grad-primary">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div><div class="stat-value"><?= $totalUsers ?></div><div class="stat-label">Students</div></div>
                <i class="fa-solid fa-users stat-icon"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg">
        <div class="card stat-card bg-grad-dark">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div><div class="stat-value"><?= $totalAssessments ?></div><div class="stat-label">Assessments</div></div>
                <i class="fa-solid fa-clipboard-check stat-icon"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg">
        <div class="card stat-card bg-grad-success">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div><div class="stat-value"><?= $riskCounts['Low'] ?></div><div class="stat-label">Low Risk</div></div>
                <i class="fa-solid fa-shield-halved stat-icon"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg">
        <div class="card stat-card bg-grad-warning">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div><div class="stat-value"><?= $riskCounts['Medium'] ?></div><div class="stat-label">Medium Risk</div></div>
                <i class="fa-solid fa-triangle-exclamation stat-icon"></i>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg">
        <div class="card stat-card bg-grad-danger">
            <div class="card-body d-flex justify-content-between align-items-center">
                <div><div class="stat-value"><?= $riskCounts['High'] ?></div><div class="stat-label">High Risk</div></div>
                <i class="fa-solid fa-radiation stat-icon"></i>
            </div>
        </div>
    </div>
</div>

<!-- Charts -->
<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">Risk Distribution</div>
            <div class="card-body"><canvas id="riskChart" height="220"></canvas></div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header">Monthly Assessments (last 6 months)</div>
            <div class="card-body">
                <?php if (empty($monthValues)): ?>
                    <p class="text-muted text-center my-5">No assessment data yet.</p>
                <?php else: ?>
                    <canvas id="monthlyChart" height="110"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">Question Category Risk Analysis (avg score per answer)</div>
            <div class="card-body">
                <?php if (empty($catValues)): ?>
                    <p class="text-muted text-center my-5">No response data yet.</p>
                <?php else: ?>
                    <canvas id="categoryChart" height="90"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Recent activity -->
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between">
                <span>Recent Users</span>
                <a href="<?= e(BASE_URL) ?>/admin/users.php" class="small">View all</a>
            </div>
            <div class="card-body p-0">
                <table class="table mb-0 align-middle">
                    <tbody>
                    <?php if (empty($recentUsers)): ?>
                        <tr><td class="text-muted text-center py-3">No users yet.</td></tr>
                    <?php else: foreach ($recentUsers as $u): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($u['fullname']) ?></div>
                                <div class="small text-muted"><?= e($u['email']) ?></div>
                            </td>
                            <td class="text-end small text-muted"><?= e(format_date($u['created_at'], 'd M Y')) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between">
                <span>Recent Assessments</span>
                <a href="<?= e(BASE_URL) ?>/admin/assessments.php" class="small">View all</a>
            </div>
            <div class="card-body p-0">
                <table class="table mb-0 align-middle">
                    <tbody>
                    <?php if (empty($recentAssessments)): ?>
                        <tr><td class="text-muted text-center py-3">No assessments yet.</td></tr>
                    <?php else: foreach ($recentAssessments as $a): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($a['fullname']) ?></div>
                                <div class="small text-muted"><?= e(format_date($a['assessment_date'])) ?></div>
                            </td>
                            <td class="text-end">
                                <span class="badge bg-<?= e(risk_color($a['risk_level'])) ?>"><?= e($a['risk_level']) ?></span>
                                <span class="ms-1 fw-semibold"><?= (int) $a['total_score'] ?></span>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
$pageScripts = '<script>
    renderRiskDistribution("riskChart", '
        . json_encode(['low' => $riskCounts['Low'], 'medium' => $riskCounts['Medium'], 'high' => $riskCounts['High']]) . ');'
    . (empty($monthValues) ? '' :
        'renderBarChart("monthlyChart", ' . json_encode($monthLabels) . ', ' . json_encode($monthValues) . ', "Assessments", "#2563EB");')
    . (empty($catValues) ? '' :
        'renderBarChart("categoryChart", ' . json_encode($catLabels) . ', ' . json_encode($catValues) . ', "Avg score", "#DC2626");')
    . '</script>';

require_once __DIR__ . '/../includes/footer.php';
?>
