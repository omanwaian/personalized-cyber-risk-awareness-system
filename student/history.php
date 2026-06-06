<?php
/**
 * PCRAS - Assessment History
 * Lists all of the student's past assessments with score, level and date.
 */
require_once __DIR__ . '/../includes/functions.php';
require_login();
if (is_admin()) {
    redirect(BASE_URL . '/admin/dashboard.php');
}

$userId = current_user_id();

$assessments = [];
$stmt = $conn->prepare(
    'SELECT id, total_score, risk_level, assessment_date
     FROM assessments WHERE user_id = ? ORDER BY assessment_date DESC'
);
$stmt->bind_param('i', $userId);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) { $assessments[] = $row; }
$stmt->close();

$pageTitle = 'Assessment History';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 fw-bold mb-0">Assessment History</h1>
    <a href="<?= e(BASE_URL) ?>/student/questionnaire.php" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-plus me-1"></i> New Assessment
    </a>
</div>

<div class="card">
    <div class="card-body">
        <?php if (empty($assessments)): ?>
            <p class="text-muted text-center my-4 mb-0">
                You have not completed any assessments yet.
            </p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Date</th>
                            <th>Score</th>
                            <th>Risk Level</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($assessments as $i => $a): ?>
                            <tr>
                                <td><?= count($assessments) - $i ?></td>
                                <td><?= e(format_date($a['assessment_date'])) ?></td>
                                <td><span class="fw-semibold"><?= (int) $a['total_score'] ?></span></td>
                                <td><span class="badge bg-<?= e(risk_color($a['risk_level'])) ?>">
                                    <?= e($a['risk_level']) ?></span></td>
                                <td class="text-end">
                                    <a href="<?= e(BASE_URL) ?>/student/results.php?id=<?= (int) $a['id'] ?>"
                                       class="btn btn-sm btn-outline-primary">View</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
