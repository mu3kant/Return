<?php
session_start();
require_once 'config/config.php';
// page.php — динамическая загрузка страниц из site_pages по slug
$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';

$pageData = null;
if ($slug !== '' && isset($pdo)) {
    $stmt = $pdo->prepare("SELECT slug, title, content, meta_title, meta_description, is_enabled FROM site_pages WHERE slug = ? LIMIT 1");
    $stmt->execute([$slug]);
    $pageData = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$pageData || !$pageData['is_enabled']) {
    // Страница не найдена или отключена — 404
    http_response_code(404);
    ?><!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Страница не найдена — Город Детства</title>
        <link rel="stylesheet" href="/css/style.css">
        <style>
            .error-404 { max-width: 600px; margin: 60px auto; text-align: center; padding: 40px 20px; }
            .error-404 h1 { font-size: 6rem; margin: 0; color: #FF7A45; line-height: 1; }
            .error-404 p { font-size: 1.2rem; color: #666; margin: 20px 0 30px; }
            .error-404 a { display: inline-block; padding: 12px 32px; background: #FF7A45; color: #fff; border-radius: 10px; text-decoration: none; font-weight: 600; transition: background 0.2s; }
            .error-404 a:hover { background: #e6673a; }
        </style>
    </head>
    <body class="<?php include __DIR__ . '/inc/theme_class.php'; ?>">
        <?php include 'header.php'; ?>
        <main class="page-content">
            <div class="error-404">
                <h1>404</h1>
                <p>Страница не найдена. Возможно, она была пе��емещена или удалена.</p>
                <a href="/">На главную</a>
            </div>
        </main>
        <?php include 'footer.php'; ?>
    </body>
    </html>
    <?php
    exit;
}

$metaTitle = !empty($pageData['meta_title']) ? $pageData['meta_title'] : $pageData['title'] . ' — Город Детства';
$metaDesc = !empty($pageData['meta_description']) ? $pageData['meta_description'] : '';
?><!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($metaTitle) ?></title>
    <?php if ($metaDesc): ?><meta name="description" content="<?= htmlspecialchars($metaDesc) ?>"><?php endif; ?>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body class="<?php include __DIR__ . '/inc/theme_class.php'; ?>">
    <?php include 'header.php'; ?>
    <main class="page-content">
        <div class="page-content-inner">
            <div class="content-card">
                <h1><?= htmlspecialchars($pageData['title']) ?></h1>
                <div class="page-content-body"><?= $pageData['content'] ?></div>
            </div>
        </div>
    </main>
    <?php include 'footer.php'; ?>
</body>
</html>