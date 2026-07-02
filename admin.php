<?php
session_start();
require_once 'config/config.php';

// =========================================
// АВТОРИЗАЦИЯ
// =========================================
$adminPassword = 'admin123';
$isAuthorized = !empty($_SESSION['admin_auth']);

if (!$isAuthorized && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    if ($_POST['password'] === $adminPassword) {
        $_SESSION['admin_auth'] = true;
        $isAuthorized = true;
    } else {
        $error = 'Неверный пароль';
    }
}

if (!$isAuthorized) {
    ?><!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Админ-панель — вход</title>
        <style>
            * { box-sizing: border-box; margin: 0; padding: 0; }
            body { font-family: 'Nunito', system-ui, sans-serif; background: #f5f5f5; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
            .login-box { background: #fff; border-radius: 20px; padding: 40px; box-shadow: 0 10px 40px rgba(0,0,0,0.08); width: 360px; max-width: 90vw; }
            .login-box h1 { font-size: 1.5rem; font-weight: 800; margin-bottom: 24px; text-align: center; color: #333; }
            .login-box input { width: 100%; padding: 14px 16px; border: 2px solid #e0e0e0; border-radius: 12px; font-size: 1rem; outline: none; transition: border-color 0.2s; margin-bottom: 16px; }
            .login-box input:focus { border-color: #FF6B35; }
            .login-box button { width: 100%; padding: 14px; background: linear-gradient(135deg, #FF6B35, #FF8F5E); color: #fff; border: none; border-radius: 12px; font-size: 1rem; font-weight: 700; cursor: pointer; transition: all 0.2s; }
            .login-box button:hover { transform: translateY(-2px); box-shadow: 0 4px 15px rgba(255,107,53,0.3); }
            .error { color: #e74c3c; font-size: 0.9rem; text-align: center; margin-bottom: 12px; font-weight: 600; }
        </style>
    </head>
    <body>
        <div class="login-box">
            <h1>🔐 Вход в админ-панель</h1>
            <?php if (!empty($error)): ?><div class="error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <form method="post">
                <input type="password" name="password" placeholder="Пароль" autofocus>
                <button type="submit" name="login">Войти</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// =========================================
// ОСНОВНАЯ СТРАНИЦА АДМИНКИ
// =========================================
$activeTab = $_GET['tab'] ?? 'dashboard';
?><!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Админ-панель — Город Детства</title>
    <link rel="stylesheet" href="/css/style.css">
    <style>
        .admin-wrapper { font-family: 'Nunito', system-ui, sans-serif; max-width: 1400px; margin: 0 auto; padding: 20px; }
        .admin-header { display: flex; align-items: center; justify-content: space-between; padding: 16px 24px; background: #fff; border-radius: 16px; box-shadow: 0 2px 12px rgba(0,0,0,0.04); margin-bottom: 24px; border: 1px solid #f0f0f0; }
        .admin-header h1 { font-size: 1.4rem; font-weight: 800; margin: 0; color: #333; }
        .admin-header .admin-user { display: flex; align-items: center; gap: 12px; font-size: 0.9rem; color: #999; font-weight: 600; }
        .admin-header .admin-logout { padding: 8px 16px; border-radius: 8px; border: 1px solid #e0e0e0; background: #fff; color: #666; font-weight: 600; cursor: pointer; text-decoration: none; font-size: 0.85rem; transition: all 0.2s; }
        .admin-header .admin-logout:hover { border-color: #e74c3c; color: #e74c3c; }
        .admin-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 24px; }
        .admin-tab { padding: 10px 20px; border-radius: 12px; background: #fff; border: 1px solid #e8e8e8; color: #666; font-weight: 700; font-size: 0.9rem; text-decoration: none; transition: all 0.2s; display: inline-flex; align-items: center; gap: 6px; }
        .admin-tab:hover { border-color: #FF6B35; color: #FF6B35; }
        .admin-tab.active { background: linear-gradient(135deg, #FF6B35, #FF8F5E); border-color: transparent; color: #fff; box-shadow: 0 4px 12px rgba(255,107,53,0.25); }
        .section { background: #fff; border-radius: 16px; box-shadow: 0 2px 12px rgba(0,0,0,0.04); border: 1px solid #f0f0f0; overflow: hidden; }
        .section-header { display: flex; align-items: center; justify-content: space-between; padding: 16px 24px; border-bottom: 1px solid #f0f0f0; }
        .section-header h2 { margin: 0; font-size: 1.15rem; font-weight: 800; color: #333; }
        .section-body { padding: 20px 24px; }
        .badge { display: inline-flex; align-items: center; padding: 4px 12px; border-radius: 100px; font-size: 0.78rem; font-weight: 700; }
        .badge-green { background: #e8f5e9; color: #2e7d32; }
        .badge-blue { background: #e3f2fd; color: #1565c0; }
        .badge-orange { background: #fff3e0; color: #e65100; }
        .btn-primary { padding: 10px 24px; border-radius: 10px; border: none; background: linear-gradient(135deg, #FF6B35, #FF8F5E); color: #fff; font-weight: 700; font-size: 0.9rem; cursor: pointer; transition: all 0.2s; display: inline-flex; align-items: center; gap: 6px; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(255,107,53,0.3); }
        .btn-danger { background: linear-gradient(135deg, #e74c3c, #c0392b); }
        .btn-danger:hover { box-shadow: 0 4px 12px rgba(231,76,60,0.3); }
        .btn-sm { padding: 6px 14px; font-size: 0.82rem; }
        .btn-success { background: linear-gradient(135deg, #06D6A0, #05B88A); }
        .btn-success:hover { box-shadow: 0 4px 12px rgba(6,214,160,0.3); }
        table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        table th { text-align: left; padding: 10px 12px; font-weight: 700; color: #999; font-size: 0.78rem; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #f0f0f0; }
        table td { padding: 10px 12px; border-bottom: 1px solid #f5f5f5; color: #333; }
        table tr:hover td { background: #fafafa; }
        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 0.82rem; font-weight: 700; color: #666; margin-bottom: 4px; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px 14px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 0.9rem; font-family: inherit; outline: none; transition: border-color 0.2s; box-sizing: border-box; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color: #FF6B35; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .tab-group { display: flex; gap: 6px; flex-wrap: wrap; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .stat-card { background: #fafafa; border-radius: 12px; padding: 20px; text-align: center; border: 1px solid #f0f0f0; }
        .stat-card .stat-value { font-size: 2rem; font-weight: 900; color: #FF6B35; }
        .stat-card .stat-label { font-size: 0.85rem; color: #999; font-weight: 600; margin-top: 4px; }
        .admin-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .admin-grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; }
        .toggle-wrap { display: flex; align-items: center; gap: 10px; }
        .toggle-wrap input[type="checkbox"] { width: 20px; height: 20px; accent-color: #FF6B35; }
        .badge-sale { background: #ffebee; color: #c62828; padding: 2px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: 700; }
        .badge-new { background: #e8f5e9; color: #2e7d32; padding: 2px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: 700; }
        .badge-discount { background: #fff3e0; color: #e65100; padding: 2px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: 700; }
        .chart-container { background: #fafafa; border-radius: 12px; padding: 20px; margin-bottom: 20px; border: 1px solid #f0f0f0; min-height: 200px; }
        .page-tree { padding: 10px 0; }
        .page-tree-item { display: flex; align-items: center; gap: 10px; padding: 8px 12px; border-radius: 8px; transition: background 0.2s; }
        .page-tree-item:hover { background: #f5f5f5; }
        .page-tree-item .page-status { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }
        .page-tree-item .page-status.on { background: #06D6A0; }
        .page-tree-item .page-status.off { background: #ccc; }
        .page-tree-item .page-title { flex: 1; font-weight: 600; }
        .page-tree-item .page-slug { color: #999; font-size: 0.82rem; }
        .page-tree-children { padding-left: 24px; }
        .slider-preview { width: 120px; height: 60px; border-radius: 8px; object-fit: cover; background: #f0f0f0; }
        @media (max-width: 768px) { .admin-grid-2, .admin-grid-3 { grid-template-columns: 1fr; } .form-row { grid-template-columns: 1fr; } .admin-tab { font-size: 0.82rem; padding: 8px 14px; } }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <div class="admin-header">
            <h1>⚙️ Админ-панель «Город Детства»</h1>
            <div class="admin-user">
                <span>👤 mini-cityru</span>
                <a href="?logout=1" class="admin-logout">🚪 Выйти</a>
            </div>
        </div>

        <div class="admin-tabs">
            <a href="/admin?tab=dashboard" class="admin-tab <?= $activeTab === 'dashboard' ? 'active' : '' ?>">📊 Дашборд</a>
            <a href="/admin?tab=products" class="admin-tab <?= $activeTab === 'products' ? 'active' : '' ?>">📦 Под заказ</a>
            <a href="/admin?tab=products_instock" class="admin-tab <?= $activeTab === 'products_instock' ? 'active' : '' ?>">✅ В наличии</a>
            <a href="/admin?tab=products_digital" class="admin-tab <?= $activeTab === 'products_digital' ? 'active' : '' ?>">💻 Цифровые</a>
            <a href="/admin?tab=mass_edit" class="admin-tab <?= $activeTab === 'mass_edit' ? 'active' : '' ?>">✏️ Массовое редактирование</a>
            <a href="/admin?tab=categories" class="admin-tab <?= $activeTab === 'categories' ? 'active' : '' ?>">📁 Категории</a>
            <a href="/admin?tab=orders" class="admin-tab <?= $activeTab === 'orders' ? 'active' : '' ?>">📋 Заказы</a>
            <a href="/admin?tab=import" class="admin-tab <?= $activeTab === 'import' ? 'active' : '' ?>">🔄 Импорт</a>
            <a href="/admin?tab=kiosk_slides" class="admin-tab <?= $activeTab === 'kiosk_slides' ? 'active' : '' ?>">🖼️ Слайды киоска</a>
            <a href="/admin?tab=site_editor" class="admin-tab <?= $activeTab === 'site_editor' ? 'active' : '' ?>">🎨 Редактирование сайта</a>
            <a href="/admin?tab=home_slider" class="admin-tab <?= $activeTab === 'home_slider' ? 'active' : '' ?>">🎠 Карусель</a>
            <a href="/admin?tab=news" class="admin-tab <?= $activeTab === 'news' ? 'active' : '' ?>">📰 Новости/Акции</a>
            <a href="/admin?tab=pages" class="admin-tab <?= $activeTab === 'pages' ? 'active' : '' ?>">📄 Страницы</a>
            <a href="/admin?tab=stats" class="admin-tab <?= $activeTab === 'stats' ? 'active' : '' ?>">📈 Статистика</a>
        </div>

        <!-- ========================================= -->
        <!-- ДАШБОРД -->
        <!-- ========================================= -->
        <?php if ($activeTab === 'dashboard'): ?>
        <div class="section">
            <div class="section-header"><h2>📊 Дашборд</h2></div>
            <div class="section-body">
                <?php
                if (isset($pdo)) {
                    $stats = [];
                    $stats['products'] = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
                    $stats['products_instock'] = (int)$pdo->query("SELECT COUNT(*) FROM products_instock")->fetchColumn();
                    $stats['products_digital'] = (int)$pdo->query("SELECT COUNT(*) FROM products_digital")->fetchColumn();
                    $stats['categories'] = (int)$pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
                    $stats['orders'] = (int)$pdo->query("SELECT COUNT(*) FROM admin_orders")->fetchColumn();
                    $stats['visits_today'] = (int)$pdo->query("SELECT COUNT(*) FROM admin_visits WHERE DATE(visited_at) = CURDATE()")->fetchColumn();
                }
                ?>
                <div class="stats-grid">
                    <div class="stat-card"><div class="stat-value"><?= $stats['products'] ?? 0 ?></div><div class="stat-label">📦 Под заказ</div></div>
                    <div class="stat-card"><div class="stat-value"><?= $stats['products_instock'] ?? 0 ?></div><div class="stat-label">✅ В наличии</div></div>
                    <div class="stat-card"><div class="stat-value"><?= $stats['products_digital'] ?? 0 ?></div><div class="stat-label">💻 Цифровые</div></div>
                    <div class="stat-card"><div class="stat-value"><?= $stats['categories'] ?? 0 ?></div><div class="stat-label">📁 Категории</div></div>
                    <div class="stat-card"><div class="stat-value"><?= $stats['orders'] ?? 0 ?></div><div class="stat-label">📋 Заказы</div></div>
                    <div class="stat-card"><div class="stat-value"><?= $stats['visits_today'] ?? 0 ?></div><div class="stat-label">👁️ Сегодня</div></div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ========================================= -->
        <!-- ТОВАРЫ (под заказ) -->
        <!-- ========================================= -->
        <?php if ($activeTab === 'products'): ?>
        <div class="section">
            <div class="section-header"><h2>📦 Товары (под заказ)</h2></div>
            <div class="section-body">
                <?php
                $page = max(1, (int)($_GET['p'] ?? 1));
                $limit = 20;
                $offset = ($page - 1) * $limit;
                $search = $_GET['search'] ?? '';
                $where = ''; $params = [];
                if ($search) { $where = "WHERE (title LIKE ? OR article LIKE ? OR art LIKE ?)"; $s = '%' . $search . '%'; $params = [$s, $s, $s]; }
                $total = (int)$pdo->query("SELECT COUNT(*) FROM products $where")->fetchColumn();
                $pages = max(1, ceil($total / $limit));
                $stmt = $pdo->prepare("SELECT id, art, title, article, price, count, brand_name, discount_type, discount_value, is_sale, is_new, img_1, created_at FROM products $where ORDER BY id DESC LIMIT ? OFFSET ?");
                $stmt->execute(array_merge($params, [$limit, $offset]));
                $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
                ?>
                <div style="margin-bottom:16px;display:flex;gap:10px;">
                    <input type="text" placeholder="🔍 Поиск..." value="<?= htmlspecialchars($search) ?>" style="flex:1;padding:10px 14px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;" onkeydown="if(event.key==='Enter'){const p=new URLSearchParams(location.search);p.set('search',this.value);p.delete('p');location.href='?'+p.toString();}">
                </div>
                <table>
                    <thead><tr><th>ID</th><th>Арт</th><th>Название</th><th>Цена</th><th>Плашки</th><th>Скидка</th><th>Действия</th></tr></thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= $item['id'] ?></td>
                            <td><?= htmlspecialchars($item['art'] ?? '') ?></td>
                            <td><?= htmlspecialchars($item['title']) ?></td>
                            <td><?= number_format($item['price'], 0, '.', ' ') ?> ₽</td>
                            <td>
                                <?php if ($item['is_sale']): ?><span class="badge-sale">Акция</span><?php endif; ?>
                                <?php if ($item['is_new']): ?><span class="badge-new">Новинка</span><?php endif; ?>
                            </td>
                            <td><?= $item['discount_type'] && $item['discount_value'] ? ($item['discount_type'] === 'percent' ? $item['discount_value'].'%' : number_format($item['discount_value'], 0, '.', ' ').' ₽') : '—' ?></td>
                            <td>
                                <button class="btn-primary btn-sm" onclick="location.href='/admin?tab=products&action=edit&id=<?= $item['id'] ?>'">✏️</button>
                                <button class="btn-primary btn-sm btn-danger" onclick="if(confirm('Удалить?'))fetch('/php/admin-handlers.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'action=delete_product&id=<?= $item['id'] ?>'}).then(()=>location.reload())">🗑️</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($items)): ?><tr><td colspan="7" style="text-align:center;color:#999;padding:30px;">Нет товаров</td></tr><?php endif; ?>
                    </tbody>
                </table>
                <?php if ($pages > 1): ?>
                <div style="display:flex;gap:6px;justify-content:center;margin-top:20px;">
                    <?php for ($i = 1; $i <= $pages; $i++): ?>
                        <a href="?tab=products&p=<?= $i ?>&search=<?= urlencode($search) ?>" style="padding:8px 14px;border-radius:8px;border:1px solid #e0e0e0;text-decoration:none;color:#333;font-weight:700;<?= $i === $page ? 'background:#FF6B35;color:#fff;border-color:#FF6B35;' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ========================================= -->
        <!-- ТОВАРЫ В НАЛИЧИИ -->
        <!-- ========================================= -->
        <?php if ($activeTab === 'products_instock'): ?>
        <div class="section">
            <div class="section-header"><h2>✅ Товары в наличии</h2></div>
            <div class="section-body">
                <?php
                $page = max(1, (int)($_GET['p'] ?? 1)); $limit = 20; $offset = ($page - 1) * $limit;
                $search = $_GET['search'] ?? '';
                $where = ''; $params = [];
                if ($search) { $where = "WHERE (title LIKE ? OR article LIKE ? OR art LIKE ?)"; $s = '%' . $search . '%'; $params = [$s, $s, $s]; }
                $total = (int)$pdo->query("SELECT COUNT(*) FROM products_instock $where")->fetchColumn();
                $pages = max(1, ceil($total / $limit));
                $stmt = $pdo->prepare("SELECT id, art, title, article, price, quantity, brand_name, discount_type, discount_value, is_sale, is_new, img_1, created_at FROM products_instock $where ORDER BY id DESC LIMIT ? OFFSET ?");
                $stmt->execute(array_merge($params, [$limit, $offset]));
                $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
                ?>
                <div style="margin-bottom:16px;"><input type="text" placeholder="🔍 Поиск..." value="<?= htmlspecialchars($search) ?>" style="width:100%;padding:10px 14px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;" onkeydown="if(event.key==='Enter'){const p=new URLSearchParams(location.search);p.set('search',this.value);p.delete('p');location.href='?'+p.toString();}"></div>
                <table>
                    <thead><tr><th>ID</th><th>Арт</th><th>Название</th><th>Цена</th><th>Остаток</th><th>Плашки</th><th>Скидка</th></tr></thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= $item['id'] ?></td>
                            <td><?= htmlspecialchars($item['art'] ?? '') ?></td>
                            <td><?= htmlspecialchars($item['title']) ?></td>
                            <td><?= number_format($item['price'], 0, '.', ' ') ?> ₽</td>
                            <td><?= (float)$item['quantity'] ?></td>
                            <td><?php if ($item['is_sale']): ?><span class="badge-sale">Акция</span><?php endif; ?><?php if ($item['is_new']): ?><span class="badge-new">Новинка</span><?php endif; ?></td>
                            <td><?= $item['discount_type'] && $item['discount_value'] ? ($item['discount_type'] === 'percent' ? $item['discount_value'].'%' : number_format($item['discount_value'], 0, '.', ' ').' ₽') : '—' ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($items)): ?><tr><td colspan="7" style="text-align:center;color:#999;padding:30px;">Нет товаров</td></tr><?php endif; ?>
                    </tbody>
                </table>
                <?php if ($pages > 1): ?>
                <div style="display:flex;gap:6px;justify-content:center;margin-top:20px;">
                    <?php for ($i = 1; $i <= $pages; $i++): ?>
                        <a href="?tab=products_instock&p=<?= $i ?>&search=<?= urlencode($search) ?>" style="padding:8px 14px;border-radius:8px;border:1px solid #e0e0e0;text-decoration:none;color:#333;font-weight:700;<?= $i === $page ? 'background:#FF6B35;color:#fff;border-color:#FF6B35;' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ========================================= -->
        <!-- ЦИФРОВЫЕ ТОВАРЫ -->
        <!-- ========================================= -->
        <?php if ($activeTab === 'products_digital'): ?>
        <div class="section">
            <div class="section-header"><h2>💻 Цифровые товары</h2></div>
            <div class="section-body">
                <?php
                $page = max(1, (int)($_GET['p'] ?? 1)); $limit = 20; $offset = ($page - 1) * $limit;
                $total = (int)$pdo->query("SELECT COUNT(*) FROM products_digital")->fetchColumn();
                $pages = max(1, ceil($total / $limit));
                $stmt = $pdo->query("SELECT id, title, price, old_price, is_active, sort_order, discount_type, discount_value, is_sale, is_new, created_at FROM products_digital ORDER BY sort_order ASC, id DESC LIMIT $limit OFFSET $offset");
                $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
                ?>
                <table>
                    <thead><tr><th>ID</th><th>Название</th><th>Цена</th><th>Плашки</th><th>Скидка</th><th>Активен</th></tr></thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= $item['id'] ?></td>
                            <td><?= htmlspecialchars($item['title']) ?></td>
                            <td><?= number_format($item['price'], 0, '.', ' ') ?> ₽</td>
                            <td><?php if ($item['is_sale']): ?><span class="badge-sale">Акция</span><?php endif; ?><?php if ($item['is_new']): ?><span class="badge-new">Новинка</span><?php endif; ?></td>
                            <td><?= $item['discount_type'] && $item['discount_value'] ? ($item['discount_type'] === 'percent' ? $item['discount_value'].'%' : number_format($item['discount_value'], 0, '.', ' ').' ₽') : '—' ?></td>
                            <td><?= $item['is_active'] ? '✅' : '❌' ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($items)): ?><tr><td colspan="6" style="text-align:center;color:#999;padding:30px;">Нет товаров</td></tr><?php endif; ?>
                    </tbody>
                </table>
                <?php if ($pages > 1): ?>
                <div style="display:flex;gap:6px;justify-content:center;margin-top:20px;">
                    <?php for ($i = 1; $i <= $pages; $i++): ?><a href="?tab=products_digital&p=<?= $i ?>" style="padding:8px 14px;border-radius:8px;border:1px solid #e0e0e0;text-decoration:none;color:#333;font-weight:700;<?= $i === $page ? 'background:#FF6B35;color:#fff;border-color:#FF6B35;' : '' ?>"><?= $i ?></a><?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ========================================= -->
        <!-- МАССОВОЕ РЕДАКТИРОВАНИЕ -->
        <!-- ========================================= -->
        <?php if ($activeTab === 'mass_edit'): ?>
        <div class="section">
            <div class="section-header"><h2>✏️ Массовое редактирование товаров</h2></div>
            <div class="section-body">
                <p style="color:#666;font-size:14px;margin-bottom:16px;">Выберите товары и примените к ним скидки, плашки "Акция" или "Новинка".</p>
                <div style="margin-bottom:16px;">
                    <select id="massEditSource" style="padding:10px 14px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;margin-right:10px;">
                        <option value="products">📦 Под заказ</option>
                        <option value="products_instock">✅ В наличии</option>
                    </select>
                    <input type="text" id="massEditSearch" placeholder="🔍 Поиск..." style="padding:10px 14px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;width:300px;">
                    <button class="btn-primary btn-sm" onclick="loadMassEditProducts()">Загрузить</button>
                </div>
                <div id="massEditProducts" style="max-height:400px;overflow-y:auto;margin-bottom:16px;border:1px solid #f0f0f0;border-radius:8px;padding:10px;"></div>
                <div style="background:#fafafa;border-radius:12px;padding:20px;border:1px solid #f0f0f0;">
                    <h3 style="margin:0 0 12px;font-size:1rem;font-weight:800;">Применить к выбранным:</h3>
                    <div class="admin-grid-3">
                        <div class="form-group">
                            <label>Тип скидки</label>
                            <select id="massDiscountType"><option value="">— Без изменений —</option><option value="percent">Процент</option><option value="amount">Сумма</option></select>
                        </div>
                        <div class="form-group">
                            <label>Значение скидки</label>
                            <input type="number" id="massDiscountValue" placeholder="0" min="0">
                        </div>
                        <div class="form-group">
                            <label>Плашка "Акция"</label>
                            <select id="massIsSale"><option value="-1">— Без изменений —</option><option value="1">Включить</option><option value="0">Выключить</option></select>
                        </div>
                        <div class="form-group">
                            <label>Плашка "Новинка"</label>
                            <select id="massIsNew"><option value="-1">— Без изменений —</option><option value="1">Включить</option><option value="0">Выключить</option></select>
                        </div>
                    </div>
                    <button class="btn-primary" onclick="applyMassEdit()">💾 Применить к выбранным</button>
                    <div id="massEditResult" style="margin-top:12px;font-size:0.9rem;font-weight:600;"></div>
                </div>
            </div>
        </div>
        <script>
        let massSelectedIds = [];
        function loadMassEditProducts() {
            const source = document.getElementById('massEditSource').value;
            const search = document.getElementById('massEditSearch').value;
            const container = document.getElementById('massEditProducts');
            container.innerHTML = '<div style="text-align:center;padding:20px;color:#999;">⏳ Загрузка...</div>';
            fetch(`/php/admin-handlers.php?action=get_${source}&page=1&limit=100&search=${encodeURIComponent(search)}`)
                .then(r => r.json()).then(data => {
                    if (!data.success || !data.items) { container.innerHTML = '<div style="text-align:center;padding:20px;color:#999;">Нет товаров</div>'; return; }
                    let html = '<table><thead><tr><th style="width:30px;"><input type="checkbox" id="massSelectAll" onchange="document.querySelectorAll(\'.mass-item-cb\').forEach(c=>{c.checked=this.checked;updateMassSelected()})"></th><th>ID</th><th>Название</th><th>Цена</th><th>Плашки</th></tr></thead><tbody>';
                    data.items.forEach(p => {
                        const badges = [];
                        if (p.is_sale == 1) badges.push('<span class="badge-sale">Акция</span>');
                        if (p.is_new == 1) badges.push('<span class="badge-new">Новинка</span>');
                        html += `<tr><td><input type="checkbox" class="mass-item-cb" value="${p.id}" onchange="updateMassSelected()"></td><td>${p.id}</td><td>${escapeHtml(p.title)}</td><td>${numberFormat(p.price)} ₽</td><td>${badges.join(' ')}</td></tr>`;
                    });
                    html += '</tbody></table>';
                    container.innerHTML = html;
                }).catch(() => container.innerHTML = '<div style="text-align:center;padding:20px;color:#999;">Ошибка загрузки</div>');
        }
        function updateMassSelected() {
            massSelectedIds = Array.from(document.querySelectorAll('.mass-item-cb:checked')).map(c => parseInt(c.value));
        }
        function applyMassEdit() {
            if (massSelectedIds.length === 0) { alert('Выберите товары'); return; }
            const source = document.getElementById('massEditSource').value;
            const action = source === 'products_instock' ? 'mass_edit_products_instock' : 'mass_edit_products';
            const fd = new FormData();
            fd.append('action', action);
            fd.append('product_ids', JSON.stringify(massSelectedIds));
            const dt = document.getElementById('massDiscountType').value;
            fd.append('discount_type', dt || '');
            fd.append('discount_value', document.getElementById('massDiscountValue').value || '0');
            fd.append('is_sale', document.getElementById('massIsSale').value);
            fd.append('is_new', document.getElementById('massIsNew').value);
            document.getElementById('massEditResult').textContent = '⏳ Сохранение...';
            fetch('/php/admin-handlers.php', { method: 'POST', body: fd })
                .then(r => r.json()).then(data => {
                    document.getElementById('massEditResult').textContent = data.success ? `✅ Обновлено ${data.affected} товаров` : '❌ ' + (data.message || 'Ошибка');
                    if (data.success) loadMassEditProducts();
                }).catch(() => document.getElementById('massEditResult').textContent = '❌ Ошибка соединения');
        }
        function escapeHtml(s) { if (!s) return ''; const d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
        function numberFormat(n) { return Math.round(n).toString().replace(/\B(?=(?:\d{3})+(?!\d))/g, ' '); }
        document.addEventListener('DOMContentLoaded', loadMassEditProducts);
        </script>
        <?php endif; ?>

        <!-- ========================================= -->
        <!-- КАТЕГОРИИ -->
        <!-- ========================================= -->
        <?php if ($activeTab === 'categories'): ?>
        <div class="section">
            <div class="section-header"><h2>📁 Категории</h2></div>
            <div class="section-body">
                <?php $cats = $pdo->query("SELECT id, parent_id, name FROM categories ORDER BY parent_id, name")->fetchAll(PDO::FETCH_ASSOC); ?>
                <table><thead><tr><th>ID</th><th>Название</th><th>Родитель</th></tr></thead>
                    <tbody><?php foreach ($cats as $cat): ?><tr><td><?= $cat['id'] ?></td><td><?= htmlspecialchars($cat['name']) ?></td><td><?= $cat['parent_id'] ? 'ID: '.$cat['parent_id'] : '—' ?></td></tr><?php endforeach; ?></tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- ========================================= -->
        <!-- ЗАКАЗЫ -->
        <!-- ========================================= -->
        <?php if ($activeTab === 'orders'): ?>
        <div class="section">
            <div class="section-header"><h2>📋 Заказы</h2></div>
            <div class="section-body">
                <?php $orders = $pdo->query("SELECT id, order_number, status, total_sum, total_items, phone, created_at FROM admin_orders ORDER BY created_at DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC); ?>
                <table><thead><tr><th>№</th><th>Номер</th><th>Статус</th><th>Сумма</th><th>Товаров</th><th>Телефон</th><th>Дата</th></tr></thead>
                    <tbody><?php foreach ($orders as $o): ?><tr><td><?= $o['id'] ?></td><td><?= htmlspecialchars($o['order_number']) ?></td><td><?= htmlspecialchars($o['status']) ?></td><td><?= number_format($o['total_sum'], 0, '.', ' ') ?> ₽</td><td><?= (int)$o['total_items'] ?></td><td><?= htmlspecialchars($o['phone'] ?? '') ?></td><td><?= $o['created_at'] ?></td></tr><?php endforeach; ?></tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- ========================================= -->
        <!-- ИМПОРТ -->
        <!-- ========================================= -->
        <?php if ($activeTab === 'import'): ?>
        <div class="section">
            <div class="section-header"><h2>🔄 Импорт</h2></div>
            <div class="section-body">
                <div class="admin-grid-2">
                    <div style="padding:20px;background:#fafafa;border-radius:12px;border:1px solid #f0f0f0;text-align:center;">
                        <h3 style="margin:0 0 12px;font-size:1.1rem;">📦 Урал Тойз</h3>
                        <p style="color:#999;font-size:0.9rem;margin-bottom:16px;">Импорт товаров и категорий из XML</p>
                        <button class="btn-primary" onclick="runImport('ural')">🚀 Запустить импорт</button>
                        <div id="importResultUral" style="margin-top:12px;font-size:0.85rem;color:#666;"></div>
                    </div>
                    <div style="padding:20px;background:#fafafa;border-radius:12px;border:1px solid #f0f0f0;text-align:center;">
                        <h3 style="margin:0 0 12px;font-size:1.1rem;">📦 МойСклад</h3>
                        <p style="color:#999;font-size:0.9rem;margin-bottom:16px;">Импорт товаров в наличии</p>
                        <button class="btn-primary" onclick="runImport('moysklad')">🚀 Запустить импорт</button>
                        <div id="importResultMoysklad" style="margin-top:12px;font-size:0.85rem;color:#666;"></div>
                    </div>
                </div>
            </div>
        </div>
        <script>
        function runImport(type) {
            const btn = event.target; const resultDiv = document.getElementById('importResult' + (type === 'ural' ? 'Ural' : 'Moysklad'));
            btn.disabled = true; btn.textContent = '⏳ Импорт...'; resultDiv.textContent = 'Запуск...';
            fetch('/php/admin-handlers.php', { method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded'}, body: 'action=run_import_' + type })
                .then(r => r.json()).then(data => { resultDiv.innerHTML = data.success ? '✅ Импорт выполнен' + (data.output ? '<br><pre style="font-size:0.78rem;text-align:left;max-height:200px;overflow:auto;">'+data.output+'</pre>' : '') : '❌ Ошибка: ' + (data.message || 'неизвестная'); })
                .catch(() => resultDiv.textContent = '❌ Ошибка соединения')
                .finally(() => { btn.disabled = false; btn.textContent = '🚀 Запустить импорт'; });
        }
        </script>
        <?php endif; ?>

        <!-- ========================================= -->
        <!-- СЛАЙДЫ КИОСКА -->
        <!-- ========================================= -->
        <?php if ($activeTab === 'kiosk_slides'): ?>
        <div class="section">
            <div class="section-header"><h2>🖼️ Слайды киоска</h2></div>
            <div class="section-body">
                <?php $slides = $pdo->query("SELECT id, image_url, sort_order, is_active, created_at FROM kiosk_slides ORDER BY sort_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC); ?>
                <table><thead><tr><th>ID</th><th>Изображение</th><th>Сортировка</th><th>Активен</th><th>Действия</th></tr></thead>
                    <tbody><?php foreach ($slides as $s): ?><tr><td><?= $s['id'] ?></td><td><img src="<?= htmlspecialchars($s['image_url']) ?>" style="height:40px;border-radius:6px;" alt=""></td><td><?= (int)$s['sort_order'] ?></td><td><?= $s['is_active'] ? '✅' : '❌' ?></td><td><button class="btn-primary btn-sm btn-danger" onclick="if(confirm('Удалить?'))fetch('/php/admin-handlers.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'action=delete_kiosk_slide&id=<?= $s['id'] ?>'}).then(()=>location.reload())">🗑️</button></td></tr><?php endforeach; ?></tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- ========================================= -->
        <!-- КАРУСЕЛЬ ГЛАВНОЙ -->
        <!-- ========================================= -->
        <?php if ($activeTab === 'home_slider'): ?>
        <div class="section">
            <div class="section-header"><h2>🎠 Карусель главной страницы</h2></div>
            <div class="section-body">
                <div id="homeSliderList"></div>
                <div style="margin-top:16px;">
                    <button class="btn-primary" onclick="showHomeSlideForm()">➕ Добавить слайд</button>
                </div>
                <div id="homeSlideForm" style="display:none;margin-top:16px;background:#fafafa;border-radius:12px;padding:20px;border:1px solid #f0f0f0;">
                    <h3 style="margin:0 0 12px;font-size:1rem;font-weight:800;" id="homeSlideFormTitle">Новый слайд</h3>
                    <input type="hidden" id="hsId" value="0">
                    <div class="admin-grid-2">
                        <div class="form-group"><label>URL изображения *</label><input type="text" id="hsImage" placeholder="https://..."></div>
                        <div class="form-group"><label>Ссылка при клике</label><input type="text" id="hsLink" placeholder="https://..."></div>
                        <div class="form-group"><label>Заголовок</label><input type="text" id="hsTitle" placeholder="Заголовок слайда"></div>
                        <div class="form-group"><label>Подзаголовок</label><input type="text" id="hsSubtitle" placeholder="Подзаголовок"></div>
                        <div class="form-group"><label>Сортировка</label><input type="number" id="hsSort" value="0"></div>
                        <div class="form-group"><label>Активен</label><select id="hsActive"><option value="1">Да</option><option value="0">Нет</option></select></div>
                    </div>
                    <button class="btn-primary" onclick="saveHomeSlide()">💾 Сохранить</button>
                    <button class="btn-primary btn-sm" onclick="document.getElementById('homeSlideForm').style.display='none'" style="margin-left:8px;background:#999;">Отмена</button>
                </div>
            </div>
        </div>
        <script>
        function loadHomeSlides() {
            fetch('/php/admin-handlers.php?action=get_home_slides').then(r=>r.json()).then(data=>{
                const container = document.getElementById('homeSliderList');
                if (!data.success || !data.items || data.items.length===0) { container.innerHTML = '<p style="color:#999;text-align:center;padding:20px;">Нет слайдов</p>'; return; }
                let html = '<table><thead><tr><th>Изображение</th><th>Заголовок</th><th>Сортировка</th><th>Активен</th><th>Действия</th></tr></thead><tbody>';
                data.items.forEach(s => {
                    html += `<tr><td><img src="${escapeHtml(s.image_url)}" class="slider-preview" alt=""></td><td>${escapeHtml(s.title||'')}</td><td>${s.sort_order}</td><td>${s.is_active ? '✅' : '❌'}</td><td><button class="btn-primary btn-sm" onclick='editHomeSlide(${JSON.stringify(s).replace(/'/g,"&#39;")})'>✏️</button> <button class="btn-primary btn-sm btn-danger" onclick="if(confirm('Удалить?'))fetch('/php/admin-handlers.php',{method:'POST',headers:{\'Content-Type\':\'application/x-www-form-urlencoded\'},body:\'action=delete_home_slide&id=${s.id}\'}).then(()=>loadHomeSlides())">🗑️</button></td></tr>`;
                });
                html += '</tbody></table>';
                container.innerHTML = html;
            }).catch(() => document.getElementById('homeSliderList').innerHTML = '<p style="color:#999;">Ошибка загрузки</p>');
        }
        function showHomeSlideForm(data) {
            const form = document.getElementById('homeSlideForm'); form.style.display = 'block';
            document.getElementById('hsId').value = data ? data.id : 0;
            document.getElementById('hsImage').value = data ? (data.image_url||'') : '';
            document.getElementById('hsLink').value = data ? (data.link_url||'') : '';
            document.getElementById('hsTitle').value = data ? (data.title||'') : '';
            document.getElementById('hsSubtitle').value = data ? (data.subtitle||'') : '';
            document.getElementById('hsSort').value = data ? (data.sort_order||0) : 0;
            document.getElementById('hsActive').value = data ? (data.is_active||1) : 1;
            document.getElementById('homeSlideFormTitle').textContent = data ? '✏️ Редактировать слайд' : '➕ Новый слайд';
        }
        function editHomeSlide(data) { showHomeSlideForm(data); }
        function saveHomeSlide() {
            const fd = new FormData();
            fd.append('action', 'save_home_slide');
            fd.append('id', document.getElementById('hsId').value);
            fd.append('image_url', document.getElementById('hsImage').value);
            fd.append('link_url', document.getElementById('hsLink').value);
            fd.append('title', document.getElementById('hsTitle').value);
            fd.append('subtitle', document.getElementById('hsSubtitle').value);
            fd.append('sort_order', document.getElementById('hsSort').value);
            fd.append('is_active', document.getElementById('hsActive').value);
            fetch('/php/admin-handlers.php', { method: 'POST', body: fd }).then(r=>r.json()).then(data => {
                if (data.success) { loadHomeSlides(); document.getElementById('homeSlideForm').style.display='none'; alert('✅ Сохранено!'); }
                else alert('❌ ' + (data.message||'Ошибка'));
            }).catch(() => alert('❌ Ошибка соединения'));
        }
        document.addEventListener('DOMContentLoaded', loadHomeSlides);
        </script>
        <?php endif; ?>

        <!-- ========================================= -->
        <!-- НОВОСТИ И АКЦИИ -->
        <!-- ========================================= -->
        <?php if ($activeTab === 'news'): ?>
        <div class="section">
            <div class="section-header"><h2>📰 Новости и акции</h2></div>
            <div class="section-body">
                <div style="margin-bottom:16px;">
                    <button class="btn-primary" onclick="showNewsForm()">➕ Добавить</button>
                </div>
                <div id="newsList"></div>
                <div id="newsForm" style="display:none;margin-top:16px;background:#fafafa;border-radius:12px;padding:20px;border:1px solid #f0f0f0;">
                    <h3 style="margin:0 0 12px;font-size:1rem;font-weight:800;" id="newsFormTitle">Новая запись</h3>
                    <input type="hidden" id="nId" value="0">
                    <div class="admin-grid-2">
                        <div class="form-group"><label>Тип</label><select id="nType"><option value="news">📰 Новость</option><option value="promotion">🏷️ Акция</option></select></div>
                        <div class="form-group"><label>Название *</label><input type="text" id="nTitle" placeholder="Название"></div>
                        <div class="form-group"><label>Краткий текст</label><textarea id="nShort" rows="2" placeholder="Краткое описание"></textarea></div>
                        <div class="form-group"><label>Полный текст</label><textarea id="nFull" rows="4" placeholder="Полный текст (HTML)"></textarea></div>
                        <div class="form-group"><label>URL изображения</label><input type="text" id="nImage" placeholder="https://..."></div>
                        <div class="form-group"><label>Ссылка</label><input type="text" id="nLink" placeholder="https://..."></div>
                        <div class="form-group"><label>Дата начала</label><input type="date" id="nDateFrom"></div>
                        <div class="form-group"><label>Дата окончания</label><input type="date" id="nDateTo"></div>
                        <div class="form-group"><label>Сортировка</label><input type="number" id="nSort" value="0"></div>
                        <div class="form-group"><label>Активно</label><select id="nActive"><option value="1">Да</option><option value="0">Нет</option></select></div>
                    </div>
                    <button class="btn-primary" onclick="saveNews()">💾 Сохранить</button>
                    <button class="btn-primary btn-sm" onclick="document.getElementById('newsForm').style.display='none'" style="margin-left:8px;background:#999;">Отмена</button>
                </div>
            </div>
        </div>
        <script>
        function loadNews() {
            fetch('/php/admin-handlers.php?action=get_news_promotions').then(r=>r.json()).then(data=>{
                const container = document.getElementById('newsList');
                if (!data.success || !data.items || data.items.length===0) { container.innerHTML = '<p style="color:#999;text-align:center;padding:20px;">Нет записей</p>'; return; }
                let html = '<table><thead><tr><th>Тип</th><th>Название</th><th>Даты</th><th>Активно</th><th>Действия</th></tr></thead><tbody>';
                data.items.forEach(n => {
                    html += `<tr><td>${n.type === 'promotion' ? '🏷️' : '📰'}</td><td>${escapeHtml(n.title)}</td><td>${n.date_from||''} — ${n.date_to||''}</td><td>${n.is_active ? '✅' : '❌'}</td><td><button class="btn-primary btn-sm" onclick='editNews(${JSON.stringify(n).replace(/'/g,"&#39;")})'>✏️</button> <button class="btn-primary btn-sm btn-danger" onclick="if(confirm('Удалить?'))fetch('/php/admin-handlers.php',{method:'POST',headers:{\'Content-Type\':\'application/x-www-form-urlencoded\'},body:\'action=delete_news_promotion&id=${n.id}\'}).then(()=>loadNews())">🗑️</button></td></tr>`;
                });
                html += '</tbody></table>';
                container.innerHTML = html;
            }).catch(() => document.getElementById('newsList').innerHTML = '<p style="color:#999;">Ошибка</p>');
        }
        function showNewsForm(data) {
            const form = document.getElementById('newsForm'); form.style.display = 'block';
            document.getElementById('nId').value = data ? data.id : 0;
            document.getElementById('nType').value = data ? (data.type||'news') : 'news';
            document.getElementById('nTitle').value = data ? (data.title||'') : '';
            document.getElementById('nShort').value = data ? (data.short_text||'') : '';
            document.getElementById('nFull').value = data ? (data.full_text||'') : '';
            document.getElementById('nImage').value = data ? (data.image_url||'') : '';
            document.getElementById('nLink').value = data ? (data.link_url||'') : '';
            document.getElementById('nDateFrom').value = data ? (data.date_from||'') : '';
            document.getElementById('nDateTo').value = data ? (data.date_to||'') : '';
            document.getElementById('nSort').value = data ? (data.sort_order||0) : 0;
            document.getElementById('nActive').value = data ? (data.is_active||1) : 1;
            document.getElementById('newsFormTitle').textContent = data ? '✏️ Редактировать' : '➕ Новая запись';
        }
        function editNews(data) { showNewsForm(data); }
        function saveNews() {
            const fd = new FormData();
            fd.append('action', 'save_news_promotion');
            fd.append('id', document.getElementById('nId').value);
            fd.append('type', document.getElementById('nType').value);
            fd.append('title', document.getElementById('nTitle').value);
            fd.append('short_text', document.getElementById('nShort').value);
            fd.append('full_text', document.getElementById('nFull').value);
            fd.append('image_url', document.getElementById('nImage').value);
            fd.append('link_url', document.getElementById('nLink').value);
            fd.append('date_from', document.getElementById('nDateFrom').value);
            fd.append('date_to', document.getElementById('nDateTo').value);
            fd.append('sort_order', document.getElementById('nSort').value);
            fd.append('is_active', document.getElementById('nActive').value);
            fetch('/php/admin-handlers.php', { method: 'POST', body: fd }).then(r=>r.json()).then(data => {
                if (data.success) { loadNews(); document.getElementById('newsForm').style.display='none'; alert('✅ Сохранено!'); }
                else alert('❌ ' + (data.message||'Ошибка'));
            }).catch(() => alert('❌ Ошибка соединения'));
        }
        document.addEventListener('DOMContentLoaded', loadNews);
        </script>
        <?php endif; ?>

        <!-- ========================================= -->
        <!-- СТРАНИЦЫ САЙТА -->
        <!-- ========================================= -->
        <?php if ($activeTab === 'pages'): ?>
        <div class="section">
            <div class="section-header"><h2>📄 Страницы сайта</h2></div>
            <div class="section-body">
                <p style="color:#666;font-size:14px;margin-bottom:16px;">Управление страницами сайта: включение/отключение, отображение в меню.</p>
                <div id="pagesTree"></div>
                <div style="margin-top:16px;">
                    <button class="btn-primary" onclick="showPageForm()">➕ Добавить страницу</button>
                </div>
                <div id="pageForm" style="display:none;margin-top:16px;background:#fafafa;border-radius:12px;padding:20px;border:1px solid #f0f0f0;">
                    <h3 style="margin:0 0 12px;font-size:1rem;font-weight:800;" id="pageFormTitle">Новая страница</h3>
                    <input type="hidden" id="pId" value="0">
                    <div class="admin-grid-2">
                        <div class="form-group"><label>Slug *</label><input type="text" id="pSlug" placeholder="my-page"></div>
                        <div class="form-group"><label>Название *</label><input type="text" id="pTitle" placeholder="Моя страница"></div>
                        <div class="form-group"><label>Родительская страница</label><select id="pParent"><option value="">— Корень —</option></select></div>
                        <div class="form-group"><label>Сортировка</label><input type="number" id="pSort" value="0"></div>
                        <div class="form-group"><label>Включена</label><select id="pEnabled"><option value="1">Да</option><option value="0">Нет</option></select></div>
                        <div class="form-group"><label>Показывать в меню</label><select id="pMenu"><option value="1">Да</option><option value="0">Нет</option></select></div>
                        <div class="form-group" style="grid-column:1/-1;"><label>Содержимое (HTML)</label><textarea id="pContent" rows="6" placeholder="HTML-код страницы"></textarea></div>
                        <div class="form-group"><label>Meta Title</label><input type="text" id="pMetaTitle" placeholder="SEO заголовок"></div>
                        <div class="form-group"><label>Meta Description</label><textarea id="pMetaDesc" rows="2" placeholder="SEO описание"></textarea></div>
                    </div>
                    <button class="btn-primary" onclick="savePage()">💾 Сохранить</button>
                    <button class="btn-primary btn-sm" onclick="document.getElementById('pageForm').style.display='none'" style="margin-left:8px;background:#999;">Отмена</button>
                </div>
            </div>
        </div>
        <script>
        let allPages = [];
        function loadPages() {
            fetch('/php/admin-handlers.php?action=get_site_pages').then(r=>r.json()).then(data=>{
                if (!data.success) return;
                allPages = data.items || [];
                renderPagesTree(allPages);
                const sel = document.getElementById('pParent');
                sel.innerHTML = '<option value="">— Корень —</option>';
                allPages.forEach(p => { sel.innerHTML += `<option value="${p.id}">${escapeHtml(p.title)} (${p.slug})</option>`; });
            });
        }
        function renderPagesTree(pages) {
            const container = document.getElementById('pagesTree');
            if (!pages.length) { container.innerHTML = '<p style="color:#999;text-align:center;padding:20px;">Нет страниц</p>'; return; }
            const top = pages.filter(p => !p.parent_id);
            let html = '<div class="page-tree">';
            top.forEach(p => { html += renderPageNode(p, pages, 0); });
            html += '</div>';
            container.innerHTML = html;
        }
        function renderPageNode(page, all, depth) {
            const children = all.filter(p => parseInt(p.parent_id) === parseInt(page.id));
            let html = `<div class="page-tree-item" style="padding-left:${depth*20}px;">
                <span class="page-status ${page.is_enabled ? 'on' : 'off'}"></span>
                <span class="page-title">${escapeHtml(page.title)}</span>
                <span class="page-slug">/${page.slug}</span>
                <span style="font-size:0.78rem;color:#999;">${page.show_in_menu ? '📋 в меню' : '🔒 скрыта'}</span>
                <button class="btn-primary btn-sm" onclick='editPage(${JSON.stringify(page).replace(/'/g,"&#39;")})' style="margin-left:auto;">✏️</button>
                <button class="btn-primary btn-sm btn-danger" onclick="if(confirm('Удалить страницу?'))fetch('/php/admin-handlers.php',{method:'POST',headers:{\'Content-Type\':\'application/x-www-form-urlencoded\'},body:\'action=delete_site_page&id=${page.id}\'}).then(()=>loadPages())">🗑️</button>
            </div>`;
            if (children.length) {
                html += '<div class="page-tree-children">';
                children.forEach(c => { html += renderPageNode(c, all, depth + 1); });
                html += '</div>';
            }
            return html;
        }
        function showPageForm(data) {
            const form = document.getElementById('pageForm'); form.style.display = 'block';
            document.getElementById('pId').value = data ? data.id : 0;
            document.getElementById('pSlug').value = data ? (data.slug||'') : '';
            document.getElementById('pTitle').value = data ? (data.title||'') : '';
            document.getElementById('pParent').value = data ? (data.parent_id||'') : '';
            document.getElementById('pSort').value = data ? (data.sort_order||0) : 0;
            document.getElementById('pEnabled').value = data ? (data.is_enabled||1) : 1;
            document.getElementById('pMenu').value = data ? (data.show_in_menu||1) : 1;
            document.getElementById('pContent').value = data ? (data.content||'') : '';
            document.getElementById('pMetaTitle').value = data ? (data.meta_title||'') : '';
            document.getElementById('pMetaDesc').value = data ? (data.meta_description||'') : '';
            document.getElementById('pageFormTitle').textContent = data ? '✏️ Редактировать страницу' : '➕ Новая страница';
        }
        function editPage(data) { showPageForm(data); }
        function savePage() {
            const fd = new FormData();
            fd.append('action', 'save_site_page');
            fd.append('id', document.getElementById('pId').value);
            fd.append('slug', document.getElementById('pSlug').value);
            fd.append('title', document.getElementById('pTitle').value);
            fd.append('parent_id', document.getElementById('pParent').value);
            fd.append('sort_order', document.getElementById('pSort').value);
            fd.append('is_enabled', document.getElementById('pEnabled').value);
            fd.append('show_in_menu', document.getElementById('pMenu').value);
            fd.append('content', document.getElementById('pContent').value);
            fd.append('meta_title', document.getElementById('pMetaTitle').value);
            fd.append('meta_description', document.getElementById('pMetaDesc').value);
            fetch('/php/admin-handlers.php', { method: 'POST', body: fd }).then(r=>r.json()).then(data => {
                if (data.success) { loadPages(); document.getElementById('pageForm').style.display='none'; alert('✅ Сохранено!'); }
                else alert('❌ ' + (data.message||'Ошибка'));
            }).catch(() => alert('❌ Ошибка соединения'));
        }
        document.addEventListener('DOMContentLoaded', loadPages);
        </script>
        <?php endif; ?>

        <!-- ========================================= -->
        <!-- СТАТИСТИКА -->
        <!-- ========================================= -->
        <?php if ($activeTab === 'stats'): ?>
        <div class="section">
            <div class="section-header"><h2>📈 Статистика</h2></div>
            <div class="section-body">
                <div style="margin-bottom:20px;display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                    <label style="font-weight:700;font-size:0.9rem;">Период:</label>
                    <select id="statsPeriod" style="padding:8px 14px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;">
                        <option value="hour">По часам</option>
                        <option value="day" selected>По дням</option>
                        <option value="week">По неделям</option>
                        <option value="month">По месяцам</option>
                    </select>
                    <label style="font-weight:700;font-size:0.9rem;">От:</label>
                    <input type="date" id="statsFrom" value="<?= date('Y-m-d', strtotime('-30 days')) ?>" style="padding:8px 14px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;">
                    <label style="font-weight:700;font-size:0.9rem;">До:</label>
                    <input type="date" id="statsTo" value="<?= date('Y-m-d') ?>" style="padding:8px 14px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;">
                    <button class="btn-primary btn-sm" onclick="loadStats()">📊 Показать</button>
                </div>
                <div id="statsTotals" class="stats-grid"></div>
                <div class="admin-grid-2">
                    <div class="chart-container"><h3 style="margin:0 0 12px;font-size:1rem;font-weight:800;">👁️ Посещения</h3><div id="visitsChart" style="font-size:0.85rem;color:#666;"></div></div>
                    <div class="chart-container"><h3 style="margin:0 0 12px;font-size:1rem;font-weight:800;">📋 Заказы</h3><div id="ordersChart" style="font-size:0.85rem;color:#666;"></div></div>
                </div>
            </div>
        </div>
        <script>
        function loadStats() {
            const period = document.getElementById('statsPeriod').value;
            const from = document.getElementById('statsFrom').value;
            const to = document.getElementById('statsTo').value;
            fetch(`/php/admin-handlers.php?action=get_stats&period=${period}&from=${from}&to=${to}`)
                .then(r=>r.json()).then(data => {
                    if (!data.success) return;
                    const s = data.stats;
                    // Totals
                    document.getElementById('statsTotals').innerHTML = `
                        <div class="stat-card"><div class="stat-value">${s.totals.visits_today}</div><div class="stat-label">👁️ Посещений сегодня</div></div>
                        <div class="stat-card"><div class="stat-value">${s.totals.visits_total}</div><div class="stat-label">👁️ Всего посещений</div></div>
                        <div class="stat-card"><div class="stat-value">${s.totals.orders_today}</div><div class="stat-label">📋 Заказов сегодня</div></div>
                        <div class="stat-card"><div class="stat-value">${s.totals.orders_total}</div><div class="stat-label">📋 Всего заказов</div></div>
                        <div class="stat-card"><div class="stat-value">${numberFormat(s.totals.orders_sum_total)} ₽</div><div class="stat-label">💰 Сумма заказов</div></div>
                        <div class="stat-card"><div class="stat-value">${s.totals.products_total + s.totals.products_instock_total + s.totals.products_digital_total}</div><div class="stat-label">📦 Всего товаров</div></div>
                    `;
                    // Visits chart
                    let vHtml = s.visits && s.visits.length ? '<table style="font-size:0.82rem;"><tr><th>Период</th><th>Посещений</th></tr>' : '<p>Нет данных</p>';
                    if (s.visits) s.visits.forEach(v => { vHtml += `<tr><td>${v.period_label}</td><td><strong>${v.count}</strong></td></tr>`; });
                    if (s.visits && s.visits.length) vHtml += '</table>';
                    document.getElementById('visitsChart').innerHTML = vHtml;
                    // Orders chart
                    let oHtml = s.orders && s.orders.length ? '<table style="font-size:0.82rem;"><tr><th>Период</th><th>Заказов</th><th>Сумма</th></tr>' : '<p>Нет данных</p>';
                    if (s.orders) s.orders.forEach(o => { oHtml += `<tr><td>${o.period_label}</td><td><strong>${o.count}</strong></td><td>${numberFormat(o.total_sum)} ₽</td></tr>`; });
                    if (s.orders && s.orders.length) oHtml += '</table>';
                    document.getElementById('ordersChart').innerHTML = oHtml;
                }).catch(() => {});
        }
        document.addEventListener('DOMContentLoaded', loadStats);
        </script>
        <?php endif; ?>

        <!-- ========================================= -->
        <!-- РЕДАКТИРОВАНИЕ САЙТА (расширенное) -->
        <!-- ========================================= -->
        <?php if ($activeTab === 'site_editor'): ?>
        <?php
        $siteSettings = [];
        if (isset($pdo)) {
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $siteSettings[$row['setting_key']] = json_decode($row['setting_value'], true);
            }
        }
        $catalogView = $siteSettings['catalog_view'] ?? ['default_view' => 'grid', 'grid_columns' => 3];
        $charsProducts = $siteSettings['chars_products'] ?? [];
        $charsInstock = $siteSettings['chars_products_instock'] ?? [];
        $charsDigital = $siteSettings['chars_products_digital'] ?? [];
        $popupChars = $siteSettings['popup_chars'] ?? [];
        $siteBranding = $siteSettings['site_branding'] ?? ['favicon'=>'/icon/favicon.ico','site_logo'=>'/img/logo.png','kiosk_logo'=>'/img/logo.png'];
        $siteTheme = $siteSettings['site_theme'] ?? ['default_theme'=>'light','allow_theme_switch'=>true];
        $discountSettings = $siteSettings['discount_settings'] ?? ['show_discount_badge'=>true,'discount_label'=>'Скидка','sale_label'=>'Акция','new_label'=>'Новинка'];
        $editorSubtab = $_GET['subtab'] ?? 'catalog_view';
        ?>
        <div class="section">
            <div class="section-header"><h2>🎨 Редактирование сайта</h2><span class="badge badge-green">Настройки применяются сразу</span></div>
            <div class="section-body" style="padding:20px;">
                <div class="admin-tabs" style="margin-bottom:20px;">
                    <div class="tab-group">
                        <a href="/admin?tab=site_editor&subtab=catalog_view" class="admin-tab <?= $editorSubtab === 'catalog_view' ? 'active' : '' ?>">📱 Каталог</a>
                        <a href="/admin?tab=site_editor&subtab=chars_products" class="admin-tab <?= $editorSubtab === 'chars_products' ? 'active' : '' ?>">📦 Хар-ки (заказ)</a>
                        <a href="/admin?tab=site_editor&subtab=chars_instock" class="admin-tab <?= $editorSubtab === 'chars_instock' ? 'active' : '' ?>">📦 Хар-ки (наличие)</a>
                        <a href="/admin?tab=site_editor&subtab=chars_digital" class="admin-tab <?= $editorSubtab === 'chars_digital' ? 'active' : '' ?>">💻 Хар-ки (цифра)</a>
                        <a href="/admin?tab=site_editor&subtab=popup_chars" class="admin-tab <?= $editorSubtab === 'popup_chars' ? 'active' : '' ?>">🪟 Попап</a>
                        <a href="/admin?tab=site_editor&subtab=branding" class="admin-tab <?= $editorSubtab === 'branding' ? 'active' : '' ?>">🎯 Брендинг</a>
                        <a href="/admin?tab=site_editor&subtab=discounts" class="admin-tab <?= $editorSubtab === 'discounts' ? 'active' : '' ?>">🏷️ Скидки и плашки</a>
                        <a href="/admin?tab=site_editor&subtab=theme" class="admin-tab <?= $editorSubtab === 'theme' ? 'active' : '' ?>">🎨 Тема</a>
                    </div>
                </div>

                <!-- Отображение каталога -->
                <?php if ($editorSubtab === 'catalog_view'): ?>
                <form id="catalogViewForm">
                    <div class="form-row" style="max-width:600px;">
                        <div class="form-group"><label>Вид по умолчанию</label><select name="default_view"><option value="grid" <?= ($catalogView['default_view']??'grid')==='grid'?'selected':'' ?>>Плитка</option><option value="list" <?= ($catalogView['default_view']??'grid')==='list'?'selected':'' ?>>Список</option></select></div>
                        <div class="form-group"><label>Колонок в плитке</label><select name="grid_columns"><option value="2" <?= ($catalogView['grid_columns']??3)==2?'selected':'' ?>>2</option><option value="3" <?= ($catalogView['grid_columns']??3)==3?'selected':'' ?>>3</option><option value="4" <?= ($catalogView['grid_columns']??3)==4?'selected':'' ?>>4</option></select></div>
                    </div>
                    <button type="submit" class="btn-primary">💾 Сохранить</button>
                </form>
                <?php endif; ?>

                <!-- Характеристики товаров (под заказ) -->
                <?php if ($editorSubtab === 'chars_products'): ?>
                <form id="charsProductsForm">
                    <table><thead><tr><th style="width:40px;">Вкл</th><th>Поле в БД</th><th>Название</th></tr></thead><tbody>
                        <?php foreach ([['field'=>'dlina','label'=>'Длина'],['field'=>'shirina','label'=>'Ширина'],['field'=>'vysota','label'=>'Высота'],['field'=>'brand_name','label'=>'Бренд'],['field'=>'country_name','label'=>'Страна'],['field'=>'moroz','label'=>'Морозостойкий']] as $pf):
                            $ex = null; foreach($charsProducts as $cp) { if($cp['field']===$pf['field']) {$ex=$cp;break;} }
                            $en = $ex ? ($ex['enabled']??true) : true; $lb = $ex ? ($ex['label']??$pf['label']) : $pf['label'];
                        ?><tr><td><input type="checkbox" name="enabled[]" value="<?=$pf['field']?>" <?=$en?'checked':''?> style="width:20px;height:20px;"></td><td><code><?=$pf['field']?></code></td><td><input type="hidden" name="field[]" value="<?=$pf['field']?>"><input type="text" name="label[]" value="<?=htmlspecialchars($lb)?>" style="width:100%;padding:8px 12px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;"></td></tr>
                        <?php endforeach; ?>
                    </tbody></table>
                    <button type="submit" class="btn-primary" style="margin-top:16px;">💾 Сохранить</button>
                </form>
                <?php endif; ?>

                <!-- Характеристики (в наличии) -->
                <?php if ($editorSubtab === 'chars_instock'): ?>
                <form id="charsInstockForm">
                    <table><thead><tr><th style="width:40px;">Вкл</th><th>Поле в БД</th><th>Название</th></tr></thead><tbody>
                        <?php foreach ([['field'=>'dlina','label'=>'Длина'],['field'=>'shirina','label'=>'Ширина'],['field'=>'vysota','label'=>'Высота'],['field'=>'brand_name','label'=>'Бренд'],['field'=>'country_name','label'=>'Страна'],['field'=>'age','label'=>'Возраст'],['field'=>'material','label'=>'Материал'],['field'=>'moroz','label'=>'Морозостойкий']] as $pf):
                            $ex = null; foreach($charsInstock as $cp) { if($cp['field']===$pf['field']) {$ex=$cp;break;} }
                            $en = $ex ? ($ex['enabled']??true) : true; $lb = $ex ? ($ex['label']??$pf['label']) : $pf['label'];
                        ?><tr><td><input type="checkbox" name="enabled[]" value="<?=$pf['field']?>" <?=$en?'checked':''?> style="width:20px;height:20px;"></td><td><code><?=$pf['field']?></code></td><td><input type="hidden" name="field[]" value="<?=$pf['field']?>"><input type="text" name="label[]" value="<?=htmlspecialchars($lb)?>" style="width:100%;padding:8px 12px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;"></td></tr>
                        <?php endforeach; ?>
                    </tbody></table>
                    <button type="submit" class="btn-primary" style="margin-top:16px;">💾 Сохранить</button>
                </form>
                <?php endif; ?>

                <!-- Характеристики (цифровые) -->
                <?php if ($editorSubtab === 'chars_digital'): ?>
                <form id="charsDigitalForm">
                    <table><thead><tr><th style="width:40px;">Вкл</th><th>Поле в БД</th><th>Название</th></tr></thead><tbody>
                        <?php foreach ([['field'=>'old_price','label'=>'Старая цена'],['field'=>'file_url','label'=>'Файл']] as $pf):
                            $ex = null; foreach($charsDigital as $cp) { if($cp['field']===$pf['field']) {$ex=$cp;break;} }
                            $en = $ex ? ($ex['enabled']??true) : true; $lb = $ex ? ($ex['label']??$pf['label']) : $pf['label'];
                        ?><tr><td><input type="checkbox" name="enabled[]" value="<?=$pf['field']?>" <?=$en?'checked':''?> style="width:20px;height:20px;"></td><td><code><?=$pf['field']?></code></td><td><input type="hidden" name="field[]" value="<?=$pf['field']?>"><input type="text" name="label[]" value="<?=htmlspecialchars($lb)?>" style="width:100%;padding:8px 12px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;"></td></tr>
                        <?php endforeach; ?>
                    </tbody></table>
                    <button type="submit" class="btn-primary" style="margin-top:16px;">💾 Сохранить</button>
                </form>
                <?php endif; ?>

                <!-- Попап товара -->
                <?php if ($editorSubtab === 'popup_chars'): ?>
                <form id="popupCharsForm">
                    <table><thead><tr><th style="width:40px;">Вкл</th><th>Идентификатор</th><th>Название в попапе</th></tr></thead><tbody>
                        <?php foreach ([['field'=>'dimensions','label'=>'Габариты'],['field'=>'age','label'=>'Возраст'],['field'=>'material','label'=>'Материал'],['field'=>'brand','label'=>'Бренд'],['field'=>'country','label'=>'Страна'],['field'=>'moroz','label'=>'Морозостойкий']] as $pf):
                            $ex = null; foreach($popupChars as $cp) { if($cp['field']===$pf['field']) {$ex=$cp;break;} }
                            $en = $ex ? ($ex['enabled']??true) : true; $lb = $ex ? ($ex['label']??$pf['label']) : $pf['label'];
                        ?><tr><td><input type="checkbox" name="enabled[]" value="<?=$pf['field']?>" <?=$en?'checked':''?> style="width:20px;height:20px;"></td><td><code><?=$pf['field']?></code></td><td><input type="hidden" name="field[]" value="<?=$pf['field']?>"><input type="text" name="label[]" value="<?=htmlspecialchars($lb)?>" style="width:100%;padding:8px 12px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;"></td></tr>
                        <?php endforeach; ?>
                    </tbody></table>
                    <button type="submit" class="btn-primary" style="margin-top:16px;">💾 Сохранить</button>
                </form>
                <?php endif; ?>

                <!-- Брендинг -->
                <?php if ($editorSubtab === 'branding'): ?>
                <form id="brandingForm">
                    <div class="admin-grid-2" style="max-width:600px;">
                        <div class="form-group"><label>🔖 Favicon (URL)</label><input type="text" name="favicon" value="<?= htmlspecialchars($siteBranding['favicon']??'/icon/favicon.ico') ?>" placeholder="/icon/favicon.ico"></div>
                        <div class="form-group"><label>🖼️ Логотип сайта (URL)</label><input type="text" name="site_logo" value="<?= htmlspecialchars($siteBranding['site_logo']??'/img/logo.png') ?>" placeholder="/img/logo.png"></div>
                        <div class="form-group"><label>🖼️ Логотип киоска (URL)</label><input type="text" name="kiosk_logo" value="<?= htmlspecialchars($siteBranding['kiosk_logo']??'/img/logo.png') ?>" placeholder="/img/logo.png"></div>
                    </div>
                    <button type="submit" class="btn-primary">💾 Сохранить брендинг</button>
                </form>
                <?php endif; ?>

                <!-- Скидки и плашки -->
                <?php if ($editorSubtab === 'discounts'): ?>
                <form id="discountsForm">
                    <div class="admin-grid-2" style="max-width:600px;">
                        <div class="form-group"><label>Показывать бейдж скидки</label><select name="show_discount_badge"><option value="1" <?= ($discountSettings['show_discount_badge']??true)?'selected':'' ?>>Да</option><option value="0" <?= !($discountSettings['show_discount_badge']??true)?'selected':'' ?>>Нет</option></select></div>
                        <div class="form-group"><label>Текст для скидки</label><input type="text" name="discount_label" value="<?= htmlspecialchars($discountSettings['discount_label']??'Скидка') ?>"></div>
                        <div class="form-group"><label>Текст для "Акция"</label><input type="text" name="sale_label" value="<?= htmlspecialchars($discountSettings['sale_label']??'Акция') ?>"></div>
                        <div class="form-group"><label>Текст для "Новинка"</label><input type="text" name="new_label" value="<?= htmlspecialchars($discountSettings['new_label']??'Новинка') ?>"></div>
                    </div>
                    <button type="submit" class="btn-primary">💾 Сохранить настройки</button>
                </form>
                <?php endif; ?>

                <!-- Тема -->
                <?php if ($editorSubtab === 'theme'): ?>
                <form id="themeForm">
                    <div class="admin-grid-2" style="max-width:600px;">
                        <div class="form-group"><label>Тема по умолчанию</label><select name="default_theme"><option value="light" <?= ($siteTheme['default_theme']??'light')==='light'?'selected':'' ?>>Светлая</option><option value="dark" <?= ($siteTheme['default_theme']??'light')==='dark'?'selected':'' ?>>Тёмная</option></select></div>
                        <div class="form-group"><label>Разрешить переключение темы</label><select name="allow_theme_switch"><option value="1" <?= ($siteTheme['allow_theme_switch']??true)?'selected':'' ?>>Да</option><option value="0" <?= !($siteTheme['allow_theme_switch']??true)?'selected':'' ?>>Нет</option></select></div>
                    </div>
                    <button type="submit" class="btn-primary">💾 Сохранить тему</button>
                </form>
                <?php endif; ?>

            </div>
        </div>

        <script>
        function saveSiteSetting(key, data) {
            const fd = new FormData();
            fd.append('action', 'save_site_settings');
            fd.append('setting_key', key);
            fd.append('setting_value', JSON.stringify(data));
            return fetch('/php/admin-handlers.php', { method: 'POST', body: fd }).then(r=>r.json());
        }

        document.addEventListener('DOMContentLoaded', function() {
            // catalog_view
            const cf = document.getElementById('catalogViewForm');
            if (cf) cf.addEventListener('submit', function(e) {
                e.preventDefault();
                saveSiteSetting('catalog_view', { default_view: this.default_view.value, grid_columns: parseInt(this.grid_columns.value) })
                    .then(d => alert(d.success ? '✅ Сохранено!' : '❌ ' + (d.message||'Ошибка')));
            });

            // chars forms
            ['charsProductsForm', 'charsInstockForm', 'charsDigitalForm', 'popupCharsForm'].forEach(id => {
                const form = document.getElementById(id);
                if (!form) return;
                const keyMap = { charsProductsForm: 'chars_products', charsInstockForm: 'chars_products_instock', charsDigitalForm: 'chars_products_digital', popupCharsForm: 'popup_chars' };
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const fields = this.querySelectorAll('input[name="field[]"]');
                    const labels = this.querySelectorAll('input[name="label[]"]');
                    const enabled = Array.from(this.querySelectorAll('input[name="enabled[]"]:checked')).map(i => i.value);
                    const items = [];
                    fields.forEach((f, idx) => { items.push({ field: f.value, label: labels[idx] ? labels[idx].value : f.value, enabled: enabled.includes(f.value) }); });
                    saveSiteSetting(keyMap[id], items).then(d => alert(d.success ? '✅ Сохранено!' : '❌ ' + (d.message||'Ошибка')));
                });
            });

            // branding
            const bf = document.getElementById('brandingForm');
            if (bf) bf.addEventListener('submit', function(e) {
                e.preventDefault();
                saveSiteSetting('site_branding', { favicon: this.favicon.value, site_logo: this.site_logo.value, kiosk_logo: this.kiosk_logo.value })
                    .then(d => alert(d.success ? '✅ Сохранено!' : '❌ ' + (d.message||'Ошибка')));
            });

            // discounts
            const df = document.getElementById('discountsForm');
            if (df) df.addEventListener('submit', function(e) {
                e.preventDefault();
                saveSiteSetting('discount_settings', { show_discount_badge: parseInt(this.show_discount_badge.value), discount_label: this.discount_label.value, sale_label: this.sale_label.value, new_label: this.new_label.value })
                    .then(d => alert(d.success ? '✅ Сохранено!' : '❌ ' + (d.message||'Ошибка')));
            });

            // theme
            const tf = document.getElementById('themeForm');
            if (tf) tf.addEventListener('submit', function(e) {
                e.preventDefault();
                saveSiteSetting('site_theme', { default_theme: this.default_theme.value, allow_theme_switch: this.allow_theme_switch.value === '1' })
                    .then(d => alert(d.success ? '✅ Сохранено!' : '❌ ' + (d.message||'Ошибка')));
            });
        });
        </script>
        <?php endif; ?>

    </div>
</body>
</html>