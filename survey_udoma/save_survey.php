<?php
require_once 'config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}
$survey_id = (int)$_POST['survey_id'];
$survey = getSurveyById($pdo, $survey_id);
if (!$survey) die("Опрос не найден");

$questions = getQuestionsBySurvey($pdo, $survey_id);
$token = hash('sha256', $_SERVER['REMOTE_ADDR'] . $_SERVER['HTTP_USER_AGENT'] . 'secret_salt');
if (hasUserVoted($pdo, $survey_id, $token)) {
    header("Location: survey.php?id=$survey_id&already=1");
    exit;
}
foreach ($questions as $q) {
    $qid = $q['id'];
    $answer = trim($_POST['q' . $qid] ?? '');
    if ($answer !== '') {
        $stmt = $pdo->prepare("INSERT INTO answers (survey_id, question_id, answer_value, respondent_token) VALUES (?, ?, ?, ?)");
        $stmt->execute([$survey_id, $qid, $answer, $token]);
    }
}
header("Location: survey.php?id=$survey_id&success=1");
exit;
?>