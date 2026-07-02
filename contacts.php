<?php
session_start();
// contacts.php
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Контакты — Город Детства</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body class="<?php include __DIR__ . '/inc/theme_class.php'; ?>">
    <?php include 'header.php'; ?>
    <main class="page-content">
        <div class="page-content-inner">
            <div class="content-card">
                <h1>📞 Контакты</h1>
                <p style="font-size:1.1rem; font-weight:600; margin-bottom:20px;">Мы всегда рады вашим вопросам и предложениям!</p>
                <div style="display:grid; gap:16px; max-width:500px;">
                    <div style="background:var(--bg-surface); padding:16px 20px; border-radius:var(--radius-lg);">
                        <strong>📍 Адрес:</strong><br>
                        г. Уфа, ул. Машиностроителей, 21/1
                    </div>
                    <div style="background:var(--bg-surface); padding:16px 20px; border-radius:var(--radius-lg);">
                        <strong>📞 Телефон:</strong><br>
                        +7 927 239‑61‑74
                    </div>
                    <div style="background:var(--bg-surface); padding:16px 20px; border-radius:var(--radius-lg);">
                        <strong>🌐 Сайт:</strong><br>
                        mini-city.ru
                    </div>
                    <div style="background:var(--bg-surface); padding:16px 20px; border-radius:var(--radius-lg);">
                        <strong>🕒 Режим работы:</strong><br>
                        Ежедневно с 10:00 до 20:00
                    </div>
                </div>
            </div>
        </div>
    </main>
    <?php include 'footer.php'; ?>
</body>
</html>