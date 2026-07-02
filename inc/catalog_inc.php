<?php
require_once __DIR__ . '/../config/config_catalog.php';
require_once __DIR__ . '/tovar_cat_popup.php';

// Обработка поискового запроса
$searchQuery = isset($_GET['search']) ? trim($_GET['search']) : '';

if ($searchQuery !== '') {
    $searchLike = '%' . $searchQuery . '%';
    $searchTerms = explode(' ', $searchQuery);
    
    $whereConditions = ["(title LIKE ? OR article LIKE ? OR brand_name LIKE ?)"];
    $whereParams = [$searchLike, $searchLike, $searchLike];
    
    // Поиск по отдельным словам
    foreach ($searchTerms as $term) {
        $term = trim($term);
        if (strlen($term) < 2) continue;
        $termLike = '%' . $term . '%';
        $whereConditions[] = "(title LIKE ? OR brand_name LIKE ?)";
        $whereParams[] = $termLike;
        $whereParams[] = $termLike;
    }

    if ($minPrice > 0) {
        $whereConditions[] = "price >= ?";
        $whereParams[] = $minPrice;
    }
    if ($maxPrice > 0) {
        $whereConditions[] = "price <= ?";
        $whereParams[] = $maxPrice;
    }
    if ($brandFilter !== '') {
        $whereConditions[] = "brand_name = ?";
        $whereParams[] = $brandFilter;
    }
    if ($countryFilter !== '') {
        $whereConditions[] = "country_name = ?";
        $whereParams[] = $countryFilter;
    }

    $whereSQL = 'WHERE ' . implode(' AND ', $whereConditions);
    
    // Сортировка по релевантности при поиске
    $searchLower = mb_strtolower($searchQuery);
    $startLike = $searchLower . '%';
    $wordLike = '% ' . $searchLower . '%';
    $anywhereLike = '%' . $searchLower . '%';
    
    $orderSQL = "ORDER BY 
        CASE 
            WHEN LOWER(title) = ? THEN 0
            WHEN LOWER(title) LIKE ? THEN 1
            WHEN LOWER(title) LIKE ? THEN 2
            WHEN LOWER(title) LIKE ? THEN 3
            ELSE 4
        END, id DESC";
    
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products $whereSQL");
    $countStmt->execute($whereParams);
    $totalProducts = (int)$countStmt->fetchColumn();
    
    $totalPages = max(1, ceil($totalProducts / $limit));
    
    $products = [];
    if ($totalProducts > 0) {
        $sql = "SELECT id, title, article, art, price, dlina, shirina, vysota, brand_name, country_name, art_full, moroz, description, img_1, img_2, img_3, img_4, img_5, img_6, img_7, img_8 FROM products $whereSQL $orderSQL LIMIT ? OFFSET ?";
        $prodStmt = $pdo->prepare($sql);
        $params = array_merge($whereParams, [$searchLower, $startLike, $wordLike, $anywhereLike, $limit, $offset]);
        $prodStmt->execute($params);
        $products = $prodStmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    $currentCatName = 'Поиск: ' . htmlspecialchars($searchQuery);
    $categoryPath = [];
    $currentCatId = 0;
    
    foreach ($products as &$p) {
        $p['allImages'] = [];
        for ($i = 1; $i <= 8; $i++) {
            $field = 'img_' . $i;
            if (!empty($p[$field])) $p['allImages'][] = $p[$field];
        }
        $p['mainImage'] = !empty($p['allImages'][0]) ? $p['allImages'][0] : '';
        $dims = [];
        if (!empty($p['dlina'])) $dims[] = $p['dlina'];
        if (!empty($p['shirina'])) $dims[] = $p['shirina'];
        if (!empty($p['vysota'])) $dims[] = $p['vysota'];
        $p['dimensionsStr'] = !empty($dims) ? implode('×', $dims) : '';
        $parts = [];
        if (!empty($p['brand_name'])) $parts[] = $p['brand_name'];
        if (!empty($p['country_name'])) $parts[] = '(' . $p['country_name'] . ')';
        $p['brandCountryStr'] = !empty($parts) ? implode(' ', $parts) : '';
        $p['is_favorite'] = in_array((int)$p['id'], $_SESSION['favorites'] ?? []);
    }
    unset($p);
}

function buildFilterUrl($params = []) {
    $query = $_GET;
    foreach ($params as $key => $value) {
        if ($value === '' || $value === null) unset($query[$key]);
        else $query[$key] = $value;
    }
    unset($query['page']);
    return '?' . http_build_query($query);
}
?>

<div data-page="catalog" class="catalog-wrapper">
    <nav class="breadcrumbs" aria-label="Хлебные крошки">
        <a href="/catalog/order" class="crumb-item"><span class="crumb-text">Каталог</span></a>
        <?php if ($searchQuery !== ''): ?>
            <span class="crumb-separator" aria-hidden="true">/</span>
            <span class="crumb-item crumb-item-current"><span class="crumb-text">Поиск: <?= htmlspecialchars($searchQuery) ?></span></span>
        <?php elseif (!empty($categoryPath)): ?>
            <?php foreach ($categoryPath as $cat): ?>
                <span class="crumb-separator" aria-hidden="true">/</span>
                <a href="/catalog/order?cat=<?= htmlspecialchars((string)$cat['id'], ENT_QUOTES) ?>" class="crumb-item"><span class="crumb-text"><?= htmlspecialchars($cat['name'], ENT_QUOTES) ?></span></a>
            <?php endforeach; ?>
        <?php else: ?>
            <span class="crumb-separator" aria-hidden="true">/</span>
            <span class="crumb-item crumb-item-current"><span class="crumb-text">Все товары</span></span>
        <?php endif; ?>
    </nav>

    <div class="catalog-filters-row">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;flex:1;">
            <div class="catalog-search" style="position:relative;">
                <svg class="search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                <input type="text" id="catalogSearchInput" placeholder="Поиск товаров..." value="<?= htmlspecialchars($searchQuery) ?>" autocomplete="off">
                <?php if ($searchQuery !== ''): ?>
                    <a href="/catalog/order" class="search-clear" aria-label="Очистить поиск"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></a>
                <?php endif; ?>
            </div>
            <button type="button" class="btn-categories-toggle" aria-haspopup="dialog" aria-controls="categories-popup" aria-expanded="false" id="btnCategoriesToggle" title="Показать категории">
                <svg class="icon-filter" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="6" cy="6" r="3"></circle><circle cx="6" cy="18" r="3"></circle><circle cx="18" cy="6" r="3"></circle><circle cx="18" cy="18" r="3"></circle></svg>
                <span class="btn-text" id="btnCategoriesText"><?= htmlspecialchars($currentCatName, ENT_QUOTES) ?></span>
            </button>
            <button type="button" class="btn-filters-toggle" id="btnFiltersToggle" title="Фильтры">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="4" y1="6" x2="20" y2="6"></line><line x1="8" y1="12" x2="20" y2="12"></line><line x1="12" y1="18" x2="20" y2="18"></line><circle cx="6" cy="6" r="2" fill="currentColor"></circle><circle cx="10" cy="12" r="2" fill="currentColor"></circle><circle cx="14" cy="18" r="2" fill="currentColor"></circle></svg>
                <span>Фильтры</span>
                <?php if ($minPrice > 0 || $maxPrice > 0 || $brandFilter !== '' || $countryFilter !== ''): ?><span class="filter-active-dot"></span><?php endif; ?>
            </button>
        </div>
        <div class="sort-control">
            <label for="sortSelect" class="sort-label">Сортировка:</label>
            <select id="sortSelect" class="sort-select" onchange="applySort(this.value)">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Новинки</option>
                <option value="title_asc" <?= $sort === 'title_asc' ? 'selected' : '' ?>>По названию (А-Я)</option>
                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Сначала дешёвые</option>
                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Сначала дорогие</option>
            </select>
        </div>
        <div class="view-switcher">
            <button type="button" class="view-btn active" data-view="grid"><svg class="icon-grid" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect></svg> Плитка</button>
            <button type="button" class="view-btn" data-view="list"><svg class="icon-list" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line></svg> Список</button>
        </div>
    </div>

    <div class="filters-panel" id="filtersPanel">
        <div class="filters-overlay" id="filtersOverlay"></div>
        <div class="filters-panel-body">
            <div class="filters-panel-header">
                <h3 class="filters-panel-title">Фильтры</h3>
                <button type="button" class="filters-panel-close" id="filtersPanelClose" aria-label="Закрыть"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
            </div>
            <div class="filters-scroll">
                <form id="filterForm" method="GET" action="/catalog/order">
                    <?php if ($currentCatId > 0): ?><input type="hidden" name="cat" value="<?= $currentCatId ?>"><?php endif; ?>
                    <?php if ($searchQuery !== ''): ?><input type="hidden" name="search" value="<?= htmlspecialchars($searchQuery) ?>"><?php endif; ?>
                    <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">
                    <div class="filter-section">
                        <h4 class="filter-title">💰 Цена</h4>
                        <div class="price-range">
                            <div class="price-inputs">
                                <div class="price-field"><label for="minPrice">от</label><input type="number" id="minPrice" name="min_price" value="<?= $minPrice > 0 ? (int)$minPrice : '' ?>" placeholder="<?= (int)$globalMinPrice ?>" min="0"></div>
                                <span class="price-sep">—</span>
                                <div class="price-field"><label for="maxPrice">до</label><input type="number" id="maxPrice" name="max_price" value="<?= $maxPrice > 0 ? (int)$maxPrice : '' ?>" placeholder="<?= (int)$globalMaxPrice ?>" min="0"></div>
                            </div>
                        </div>
                    </div>
                    <?php if (!empty($allBrands)): ?>
                    <div class="filter-section">
                        <h4 class="filter-title">🏷️ Бренд</h4>
                        <div class="filter-options">
                            <label class="filter-radio"><input type="radio" name="brand" value="" <?= $brandFilter === '' ? 'checked' : '' ?>><span>Все бренды</span></label>
                            <?php foreach ($allBrands as $brand): ?>
                            <label class="filter-radio"><input type="radio" name="brand" value="<?= htmlspecialchars($brand) ?>" <?= $brandFilter === $brand ? 'checked' : '' ?>><span><?= htmlspecialchars($brand) ?></span></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($allCountries)): ?>
                    <div class="filter-section">
                        <h4 class="filter-title">🌍 Страна</h4>
                        <div class="filter-options">
                            <label class="filter-radio"><input type="radio" name="country" value="" <?= $countryFilter === '' ? 'checked' : '' ?>><span>Все страны</span></label>
                            <?php foreach ($allCountries as $country): ?>
                            <label class="filter-radio"><input type="radio" name="country" value="<?= htmlspecialchars($country) ?>" <?= $countryFilter === $country ? 'checked' : '' ?>><span><?= htmlspecialchars($country) ?></span></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <button type="submit" class="filter-apply-btn">Применить</button>
                    <?php if ($minPrice > 0 || $maxPrice > 0 || $brandFilter !== '' || $countryFilter !== ''): ?>
                        <a href="<?= buildFilterUrl(['min_price' => null, 'max_price' => null, 'brand' => null, 'country' => null]) ?>" class="filter-reset-link">Сбросить фильтры</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <div id="categories-popup" class="categories-popup" role="dialog" aria-modal="true" aria-labelledby="popupTitle">
        <div class="popup-overlay" tabindex="-1"></div>
        <aside class="popup-sidebar">
            <header class="popup-header">
                <h2 id="popupTitle" class="popup-title">Категории</h2>
                <button type="button" class="popup-close" aria-label="Закрыть"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
            </header>
            <div class="categories-scroll-area" role="region" aria-label="Список категорий">
                <ul class="categories-tree" role="listbox" aria-label="Дерево категорий">
                    <li class="cat-node"><a href="/catalog/order" class="cat-row <?= ($currentCatId == 0 ? 'current-category' : '') ?>" data-id="0"><span class="cat-link">Все товары</span><span class="cat-toggle-wrapper" style="visibility: hidden;"></span></a></li>
                    <?php foreach ($allCategories as $cat):
                        $pid = (int)($cat['parent_id'] ?? 0);
                        if ($pid !== 0) continue;
                        $catId = (int)$cat['id'];
                        $isCurrent = ($currentCatId === $catId);
                        $hasChildren = false;
                        foreach ($allCategories as $check) { if ((int)($check['parent_id'] ?? 0) === $catId) { $hasChildren = true; break; } }
                        
                        // Проверяем, есть ли среди дочерних категорий текущая
                        $hasActiveChild = false;
                        if ($currentCatId > 0) {
                            $childIds = [];
                            getChildCategoryIds($allCategories, $catId, $childIds);
                            if (in_array($currentCatId, $childIds)) {
                                $hasActiveChild = true;
                            }
                        }
                    ?>
                        <li class="cat-node <?= ($isCurrent || $hasActiveChild) ? 'open' : '' ?>">
                            <?php if ($hasChildren): ?>
                                <a href="/catalog/order?cat=<?= $catId ?>" class="cat-row" data-id="<?= $catId ?>" aria-expanded="<?= ($isCurrent || $hasActiveChild) ? 'true' : 'false' ?>" aria-controls="cat-<?= $catId ?>-children">
                                    <span class="cat-link <?= $isCurrent ? 'current-category' : '' ?>"><?= htmlspecialchars($cat['name'], ENT_QUOTES) ?></span>
                                    <span class="cat-toggle-wrapper"><svg class="cat-toggle-icon" viewBox="0 0 24 24"><path d="M12 5l-6 6 1.41 1.41L12 7.83l4.59 4.58L18 11z"/></svg></span>
                                </a>
                                <ul id="cat-<?= $catId ?>-children" class="cat-children">
                                    <?php foreach ($allCategories as $sub):
                                        $subPid = (int)($sub['parent_id'] ?? 0);
                                        if ($subPid !== $catId) continue;
                                        $subId = (int)$sub['id'];
                                        $subIsCurrent = ($currentCatId === $subId);
                                    ?>
                                        <li class="cat-node"><a href="/catalog/order?cat=<?= $subId ?>" class="cat-row <?= $subIsCurrent ? 'current-category' : '' ?>" data-id="<?= $subId ?>"><span class="cat-link"><?= htmlspecialchars($sub['name'], ENT_QUOTES) ?></span><span class="cat-toggle-wrapper" style="visibility: hidden;"></span></a></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <a href="/catalog/order?cat=<?= $catId ?>" class="cat-row <?= $isCurrent ? 'current-category' : '' ?>" data-id="<?= $catId ?>"><span class="cat-link"><?= htmlspecialchars($cat['name'], ENT_QUOTES) ?></span><span class="cat-toggle-wrapper" style="visibility: hidden;"></span></a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </aside>
    </div>

    <main class="catalog-main">
        <header class="catalog-header">
            <h1 class="catalog-title"><?= htmlspecialchars($currentCatName, ENT_QUOTES) ?></h1>
            <p class="catalog-count">Товаров: <?= (int)$totalProducts ?></p>
        </header>

        <?php if ($minPrice > 0 || $maxPrice > 0 || $brandFilter !== '' || $countryFilter !== ''): ?>
        <div class="active-filters">
            <?php if ($minPrice > 0 || $maxPrice > 0): ?><span class="filter-chip">Цена: <?= $minPrice > 0 ? (int)$minPrice : 0 ?> — <?= $maxPrice > 0 ? (int)$maxPrice : '∞' ?> ₽<a href="<?= buildFilterUrl(['min_price' => null, 'max_price' => null]) ?>" class="chip-remove">&times;</a></span><?php endif; ?>
            <?php if ($brandFilter !== ''): ?><span class="filter-chip">Бренд: <?= htmlspecialchars($brandFilter) ?><a href="<?= buildFilterUrl(['brand' => null]) ?>" class="chip-remove">&times;</a></span><?php endif; ?>
            <?php if ($countryFilter !== ''): ?><span class="filter-chip">Страна: <?= htmlspecialchars($countryFilter) ?><a href="<?= buildFilterUrl(['country' => null]) ?>" class="chip-remove">&times;</a></span><?php endif; ?>
            <a href="<?= buildFilterUrl(['min_price' => null, 'max_price' => null, 'brand' => null, 'country' => null]) ?>" class="filter-chip-clear">Сбросить всё</a>
        </div>
        <?php endif; ?>

        <div class="products-container" data-view="grid" id="productsContainer">
            <?php if (empty($products)): ?>
                <p class="no-products" style="text-align:center;padding:40px;color:#999;font-size:16px;">
                    <?php if ($searchQuery !== ''): ?>Ничего не найдено по запросу «<?= htmlspecialchars($searchQuery) ?>»<?php else: ?>В этой категории пока нет товаров.<?php endif; ?>
                </p>
            <?php else: ?>
                <div class="products-grid" id="productsGrid">
                    <?php foreach ($products as $p): ?>
                        <article class="product-card" data-id="<?= (int)$p['id'] ?>">
                            <button type="button" class="card-favorite-btn <?= !empty($p['is_favorite']) ? 'favorite-active' : '' ?>" data-product-id="<?= (int)$p['id'] ?>" aria-label="Добавить в избранное"><svg viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg></button>
                            <a href="#" class="card-image-link" data-product-id="<?= (int)$p['id'] ?>" data-title="<?= htmlspecialchars($p['title'], ENT_QUOTES) ?>" data-article="<?= htmlspecialchars($p['article'] ?? '', ENT_QUOTES) ?>" data-art-full="<?= htmlspecialchars($p['art_full'] ?? '', ENT_QUOTES) ?>" data-price="<?= (float)$p['price'] ?>" data-dlina="<?= htmlspecialchars((string)($p['dlina'] ?? ''), ENT_QUOTES) ?>" data-shirina="<?= htmlspecialchars((string)($p['shirina'] ?? ''), ENT_QUOTES) ?>" data-vysota="<?= htmlspecialchars((string)($p['vysota'] ?? ''), ENT_QUOTES) ?>" data-brand-name="<?= htmlspecialchars($p['brand_name'] ?? '', ENT_QUOTES) ?>" data-country-name="<?= htmlspecialchars($p['country_name'] ?? '', ENT_QUOTES) ?>" data-moroz="<?= (int)($p['moroz'] ?? 0) ?>" data-description="<?= htmlspecialchars($p['description'] ?? '', ENT_QUOTES) ?>" data-images='<?= json_encode($p['allImages'], JSON_UNESCAPED_SLASHES) ?>' aria-label="Фото товара: <?= htmlspecialchars($p['title'], ENT_QUOTES) ?>">
                                <div class="card-image-area"><?php if ($p['mainImage']): ?><img src="<?= htmlspecialchars($p['mainImage'], ENT_QUOTES) ?>" alt="<?= htmlspecialchars($p['title'], ENT_QUOTES) ?>" loading="lazy" class="card-image-img"><?php else: ?><div class="no-img-placeholder">Нет фото</div><?php endif; ?></div>
                            </a>
                            <div class="card-info">
                                <div class="card-top">
                                    <?php if (!empty($p['article'])): ?><span class="sku">Арт: <?= htmlspecialchars($p['article'], ENT_QUOTES) ?></span><?php endif; ?>
                                    <?php if (!empty($p['art'])): ?><span class="sku" style="color:#e67e22;">Арт: <?= htmlspecialchars($p['art'], ENT_QUOTES) ?></span><?php endif; ?>
                                    <a href="#" class="product-title-link" data-product-id="<?= (int)$p['id'] ?>" data-title="<?= htmlspecialchars($p['title'], ENT_QUOTES) ?>" data-article="<?= htmlspecialchars($p['article'] ?? '', ENT_QUOTES) ?>" data-art-full="<?= htmlspecialchars($p['art_full'] ?? '', ENT_QUOTES) ?>" data-price="<?= (float)$p['price'] ?>" data-dlina="<?= htmlspecialchars((string)($p['dlina'] ?? ''), ENT_QUOTES) ?>" data-shirina="<?= htmlspecialchars((string)($p['shirina'] ?? ''), ENT_QUOTES) ?>" data-vysota="<?= htmlspecialchars((string)($p['vysota'] ?? ''), ENT_QUOTES) ?>" data-brand-name="<?= htmlspecialchars($p['brand_name'] ?? '', ENT_QUOTES) ?>" data-country-name="<?= htmlspecialchars($p['country_name'] ?? '', ENT_QUOTES) ?>" data-moroz="<?= (int)($p['moroz'] ?? 0) ?>" data-description="<?= htmlspecialchars($p['description'] ?? '', ENT_QUOTES) ?>" data-images='<?= json_encode($p['allImages'], JSON_UNESCAPED_SLASHES) ?>' title="<?= htmlspecialchars($p['title'], ENT_QUOTES) ?>"><h3 class="product-title"><?= htmlspecialchars($p['title'], ENT_QUOTES) ?></h3></a>
                                </div>
                                <div class="card-price-block">
                                    <span class="price"><?= number_format($p['price'], 0, '.', ' ') ?> ₽</span>
                                </div>
                            </div>
                            <div class="card-actions">
                                <div class="cart-btn-group" data-product-id="<?= (int)$p['id'] ?>" data-source="products">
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
                            <button type="button" class="card-favorite-btn <?= !empty($p['is_favorite']) ? 'favorite-active' : '' ?>" data-product-id="<?= (int)$p['id'] ?>" aria-label="Добавить в избранное"><svg viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg></button>
                            <div class="list-image-area">
                                <a href="#" class="list-image-link" data-product-id="<?= (int)$p['id'] ?>" data-title="<?= htmlspecialchars($p['title'], ENT_QUOTES) ?>" data-article="<?= htmlspecialchars($p['article'] ?? '', ENT_QUOTES) ?>" data-art-full="<?= htmlspecialchars($p['art_full'] ?? '', ENT_QUOTES) ?>" data-price="<?= (float)$p['price'] ?>" data-dlina="<?= htmlspecialchars((string)($p['dlina'] ?? ''), ENT_QUOTES) ?>" data-shirina="<?= htmlspecialchars((string)($p['shirina'] ?? ''), ENT_QUOTES) ?>" data-vysota="<?= htmlspecialchars((string)($p['vysota'] ?? ''), ENT_QUOTES) ?>" data-brand-name="<?= htmlspecialchars($p['brand_name'] ?? '', ENT_QUOTES) ?>" data-country-name="<?= htmlspecialchars($p['country_name'] ?? '', ENT_QUOTES) ?>" data-moroz="<?= (int)($p['moroz'] ?? 0) ?>" data-description="<?= htmlspecialchars($p['description'] ?? '', ENT_QUOTES) ?>" data-images='<?= json_encode($p['allImages'], JSON_UNESCAPED_SLASHES) ?>' aria-label="Фото товара">
                                    <?php if ($p['mainImage']): ?><img src="<?= htmlspecialchars($p['mainImage'], ENT_QUOTES) ?>" alt="<?= htmlspecialchars($p['title'], ENT_QUOTES) ?>" loading="lazy" class="list-image-img"><?php else: ?><div class="no-img-placeholder">Нет фото</div><?php endif; ?>
                                </a>
                            </div>
                            <div class="list-info">
                                <h3 class="list-title"><a href="#" class="list-title-link" data-product-id="<?= (int)$p['id'] ?>" data-title="<?= htmlspecialchars($p['title'], ENT_QUOTES) ?>" data-article="<?= htmlspecialchars($p['article'] ?? '', ENT_QUOTES) ?>" data-art-full="<?= htmlspecialchars($p['art_full'] ?? '', ENT_QUOTES) ?>" data-price="<?= (float)$p['price'] ?>" data-dlina="<?= htmlspecialchars((string)($p['dlina'] ?? ''), ENT_QUOTES) ?>" data-shirina="<?= htmlspecialchars((string)($p['shirina'] ?? ''), ENT_QUOTES) ?>" data-vysota="<?= htmlspecialchars((string)($p['vysota'] ?? ''), ENT_QUOTES) ?>" data-brand-name="<?= htmlspecialchars($p['brand_name'] ?? '', ENT_QUOTES) ?>" data-country-name="<?= htmlspecialchars($p['country_name'] ?? '', ENT_QUOTES) ?>" data-moroz="<?= (int)($p['moroz'] ?? 0) ?>" data-description="<?= htmlspecialchars($p['description'] ?? '', ENT_QUOTES) ?>" data-images='<?= json_encode($p['allImages'], JSON_UNESCAPED_SLASHES) ?>' title="<?= htmlspecialchars($p['title'], ENT_QUOTES) ?>"><?= htmlspecialchars($p['title'], ENT_QUOTES) ?></a></h3>
                                <?php if (!empty($p['article'])): ?><span class="list-sku">Арт: <?= htmlspecialchars($p['article'], ENT_QUOTES) ?></span><?php endif; ?>
                                <?php if (!empty($p['art'])): ?><span class="list-sku" style="color:#e67e22;">Арт: <?= htmlspecialchars($p['art'], ENT_QUOTES) ?></span><?php endif; ?>
                                <div class="list-meta-block">
                                    <span class="list-price"><?= number_format($p['price'], 0, '.', ' ') ?> ₽</span>
                                </div>
                            </div>
                            <div class="list-actions">
                                <div class="cart-btn-group" data-product-id="<?= (int)$p['id'] ?>" data-source="products">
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
                    if ($searchQuery !== '') $queryParams[] = 'search=' . urlencode($searchQuery);
                    if ($currentCatId > 0) $queryParams[] = 'cat=' . $currentCatId;
                    if ($minPrice > 0) $queryParams[] = 'min_price=' . (int)$minPrice;
                    if ($maxPrice > 0) $queryParams[] = 'max_price=' . (int)$maxPrice;
                    if ($brandFilter !== '') $queryParams[] = 'brand=' . urlencode($brandFilter);
                    if ($countryFilter !== '') $queryParams[] = 'country=' . urlencode($countryFilter);
                    if ($sort !== 'title_asc') $queryParams[] = 'sort=' . urlencode($sort);
                    $baseQuery = !empty($queryParams) ? implode('&', $queryParams) . '&' : '';
                    ?>
                    <?php if ($page > 1): ?><a href="?<?= $baseQuery ?>page=<?= $page - 1 ?>" class="pagination-link pagination-prev" aria-label="Предыдущая страница"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"></polyline></svg></a><?php else: ?><span class="pagination-link pagination-disabled"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"></polyline></svg></span><?php endif; ?>
                    <?php $range = 2; $start = max(1, $page - $range); $end = min($totalPages, $page + $range);
                    if ($start > 1) { echo '<a href="?' . $baseQuery . 'page=1" class="pagination-link">1</a>'; if ($start > 2) echo '<span class="pagination-ellipsis">…</span>'; }
                    for ($i = $start; $i <= $end; $i++):
                        if ($i === $page): ?><span class="pagination-link pagination-current"><?= $i ?></span><?php else: ?><a href="?<?= $baseQuery ?>page=<?= $i ?>" class="pagination-link"><?= $i ?></a><?php endif;
                    endfor;
                    if ($end < $totalPages) { if ($end < $totalPages - 1) echo '<span class="pagination-ellipsis">…</span>'; echo '<a href="?' . $baseQuery . 'page=' . $totalPages . '\" class="pagination-link">' . $totalPages . '</a>'; } ?>
                    <?php if ($page < $totalPages): ?><a href="?<?= $baseQuery ?>page=<?= $page + 1 ?>" class="pagination-link pagination-next" aria-label="Следующая страница"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"></polyline></svg></a><?php else: ?><span class="pagination-link pagination-disabled"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"></polyline></svg></span><?php endif; ?>
                </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('catalogSearchInput');
    if (searchInput) {
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                const query = this.value.trim();
                const params = new URLSearchParams(window.location.search);
                if (query) params.set('search', query);
                else params.delete('search');
                params.delete('page');
                window.location.href = '/catalog/order?' + params.toString();
            }
        });
    }
    window.applySort = function(value) {
        const params = new URLSearchParams(window.location.search);
        params.set('sort', value);
        params.delete('page');
        window.location.href = '/catalog/order?' + params.toString();
    };
    const filtersToggle = document.getElementById('btnFiltersToggle');
    const filtersPanel = document.getElementById('filtersPanel');
    const filtersOverlay = document.getElementById('filtersOverlay');
    const filtersClose = document.getElementById('filtersPanelClose');
    if (filtersToggle && filtersPanel) {
        function openFilters() { filtersPanel.classList.add('active'); document.body.style.overflow = 'hidden'; }
        function closeFilters() { filtersPanel.classList.remove('active'); document.body.style.overflow = ''; }
        filtersToggle.addEventListener('click', openFilters);
        if (filtersClose) filtersClose.addEventListener('click', closeFilters);
        if (filtersOverlay) filtersOverlay.addEventListener('click', closeFilters);
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && filtersPanel.classList.contains('active')) closeFilters(); });
    }
});
</script>