<?php
session_start();
// 404.php
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Страница не найдена — Город Детства</title>
    <link rel="stylesheet" href="/css/style.css">
    <style>
        .error-404 {
            max-width: 600px;
            margin: 60px auto;
            text-align: center;
            padding: 40px 20px;
        }
        .error-404 h1 {
            font-size: 6rem;
            margin: 0;
            color: #FF7A45;
            line-height: 1;
        }
        .error-404 p {
            font-size: 1.2rem;
            color: #666;
            margin: 20px 0 30px;
        }
        .error-404 a {
            display: inline-block;
            padding: 12px 32px;
            background: #FF7A45;
            color: #fff;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: background 0.2s;
        }
        .error-404 a:hover {
            background: #e6673a;
        }
    </style>
</head>
<body class="<?php include __DIR__ . '/inc/theme_class.php'; ?>">
    <?php include 'header.php'; ?>
    <main class="page-content">
        <div class="error-404">
            <h1>404</h1>
            <p>Страница не найдена. Возможно, она была перемещена или удалена.</p>
            <a href="/">На главную</a>
        </div>
    </main>
    <?php include 'footer.php'; ?>
</body>
</html>