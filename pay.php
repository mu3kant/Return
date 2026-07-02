<?php
session_start();
// pay.php
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Оплата — Город Детства</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body class="<?php include __DIR__ . '/inc/theme_class.php'; ?>">
    <?php include 'header.php'; ?>
    <main class="page-content">
        <div class="page-content-inner">
            <div class="content-card">
                <h1>💳 Оплата</h1>
                <p>Мы принимаем различные способы оплаты для вашего удобства.</p>
                <h2>Способы оплаты</h2>
                <ul>
                    <li><strong>Наличные</strong> — при самовывозе из магазина</li>
                    <li><strong>Банковской картой</strong> — через терминал в магазине</li>
                    <li><strong>Безналичный расчёт</strong> — для юридических лиц</li>
                </ul>
                <p>Подробности уточняйте при оформлении заказа.</p>
            </div>
        </div>
    </main>
    <?php include 'footer.php'; ?>
</body>
</html>