<?php
session_start();
// about.php
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>О магазине — Город Детства</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body class="<?php include __DIR__ . '/inc/theme_class.php'; ?>">
    <?php include 'header.php'; ?>
    <main class="page-content">
        <div class="page-content-inner">
            <div class="content-card">
                <h1>О магазине «Город Детства»</h1>
                <p>Мы — команда, которая искренне верит, что детство должно быть наполнено радостью, творчеством и открытиями. Наш магазин создан для родителей, которые хотят подарить своим детям не просто игрушки, а настоящие инструменты для развития и вдохновения.</p>
                <p>В «Городе Детства» вы найдёте:</p>
                <ul>
                    <li>🎨 Наборы для творчества (алмазные мозаики, лепка, выжигание, шитьё)</li>
                    <li>🧩 Развивающие игры и пособия</li>
                    <li>🕯️ Наборы для создания свечей и мыла</li>
                    <li>🎁 И многое другое для увлекательного досуга</li>
                </ul>
                <p>Мы тщательно отбираем товары, чтобы они были безопасными, качественными и интересными для детей разного возраста.</p>
                <p style="margin-top: 24px;"><strong>📍 Наш адрес:</strong> г. Уфа, ул. Машиностроителей, 21/1</p>
                <p><strong>📞 Телефон:</strong> +7 927 239‑61‑74</p>
            </div>
        </div>
    </main>
    <?php include 'footer.php'; ?>
</body>
</html>