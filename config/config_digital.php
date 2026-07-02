<?php
// config/config_digital.php — конфиг для каталога "Цифровые товары"

if (!isset($pdo)) {
    require_once __DIR__ . '/config.php';
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
if (!isset($_SESSION['favorites'])) $_SESSION['favorites'] = [];

define('DIGITAL_PRODUCTS_TABLE', 'products_digital');
define('DIGITAL_CATEGORIES_TABLE', 'categories_digital');

// -----------------------------------------
// 0. ЗАГРУЗКА НАСТРОЕК САЙТА
// -----------------------------------------
$siteSettings = [];
$stmtSet = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
while ($row = $stmtSet->fetch(PDO::FETCH_ASSOC)) {
    $siteSettings[$row['setting_key']] = json_decode($row['setting_value'], true) ?? [];
}

$charsDigital = $siteSettings['chars_products_digital'] ?? [];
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

$sort = isset($_GET['sort']) ? trim($_GET['sort']) : 'sort_order';

// Загружаем категории
$stmtCats = $pdo->query("SELECT id, parent_id, name FROM " . DIGITAL_CATEGORIES_TABLE . " ORDER BY sort_order ASC, name");
$allCategories = $stmtCats->fetchAll(PDO::FETCH_ASSOC);

// Вспомогательные функции
function getCategoryById_digital(array $items, int $id): ?array
{
    foreach ($items as $item) {
        if ($item['id'] === $id) return $item;
    }
    return null;
}

function buildCategoryPath_digital(array $items, int $catId): array
{
    $path = [];
    $curId = $catId;
    while ($curId > 0) {
        $cat = getCategoryById_digital($items, $curId);
        if (!$cat) break;
        array_unshift($path, $cat);
        $curId = (int)($cat['parent_id'] ?? 0);
    }
    return $path;
}

function getChildCategoryIds_digital(array $items, int $parentId, array &$result = []): array
{
    foreach ($items as $item) {
        if ((int)($item['parent_id'] ?? 0) === $parentId) {
            $result[] = $item['id'];
            getChildCategoryIds_digital($items, $item['id'], $result);
        }
    }
    return $result;
}

// Логика текущей страницы
$currentCatRow = getCategoryById_digital($allCategories, $currentCatId);
$currentCatName = $currentCatRow ? $currentCatRow['name'] : 'Все товары';

$categoryPath = $currentCatId > 0 ? buildCategoryPath_digital($allCategories, $currentCatId) : [];

$targetCategoryIds = [];
if ($currentCatId > 0) {
    $targetCategoryIds[] = $currentCatId;
    getChildCategoryIds_digital($allCategories, $currentCatId, $targetCategoryIds);
} else {
    foreach ($allCategories as $c) {
        $targetCategoryIds[] = $c['id'];
    }
}
$targetCategoryIds = array_unique($targetCategoryIds);

// Сортировка
switch ($sort) {
    case 'price_asc':
        $orderSQL = 'ORDER BY price ASC';
        break;
    case 'price_desc':
        $orderSQL = 'ORDER BY price DESC';
        break;
    case 'title_asc':
        $orderSQL = 'ORDER BY title ASC';
        break;
    case 'sort_order':
    default:
        $orderSQL = 'ORDER BY sort_order ASC, id DESC';
        break;
}

// Подсчёт товаров
$totalProducts = 0;
if (!empty($targetCategoryIds)) {
    $placeholders = implode(',', array_fill(0, count($targetCategoryIds), '?'));
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM " . DIGITAL_PRODUCTS_TABLE . " WHERE is_active = 1 AND category_id IN ($placeholders)");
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
                id, title, description, price, old_price,
                file_url, img, is_active, sort_order, category_id,
                discount_type, discount_value, is_sale, is_new
            FROM " . DIGITAL_PRODUCTS_TABLE . " 
            WHERE is_active = 1 AND category_id IN ($placeholders)
            $orderSQL
            LIMIT ? OFFSET ?";
    $prodStmt = $pdo->prepare($sql);
    $params = array_merge($targetCategoryIds, [$limit, $offset]);
    $prodStmt->execute($params);
    $products = $prodStmt->fetchAll(PDO::FETCH_ASSOC);
}

// Обработка данных товаров
foreach ($products as &$p) {
    $p['mainImage'] = $p['img'] ?? '';
    $p['allImages'] = $p['img'] ? [$p['img']] : [];
    $p['is_favorite'] = in_array((int)$p['id'], $_SESSION['favorites'] ?? []);

    // --- СКИДКИ И ПЛАШКИ ---
    $p['discount_type'] = $p['discount_type'] ?? null;
    $p['discount_value'] = (float)($p['discount_value'] ?? 0);
    $p['is_sale'] = (int)($p['is_sale'] ?? 0);
    $p['is_new'] = (int)($p['is_new'] ?? 0);

    $p['final_price'] = (float)$p['price'];
    $p['has_discount'] = false;
    $p['old_price_display'] = null;

    // Для цифровых товаров old_price уже есть в БД — используем его как зачёркнутую цену
    if (!empty($p['old_price']) && (float)$p['old_price'] > 0) {
        $p['old_price_display'] = (float)$p['old_price'];
    }

    if ($p['discount_type'] === 'percent' && $p['discount_value'] > 0) {
        $p['final_price'] = round((float)$p['price'] * (1 - $p['discount_value'] / 100), 2);
        $p['has_discount'] = true;
        if (!$p['old_price_display']) {
            $p['old_price_display'] = (float)$p['price'];
        }
    } elseif ($p['discount_type'] === 'amount' && $p['discount_value'] > 0) {
        $p['final_price'] = max(0, (float)$p['price'] - $p['discount_value']);
        $p['has_discount'] = true;
        if (!$p['old_price_display']) {
            $p['old_price_display'] = (float)$p['price'];
        }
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
    foreach ($charsDigital as $char) {
        if (!($char['enabled'] ?? false)) continue;
        $field = $char['field'] ?? '';
        $label = $char['label'] ?? $field;
        $value = '';

        switch ($field) {
            case 'old_price':
                $value = $p['old_price_display'] ? number_format($p['old_price_display'], 0, '.', ' ') . ' ₽' : '';
                break;
            case 'file_url':
                $value = $p['file_url'] ?? '';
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