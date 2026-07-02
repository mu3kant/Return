<?php
/**
 * config/config.php — подключение к БД с автосозданием таблиц
 * и проверкой/добавлением недостающих колонок
 * 
 * .env лежит вне веб-корня: /var/www/u3514800/.env
 */

/**
 * Загружает переменные из .env файла
 */
function loadEnvFile(string $path): void {
    if (!file_exists($path)) return;
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (false !== strpos($line, '=')) {
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value, "\"'");
            putenv("$name=$value");
        }
    }
}

$envPath = __DIR__ . '/../../../.env';
loadEnvFile($envPath);

if (!getenv('DB_NAME')) {
    loadEnvFile(__DIR__ . '/../.env');
}

$host = getenv('DB_HOST') ?: 'localhost';
$name = getenv('DB_NAME') ?: '';
$user = getenv('DB_USER') ?: '';
$pass = getenv('DB_PASS') ?: '';

if (empty($name) || empty($user)) {
    error_log('Ошибка config.php: Не настроены переменные окружения для БД. Проверьте .env');
    return;
}

$dsn = "mysql:host=$host;dbname=$name;charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

/**
 * Проверяет и добавляет недостающие колонки в таблицу.
 * Данные в таблице НЕ стираются — только ALTER TABLE ADD COLUMN.
 */
function ensureTableColumns(PDO $pdo, string $tableName, array $columns): void {
    $stmt = $pdo->query("SHOW COLUMNS FROM `$tableName`");
    $existing = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $existing[strtolower($row['Field'])] = true;
    }
    foreach ($columns as $colName => $colDef) {
        if (!isset($existing[strtolower($colName)])) {
            $sql = "ALTER TABLE `$tableName` ADD COLUMN `$colName` $colDef";
            $pdo->exec($sql);
            error_log("config.php: Добавлена колонка `$colName` в таблицу `$tableName`");
        }
    }
}

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
    
    // =========================================
    // АВТОМАТИЧЕСКОЕ СОЗДАН��Е ТАБЛИЦ
    // =========================================
    
    // --- categories (Урал Тойз) ---
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `categories` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `parent_id` int(11) DEFAULT NULL,
            `name` varchar(255) NOT NULL,
            `import_hash` varchar(255) DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_parent_id` (`parent_id`),
            KEY `idx_import_hash` (`import_hash`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    ensureTableColumns($pdo, 'categories', [
        'parent_id'   => "int(11) DEFAULT NULL",
        'name'        => "varchar(255) NOT NULL",
        'import_hash' => "varchar(255) DEFAULT NULL",
        'created_at'  => "timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP",
        'updated_at'  => "timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
    ]);
    
    // --- products (Урал Тойз) ---
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `products` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `art` varchar(255) DEFAULT NULL,
            `title` varchar(500) NOT NULL,
            `article` varchar(255) DEFAULT NULL,
            `art_full` varchar(255) DEFAULT NULL,
            `price` decimal(10,2) NOT NULL DEFAULT 0.00,
            `zakup` decimal(10,2) NOT NULL DEFAULT 0.00,
            `count` int(11) NOT NULL DEFAULT 0,
            `category_id` int(11) DEFAULT NULL,
            `description` text DEFAULT NULL,
            `inbox` int(11) NOT NULL DEFAULT 0,
            `dlina` varchar(50) DEFAULT NULL,
            `shirina` varchar(50) DEFAULT NULL,
            `vysota` varchar(50) DEFAULT NULL,
            `volume` decimal(10,2) NOT NULL DEFAULT 0.00,
            `cancel` int(11) NOT NULL DEFAULT 0,
            `kratno` int(11) NOT NULL DEFAULT 0,
            `shtrih` varchar(255) DEFAULT NULL,
            `moroz` int(11) DEFAULT 0,
            `brand_name` varchar(255) DEFAULT NULL,
            `country_name` varchar(255) DEFAULT NULL,
            `img_1` varchar(500) DEFAULT NULL,
            `img_2` varchar(500) DEFAULT NULL,
            `img_3` varchar(500) DEFAULT NULL,
            `img_4` varchar(500) DEFAULT NULL,
            `img_5` varchar(500) DEFAULT NULL,
            `img_6` varchar(500) DEFAULT NULL,
            `img_7` varchar(500) DEFAULT NULL,
            `img_8` varchar(500) DEFAULT NULL,
            `import_hash` varchar(255) DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_art` (`art`),
            KEY `idx_category_id` (`category_id`),
            KEY `idx_article` (`article`),
            KEY `idx_title` (`title`(255)),
            KEY `idx_import_hash` (`import_hash`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    ensureTableColumns($pdo, 'products', [
        'art'         => "varchar(255) DEFAULT NULL",
        'title'       => "varchar(500) NOT NULL",
        'article'     => "varchar(255) DEFAULT NULL",
        'art_full'    => "varchar(255) DEFAULT NULL",
        'price'       => "decimal(10,2) NOT NULL DEFAULT 0.00",
        'zakup'       => "decimal(10,2) NOT NULL DEFAULT 0.00",
        'count'       => "int(11) NOT NULL DEFAULT 0",
        'category_id' => "int(11) DEFAULT NULL",
        'description' => "text DEFAULT NULL",
        'inbox'       => "int(11) NOT NULL DEFAULT 0",
        'dlina'       => "varchar(50) DEFAULT NULL",
        'shirina'     => "varchar(50) DEFAULT NULL",
        'vysota'      => "varchar(50) DEFAULT NULL",
        'volume'      => "decimal(10,2) NOT NULL DEFAULT 0.00",
        'cancel'      => "int(11) NOT NULL DEFAULT 0",
        'kratno'      => "int(11) NOT NULL DEFAULT 0",
        'shtrih'      => "varchar(255) DEFAULT NULL",
        'moroz'       => "int(11) DEFAULT 0",
        'brand_name'  => "varchar(255) DEFAULT NULL",
        'country_name'=> "varchar(255) DEFAULT NULL",
        'img_1'       => "varchar(500) DEFAULT NULL",
        'img_2'       => "varchar(500) DEFAULT NULL",
        'img_3'       => "varchar(500) DEFAULT NULL",
        'img_4'       => "varchar(500) DEFAULT NULL",
        'img_5'       => "varchar(500) DEFAULT NULL",
        'img_6'       => "varchar(500) DEFAULT NULL",
        'img_7'       => "varchar(500) DEFAULT NULL",
        'img_8'       => "varchar(500) DEFAULT NULL",
        'import_hash' => "varchar(255) DEFAULT NULL",
        'created_at'  => "timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP",
        'updated_at'  => "timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
        // Новые колонки для скидок и плашек
        'discount_type'  => "varchar(20) DEFAULT NULL COMMENT 'Тип скидки: percent или amount'",
        'discount_value' => "decimal(10,2) DEFAULT 0.00 COMMENT 'Значе��ие скидки'",
        'is_sale'        => "tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Плашка Акция'",
        'is_new'         => "tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Плашка Новинка'",
    ]);
    
    // --- categories_instock (МойСклад) ---
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `categories_instock` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `external_id` varchar(255) NOT NULL COMMENT 'UUID из МойСклад',
            `parent_id` int(11) DEFAULT NULL,
            `name` varchar(255) NOT NULL,
            `import_hash` varchar(255) DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_external_id` (`external_id`),
            KEY `idx_parent_id` (`parent_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    ensureTableColumns($pdo, 'categories_instock', [
        'external_id' => "varchar(255) NOT NULL COMMENT 'UUID из МойСклад'",
        'parent_id'   => "int(11) DEFAULT NULL",
        'name'        => "varchar(255) NOT NULL",
        'import_hash' => "varchar(255) DEFAULT NULL",
        'created_at'  => "timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP",
        'updated_at'  => "timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
    ]);
    
    // --- products_instock (МойСклад) ---
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `products_instock` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `external_id` varchar(255) NOT NULL COMMENT 'UUID из МойСклад',
            `art` varchar(255) DEFAULT NULL,
            `title` varchar(500) NOT NULL,
            `article` varchar(255) DEFAULT NULL,
            `art_full` varchar(255) DEFAULT NULL,
            `price` decimal(10,2) NOT NULL DEFAULT 0.00,
            `zakup` decimal(10,2) NOT NULL DEFAULT 0.00,
            `quantity` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Остаток на складе',
            `count` int(11) NOT NULL DEFAULT 0,
            `category_id` int(11) DEFAULT NULL,
            `description` text DEFAULT NULL,
            `dlina` varchar(50) DEFAULT NULL,
            `shirina` varchar(50) DEFAULT NULL,
            `vysota` varchar(50) DEFAULT NULL,
            `volume` decimal(10,2) NOT NULL DEFAULT 0.00,
            `brand_name` varchar(255) DEFAULT NULL,
            `country_name` varchar(255) DEFAULT NULL,
            `moroz` int(11) DEFAULT 0,
            `inbox` int(11) NOT NULL DEFAULT 0,
            `cancel` int(11) NOT NULL DEFAULT 0,
            `kratno` int(11) NOT NULL DEFAULT 0,
            `shtrih` varchar(255) DEFAULT NULL,
            `material` varchar(255) DEFAULT NULL COMMENT 'Материал',
            `age` varchar(255) DEFAULT NULL COMMENT 'Возраст',
            `img_1` varchar(500) DEFAULT NULL,
            `img_2` varchar(500) DEFAULT NULL,
            `img_3` varchar(500) DEFAULT NULL,
            `img_4` varchar(500) DEFAULT NULL,
            `img_5` varchar(500) DEFAULT NULL,
            `img_6` varchar(500) DEFAULT NULL,
            `img_7` varchar(500) DEFAULT NULL,
            `img_8` varchar(500) DEFAULT NULL,
            `import_hash` varchar(255) DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_external_id` (`external_id`),
            KEY `idx_category_id` (`category_id`),
            KEY `idx_article` (`article`),
            KEY `idx_art` (`art`),
            KEY `idx_title` (`title`(255))
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    ensureTableColumns($pdo, 'products_instock', [
        'external_id' => "varchar(255) NOT NULL COMMENT 'UUID из МойСклад'",
        'art'         => "varchar(255) DEFAULT NULL",
        'title'       => "varchar(500) NOT NULL",
        'article'     => "varchar(255) DEFAULT NULL",
        'art_full'    => "varchar(255) DEFAULT NULL",
        'price'       => "decimal(10,2) NOT NULL DEFAULT 0.00",
        'zakup'       => "decimal(10,2) NOT NULL DEFAULT 0.00",
        'quantity'    => "decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Остаток на складе'",
        'count'       => "int(11) NOT NULL DEFAULT 0",
        'category_id' => "int(11) DEFAULT NULL",
        'description' => "text DEFAULT NULL",
        'dlina'       => "varchar(50) DEFAULT NULL",
        'shirina'     => "varchar(50) DEFAULT NULL",
        'vysota'      => "varchar(50) DEFAULT NULL",
        'volume'      => "decimal(10,2) NOT NULL DEFAULT 0.00",
        'brand_name'  => "varchar(255) DEFAULT NULL",
        'country_name'=> "varchar(255) DEFAULT NULL",
        'moroz'       => "int(11) DEFAULT 0",
        'inbox'       => "int(11) NOT NULL DEFAULT 0",
        'cancel'      => "int(11) NOT NULL DEFAULT 0",
        'kratno'      => "int(11) NOT NULL DEFAULT 0",
        'shtrih'      => "varchar(255) DEFAULT NULL",
        'material'    => "varchar(255) DEFAULT NULL COMMENT 'Материал'",
        'age'         => "varchar(255) DEFAULT NULL COMMENT 'Возраст'",
        'img_1'       => "varchar(500) DEFAULT NULL",
        'img_2'       => "varchar(500) DEFAULT NULL",
        'img_3'       => "varchar(500) DEFAULT NULL",
        'img_4'       => "varchar(500) DEFAULT NULL",
        'img_5'       => "varchar(500) DEFAULT NULL",
        'img_6'       => "varchar(500) DEFAULT NULL",
        'img_7'       => "varchar(500) DEFAULT NULL",
        'img_8'       => "varchar(500) DEFAULT NULL",
        'import_hash' => "varchar(255) DEFAULT NULL",
        'created_at'  => "timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP",
        'updated_at'  => "timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
        // Новые колонки для скидок и плашек
        'discount_type'  => "varchar(20) DEFAULT NULL COMMENT 'Тип скидки: percent или amount'",
        'discount_value' => "decimal(10,2) DEFAULT 0.00 COMMENT 'Значение скидки'",
        'is_sale'        => "tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Плашка Акция'",
        'is_new'         => "tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Плашка Новинка'",
    ]);
    
    // --- admin_visits ---
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `admin_visits` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `page_url` varchar(500) DEFAULT NULL,
            `ip_address` varchar(45) DEFAULT NULL,
            `user_agent` text DEFAULT NULL,
            `visited_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_visited_at` (`visited_at`),
            KEY `idx_page_url` (`page_url`(255))
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    ensureTableColumns($pdo, 'admin_visits', [
        'page_url'   => "varchar(500) DEFAULT NULL",
        'ip_address' => "varchar(45) DEFAULT NULL",
        'user_agent' => "text DEFAULT NULL",
        'visited_at' => "timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP",
    ]);
    
    // --- admin_cart_log ---
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `admin_cart_log` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `action_type` varchar(100) DEFAULT NULL,
            `product_id` int(11) DEFAULT 0,
            `ip_address` varchar(45) DEFAULT NULL,
            `user_agent` text DEFAULT NULL,
            `details` text DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_action_type` (`action_type`),
            KEY `idx_created_at` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    ensureTableColumns($pdo, 'admin_cart_log', [
        'action_type' => "varchar(100) DEFAULT NULL",
        'product_id'  => "int(11) DEFAULT 0",
        'ip_address'  => "varchar(45) DEFAULT NULL",
        'user_agent'  => "text DEFAULT NULL",
        'details'     => "text DEFAULT NULL",
        'created_at'  => "timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP",
    ]);
    
    // --- admin_orders ---
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `admin_orders` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `order_number` varchar(20) NOT NULL,
            `status` enum('new','confirmed','completed','cancelled') NOT NULL DEFAULT 'new',
            `total_sum` decimal(12,2) NOT NULL DEFAULT 0.00,
            `total_items` int(11) NOT NULL DEFAULT 0,
            `items_json` longtext DEFAULT NULL,
            `customer_ip` varchar(45) DEFAULT NULL,
            `customer_agent` text DEFAULT NULL,
            `notes` text DEFAULT NULL,
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_order_number` (`order_number`),
            KEY `idx_status` (`status`),
            KEY `idx_created_at` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    ensureTableColumns($pdo, 'admin_orders', [
        'order_number'  => "varchar(20) NOT NULL",
        'status'        => "enum('new','confirmed','completed','cancelled') NOT NULL DEFAULT 'new'",
        'total_sum'     => "decimal(12,2) NOT NULL DEFAULT 0.00",
        'total_items'   => "int(11) NOT NULL DEFAULT 0",
        'items_json'    => "longtext DEFAULT NULL",
        'customer_ip'   => "varchar(45) DEFAULT NULL",
        'customer_agent'=> "text DEFAULT NULL",
        'notes'         => "text DEFAULT NULL",
        'phone'         => "varchar(20) DEFAULT NULL COMMENT 'Телефон покупателя из киоска'",
        'created_at'    => "datetime NOT NULL DEFAULT CURRENT_TIMESTAMP",
        'updated_at'    => "datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
    ]);
    
    // --- products_digital ---
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `products_digital` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `title` varchar(500) NOT NULL,
            `description` text DEFAULT NULL,
            `price` decimal(10,2) NOT NULL DEFAULT 0.00,
            `old_price` decimal(10,2) DEFAULT NULL COMMENT 'Зачёркнутая цена для скидки',
            `category_id` int(11) DEFAULT NULL,
            `file_url` varchar(1000) DEFAULT NULL COMMENT 'Ссылка на файл или внешний ресурс',
            `img` varchar(500) DEFAULT NULL,
            `is_active` tinyint(1) NOT NULL DEFAULT 1,
            `sort_order` int(11) NOT NULL DEFAULT 0,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_category_id` (`category_id`),
            KEY `idx_is_active` (`is_active`),
            KEY `idx_sort_order` (`sort_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    ensureTableColumns($pdo, 'products_digital', [
        'title'       => "varchar(500) NOT NULL",
        'description' => "text DEFAULT NULL",
        'price'       => "decimal(10,2) NOT NULL DEFAULT 0.00",
        'old_price'   => "decimal(10,2) DEFAULT NULL COMMENT 'Зачёркнутая цена для скидки'",
        'category_id' => "int(11) DEFAULT NULL",
        'file_url'    => "varchar(1000) DEFAULT NULL COMMENT 'Ссылка на файл или внешний ресурс'",
        'img'         => "varchar(500) DEFAULT NULL",
        'is_active'   => "tinyint(1) NOT NULL DEFAULT 1",
        'sort_order'  => "int(11) NOT NULL DEFAULT 0",
        'created_at'  => "timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP",
        'updated_at'  => "timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
        // Новые колонки для скидок и плашек
        'discount_type'  => "varchar(20) DEFAULT NULL COMMENT 'Тип скидки: percent или amount'",
        'discount_value' => "decimal(10,2) DEFAULT 0.00 COMMENT 'Значение скидки'",
        'is_sale'        => "tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Плашка Акция'",
        'is_new'         => "tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Плашка Новинка'",
    ]);
    
    // --- categories_digital ---
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `categories_digital` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `parent_id` int(11) DEFAULT NULL,
            `name` varchar(255) NOT NULL,
            `sort_order` int(11) NOT NULL DEFAULT 0,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_parent_id` (`parent_id`),
            KEY `idx_sort_order` (`sort_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    ensureTableColumns($pdo, 'categories_digital', [
        'parent_id'  => "int(11) DEFAULT NULL",
        'name'       => "varchar(255) NOT NULL",
        'sort_order' => "int(11) NOT NULL DEFAULT 0",
        'created_at' => "timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP",
        'updated_at' => "timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
    ]);
    
    // --- home_slider ---
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `home_slider` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `image_url` varchar(1000) NOT NULL COMMENT 'URL изображения',
            `link_url` varchar(1000) DEFAULT NULL COMMENT 'Ссылка при клике',
            `title` varchar(500) DEFAULT NULL COMMENT 'Заголовок на слайде',
            `subtitle` varchar(1000) DEFAULT NULL COMMENT 'Подзаголовок',
            `sort_order` int(11) NOT NULL DEFAULT 0,
            `is_active` tinyint(1) NOT NULL DEFAULT 1,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_sort_order` (`sort_order`),
            KEY `idx_is_active` (`is_active`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    ensureTableColumns($pdo, 'home_slider', [
        'image_url'  => "varchar(1000) NOT NULL COMMENT 'URL изображения'",
        'link_url'   => "varchar(1000) DEFAULT NULL COMMENT 'Ссылка при клике'",
        'title'      => "varchar(500) DEFAULT NULL COMMENT 'Заголовок на слайде'",
        'subtitle'   => "varchar(1000) DEFAULT NULL COMMENT 'Подзаголовок'",
        'sort_order' => "int(11) NOT NULL DEFAULT 0",
        'is_active'  => "tinyint(1) NOT NULL DEFAULT 1",
        'created_at' => "timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP",
        'updated_at' => "timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
    ]);
    
    // --- kiosk_slides ---
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `kiosk_slides` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `image_url` varchar(1000) NOT NULL COMMENT 'URL изображения слайда',
            `sort_order` int(11) NOT NULL DEFAULT 0,
            `is_active` tinyint(1) NOT NULL DEFAULT 1,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_sort_order` (`sort_order`),
            KEY `idx_is_active` (`is_active`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    ensureTableColumns($pdo, 'kiosk_slides', [
        'image_url'  => "varchar(1000) NOT NULL COMMENT 'URL изображения слайда'",
        'sort_order' => "int(11) NOT NULL DEFAULT 0",
        'is_active'  => "tinyint(1) NOT NULL DEFAULT 1",
        'created_at' => "timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP",
        'updated_at' => "timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
    ]);
    
    // =========================================
    // НОВЫЕ ТАБЛИЦЫ
    // =========================================
    
    // --- site_pages (дерево страниц сайта) ---
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `site_pages` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `parent_id` int(11) DEFAULT NULL,
            `slug` varchar(100) NOT NULL COMMENT 'Уникальный идентификатор страницы',
            `title` varchar(255) NOT NULL COMMENT 'Заголовок страницы',
            `content` longtext DEFAULT NULL COMMENT 'HTML-содержимое страницы',
            `sort_order` int(11) NOT NULL DEFAULT 0,
            `is_enabled` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Страница включена',
            `show_in_menu` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Показывать в меню',
            `meta_title` varchar(255) DEFAULT NULL,
            `meta_description` text DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_slug` (`slug`),
            KEY `idx_parent_id` (`parent_id`),
            KEY `idx_sort_order` (`sort_order`),
            KEY `idx_is_enabled` (`is_enabled`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // --- news_promotions (акции и новости) ---
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `news_promotions` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `type` enum('news','promotion') NOT NULL DEFAULT 'news' COMMENT 'Тип: новость или акция',
            `title` varchar(500) NOT NULL,
            `short_text` text DEFAULT NULL COMMENT 'Краткий текст для карточки',
            `full_text` longtext DEFAULT NULL COMMENT 'Полный текст',
            `image_url` varchar(1000) DEFAULT NULL,
            `link_url` varchar(1000) DEFAULT NULL,
            `date_from` date DEFAULT NULL COMMENT 'Дата начала акции',
            `date_to` date DEFAULT NULL COMMENT 'Дата окончания акции',
            `sort_order` int(11) NOT NULL DEFAULT 0,
            `is_active` tinyint(1) NOT NULL DEFAULT 1,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_type` (`type`),
            KEY `idx_is_active` (`is_active`),
            KEY `idx_sort_order` (`sort_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    
    // --- site_settings ---
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `site_settings` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `setting_key` varchar(100) NOT NULL COMMENT 'Ключ настройки',
            `setting_value` longtext DEFAULT NULL COMMENT 'Значение настройки (JSON)',
            `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uk_setting_key` (`setting_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    ensureTableColumns($pdo, 'site_settings', [
        'setting_key'   => "varchar(100) NOT NULL COMMENT 'Ключ настройки'",
        'setting_value' => "longtext DEFAULT NULL COMMENT 'Значение настройки (JSON)'",
        'updated_at'    => "timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
    ]);
    
    // =========================================
    // ЗНАЧЕНИЯ ПО УМОЛЧАНИЮ ДЛЯ НАСТРОЕК САЙТА
    // =========================================
    $defaultSettings = [
        'catalog_view' => json_encode([
            'default_view' => 'grid',
            'grid_columns' => 3,
        ]),
        'chars_products' => json_encode([
            ['field' => 'dlina', 'label' => 'Длина', 'enabled' => true],
            ['field' => 'shirina', 'label' => 'Ширина', 'enabled' => true],
            ['field' => 'vysota', 'label' => 'Высота', 'enabled' => true],
            ['field' => 'brand_name', 'label' => 'Бренд', 'enabled' => true],
            ['field' => 'country_name', 'label' => 'Страна', 'enabled' => true],
            ['field' => 'moroz', 'label' => 'Морозостойкий', 'enabled' => true],
        ]),
        'chars_products_instock' => json_encode([
            ['field' => 'dlina', 'label' => 'Длина', 'enabled' => true],
            ['field' => 'shirina', 'label' => 'Ширина', 'enabled' => true],
            ['field' => 'vysota', 'label' => 'Высота', 'enabled' => true],
            ['field' => 'brand_name', 'label' => 'Бренд', 'enabled' => true],
            ['field' => 'country_name', 'label' => 'Страна', 'enabled' => true],
            ['field' => 'age', 'label' => 'Возраст', 'enabled' => true],
            ['field' => 'material', 'label' => 'Материал', 'enabled' => true],
            ['field' => 'moroz', 'label' => 'Морозостойкий', 'enabled' => true],
        ]),
        'chars_products_digital' => json_encode([
            ['field' => 'old_price', 'label' => 'Старая цена', 'enabled' => true],
            ['field' => 'file_url', 'label' => 'Файл', 'enabled' => true],
        ]),
        'popup_chars' => json_encode([
            ['field' => 'dimensions', 'label' => 'Габариты', 'enabled' => true],
            ['field' => 'age', 'label' => 'Возраст', 'enabled' => true],
            ['field' => 'material', 'label' => 'Материал', 'enabled' => true],
            ['field' => 'brand', 'label' => 'Бренд', 'enabled' => true],
            ['field' => 'country', 'label' => 'Страна', 'enabled' => true],
            ['field' => 'moroz', 'label' => 'Морозостойкий', 'enabled' => true],
        ]),
        // Новые настройки
        'site_branding' => json_encode([
            'favicon' => '/icon/favicon.ico',
            'site_logo' => '/img/logo.png',
            'kiosk_logo' => '/img/logo.png',
        ]),
        'site_theme' => json_encode([
            'default_theme' => 'light',
            'allow_theme_switch' => true,
        ]),
        'discount_settings' => json_encode([
            'show_discount_badge' => true,
            'discount_label' => 'Скидка',
            'sale_label' => 'Акция',
            'new_label' => 'Новинка',
        ]),
    ];
    
    foreach ($defaultSettings as $key => $value) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM site_settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        if ((int)$stmt->fetchColumn() === 0) {
            $stmt = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)");
            $stmt->execute([$key, $value]);
        }
    }
    
    // =========================================
    // СТРАНИЦЫ ПО УМОЛЧАНИЮ (site_pages)
    // =========================================
    $defaultPages = [
        ['slug' => 'home', 'title' => 'Главная', 'sort_order' => 0, 'show_in_menu' => 1],
        ['slug' => 'catalog', 'title' => 'Каталог', 'sort_order' => 1, 'show_in_menu' => 1],
        ['slug' => 'about', 'title' => 'О магазине', 'sort_order' => 2, 'show_in_menu' => 1],
        ['slug' => 'contacts', 'title' => 'Контакты', 'sort_order' => 3, 'show_in_menu' => 1],
        ['slug' => 'delivery', 'title' => 'Доставка', 'sort_order' => 4, 'show_in_menu' => 1],
        ['slug' => 'pay', 'title' => 'Оплата', 'sort_order' => 5, 'show_in_menu' => 1],
        ['slug' => 'stock', 'title' => 'Акции', 'sort_order' => 6, 'show_in_menu' => 1],
        ['slug' => 'game-zone', 'title' => 'Игровая зона', 'sort_order' => 7, 'show_in_menu' => 1],
        ['slug' => 'policy', 'title' => 'Политика конфиденциальности', 'sort_order' => 8, 'show_in_menu' => 0],
        ['slug' => 'offer', 'title' => 'Публичная оферта', 'sort_order' => 9, 'show_in_menu' => 0],
    ];
    
    foreach ($defaultPages as $page) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM site_pages WHERE slug = ?");
        $stmt->execute([$page['slug']]);
        if ((int)$stmt->fetchColumn() === 0) {
            $stmt = $pdo->prepare("INSERT INTO site_pages (slug, title, sort_order, show_in_menu, is_enabled) VALUES (?, ?, ?, ?, 1)");
            $stmt->execute([$page['slug'], $page['title'], $page['sort_order'], $page['show_in_menu']]);
        }
    }
    
} catch (PDOException $e) {
    error_log('DB Connection Error: ' . $e->getMessage());
}