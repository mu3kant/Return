<?php
/**
 * import_moysklad/CmlParser.php
 * 
 * Парсер CommerceML (версии 2.0x) от МойСклад.
 * 
 * Разбирает XML с русскими тегами:
 *   - Классификатор (свойства товаров + категории)
 *   - Каталог (товары)
 *   - ПакетПредложений (цены + остатки)
 *   - Картинка (изображения)
 * 
 * МойСклад выгружает всё в одном XML-файле:
 *   - Классификатор (категории + свойства)
 *   - Каталог товаров (с ценами, значениями свойств, картинками)
 * 
 * Важно: данные о бренде, стране, габаритах и т.д. находятся
 * в ЗначенияСвойств (properties), а не в ЗначенияРеквизитов (requisites).
 * 
 * Категории (группы) МойСклад помещает в Классификатор, а не в Каталог.
 * Цены могут быть как внутри товара, так и в ПакетПредложений.
 * 
 * ВАЖНО: МойСклад присылает два файла:
 *   1. import.xml (cml_good) — каталог: категории, товары, свойст��а, картинки
 *   2. offers.xml (cml_stock) — предложения: цены, остатки
 * ID товаров в обоих файлах ОДИНАКОВЫЕ (могут быть как base64, так и числовые).
 * Поиск в БД ведётся по оригинальному ID как есть, без декодирования.
 * 
 * ВАЖНО: Если в файле остатков (offers.xml) количество товара равно 0,
 * такой товар УДАЛЯЕТСЯ из БД. Это позволяет синхронизировать наличие
 * с МойСклад — товары с нулевым остатком не должны отображаться на сайте.
 */

class CmlParser
{
    private InstockDatabase $db;
    private array $log = [];

    // Внешние коды товаров, которые были в текущем импорте
    private array $processedProductIds = [];
    private array $processedCategoryIds = [];

    // Маппинг ID свойства → название свойства (из Классификатора)
    private array $propertyNames = [];

    public function __construct(InstockDatabase $db)
    {
        $this->db = $db;
    }

    /**
     * Удаляет пространства имён из XML, чтобы xpath работал с русскими тегами
     */
    private function stripNamespaces(string $xmlString): string
    {
        // Удаляем xmlns=\"...\" и xmlns:префикс=\"...\"
        return preg_replace('/\\s+xmlns[^=]*=\\s*[\"\\'][^\"\\']*[\"\\']/i', '', $xmlString);
    }

    /**
     * Полный разбор XML (каталог + предложения вместе).
     * Используется, когда не важен порядок обработки.
     * 
     * @param string $xmlString Содержимое XML-файла
     * @return array ['success' => bool, 'log' => [...], 'has_catalog' => bool, 'has_offers' => bool]
     */
    public function parse(string $xmlString): array
    {
        $this->log = [];
        $hasCatalog = false;
        $hasOffers = false;

        $xmlString = $this->stripNamespaces($xmlString);

        libxml_use_internal_errors(true);

        $xml = simplexml_load_string($xmlString);
        if ($xml === false) {
            $errors = libxml_get_errors();
            libxml_clear_errors();
            $errorMsg = 'Ошибка парсинга XML: ';
            foreach ($errors as $e) {
                $errorMsg .= trim($e->message) . '; ';
            }
            $this->log[] = $errorMsg;
            return [
                'success' => false,
                'log' => $this->log,
                'has_catalog' => false,
                'has_offers' => false,
            ];
        }

        // Парсим классификатор (свойства + категории)
        $this->parseClassifierFromXml($xml);

        // Парсим каталог
        $catalog = $this->findCatalog($xml);
        if ($catalog) {
            $hasCatalog = true;
            $this->parseCatalog($catalog);
        }

        // Парсим предложения
        $offersPackage = $this->findOffersPackage($xml);
        if ($offersPackage) {
            $hasOffers = true;
            $this->parseOffersPackage($offersPackage);
        }

        return [
            'success' => true,
            'log' => $this->log,
            'has_catalog' => $hasCatalog,
            'has_offers' => $hasOffers,
        ];
    }

    /**
     * Разобрать XML только для каталога (категории + товары).
     * Предложения (цены/остатки) игнорируются.
     * 
     * @param string $xmlString Содержимое XML-файла
     * @return array ['success' => bool, 'log' => [...], 'has_catalog' => bool]
     */
    public function parseCatalogOnly(string $xmlString): array
    {
        $this->log = [];
        $hasCatalog = false;

        $xmlString = $this->stripNamespaces($xmlString);

        libxml_use_internal_errors(true);

        $xml = simplexml_load_string($xmlString);
        if ($xml === false) {
            $errors = libxml_get_errors();
            libxml_clear_errors();
            $errorMsg = 'Ошибка парсинга XML: ';
            foreach ($errors as $e) {
                $errorMsg .= trim($e->message) . '; ';
            }
            $this->log[] = $errorMsg;
            return [
                'success' => false,
                'log' => $this->log,
                'has_catalog' => false,
            ];
        }

        // Парсим классификатор (свойства + категории)
        $this->parseClassifierFromXml($xml);

        // Парсим каталог
        $catalog = $this->findCatalog($xml);
        if ($catalog) {
            $hasCatalog = true;
            $this->parseCatalog($catalog);
        }

        return [
            'success' => true,
            'log' => $this->log,
            'has_catalog' => $hasCatalog,
        ];
    }

    /**
     * Разобрать XML только для предложений (цены + остатки).
     * Каталог (категории/товары) игнорируется.
     * 
     * @param string $xmlString Содержимое XML-файла
     * @return array ['success' => bool, 'log' => [...], 'has_offers' => bool]
     */
    public function parseOffersOnly(string $xmlString): array
    {
        $this->log = [];
        $hasOffers = false;

        $xmlString = $this->stripNamespaces($xmlString);

        libxml_use_internal_errors(true);

        $xml = simplexml_load_string($xmlString);
        if ($xml === false) {
            $errors = libxml_get_errors();
            libxml_clear_errors();
            $errorMsg = 'Ошибка парсинга XML: ';
            foreach ($errors as $e) {
                $errorMsg .= trim($e->message) . '; ';
            }
            $this->log[] = $errorMsg;
            return [
                'success' => false,
                'log' => $this->log,
                'has_offers' => false,
            ];
        }

        // Парсим предложения
        $offersPackage = $this->findOffersPackage($xml);
        if ($offersPackage) {
            $hasOffers = true;
            $this->parseOffersPackage($offersPackage);
        }

        return [
            'success' => true,
            'log' => $this->log,
            'has_offers' => $hasOffers,
        ];
    }

    /**
     * Получить список обработанных external_id товаров
     */
    public function getProcessedProductIds(): array
    {
        return $this->processedProductIds;
    }

    /**
     * Получить список обработанных external_id категорий
     */
    public function getProcessedCategoryIds(): array
    {
        return $this->processedCategoryIds;
    }

    // ============================================================
    // ПОИСК СЕКЦИЙ В XML
    // ============================================================

    /**
     * Найти секцию Каталог в XML
     */
    private function findCatalog(SimpleXMLElement $xml): ?SimpleXMLElement
    {
        $catalogNodes = $xml->xpath('//Каталог');
        if (!empty($catalogNodes)) {
            return $catalogNodes[0];
        }
        $ci = $xml->xpath('//КоммерческаяИнформация');
        if (!empty($ci)) {
            $catalogNodes = $ci[0]->xpath('Каталог');
            if (!empty($catalogNodes)) {
                return $catalogNodes[0];
            }
        }
        return null;
    }

    /**
     * Найти секцию ПакетПредложений в XML
     */
    private function findOffersPackage(SimpleXMLElement $xml): ?SimpleXMLElement
    {
        $offersNodes = $xml->xpath('//ПакетПредложений');
        if (!empty($offersNodes)) {
            return $offersNodes[0];
        }
        $ci = $xml->xpath('//КоммерческаяИнформация');
        if (!empty($ci)) {
            $offersNodes = $ci[0]->xpath('ПакетПредложений');
            if (!empty($offersNodes)) {
                return $offersNodes[0];
            }
        }
        return null;
    }

    // ============================================================
    // ПАРСИНГ КЛАССИФИКАТОРА (свойства + категории)
    // ============================================================

    /**
     * Извлечь Классификатор из XML и распарсить свойства и категории
     */
    private function parseClassifierFromXml(SimpleXMLElement $xml): void
    {
        $ci = $xml->xpath('//КоммерческаяИнформация');
        if (empty($ci)) {
            return;
        }
        $classifierNodes = $ci[0]->xpath('Классификатор');
        if (empty($classifierNodes)) {
            return;
        }
        $classifier = $classifierNodes[0];

        // Парсим свойства
        $this->parseClassifier($classifier);

        // Парсим группы (категории) из Классификатора
        // МойСклад помещает категории именно сюда, а не в Каталог
        $groups = $classifier->xpath('Группы/Группа');
        if (!empty($groups)) {
            $this->parseGroups($groups, null);
        }
    }

    /**
     * Парсит Классификатор — извлекает названия свойств по их ID
     */
    private function parseClassifier(SimpleXMLElement $classifier): void
    {
        $properties = $classifier->xpath('Свойства/Свойство');
        if (empty($properties)) {
            $this->log[] = 'Классификатор: нет свойств';
            return;
        }

        foreach ($properties as $prop) {
            $propId = (string)$prop->Ид;
            $propName = (string)$prop->Наименование;
            if (!empty($propId) && !empty($propName)) {
                $this->propertyNames[$propId] = $propName;
            }
        }

        $this->log[] = 'Классификатор: загружено ' . count($this->propertyNames) . ' свойств';
    }

    // ============================================================
    // ПАРСИНГ КАТАЛОГА
    // ============================================================

    private function parseCatalog(SimpleXMLElement $catalog): void
    {
        // 1. Парсим группы (категории) — на случай, если они в Каталоге
        $groups = $catalog->xpath('Группы/Группа');
        if (!empty($groups)) {
            $this->parseGroups($groups, null);
        }

        // 2. Парсим товары
        $products = $catalog->xpath('Товары/Товар');
        if (!empty($products)) {
            $this->parseProducts($products);
        }
    }

    /**
     * Рекурсивный парсинг групп (категорий)
     * 
     * Стандарт CommerceML 2.04:
     *   <Группы>
     *     <Группа>
     *       <Ид>uuid</Ид>
     *       <Наименование>Название</Наименование>
     *       <Группы>
     *         <Группа>...</Группа>   (дочерние группы)
     *       </Группы>
     *     </Группа>
     *   </Группы>
     * 
     * parent_id назначается исходя из вложенности:
     *   - Верхняя группа: parent_id = null
     *   - Вложенная группа: parent_id = ID родительской категории в БД
     */
    private function parseGroups(array $groups, ?int $parentDbId): void
    {
        foreach ($groups as $group) {
            $externalId = (string)$group->Ид;
            $name = (string)$group->Наименование;

            if (empty($externalId) || empty($name)) {
                continue;
            }

            $catData = [
                'external_id' => $externalId,
                'name'        => $name,
                'parent_id'   => $parentDbId,
            ];
            $catDbId = $this->db->upsertCategory($catData);
            $this->processedCategoryIds[] = $externalId;
            $this->log[] = "Категория: {$name} (ID: {$catDbId})";

            // Рекурсивно обрабатываем подгруппы
            // Стандарт CommerceML: <Группы><Группа>...</Группа></Группы>
            $childGroups = $group->xpath('Группы/Группа');
            if (!empty($childGroups)) {
                $this->parseGroups($childGroups, $catDbId);
            }
        }
    }

    /**
     * Парсинг товаров из секции Каталог
     * 
     * Стандарт CommerceML 2.04:
     *   <Товары>
     *     <Товар>
     *       <Ид>uuid</Ид>
     *       <Наименование>Название</Наименование>
     *       <Артикул>артикул</Артикул>
     *       <Описание>Описание товара</Описание>
     *       <Цена><ЦенаЗаЕдиницу>100</ЦенаЗаЕдиницу></Цена>
     *       или
     *       <Цены><Цена><ЦенаЗаЕдиницу>100</ЦенаЗаЕдиницу></Цена></Цены>
     *       <Группы><Ид>uuid_группы</Ид></Группы>
     *       <ЗначенияСвойств>...</ЗначенияСвойств>
     *       <ЗначенияРеквизитов>...</ЗначенияРеквизитов>
     *       <Картинка>...</Картинка>
     *     </Товар>
     *   </Товары>
     * 
     * ВАЖНО: Артикул из XML (<Артикул>) сохраняется и в article, и в art_full.
     * Цены в каталоге МойСклад обычно отсутствуют — они приходят в offers.xml.
     */
    private function parseProducts(array $products): void
    {
        // Получаем маппинг external_id категорий -> наши ID
        $categoriesMap = $this->db->getAllCategoriesMap();

        foreach ($products as $product) {
            $externalId = (string)$product->Ид;
            if (empty($externalId)) {
                continue;
            }

            $name = (string)$product->Наименование;
            $article = (string)$product->Артикул;
            $description = (string)$product->Описание;

            // Определяем категорию
            $categoryId = null;
            $groupNodes = $product->xpath('Группы/Ид');
            if (!empty($groupNodes)) {
                $groupExtId = (string)$groupNodes[0];
                if (isset($categoriesMap[$groupExtId])) {
                    $categoryId = (int)$categoriesMap[$groupExtId]['id'];
                }
            }

            // Парсим цену из товара — несколько вариантов
            $price = 0;
            // Вариант 1: <Цена><ЦенаЗаЕдиницу>
            $productPrices = $product->xpath('Цена/ЦенаЗаЕдиницу');
            if (!empty($productPrices)) {
                $price = (float)str_replace(',', '.', (string)$productPrices[0]);
            }
            // Вариант 2: <Цены><Цена><ЦенаЗаЕдиницу>
            if ($price == 0) {
                $productPrices = $product->xpath('Цены/Цена/ЦенаЗаЕдиницу');
                if (!empty($productPrices)) {
                    $price = (float)str_replace(',', '.', (string)$productPrices[0]);
                }
            }
            // Вариант 3: <Цена><Представление> — парсим число из строки вида \"540 руб.\"
            if ($price == 0) {
                $productPrices = $product->xpath('Цена/Представление');
                if (!empty($productPrices)) {
                    $priceStr = (string)$productPrices[0];
                    if (preg_match('/(\\d+[\\.]?\\d*)/', $priceStr, $m)) {
                        $price = (float)str_replace(',', '.', $m[1]);
                    }
                }
            }
            // Вариант 4: <Цены><Цена><Представление>
            if ($price == 0) {
                $productPrices = $product->xpath('Цены/Цена/Представление');
                if (!empty($productPrices)) {
                    $priceStr = (string)$productPrices[0];
                    if (preg_match('/(\\d+[\\.]?\\d*)/', $priceStr, $m)) {
                        $price = (float)str_replace(',', '.', $m[1]);
                    }
                }
            }

            // Извлекаем значения свойств (ЗначенияСвойств)
            $properties = $this->parseProperties($product);

            // Извлекаем реквизиты (ЗначенияРеквизитов) — для описания
            $requisites = $this->parseRequisites($product);

            // Если описание не задано в <Описание>, берём из Полное наименование
            if (empty($description) && !empty($requisites['full_name'])) {
                $description = $requisites['full_name'];
            }

            // Артикул из XML сохраняем и в article, и в art_full
            // (art_full может быть перезаписан из свойства \"артикул полный\", если есть)
            $artFull = $article;
            if (!empty($properties['art_full'])) {
                $artFull = $properties['art_full'];
            }

            $data = [
                'external_id' => $externalId,
                'title'       => $name,
                'article'     => $article,
                'description' => $description,
                'category_id' => $categoryId,
                'price'       => $price,
                'zakup'       => $properties['purchase_price'] ?? 0,
                'dlina'       => $properties['dlina'] ?? null,
                'shirina'     => $properties['shirina'] ?? null,
                'vysota'      => $properties['vysota'] ?? null,
                'brand_name'  => $properties['brand_name'] ?? '',
                'country_name'=> $properties['country_name'] ?? '',
                'art_full'    => $artFull,
                'shtrih'      => $properties['shtrih'] ?? '',
                'moroz'       => $properties['moroz'] ?? 0,
                'material'    => $properties['material'] ?? '',
                'age'         => $properties['age'] ?? '',
                'quantity'    => 0,
            ];

            $productDbId = $this->db->upsertProduct($data);
            $this->processedProductIds[] = $externalId;
            $this->log[] = "Товар: {$name} (арт. {$article}, цена {$price} руб., ID: {$productDbId})";
        }
    }

    /**
     * Парсинг значений свойств товара (ЗначенияСвойств)
     * 
     * В МойСклад свойства определяются в Классификаторе:
     *   <Свойство><Ид>...</Ид><Наименование>Страна производитель</Наименование></Свойство>
     * 
     * А у товара указывается:
     *   <ЗначенияСвойства><Ид>...<Ид><Значение>Россия</Значение></ЗначенияСвойства>
     * 
     * Мы используем propertyNames для маппинга ID → название → поле БД
     */
    private function parseProperties(SimpleXMLElement $product): array
    {
        $result = [
            'dlina'          => null,
            'shirina'        => null,
            'vysota'         => null,
            'brand_name'     => '',
            'country_name'   => '',
            'art_full'       => '',
            'moroz'          => 0,
            'purchase_price' => 0,
            'shtrih'         => '',
            'material'       => '',
            'age'            => '',
            'weight'         => '',
            'dimensions'     => '',
        ];

        $propNodes = $product->xpath('ЗначенияСвойств/ЗначенияСвойства');
        if (empty($propNodes)) {
            return $result;
        }

        foreach ($propNodes as $prop) {
            $propId = (string)$prop->Ид;
            $propValue = trim((string)$prop->Значение);

            if (empty($propId) || empty($propValue)) {
                continue;
            }

            // Получаем название свойства из классификатора
            $propName = $this->propertyNames[$propId] ?? '';
            if (empty($propName)) {
                continue;
            }

            $propNameLower = mb_strtolower($propName);

            // Маппим название свойства на поля БД
            switch ($propNameLower) {
                case 'страна производитель':
                case 'страна':
                case 'страна производства':
                    $result['country_name'] = $propValue;
                    break;

                case 'бренд':
                case 'производитель':
                case 'торговая марка':
                    $result['brand_name'] = $propValue;
                    break;

                case 'длина':
                case 'длина, мм':
                    $result['dlina'] = $propValue;
                    break;

                case 'ширина':
                case 'ширина, мм':
                    $result['shirina'] = $propValue;
                    break;

                case 'высота':
                case 'высота, мм':
                    $result['vysota'] = $propValue;
                    break;

                case 'штрихкод':
                case 'штрих-код':
                case 'штрих код':
                    $result['shtrih'] = $propValue;
                    break;

                case 'purchase_price':
                case 'закупочная цена':
                case 'закупочная':
                case 'цена закупки':
                    $result['purchase_price'] = (float)str_replace(',', '.', $propValue);
                    break;

                case 'weight':
                case 'вес':
                case 'вес, кг':
                    $result['weight'] = $propValue;
                    break;

                case 'dimensions':
                case 'габариты':
                    $result['dimensions'] = $propValue;
                    break;

                case 'материал':
                    $result['material'] = $propValue;
                    break;

                case 'возраст':
                case 'возраст, лет':
                case 'рекомендуемый возраст':
                    $result['age'] = $propValue;
                    break;

                case 'морозостойкость':
                case 'мороз':
                    $result['moroz'] = (int)$propValue;
                    break;

                case 'артикул':
                case 'артикул полный':
                case 'полный артикул':
                    $result['art_full'] = $propValue;
                    break;
            }
        }

        return $result;
    }

    /**
     * Парсинг реквизитов товара (ЗначенияРеквизитов)
     * 
     * В МойСклад здесь обычно:
     *   - ВидНоменклатуры
     *   - ТипНоменклатуры
     *   - Полное наименование (описание товара)
     */
    private function parseRequisites(SimpleXMLElement $product): array
    {
        $result = [
            'full_name' => '',
        ];

        $reqNodes = $product->xpath('ЗначенияРеквизитов/ЗначениеРеквизита');
        if (empty($reqNodes)) {
            return $result;
        }

        foreach ($reqNodes as $req) {
            $reqName = mb_strtolower(trim((string)$req->Наименование));
            $reqValue = trim((string)$req->Значение);

            switch ($reqName) {
                case 'полное наименование':
                case 'полноенаименование':
                case 'описание':
                case 'описаниедляпечати':
                case 'описание для печати':
                    $result['full_name'] = $reqValue;
                    break;
            }
        }

        return $result;
    }

    // ============================================================
    // ПАРСИНГ ПАКЕТА ПРЕДЛОЖЕНИЙ (цены + остатки)
    // ============================================================

    /**
     * Парсинг предложений (цен и остатков) из секции ПакетПредложений.
     * 
     * ВАЖНО: ID товаров в предложениях совпадают с ID в каталоге.
     * Поиск в БД ведётся по оригинальному ID как есть.
     * 
     * ВАЖНО: Если количество товара равно 0, товар УДАЛЯЕТСЯ из БД.
     * Это позволяет синхронизировать наличие с МойСклад — товары
     * с нулевым остатком не должны отображаться на сайте.
     * 
     * Структура XML:
     *   <Предложение>
     *     <Ид>bQSvUknbhYLXP06wPyqJa3</Ид>
     *     <Цены>
     *       <Цена>
     *         <ИдТипаЦены>cbcf493b-55bc-11d9-848a-00112f43529a</ИдТипаЦены>
     *         <ЦенаЗаЕдиницу>540.0</ЦенаЗаЕдиницу>
     *       </Цена>
     *     </Цены>
     *     <Количество>1.0</Количество>
     *   </Предложение>
     */
    private function parseOffersPackage(SimpleXMLElement $offersPackage): void
    {
        $offers = $offersPackage->xpath('Предложения/Предложение');
        if (empty($offers)) {
            $this->log[] = 'Нет предложений (цен/остатков)';
            return;
        }

        foreach ($offers as $offer) {
            $externalId = (string)$offer->Ид;
            if (empty($externalId)) {
                continue;
            }

            // Получаем цену
            $price = 0;
            $prices = $offer->xpath('Цены/Цена');
            if (!empty($prices)) {
                $priceValue = (string)$prices[0]->ЦенаЗаЕдиницу;
                $price = (float)str_replace(',', '.', $priceValue);
            }

            // Получаем количество (остаток)
            $quantity = 0;
            $qtyStr = (string)$offer->Количество;
            if ($qtyStr !== '') {
                $quantity = (float)str_replace(',', '.', $qtyStr);
            }

            // Если количество равно 0 — удаляем товар из БД
            if ($quantity <= 0) {
                $deleted = $this->db->deleteProductByExternalId($externalId);
                if ($deleted) {
                    $this->log[] = "Предложение: {$externalId} — остаток 0, товар удалён";
                } else {
                    $this->log[] = "Предложение: {$externalId} — остаток 0, товар не найден в БД";
                }
            } else {
                // Обновляем только цену и количество (не затрагивая другие поля)
                $updated = $this->db->updateProductPriceAndQuantity($externalId, $price, $quantity);
                if ($updated) {
                    $this->log[] = "Предложение: {$externalId} — цена {$price} руб., остаток {$quantity}";
                } else {
                    $this->log[] = "Предложение: {$externalId} — товар не найден в каталоге, пропускаем";
                }
            }

            $this->processedProductIds[] = $externalId;
        }
    }

    // ============================================================
    // ПАРСИНГ КАРТИНОК
    // ============================================================

    /**
     * Разобрать XML и извлечь картинки для товаров.
     * МойСклад может прислать картинки как в отдельном файле,
     * так и в том же файле, что и каталог (внутри <Товар>).
     * Все картинки сохраняются в img_1 ... img_8.
     * 
     * ВАЖНО: ID товаров в XML используются как есть (без декодирования),
     * так как они совпадают с ID, под которыми товары сохранены в БД.
     * 
     * @param string $xmlString
     * @param ImageDownloader $downloader
     * @return array ['success' => bool, 'log' => [...]]
     */
    public function parseAndDownloadImages(string $xmlString, ImageDownloader $downloader): array
    {
        $this->log = [];

        // Удаляем пространства имён, чтобы xpath работал с русскими тегами
        $xmlString = $this->stripNamespaces($xmlString);

        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlString);
        if ($xml === false) {
            $errors = libxml_get_errors();
            libxml_clear_errors();
            $errorMsg = 'Ошибка парсинга XML с картинками: ';
            foreach ($errors as $e) {
                $errorMsg .= trim($e->message) . '; ';
            }
            $this->log[] = $errorMsg;
            return ['success' => false, 'log' => $this->log];
        }

        // Ищем товары с картинками
        $products = $xml->xpath('//Товар');
        if (empty($products)) {
            $this->log[] = 'Нет товаров с картинками';
            return ['success' => true, 'log' => $this->log];
        }

        $totalDownloaded = 0;
        foreach ($products as $product) {
            $externalId = (string)$product->Ид;
            if (empty($externalId)) {
                continue;
            }

            // Получаем все ссылки на картинки
            $imageRefs = [];
            $images = $product->xpath('Картинка');
            foreach ($images as $img) {
                $ref = trim((string)$img);
                if (!empty($ref)) {
                    $imageRefs[] = $ref;
                }
            }

            if (empty($imageRefs)) {
                continue;
            }

            // Находим товар в БД по оригинальному ID (как в XML)
            $productData = $this->db->getProductByExternalIdFull($externalId);
            if (!$productData) {
                $this->log[] = "Картинка: товар {$externalId} не найден, пропускаем";
                continue;
            }

            // Скачиваем все картинки (максимум 8)
            $downloadedUrls = [];
            $maxImages = min(count($imageRefs), 8);
            for ($i = 0; $i < $maxImages; $i++) {
                $result = $downloader->download($imageRefs[$i], $externalId, $i);
                if ($result['success']) {
                    $downloadedUrls[] = $result['url'];
                    $this->log[] = "Картинка {$externalId}[{$i}]: -> {$result['url']}";
                    $totalDownloaded++;
                } else {
                    $this->log[] = "Ошибка картинки {$externalId}[{$i}]: {$result['error']}";
                }
            }

            // Сохраняем все скачанные URL в БД (img_1 ... img_N)
            if (!empty($downloadedUrls)) {
                $this->db->updateProductImages((int)$productData['id'], $downloadedUrls);
            }
        }

        $this->log[] = "Загружено изображений: {$totalDownloaded}";
        return ['success' => true, 'log' => $this->log];
    }
}