<?php
require_once 'config.php';
$surveys = getActiveSurveys($pdo);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Опросы магазинов "У дома"</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <div class="logo">
                <div class="logo-icon">🏠</div>
                <div>
                    <h1>Магазины «У дома»</h1>
                    <p>Помогите нам стать лучше</p>
                </div>
            </div>
            <div class="header-links">
                <a href="admin.php" class="admin-link">🔐 Вход для администратора</a>
            </div>
        </div>
    </div>
    <div class="container">
        <div class="card">
            <h2>Доступные опросы</h2>
            <?php if (empty($surveys)): ?>
                <p>Нет активных опросов.</p>
            <?php else: ?>
                <?php foreach ($surveys as $s): ?>
                    <div style="border:1px solid #ddd; padding:15px; margin-bottom:15px; border-radius:10px;">
                        <h3><?= htmlspecialchars($s['title']) ?></h3>
                        <p><?= nl2br(htmlspecialchars($s['description'])) ?></p>
                        <a href="survey.php?id=<?= $s['id'] ?>" class="btn">Пройти опрос</a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    <div class="footer">
        <p>© 2026 Магазины «У дома» — опросы для улучшения сервиса</p>
    </div>
</body>
</html>