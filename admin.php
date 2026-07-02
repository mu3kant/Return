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
        /* =========================================
           АДМИН-ПАНЕЛЬ — СТИЛИ
           ========================================= */
        .admin-wrapper {
            font-family: 'Nunito', system-ui, sans-serif;
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        .admin-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 24px;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.04);
            margin-bottom: 24px;
            border: 1px solid #f0f0f0;
        }
        .admin-header h1 {
            font-size: 1.4rem;
            font-weight: 800;
            margin: 0;
            color: #333;
        }
        .admin-header .admin-user {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.9rem;
            color: #999;
            font-weight: 600;
        }
        .admin-header .admin-logout {
            padding: 8px 16px;
            border-radius: 8px;
            border: 1px solid #e0e0e0;
            background: #fff;
            color: #666;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            font-size: 0.85rem;
            transition: all 0.2s;
        }
        .admin-header .admin-logout:hover {
            border-color: #e74c3c;
            color: #e74c3c;
        }

        /* Табы */
        .admin-tabs {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 24px;
        }
        .admin-tab {
            padding: 10px 20px;
            border-radius: 12px;
            background: #fff;
            border: 1px solid #e8e8e8;
            color: #666;
            font-weight: 700;
            font-size: 0.9rem;
            text-decoration: none;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .admin-tab:hover {
            border-color: #FF6B35;
            color: #FF6B35;
        }
        .admin-tab.active {
            background: linear-gradient(135deg, #FF6B35, #FF8F5E);
            border-color: transparent;
            color: #fff;
            box-shadow: 0 4px 12px rgba(255,107,53,0.25);
        }

        /* Секции */
        .section {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.04);
            border: 1px solid #f0f0f0;
            overflow: hidden;
        }
        .section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 16px 24px;
            border-bottom: 1px solid #f0f0f0;
        }
        .section-header h2 {
            margin: 0;
            font-size: 1.15rem;
            font-weight: 800;
            color: #333;
        }
        .section-body {
            padding: 20px 24px;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 12px;
            border-radius: 100px;
            font-size: 0.78rem;
            font-weight: 700;
        }
        .badge-green {
            background: #e8f5e9;
            color: #2e7d32;
        }
        .badge-blue {
            background: #e3f2fd;
            color: #1565c0;
        }
        .badge-orange {
            background: #fff3e0;
            color: #e65100;
        }

        .btn-primary {
            padding: 10px 24px;
            border-radius: 10px;
            border: none;
            background: linear-gradient(135deg, #FF6B35, #FF8F5E);
            color: #fff;
            font-weight: 700;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(255,107,53,0.3);
        }
        .btn-danger {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }
        .btn-danger:hover {
            box-shadow: 0 4px 12px rgba(231,76,60,0.3);
        }
        .btn-sm {
            padding: 6px 14px;
            font-size: 0.82rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }
        table th {
            text-align: left;
            padding: 10px 12px;
            font-weight: 700;
            color: #999;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #f0f0f0;
        }
        table td {
            padding: 10px 12px;
            border-bottom: 1px solid #f5f5f5;
            color: #333;
        }
        table tr:hover td {
            background: #fafafa;
        }

        .form-group {
            margin-bottom: 16px;
        }
        .form-group label {
            display: block;
            font-size: 0.82rem;
            font-weight: 700;
            color: #666;
            margin-bottom: 4px;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px 14px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 0.9rem;
            font-family: inherit;
            outline: none;
            transition: border-color 0.2s;
            box-sizing: border-box;
        }
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #FF6B35;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .tab-group {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: #fafafa;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            border: 1px solid #f0f0f0;
        }
        .stat-card .stat-value {
            font-size: 2rem;
            font-weight: 900;
            color: #FF6B35;
        }
        .stat-card .stat-label {
            font-size: 0.85rem;
            color: #999;
            font-weight: 600;
            margin-top: 4px;
        }

        .admin-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        @media (max-width: 768px) {
            .admin-grid-2 { grid-template-columns: 1fr; }
            .form-row { grid-template-columns: 1fr; }
            .admin-tabs { gap: 4px; }
            .admin-tab { font-size: 0.82rem; padding: 8px 14px; }
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <!-- Шапка -->
        <div class="admin-header">
            <h1>⚙️ Админ-панель «Город Детства»</h1>
            <div class="admin-user">
                <span>👤 mini-cityru</span>
                <a href="?logout=1" class="admin-logout">🚪 Выйти</a>
            </div>
        </div>

        <!-- Табы -->
        <div class="admin-tabs">
            <a href="/admin?tab=dashboard" class="admin-tab <?= $activeTab === 'dashboard' ? 'active' : '' ?>">📊 Дашборд</a>
            <a href="/admin?tab=products" class="admin-tab <?= $activeTab === 'products' ? 'active' : '' ?>">📦 Товары (под заказ)</a>
            <a href="/admin?tab=products_instock" class="admin-tab <?= $activeTab === 'products_instock' ? 'active' : '' ?>">✅ Товары в наличии</a>
            <a href="/admin?tab=products_digital" class="admin-tab <?= $activeTab === 'products_digital' ? 'active' : '' ?>">💻 Цифровые товары</a>
            <a href="/admin?tab=categories" class="admin-tab <?= $activeTab === 'categories' ? 'active' : '' ?>">📁 Категории</a>
            <a href="/admin?tab=orders" class="admin-tab <?= $activeTab === 'orders' ? 'active' : '' ?>">📋 Заказы</a>
            <a href="/admin?tab=import" class="admin-tab <?= $activeTab === 'import' ? 'active' : '' ?>">🔄 Импорт</a>
            <a href="/admin?tab=kiosk_slides" class="admin-tab <?= $activeTab === 'kiosk_slides' ? 'active' : '' ?>">🖼️ Слайды киоска</a>
            <a href="/admin?tab=site_editor" class="admin-tab <?= $activeTab === 'site_editor' ? 'active' : '' ?>">🎨 Редактирование сайта</a>
            <a href="/admin?tab=stats" class="admin-tab <?= $activeTab === 'stats' ? 'active' : '' ?>">📈 Статистика</a>
        </div>

        <!-- ========================================= -->
        <!-- ДАШБОРД -->
        <!-- ========================================= -->
        <?php if ($activeTab === 'dashboard'): ?>
        <div class="section">
            <div class="section-header">
                <h2>📊 Дашборд</h2>
            </div>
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
                    <div class="stat-card"><div class="stat-value"><?= $stats['products'] ?? 0 ?></div><div class="stat-label">📦 Товары под заказ</div></div>
                    <div class="stat-card"><div class="stat-value"><?= $stats['products_instock'] ?? 0 ?></div><div class="stat-label">✅ Товары в наличии</div></div>
                    <div class="stat-card"><div class="stat-value"><?= $stats['products_digital'] ?? 0 ?></div><div class="stat-label">💻 Цифровые товары</div></div>
                    <div class="stat-card"><div class="stat-value"><?= $stats['categories'] ?? 0 ?></div><div class="stat-label">📁 Категории</div></div>
                    <div class="stat-card"><div class="stat-value"><?= $stats['orders'] ?? 0 ?></div><div class="stat-label">📋 Заказы</div></div>
                    <div class="stat-card"><div class="stat-value"><?= $stats['visits_today'] ?? 0 ?></div><div class="stat-label">👁️ Посещений сегодня</div></div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ========================================= -->
        <!-- ТОВАРЫ (под заказ) -->
        <!-- ========================================= -->
        <?php if ($activeTab === 'products'): ?>
        <div class="section">
            <div class="section-header">
                <h2>📦 Товары (под заказ)</h2>
                <button class="btn-primary btn-sm" onclick="location.href='/admin?tab=products&action=edit'">➕ Добавить</button>
            </div>
            <div class="section-body">
                <?php
                $page = max(1, (int)($_GET['p'] ?? 1));
                $limit = 20;
                $offset = ($page - 1) * $limit;
                $search = $_GET['search'] ?? '';
                
                $where = '';
                $params = [];
                if ($search) {
                    $where = "WHERE (title LIKE ? OR article LIKE ? OR art LIKE ?)";
                    $s = '%' . $search . '%';
                    $params = [$s, $s, $s];
                }
                
                $total = (int)$pdo->query("SELECT COUNT(*) FROM products $where")->fetchColumn();
                $pages = max(1, ceil($total / $limit));
                
                $stmt = $pdo->prepare("SELECT id, art, title, article, price, count, brand_name, img_1, created_at FROM products $where ORDER BY id DESC LIMIT ? OFFSET ?");
                $stmt->execute(array_merge($params, [$limit, $offset]));
                $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
                ?>
                <div style="margin-bottom:16px;display:flex;gap:10px;">
                    <input type="text" id="searchProducts" placeholder="🔍 Поиск товаров..." value="<?= htmlspecialchars($search) ?>" style="flex:1;padding:10px 14px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;" onkeydown="if(event.key==='Enter'){const p=new URLSearchParams(location.search);p.set('search',this.value);p.delete('p');location.href='?'+p.toString();}">
                </div>
                <table>
                    <thead><tr><th>ID</th><th>Арт</th><th>Название</th><th>Цена</th><th>Остаток</th><th>Бренд</th><th>Действия</th></tr></thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= $item['id'] ?></td>
                            <td><?= htmlspecialchars($item['art'] ?? '') ?></td>
                            <td><?= htmlspecialchars($item['title']) ?></td>
                            <td><?= number_format($item['price'], 0, '.', ' ') ?> ₽</td>
                            <td><?= (int)$item['count'] ?></td>
                            <td><?= htmlspecialchars($item['brand_name'] ?? '') ?></td>
                            <td>
                                <a href="/admin?tab=products&action=edit&id=<?= $item['id'] ?>" class="btn-primary btn-sm">✏️</a>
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
            <div class="section-header">
                <h2>✅ Товары в наличии</h2>
            </div>
            <div class="section-body">
                <?php
                $page = max(1, (int)($_GET['p'] ?? 1));
                $limit = 20;
                $offset = ($page - 1) * $limit;
                $search = $_GET['search'] ?? '';
                
                $where = '';
                $params = [];
                if ($search) {
                    $where = "WHERE (title LIKE ? OR article LIKE ? OR art LIKE ?)";
                    $s = '%' . $search . '%';
                    $params = [$s, $s, $s];
                }
                
                $total = (int)$pdo->query("SELECT COUNT(*) FROM products_instock $where")->fetchColumn();
                $pages = max(1, ceil($total / $limit));
                
                $stmt = $pdo->prepare("SELECT id, art, title, article, price, quantity, brand_name, img_1, created_at FROM products_instock $where ORDER BY id DESC LIMIT ? OFFSET ?");
                $stmt->execute(array_merge($params, [$limit, $offset]));
                $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
                ?>
                <div style="margin-bottom:16px;">
                    <input type="text" id="searchInstock" placeholder="🔍 Поиск..." value="<?= htmlspecialchars($search) ?>" style="width:100%;padding:10px 14px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;" onkeydown="if(event.key==='Enter'){const p=new URLSearchParams(location.search);p.set('search',this.value);p.delete('p');location.href='?'+p.toString();}">
                </div>
                <table>
                    <thead><tr><th>ID</th><th>Арт</th><th>Название</th><th>Цена</th><th>Остаток</th><th>Бренд</th></tr></thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= $item['id'] ?></td>
                            <td><?= htmlspecialchars($item['art'] ?? '') ?></td>
                            <td><?= htmlspecialchars($item['title']) ?></td>
                            <td><?= number_format($item['price'], 0, '.', ' ') ?> ₽</td>
                            <td><?= (float)$item['quantity'] ?></td>
                            <td><?= htmlspecialchars($item['brand_name'] ?? '') ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($items)): ?><tr><td colspan="6" style="text-align:center;color:#999;padding:30px;">Нет товаров</td></tr><?php endif; ?>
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
            <div class="section-header">
                <h2>💻 Цифровые товары</h2>
            </div>
            <div class="section-body">
                <?php
                $page = max(1, (int)($_GET['p'] ?? 1));
                $limit = 20;
                $offset = ($page - 1) * $limit;
                
                $total = (int)$pdo->query("SELECT COUNT(*) FROM products_digital")->fetchColumn();
                $pages = max(1, ceil($total / $limit));
                
                $stmt = $pdo->query("SELECT id, title, price, old_price, is_active, sort_order, created_at FROM products_digital ORDER BY sort_order ASC, id DESC LIMIT $limit OFFSET $offset");
                $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
                ?>
                <table>
                    <thead><tr><th>ID</th><th>Название</th><th>Цена</th><th>Старая цена</th><th>Активен</th><th>Сортировка</th></tr></thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= $item['id'] ?></td>
                            <td><?= htmlspecialchars($item['title']) ?></td>
                            <td><?= number_format($item['price'], 0, '.', ' ') ?> ₽</td>
                            <td><?= $item['old_price'] ? number_format($item['old_price'], 0, '.', ' ') . ' ₽' : '—' ?></td>
                            <td><?= $item['is_active'] ? '✅' : '❌' ?></td>
                            <td><?= (int)$item['sort_order'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($items)): ?><tr><td colspan="6" style="text-align:center;color:#999;padding:30px;">Нет товаров</td></tr><?php endif; ?>
                    </tbody>
                </table>
                <?php if ($pages > 1): ?>
                <div style="display:flex;gap:6px;justify-content:center;margin-top:20px;">
                    <?php for ($i = 1; $i <= $pages; $i++): ?>
                        <a href="?tab=products_digital&p=<?= $i ?>" style="padding:8px 14px;border-radius:8px;border:1px solid #e0e0e0;text-decoration:none;color:#333;font-weight:700;<?= $i === $page ? 'background:#FF6B35;color:#fff;border-color:#FF6B35;' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ========================================= -->
        <!-- КАТЕГОРИИ -->
        <!-- ========================================= -->
        <?php if ($activeTab === 'categories'): ?>
        <div class="section">
            <div class="section-header">
                <h2>📁 Категории</h2>
            </div>
            <div class="section-body">
                <?php
                $cats = $pdo->query("SELECT id, parent_id, name FROM categories ORDER BY parent_id, name")->fetchAll(PDO::FETCH_ASSOC);
                ?>
                <table>
                    <thead><tr><th>ID</th><th>Название</th><th>Родитель</th></tr></thead>
                    <tbody>
                        <?php foreach ($cats as $cat): ?>
                        <tr>
                            <td><?= $cat['id'] ?></td>
                            <td><?= htmlspecialchars($cat['name']) ?></td>
                            <td><?= $cat['parent_id'] ? 'ID: ' . $cat['parent_id'] : '—' ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- ========================================= -->
        <!-- ЗАКАЗЫ -->
        <!-- ========================================= -->
        <?php if ($activeTab === 'orders'): ?>
        <div class="section">
            <div class="section-header">
                <h2>📋 Заказы</h2>
            </div>
            <div class="section-body">
                <?php
                $orders = $pdo->query("SELECT id, order_number, status, total_sum, total_items, phone, created_at FROM admin_orders ORDER BY created_at DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);
                ?>
                <table>
                    <thead><tr><th>№</th><th>Номер</th><th>Статус</th><th>Сумма</th><th>Товаров</th><th>Телефон</th><th>Дата</th></tr></thead>
                    <tbody>
                        <?php foreach ($orders as $o): ?>
                        <tr>
                            <td><?= $o['id'] ?></td>
                            <td><?= htmlspecialchars($o['order_number']) ?></td>
                            <td><?= htmlspecialchars($o['status']) ?></td>
                            <td><?= number_format($o['total_sum'], 0, '.', ' ') ?> ₽</td>
                            <td><?= (int)$o['total_items'] ?></td>
                            <td><?= htmlspecialchars($o['phone'] ?? '') ?></td>
                            <td><?= $o['created_at'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($orders)): ?><tr><td colspan="7" style="text-align:center;color:#999;padding:30px;">Нет заказов</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- ========================================= -->
        <!-- ИМПОРТ -->
        <!-- ========================================= -->
        <?php if ($activeTab === 'import'): ?>
        <div class="section">
            <div class="section-header">
                <h2>🔄 Импорт</h2>
            </div>
            <div class="section-body">
                <div class="admin-grid-2">
                    <div style="padding:20px;background:#fafafa;border-radius:12px;border:1px solid #f0f0f0;text-align:center;">
                        <h3 style="margin:0 0 12px;font-size:1.1rem;">📦 Урал Тойз</h3>
                        <p style="color:#999;font-size:0.9rem;margin-bottom:16px;">Импорт товаров и категорий из XML Урал Тойз</p>
                        <button class="btn-primary" onclick="runImport('ural')">🚀 Запустить импорт</button>
                        <div id="importResultUral" style="margin-top:12px;font-size:0.85rem;color:#666;"></div>
                    </div>
                    <div style="padding:20px;background:#fafafa;border-radius:12px;border:1px solid #f0f0f0;text-align:center;">
                        <h3 style="margin:0 0 12px;font-size:1.1rem;">📦 МойСклад</h3>
                        <p style="color:#999;font-size:0.9rem;margin-bottom:16px;">Импорт товаров в наличии из МойСклад</p>
                        <button class="btn-primary" onclick="runImport('moysklad')">🚀 Запустить импорт</button>
                        <div id="importResultMoysklad" style="margin-top:12px;font-size:0.85rem;color:#666;"></div>
                    </div>
                </div>
            </div>
        </div>
        <script>
        function runImport(type) {
            const btn = event.target;
            const resultDiv = document.getElementById('importResult' + (type === 'ural' ? 'Ural' : 'Moysklad'));
            btn.disabled = true;
            btn.textContent = '⏳ Импорт...';
            resultDiv.textContent = 'Запуск...';
            
            fetch('/php/admin-handlers.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'action=run_import_' + type
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    resultDiv.innerHTML = '✅ Импорт выполнен' + (data.output ? '<br><pre style="font-size:0.78rem;text-align:left;max-height:200px;overflow:auto;">' + data.output + '</pre>' : '');
                } else {
                    resultDiv.textContent = '❌ Ошибка: ' + (data.message || 'неизвестная');
                }
            })
            .catch(err => {
                resultDiv.textContent = '❌ Ошибка соединения';
            })
            .finally(() => {
                btn.disabled = false;
                btn.textContent = '🚀 Запустить импорт';
            });
        }
        </script>
        <?php endif; ?>

        <!-- ========================================= -->
        <!-- СЛАЙДЫ КИОСКА -->
        <!-- ========================================= -->
        <?php if ($activeTab === 'kiosk_slides'): ?>
        <div class="section">
            <div class="section-header">
                <h2>🖼️ Слайды киоска</h2>
            </div>
            <div class="section-body">
                <?php
                $slides = $pdo->query("SELECT id, image_url, sort_order, is_active, created_at FROM kiosk_slides ORDER BY sort_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
                ?>
                <table>
                    <thead><tr><th>ID</th><th>Изображение</th><th>Сортировка</th><th>Активен</th><th>Действия</th></tr></thead>
                    <tbody>
                        <?php foreach ($slides as $s): ?>
                        <tr>
                            <td><?= $s['id'] ?></td>
                            <td><img src="<?= htmlspecialchars($s['image_url']) ?>" style="height:40px;border-radius:6px;" alt=""></td>
                            <td><?= (int)$s['sort_order'] ?></td>
                            <td><?= $s['is_active'] ? '✅' : '❌' ?></td>
                            <td>
                                <button class="btn-primary btn-sm btn-danger" onclick="if(confirm('Удалить слайд?'))fetch('/php/admin-handlers.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'action=delete_kiosk_slide&id=<?= $s['id'] ?>'}).then(()=>location.reload())">🗑️</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- ========================================= -->
        <!-- СТАТИСТИКА -->
        <!-- ========================================= -->
        <?php if ($activeTab === 'stats'): ?>
        <div class="section">
            <div class="section-header">
                <h2>📈 Статистика</h2>
            </div>
            <div class="section-body">
                <p style="color:#999;">Статистика посещений и активности</p>
                <?php
                $visitsToday = (int)$pdo->query("SELECT COUNT(*) FROM admin_visits WHERE DATE(visited_at) = CURDATE()")->fetchColumn();
                $visitsWeek = (int)$pdo->query("SELECT COUNT(*) FROM admin_visits WHERE visited_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
                $visitsMonth = (int)$pdo->query("SELECT COUNT(*) FROM admin_visits WHERE visited_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->fetchColumn();
                $ordersTotal = (int)$pdo->query("SELECT COUNT(*) FROM admin_orders")->fetchColumn();
                ?>
                <div class="stats-grid">
                    <div class="stat-card"><div class="stat-value"><?= $visitsToday ?></div><div class="stat-label">👁️ Сегодня</div></div>
                    <div class="stat-card"><div class="stat-value"><?= $visitsWeek ?></div><div class="stat-label">📅 За неделю</div></div>
                    <div class="stat-card"><div class="stat-value"><?= $visitsMonth ?></div><div class="stat-label">📅 За месяц</div></div>
                    <div class="stat-card"><div class="stat-value"><?= $ordersTotal ?></div><div class="stat-label">📋 Всего заказов</div></div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ========================================= -->
        <!-- РЕДАКТИРОВАНИЕ САЙТА -->
        <!-- ========================================= -->
        <?php if ($activeTab === 'site_editor'): ?>
        
        <?php
        // Загружаем настройки из БД
        $siteSettings = [];
        if (isset($pdo)) {
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $siteSettings[$row['setting_key']] = json_decode($row['setting_value'], true);
            }
        }
        
        // Значения по умолчанию
        $catalogView = $siteSettings['catalog_view'] ?? ['default_view' => 'grid', 'grid_columns' => 3];
        $charsProducts = $siteSettings['chars_products'] ?? [];
        $charsInstock = $siteSettings['chars_products_instock'] ?? [];
        $charsDigital = $siteSettings['chars_products_digital'] ?? [];
        $popupChars = $siteSettings['popup_chars'] ?? [];
        ?>
        
        <div class="section">
            <div class="section-header">
                <h2>🎨 Редактирование сайта</h2>
                <span class="badge badge-green">Настройки применяются сразу</span>
            </div>
            <div class="section-body" style="padding:20px;">
                
                <!-- Подвкладки -->
                <?php
                $editorSubtab = $_GET['subtab'] ?? 'catalog_view';
                ?>
                <div class="admin-tabs" style="margin-bottom:20px;">
                    <div class="tab-group">
                        <a href="/admin?tab=site_editor&subtab=catalog_view" class="admin-tab <?= $editorSubtab === 'catalog_view' ? 'active' : '' ?>">📱 Отображение каталога</a>
                        <a href="/admin?tab=site_editor&subtab=chars_products" class="admin-tab <?= $editorSubtab === 'chars_products' ? 'active' : '' ?>">📦 Характеристики (под заказ)</a>
                        <a href="/admin?tab=site_editor&subtab=chars_instock" class="admin-tab <?= $editorSubtab === 'chars_instock' ? 'active' : '' ?>">📦 Характеристики (в наличии)</a>
                        <a href="/admin?tab=site_editor&subtab=chars_digital" class="admin-tab <?= $editorSubtab === 'chars_digital' ? 'active' : '' ?>">💻 Характеристики (цифровые)</a>
                        <a href="/admin?tab=site_editor&subtab=popup_chars" class="admin-tab <?= $editorSubtab === 'popup_chars' ? 'active' : '' ?>">🪟 Попап товара</a>
                    </div>
                </div>
                
                <!-- A) Отображение каталога -->
                <?php if ($editorSubtab === 'catalog_view'): ?>
                <form id="catalogViewForm" onsubmit="return saveSiteSettings(event, 'catalog_view')">
                    <div class="form-row" style="display:grid;grid-template-columns:1fr 1fr;gap:20px;max-width:600px;">
                        <div>
                            <label style="display:block;font-size:12px;font-weight:700;color:#666;margin-bottom:6px;text-transform:uppercase;">Вид по умолчанию</label>
                            <select name="default_view" style="width:100%;padding:10px 14px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;font-family:inherit;">
                                <option value="grid" <?= ($catalogView['default_view'] ?? 'grid') === 'grid' ? 'selected' : '' ?>>Плитка</option>
                                <option value="list" <?= ($catalogView['default_view'] ?? 'grid') === 'list' ? 'selected' : '' ?>>Список</option>
                            </select>
                        </div>
                        <div>
                            <label style="display:block;font-size:12px;font-weight:700;color:#666;margin-bottom:6px;text-transform:uppercase;">Колонок в плитке</label>
                            <select name="grid_columns" style="width:100%;padding:10px 14px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;font-family:inherit;">
                                <option value="2" <?= ($catalogView['grid_columns'] ?? 3) == 2 ? 'selected' : '' ?>>2 колонки</option>
                                <option value="3" <?= ($catalogView['grid_columns'] ?? 3) == 3 ? 'selected' : '' ?>>3 колонки</option>
                                <option value="4" <?= ($catalogView['grid_columns'] ?? 3) == 4 ? 'selected' : '' ?>>4 колонки</option>
                            </select>
                        </div>
                    </div>
                    <div style="margin-top:20px;">
                        <button type="submit" class="btn-primary">💾 Сохранить настройки отображения</button>
                    </div>
                </form>
                <?php endif; ?>
                
                <!-- B) Характеристики — Товары под заказ -->
                <?php if ($editorSubtab === 'chars_products'): ?>
                <p style="color:#666;font-size:14px;margin-bottom:16px;">Настройте, какие поля из таблицы <code>products</code> показывать как характеристики и как они называются.</p>
                <form id="charsProductsForm" onsubmit="return saveSiteSettings(event, 'chars_products')">
                    <table>
                        <thead>
                            <tr>
                                <th style="width:40px;">Вкл</th>
                                <th>Поле в БД</th>
                                <th>Название характеристики</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $productFields = [
                                ['field' => 'dlina', 'label' => 'Длина'],
                                ['field' => 'shirina', 'label' => 'Ширина'],
                                ['field' => 'vysota', 'label' => 'Высота'],
                                ['field' => 'brand_name', 'label' => 'Бренд'],
                                ['field' => 'country_name', 'label' => 'Страна'],
                                ['field' => 'moroz', 'label' => 'Морозостойкий'],
                            ];
                            foreach ($productFields as $pf):
                                $existing = null;
                                foreach ($charsProducts as $cp) {
                                    if ($cp['field'] === $pf['field']) { $existing = $cp; break; }
                                }
                                $enabled = $existing ? ($existing['enabled'] ?? true) : true;
                                $label = $existing ? ($existing['label'] ?? $pf['label']) : $pf['label'];
                            ?>
                            <tr>
                                <td style="text-align:center;">
                                    <input type="checkbox" name="enabled[]" value="<?= $pf['field'] ?>" <?= $enabled ? 'checked' : '' ?> style="width:20px;height:20px;">
                                </td>
                                <td><code><?= $pf['field'] ?></code></td>
                                <td>
                                    <input type="hidden" name="field[]" value="<?= $pf['field'] ?>">
                                    <input type="text" name="label[]" value="<?= htmlspecialchars($label) ?>" style="width:100%;padding:8px 12px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;font-family:inherit;">
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div style="margin-top:16px;">
                        <button type="submit" class="btn-primary">💾 Сохранить характеристики</button>
                    </div>
                </form>
                <?php endif; ?>
                
                <!-- C) Характеристики — Товары в наличии -->
                <?php if ($editorSubtab === 'chars_instock'): ?>
                <p style="color:#666;font-size:14px;margin-bottom:16px;">Настройте, какие поля из таблицы <code>products_instock</code> показывать как характеристики.</p>
                <form id="charsInstockForm" onsubmit="return saveSiteSettings(event, 'chars_products_instock')">
                    <table>
                        <thead>
                            <tr>
                                <th style="width:40px;">Вкл</th>
                                <th>Поле в БД</th>
                                <th>Название характеристики</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $instockFields = [
                                ['field' => 'dlina', 'label' => 'Длина'],
                                ['field' => 'shirina', 'label' => 'Ширина'],
                                ['field' => 'vysota', 'label' => 'Высота'],
                                ['field' => 'brand_name', 'label' => 'Бренд'],
                                ['field' => 'country_name', 'label' => 'Страна'],
                                ['field' => 'age', 'label' => 'Возраст'],
                                ['field' => 'material', 'label' => 'Материал'],
                                ['field' => 'moroz', 'label' => 'Морозостойкий'],
                            ];
                            foreach ($instockFields as $pf):
                                $existing = null;
                                foreach ($charsInstock as $cp) {
                                    if ($cp['field'] === $pf['field']) { $existing = $cp; break; }
                                }
                                $enabled = $existing ? ($existing['enabled'] ?? true) : true;
                                $label = $existing ? ($existing['label'] ?? $pf['label']) : $pf['label'];
                            ?>
                            <tr>
                                <td style="text-align:center;">
                                    <input type="checkbox" name="enabled[]" value="<?= $pf['field'] ?>" <?= $enabled ? 'checked' : '' ?> style="width:20px;height:20px;">
                                </td>
                                <td><code><?= $pf['field'] ?></code></td>
                                <td>
                                    <input type="hidden" name="field[]" value="<?= $pf['field'] ?>">
                                    <input type="text" name="label[]" value="<?= htmlspecialchars($label) ?>" style="width:100%;padding:8px 12px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;font-family:inherit;">
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div style="margin-top:16px;">
                        <button type="submit" class="btn-primary">💾 Сохранить характеристики</button>
                    </div>
                </form>
                <?php endif; ?>
                
                <!-- D) Характеристики — Цифровые товары -->
                <?php if ($editorSubtab === 'chars_digital'): ?>
                <p style="color:#666;font-size:14px;margin-bottom:16px;">Настройте, какие поля из таблицы <code>products_digital</code> показывать как характеристики.</p>
                <form id="charsDigitalForm" onsubmit="return saveSiteSettings(event, 'chars_products_digital')">
                    <table>
                        <thead>
                            <tr>
                                <th style="width:40px;">Вкл</th>
                                <th>Поле в БД</th>
                                <th>Название характеристики</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $digitalFields = [
                                ['field' => 'old_price', 'label' => 'Старая цена'],
                                ['field' => 'file_url', 'label' => 'Файл'],
                            ];
                            foreach ($digitalFields as $pf):
                                $existing = null;
                                foreach ($charsDigital as $cp) {
                                    if ($cp['field'] === $pf['field']) { $existing = $cp; break; }
                                }
                                $enabled = $existing ? ($existing['enabled'] ?? true) : true;
                                $label = $existing ? ($existing['label'] ?? $pf['label']) : $pf['label'];
                            ?>
                            <tr>
                                <td style="text-align:center;">
                                    <input type="checkbox" name="enabled[]" value="<?= $pf['field'] ?>" <?= $enabled ? 'checked' : '' ?> style="width:20px;height:20px;">
                                </td>
                                <td><code><?= $pf['field'] ?></code></td>
                                <td>
                                    <input type="hidden" name="field[]" value="<?= $pf['field'] ?>">
                                    <input type="text" name="label[]" value="<?= htmlspecialchars($label) ?>" style="width:100%;padding:8px 12px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;font-family:inherit;">
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div style="margin-top:16px;">
                        <button type="submit" class="btn-primary">💾 Сохранить характеристики</button>
                    </div>
                </form>
                <?php endif; ?>
                
                <!-- E) Попап товара -->
                <?php if ($editorSubtab === 'popup_chars'): ?>
                <p style="color:#666;font-size:14px;margin-bottom:16px;">Настройте, какие характеристики показывать в попапе товара и их названия.</p>
                <form id="popupCharsForm" onsubmit="return saveSiteSettings(event, 'popup_chars')">
                    <table>
                        <thead>
                            <tr>
                                <th style="width:40px;">Вкл</th>
                                <th>Идентификатор</th>
                                <th>Название в попапе</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $popupFields = [
                                ['field' => 'dimensions', 'label' => 'Габариты'],
                                ['field' => 'age', 'label' => 'Возраст'],
                                ['field' => 'material', 'label' => 'Материал'],
                                ['field' => 'brand', 'label' => 'Бренд'],
                                ['field' => 'country', 'label' => 'Страна'],
                                ['field' => 'moroz', 'label' => 'Морозостойкий'],
                            ];
                            foreach ($popupFields as $pf):
                                $existing = null;
                                foreach ($popupChars as $cp) {
                                    if ($cp['field'] === $pf['field']) { $existing = $cp; break; }
                                }
                                $enabled = $existing ? ($existing['enabled'] ?? true) : true;
                                $label = $existing ? ($existing['label'] ?? $pf['label']) : $pf['label'];
                            ?>
                            <tr>
                                <td style="text-align:center;">
                                    <input type="checkbox" name="enabled[]" value="<?= $pf['field'] ?>" <?= $enabled ? 'checked' : '' ?> style="width:20px;height:20px;">
                                </td>
                                <td><code><?= $pf['field'] ?></code></td>
                                <td>
                                    <input type="hidden" name="field[]" value="<?= $pf['field'] ?>">
                                    <input type="text" name="label[]" value="<?= htmlspecialchars($label) ?>" style="width:100%;padding:8px 12px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;font-family:inherit;">
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div style="margin-top:16px;">
                        <button type="submit" class="btn-primary">💾 Сохранить настройки попапа</button>
                    </div>
                </form>
                <?php endif; ?>
                
            </div>
        </div>
        
        <script>
        function saveSiteSettings(event, key) {
            event.preventDefault();
            const form = event.target;
            const fd = new FormData();
            fd.append('action', 'save_site_settings');
            fd.append('setting_key', key);
            
            // Собираем массив настроек
            const fields = form.querySelectorAll('input[name="field[]"]');
            const labels = form.querySelectorAll('input[name="label[]"]');
            const enabledInputs = form.querySelectorAll('input[name="enabled[]"]:checked');
            const enabledValues = Array.from(enabledInputs).map(i => i.value);
            
            const items = [];
            fields.forEach((f, idx) => {
                items.push({
                    field: f.value,
                    label: labels[idx] ? labels[idx].value : f.value,
                    enabled: enabledValues.includes(f.value)
                });
            });
            
            fd.append('setting_value', JSON.stringify(items));
            
            fetch('php/admin-handlers.php', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        alert('✅ Настройки сохранены!');
                    } else {
                        alert('❌ Ошибка: ' + (data.message || 'неизвестная ошибка'));
                    }
                })
                .catch(() => alert('❌ Ошибка соединения'));
            return false;
        }
        
        // Обработчик для catalog_view (отдельно, т.к. струк другая)
        document.addEventListener('DOMContentLoaded', function() {
            const catalogForm = document.getElementById('catalogViewForm');
            if (catalogForm) {
                catalogForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const fd = new FormData();
                    fd.append('action', 'save_site_settings');
                    fd.append('setting_key', 'catalog_view');
                    fd.append('setting_value', JSON.stringify({
                        default_view: this.querySelector('[name="default_view"]').value,
                        grid_columns: parseInt(this.querySelector('[name="grid_columns"]').value)
                    }));
                    
                    fetch('php/admin-handlers.php', { method: 'POST', body: fd })
                        .then(r => r.json())
                        .then(data => {
                            if (data.success) alert('✅ Настройки отображения сохранены!');
                            else alert('❌ Ошибка: ' + (data.message || 'неизвестная ошибка'));
                        })
                        .catch(() => alert('❌ Ошибка соединения'));
                });
            }
        });
        </script>
        
        <?php endif; ?>

    </div>
</body>
</html>