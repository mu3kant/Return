<?php
session_start();
// game-zone.php — интерактивные развивающие игры для детей
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Игровая зона — Город Детства</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body class="<?php include __DIR__ . '/inc/theme_class.php'; ?>">
    <?php include 'header.php'; ?>
    <main class="page-content">
        <div class="page-content-inner">
            <div class="content-card" style="text-align:center; padding: 60px 40px;">
                <div style="font-size: 4rem; margin-bottom: 20px;">🎮</div>
                <h1>Игровая зона</h1>
                <p style="color: var(--text-secondary); font-size: 1.1rem; max-width: 500px; margin: 0 auto 24px; font-weight: 600;">
                    Здесь скоро появятся интерактивные развивающие игры для детей!
                </p>
                <a href="/catalog" class="btn btn-orange" style="font-size:1.1rem;">🛍️ Перейти в каталог</a>
            </div>
        </div>
    </main>
    <?php include 'footer.php'; ?>
</body>
</html>