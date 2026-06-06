<?php
/**
 * PCRAS - Submit Assessment (Risk Scoring + Recommendation Engine)
 * Processes the questionnaire, calculates a weighted score, stores the
 * assessment, responses and generated recommendations, then redirects to
 * the results page.
 */
require_once __DIR__ . '/../includes/functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/student/questionnaire.php');
}
verify_csrf();

$answers = $_POST['q'] ?? [];
if (!is_array($answers) || empty($answers)) {
    set_flash('danger', 'No answers were submitted. Please complete the questionnaire.');
    redirect(BASE_URL . '/student/questionnaire.php');
}

// Load all questions and valid choices to validate and score the submission.
$validChoices = []; // choiceId => ['question_id'=>.., 'score'=>..]
$questionMap  = []; // questionId => ['category'=>.., 'question_text'=>.., 'weight'=>..]
$res = $conn->query(
    'SELECT q.id AS qid, q.category, q.question_text, q.weight,
            c.id AS cid, c.score
     FROM questions q JOIN choices c ON c.question_id = q.id'
);
while ($row = $res->fetch_assoc()) {
    $questionMap[(int) $row['qid']] = [
        'category'      => $row['category'],
        'question_text' => $row['question_text'],
        'weight'        => (int) $row['weight'],
    ];
    $validChoices[(int) $row['cid']] = [
        'question_id' => (int) $row['qid'],
        'score'       => (int) $row['score'],
    ];
}

// Require every question to be answered.
if (count($answers) < count($questionMap)) {
    set_flash('danger', 'Please answer all questions before submitting.');
    redirect(BASE_URL . '/student/questionnaire.php');
}

// Validate answers and compute the weighted total score.
$totalScore = 0;
$responses  = [];           // for the responses table
$answered   = [];           // for the recommendation engine

foreach ($answers as $qid => $choiceId) {
    $qid      = (int) $qid;
    $choiceId = (int) $choiceId;

    // Reject answers that do not map to a valid choice for that question.
    if (!isset($validChoices[$choiceId]) || $validChoices[$choiceId]['question_id'] !== $qid) {
        set_flash('danger', 'An invalid answer was detected. Please try again.');
        redirect(BASE_URL . '/student/questionnaire.php');
    }

    $weight = $questionMap[$qid]['weight'] ?: 1;
    $score  = $validChoices[$choiceId]['score'] * $weight;
    $totalScore += $score;

    $responses[] = [
        'question_id'     => $qid,
        'selected_option' => $choiceId,
        'score'           => $score,
    ];
    $answered[] = [
        'question' => $questionMap[$qid] + ['id' => $qid],
        'score'    => $score,
    ];
}

$riskLevel = calculate_risk_level($totalScore);
$userId    = current_user_id();

// Persist everything inside a transaction for consistency.
$conn->begin_transaction();
try {
    // 1. Assessment
    $stmt = $conn->prepare(
        'INSERT INTO assessments (user_id, total_score, risk_level) VALUES (?, ?, ?)'
    );
    $stmt->bind_param('iis', $userId, $totalScore, $riskLevel);
    $stmt->execute();
    $assessmentId = $stmt->insert_id;
    $stmt->close();

    // 2. Responses
    $stmt = $conn->prepare(
        'INSERT INTO responses (assessment_id, question_id, selected_option, score)
         VALUES (?, ?, ?, ?)'
    );
    foreach ($responses as $r) {
        $stmt->bind_param('iiii', $assessmentId, $r['question_id'], $r['selected_option'], $r['score']);
        $stmt->execute();
    }
    $stmt->close();

    // 3. Recommendations (rule-based engine)
    $recoIds = build_recommendations($conn, $riskLevel, $answered);
    if (!empty($recoIds)) {
        $stmt = $conn->prepare(
            'INSERT INTO user_recommendations (assessment_id, recommendation_id) VALUES (?, ?)'
        );
        foreach ($recoIds as $rid) {
            $stmt->bind_param('ii', $assessmentId, $rid);
            $stmt->execute();
        }
        $stmt->close();
    }

    $conn->commit();
} catch (Throwable $ex) {
    $conn->rollback();
    set_flash('danger', 'Something went wrong while saving your assessment. Please try again.');
    redirect(BASE_URL . '/student/questionnaire.php');
}

log_action($userId, "Completed assessment #$assessmentId (score $totalScore, $riskLevel risk)");
set_flash('success', 'Your assessment has been submitted successfully.');
redirect(BASE_URL . '/student/results.php?id=' . $assessmentId);
