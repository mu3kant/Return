<?php
session_start();
// returns.php
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Возврат — Город Детства</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body class="<?php include __DIR__ . '/inc/theme_class.php'; ?>">
    <?php include 'header.php'; ?>
    <main class="page-content">
        <div class="page-content-inner">
            <div class="content-card">
                <h1>🔄 Возврат товара</h1>
                <p>Вы имеете право вернуть товар надлежащего качества в течение 14 дней с момента покупки, если он не был в употреблении, сохранены его потребительские свойства, фабричная упаковка и товарный вид.</p>
                <p>Для возврата товара ненадлежащего качества обращайтесь в наш магазин.</p>
                <p>Подробности уточняйте по телефону: <strong>+7 927 239‑61‑74</strong></p>
            </div>
        </div>
    </main>
    <?php include 'footer.php'; ?>
</body>
</html>