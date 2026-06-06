<?php
/**
 * PCRAS - Admin: Assessments
 * Browse all submitted assessments with filtering by risk level.
 */
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$filter = $_GET['risk'] ?? '';
$validFilters = ['Low', 'Medium', 'High'];

$sql = 'SELECT a.id, a.total_score, a.risk_level, a.assessment_date,
               u.fullname, u.email
        FROM assessments a JOIN users u ON u.id = a.user_id';
$params = [];
$types  = '';
if (in_array($filter, $validFilters, true)) {
    $sql .= ' WHERE a.risk_level = ?';
    $params[] = $filter;
    $types    = 's';
}
$sql .= ' ORDER BY a.assessment_date DESC';

$stmt = $conn->prepare($sql);
if ($types !== '') { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$assessments = $stmt->get_result();

$pageTitle = 'Assessments';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <h1 class="h3 fw-bold mb-0">All Assessments</h1>
    <div class="btn-group btn-group-sm" role="group">
        <a href="?" class="btn btn-outline-secondary <?= $filter === '' ? 'active' : '' ?>">All</a>
        <a href="?risk=Low" class="btn btn-outline-success <?= $filter === 'Low' ? 'active' : '' ?>">Low</a>
        <a href="?risk=Medium" class="btn btn-outline-warning <?= $filter === 'Medium' ? 'active' : '' ?>">Medium</a>
        <a href="?risk=High" class="btn btn-outline-danger <?= $filter === 'High' ? 'active' : '' ?>">High</a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th>#</th><th>User</th><th>Score</th><th>Risk</th><th>Date</th><th class="text-end">Action</th></tr>
                </thead>
                <tbody>
                <?php if ($assessments->num_rows === 0): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No assessments found.</td></tr>
                <?php else: while ($a = $assessments->fetch_assoc()): ?>
                    <tr>
                        <td><?= (int) $a['id'] ?></td>
                        <td>
                            <div class="fw-semibold"><?= e($a['fullname']) ?></div>
                            <div class="small text-muted"><?= e($a['email']) ?></div>
                        </td>
                        <td class="fw-semibold"><?= (int) $a['total_score'] ?></td>
                        <td><span class="badge bg-<?= e(risk_color($a['risk_level'])) ?>"><?= e($a['risk_level']) ?></span></td>
                        <td class="small text-muted"><?= e(format_date($a['assessment_date'])) ?></td>
                        <td class="text-end">
                            <a href="<?= e(BASE_URL) ?>/student/results.php?id=<?= (int) $a['id'] ?>"
                               class="btn btn-sm btn-outline-primary">View</a>
                        </td>
                    </tr>
                <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php $stmt->close(); require_once __DIR__ . '/../includes/footer.php'; ?>
