<?php
require_once 'config.php';
$survey_id = (int)$_GET['id'];
$survey = getSurveyById($pdo, $survey_id);
if (!$survey || !$survey['is_active']) die("Опрос не найден или неактивен.");

$questions = getQuestionsBySurvey($pdo, $survey_id);
$token = hash('sha256', $_SERVER['REMOTE_ADDR'] . $_SERVER['HTTP_USER_AGENT'] . 'secret_salt');
$already_voted = hasUserVoted($pdo, $survey_id, $token);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($survey['title']) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <h1>Магазины «У дома»</h1>
            <p><a href="index.php" class="admin-link" style="background:rgba(255,255,255,0.2); padding:5px 10px; border-radius:20px; text-decoration:none; color:white;">← Вернуться ко всем опросам</a></p>
        </div>
    </div>
    <div class="container">
        <div class="card">
            <h2><?= htmlspecialchars($survey['title']) ?></h2>
            <p><?= nl2br(htmlspecialchars($survey['description'])) ?></p>

            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    ✅ Спасибо! Ваши ответы сохранены.
                    <br><br>
                    <a href="index.php" class="btn" style="background:#6c757d;">Вернуться на главную</a>
                </div>
            <?php elseif ($already_voted): ?>
                <div class="alert alert-info">
                    Вы уже проходили этот опрос. Спасибо!
                    <br><br>
                    <a href="index.php" class="btn" style="background:#6c757d;">Вернуться на главную</a>
                </div>
            <?php else: ?>
                <form action="save_survey.php" method="POST">
                    <input type="hidden" name="survey_id" value="<?= $survey_id ?>">
                    <?php foreach ($questions as $q): 
                        $type = $q['question_type'];
                        $options = json_decode($q['options_json'], true);
                    ?>
                        <div class="question">
                            <label><?= htmlspecialchars($q['question_text']) ?></label>
                            <?php if ($type == 'radio' && $options): ?>
                                <div class="radio-group">
                                    <?php foreach ($options as $opt): ?>
                                        <label><input type="radio" name="q<?= $q['id'] ?>" value="<?= htmlspecialchars($opt) ?>" required> <?= htmlspecialchars($opt) ?></label>
                                    <?php endforeach; ?>
                                </div>
                            <?php elseif ($type == 'rating'): ?>
                                <select name="q<?= $q['id'] ?>" required>
                                    <option value="">Выберите оценку</option>
                                    <?php for ($i=1; $i<=5; $i++): ?>
                                        <option value="<?= $i ?>"><?= str_repeat('★', $i) ?></option>
                                    <?php endfor; ?>
                                </select>
                            <?php elseif ($type == 'textarea'): ?>
                                <textarea name="q<?= $q['id'] ?>" rows="3" placeholder="Ваш ответ..."></textarea>
                            <?php elseif ($type == 'select' && $options): ?>
                                <select name="q<?= $q['id'] ?>" required>
                                    <option value="">-- выберите --</option>
                                    <?php foreach ($options as $opt): ?>
                                        <option value="<?= htmlspecialchars($opt) ?>"><?= htmlspecialchars($opt) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    <button type="submit" class="btn">Отправить</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>