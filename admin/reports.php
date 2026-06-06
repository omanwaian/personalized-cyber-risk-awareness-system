<?php
/**
 * PCRAS - Admin: Reports
 * Generates assessment, risk-distribution, user and system-usage reports.
 * Supports CSV export and a print-friendly view (print -> Save as PDF).
 */
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$report = $_GET['report'] ?? 'assessments';
$export = $_GET['export'] ?? '';
$validReports = ['assessments', 'risk', 'users', 'usage'];
if (!in_array($report, $validReports, true)) {
    $report = 'assessments';
}

/**
 * Fetch the rows + headers for the requested report.
 */
function get_report_data(mysqli $conn, string $report): array
{
    switch ($report) {
        case 'risk':
            $headers = ['Risk Level', 'Number of Assessments'];
            $rows = [];
            $res = $conn->query("SELECT risk_level, COUNT(*) c FROM assessments
                                 GROUP BY risk_level ORDER BY FIELD(risk_level,'Low','Medium','High')");
            while ($r = $res->fetch_assoc()) { $rows[] = [$r['risk_level'], $r['c']]; }
            return ['title' => 'Risk Distribution Report', 'headers' => $headers, 'rows' => $rows];

        case 'users':
            $headers = ['ID', 'Full Name', 'Email', 'Role', 'Assessments', 'Joined'];
            $rows = [];
            $res = $conn->query(
                "SELECT u.id, u.fullname, u.email, u.role, COUNT(a.id) c, u.created_at
                 FROM users u LEFT JOIN assessments a ON a.user_id = u.id
                 GROUP BY u.id ORDER BY u.created_at DESC"
            );
            while ($r = $res->fetch_assoc()) {
                $rows[] = [$r['id'], $r['fullname'], $r['email'], $r['role'], $r['c'],
                           date('Y-m-d', strtotime($r['created_at']))];
            }
            return ['title' => 'User Report', 'headers' => $headers, 'rows' => $rows];

        case 'usage':
            $headers = ['Metric', 'Value'];
            $rows = [];
            $users   = $conn->query("SELECT COUNT(*) c FROM users WHERE role='student'")->fetch_assoc()['c'];
            $admins  = $conn->query("SELECT COUNT(*) c FROM users WHERE role='admin'")->fetch_assoc()['c'];
            $assess  = $conn->query('SELECT COUNT(*) c FROM assessments')->fetch_assoc()['c'];
            $avg     = $conn->query('SELECT ROUND(AVG(total_score),1) a FROM assessments')->fetch_assoc()['a'] ?? 0;
            $logs    = $conn->query('SELECT COUNT(*) c FROM audit_logs')->fetch_assoc()['c'];
            $rows = [
                ['Total Students', $users],
                ['Total Admins', $admins],
                ['Total Assessments', $assess],
                ['Average Risk Score', $avg],
                ['Audit Log Entries', $logs],
            ];
            return ['title' => 'System Usage Report', 'headers' => $headers, 'rows' => $rows];

        case 'assessments':
        default:
            $headers = ['ID', 'User', 'Email', 'Score', 'Risk Level', 'Date'];
            $rows = [];
            $res = $conn->query(
                'SELECT a.id, u.fullname, u.email, a.total_score, a.risk_level, a.assessment_date
                 FROM assessments a JOIN users u ON u.id = a.user_id
                 ORDER BY a.assessment_date DESC'
            );
            while ($r = $res->fetch_assoc()) {
                $rows[] = [$r['id'], $r['fullname'], $r['email'], $r['total_score'],
                           $r['risk_level'], date('Y-m-d H:i', strtotime($r['assessment_date']))];
            }
            return ['title' => 'Assessment Report', 'headers' => $headers, 'rows' => $rows];
    }
}

$data = get_report_data($conn, $report);

/* ---- CSV export --------------------------------------------------------- */
if ($export === 'csv') {
    $filename = 'pcras_' . $report . '_report_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fputcsv($out, $data['headers']);
    foreach ($data['rows'] as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    log_action(current_user_id(), "Exported $report report (CSV)");
    exit;
}

$pageTitle = 'Reports';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <h1 class="h3 fw-bold mb-0">Reports</h1>
    <div class="no-print">
        <a href="?report=<?= e($report) ?>&export=csv" class="btn btn-sm btn-success">
            <i class="fa-solid fa-file-csv me-1"></i> Export CSV</a>
        <button onclick="window.print()" class="btn btn-sm btn-outline-secondary">
            <i class="fa-solid fa-print me-1"></i> Print / PDF</button>
    </div>
</div>

<ul class="nav nav-pills mb-3 no-print">
    <li class="nav-item"><a class="nav-link <?= $report === 'assessments' ? 'active' : '' ?>" href="?report=assessments">Assessments</a></li>
    <li class="nav-item"><a class="nav-link <?= $report === 'risk' ? 'active' : '' ?>" href="?report=risk">Risk Distribution</a></li>
    <li class="nav-item"><a class="nav-link <?= $report === 'users' ? 'active' : '' ?>" href="?report=users">Users</a></li>
    <li class="nav-item"><a class="nav-link <?= $report === 'usage' ? 'active' : '' ?>" href="?report=usage">System Usage</a></li>
</ul>

<div class="card">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 fw-bold mb-0"><?= e($data['title']) ?></h2>
            <span class="small text-muted">Generated <?= e(date('d M Y, H:i')) ?></span>
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-bordered align-middle mb-0">
                <thead>
                    <tr>
                        <?php foreach ($data['headers'] as $h): ?>
                            <th><?= e($h) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($data['rows'])): ?>
                    <tr><td colspan="<?= count($data['headers']) ?>" class="text-center text-muted py-3">No data.</td></tr>
                <?php else: foreach ($data['rows'] as $row): ?>
                    <tr><?php foreach ($row as $cell): ?><td><?= e($cell) ?></td><?php endforeach; ?></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <p class="small text-muted mt-3 mb-0"><?= count($data['rows']) ?> record(s).</p>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
