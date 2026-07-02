<?php
// inc/theme_class.php — возвращает CSS класс для серверной инициализации темы
// Использование: <body class="<?php include __DIR__ . '/inc/theme_class.php'; ?>
if (!isset($pdo)) {
    $themeClass = '';
} else {
    try {
        $stmtTheme = $pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_key = 'site_theme' LIMIT 1");
        $stmtTheme->execute();
        $themeRow = $stmtTheme->fetch(PDO::FETCH_ASSOC);
        if ($themeRow) {
            $themeSettings = json_decode($themeRow['setting_value'], true) ?? [];
            $themeClass = (($themeSettings['default_theme'] ?? 'light') === 'dark') ? 'site-dark' : '';
        } else {
            $themeClass = '';
        }
    } catch (Exception $e) {
        $themeClass = '';
    }
}
echo $themeClass;