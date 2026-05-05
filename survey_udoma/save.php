<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$questions = getQuestions($pdo);
$token = hash('sha256', $_SERVER['REMOTE_ADDR'] . $_SERVER['HTTP_USER_AGENT'] . 'secret_salt');

$stmt = $pdo->prepare("SELECT COUNT(*) FROM answers WHERE respondent_token = ?");
$stmt->execute([$token]);
if ($stmt->fetchColumn() > 0) {
    header("Location: index.php?already_voted=1");
    exit;
}

foreach ($questions as $q) {
    $qid = $q['id'];
    $answer = trim($_POST['q' . $qid] ?? '');
    if ($answer !== '') {
        $stmt = $pdo->prepare("INSERT INTO answers (question_id, answer_value, respondent_token) VALUES (?, ?, ?)");
        $stmt->execute([$qid, $answer, $token]);
    }
}

header("Location: index.php?success=1");
exit;
?>