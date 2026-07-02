<?php
session_start();
require_once 'config/config_digital.php';
require_once 'inc/tovar_cat_popup.php';
// digital.php — каталог цифровых товаров
?><!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Цифровые товары — Город Детства</title>
    <link rel="stylesheet" href="/css/style.css">
    <link rel="stylesheet" href="/css/catalog.css">
    <link rel="stylesheet" href="/css/tovar_cat_popup.css">
</head>
<body class="<?php include __DIR__ . '/inc/theme_class.php'; ?>">
    <?php include 'header.php'; ?>
    <main class="page-content">
        <div class="catalog-wrapper">
            <nav class="breadcrumbs" aria-label="Хлебные крошки">
                <a href="/digital" class="crumb-item"><span class="crumb-text">Цифровые товары</span></a>
                <?php if (!empty($categoryPath)): ?>
                    <?php foreach ($categoryPath as $cat): ?>
                        <span class="crumb-separator" aria-hidden="true">/</span>
                        <a href="/digital?cat=<?= htmlspecialchars((string)$cat['id'], ENT_QUOTES) ?>" class="crumb-item"><span class="crumb-text"><?= htmlspecialchars($cat['name'], ENT_QUOTES) ?></span></a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <span class="crumb-separator" aria-hidden="true">/</span>
                    <span class="crumb-item crumb-item-current"><span class="crumb-text">Все товары</span></span>
                <?php endif; ?>
            </nav>

            <div class="catalog-filters-row">
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;flex:1;">
                    <div class="catalog-search">
                        <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                        <input type="text" id="digitalSearchInput" placeholder="Поиск цифровых товаров..." autocomplete="off">
                    </div>
                </div>
                <div class="view-switcher">
                    <button type="button" class="view-btn active" data-view="grid"><svg class="icon-grid" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect></svg> Плитка</button>
                    <button type="button" class="view-btn" data-view="list"><svg class="icon-list" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line></svg> Список</button>
                </div>
            </div>

            <main class="catalog-main">
                <header class="catalog-header">
                    <h1 class="catalog-title"><?= htmlspecialchars($currentCatName, ENT_QUOTES) ?></h1>
                    <p class="catalog-count">Товаров: <?= (int)$totalProducts ?></p>
                </header>

                <div class="products-container" data-view="grid" id="productsContainer">
                    <?php if (empty($products)): ?>
                        <p class="no-products" style="text-align:center;padding:40px;color:#999;font-size:16px;">В этой категории пока нет товаров.</p>
                    <?php else: ?>
                        <div class="products-grid" id="productsGrid">
                            <?php foreach ($products as $p): ?>
                                <article class="product-card" data-id="<?= (int)$p['id'] ?>">
                                    <?php if (!empty($p['badges'])): ?>
                                    <div class="card-badges">
                                        <?php foreach ($p['badges'] as $badge): ?>
                                            <span class="badge badge-<?= htmlspecialchars($badge['type']) ?>"><?= htmlspecialchars($badge['label']) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php endif; ?>

                                    <button type="button" class="card-favorite-btn <?= !empty($p['is_favorite']) ? 'favorite-active' : '' ?>" data-product-id="<?= (int)$p['id'] ?>" aria-label="Добавить в избранное"><svg viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg></button>

                                    <a href="#" class="card-image-link" data-product-id="<?= (int)$p['id'] ?>" data-title="<?= htmlspecialchars($p['title'], ENT_QUOTES) ?>" data-price="<?= (float)$p['final_price'] ?>" data-old-price="<?= $p['old_price_display'] ? (float)$p['old_price_display'] : '' ?>" data-description="<?= htmlspecialchars($p['description'] ?? '', ENT_QUOTES) ?>" data-images='<?= json_encode($p['allImages'], JSON_UNESCAPED_SLASHES) ?>' data-discount-type="<?= htmlspecialchars($p['discount_type'] ?? '') ?>" data-discount-value="<?= (float)($p['discount_value'] ?? 0) ?>" data-is-sale="<?= (int)($p['is_sale'] ?? 0) ?>" data-is-new="<?= (int)($p['is_new'] ?? 0) ?>" aria-label="Фото товара">
                                        <div class="card-image-area"><?php if ($p['mainImage']): ?><img src="<?= htmlspecialchars($p['mainImage'], ENT_QUOTES) ?>" alt="<?= htmlspecialchars($p['title'], ENT_QUOTES) ?>" loading="lazy" class="card-image-img"><?php else: ?><div class="no-img-placeholder">Нет фото</div><?php endif; ?></div>
                                    </a>

                                    <div class="card-info">
                                        <div class="card-top">
                                            <a href="#" class="product-title-link" data-product-id="<?= (int)$p['id'] ?>" data-title="<?= htmlspecialchars($p['title'], ENT_QUOTES) ?>" data-price="<?= (float)$p['final_price'] ?>" data-old-price="<?= $p['old_price_display'] ? (float)$p['old_price_display'] : '' ?>" data-description="<?= htmlspecialchars($p['description'] ?? '', ENT_QUOTES) ?>" data-images='<?= json_encode($p['allImages'], JSON_UNESCAPED_SLASHES) ?>' data-discount-type="<?= htmlspecialchars($p['discount_type'] ?? '') ?>" data-discount-value="<?= (float)($p['discount_value'] ?? 0) ?>" data-is-sale="<?= (int)($p['is_sale'] ?? 0) ?>" data-is-new="<?= (int)($p['is_new'] ?? 0) ?>" title="<?= htmlspecialchars($p['title'], ENT_QUOTES) ?>"><h3 class="product-title"><?= htmlspecialchars($p['title'], ENT_QUOTES) ?></h3></a>
                                        </div>
                                        <div class="card-price-block">
                                            <?php if ($p['has_discount'] && $p['old_price_display']): ?>
                                                <span class="price-old"><?= number_format($p['old_price_display'], 0, '.', ' ') ?> ₽</span>
                                            <?php endif; ?>
                                            <span class="price <?= $p['has_discount'] ? 'price-discounted' : '' ?>"><?= number_format($p['final_price'], 0, '.', ' ') ?> ₽</span>
                                        </div>
                                        <?php if (!empty($p['chars'])): ?>
                                        <div class="card-chars">
                                            <?php foreach ($p['chars'] as $char): ?>
                                                <span class="card-char"><span class="char-label"><?= htmlspecialchars($char['label']) ?>:</span> <?= htmlspecialchars($char['value']) ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-actions">
                                        <div class="cart-btn-group" data-product-id="<?= (int)$p['id'] ?>" data-source="products_digital" data-max-qty="0">
                                            <button type="button" class="btn-cart" title="В корзину: <?= htmlspecialchars($p['title'], ENT_QUOTES) ?>">
                                                <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                                                <span class="btn-cart-text">В корзину</span>
                                            </button>
                                            <div class="cart-qty-control" style="display:none;">
                                                <button type="button" class="cart-qty-btn cart-qty-minus" aria-label="Уменьшить">−</button>
                                                <span class="cart-qty-value">1</span>
                                                <button type="button" class="cart-qty-btn cart-qty-plus" aria-label="Увеличить">+</button>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>

                        <div class="products-list" id="productsList">
                            <?php foreach ($products as $p): ?>
                                <article class="list-item" data-id="<?= (int)$p['id'] ?>">
                                    <?php if (!empty($p['badges'])): ?>
                                    <div class="list-badges">
                                        <?php foreach ($p['badges'] as $badge): ?>
                                            <span class="badge badge-<?= htmlspecialchars($badge['type']) ?>"><?= htmlspecialchars($badge['label']) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php endif; ?>

                                    <button type="button" class="card-favorite-btn <?= !empty($p['is_favorite']) ? 'favorite-active' : '' ?>" data-product-id="<?= (int)$p['id'] ?>" aria-label="Добавить в избранное"><svg viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg></button>

                                    <div class="list-image-area">
                                        <a href="#" class="list-image-link" data-product-id="<?= (int)$p['id'] ?>" data-title="<?= htmlspecialchars($p['title'], ENT_QUOTES) ?>" data-price="<?= (float)$p['final_price'] ?>" data-old-price="<?= $p['old_price_display'] ? (float)$p['old_price_display'] : '' ?>" data-description="<?= htmlspecialchars($p['description'] ?? '', ENT_QUOTES) ?>" data-images='<?= json_encode($p['allImages'], JSON_UNESCAPED_SLASHES) ?>' data-discount-type="<?= htmlspecialchars($p['discount_type'] ?? '') ?>" data-discount-value="<?= (float)($p['discount_value'] ?? 0) ?>" data-is-sale="<?= (int)($p['is_sale'] ?? 0) ?>" data-is-new="<?= (int)($p['is_new'] ?? 0) ?>" aria-label="Фото товара">
                                            <?php if ($p['mainImage']): ?><img src="<?= htmlspecialchars($p['mainImage'], ENT_QUOTES) ?>" alt="<?= htmlspecialchars($p['title'], ENT_QUOTES) ?>" loading="lazy" class="list-image-img"><?php else: ?><div class="no-img-placeholder">Нет фото</div><?php endif; ?>
                                        </a>
                                    </div>
                                    <div class="list-info">
                                        <h3 class="list-title"><a href="#" class="list-title-link" data-product-id="<?= (int)$p['id'] ?>" data-title="<?= htmlspecialchars($p['title'], ENT_QUOTES) ?>" data-price="<?= (float)$p['final_price'] ?>" data-old-price="<?= $p['old_price_display'] ? (float)$p['old_price_display'] : '' ?>" data-description="<?= htmlspecialchars($p['description'] ?? '', ENT_QUOTES) ?>" data-images='<?= json_encode($p['allImages'], JSON_UNESCAPED_SLASHES) ?>' data-discount-type="<?= htmlspecialchars($p['discount_type'] ?? '') ?>" data-discount-value="<?= (float)($p['discount_value'] ?? 0) ?>" data-is-sale="<?= (int)($p['is_sale'] ?? 0) ?>" data-is-new="<?= (int)($p['is_new'] ?? 0) ?>" title="<?= htmlspecialchars($p['title'], ENT_QUOTES) ?>"><?= htmlspecialchars($p['title'], ENT_QUOTES) ?></a></h3>
                                        <div class="list-meta-block">
                                            <?php if ($p['has_discount'] && $p['old_price_display']): ?>
                                                <span class="list-price-old"><?= number_format($p['old_price_display'], 0, '.', ' ') ?> ₽</span>
                                            <?php endif; ?>
                                            <span class="list-price <?= $p['has_discount'] ? 'price-discounted' : '' ?>"><?= number_format($p['final_price'], 0, '.', ' ') ?> ₽</span>
                                        </div>
                                        <?php if (!empty($p['chars'])): ?>
                                        <div class="list-chars">
                                            <?php foreach ($p['chars'] as $char): ?>
                                                <span class="list-char"><span class="char-label"><?= htmlspecialchars($char['label']) ?>:</span> <?= htmlspecialchars($char['value']) ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="list-actions">
                                        <div class="cart-btn-group" data-product-id="<?= (int)$p['id'] ?>" data-source="products_digital" data-max-qty="0">
                                            <button type="button" class="list-btn-cart" title="В корзину">
                                                <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                                                <span class="btn-cart-text">В корзину</span>
                                            </button>
                                            <div class="cart-qty-control" style="display:none;">
                                                <button type="button" class="cart-qty-btn cart-qty-minus" aria-label="Уменьшить">−</button>
                                                <span class="cart-qty-value">1</span>
                                                <button type="button" class="cart-qty-btn cart-qty-plus" aria-label="Увеличить">+</button>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>

                        <?php if ($totalPages > 1): ?>
                        <nav class="pagination" aria-label="Пагинация">
                            <?php
                            $queryParams = [];
                            if ($currentCatId > 0) $queryParams[] = 'cat=' . $currentCatId;
                            $baseQuery = !empty($queryParams) ? implode('&', $queryParams) . '&' : '';
                            ?>
                            <?php if ($page > 1): ?><a href="?<?= $baseQuery ?>page=<?= $page - 1 ?>" class="pagination-link pagination-prev" aria-label="Предыдущая страница"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"></polyline></svg></a><?php else: ?><span class="pagination-link pagination-disabled"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"></polyline></svg></span><?php endif; ?>
                            <?php $range = 2; $start = max(1, $page - $range); $end = min($totalPages, $page + $range);
                            if ($start > 1) { echo '<a href="?' . $baseQuery . 'page=1" class="pagination-link">1</a>'; if ($start > 2) echo '<span class="pagination-ellipsis">…</span>'; }
                            for ($i = $start; $i <= $end; $i++):
                                if ($i === $page): ?><span class="pagination-link pagination-current"><?= $i ?></span><?php else: ?><a href="?<?= $baseQuery ?>page=<?= $i ?>" class="pagination-link"><?= $i ?></a><?php endif;
                            endfor;
                            if ($end < $totalPages) { if ($end < $totalPages - 1) echo '<span class="pagination-ellipsis">…</span>'; echo '<a href="?' . $baseQuery . 'page=' . $totalPages . '" class="pagination-link">' . $totalPages . '</a>'; } ?>
                            <?php if ($page < $totalPages): ?><a href="?<?= $baseQuery ?>page=<?= $page + 1 ?>" class="pagination-link pagination-next" aria-label="Следующая страница"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"></polyline></svg></a><?php else: ?><span class="pagination-link pagination-disabled"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"></polyline></svg></span><?php endif; ?>
                        </nav>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </main>
    <?php include 'footer.php'; ?>
    <script src="/js/tovar_cat_popup.js" defer></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('digitalSearchInput');
        if (searchInput) {
            searchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    const query = this.value.trim();
                    if (query) { window.location.href = '/digital?search=' + encodeURIComponent(query); }
                    else { window.location.href = '/digital'; }
                }
            });
        }
    });
    </script>
</body>
</html>