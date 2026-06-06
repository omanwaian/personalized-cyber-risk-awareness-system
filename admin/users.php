<?php
/**
 * PCRAS - Admin: Manage Users
 * Lists all users with their latest risk level and assessment count. Admins
 * may delete student accounts.
 */
require_once __DIR__ . '/../includes/functions.php';
require_admin();

// Handle delete action.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verify_csrf();
    $deleteId = (int) ($_POST['user_id'] ?? 0);
    if ($deleteId === current_user_id()) {
        set_flash('danger', 'You cannot delete your own account.');
    } elseif ($deleteId > 0) {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'student'");
        $stmt->bind_param('i', $deleteId);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();
        if ($affected > 0) {
            log_action(current_user_id(), "Deleted user #$deleteId");
            set_flash('success', 'User deleted successfully.');
        } else {
            set_flash('warning', 'User not found or cannot be deleted.');
        }
    }
    redirect(BASE_URL . '/admin/users.php');
}

// Search filter.
$search = clean_input($_GET['q'] ?? '');

$sql = "SELECT u.id, u.fullname, u.email, u.role, u.created_at,
               COUNT(a.id) AS assessments,
               (SELECT risk_level FROM assessments a2
                WHERE a2.user_id = u.id ORDER BY assessment_date DESC LIMIT 1) AS latest_risk
        FROM users u
        LEFT JOIN assessments a ON a.user_id = u.id";
$params = [];
$types  = '';
if ($search !== '') {
    $sql .= ' WHERE u.fullname LIKE ? OR u.email LIKE ?';
    $like = '%' . $search . '%';
    $params = [$like, $like];
    $types  = 'ss';
}
$sql .= ' GROUP BY u.id ORDER BY u.created_at DESC';

$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$users = $stmt->get_result();

$pageTitle = 'Manage Users';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <h1 class="h3 fw-bold mb-0">Users</h1>
    <form class="d-flex" method="get" action="">
        <input type="search" class="form-control form-control-sm me-2" name="q"
               placeholder="Search name or email" value="<?= e($search) ?>">
        <button class="btn btn-sm btn-outline-primary">Search</button>
    </form>
</div>

<div class="card">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Assessments</th>
                        <th>Latest Risk</th>
                        <th>Joined</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($users->num_rows === 0): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No users found.</td></tr>
                <?php else: while ($u = $users->fetch_assoc()): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($u['fullname']) ?></td>
                        <td class="small"><?= e($u['email']) ?></td>
                        <td>
                            <span class="badge bg-<?= $u['role'] === 'admin' ? 'dark' : 'secondary' ?>">
                                <?= e($u['role']) ?></span>
                        </td>
                        <td><?= (int) $u['assessments'] ?></td>
                        <td>
                            <?php if ($u['latest_risk']): ?>
                                <span class="badge bg-<?= e(risk_color($u['latest_risk'])) ?>">
                                    <?= e($u['latest_risk']) ?></span>
                            <?php else: ?>
                                <span class="text-muted small">&mdash;</span>
                            <?php endif; ?>
                        </td>
                        <td class="small text-muted"><?= e(format_date($u['created_at'], 'd M Y')) ?></td>
                        <td class="text-end">
                            <?php if ($u['role'] !== 'admin'): ?>
                                <form method="post" action="" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger"
                                            data-confirm="Delete this user and all their assessments?">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted small">&mdash;</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php $stmt->close(); require_once __DIR__ . '/../includes/footer.php'; ?>
