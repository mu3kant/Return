<?php
session_start();
require_once 'config/config_catalog.php';
require_once 'inc/tovar_cat_popup.php';
// catalog.php — каталог товаров под заказ
?><!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Каталог — Город Детства</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/catalog.css">
    <link rel="stylesheet" href="/css/tovar_cat_popup.css">
</head>
<body class="catalog-page <?php include __DIR__ . '/inc/theme_class.php'; ?>">
    <?php include 'header.php'; ?>
    <main class="page-content">
        <?php include 'inc/catalog_inc.php'; ?>
    </main>
    <?php include 'footer.php'; ?>
    <script src="/js/tovar_cat_popup.js" defer></script>
</body>
</html>