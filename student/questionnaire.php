<?php
/**
 * PCRAS - Cybersecurity Questionnaire
 * Displays all questions grouped by category for the logged-in student.
 */
require_once __DIR__ . '/../includes/functions.php';
require_login();

// Load all questions with their choices, grouped by category.
$questions = [];
$sql = 'SELECT q.id AS qid, q.category, q.question_text, q.weight,
               c.id AS cid, c.option_text, c.score
        FROM questions q
        JOIN choices c ON c.question_id = q.id
        ORDER BY q.category, q.id, c.score';
$res = $conn->query($sql);
while ($row = $res->fetch_assoc()) {
    $cat = $row['category'];
    $qid = (int) $row['qid'];
    if (!isset($questions[$cat][$qid])) {
        $questions[$cat][$qid] = [
            'question_text' => $row['question_text'],
            'weight'        => $row['weight'],
            'choices'       => [],
        ];
    }
    $questions[$cat][$qid]['choices'][] = [
        'id'          => (int) $row['cid'],
        'option_text' => $row['option_text'],
        'score'       => (int) $row['score'],
    ];
}

$pageTitle = 'Take Assessment';
require_once __DIR__ . '/../includes/header.php';

$catIcons = [
    'Password Security'    => 'fa-key',
    'Phishing Awareness'   => 'fa-fish',
    'Safe Browsing'        => 'fa-globe',
    'Software Updates'     => 'fa-arrows-rotate',
    'Social Media Security'=> 'fa-share-nodes',
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 fw-bold mb-0">Cybersecurity Self-Assessment</h1>
        <p class="text-muted mb-0">Answer honestly. There are no right or wrong answers &mdash;
            only your real habits.</p>
    </div>
</div>

<!-- Progress bar (sticky) -->
<div class="card mb-4 sticky-top" style="top:70px;z-index:1010;">
    <div class="card-body py-2">
        <div class="progress" style="height:24px;">
            <div id="quizProgress" class="progress-bar bg-grad-primary fw-semibold"
                 role="progressbar" style="width:0%" aria-valuemin="0" aria-valuemax="100">0 answered</div>
        </div>
    </div>
</div>

<?php if (empty($questions)): ?>
    <div class="alert alert-warning">No questions are configured yet. Please contact the administrator.</div>
<?php else: ?>
<form method="post" action="<?= e(BASE_URL) ?>/student/submit_assessment.php" id="questionnaireForm">
    <?= csrf_field() ?>
    <?php $qNumber = 0; foreach ($questions as $category => $catQuestions): ?>
        <div class="d-flex align-items-center mb-3 mt-4">
            <i class="fa-solid <?= e($catIcons[$category] ?? 'fa-shield') ?> fa-lg text-primary me-2"></i>
            <h2 class="h5 fw-bold mb-0"><?= e($category) ?></h2>
        </div>

        <?php foreach ($catQuestions as $qid => $q): $qNumber++; ?>
            <div class="card question-card" data-question>
                <div class="card-body">
                    <p class="fw-semibold mb-3">
                        <span class="badge category-badge me-1">Q<?= $qNumber ?></span>
                        <?= e($q['question_text']) ?>
                    </p>
                    <?php foreach ($q['choices'] as $choice): ?>
                        <div class="form-check">
                            <input class="form-check-input" type="radio"
                                   name="q[<?= $qid ?>]"
                                   id="q<?= $qid ?>_c<?= $choice['id'] ?>"
                                   value="<?= $choice['id'] ?>" required>
                            <label class="form-check-label w-100" for="q<?= $qid ?>_c<?= $choice['id'] ?>">
                                <?= e($choice['option_text']) ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endforeach; ?>

    <div class="d-grid d-md-flex justify-content-md-end my-4">
        <button type="submit" class="btn btn-primary btn-lg fw-semibold">
            <i class="fa-solid fa-paper-plane me-1"></i> Submit &amp; View My Risk Score
        </button>
    </div>
</form>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
