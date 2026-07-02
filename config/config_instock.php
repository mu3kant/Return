<?php
// config/config_instock.php — конфиг для каталога "Товары в наличии"
// Использует те же таблицы БД, но с префиксом/суффиксом _instock

if (!isset($pdo)) {
    require_once __DIR__ . '/config.php';
}

// Инициализация сессии
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
if (!isset($_SESSION['favorites'])) $_SESSION['favorites'] = [];

// Таблицы для товаров в наличии
define('INSTOCK_PRODUCTS_TABLE', 'products_instock');
define('INSTOCK_CATEGORIES_TABLE', 'categories_instock');

// -----------------------------------------
// 0. ЗАГРУЗКА НАСТРОЕК САЙТА
// -----------------------------------------
$siteSettings = [];
$stmtSet = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
while ($row = $stmtSet->fetch(PDO::FETCH_ASSOC)) {
    $siteSettings[$row['setting_key']] = json_decode($row['setting_value'], true) ?? [];
}

$charsInstock = $siteSettings['chars_products_instock'] ?? [];
$discountSettings = $siteSettings['discount_settings'] ?? [
    'show_discount_badge' => true,
    'discount_label' => 'Скидка',
    'sale_label' => 'Акция',
    'new_label' => 'Новинка',
];

$currentCatId = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$page         = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit        = 20;
$offset       = ($page - 1) * $limit;

// Загружаем категории
$stmtCats = $pdo->query("SELECT id, parent_id, name FROM " . INSTOCK_CATEGORIES_TABLE . " ORDER BY parent_id, name");
$allCategories = $stmtCats->fetchAll(PDO::FETCH_ASSOC);

// Вспомогательные функции
function getCategoryById_instock(array $items, int $id): ?array
{
    foreach ($items as $item) {
        if ($item['id'] === $id) return $item;
    }
    return null;
}

function buildCategoryPath_instock(array $items, int $catId): array
{
    $path = [];
    $curId = $catId;
    while ($curId > 0) {
        $cat = getCategoryById_instock($items, $curId);
        if (!$cat) break;
        array_unshift($path, $cat);
        $curId = (int)($cat['parent_id'] ?? 0);
    }
    return $path;
}

function getChildCategoryIds_instock(array $items, int $parentId, array &$result = []): array
{
    foreach ($items as $item) {
        if ((int)($item['parent_id'] ?? 0) === $parentId) {
            $result[] = $item['id'];
            getChildCategoryIds_instock($items, $item['id'], $result);
        }
    }
    return $result;
}

// Логика текущей страницы
$currentCatRow = getCategoryById_instock($allCategories, $currentCatId);
$currentCatName = $currentCatRow ? $currentCatRow['name'] : 'Все товары';

$categoryPath = $currentCatId > 0 ? buildCategoryPath_instock($allCategories, $currentCatId) : [];

$targetCategoryIds = [];
if ($currentCatId > 0) {
    $targetCategoryIds[] = $currentCatId;
    getChildCategoryIds_instock($allCategories, $currentCatId, $targetCategoryIds);
} else {
    foreach ($allCategories as $c) {
        $targetCategoryIds[] = $c['id'];
    }
}
$targetCategoryIds = array_unique($targetCategoryIds);

// Подсчёт товаров
$totalProducts = 0;
if (!empty($targetCategoryIds)) {
    $placeholders = implode(',', array_fill(0, count($targetCategoryIds), '?'));
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM " . INSTOCK_PRODUCTS_TABLE . " WHERE category_id IN ($placeholders)");
    $countStmt->execute($targetCategoryIds);
    $totalProducts = (int)$countStmt->fetchColumn();
}

if ($totalProducts === 0) {
    $page = 1;
    $totalPages = 1;
} else {
    $totalPages = max(1, ceil($totalProducts / $limit));
}

// Выборка товаров
$products = [];
if ($totalProducts > 0 && !empty($targetCategoryIds)) {
    $placeholders = implode(',', array_fill(0, count($targetCategoryIds), '?'));
    $sql = "SELECT 
                id, title, article, price, 
                dlina, shirina, vysota, 
                brand_name, country_name, 
                art_full, moroz, description,
                age, material, quantity, `count`,
                img_1, img_2, img_3, img_4, img_5, img_6, img_7, img_8,
                discount_type, discount_value, is_sale, is_new
            FROM " . INSTOCK_PRODUCTS_TABLE . " 
            WHERE category_id IN ($placeholders)
            ORDER BY title ASC
            LIMIT ? OFFSET ?";
    $prodStmt = $pdo->prepare($sql);
    $params = array_merge($targetCategoryIds, [$limit, $offset]);
    $prodStmt->execute($params);
    $products = $prodStmt->fetchAll(PDO::FETCH_ASSOC);
}

// Обработка данных товаров
foreach ($products as &$p) {
    $p['allImages'] = [];
    for ($i = 1; $i <= 8; $i++) {
        $field = 'img_' . $i;
        if (!empty($p[$field])) {
            $p['allImages'][] = $p[$field];
        }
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

    // --- СКИДКИ И ПЛАШКИ ---
    $p['discount_type'] = $p['discount_type'] ?? null;
    $p['discount_value'] = (float)($p['discount_value'] ?? 0);
    $p['is_sale'] = (int)($p['is_sale'] ?? 0);
    $p['is_new'] = (int)($p['is_new'] ?? 0);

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
    foreach ($charsInstock as $char) {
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
            case 'age':
                $value = $p['age'] ?? '';
                break;
            case 'material':
                $value = $p['material'] ?? '';
                break;
            default:
                $value = $p[$field] ?? '';
        }

        if ($value !== '' && $value !== null) {
            $p['chars'][] = ['label' => $label, 'value' => $value];
        }
    }

    // Доступное количество
    $p['available_qty'] = max(0, (int)($p['count'] ?? 0));
    if (isset($p['quantity']) && $p['quantity'] > 0) {
        $p['available_qty'] = max(0, (int)$p['quantity']);
    }
}
unset($p);