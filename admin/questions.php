<?php
/**
 * PCRAS - Admin: Manage Questions
 * Add, edit and delete questionnaire questions together with their choices.
 */
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$categories = [
    'Password Security', 'Phishing Awareness', 'Safe Browsing',
    'Software Updates', 'Social Media Security',
];
$errors = [];

/* ---- Handle POST actions ------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $qid = (int) ($_POST['question_id'] ?? 0);
        if ($qid > 0) {
            // choices cascade via FK ON DELETE CASCADE
            $stmt = $conn->prepare('DELETE FROM questions WHERE id = ?');
            $stmt->bind_param('i', $qid);
            $stmt->execute();
            $stmt->close();
            log_action(current_user_id(), "Deleted question #$qid");
            set_flash('success', 'Question deleted.');
        }
        redirect(BASE_URL . '/admin/questions.php');
    }

    if ($action === 'save') {
        $qid          = (int) ($_POST['question_id'] ?? 0);
        $category     = clean_input($_POST['category'] ?? '');
        $questionText = clean_input($_POST['question_text'] ?? '');
        $weight       = max(1, (int) ($_POST['weight'] ?? 1));
        $optTexts     = $_POST['option_text'] ?? [];
        $optScores    = $_POST['option_score'] ?? [];

        // Validation
        if (!in_array($category, $categories, true)) {
            $errors[] = 'Please select a valid category.';
        }
        if ($questionText === '') {
            $errors[] = 'Question text is required.';
        }
        $choices = [];
        foreach ($optTexts as $i => $text) {
            $text = clean_input($text);
            if ($text === '') { continue; }
            $choices[] = ['text' => $text, 'score' => max(0, (int) ($optScores[$i] ?? 0))];
        }
        if (count($choices) < 2) {
            $errors[] = 'Please provide at least two answer choices.';
        }

        if (empty($errors)) {
            $conn->begin_transaction();
            try {
                if ($qid > 0) {
                    // Update existing question and replace its choices.
                    $stmt = $conn->prepare('UPDATE questions SET category=?, question_text=?, weight=? WHERE id=?');
                    $stmt->bind_param('ssii', $category, $questionText, $weight, $qid);
                    $stmt->execute();
                    $stmt->close();

                    $stmt = $conn->prepare('DELETE FROM choices WHERE question_id = ?');
                    $stmt->bind_param('i', $qid);
                    $stmt->execute();
                    $stmt->close();
                } else {
                    $stmt = $conn->prepare('INSERT INTO questions (category, question_text, weight) VALUES (?,?,?)');
                    $stmt->bind_param('ssi', $category, $questionText, $weight);
                    $stmt->execute();
                    $qid = $stmt->insert_id;
                    $stmt->close();
                }

                $stmt = $conn->prepare('INSERT INTO choices (question_id, option_text, score) VALUES (?,?,?)');
                foreach ($choices as $c) {
                    $stmt->bind_param('isi', $qid, $c['text'], $c['score']);
                    $stmt->execute();
                }
                $stmt->close();

                $conn->commit();
                log_action(current_user_id(), "Saved question #$qid");
                set_flash('success', 'Question saved successfully.');
                redirect(BASE_URL . '/admin/questions.php');
            } catch (Throwable $ex) {
                $conn->rollback();
                $errors[] = 'Could not save the question. Please try again.';
            }
        }
    }
}

/* ---- Load question for editing (if requested) --------------------------- */
$editQuestion = null;
$editChoices  = [];
$editId = (int) ($_GET['edit'] ?? 0);
if ($editId > 0) {
    $stmt = $conn->prepare('SELECT * FROM questions WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $editQuestion = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($editQuestion) {
        $stmt = $conn->prepare('SELECT option_text, score FROM choices WHERE question_id = ? ORDER BY score');
        $stmt->bind_param('i', $editId);
        $stmt->execute();
        $cres = $stmt->get_result();
        while ($row = $cres->fetch_assoc()) { $editChoices[] = $row; }
        $stmt->close();
    }
}

/* ---- Load all questions for listing ------------------------------------- */
$allQuestions = [];
$res = $conn->query(
    'SELECT q.id, q.category, q.question_text, q.weight, COUNT(c.id) AS num_choices
     FROM questions q LEFT JOIN choices c ON c.question_id = q.id
     GROUP BY q.id ORDER BY q.category, q.id'
);
while ($row = $res->fetch_assoc()) { $allQuestions[] = $row; }

$pageTitle = 'Manage Questions';
require_once __DIR__ . '/../includes/header.php';

// Pre-fill at least 4 choice rows in the editor.
$choiceRows = $editChoices;
while (count($choiceRows) < 4) { $choiceRows[] = ['option_text' => '', 'score' => 0]; }
?>
<h1 class="h3 fw-bold mb-3">Manage Questions</h1>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger"><ul class="mb-0 ps-3">
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<div class="row g-4">
    <!-- Editor -->
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">
                <?= $editQuestion ? 'Edit Question #' . (int) $editQuestion['id'] : 'Add New Question' ?>
            </div>
            <div class="card-body">
                <form method="post" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="question_id" value="<?= (int) ($editQuestion['id'] ?? 0) ?>">

                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <select name="category" class="form-select" required>
                            <option value="">-- choose --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= e($cat) ?>"
                                    <?= ($editQuestion['category'] ?? '') === $cat ? 'selected' : '' ?>>
                                    <?= e($cat) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Question text</label>
                        <textarea name="question_text" class="form-control" rows="2" required><?= e($editQuestion['question_text'] ?? '') ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Weight</label>
                        <input type="number" name="weight" class="form-control" min="1" max="10"
                               value="<?= (int) ($editQuestion['weight'] ?? 1) ?>">
                        <div class="form-text">Multiplier applied to the chosen answer's score.</div>
                    </div>

                    <label class="form-label">Answer choices &amp; scores</label>
                    <p class="form-text mt-0">Score guide: 0 = Safe, 2 = Moderate, 5 = Risky, 10 = Critical.</p>
                    <?php foreach ($choiceRows as $c): ?>
                        <div class="input-group input-group-sm mb-2">
                            <input type="text" name="option_text[]" class="form-control"
                                   placeholder="Option text" value="<?= e($c['option_text']) ?>">
                            <input type="number" name="option_score[]" class="form-control" style="max-width:90px"
                                   min="0" max="100" placeholder="Score" value="<?= (int) $c['score'] ?>">
                        </div>
                    <?php endforeach; ?>

                    <div class="d-flex gap-2 mt-3">
                        <button class="btn btn-primary flex-grow-1"><?= $editQuestion ? 'Update' : 'Add' ?> Question</button>
                        <?php if ($editQuestion): ?>
                            <a href="<?= e(BASE_URL) ?>/admin/questions.php" class="btn btn-outline-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- List -->
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">All Questions (<?= count($allQuestions) ?>)</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr><th>Category</th><th>Question</th><th>Wt</th><th>Choices</th><th class="text-end">Action</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($allQuestions as $q): ?>
                            <tr>
                                <td class="small"><span class="badge category-badge"><?= e($q['category']) ?></span></td>
                                <td class="small"><?= e($q['question_text']) ?></td>
                                <td><?= (int) $q['weight'] ?></td>
                                <td><?= (int) $q['num_choices'] ?></td>
                                <td class="text-end text-nowrap">
                                    <a href="<?= e(BASE_URL) ?>/admin/questions.php?edit=<?= (int) $q['id'] ?>"
                                       class="btn btn-sm btn-outline-primary"><i class="fa-solid fa-pen"></i></a>
                                    <form method="post" action="" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="question_id" value="<?= (int) $q['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger"
                                                data-confirm="Delete this question?"><i class="fa-solid fa-trash"></i></button>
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
