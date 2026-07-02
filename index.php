<?php
session_start();
require_once 'config/config.php';
// index.php — главная страница
?><!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Город Детства — игрушки и творчество</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body class="<?php include __DIR__ . '/inc/theme_class.php'; ?>">
    <?php include 'header.php'; ?>
    <main class="page-content">
        <?php include 'inc/home.php'; ?>
    </main>
    <?php include 'footer.php'; ?>
</body>
</html>