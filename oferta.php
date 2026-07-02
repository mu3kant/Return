<?php
session_start();
// oferta.php
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Публичная оферта — Город Детства</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body class="<?php include __DIR__ . '/inc/theme_class.php'; ?>">
    <?php include 'header.php'; ?>
    <main class="page-content">
        <div class="page-content-inner">
            <div class="content-card">
                <h1>Публичная оферта</h1>
                <p>Текст публичной оферты находится по адресу: <a href="https://mini-city.ru/pages/oferta" target="_blank">https://mini-city.ru/pages/oferta</a></p>
            </div>
        </div>
    </main>
    <?php include 'footer.php'; ?>
</body>
</html>