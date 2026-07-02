<?php
// Загружаем настройки для попапа, если ещё не загружены
if (!isset($siteSettings) || empty($siteSettings)) {
    $siteSettings = [];
    $stmtSet = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
    while ($row = $stmtSet->fetch(PDO::FETCH_ASSOC)) {
        $siteSettings[$row['setting_key']] = json_decode($row['setting_value'], true) ?? [];
    }
}
$popupChars = $siteSettings['popup_chars'] ?? [];
$discountSettings = $siteSettings['discount_settings'] ?? [
    'show_discount_badge' => true,
    'discount_label' => 'Скидка',
    'sale_label' => 'Акция',
    'new_label' => 'Новинка',
];
?>
<div id="productPage" class="product-page" style="display: none;">
    <!-- Кнопка закрытия -->
    <button type="button" class="product-page-close" aria-label="Закрыть">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
        </svg>
    </button>

    <div class="product-page-layout">
        <!-- Левая колонка: Галерея -->
        <div class="product-gallery-section">
            <!-- Бейджи на галерее -->
            <div class="gallery-badges" id="popupBadges"></div>
            <div class="gallery-main">
                <img id="popupMainImg" class="gallery-main-img" src="" alt="" loading="eager">
            </div>
            <div class="gallery-thumbs-wrapper">
                <div class="gallery-thumbs-scroll">
                    <div id="thumbsContainer" class="gallery-thumbs-row"></div>
                </div>
            </div>
        </div>

        <!-- Правая колонка: Информация -->
        <div class="product-info-section">
            <!-- Артикул -->
            <div class="product-meta-row">
                <span id="popupSku" class="meta-item"></span>
                <span id="popupArtFull" class="meta-item"></span>
            </div>

            <!-- Название -->
            <h2 id="popupProductTitle" class="product-title"></h2>

            <!-- Цена со скидкой -->
            <div class="product-price-block" id="popupPriceBlock">
                <span id="popupOldPrice" class="product-price-old" style="display:none;"></span>
                <span id="popupPrice" class="product-price"></span>
            </div>

            <!-- Характеристики из настроек -->
            <div class="product-chars" id="popupCharsContainer">
                <!-- Динамически заполняется через JS -->
            </div>

            <!-- Кнопки: избранное + корзина -->
            <div class="product-actions">
                <button type="button" id="popupAddToFav" class="btn-fav-large">
                    <svg viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
                    <span>В избранное</span>
                </button>
                <div class="cart-btn-group" id="popupCartGroup" data-source="">
                    <button type="button" id="popupAddToCart" class="btn-cart-large">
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
        </div>
    </div>

    <!-- Описание товара на всю ширину -->
    <div id="popupDescription" class="product-description-section"></div>
</div>

<script>
// Конфигурация характеристик для попапа (из настроек админки)
window.POPUP_CHARS_CONFIG = <?= json_encode($popupChars) ?>;
window.DISCOUNT_SETTINGS = <?= json_encode($discountSettings) ?>;
</script>