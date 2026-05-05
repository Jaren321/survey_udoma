<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin.php");
    exit;
}

$sql = "
    SELECT 
        q.question_text,
        a.answer_value,
        a.created_at,
        a.respondent_token
    FROM answers a
    JOIN questions q ON a.question_id = q.id
    ORDER BY a.id ASC
";
$stmt = $pdo->query($sql);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="survey_answers_'.date('Y-m-d').'.csv"');

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM для UTF-8 в Excel
fputcsv($output, ['Вопрос', 'Ответ', 'Дата и время', 'Токен респондента']);

foreach ($rows as $row) {
    fputcsv($output, [
        $row['question_text'],
        $row['answer_value'],
        $row['created_at'],
        $row['respondent_token']
    ]);
}
fclose($output);
exit;
?>