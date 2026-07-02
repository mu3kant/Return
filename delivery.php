<?php
session_start();
// delivery.php
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Доставка — Город Детства</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body class="<?php include __DIR__ . '/inc/theme_class.php'; ?>">
    <?php include 'header.php'; ?>
    <main class="page-content">
        <div class="page-content-inner">
            <div class="content-card">
                <h1>🚚 Доставка</h1>
                <p>Мы осуществляем доставку по всей России. Способы и сроки доставки зависят от вашего региона и выбранного способа оплаты.</p>
                <h2>Способы доставки</h2>
                <ul>
                    <li><strong>Почта России</strong> — отправка заказными бандеролями и посылками</li>
                    <li><strong>Транспортные компании</strong> — по согласованию</li>
                    <li><strong>Самовывоз</strong> — из нашего магазина в г. Уфа</li>
                </ul>
                <p>Сроки доставки уточняйте при оформлении заказа.</p>
            </div>
        </div>
    </main>
    <?php include 'footer.php'; ?>
</body>
</html>