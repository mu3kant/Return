<?php
session_start();
/**
 * digital.php — каталог цифровых товаров
 */
require_once __DIR__ . '/config/config_digital.php';
?><!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Цифровые товары — Город Детства</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/catalog.css">
    <style>
        .digital-header {
            text-align: center;
            padding: 40px 20px 20px;
            max-width: 900px;
            margin: 0 auto;
        }
        .digital-header h1 {
            font-size: clamp(1.8rem, 4vw, 2.5rem);
            font-weight: 900;
            background: var(--gradient-sunset);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 8px;
        }
        .digital-header .subtitle {
            color: var(--text-secondary);
            font-size: 1.05rem;
            font-weight: 600;
        }

        /* Категории */
        .digital-categories {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
            padding: 20px;
            max-width: 900px;
            margin: 0 auto;
        }
        .digital-categories a {
            padding: 10px 22px;
            border-radius: var(--radius-full);
            background: #fff;
            border: 2px solid #e0e0e0;
            color: var(--text-primary);
            font-weight: 700;
            font-size: 0.95rem;
            text-decoration: none;
            transition: all 0.25s ease;
        }
        .digital-categories a:hover {
            border-color: var(--color-orange);
            color: var(--color-orange);
            transform: translateY(-2px);
        }
        .digital-categories a.active {
            background: var(--gradient-sunset);
            border-color: transparent;
            color: #fff;
            box-shadow: 0 4px 15px rgba(255,107,53,0.3);
        }

        /* Сетка цифровых товаров */
        .digital-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            padding: 20px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .digital-card {
            background: #fff;
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            border: 2px solid transparent;
        }
        .digital-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
            border-color: var(--color-orange);
        }

        .digital-card-img {
            height: 180px;
            background: linear-gradient(135deg, #00B4D8, #0077B6);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3.5rem;
            position: relative;
        }
        .digital-card-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .digital-card-img .placeholder-icon {
            opacity: 0.3;
            filter: brightness(0) invert(1);
        }
        .digital-card-body {
            padding: 16px 20px 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        .digital-card-body h3 {
            font-size: 1.05rem;
            font-weight: 800;
            margin-bottom: 8px;
            color: var(--text-primary);
            line-height: 1.3;
        }
        .digital-card-body .desc {
            font-size: 0.88rem;
            color: var(--text-secondary);
            margin-bottom: 12px;
            flex: 1;
            line-height: 1.5;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .digital-card-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .digital-price {
            font-size: 1.4rem;
            font-weight: 900;
            color: var(--color-orange);
        }
        .digital-price .old {
            font-size: 0.95rem;
            color: #999;
            text-decoration: line-through;
            font-weight: 600;
            margin-right: 8px;
        }
        .digital-card-footer .btn-buy {
            padding: 10px 20px;
            background: var(--gradient-sunset);
            color: #fff;
            border: none;
            border-radius: var(--radius-full);
            font-weight: 700;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.25s ease;
            font-family: inherit;
            white-space: nowrap;
            text-decoration: none;
        }
        .digital-card-footer .btn-buy:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 15px rgba(255,107,53,0.3);
        }

        .digital-empty {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-secondary);
        }
        .digital-empty .empty-icon {
            font-size: 4rem;
            margin-bottom: 16px;
        }
        .digital-empty p {
            font-size: 1.1rem;
            font-weight: 600;
        }

        /* Список */
        .digital-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
            padding: 20px;
            max-width: 1200px;
            margin: 0 auto;
        }
        .digital-list-item {
            display: flex;
            align-items: center;
            gap: 16px;
            background: #fff;
            border-radius: var(--radius-lg);
            padding: 16px 20px;
            box-shadow: var(--shadow-sm);
            transition: all 0.2s;
        }
        .digital-list-item:hover {
            box-shadow: var(--shadow-md);
        }
        .digital-list-img {
            width: 80px;
            height: 80px;
            border-radius: 12px;
            background: linear-gradient(135deg, #00B4D8, #0077B6);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            flex-shrink: 0;
            overflow: hidden;
        }
        .digital-list-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .digital-list-info {
            flex: 1;
            min-width: 0;
        }
        .digital-list-info h3 {
            font-size: 1rem;
            font-weight: 800;
            margin-bottom: 4px;
        }
        .digital-list-info .desc {
            font-size: 0.85rem;
            color: var(--text-secondary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .digital-list-price {
            font-size: 1.2rem;
            font-weight: 900;
            color: var(--color-orange);
            white-space: nowrap;
        }
        .digital-list-price .old {
            font-size: 0.85rem;
            color: #999;
            text-decoration: line-through;
            font-weight: 600;
            margin-right: 8px;
        }
        .digital-list-actions {
            flex-shrink: 0;
        }

        @media (max-width: 600px) {
            .digital-grid {
                grid-template-columns: 1fr;
                padding: 12px;
            }
            .digital-list-item {
                flex-wrap: wrap;
            }
            .digital-list-actions {
                width: 100%;
            }
            .digital-list-actions .btn-buy {
                width: 100%;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <main class="page-content">
        <div class="digital-header">
            <h1>💻 Цифровые товары</h1>
            <p class="subtitle">Обучающие программы, пособия, шаблоны и многое другое</p>
        </div>

        <!-- Категории -->
        <?php if (!empty($allCategories)): 
            $topCats = [];
            foreach ($allCategories as $c) {
                if (!$c['parent_id']) $topCats[] = $c;
            }
        ?>
        <div class="digital-categories">
            <a href="/digital" class="<?= !$currentCatId ? 'active' : '' ?>">🏠 Все</a>
            <?php foreach ($topCats as $cat): ?>
                <a href="/digital?cat=<?= $cat['id'] ?>" class="<?= $currentCatId === (int)$cat['id'] ? 'active' : '' ?>">
                    <?= htmlspecialchars($cat['name']) ?>
                </a>
                <?php foreach ($allCategories as $child): 
                    if ((int)$child['parent_id'] === (int)$cat['id']): ?>
                    <a href="/digital?cat=<?= $child['id'] ?>" class="<?= $currentCatId === (int)$child['id'] ? 'active' : '' ?>" style="font-size:0.85rem;">
                        ─ <?= htmlspecialchars($child['name']) ?>
                    </a>
                <?php endif; endforeach; ?>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Счётчик -->
        <div style="text-align:center;padding:0 20px;color:#999;font-size:14px;font-weight:600;">
            Товаров: <?= (int)$totalProducts ?>
        </div>

        <!-- Переключатель вида -->
        <div style="display:flex;justify-content:center;gap:8px;padding:16px 20px;">
            <button type="button" class="view-btn active" data-view="grid" onclick="switchDigitalView('grid')">
                <svg class="icon-grid" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px;">
                    <rect x="3" y="3" width="7" height="7"></rect>
                    <rect x="14" y="3" width="7" height="7"></rect>
                    <rect x="3" y="14" width="7" height="7"></rect>
                    <rect x="14" y="14" width="7" height="7"></rect>
                </svg>
                Плитка
            </button>
            <button type="button" class="view-btn" data-view="list" onclick="switchDigitalView('list')">
                <svg class="icon-list" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:16px;height:16px;">
                    <line x1="8" y1="6" x2="21" y2="6"></line>
                    <line x1="8" y1="12" x2="21" y2="12"></line>
                    <line x1="8" y1="18" x2="21" y2="18"></line>
                </svg>
                Список
            </button>
        </div>

        <!-- Товары -->
        <?php if (!empty($products)): ?>
        
        <!-- Сетка -->
        <div class="digital-grid" id="digitalGrid">
            <?php foreach ($products as $item): ?>
            <div class="digital-card">
                <div class="digital-card-img">
                    <?php if ($item['img']): ?>
                        <img src="<?= htmlspecialchars($item['img']) ?>" alt="<?= htmlspecialchars($item['title']) ?>" loading="lazy">
                    <?php else: ?>
                        <div style="font-size:3.5rem;opacity:0.3;filter:brightness(0) invert(1);">💻</div>
                    <?php endif; ?>
                </div>
                <div class="digital-card-body">
                    <h3><?= htmlspecialchars($item['title']) ?></h3>
                    <?php if ($item['description']): ?>
                        <div class="desc"><?= nl2br(htmlspecialchars($item['description'])) ?></div>
                    <?php endif; ?>
                    <div class="digital-card-footer">
                        <div class="digital-price">
                            <?php if (!empty($item['old_price']) && $item['old_price'] > 0): ?>
                                <span class="old"><?= number_format($item['old_price'], 0, '.', ' ') ?> ₽</span>
                            <?php endif; ?>
                            <?= number_format($item['price'], 0, '.', ' ') ?> ₽
                        </div>
                        <?php if ($item['file_url']): ?>
                            <a href="<?= htmlspecialchars($item['file_url']) ?>" class="btn-buy" target="_blank" rel="noopener">📥 Скачать</a>
                        <?php else: ?>
                            <button class="btn-buy" onclick="alert('Способ получения будет доступен скоро')">💳 Купить</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Список -->
        <div class="digital-list" id="digitalList" style="display:none;">
            <?php foreach ($products as $item): ?>
            <div class="digital-list-item">
                <div class="digital-list-img">
                    <?php if ($item['img']): ?>
                        <img src="<?= htmlspecialchars($item['img']) ?>" alt="<?= htmlspecialchars($item['title']) ?>" loading="lazy">
                    <?php else: ?>
                        💻
                    <?php endif; ?>
                </div>
                <div class="digital-list-info">
                    <h3><?= htmlspecialchars($item['title']) ?></h3>
                    <?php if ($item['description']): ?>
                        <div class="desc"><?= nl2br(htmlspecialchars($item['description'])) ?></div>
                    <?php endif; ?>
                </div>
                <div class="digital-list-price">
                    <?php if (!empty($item['old_price']) && $item['old_price'] > 0): ?>
                        <span class="old"><?= number_format($item['old_price'], 0, '.', ' ') ?> ₽</span>
                    <?php endif; ?>
                    <?= number_format($item['price'], 0, '.', ' ') ?> ₽
                </div>
                <div class="digital-list-actions">
                    <?php if ($item['file_url']): ?>
                        <a href="<?= htmlspecialchars($item['file_url']) ?>" class="btn-buy" target="_blank" rel="noopener">📥 Скачать</a>
                    <?php else: ?>
                        <button class="btn-buy" onclick="alert('Способ получения будет доступен скоро')">💳 Купить</button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Пагинация -->
        <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Пагинация" style="justify-content:center;padding:20px;">
            <?php
            $queryParams = [];
            if ($currentCatId > 0) $queryParams[] = 'cat=' . $currentCatId;
            $baseQuery = !empty($queryParams) ? implode('&', $queryParams) . '&' : '';
            ?>
            <?php if ($page > 1): ?>
                <a href="?<?= $baseQuery ?>page=<?= $page - 1 ?>" class="pagination-link pagination-prev" aria-label="Предыдущая страница">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"></polyline></svg>
                </a>
            <?php else: ?>
                <span class="pagination-link pagination-disabled"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"></polyline></svg></span>
            <?php endif; ?>
            <?php
            $range = 2; $start = max(1, $page - $range); $end = min($totalPages, $page + $range);
            if ($start > 1) { echo '<a href="?' . $baseQuery . 'page=1" class="pagination-link">1</a>'; if ($start > 2) echo '<span class="pagination-ellipsis">…</span>'; }
            for ($i = $start; $i <= $end; $i++):
                if ($i === $page): ?><span class="pagination-link pagination-current"><?= $i ?></span><?php else: ?><a href="?<?= $baseQuery ?>page=<?= $i ?>\" class="pagination-link"><?= $i ?></a><?php endif;
            endfor;
            if ($end < $totalPages) { if ($end < $totalPages - 1) echo '<span class="pagination-ellipsis">…</span>'; echo '<a href="?' . $baseQuery . 'page=' . $totalPages . '" class="pagination-link">' . $totalPages . '</a>'; }
            ?>
            <?php if ($page < $totalPages): ?>
                <a href="?<?= $baseQuery ?>page=<?= $page + 1 ?>" class="pagination-link pagination-next" aria-label="Следующая страница">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"></polyline></svg>
                </a>
            <?php else: ?>
                <span class="pagination-link pagination-disabled"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"></polyline></svg></span>
            <?php endif; ?>
        </nav>
        <?php endif; ?>

        <?php else: ?>
        <div class="digital-empty">
            <div class="empty-icon">💻</div>
            <p>В этой категории пока нет цифровых товаров</p>
        </div>
        <?php endif; ?>
    </main>

    <?php include 'footer.php'; ?>

    <script>
    function switchDigitalView(view) {
        const grid = document.getElementById('digitalGrid');
        const list = document.getElementById('digitalList');
        const btns = document.querySelectorAll('[data-view]');
        
        btns.forEach(b => b.classList.remove('active'));
        document.querySelector(`[data-view="${view}"]`).classList.add('active');
        
        if (view === 'grid') {
            grid.style.display = '';
            list.style.display = 'none';
        } else {
            grid.style.display = 'none';
            list.style.display = '';
        }
        
        localStorage.setItem('digitalView', view);
    }

    // Восстанавливаем вид
    document.addEventListener('DOMContentLoaded', function() {
        const saved = localStorage.getItem('digitalView');
        if (saved === 'list') switchDigitalView('list');
    });
    </script>
</body>
</html>