<?php
/**
 * PCRAS - Admin: Statistics & Audit Log
 * Deeper analytics plus the most recent system audit log entries.
 */
require_once __DIR__ . '/../includes/functions.php';
require_admin();

// Score distribution buckets.
$buckets = [
    '0-30 (Low)'    => 0,
    '31-60 (Medium)'=> 0,
    '61+ (High)'    => 0,
];
$res = $conn->query('SELECT total_score FROM assessments');
while ($row = $res->fetch_assoc()) {
    $s = (int) $row['total_score'];
    if ($s <= RISK_LOW_MAX)        { $buckets['0-30 (Low)']++; }
    elseif ($s <= RISK_MEDIUM_MAX) { $buckets['31-60 (Medium)']++; }
    else                           { $buckets['61+ (High)']++; }
}

// Average score per category.
$catLabels = [];
$catValues = [];
$res = $conn->query(
    'SELECT q.category, ROUND(AVG(r.score),1) avg_score
     FROM responses r JOIN questions q ON q.id = r.question_id
     GROUP BY q.category ORDER BY avg_score DESC'
);
while ($row = $res->fetch_assoc()) {
    $catLabels[] = $row['category'];
    $catValues[] = (float) $row['avg_score'];
}

// Recent audit log.
$logs = [];
$res = $conn->query(
    'SELECT al.action, al.created_at, u.fullname
     FROM audit_logs al LEFT JOIN users u ON u.id = al.user_id
     ORDER BY al.created_at DESC LIMIT 25'
);
while ($row = $res->fetch_assoc()) { $logs[] = $row; }

$pageTitle = 'Statistics';
require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 fw-bold mb-3">Statistics &amp; Audit Log</h1>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Score Distribution</div>
            <div class="card-body"><canvas id="bucketChart" height="160"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Average Risk Contribution by Category</div>
            <div class="card-body">
                <?php if (empty($catValues)): ?>
                    <p class="text-muted text-center my-5">No data yet.</p>
                <?php else: ?>
                    <canvas id="catChart" height="160"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Recent System Activity (Audit Log)</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>User</th><th>Action</th><th>When</th></tr></thead>
                <tbody>
                <?php if (empty($logs)): ?>
                    <tr><td colspan="3" class="text-center text-muted py-3">No activity logged.</td></tr>
                <?php else: foreach ($logs as $log): ?>
                    <tr>
                        <td class="small"><?= e($log['fullname'] ?? 'System') ?></td>
                        <td class="small"><?= e($log['action']) ?></td>
                        <td class="small text-muted"><?= e(format_date($log['created_at'])) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$pageScripts = '<script>
    renderBarChart("bucketChart", '
        . json_encode(array_keys($buckets)) . ', '
        . json_encode(array_values($buckets)) . ', "Users", "#2563EB");'
    . (empty($catValues) ? '' :
        'renderBarChart("catChart", ' . json_encode($catLabels) . ', ' . json_encode($catValues) . ', "Avg score", "#DC2626");')
    . '</script>';
require_once __DIR__ . '/../includes/footer.php';
?>
