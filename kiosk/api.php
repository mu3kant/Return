<?php
/**
 * kiosk/api.php — API для киоска
 * Отдаёт JSON с товарами, категориями, фильтрами
 */
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/../config/config.php';

$action = $_GET['action'] ?? ($_POST['action'] ?? '');
$source = $_GET['source'] ?? 'products'; // products, products_instock, products_digital
$catId = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = isset($_GET['limit']) ? min(100, max(1, (int)$_GET['limit'])) : 50;
$search = $_GET['search'] ?? '';
$sort = $_GET['sort'] ?? 'newest';
$minPrice = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$maxPrice = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 0;
$brandFilter = $_GET['brand'] ?? '';
$countryFilter = $_GET['country'] ?? '';

// Определяем таблицы в зависимости от источника
switch ($source) {
    case 'products_instock':
        $table = 'products_instock';
        $catTable = 'categories_instock';
        $imgField = 'img_1';
        break;
    case 'products_digital':
        $table = 'products_digital';
        $catTable = 'categories_digital';
        $imgField = 'img';
        break;
    default:
        $table = 'products';
        $catTable = 'categories';
        $imgField = 'img_1';
        break;
}

// =========================================
// ПОЛУЧИТЬ КАТЕГОРИИ
// =========================================
if ($action === 'get_categories') {
    try {
        $stmt = $pdo->query("SELECT id, parent_id, name FROM `$catTable` ORDER BY parent_id, name");
        $cats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'categories' => $cats]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'categories' => []]);
    }
    exit;
}

// =========================================
// ПОЛУЧИТЬ ФИЛЬТРЫ (бренды, страны, цены)
// =========================================
if ($action === 'get_filters') {
    $catWhere = '';
    $params = [];
    if ($catId > 0) {
        // Получаем все дочерние ID
        $childIds = [$catId];
        try {
            $stmt = $pdo->query("SELECT id, parent_id FROM `$catTable`");
            $allCats = $stmt->fetchAll(PDO::FETCH_ASSOC);
            function getChildIds($items, $parentId, &$result) {
                foreach ($items as $item) {
                    if ((int)$item['parent_id'] === $parentId) {
                        $result[] = (int)$item['id'];
                        getChildIds($items, (int)$item['id'], $result);
                    }
                }
            }
            getChildIds($allCats, $catId, $childIds);
        } catch (Exception $e) {}
        $placeholders = implode(',', array_fill(0, count($childIds), '?'));
        $catWhere = "WHERE category_id IN ($placeholders)";
        $params = $childIds;
    }

    try {
        // Бренды
        $brands = [];
        $stmt = $pdo->prepare("SELECT DISTINCT brand_name FROM `$table` $catWhere AND brand_name IS NOT NULL AND brand_name != '' ORDER BY brand_name ASC");
        $stmt->execute($params);
        $brands = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Страны
        $countries = [];
        $stmt = $pdo->prepare("SELECT DISTINCT country_name FROM `$table` $catWhere AND country_name IS NOT NULL AND country_name != '' ORDER BY country_name ASC");
        $stmt->execute($params);
        $countries = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Цены
        $stmt = $pdo->prepare("SELECT MIN(price) as min_p, MAX(price) as max_p FROM `$table` $catWhere");
        $stmt->execute($params);
        $range = $stmt->fetch(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'brands' => $brands,
            'countries' => $countries,
            'minPrice' => floor((float)($range['min_p'] ?? 0)),
            'maxPrice' => ceil((float)($range['max_p'] ?? 99999)),
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'brands' => [], 'countries' => [], 'minPrice' => 0, 'maxPrice' => 99999]);
    }
    exit;
}

// =========================================
// ПОЛУЧИТЬ ТОВАРЫ (с улучшенным поиском)
// =========================================
if ($action === 'get_products') {
    $where = [];
    $params = [];

    // Категория
    if ($catId > 0) {
        $childIds = [$catId];
        try {
            $stmt = $pdo->query("SELECT id, parent_id FROM `$catTable`");
            $allCats = $stmt->fetchAll(PDO::FETCH_ASSOC);
            function getChildIds2($items, $parentId, &$result) {
                foreach ($items as $item) {
                    if ((int)$item['parent_id'] === $parentId) {
                        $result[] = (int)$item['id'];
                        getChildIds2($items, (int)$item['id'], $result);
                    }
                }
            }
            getChildIds2($allCats, $catId, $childIds);
        } catch (Exception $e) {}
        $placeholders = implode(',', array_fill(0, count($childIds), '?'));
        $where[] = "category_id IN ($placeholders)";
        $params = array_merge($params, $childIds);
    }

    // Поиск — улучшенный: ищем по названию, артикулу, бренду
    if ($search !== '') {
        $like = '%' . $search . '%';
        $searchTerms = explode(' ', $search);
        $searchConditions = [];
        
        // Основной поиск по полям
        $searchConditions[] = "(title LIKE ? OR article LIKE ? OR art_full LIKE ? OR brand_name LIKE ?)";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        
        // Поиск по отдельным словам (для фраз вроде "велосипед детский")
        foreach ($searchTerms as $term) {
            $term = trim($term);
            if (strlen($term) < 2) continue;
            $termLike = '%' . $term . '%';
            $searchConditions[] = "(title LIKE ? OR brand_name LIKE ?)";
            $params[] = $termLike;
            $params[] = $termLike;
        }
        
        $where[] = '(' . implode(' OR ', $searchConditions) . ')';
    }

    // Фильтры
    if ($minPrice > 0) {
        $where[] = "price >= ?";
        $params[] = $minPrice;
    }
    if ($maxPrice > 0) {
        $where[] = "price <= ?";
        $params[] = $maxPrice;
    }
    if ($brandFilter !== '') {
        $where[] = "brand_name = ?";
        $params[] = $brandFilter;
    }
    if ($countryFilter !== '') {
        $where[] = "country_name = ?";
        $params[] = $countryFilter;
    }

    $whereSQL = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

    // Сортировка: при поиске — по релевантности, иначе — по выбранной
    if ($search !== '') {
        // Релевантность: точное совпадение → начинается с → содержит слово → содержит часть → остальное
        $orderSQL = "ORDER BY 
            CASE 
                WHEN LOWER(title) = LOWER(?) THEN 0
                WHEN LOWER(title) LIKE ? THEN 1
                WHEN LOWER(title) LIKE ? THEN 2
                WHEN LOWER(title) LIKE ? THEN 3
                ELSE 4
            END, id DESC";
        $searchLower = mb_strtolower($search);
        $startLike = $searchLower . '%';
        $wordLike = '% ' . $searchLower . '%';
        $anywhereLike = '%' . $searchLower . '%';
        $orderParams = [$searchLower, $startLike, $wordLike, $anywhereLike];
    } else {
        switch ($sort) {
            case 'price_asc': $orderSQL = 'ORDER BY price ASC'; break;
            case 'price_desc': $orderSQL = 'ORDER BY price DESC'; break;
            case 'title_asc': $orderSQL = 'ORDER BY title ASC'; break;
            default: $orderSQL = 'ORDER BY id DESC'; break;
        }
        $orderParams = [];
    }

    $offset = ($page - 1) * $limit;

    try {
        // Подсчёт
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM `$table` $whereSQL");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        // Выборка
        $products = [];
        if ($total > 0) {
            $sql = "SELECT id, title, article, art, art_full, price, brand_name, country_name, dlina, shirina, vysota, description, $imgField as main_img FROM `$table` $whereSQL $orderSQL LIMIT ? OFFSET ?";
            $prodParams = array_merge($params, $orderParams, [$limit, $offset]);
            $prodStmt = $pdo->prepare($sql);
            $prodStmt->execute($prodParams);
            $products = $prodStmt->fetchAll(PDO::FETCH_ASSOC);

            // Нормализуем
            foreach ($products as &$p) {
                $p['id'] = (int)$p['id'];
                $p['price'] = (float)$p['price'];
                $p['price_formatted'] = number_format($p['price'], 0, '.', ' ') . ' ₽';
                $p['image'] = $p['main_img'] ?? '';
                unset($p['main_img']);
            }
        }

        echo json_encode([
            'success' => true,
            'products' => $products,
            'total' => $total,
            'page' => $page,
            'totalPages' => max(1, ceil($total / $limit)),
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'products' => [], 'total' => 0, 'page' => 1, 'totalPages' => 1]);
    }
    exit;
}

// =========================================
// ПОИСК ПОДСКАЗОК (автодополнение)
// =========================================
if ($action === 'search_suggestions') {
    $query = $_GET['q'] ?? '';
    $query = trim($query);
    
    if (strlen($query) < 2) {
        echo json_encode(['success' => true, 'suggestions' => []]);
        exit;
    }
    
    try {
        $suggestions = [];
        $like = '%' . $query . '%';
        $queryLower = mb_strtolower($query);
        $startLike = $queryLower . '%';
        $wordLike = '% ' . $queryLower . '%';
        
        // 1. Ищем категории во всех трёх таблицах категорий
        $catTables = [
            ['table' => 'categories', 'label' => '📦 Товары под заказ', 'source' => 'products'],
            ['table' => 'categories_instock', 'label' => '✅ Товары в наличии', 'source' => 'products_instock'],
            ['table' => 'categories_digital', 'label' => '💻 Цифровые товары', 'source' => 'products_digital'],
        ];
        
        foreach ($catTables as $ct) {
            $stmt = $pdo->prepare("SELECT id, name FROM `{$ct['table']}` WHERE name LIKE ? ORDER BY 
                CASE 
                    WHEN LOWER(name) = ? THEN 0
                    WHEN LOWER(name) LIKE ? THEN 1
                    ELSE 2
                END LIMIT 3");
            $stmt->execute([$like, $queryLower, $startLike]);
            $cats = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($cats as $cat) {
                $suggestions[] = [
                    'type' => 'category',
                    'label' => '📁 ' . $cat['name'],
                    'source' => $ct['source'],
                    'sourceLabel' => $ct['label'],
                    'id' => (int)$cat['id'],
                    'name' => $cat['name'],
                ];
            }
        }
        
        // 2. Ищем товары во всех трёх таблицах
        $prodTables = [
            ['table' => 'products', 'img' => 'img_1', 'label' => '📦 Под заказ', 'source' => 'products'],
            ['table' => 'products_instock', 'img' => 'img_1', 'label' => '✅ В наличии', 'source' => 'products_instock'],
            ['table' => 'products_digital', 'img' => 'img', 'label' => '💻 Цифровые', 'source' => 'products_digital'],
        ];
        
        foreach ($prodTables as $pt) {
            $stmt = $pdo->prepare("SELECT id, title, price, {$pt['img']} as img FROM `{$pt['table']}` 
                WHERE title LIKE ? OR article LIKE ? OR brand_name LIKE ?
                ORDER BY 
                    CASE 
                        WHEN LOWER(title) = ? THEN 0
                        WHEN LOWER(title) LIKE ? THEN 1
                        WHEN LOWER(title) LIKE ? THEN 2
                        ELSE 3
                    END, id DESC 
                LIMIT 5");
            $stmt->execute([$like, $like, $like, $queryLower, $startLike, $wordLike]);
            $prods = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($prods as $p) {
                $suggestions[] = [
                    'type' => 'product',
                    'label' => $p['title'],
                    'source' => $pt['source'],
                    'sourceLabel' => $pt['label'],
                    'id' => (int)$p['id'],
                    'price' => (float)$p['price'],
                    'price_formatted' => number_format((float)$p['price'], 0, '.', ' ') . ' ₽',
                    'image' => $p['img'] ?? '',
                ];
            }
        }
        
        // Сортируем: сначала категории, потом товары (уже отсортированы по релевантности внутри групп)
        usort($suggestions, function($a, $b) {
            $order = ['category' => 0, 'product' => 1];
            $aOrder = $order[$a['type']] ?? 2;
            $bOrder = $order[$b['type']] ?? 2;
            return $aOrder - $bOrder;
        });
        
        // Ограничиваем общее количество
        $suggestions = array_slice($suggestions, 0, 15);
        
        echo json_encode(['success' => true, 'suggestions' => $suggestions]);
    } catch (Exception $e) {
        echo json_encode(['success' => true, 'suggestions' => []]);
    }
    exit;
}

// =========================================
// ПОЛУЧИТЬ ДЕТАЛИ ТОВАРА
// =========================================
if ($action === 'get_product') {
    $productId = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
    if ($productId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Неверный ID товара']);
        exit;
    }

    try {
        $imgFields = [];
        for ($i = 1; $i <= 8; $i++) {
            $imgFields[] = "img_$i";
        }
        $imgSelect = implode(', ', $imgFields);
        
        $sql = "SELECT id, title, article, art, art_full, price, brand_name, country_name, dlina, shirina, vysota, description, $imgSelect FROM `$table` WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            echo json_encode(['success' => false, 'message' => 'Товар не найден']);
            exit;
        }

        $product['id'] = (int)$product['id'];
        $product['price'] = (float)$product['price'];
        $product['price_formatted'] = number_format($product['price'], 0, '.', ' ') . ' ₽';

        // Собираем все изображения
        $images = [];
        for ($i = 1; $i <= 8; $i++) {
            $field = "img_$i";
            if (!empty($product[$field])) {
                $images[] = $product[$field];
            }
            unset($product[$field]);
        }
        $product['images'] = $images;
        $product['image'] = $images[0] ?? '';

        echo json_encode(['success' => true, 'product' => $product]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Ошибка загрузки товара']);
    }
    exit;
}

// =========================================
// ПОЛУЧИТЬ КОРЗИНУ
// =========================================
if ($action === 'get_cart') {
    $items = [];
    $totalSum = 0;
    $totalCount = 0;

    if (!empty($_SESSION['cart'])) {
        $sourceIds = [];
        foreach ($_SESSION['cart'] as $cartKey => $data) {
            $s = $data['source'] ?? 'products';
            $pid = $data['id'] ?? 0;
            $qty = (int)($data['qty'] ?? 0);
            if ($pid > 0 && $qty > 0) {
                $sourceIds[$s][] = ['id' => $pid, 'qty' => $qty, 'cartKey' => $cartKey];
            }
        }

        foreach ($sourceIds as $s => $entries) {
            $ids = array_column($entries, 'id');
            $idToEntry = [];
            foreach ($entries as $e) {
                $idToEntry[$e['id']] = $e;
            }

            $tableName = $s;
            $imgF = ($s === 'products_digital') ? 'img' : 'img_1';
            
            if (!in_array($tableName, ['products', 'products_instock', 'products_digital'])) continue;
            
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("SELECT id, title, article, art, price, $imgF as img FROM `$tableName` WHERE id IN ($placeholders)");
            $stmt->execute($ids);
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($products as $p) {
                $pid = (int)$p['id'];
                $entry = $idToEntry[$pid] ?? null;
                if (!$entry) continue;
                $qty = $entry['qty'];
                $price = (float)$p['price'];
                $sum = $price * $qty;
                $totalSum += $sum;
                $totalCount += $qty;

                $items[] = [
                    'cartKey' => $entry['cartKey'],
                    'id' => $pid,
                    'title' => $p['title'],
                    'article' => $p['article'] ?? '',
                    'art' => $p['art'] ?? '',
                    'price' => $price,
                    'price_formatted' => number_format($price, 0, '.', ' ') . ' ₽',
                    'qty' => $qty,
                    'sum' => $sum,
                    'sum_formatted' => number_format($sum, 0, '.', ' ') . ' ₽',
                    'image' => $p['img'] ?? '',
                    'source' => $s,
                ];
            }
        }
    }

    echo json_encode([
        'success' => true,
        'items' => $items,
        'totalCount' => $totalCount,
        'totalSum' => $totalSum,
        'totalSumFormatted' => number_format($totalSum, 0, '.', ' ') . ' ₽',
    ]);
    exit;
}

// =========================================
// ДОБАВИТЬ В КОРЗИНУ
// =========================================
if ($action === 'add_to_cart') {
    $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    $source = $_POST['source'] ?? 'products';
    if ($productId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Неверный ID']);
        exit;
    }

    $cartKey = $source . '_' . $productId;
    if (!isset($_SESSION['cart'][$cartKey])) {
        $_SESSION['cart'][$cartKey] = ['qty' => 1, 'source' => $source, 'id' => $productId];
    } else {
        $_SESSION['cart'][$cartKey]['qty']++;
    }

    $totalCount = 0;
    foreach ($_SESSION['cart'] as $item) {
        $totalCount += $item['qty'] ?? 0;
    }

    echo json_encode([
        'success' => true,
        'totalItems' => $totalCount,
        'qty' => $_SESSION['cart'][$cartKey]['qty'],
    ]);
    exit;
}

// =========================================
// ИЗМЕНИТЬ КОЛИЧЕСТВО В КОРЗИНЕ
// =========================================
if ($action === 'update_cart_qty') {
    $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    $source = $_POST['source'] ?? 'products';
    $qty = isset($_POST['qty']) ? max(0, (int)$_POST['qty']) : 0;

    if ($productId <= 0) {
        echo json_encode(['success' => false]);
        exit;
    }

    $cartKey = $source . '_' . $productId;
    if ($qty <= 0) {
        unset($_SESSION['cart'][$cartKey]);
    } elseif (isset($_SESSION['cart'][$cartKey])) {
        $_SESSION['cart'][$cartKey]['qty'] = $qty;
    }

    $totalCount = 0;
    foreach ($_SESSION['cart'] as $item) {
        $totalCount += $item['qty'] ?? 0;
    }

    echo json_encode(['success' => true, 'totalItems' => $totalCount]);
    exit;
}

// =========================================
// УДАЛИТЬ ИЗ КОРЗИНЫ
// =========================================
if ($action === 'remove_from_cart') {
    $productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
    $source = $_POST['source'] ?? 'products';
    $cartKey = $source . '_' . $productId;
    unset($_SESSION['cart'][$cartKey]);

    $totalCount = 0;
    foreach ($_SESSION['cart'] as $item) {
        $totalCount += $item['qty'] ?? 0;
    }
    echo json_encode(['success' => true, 'totalItems' => $totalCount]);
    exit;
}

// =========================================
// ОФОРМИТЬ ЗАКАЗ
// =========================================
if ($action === 'place_order') {
    $phone = $_POST['phone'] ?? '';
    $phone = preg_replace('/[^0-9]/', '', $phone);

    if (strlen($phone) < 10) {
        echo json_encode(['success' => false, 'message' => 'Введите корректный номер телефона']);
        exit;
    }

    if (empty($_SESSION['cart'])) {
        echo json_encode(['success' => false, 'message' => 'Корзина пуста']);
        exit;
    }

    try {
        // Собираем данные корзины
        $items = [];
        $totalSum = 0;
        $totalCount = 0;
        $sourceIds = [];

        foreach ($_SESSION['cart'] as $cartKey => $data) {
            $s = $data['source'] ?? 'products';
            $pid = $data['id'] ?? 0;
            $qty = (int)($data['qty'] ?? 0);
            if ($pid > 0 && $qty > 0) {
                $sourceIds[$s][] = ['id' => $pid, 'qty' => $qty];
            }
        }

        foreach ($sourceIds as $s => $entries) {
            $ids = array_column($entries, 'id');
            $idToQty = [];
            foreach ($entries as $e) {
                $idToQty[$e['id']] = $e['qty'];
            }

            $tableName = $s;
            $imgF = ($s === 'products_digital') ? 'img' : 'img_1';
            if (!in_array($tableName, ['products', 'products_instock', 'products_digital'])) continue;

            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("SELECT id, title, article, art, price, $imgF as img FROM `$tableName` WHERE id IN ($placeholders)");
            $stmt->execute($ids);
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($products as $p) {
                $pid = (int)$p['id'];
                $qty = $idToQty[$pid] ?? 1;
                $price = (float)$p['price'];
                $sum = $price * $qty;
                $totalSum += $sum;
                $totalCount += $qty;
                $items[] = [
                    'id' => $pid,
                    'title' => $p['title'],
                    'article' => $p['article'] ?? '',
                    'art' => $p['art'] ?? '',
                    'price' => $price,
                    'qty' => $qty,
                    'sum' => $sum,
                    'image' => $p['img'] ?? '',
                    'source' => $s,
                ];
            }
        }

        // Генерируем номер заказа
        $datePart = date('Ymd');
        $randomPart = str_pad(random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        $orderNumber = 'GD-' . $datePart . '-' . $randomPart;

        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM admin_orders WHERE order_number = ?");
        $checkStmt->execute([$orderNumber]);
        $attempts = 0;
        while ($checkStmt->fetchColumn() > 0 && $attempts < 10) {
            $randomPart = str_pad(random_int(1, 9999), 4, '0', STR_PAD_LEFT);
            $orderNumber = 'GD-' . $datePart . '-' . $randomPart;
            $checkStmt->execute([$orderNumber]);
            $attempts++;
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';

        $stmt = $pdo->prepare("
            INSERT INTO admin_orders (order_number, status, total_sum, total_items, items_json, customer_ip, customer_agent, notes, phone)
            VALUES (?, 'new', ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $orderNumber,
            $totalSum,
            $totalCount,
            json_encode(['items' => $items], JSON_UNESCAPED_UNICODE),
            $ip,
            $ua,
            'Заказ из киоска (планшет)',
            '+' . $phone,
        ]);

        // Очищаем корзину
        $_SESSION['cart'] = [];

        echo json_encode([
            'success' => true,
            'orderNumber' => $orderNumber,
            'pdfUrl' => '/php/generate-pdf.php?type=cart&order=' . urlencode($orderNumber),
        ]);
    } catch (Exception $e) {
        error_log('Ошибка оформления заказа из киоска: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Ошибка при оформлении заказа']);
    }
    exit;
}

// По умолчанию
echo json_encode(['success' => false, 'message' => 'Неизвестное действие']);