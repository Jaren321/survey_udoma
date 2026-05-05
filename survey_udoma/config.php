<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$host = 'localhost';
$dbname = 'survey_udoma';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Ошибка подключения: " . $e->getMessage());
}

// Получить активные опросы
function getActiveSurveys($pdo) {
    $stmt = $pdo->query("SELECT * FROM surveys WHERE is_active = 1 ORDER BY created_at DESC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Получить опрос по ID
function getSurveyById($pdo, $survey_id) {
    $stmt = $pdo->prepare("SELECT * FROM surveys WHERE id = ?");
    $stmt->execute([$survey_id]);
    return $stmt->fetch();
}

// Получить вопросы опроса
function getQuestionsBySurvey($pdo, $survey_id) {
    $stmt = $pdo->prepare("SELECT * FROM questions WHERE survey_id = ? AND is_active = 1 ORDER BY id");
    $stmt->execute([$survey_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Проверка, проходил ли пользователь этот опрос
function hasUserVoted($pdo, $survey_id, $token) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM answers WHERE survey_id = ? AND respondent_token = ?");
    $stmt->execute([$survey_id, $token]);
    return $stmt->fetchColumn() > 0;
}
?>