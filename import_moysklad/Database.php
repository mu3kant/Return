<?php
/**
 * import_moysklad/Database.php
 * 
 * Класс для работы с таблицами товаров в наличии.
 * Предоставляет методы для вставки, обновления и удаления
 * товаров, категорий и привязок.
 */

class InstockDatabase
{
    private PDO $pdo;
    private string $productsTable;
    private string $categoriesTable;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->productsTable   = CML_PRODUCTS_TABLE;
        $this->categoriesTable = CML_CATEGORIES_TABLE;
    }

    // ============================================================
    // КАТЕГОРИИ
    // ============================================================

    /**
     * Получить ID категории по внешнему коду (1c_id / uuid)
     */
    public function getCategoryByExternalId(string $externalId): ?int
    {
        $stmt = $this->pdo->prepare(
            "SELECT id FROM {$this->categoriesTable} WHERE external_id = ? LIMIT 1"
        );
        $stmt->execute([$externalId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? (int)$row['id'] : null;
    }

    /**
     * Вставить или обновить категорию. Возвращает её ID.
     */
    public function upsertCategory(array $data): int
    {
        $externalId = $data['external_id'];
        $name       = $data['name'];
        $parentId   = $data['parent_id'] ?? null;

        $existingId = $this->getCategoryByExternalId($externalId);

        if ($existingId) {
            $stmt = $this->pdo->prepare(
                "UPDATE {$this->categoriesTable} 
                 SET name = ?, parent_id = ? 
                 WHERE id = ?"
            );
            $stmt->execute([$name, $parentId, $existingId]);
            return $existingId;
        } else {
            $stmt = $this->pdo->prepare(
                "INSERT INTO {$this->categoriesTable} (external_id, name, parent_id) 
                 VALUES (?, ?, ?)"
            );
            $stmt->execute([$externalId, $name, $parentId]);
            return (int)$this->pdo->lastInsertId();
        }
    }

    /**
     * Получить все категории в виде массива [external_id => ['id' => ..., 'parent_external_id' => ...]]
     */
    public function getAllCategoriesMap(): array
    {
        $stmt = $this->pdo->query(
            "SELECT id, external_id, parent_id FROM {$this->categoriesTable}"
        );
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $map = [];
        foreach ($rows as $row) {
            $map[$row['external_id']] = $row;
        }
        return $map;
    }

    // ============================================================
    // ТОВАРЫ
    // ============================================================

    /**
     * Получить ID товара по внешнему коду (uuid из МойСклад)
     */
    public function getProductByExternalId(string $externalId): ?int
    {
        $stmt = $this->pdo->prepare(
            "SELECT id FROM {$this->productsTable} WHERE external_id = ? LIMIT 1"
        );
        $stmt->execute([$externalId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? (int)$row['id'] : null;
    }

    /**
     * Вставить или обновить товар. Возвращает его ID.
     * 
     * @param array $data Поля товара
     * @return int
     */
    public function upsertProduct(array $data): int
    {
        $externalId = $data['external_id'];
        $existingId = $this->getProductByExternalId($externalId);

        $fields = [
            'external_id' => $externalId,
            'title'       => $data['title'] ?? '',
            'article'     => $data['article'] ?? '',
            'price'       => (float)($data['price'] ?? 0),
            'zakup'       => (float)($data['zakup'] ?? 0),
            'dlina'       => $data['dlina'] ?? null,
            'shirina'     => $data['shirina'] ?? null,
            'vysota'      => $data['vysota'] ?? null,
            'brand_name'  => $data['brand_name'] ?? '',
            'country_name'=> $data['country_name'] ?? '',
            'art_full'    => $data['art_full'] ?? '',
            'shtrih'      => $data['shtrih'] ?? '',
            'moroz'       => (int)($data['moroz'] ?? 0),
            'material'    => $data['material'] ?? '',
            'age'         => $data['age'] ?? '',
            'description' => $data['description'] ?? '',
            'category_id' => $data['category_id'] ?? null,
            'quantity'    => (float)($data['quantity'] ?? 0),
        ];

        if ($existingId) {
            $setParts = [];
            $params = [];
            foreach ($fields as $key => $value) {
                $setParts[] = "$key = ?";
                $params[] = $value;
            }
            $params[] = $existingId;
            $sql = "UPDATE {$this->productsTable} SET " . implode(', ', $setParts) . " WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $existingId;
        } else {
            $columns = array_keys($fields);
            $placeholders = array_fill(0, count($columns), '?');
            $sql = "INSERT INTO {$this->productsTable} (" . implode(', ', $columns) . ") 
                    VALUES (" . implode(', ', $placeholders) . ")";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(array_values($fields));
            return (int)$this->pdo->lastInsertId();
        }
    }

    /**
     * Обновить только цену и количество товара по external_id.
     * Не затрагивает остальные поля (название, артикул, категорию и т.д.)
     *
     * @param string $externalId Внешний код товара
     * @param float $price Цена
     * @param float $quantity Количество (остаток)
     * @return bool true если товар найден и обновлён
     */
    public function updateProductPriceAndQuantity(string $externalId, float $price, float $quantity): bool
    {
        $existingId = $this->getProductByExternalId($externalId);
        if (!$existingId) {
            return false;
        }

        $stmt = $this->pdo->prepare(
            "UPDATE {$this->productsTable} SET price = ?, quantity = ? WHERE id = ?"
        );
        $stmt->execute([$price, $quantity, $existingId]);
        return true;
    }

    /**
     * Удалить товар по external_id.
     * Используется, когда в файле остатков пришло нулевое количество.
     *
     * @param string $externalId Внешний код товара
     * @return bool true если товар был найден и удалён
     */
    public function deleteProductByExternalId(string $externalId): bool
    {
        $existingId = $this->getProductByExternalId($externalId);
        if (!$existingId) {
            return false;
        }

        $stmt = $this->pdo->prepare(
            "DELETE FROM {$this->productsTable} WHERE id = ?"
        );
        $stmt->execute([$existingId]);
        return true;
    }

    /**
     * Обновить изображения товара (img_1 ... img_8)
     * 
     * @param int $productId ID товара
     * @param array $imageUrls Массив URL изображений (до 8 штук)
     */
    public function updateProductImages(int $productId, array $imageUrls): void
    {
        $fields = [];
        for ($i = 0; $i < min(count($imageUrls), 8); $i++) {
            $col = 'img_' . ($i + 1);
            $fields[$col] = $imageUrls[$i];
        }

        if (empty($fields)) {
            return;
        }

        $setParts = [];
        $params = [];
        foreach ($fields as $col => $url) {
            $setParts[] = "{$col} = ?";
            $params[] = $url;
        }
        $params[] = $productId;

        $sql = "UPDATE {$this->productsTable} SET " . implode(', ', $setParts) . " WHERE id = ?";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
    }

    /**
     * Обновить изображение товара (поле img_1)
     * @deprecated Используйте updateProductImages()
     */
    public function updateProductImage(int $productId, string $imageUrl): void
    {
        $this->updateProductImages($productId, [$imageUrl]);
    }

    /**
     * Получить товар по external_id (для обновления фото)
     */
    public function getProductByExternalIdFull(string $externalId): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, external_id, img_1 FROM {$this->productsTable} WHERE external_id = ? LIMIT 1"
        );
        $stmt->execute([$externalId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Получить товары, у которых нет изображений (img_1 IS NULL или пусто).
     * 
     * @param int $limit Максимальное количество товаров для обработки за раз
     * @return array Массив товаров: [['id' => ..., 'external_id' => ...], ...]
     */
    public function getProductsWithoutImages(int $limit = 100): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, external_id 
             FROM {$this->productsTable} 
             WHERE (img_1 IS NULL OR img_1 = '') 
             LIMIT ?"
        );
        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Удалить товары, которых нет в переданном списке external_id
     */
    public function deleteProductsNotIn(array $keepExternalIds): void
    {
        if (empty($keepExternalIds)) {
            $this->pdo->exec("DELETE FROM {$this->productsTable}");
            return;
        }
        $placeholders = implode(',', array_fill(0, count($keepExternalIds), '?'));
        $stmt = $this->pdo->prepare(
            "DELETE FROM {$this->productsTable} WHERE external_id NOT IN ($placeholders)"
        );
        $stmt->execute($keepExternalIds);
    }

    /**
     * Удалить категории, которых нет в переданном списке external_id
     */
    public function deleteCategoriesNotIn(array $keepExternalIds): void
    {
        if (empty($keepExternalIds)) {
            $this->pdo->exec("DELETE FROM {$this->categoriesTable}");
            return;
        }
        $placeholders = implode(',', array_fill(0, count($keepExternalIds), '?'));
        $stmt = $this->pdo->prepare(
            "DELETE FROM {$this->categoriesTable} WHERE external_id NOT IN ($placeholders)"
        );
        $stmt->execute($keepExternalIds);
    }

    /**
     * Очистить таблицы (для полной перезагрузки)
     */
    public function truncateAll(): void
    {
        $this->pdo->exec("TRUNCATE TABLE {$this->productsTable}");
        $this->pdo->exec("TRUNCATE TABLE {$this->categoriesTable}");
    }
}