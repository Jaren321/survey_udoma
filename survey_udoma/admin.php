<?php
session_start();
require_once 'config.php';
if (!isset($_SESSION['admin_logged_in'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();
        if ($admin && password_verify($password, $admin['password_hash'])) {
            $_SESSION['admin_logged_in'] = true;
            header("Location: admin.php");
            exit;
        } else $error = "Неверно";
    }
    ?>
    <!DOCTYPE html>
    <html>
    <head><title>Вход</title><link rel="stylesheet" href="style.css"></head>
    <body><div class="login-box"><h2>Вход</h2><?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?><form method="POST"><input type="text" name="username" placeholder="Логин"><input type="password" name="password" placeholder="Пароль"><button type="submit" name="login">Войти</button></form></div></body>
    </html>
    <?php exit;
}
// Добавление / редактирование опроса
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_survey'])) {
    $id = $_POST['id'] ?? 0;
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    if ($id) {
        $stmt = $pdo->prepare("UPDATE surveys SET title=?, description=?, is_active=? WHERE id=?");
        $stmt->execute([$title, $description, $is_active, $id]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO surveys (title, description, is_active) VALUES (?, ?, ?)");
        $stmt->execute([$title, $description, $is_active]);
    }
    header("Location: admin.php");
    exit;
}
// Удаление опроса
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM surveys WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: admin.php");
    exit;
}
// Очистка ответов для опроса
if (isset($_GET['clear'])) {
    $id = (int)$_GET['clear'];
    $stmt = $pdo->prepare("DELETE FROM answers WHERE survey_id = ?");
    $stmt->execute([$id]);
    header("Location: admin.php?cleared=1");
    exit;
}
$surveys = $pdo->query("SELECT * FROM surveys ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админ-панель опросов</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .survey-item {
            border: 1px solid #ddd;
            margin-bottom: 20px;
            padding: 15px;
            border-radius: 10px;
            background: #fff;
        }
        .survey-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 15px;
        }
        .survey-info {
            flex: 1;
            min-width: 200px;
        }
        .survey-buttons {
            flex-shrink: 0;
            white-space: nowrap;
            text-align: right;
        }
        .survey-buttons .btn-sm {
            margin-left: 5px;
        }
        @media (max-width: 768px) {
            .survey-header { flex-direction: column; }
            .survey-buttons { white-space: normal; text-align: left; }
            .survey-buttons .btn-sm { margin-left: 0; margin-right: 5px; margin-bottom: 5px; }
        }
    </style>
</head>
<body>
<div class="admin-container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap;">
        <h1 style="margin: 0;">Управление опросами</h1>
        <a href="logout.php" class="btn btn-danger">Выйти</a>
    </div>
    
    <?php if (isset($_GET['cleared'])): ?>
        <div class="alert alert-success">Ответы очищены.</div>
    <?php endif; ?>
    
    <!-- Форма добавления опроса -->
    <div class="card">
        <h3>➕ Добавить новый опрос</h3>
        <form method="POST">
            <input type="hidden" name="id" value="0">
            <div><label>Название</label><input type="text" name="title" required style="width:100%"></div>
            <div><label>Описание</label><textarea name="description" rows="3" style="width:100%"></textarea></div>
            <div><label><input type="checkbox" name="is_active" checked> Активен</label></div>
            <button type="submit" name="save_survey" class="btn">Создать опрос</button>
        </form>
    </div>

    <h2>Список опросов</h2>
    <?php foreach ($surveys as $s): ?>
        <div class="survey-item">
            <div class="survey-header">
                <div class="survey-info">
                    <strong><?= htmlspecialchars($s['title']) ?></strong>
                    <?php if (!$s['is_active']): ?> <span class="badge">Неактивен</span> <?php endif; ?>
                    <p style="margin-top:5px;"><?= nl2br(htmlspecialchars($s['description'])) ?></p>
                </div>
                <div class="survey-buttons">
                    <a href="?edit=<?= $s['id'] ?>" class="btn btn-sm">✏️ Редактировать</a>
                    <a href="manage_questions.php?survey_id=<?= $s['id'] ?>" class="btn btn-sm" style="background:#17a2b8;">📋 Вопросы</a>
                    <a href="export.php?survey_id=<?= $s['id'] ?>" class="btn btn-sm" style="background:#007bff;">📎 Экспорт</a>
                    <a href="?clear=<?= $s['id'] ?>" class="btn btn-sm" style="background:#ffc107;" onclick="return confirm('Удалить все ответы на этот опрос?')">🗑️ Очистить ответы</a>
                    <a href="?delete=<?= $s['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Удалить опрос со всеми вопросами и ответами?')">Удалить</a>
                </div>
            </div>
            <?php 
            // Форма редактирования (если нажали «Редактировать»)
            if (isset($_GET['edit']) && $_GET['edit'] == $s['id']): ?>
                <form method="POST" style="margin-top:15px; border-top:1px solid #ccc; padding-top:15px;">
                    <input type="hidden" name="id" value="<?= $s['id'] ?>">
                    <div><label>Название</label><input type="text" name="title" value="<?= htmlspecialchars($s['title']) ?>" required style="width:100%"></div>
                    <div><label>Описание</label><textarea name="description" rows="3" style="width:100%"><?= htmlspecialchars($s['description']) ?></textarea></div>
                    <div><label><input type="checkbox" name="is_active" <?= $s['is_active'] ? 'checked' : '' ?>> Активен</label></div>
                    <button type="submit" name="save_survey" class="btn">Сохранить изменения</button>
                    <a href="admin.php" class="btn" style="background:#6c757d;">Отмена</a>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
</body>
</html>