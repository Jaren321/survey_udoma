<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: admin.php");
    exit;
}

$survey_id = (int)$_GET['survey_id'];
$survey = getSurveyById($pdo, $survey_id);
if (!$survey) die("Опрос не найден");

// Обработка POST-запросов
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_question'])) {
        $text = trim($_POST['question_text']);
        $type = $_POST['question_type'];
        $options = ($type == 'radio' || $type == 'select') ? json_encode(array_map('trim', explode("\n", $_POST['options_json']))) : null;
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $stmt = $pdo->prepare("INSERT INTO questions (survey_id, question_text, question_type, options_json, is_active) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$survey_id, $text, $type, $options, $is_active]);
        header("Location: manage_questions.php?survey_id=$survey_id");
        exit;
    } elseif (isset($_POST['edit_question'])) {
        $qid = (int)$_POST['question_id'];
        $text = trim($_POST['question_text']);
        $type = $_POST['question_type'];
        $options = ($type == 'radio' || $type == 'select') ? json_encode(array_map('trim', explode("\n", $_POST['options_json']))) : null;
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $stmt = $pdo->prepare("UPDATE questions SET question_text=?, question_type=?, options_json=?, is_active=? WHERE id=?");
        $stmt->execute([$text, $type, $options, $is_active, $qid]);
        header("Location: manage_questions.php?survey_id=$survey_id");
        exit;
    } elseif (isset($_POST['delete_question'])) {
        $qid = (int)$_POST['question_id'];
        $stmt = $pdo->prepare("DELETE FROM questions WHERE id = ?");
        $stmt->execute([$qid]);
        header("Location: manage_questions.php?survey_id=$survey_id");
        exit;
    }
}

// Получение списка вопросов
$stmt = $pdo->prepare("SELECT * FROM questions WHERE survey_id = ? ORDER BY id");
$stmt->execute([$survey_id]);
$questions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Вопросы опроса: <?= htmlspecialchars($survey['title']) ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        .question-item { background:#f8f9fa; margin-bottom:15px; padding:15px; border-radius:8px; }
        .badge { background:#28a745; color:white; padding:2px 8px; border-radius:12px; font-size:0.8rem; margin-left:10px; }
        .btn-sm { padding:4px 8px; font-size:0.8rem; margin-left:5px; }
        .form-group { margin-bottom:15px; }
    </style>
</head>
<body>
<div class="admin-container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h1 style="margin: 0;">Вопросы опроса «<?= htmlspecialchars($survey['title']) ?>»</h1>
        <div>
            <a href="admin.php" class="btn" style="background:#6c757d;">← К опросам</a>
            <a href="logout.php" class="btn btn-danger">Выйти</a>
        </div>
    </div>

    <!-- Форма добавления вопроса -->
    <div class="card">
        <h3>➕ Добавить вопрос</h3>
        <form method="POST">
            <input type="hidden" name="add_question" value="1">
            <div class="form-group">
                <label>Текст вопроса</label>
                <input type="text" name="question_text" required style="width:100%;">
            </div>
            <div class="form-group">
                <label>Тип вопроса</label>
                <select name="question_type" id="type_select" required>
                    <option value="radio">Radio (один вариант)</option>
                    <option value="select">Выпадающий список</option>
                    <option value="rating">Оценка 1-5</option>
                    <option value="textarea">Текстовое поле</option>
                </select>
            </div>
            <div class="form-group" id="options_div">
                <label>Варианты ответов (каждый с новой строки)</label>
                <textarea name="options_json" rows="3" placeholder="Вариант 1&#10;Вариант 2&#10;Вариант 3"></textarea>
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="is_active" checked> Активен</label>
            </div>
            <button type="submit" class="btn">Добавить вопрос</button>
        </form>
    </div>

    <h2>📋 Список вопросов</h2>
    <?php foreach ($questions as $q): ?>
        <div class="question-item">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap;">
                <div>
                    <strong><?= htmlspecialchars($q['question_text']) ?></strong>
                    <span class="badge"><?= $q['question_type'] ?></span>
                    <?php if (!$q['is_active']): ?>
                        <span class="badge" style="background:#6c757d;">Неактивен</span>
                    <?php endif; ?>
                </div>
                <div>
                    <!-- Кнопка для показа формы редактирования -->
                    <button onclick="toggleEdit(<?= $q['id'] ?>)" class="btn btn-sm">✏️ Редактировать</button>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Удалить вопрос? Все ответы на него будут удалены.')">
                        <input type="hidden" name="delete_question" value="1">
                        <input type="hidden" name="question_id" value="<?= $q['id'] ?>">
                        <button type="submit" class="btn btn-sm" style="background:#dc3545;">🗑️ Удалить</button>
                    </form>
                </div>
            </div>
            <!-- Скрытая форма редактирования -->
            <div id="edit-<?= $q['id'] ?>" style="display:none; margin-top:15px; border-top:1px solid #ddd; padding-top:15px;">
                <form method="POST">
                    <input type="hidden" name="edit_question" value="1">
                    <input type="hidden" name="question_id" value="<?= $q['id'] ?>">
                    <div class="form-group">
                        <label>Текст вопроса</label>
                        <input type="text" name="question_text" value="<?= htmlspecialchars($q['question_text']) ?>" required style="width:100%;">
                    </div>
                    <div class="form-group">
                        <label>Тип вопроса</label>
                        <select name="question_type" class="edit_type" data-id="<?= $q['id'] ?>">
                            <option value="radio" <?= $q['question_type']=='radio'?'selected':'' ?>>Radio</option>
                            <option value="select" <?= $q['question_type']=='select'?'selected':'' ?>>Select</option>
                            <option value="rating" <?= $q['question_type']=='rating'?'selected':'' ?>>Rating</option>
                            <option value="textarea" <?= $q['question_type']=='textarea'?'selected':'' ?>>Textarea</option>
                        </select>
                    </div>
                    <div class="form-group edit-options" id="edit-options-<?= $q['id'] ?>" style="<?= (in_array($q['question_type'], ['radio','select'])) ? 'display:block' : 'display:none' ?>">
                        <label>Варианты ответов (построчно)</label>
                        <textarea name="options_json" rows="3"><?php 
                            if ($q['options_json']) {
                                $opts = json_decode($q['options_json'], true);
                                echo htmlspecialchars(implode("\n", $opts));
                            }
                        ?></textarea>
                    </div>
                    <div class="form-group">
                        <label><input type="checkbox" name="is_active" <?= $q['is_active'] ? 'checked' : '' ?>> Активен</label>
                    </div>
                    <button type="submit" class="btn">Сохранить изменения</button>
                    <button type="button" onclick="toggleEdit(<?= $q['id'] ?>)" class="btn" style="background:#6c757d;">Отмена</button>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<script>
function toggleEdit(id) {
    var div = document.getElementById('edit-' + id);
    if (div.style.display === 'none') {
        div.style.display = 'block';
    } else {
        div.style.display = 'none';
    }
}
// Показать/скрыть поле вариантов при изменении типа
document.querySelectorAll('.edit_type').forEach(sel => {
    sel.addEventListener('change', function() {
        var id = this.dataset.id;
        var optionsDiv = document.getElementById('edit-options-' + id);
        if (this.value === 'radio' || this.value === 'select') {
            optionsDiv.style.display = 'block';
        } else {
            optionsDiv.style.display = 'none';
        }
    });
});
</script>
</body>
</html>