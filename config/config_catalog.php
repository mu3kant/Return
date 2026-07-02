<?php
// config/config_catalog.php

if (!isset($pdo)) {
    require_once __DIR__ . '/config.php';
}

// Инициализация сессии для корзины/избранного (если ещё не запущена)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
if (!isset($_SESSION['favorites'])) $_SESSION['favorites'] = [];

// -----------------------------------------
// 0. ЗАГРУЗКА НАСТРОЕК САЙТА
// -----------------------------------------
$siteSettings = [];
$stmtSet = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
while ($row = $stmtSet->fetch(PDO::FETCH_ASSOC)) {
    $siteSettings[$row['setting_key']] = json_decode($row['setting_value'], true) ?? [];
}

// Настройки каталога
$catalogView = $siteSettings['catalog_view'] ?? ['default_view' => 'grid', 'grid_columns' => 3];
$charsProducts = $siteSettings['chars_products'] ?? [];
$discountSettings = $siteSettings['discount_settings'] ?? [
    'show_discount_badge' => true,
    'discount_label' => 'Скидка',
    'sale_label' => 'Акция',
    'new_label' => 'Новинка',
];

// -----------------------------------------
// 1. ПАРАМЕТРЫ И ЗАГРУЗКА ДАННЫХ
// -----------------------------------------

$currentCatId = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$page         = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit        = 20;
$offset       = ($page - 1) * $limit;

// Фильтры и сортировка
$minPrice  = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$maxPrice  = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 0;
$brandFilter = isset($_GET['brand']) ? trim($_GET['brand']) : '';
$countryFilter = isset($_GET['country']) ? trim($_GET['country']) : '';
$sort      = isset($_GET['sort']) ? trim($_GET['sort']) : 'newest';

// Загружаем категории
$stmtCats = $pdo->query("SELECT id, parent_id, name FROM categories ORDER BY parent_id, name");
$allCategories = $stmtCats->fetchAll(PDO::FETCH_ASSOC);

// -----------------------------------------
// 1.1. Фильтруем категории — показываем только те, в которых есть товары
// -----------------------------------------
$catIdsWithProducts = $pdo->query("SELECT DISTINCT category_id FROM products")->fetchAll(PDO::FETCH_COLUMN);
$catIdsWithProducts = array_map('intval', $catIdsWithProducts);

// Добавляем родительские категории для тех, у которых есть товары в подкатегориях
$allCatIdsToShow = $catIdsWithProducts;
foreach ($allCategories as $cat) {
    if (in_array((int)$cat['id'], $catIdsWithProducts)) {
        $pid = (int)$cat['parent_id'];
        while ($pid > 0) {
            $allCatIdsToShow[] = $pid;
            foreach ($allCategories as $c) {
                if ((int)$c['id'] === $pid) {
                    $pid = (int)$c['parent_id'];
                    break;
                }
            }
        }
    }
}
$allCatIdsToShow = array_unique($allCatIdsToShow);

$allCategories = array_values(array_filter($allCategories, function($cat) use ($allCatIdsToShow) {
    return in_array((int)$cat['id'], $allCatIdsToShow);
}));

// -----------------------------------------
// 2. ВСПОМОГАТЕЛЬНЫЕ ФУНКЦИИ
// -----------------------------------------
function getCategoryById(array $items, int $id): ?array
{
    foreach ($items as $item) {
        if ($item['id'] === $id) {
            return $item;
        }
    }
    return null;
}

function buildCategoryPath(array $items, int $catId): array
{
    $path = [];
    $curId = $catId;
    while ($curId > 0) {
        $cat = getCategoryById($items, $curId);
        if (!$cat) break;
        array_unshift($path, $cat);
        $curId = (int)($cat['parent_id'] ?? 0);
    }
    return $path;
}

function getTopLevelCategories(array $items): array
{
    $top = [];
    foreach ($items as $item) {
        $pid = (int)($item['parent_id'] ?? 0);
        if ($pid === 0) {
            $top[] = $item;
        }
    }
    return $top;
}

function getChildCategoryIds(array $items, int $parentId, array &$result = []): array
{
    foreach ($items as $item) {
        if ((int)($item['parent_id'] ?? 0) === $parentId) {
            $result[] = $item['id'];
            getChildCategoryIds($items, $item['id'], $result);
        }
    }
    return $result;
}

// -----------------------------------------
// 3. ЛОГИКА ТЕКУЩЕЙ СТРАНИЦЫ
// -----------------------------------------

$currentCatRow = getCategoryById($allCategories, $currentCatId);
$currentCatName = $currentCatRow ? $currentCatRow['name'] : 'Все товары';

$categoryPath = $currentCatId > 0 ? buildCategoryPath($allCategories, $currentCatId) : [];

$targetCategoryIds = [];
if ($currentCatId > 0) {
    $targetCategoryIds[] = $currentCatId;
    getChildCategoryIds($allCategories, $currentCatId, $targetCategoryIds);
} else {
    foreach ($allCategories as $c) {
        $targetCategoryIds[] = $c['id'];
    }
}
$targetCategoryIds = array_unique($targetCategoryIds);

// -----------------------------------------
// 3.1. Загружаем бренды, страны и цены ТОЛЬКО для текущей категории
// -----------------------------------------
$catPlaceholders = !empty($targetCategoryIds) ? implode(',', array_fill(0, count($targetCategoryIds), '?')) : '0';

// Бренды
$brandsStmt = $pdo->prepare("SELECT DISTINCT brand_name FROM products WHERE category_id IN ($catPlaceholders) AND brand_name IS NOT NULL AND brand_name != '' ORDER BY brand_name ASC");
$brandsStmt->execute($targetCategoryIds);
$allBrands = $brandsStmt->fetchAll(PDO::FETCH_COLUMN);

// Страны
$countriesStmt = $pdo->prepare("SELECT DISTINCT country_name FROM products WHERE category_id IN ($catPlaceholders) AND country_name IS NOT NULL AND country_name != '' ORDER BY country_name ASC");
$countriesStmt->execute($targetCategoryIds);
$allCountries = $countriesStmt->fetchAll(PDO::FETCH_COLUMN);

// Мин/макс цена
$priceRangeStmt = $pdo->prepare("SELECT MIN(price) as min_p, MAX(price) as max_p FROM products WHERE category_id IN ($catPlaceholders)");
$priceRangeStmt->execute($targetCategoryIds);
$priceRange = $priceRangeStmt->fetch(PDO::FETCH_ASSOC);
$globalMinPrice = floor((float)($priceRange['min_p'] ?? 0));
$globalMaxPrice = ceil((float)($priceRange['max_p'] ?? 99999));

// Собираем WHERE условия
$whereConditions = [];
$whereParams = [];

if (!empty($targetCategoryIds)) {
    $placeholders = implode(',', array_fill(0, count($targetCategoryIds), '?'));
    $whereConditions[] = "category_id IN ($placeholders)";
    $whereParams = array_merge($whereParams, $targetCategoryIds);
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

$whereSQL = '';
if (!empty($whereConditions)) {
    $whereSQL = 'WHERE ' . implode(' AND ', $whereConditions);
}

// Сортировка
switch ($sort) {
    case 'price_asc':
        $orderSQL = 'ORDER BY price ASC';
        break;
    case 'price_desc':
        $orderSQL = 'ORDER BY price DESC';
        break;
    case 'newest':
        $orderSQL = 'ORDER BY id DESC';
        break;
    case 'title_asc':
    default:
        $orderSQL = 'ORDER BY title ASC';
        break;
}

// Подсчёт товаров
$totalProducts = 0;
$countSQL = "SELECT COUNT(*) FROM products $whereSQL";
$countStmt = $pdo->prepare($countSQL);
$countStmt->execute($whereParams);
$totalProducts = (int)$countStmt->fetchColumn();

if ($totalProducts === 0) {
    $page = 1;
    $totalPages = 1;
} else {
    $totalPages = max(1, ceil($totalProducts / $limit));
}

// Выборка товаров
$products = [];
if ($totalProducts > 0) {
    $sql = "SELECT 
                id, title, article, price, 
                dlina, shirina, vysota, 
                brand_name, country_name, 
                art_full, moroz, description,
                img_1, img_2, img_3, img_4, img_5, img_6, img_7, img_8,
                discount_type, discount_value, is_sale, is_new
            FROM products 
            $whereSQL
            $orderSQL
            LIMIT ? OFFSET ?";
    $prodStmt = $pdo->prepare($sql);
    $params = array_merge($whereParams, [$limit, $offset]);
    $prodStmt->execute($params);
    $products = $prodStmt->fetchAll(PDO::FETCH_ASSOC);
}

// Обработка данных товаров (картинки, избранное, габариты, скидки)
foreach ($products as &$p) {
    // Собираем все картинки в массив
    $p['allImages'] = [];
    for ($i = 1; $i <= 8; $i++) {
        $field = 'img_' . $i;
        if (!empty($p[$field])) {
            $p['allImages'][] = $p[$field];
        }
    }

    // Главное фото
    $p['mainImage'] = !empty($p['allImages'][0]) ? $p['allImages'][0] : '';

    // Габариты строка (если нужно)
    $dims = [];
    if (!empty($p['dlina'])) $dims[] = $p['dlina'];
    if (!empty($p['shirina'])) $dims[] = $p['shirina'];
    if (!empty($p['vysota'])) $dims[] = $p['vysota'];
    $p['dimensionsStr'] = !empty($dims) ? implode('×', $dims) : '';

    // Бренд и страна строка
    $parts = [];
    if (!empty($p['brand_name'])) $parts[] = $p['brand_name'];
    if (!empty($p['country_name'])) $parts[] = '(' . $p['country_name'] . ')';
    $p['brandCountryStr'] = !empty($parts) ? implode(' ', $parts) : '';

    // Избранное (на основе сессии)
    $p['is_favorite'] = in_array((int)$p['id'], $_SESSION['favorites'] ?? []);

    // --- СКИДКИ И ПЛАШКИ ---
    $p['discount_type'] = $p['discount_type'] ?? null;
    $p['discount_value'] = (float)($p['discount_value'] ?? 0);
    $p['is_sale'] = (int)($p['is_sale'] ?? 0);
    $p['is_new'] = (int)($p['is_new'] ?? 0);

    // Расчёт итоговой цены со скидкой
    $p['final_price'] = (float)$p['price'];
    $p['has_discount'] = false;
    $p['old_price'] = null;

    if ($p['discount_type'] === 'percent' && $p['discount_value'] > 0) {
        $p['final_price'] = round((float)$p['price'] * (1 - $p['discount_value'] / 100), 2);
        $p['has_discount'] = true;
        $p['old_price'] = (float)$p['price'];
    } elseif ($p['discount_type'] === 'amount' && $p['discount_value'] > 0) {
        $p['final_price'] = max(0, (float)$p['price'] - $p['discount_value']);
        $p['has_discount'] = true;
        $p['old_price'] = (float)$p['price'];
    }

    // Плашки
    $p['badges'] = [];
    if ($p['is_sale'] && !empty($discountSettings['sale_label'])) {
        $p['badges'][] = ['type' => 'sale', 'label' => $discountSettings['sale_label']];
    }
    if ($p['is_new'] && !empty($discountSettings['new_label'])) {
        $p['badges'][] = ['type' => 'new', 'label' => $discountSettings['new_label']];
    }
    if ($p['has_discount'] && !empty($discountSettings['show_discount_badge'])) {
        $p['badges'][] = ['type' => 'discount', 'label' => $discountSettings['discount_label']];
    }

    // Характеристики из настроек
    $p['chars'] = [];
    foreach ($charsProducts as $char) {
        if (!($char['enabled'] ?? false)) continue;
        $field = $char['field'] ?? '';
        $label = $char['label'] ?? $field;
        $value = '';

        switch ($field) {
            case 'dlina':
            case 'shirina':
            case 'vysota':
                $value = $p['dimensionsStr'];
                break;
            case 'brand_name':
                $value = $p['brand_name'] ?? '';
                break;
            case 'country_name':
                $value = $p['country_name'] ?? '';
                break;
            case 'moroz':
                $value = !empty($p['moroz']) ? 'Да' : '';
                break;
            default:
                $value = $p[$field] ?? '';
        }

        if ($value !== '' && $value !== null) {
            $p['chars'][] = ['label' => $label, 'value' => $value];
        }
    }
}
unset($p);