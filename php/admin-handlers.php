<?php
/**
 * php/admin-handlers.php — API для админ-панели
 * CRUD товаров, категорий, запуск импорта
 */

session_start();

// Проверка авторизации
$adminPassword = 'admin123';
$isAuthorized = !empty($_SESSION['admin_auth']);

if (!$isAuthorized) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Не авторизован']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/config.php';

if (!isset($pdo)) {
    echo json_encode(['success' => false, 'message' => 'Нет подключения к БД']);
    exit;
}

$action = $_POST['action'] ?? ($_GET['action'] ?? '');

// =========================================
// ТОВАРЫ (Урал Тойз) — CRUD
// =========================================

if ($action === 'get_products') {
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = 20;
    $offset = ($page - 1) * $limit;
    $search = $_GET['search'] ?? '';
    $catId = (int)($_GET['cat_id'] ?? 0);
    
    $where = [];
    $params = [];
    
    if ($search) {
        $where[] = "(title LIKE ? OR article LIKE ? OR art LIKE ?)";
        $s = '%' . $search . '%';
        $params[] = $s; $params[] = $s; $params[] = $s;
    }
    if ($catId > 0) {
        $where[] = "category_id = ?";
        $params[] = $catId;
    }
    
    $whereSQL = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
    
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products $whereSQL");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT id, art, title, article, price, zakup, count, category_id, brand_name, country_name, img_1, created_at FROM products $whereSQL ORDER BY id DESC LIMIT ? OFFSET ?");
    $stmt->execute(array_merge($params, [$limit, $offset]));
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'items' => $items, 'total' => $total, 'page' => $page, 'pages' => max(1, ceil($total / $limit))]);
    exit;
}

if ($action === 'get_product') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) { echo json_encode(['success' => false, 'message' => 'Нет ID']); exit; }
    
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'item' => $item]);
    exit;
}

if ($action === 'save_product') {
    $id = (int)($_POST['id'] ?? 0);
    $data = [
        'title' => $_POST['title'] ?? '',
        'article' => $_POST['article'] ?? '',
        'art' => $_POST['art'] ?? '',
        'art_full' => $_POST['art_full'] ?? '',
        'price' => (float)($_POST['price'] ?? 0),
        'zakup' => (float)($_POST['zakup'] ?? 0),
        'count' => (int)($_POST['count'] ?? 0),
        'category_id' => !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null,
        'brand_name' => $_POST['brand_name'] ?? '',
        'country_name' => $_POST['country_name'] ?? '',
        'description' => $_POST['description'] ?? '',
        'dlina' => $_POST['dlina'] ?? '',
        'shirina' => $_POST['shirina'] ?? '',
        'vysota' => $_POST['vysota'] ?? '',
        'moroz' => (int)($_POST['moroz'] ?? 0),
        'img_1' => $_POST['img_1'] ?? '',
        'img_2' => $_POST['img_2'] ?? '',
        'img_3' => $_POST['img_3'] ?? '',
        'img_4' => $_POST['img_4'] ?? '',
        'img_5' => $_POST['img_5'] ?? '',
        'img_6' => $_POST['img_6'] ?? '',
        'img_7' => $_POST['img_7'] ?? '',
        'img_8' => $_POST['img_8'] ?? '',
    ];
    
    try {
        if ($id > 0) {
            $sets = [];
            $params = [];
            foreach ($data as $k => $v) {
                $sets[] = "$k = ?";
                $params[] = $v;
            }
            $params[] = $id;
            $stmt = $pdo->prepare("UPDATE products SET " . implode(', ', $sets) . " WHERE id = ?");
            $stmt->execute($params);
        } else {
            $cols = implode(', ', array_keys($data));
            $phs = implode(', ', array_fill(0, count($data), '?'));
            $stmt = $pdo->prepare("INSERT INTO products ($cols) VALUES ($phs)");
            $stmt->execute(array_values($data));
            $id = (int)$pdo->lastInsertId();
        }
        echo json_encode(['success' => true, 'id' => $id]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'delete_product') {
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) { echo json_encode(['success' => false]); exit; }
    
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(['success' => true]);
    exit;
}

// =========================================
// ТОВАРЫ В НАЛИЧИИ (МойСклад) — CRUD
// =========================================

if ($action === 'get_products_instock') {
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = 20;
    $offset = ($page - 1) * $limit;
    $search = $_GET['search'] ?? '';
    $catId = (int)($_GET['cat_id'] ?? 0);
    
    $where = [];
    $params = [];
    
    if ($search) {
        $where[] = "(title LIKE ? OR article LIKE ? OR art LIKE ?)";
        $s = '%' . $search . '%';
        $params[] = $s; $params[] = $s; $params[] = $s;
    }
    if ($catId > 0) {
        $where[] = "category_id = ?";
        $params[] = $catId;
    }
    
    $whereSQL = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
    
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products_instock $whereSQL");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT id, external_id, art, title, article, price, quantity, category_id, brand_name, country_name, img_1, created_at FROM products_instock $whereSQL ORDER BY id DESC LIMIT ? OFFSET ?");
    $stmt->execute(array_merge($params, [$limit, $offset]));
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'items' => $items, 'total' => $total, 'page' => $page, 'pages' => max(1, ceil($total / $limit))]);
    exit;
}

if ($action === 'get_product_instock') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) { echo json_encode(['success' => false, 'message' => 'Нет ID']); exit; }
    
    $stmt = $pdo->prepare("SELECT * FROM products_instock WHERE id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'item' => $item]);
    exit;
}

if ($action === 'save_product_instock') {
    $id = (int)($_POST['id'] ?? 0);
    $data = [
        'title' => $_POST['title'] ?? '',
        'article' => $_POST['article'] ?? '',
        'art' => $_POST['art'] ?? '',
        'art_full' => $_POST['art_full'] ?? '',
        'price' => (float)($_POST['price'] ?? 0),
        'zakup' => (float)($_POST['zakup'] ?? 0),
        'quantity' => (float)($_POST['quantity'] ?? 0),
        'category_id' => !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null,
        'brand_name' => $_POST['brand_name'] ?? '',
        'country_name' => $_POST['country_name'] ?? '',
        'description' => $_POST['description'] ?? '',
        'dlina' => $_POST['dlina'] ?? '',
        'shirina' => $_POST['shirina'] ?? '',
        'vysota' => $_POST['vysota'] ?? '',
        'moroz' => (int)($_POST['moroz'] ?? 0),
        'img_1' => $_POST['img_1'] ?? '',
        'img_2' => $_POST['img_2'] ?? '',
        'img_3' => $_POST['img_3'] ?? '',
        'img_4' => $_POST['img_4'] ?? '',
        'img_5' => $_POST['img_5'] ?? '',
        'img_6' => $_POST['img_6'] ?? '',
        'img_7' => $_POST['img_7'] ?? '',
        'img_8' => $_POST['img_8'] ?? '',
    ];
    
    try {
        if ($id > 0) {
            $sets = [];
            $params = [];
            foreach ($data as $k => $v) {
                $sets[] = "$k = ?";
                $params[] = $v;
            }
            $params[] = $id;
            $stmt = $pdo->prepare("UPDATE products_instock SET " . implode(', ', $sets) . " WHERE id = ?");
            $stmt->execute($params);
        } else {
            $data['external_id'] = 'manual_' . uniqid();
            $cols = implode(', ', array_keys($data));
            $phs = implode(', ', array_fill(0, count($data), '?'));
            $stmt = $pdo->prepare("INSERT INTO products_instock ($cols) VALUES ($phs)");
            $stmt->execute(array_values($data));
            $id = (int)$pdo->lastInsertId();
        }
        echo json_encode(['success' => true, 'id' => $id]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'delete_product_instock') {
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) { echo json_encode(['success' => false]); exit; }
    
    $stmt = $pdo->prepare("DELETE FROM products_instock WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(['success' => true]);
    exit;
}

// =========================================
// КАТЕГОРИИ (Урал Тойз) — CRUD
// =========================================

if ($action === 'get_categories') {
    $stmt = $pdo->query("SELECT id, parent_id, name FROM categories ORDER BY parent_id, name");
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'items' => $items]);
    exit;
}

if ($action === 'save_category') {
    $id = (int)($_POST['id'] ?? 0);
    $name = $_POST['name'] ?? '';
    $parentId = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
    
    if (!$name) { echo json_encode(['success' => false, 'message' => 'Название обязательно']); exit; }
    
    try {
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE categories SET name = ?, parent_id = ? WHERE id = ?");
            $stmt->execute([$name, $parentId, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO categories (name, parent_id) VALUES (?, ?)");
            $stmt->execute([$name, $parentId]);
            $id = (int)$pdo->lastInsertId();
        }
        echo json_encode(['success' => true, 'id' => $id]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'delete_category') {
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) { echo json_encode(['success' => false]); exit; }
    
    // Сначала обнуляем parent_id у дочерних
    $pdo->prepare("UPDATE categories SET parent_id = NULL WHERE parent_id = ?")->execute([$id]);
    // Обнуляем category_id у товаров
    $pdo->prepare("UPDATE products SET category_id = NULL WHERE category_id = ?")->execute([$id]);
    // Удаляем
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(['success' => true]);
    exit;
}

// =========================================
// КАТЕГОРИИ (МойСклад) — CRUD
// =========================================

if ($action === 'get_categories_instock') {
    $stmt = $pdo->query("SELECT id, parent_id, name, external_id FROM categories_instock ORDER BY parent_id, name");
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'items' => $items]);
    exit;
}

if ($action === 'save_category_instock') {
    $id = (int)($_POST['id'] ?? 0);
    $name = $_POST['name'] ?? '';
    $parentId = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
    
    if (!$name) { echo json_encode(['success' => false, 'message' => 'Название обязательно']); exit; }
    
    try {
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE categories_instock SET name = ?, parent_id = ? WHERE id = ?");
            $stmt->execute([$name, $parentId, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO categories_instock (name, parent_id, external_id) VALUES (?, ?, ?)");
            $stmt->execute([$name, $parentId, 'manual_' . uniqid()]);
            $id = (int)$pdo->lastInsertId();
        }
        echo json_encode(['success' => true, 'id' => $id]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'delete_category_instock') {
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) { echo json_encode(['success' => false]); exit; }
    
    $pdo->prepare("UPDATE categories_instock SET parent_id = NULL WHERE parent_id = ?")->execute([$id]);
    $pdo->prepare("UPDATE products_instock SET category_id = NULL WHERE category_id = ?")->execute([$id]);
    $stmt = $pdo->prepare("DELETE FROM categories_instock WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(['success' => true]);
    exit;
}

// =========================================
// ЦИФРОВЫЕ ТОВАРЫ — CRUD
// =========================================

if ($action === 'get_products_digital') {
    $page = max(1, (int)($_GET['page'] ?? 1));
    $limit = 20;
    $offset = ($page - 1) * $limit;
    $search = $_GET['search'] ?? '';
    $catId = (int)($_GET['cat_id'] ?? 0);
    
    $where = [];
    $params = [];
    
    if ($search) {
        $where[] = "(title LIKE ?)";
        $params[] = '%' . $search . '%';
    }
    if ($catId > 0) {
        $where[] = "category_id = ?";
        $params[] = $catId;
    }
    
    $whereSQL = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
    
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products_digital $whereSQL");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT id, title, price, old_price, category_id, img, is_active, sort_order, created_at FROM products_digital $whereSQL ORDER BY sort_order ASC, id DESC LIMIT ? OFFSET ?");
    $stmt->execute(array_merge($params, [$limit, $offset]));
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'items' => $items, 'total' => $total, 'page' => $page, 'pages' => max(1, ceil($total / $limit))]);
    exit;
}

if ($action === 'get_product_digital') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) { echo json_encode(['success' => false, 'message' => 'Нет ID']); exit; }
    
    $stmt = $pdo->prepare("SELECT * FROM products_digital WHERE id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'item' => $item]);
    exit;
}

if ($action === 'save_product_digital') {
    $id = (int)($_POST['id'] ?? 0);
    $data = [
        'title' => $_POST['title'] ?? '',
        'description' => $_POST['description'] ?? '',
        'price' => (float)($_POST['price'] ?? 0),
        'old_price' => $_POST['old_price'] !== '' ? (float)$_POST['old_price'] : null,
        'category_id' => !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null,
        'file_url' => $_POST['file_url'] ?? '',
        'img' => $_POST['img'] ?? '',
        'is_active' => (int)($_POST['is_active'] ?? 1),
        'sort_order' => (int)($_POST['sort_order'] ?? 0),
    ];
    
    try {
        if ($id > 0) {
            $sets = [];
            $params = [];
            foreach ($data as $k => $v) {
                $sets[] = "$k = ?";
                $params[] = $v;
            }
            $params[] = $id;
            $stmt = $pdo->prepare("UPDATE products_digital SET " . implode(', ', $sets) . " WHERE id = ?");
            $stmt->execute($params);
        } else {
            $cols = implode(', ', array_keys($data));
            $phs = implode(', ', array_fill(0, count($data), '?'));
            $stmt = $pdo->prepare("INSERT INTO products_digital ($cols) VALUES ($phs)");
            $stmt->execute(array_values($data));
            $id = (int)$pdo->lastInsertId();
        }
        echo json_encode(['success' => true, 'id' => $id]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'delete_product_digital') {
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) { echo json_encode(['success' => false]); exit; }
    
    $stmt = $pdo->prepare("DELETE FROM products_digital WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(['success' => true]);
    exit;
}

// =========================================
// КАТЕГОРИИ ЦИФРОВЫХ ТОВАРОВ — CRUD
// =========================================

if ($action === 'get_categories_digital') {
    $stmt = $pdo->query("SELECT id, parent_id, name, sort_order FROM categories_digital ORDER BY sort_order ASC, name");
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'items' => $items]);
    exit;
}

if ($action === 'save_category_digital') {
    $id = (int)($_POST['id'] ?? 0);
    $name = $_POST['name'] ?? '';
    $parentId = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    
    if (!$name) { echo json_encode(['success' => false, 'message' => 'Название обязательно']); exit; }
    
    try {
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE categories_digital SET name = ?, parent_id = ?, sort_order = ? WHERE id = ?");
            $stmt->execute([$name, $parentId, $sortOrder, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO categories_digital (name, parent_id, sort_order) VALUES (?, ?, ?)");
            $stmt->execute([$name, $parentId, $sortOrder]);
            $id = (int)$pdo->lastInsertId();
        }
        echo json_encode(['success' => true, 'id' => $id]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'delete_category_digital') {
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) { echo json_encode(['success' => false]); exit; }
    
    $pdo->prepare("UPDATE categories_digital SET parent_id = NULL WHERE parent_id = ?")->execute([$id]);
    $pdo->prepare("UPDATE products_digital SET category_id = NULL WHERE category_id = ?")->execute([$id]);
    $stmt = $pdo->prepare("DELETE FROM categories_digital WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(['success' => true]);
    exit;
}

// =========================================
// ЗАПУСК ИМПОРТА
// =========================================

if ($action === 'run_import_ural') {
    try {
        $scriptPath = __DIR__ . '/../import_ural_toys/import_to_db.php';
        
        // Запускаем в фоне
        $output = [];
        $returnVar = 0;
        exec("php " . escapeshellarg($scriptPath) . " 2>&1", $output, $returnVar);
        
        $result = implode("\n", $output);
        
        echo json_encode([
            'success' => $returnVar === 0,
            'output' => $result,
            'return_code' => $returnVar
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'run_import_moysklad') {
    try {
        // Проверяем, доступен ли обработчик
        $importUrl = rtrim((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . '/import_moysklad/index.php', '/');
        
        echo json_encode([
            'success' => true,
            'message' => 'Импорт МойСклад запускается автоматически при выгрузке из МойСклада. URL для настройки: ' . $importUrl,
            'url' => $importUrl
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// =========================================
// СТАТИСТИКА ИМПОРТА
// =========================================

if ($action === 'get_import_stats') {
    $stats = [];
    
    // Урал Тойз
    $stats['ural_products'] = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
    $stats['ural_categories'] = (int)$pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
    $stats['ural_last_import'] = $pdo->query("SELECT MAX(created_at) FROM products")->fetchColumn();
    
    // МойСклад
    $stats['moysklad_products'] = (int)$pdo->query("SELECT COUNT(*) FROM products_instock")->fetchColumn();
    $stats['moysklad_categories'] = (int)$pdo->query("SELECT COUNT(*) FROM categories_instock")->fetchColumn();
    $stats['moysklad_last_import'] = $pdo->query("SELECT MAX(created_at) FROM products_instock")->fetchColumn();
    
    // Цифровые товары
    $stats['digital_products'] = (int)$pdo->query("SELECT COUNT(*) FROM products_digital")->fetchColumn();
    $stats['digital_categories'] = (int)$pdo->query("SELECT COUNT(*) FROM categories_digital")->fetchColumn();
    
    echo json_encode(['success' => true, 'stats' => $stats]);
    exit;
}

// =========================================
// СЛАЙДЫ КИОСКА — CRUD
// =========================================

if ($action === 'get_kiosk_slides') {
    $stmt = $pdo->query("SELECT id, image_url, sort_order, is_active, created_at FROM kiosk_slides ORDER BY sort_order ASC, id ASC");
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'items' => $items]);
    exit;
}

if ($action === 'save_kiosk_slide') {
    $id = (int)($_POST['id'] ?? 0);
    $imageUrl = $_POST['image_url'] ?? '';
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    $isActive = (int)($_POST['is_active'] ?? 1);
    
    if (!$imageUrl) { echo json_encode(['success' => false, 'message' => 'URL изображения обязателен']); exit; }
    
    try {
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE kiosk_slides SET image_url = ?, sort_order = ?, is_active = ? WHERE id = ?");
            $stmt->execute([$imageUrl, $sortOrder, $isActive, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO kiosk_slides (image_url, sort_order, is_active) VALUES (?, ?, ?)");
            $stmt->execute([$imageUrl, $sortOrder, $isActive]);
            $id = (int)$pdo->lastInsertId();
        }
        echo json_encode(['success' => true, 'id' => $id]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'delete_kiosk_slide') {
    $id = (int)($_POST['id'] ?? 0);
    if (!$id) { echo json_encode(['success' => false]); exit; }
    
    $stmt = $pdo->prepare("DELETE FROM kiosk_slides WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(['success' => true]);
    exit;
}

// =========================================
// ЗАГРУЗКА ИЗОБРАЖЕНИЯ ДЛЯ СЛАЙДА КИОСКА
// =========================================

if ($action === 'upload_kiosk_slide_image') {
    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'Ошибка загрузки файла']);
        exit;
    }
    
    $file = $_FILES['image'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    if (!in_array($ext, $allowed)) {
        echo json_encode(['success' => false, 'message' => 'Разрешены только: ' . implode(', ', $allowed)]);
        exit;
    }
    
    $filename = 'slide_' . time() . '_' . uniqid() . '.' . $ext;
    $uploadDir = __DIR__ . '/../kiosk/slide/img/';
    
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $destPath = $uploadDir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $destPath)) {
        $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $url = $scheme . '://' . $host . '/kiosk/slide/img/' . $filename;
        
        echo json_encode(['success' => true, 'url' => $url, 'filename' => $filename]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Ошибка сохранения файла']);
    }
    exit;
}

// =========================================
// НАСТРОЙКИ САЙТА (site_settings)
// =========================================

if ($action === 'get_site_settings') {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
    $settings = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $settings[$row['setting_key']] = json_decode($row['setting_value'], true);
    }
    echo json_encode(['success' => true, 'settings' => $settings]);
    exit;
}

if ($action === 'save_site_settings') {
    $key = $_POST['setting_key'] ?? '';
    $value = $_POST['setting_value'] ?? '';
    
    if (!$key) {
        echo json_encode(['success' => false, 'message' => 'Не указан ключ настройки']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->execute([$key, $value, $value]);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// По умолчанию
echo json_encode(['success' => false, 'message' => 'Неизвестное действие']);
exit;