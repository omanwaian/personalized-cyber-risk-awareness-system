<?php
/**
 * PCRAS - Admin: Manage Recommendations
 * Add, edit and delete the recommendation rules used by the engine.
 */
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$levels = ['Low', 'Medium', 'High', 'Category'];
$categories = [
    'Password Security', 'Phishing Awareness', 'Safe Browsing',
    'Software Updates', 'Social Media Security',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $rid = (int) ($_POST['rec_id'] ?? 0);
        if ($rid > 0) {
            $stmt = $conn->prepare('DELETE FROM recommendations WHERE id = ?');
            $stmt->bind_param('i', $rid);
            $stmt->execute();
            $stmt->close();
            log_action(current_user_id(), "Deleted recommendation #$rid");
            set_flash('success', 'Recommendation deleted.');
        }
        redirect(BASE_URL . '/admin/recommendations.php');
    }

    if ($action === 'save') {
        $rid       = (int) ($_POST['rec_id'] ?? 0);
        $level     = $_POST['risk_level'] ?? '';
        $category  = clean_input($_POST['category'] ?? '');
        $trigger   = clean_input($_POST['trigger_keyword'] ?? '');
        $text      = clean_input($_POST['recommendation_text'] ?? '');

        if (!in_array($level, $levels, true)) { $errors[] = 'Choose a valid risk level / type.'; }
        if ($text === '') { $errors[] = 'Recommendation text is required.'; }

        // Category-type recommendations should specify a category.
        $categoryVal = ($level === 'Category' && $category !== '') ? $category : null;
        $triggerVal  = ($level === 'Category' && $trigger !== '') ? $trigger : null;

        if (empty($errors)) {
            if ($rid > 0) {
                $stmt = $conn->prepare('UPDATE recommendations SET risk_level=?, category=?, trigger_keyword=?, recommendation_text=? WHERE id=?');
                $stmt->bind_param('ssssi', $level, $categoryVal, $triggerVal, $text, $rid);
            } else {
                $stmt = $conn->prepare('INSERT INTO recommendations (risk_level, category, trigger_keyword, recommendation_text) VALUES (?,?,?,?)');
                $stmt->bind_param('ssss', $level, $categoryVal, $triggerVal, $text);
            }
            $stmt->execute();
            $stmt->close();
            log_action(current_user_id(), 'Saved a recommendation');
            set_flash('success', 'Recommendation saved.');
            redirect(BASE_URL . '/admin/recommendations.php');
        }
    }
}

// Load for edit.
$edit = null;
$editId = (int) ($_GET['edit'] ?? 0);
if ($editId > 0) {
    $stmt = $conn->prepare('SELECT * FROM recommendations WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// List all.
$recos = [];
$res = $conn->query('SELECT * FROM recommendations ORDER BY FIELD(risk_level,"High","Medium","Low","Category"), category');
while ($row = $res->fetch_assoc()) { $recos[] = $row; }

$pageTitle = 'Manage Recommendations';
require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 fw-bold mb-3">Manage Recommendations</h1>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger"><ul class="mb-0 ps-3">
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><?= $edit ? 'Edit Recommendation' : 'Add Recommendation' ?></div>
            <div class="card-body">
                <form method="post" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="rec_id" value="<?= (int) ($edit['id'] ?? 0) ?>">

                    <div class="mb-3">
                        <label class="form-label">Type / Risk level</label>
                        <select name="risk_level" class="form-select" required>
                            <?php foreach ($levels as $lv): ?>
                                <option value="<?= e($lv) ?>" <?= ($edit['risk_level'] ?? '') === $lv ? 'selected' : '' ?>>
                                    <?= $lv === 'Category' ? 'Category (rule-based trigger)' : $lv . ' risk (general)' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Category <span class="text-muted small">(for Category type)</span></label>
                        <select name="category" class="form-select">
                            <option value="">-- none --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= e($cat) ?>" <?= ($edit['category'] ?? '') === $cat ? 'selected' : '' ?>>
                                    <?= e($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Trigger keyword <span class="text-muted small">(for Category type)</span></label>
                        <input type="text" name="trigger_keyword" class="form-control"
                               value="<?= e($edit['trigger_keyword'] ?? '') ?>"
                               placeholder="e.g. mfa, password_reuse, public_wifi">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Recommendation text</label>
                        <textarea name="recommendation_text" class="form-control" rows="3" required><?= e($edit['recommendation_text'] ?? '') ?></textarea>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-primary flex-grow-1"><?= $edit ? 'Update' : 'Add' ?></button>
                        <?php if ($edit): ?>
                            <a href="<?= e(BASE_URL) ?>/admin/recommendations.php" class="btn btn-outline-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">All Recommendations (<?= count($recos) ?>)</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th>Type</th><th>Trigger</th><th>Text</th><th class="text-end">Action</th></tr></thead>
                        <tbody>
                        <?php foreach ($recos as $r): ?>
                            <tr>
                                <td class="small">
                                    <span class="badge bg-<?= $r['risk_level'] === 'Category' ? 'primary' : risk_color($r['risk_level']) ?>">
                                        <?= e($r['risk_level']) ?></span>
                                    <?php if ($r['category']): ?><div class="text-muted"><?= e($r['category']) ?></div><?php endif; ?>
                                </td>
                                <td class="small"><code><?= e($r['trigger_keyword'] ?? '-') ?></code></td>
                                <td class="small"><?= e($r['recommendation_text']) ?></td>
                                <td class="text-end text-nowrap">
                                    <a href="?edit=<?= (int) $r['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-pen"></i></a>
                                    <form method="post" action="" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="rec_id" value="<?= (int) $r['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger" data-confirm="Delete this recommendation?">
                                            <i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
