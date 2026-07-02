<?php
// Получаем текущий URL для подсветки активного пункта
$current_page = $_SERVER['REQUEST_URI'] ?? '/';

function is_active($path, $current) {
    $path = rtrim($path, '/');
    $current = rtrim($current, '/');

    if ($path === '') $path = '/';

    // Главная страница
    if ($path === '/') {
        return ($current === '/' || strpos($current, '/index.php') === 0) ? 'hp-nav--active' : '';
    }

    // Каталог — подсвечиваем также на /catalog (лендинг), /catalog/order, /instock, /digital
    if ($path === '/catalog') {
        if (strpos($current, '/catalog') === 0 || strpos($current, '/instock') === 0 || strpos($current, '/digital') === 0) {
            return 'hp-nav--active';
        }
        return '';
    }

    return strpos($current, $path) === 0 ? 'hp-nav--active' : '';
}

function get_cart_count() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $count = 0;
    if (isset($_SESSION['cart'])) {
        foreach ($_SESSION['cart'] as $item) {
            $count += ($item['qty'] ?? 0);
        }
    }
    return $count;
}

function get_favorites_count() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return count($_SESSION['favorites'] ?? []);
}

$cartCount = get_cart_count();
$favCount = get_favorites_count();
?>

<link rel="stylesheet" href="/css/theme.css">

<style>
/* === БАЗОВЫЕ ПЕРЕМЕННЫЕ И СБРОС — ДЕТСКАЯ ТЕМАТИКА === */
.hp-nav-wrapper {
    font-family: 'Nunito', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    --hp-brand: #FF6B35;
    --hp-text: #2D3436;
    --hp-text2: #636E72;
    --hp-surface: #FFF0E6;
    --hp-r: 18px;
    --hp-rs: 12px;
    box-sizing: border-box;
}

a.hp-nav-link, a.hp-nav-dd-item, a.hp-nav-drawer-link, .hp-nav-mob-item {
    text-decoration: none;
    color: inherit;
}

/* Скрываем мобильные элементы на десктопе */
.hp-nav-top-bar,
.hp-nav-drawer,
.hp-nav-overlay-area,
.hp-nav-bottom-bar,
.hp-nav-mobile-search-btn,
.hp-nav-mobile-search-bar {
    display: none !important;
}

body .page-content, body .main, body .wrapper, body .container {
    padding-top: var(--hp-header-height, 56px) !important;
    padding-bottom: 0 !important;
    box-sizing: border-box;
    transition: padding-top 0.3s ease;
}

@media (max-width: 960px) {
    body .page-content, body .main, body .wrapper, body .container {
        padding-bottom: 76px !important;
    }
}

/* === DESKTOP ВЕРСИЯ === */
.hp-nav-desktop {
    display: flex !important;
    align-items: center;
    justify-content: space-between;
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
    height: 60px;
    background: rgba(255,255,255,0.97);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border-bottom: 3px solid var(--hp-surface);
    position: relative;
    z-index: 1000;
}

.hp-nav-logo img {
    height: 42px;
    width: auto;
    display: block;
}

.hp-nav-links {
    display: flex;
    gap: 4px;
}

.hp-nav-link {
    padding: 10px 14px;
    border-radius: var(--hp-rs);
    color: var(--hp-text2);
    font-weight: 700;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.85rem;   
}

.hp-nav-link:hover, .hp-nav-link.hp-nav--active {
    background: var(--hp-surface) !important;
    color: #FF6B35 !important;
}

.hp-nav-link.hp-nav--active img,
.hp-nav-link:hover img {
    filter: brightness(0) invert(0.5) sepia(1) saturate(1000%) hue-rotate(0deg) brightness(1) contrast(95%) !important;
}

/* === ПОИСК В ШАПКЕ (иконка + выезжающая строка) === */
.hp-nav-search-wrap {
    position: relative;
    display: flex;
    align-items: center;
}

.hp-nav-search-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: none;
    border: none;
    color: var(--hp-text2);
    cursor: pointer;
    transition: all 0.2s ease;
}

.hp-nav-search-btn:hover {
    background: var(--hp-surface);
    color: #FF6B35;
}

.hp-nav-search-btn svg {
    width: 22px;
    height: 22px;
}

/* Выезжающая строка поиска */
.hp-nav-search-bar {
    position: absolute;
    top: 50%;
    right: calc(100% + 8px);
    transform: translateY(-50%) scaleX(0);
    transform-origin: right center;
    display: flex;
    align-items: center;
    background: #fff;
    border: 2px solid var(--hp-surface);
    border-radius: var(--hp-rs);
    padding: 0 14px;
    height: 46px;
    width: 300px;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    box-shadow: 0 4px 25px rgba(0,0,0,0.12);
    gap: 10px;
}

.hp-nav-search-bar.is-open {
    opacity: 1;
    visibility: visible;
    transform: translateY(-50%) scaleX(1);
}

.hp-nav-search-bar svg {
    width: 20px;
    height: 20px;
    color: var(--hp-text2);
    flex-shrink: 0;
}

.hp-nav-search-bar input {
    border: none;
    background: none;
    outline: none;
    font-size: 1rem;
    color: var(--hp-text);
    padding: 0;
    width: 100%;
    min-width: 0;
    font-weight: 600;
}

.hp-nav-search-bar input::placeholder {
    color: var(--hp-text2);
}

.hp-nav-search-bar .search-bar-close {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    border: none;
    background: none;
    color: var(--hp-text2);
    cursor: pointer;
    flex-shrink: 0;
    transition: all 0.2s;
    padding: 0;
}

.hp-nav-search-bar .search-bar-close:hover {
    background: var(--hp-surface);
    color: var(--hp-text);
}

.hp-nav-search-bar .search-bar-close svg {
    width: 18px;
    height: 18px;
}

/* Затемнение фона при открытом поиске */
.hp-nav-search-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.3);
    z-index: 998;
    opacity: 0;
    visibility: hidden;
    transition: all 0.3s ease;
}

.hp-nav-search-overlay.is-visible {
    opacity: 1;
    visibility: visible;
}

.hp-nav-more-wrap { position: relative; }
.hp-nav-more-btn {
    background: none;
    border: none;
    color: var(--hp-text2);
    cursor: pointer;
    padding: 10px 12px;
    border-radius: var(--hp-rs);
    font-weight: 700;
    font-size: inherit;
    line-height: 1;
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 0.85rem;    
    transition: color 0.2s ease, background 0.2s ease;
}
.hp-nav-more-btn:hover,
.hp-nav-more-wrap.is-open .hp-nav-more-btn {
    color: var(--hp-text);
    background: var(--hp-surface);
}
.hp-nav-more-btn svg {
    margin-left: auto;
}
.hp-nav-dropdown {
    position: absolute;
    top: 100%;
    right: 0;
    margin-top: 12px;
    min-width: 280px;
    background: #fff;
    border-radius: var(--hp-r);
    box-shadow: 0 15px 40px rgba(0,0,0,0.15);
    padding: 8px;
    opacity: 0;
    visibility: hidden;
    transform: translateY(10px);
    transition: all 0.25s cubic-bezier(0.2, 0.8, 0.2, 1);
    z-index: 999;
    border: 2px solid var(--hp-surface);
}
.hp-nav-more-wrap.is-open .hp-nav-dropdown {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}

.hp-nav-dd-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    color: var(--hp-text);
    border-radius: var(--hp-rs);
    transition: background 0.2s;
    text-decoration: none;
    font-weight: 600;
}
.hp-nav-dd-item:hover {
    background: var(--hp-surface);
}

.hp-nav-dd-divider {
    height: 1px;
    background: var(--hp-surface);
    margin: 8px 0;
    flex-shrink: 0;
}

/* Правая панель десктопа */
.hp-nav-right-panel {
    display: flex;
    align-items: center;
    gap: 8px;
}
.hp-nav-icon-btn {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 4px;
    color: var(--hp-text2);
    text-align: center;
    font-size: 0.7rem;
    cursor: pointer;
    transition: color 0.2s;
    text-decoration: none;
    position: relative;
    padding: 6px 10px;
    border-radius: var(--hp-rs);
    font-weight: 700;
}
.hp-nav-icon-btn:hover,
.hp-nav-icon-btn.hp-nav--active {
    color: var(--hp-text) !important;
    background: var(--hp-surface);
}
.hp-nav-icon-btn svg {
    width: 22px;
    height: 22px;
}

/* Счётчики */
.cart-count-badge,
.fav-count-badge {
    position: absolute;
    top: -2px;
    right: -2px;
    background: #FF006E;
    color: #fff;
    font-size: 11px;
    font-weight: 800;
    min-width: 18px;
    height: 18px;
    border-radius: 9px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0 5px;
    box-sizing: border-box;
    line-height: 1;
    box-shadow: 0 2px 6px rgba(255, 0, 110, 0.3);
}
.cart-count-badge.hidden,
.fav-count-badge.hidden {
    display: none;
}

/* === ПОДСКАЗКИ ПОИСКА (header) === */
.hp-search-suggestions {
    position: absolute;
    top: 100%;
    right: 0;
    margin-top: 8px;
    width: 340px;
    max-height: 420px;
    overflow-y: auto;
    background: #fff;
    border-radius: var(--hp-r);
    box-shadow: 0 15px 40px rgba(0,0,0,0.15);
    border: 2px solid var(--hp-surface);
    z-index: 999;
    display: none;
    padding: 8px;
}

.hp-search-suggestions .hp-suggest-group {
    padding: 6px 12px 4px;
    font-size: 0.75rem;
    font-weight: 800;
    color: var(--hp-text2);
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.hp-search-suggestions .hp-suggest-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 12px;
    border-radius: var(--hp-rs);
    cursor: pointer;
    transition: background 0.15s;
    text-decoration: none;
    color: var(--hp-text);
}

.hp-search-suggestions .hp-suggest-item:hover {
    background: var(--hp-surface);
}

.hp-search-suggestions .hp-suggest-item .hp-suggest-img {
    width: 36px;
    height: 36px;
    object-fit: cover;
    border-radius: 6px;
    flex-shrink: 0;
    background: var(--hp-surface);
}

.hp-search-suggestions .hp-suggest-item .hp-suggest-icon {
    font-size: 1.2rem;
    flex-shrink: 0;
    width: 36px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.hp-search-suggestions .hp-suggest-item .hp-suggest-text {
    flex: 1;
    font-weight: 600;
    font-size: 0.9rem;
    line-height: 1.2;
}

.hp-search-suggestions .hp-suggest-item .hp-suggest-price {
    font-weight: 800;
    color: var(--hp-brand);
    font-size: 0.85rem;
    white-space: nowrap;
}

.hp-search-suggestions .hp-suggest-item .hp-suggest-source {
    font-size: 0.7rem;
    color: var(--hp-text2);
    white-space: nowrap;
}

/* Мобильные подсказки */
.hp-nav-mobile-search-bar .hp-search-suggestions {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    width: auto;
    margin-top: 4px;
    border-radius: 0 0 var(--hp-r) var(--hp-r);
    max-height: 360px;
}

/* === MOBILE ВЕРСИЯ === */
@media (max-width: 960px) {
    .hp-nav-top-bar,
    .hp-nav-drawer,
    .hp-nav-overlay-area,
    .hp-nav-bottom-bar,
    .hp-nav-mobile-search-btn,
    .hp-nav-mobile-search-bar {
        display: block !important;
    }
    .hp-nav-desktop, .hp-nav-right-panel {
        display: none !important;
    }

    .hp-nav-top-bar {
        position: sticky !important;
        top: 0 !important;
        z-index: 1100 !important;
        height: 60px !important;
        padding: 0 14px !important;
        box-sizing: border-box !important;
        background: rgba(255, 255, 255, 0.95) !important;
        backdrop-filter: blur(10px) !important;
        -webkit-backdrop-filter: blur(10px) !important;
        border-bottom: 3px solid var(--hp-surface) !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 8px !important;
    }

    .hp-nav-hamburger-wrapper {
        cursor: pointer;
        padding: 8px;
        color: var(--hp-text) !important;
        display: inline-flex;
        flex-direction: column !important;
        touch-action: manipulation;
        flex-shrink: 0;
    }
    .hp-nav-bar {
        width: 22px !important;
        height: 3px !important;
        background-color: currentColor !important;
        margin: 3px 0 !important;
        transition: transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1), opacity 0.35s !important;
        border-radius: 3px !important;
        display: block !important;
        flex-shrink: 0 !important;
    }
    .hp-nav-hamburger-wrapper.change .hp-nav-bar:nth-child(1) {
        transform: rotate(-45deg) translate(-4px, 4px) !important;
    }
    .hp-nav-hamburger-wrapper.change .hp-nav-bar:nth-child(2) {
        opacity: 0 !important;
    }
    .hp-nav-hamburger-wrapper.change .hp-nav-bar:nth-child(3) {
        transform: rotate(45deg) translate(-4px, -4px) !important;
    }

    .hp-nav-logo-center {
        position: absolute !important;
        left: 50% !important;
        transform: translateX(-50%) !important;
        z-index: 2 !important;
        pointer-events: none !important;
    }
    .hp-nav-logo-center a {
        pointer-events: auto !important;
    }
    .hp-nav-logo-center img {
        height: 44px !important;
        width: auto !important;
        max-width: 160px !important;
        object-fit: contain !important;
        display: block !important;
    }

    /* Кнопка поиска в мобильной шапке */
    .hp-nav-mobile-search-btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 42px !important;
        height: 42px !important;
        border-radius: 50% !important;
        border: none !important;
        background: none !important;
        color: var(--hp-text2) !important;
        cursor: pointer !important;
        flex-shrink: 0 !important;
        transition: all 0.2s ease !important;
        padding: 0 !important;
    }

    .hp-nav-mobile-search-btn:hover {
        background: var(--hp-surface) !important;
        color: #FF6B35 !important;
    }

    .hp-nav-mobile-search-btn svg {
        width: 24px !important;
        height: 24px !important;
    }

    /* Мобильная строка поиска (выезжает сверху) */
    .hp-nav-mobile-search-bar {
        position: fixed !important;
        top: 0 !important;
        left: 0 !important;
        right: 0 !important;
        z-index: 1200 !important;
        background: rgba(255,255,255,0.98) !important;
        backdrop-filter: blur(12px) !important;
        padding: 12px 16px !important;
        display: flex !important;
        align-items: center !important;
        gap: 10px !important;
        border-bottom: 3px solid var(--hp-surface) !important;
        transform: translateY(-100%) !important;
        opacity: 0 !important;
        visibility: hidden !important;
        transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1) !important;
        box-shadow: 0 4px 25px rgba(0,0,0,0.12) !important;
    }

    .hp-nav-mobile-search-bar.is-open {
        transform: translateY(0) !important;
        opacity: 1 !important;
        visibility: visible !important;
    }

    .hp-nav-mobile-search-bar .search-input-wrap {
        flex: 1 !important;
        display: flex !important;
        align-items: center !important;
        background: var(--hp-surface) !important;
        border-radius: var(--hp-rs) !important;
        padding: 0 14px !important;
        height: 46px !important;
        gap: 10px !important;
        border: 2px solid transparent !important;
        transition: border-color 0.2s !important;
    }

    .hp-nav-mobile-search-bar .search-input-wrap:focus-within {
        border-color: #FF6B35 !important;
        background: #fff !important;
    }

    .hp-nav-mobile-search-bar .search-input-wrap svg {
        width: 20px !important;
        height: 20px !important;
        color: var(--hp-text2) !important;
        flex-shrink: 0 !important;
    }

    .hp-nav-mobile-search-bar .search-input-wrap input {
        border: none !important;
        background: none !important;
        outline: none !important;
        font-size: 16px !important;
        color: var(--hp-text) !important;
        width: 100% !important;
        padding: 0 !important;
        font-weight: 600 !important;
    }

    .hp-nav-mobile-search-bar .search-input-wrap input::placeholder {
        color: var(--hp-text2) !important;
    }

    .hp-nav-mobile-search-close {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 42px !important;
        height: 42px !important;
        border-radius: 50% !important;
        border: none !important;
        background: none !important;
        color: var(--hp-text2) !important;
        cursor: pointer !important;
        flex-shrink: 0 !important;
        transition: all 0.2s !important;
        padding: 0 !important;
    }

    .hp-nav-mobile-search-close:hover {
        background: var(--hp-surface) !important;
        color: var(--hp-text) !important;
    }

    .hp-nav-mobile-search-close svg {
        width: 22px !important;
        height: 22px !important;
    }

    .hp-nav-overlay-area {
        position: fixed !important;
        top: 60px !important;
        left: 0 !important;
        right: 0 !important;
        bottom: 76px !important;
        background: rgba(0, 0, 0, 0.52) !important;
        z-index: 1050 !important;
        opacity: 0 !important;
        pointer-events: none !important;
        transition: opacity 0.3s ease !important;
    }
    .hp-nav-overlay-area.is-visible {
        opacity: 1 !important;
        pointer-events: all !important;
    }

    .hp-nav-drawer {
        position: fixed !important;
        top: 60px !important;
        left: -100% !important;
        width: 100% !important;
        height: calc(100% - 60px - 76px) !important;
        background: #fff !important;
        display: flex !important;
        flex-direction: column !important;
        overflow-y: auto !important;
        -webkit-overflow-scrolling: touch !important;
        transform: translateX(0) !important;
        transition: transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1) !important;
        z-index: 1060 !important;
        will-change: transform !important;
        box-sizing: border-box !important;
    }
    .hp-nav-drawer.is-open {
        left: 0 !important;
    }

    .hp-nav-drawer-header {
        padding: 16px 20px !important;
        border-bottom: 2px solid var(--hp-surface) !important;
        display: flex !important;
        justify-content: space-between !important;
        align-items: center !important;
        background: #fff !important;
        position: sticky !important;
        top: 0 !important;
        z-index: 10 !important;
        flex-shrink: 0 !important;
    }
    .hp-nav-drawer-title {
        font-weight: 800 !important;
        color: var(--hp-text) !important;
        font-size: 1.2rem !important;
    }
    .hp-nav-drawer-close {
        background: none !important;
        border: none !important;
        color: var(--hp-text2) !important;
        cursor: pointer !important;
        padding: 8px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 40px !important;
        height: 40px !important;
        border-radius: 50% !important;
    }
    .hp-nav-drawer-close:hover {
        background: var(--hp-surface) !important;
    }

    .hp-nav-drawer-links {
        padding: 8px 16px !important;
        display: flex !important;
        flex-direction: column !important;
        gap: 2px !important;
        width: 100% !important;
    }
    .hp-nav-drawer-link {
        padding: 12px 14px !important;
        color: var(--hp-text) !important;
        border-radius: var(--hp-rs) !important;
        transition: background 0.2s ease, color 0.2s ease !important;
        display: flex !important;
        align-items: center !important;
        gap: 12px !important;
        text-align: left !important;
        text-decoration: none !important;
        width: 100% !important;
        box-sizing: border-box !important;
        font-size: 1rem !important;
        font-weight: 600 !important;
    }
    .hp-nav-drawer-link:hover,
    .hp-nav-drawer-link.hp-nav--active {
        background: var(--hp-surface) !important;
        color: #FF6B35 !important;
    }
    
    .hp-nav-drawer-link img {
        width: 22px !important;
        height: 22px !important;
        flex-shrink: 0 !important;
    }
    
    .hp-nav-drawer-link.hp-nav--active img,
    .hp-nav-drawer-link:hover img {
        filter: brightness(0) invert(0.5) sepia(1) saturate(1000%) hue-rotate(0deg) brightness(1) contrast(95%) !important;
    }

    .hp-nav-divider-mobile {
        height: 2px !important;
        background: var(--hp-surface) !important;
        margin: 8px 0 !important;
        flex-shrink: 0 !important;
    }

    .hp-nav-bottom-bar {
        position: fixed !important;
        bottom: 0 !important;
        left: 0 !important;
        width: 100% !important;
        height: 76px !important;
        background: rgba(255, 255, 255, 0.95) !important;
        backdrop-filter: blur(12px) !important;
        -webkit-backdrop-filter: blur(12px) !important;
        border-top: 3px solid var(--hp-surface) !important;
        display: flex !important;
        justify-content: space-around !important;
        align-items: center !important;
        z-index: 1100 !important;
        padding: 0 8px !important;
        box-sizing: border-box !important;
    }

    .hp-nav-mob-item {
        display: flex !important;
        flex-direction: column !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 4px !important;
        color: var(--hp-text2) !important;
        text-align: center !important;
        font-size: 0.7rem !important;
        font-weight: 700 !important;
        transition: color 0.2s ease !important;
        width: 20% !important;
        cursor: pointer !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        text-decoration: none !important;
        padding: 6px 2px !important;
        position: relative !important;
    }

    .hp-nav-mob-item img {
        display: block !important;
        width: 24px !important;
        height: 24px !important;
        object-fit: contain !important;
        margin: 0 auto 2px auto !important;
        filter: grayscale(100%) brightness(0) contrast(0);
        transition: filter 0.2s ease !important;
    }

    .hp-nav-mob-item.hp-nav--active,
    .hp-nav-mob-item:hover {
        color: #FF6B35 !important;
    }

    .hp-nav-mob-item.hp-nav--active img,
    .hp-nav-mob-item:hover img {
        filter: brightness(0) invert(0.5) sepia(1) saturate(1000%) hue-rotate(0deg) brightness(1) contrast(95%) !important;
    }
    
    .hp-nav-mob-item .cart-count-badge,
    .hp-nav-mob-item .fav-count-badge {
        top: 0px;
        right: 4px;
    }
}
</style>

<div class="hp-nav-wrapper">
    <!-- Затемнение при открытом поиске -->
    <div class="hp-nav-search-overlay" id="hpSearchOverlay"></div>

    <!-- DESKTOP МЕНЮ -->
    <div class="hp-nav-desktop">
        <div class="hp-nav-logo">
            <a href="/"><img src="/img/logo.png" alt="Город Детства"></a>
        </div>

        <nav class="hp-nav-links">
            <a href="/" class="hp-nav-link <?php echo is_active('/', $current_page); ?>">
                <img src="/icon/home.svg" alt="" style="width:18px; height:18px;">
                Главная
            </a>
            <a href="/catalog" class="hp-nav-link <?php echo is_active('/catalog', $current_page); ?>">
                <img src="/icon/catalog.svg" alt="" style="width:18px; height:18px;">
                Каталог
            </a>
            <a href="/about" class="hp-nav-link <?php echo is_active('/about', $current_page); ?>">
                <img src="/icon/store.svg" alt="" style="width:18px; height:18px;">
                О магазине
            </a>
            <a href="/contacts" class="hp-nav-link <?php echo is_active('/contacts', $current_page); ?>">
                <img src="/icon/contacts.svg" alt="" style="width:18px; height:18px;">
                Контакты
            </a>

            <div class="hp-nav-more-wrap" id="hp-more-wrap">
                <button class="hp-nav-more-btn" id="hp-more-btn">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="4" cy="12" r="1"></circle>
                        <circle cx="12" cy="12" r="1"></circle>
                        <circle cx="20" cy="12" r="1"></circle>
                    </svg>
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-left:auto;">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </button>
                <div class="hp-nav-dropdown">
                    <a href="/game-zone" class="hp-nav-dd-item <?php echo is_active('/game-zone', $current_page); ?>">
                        <img src="/icon/game.svg" alt="" style="width:18px; height:18px;">
                        Игровая зона
                    </a>
                    <a href="/delivery" class="hp-nav-dd-item <?php echo is_active('/delivery', $current_page); ?>">
                        <img src="/icon/deliver.svg" alt="" style="width:18px; height:18px;">
                        Доставка
                    </a>
                    <a href="/pay" class="hp-nav-dd-item <?php echo is_active('/pay', $current_page); ?>">
                        <img src="/icon/pay.svg" alt="" style="width:18px; height:18px;">
                        Оплата
                    </a>
                    <a href="/stock" class="hp-nav-dd-item <?php echo is_active('/stock', $current_page); ?>">
                        <img src="/icon/akcii.svg" alt="" style="width:18px; height:18px;">
                        Акции
                    </a>
                    <div class="hp-nav-dd-divider"></div>
                    <a href="/policy" class="hp-nav-dd-item <?php echo is_active('/policy', $current_page); ?>">
                        Политика конфиденциальности
                    </a>
                    <a href="/offer" class="hp-nav-dd-item <?php echo is_active('/offer', $current_page); ?>">
                        Публичная оферта
                    </a>
                </div>
            </div>
        </nav>

        <!-- Правая панель -->
        <div class="hp-nav-right-panel">
            <!-- Переключатель темы -->
            <button type="button" class="site-theme-toggle" aria-label="Переключить тему">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                </svg>
            </button>

            <!-- Поиск: иконка + выезжающая строка -->
            <div class="hp-nav-search-wrap">
                <div class="hp-nav-search-bar" id="hpDesktopSearchBar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="text" id="headerSearchInput" placeholder="Поиск товаров..." autocomplete="off">
                    <button type="button" class="search-bar-close" id="hpSearchBarClose" aria-label="Закрыть поиск">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                    </button>
                    <!-- Подсказки для десктопного поиска -->
                    <div class="hp-search-suggestions" id="hpDesktopSuggestions"></div>
                </div>
                <button type="button" class="hp-nav-search-btn" id="hpSearchBtn" aria-label="Открыть поиск">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </button>
            </div>

            <a href="/favorites" class="hp-nav-icon-btn" data-favorites-toggle>
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                </svg>
                Избранное
                <?php if ($favCount > 0): ?>
                    <span class="fav-count-badge"><?php echo $favCount; ?></span>
                <?php else: ?>
                    <span class="fav-count-badge hidden"></span>
                <?php endif; ?>
            </a>

            <a href="/cart" class="hp-nav-icon-btn" data-cart-toggle>
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="9" cy="21" r="1"></circle>
                    <circle cx="20" cy="21" r="1"></circle>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                </svg>
                Корзина
                <?php if ($cartCount > 0): ?>
                    <span class="cart-count-badge"><?php echo $cartCount; ?></span>
                <?php else: ?>
                    <span class="cart-count-badge hidden"></span>
                <?php endif; ?>
            </a>
        </div>
    </div>

    <!-- MOBILE: Верхняя панель -->
    <div class="hp-nav-top-bar">
        <div class="hp-nav-hamburger-wrapper" id="hp-burger">
            <span class="hp-nav-bar"></span>
            <span class="hp-nav-bar"></span>
            <span class="hp-nav-bar"></span>
        </div>
        <div class="hp-nav-logo-center">
            <a href="/"><img src="/img/logo.png" alt="Город Детства"></a>
        </div>
        <button type="button" class="hp-nav-mobile-search-btn" id="hpMobileSearchBtn" aria-label="Поиск">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
        </button>
    </div>

    <!-- MOBILE: Строка поиска -->
    <div class="hp-nav-mobile-search-bar" id="hpMobileSearchBar">
        <div class="search-input-wrap">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <input type="text" id="mobileSearchInput" placeholder="Поиск товаров..." autocomplete="off">
        </div>
        <button type="button" class="hp-nav-mobile-search-close" id="hpMobileSearchClose" aria-label="Закрыть поиск">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>
        <!-- Подсказки для мобильного поиска -->
        <div class="hp-search-suggestions" id="hpMobileSuggestions"></div>
    </div>

    <div class="hp-nav-overlay-area" id="hp-overlay"></div>

    <!-- MOBILE: Drawer -->
    <div class="hp-nav-drawer" id="hp-drawer">
        <div class="hp-nav-drawer-header">
            <div class="hp-nav-drawer-title">Меню</div>
            <button class="hp-nav-drawer-close" id="hp-drawer-close">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <div class="hp-nav-drawer-links">
            <a href="/" class="hp-nav-drawer-link <?php echo is_active('/', $current_page); ?>">
                <img src="/icon/home.svg" alt=""> Главная
            </a>
            <a href="/catalog" class="hp-nav-drawer-link <?php echo is_active('/catalog', $current_page); ?>">
                <img src="/icon/catalog.svg" alt=""> Каталог
            </a>
            <a href="/about" class="hp-nav-drawer-link <?php echo is_active('/about', $current_page); ?>">
                <img src="/icon/store.svg" alt=""> О магазине
            </a>
            <a href="/contacts" class="hp-nav-drawer-link <?php echo is_active('/contacts', $current_page); ?>">
                <img src="/icon/contacts.svg" alt=""> Контакты
            </a>
            <a href="/game-zone" class="hp-nav-drawer-link <?php echo is_active('/game-zone', $current_page); ?>">
                <img src="/icon/game.svg" alt=""> Игровая зона
            </a>
            <a href="/delivery" class="hp-nav-drawer-link <?php echo is_active('/delivery', $current_page); ?>">
                <img src="/icon/deliver.svg" alt=""> Доставка
            </a>
            <a href="/pay" class="hp-nav-drawer-link <?php echo is_active('/pay', $current_page); ?>">
                <img src="/icon/pay.svg" alt=""> Оплата
            </a>
            <a href="/stock" class="hp-nav-drawer-link <?php echo is_active('/stock', $current_page); ?>">
                <img src="/icon/akcii.svg" alt=""> Акции
            </a>
            <div class="hp-nav-divider-mobile"></div>
            <a href="/policy" class="hp-nav-drawer-link <?php echo is_active('/policy', $current_page); ?>">
                Политика конфиденциальности
            </a>
            <a href="/offer" class="hp-nav-drawer-link <?php echo is_active('/offer', $current_page); ?>">
                Публичная оферта
            </a>
        </div>
    </div>

    <!-- MOBILE: Нижняя панель -->
    <div class="hp-nav-bottom-bar">
        <a href="/" class="hp-nav-mob-item <?php echo is_active('/', $current_page); ?>">
            <img src="/icon/home.svg" alt="" width="24" height="24"> Главная
        </a>
        <a href="/about" class="hp-nav-mob-item <?php echo is_active('/about', $current_page); ?>">
            <img src="/icon/store.svg" alt="" width="24" height="24"> О магазине
        </a>
        <a href="/catalog" class="hp-nav-mob-item <?php echo is_active('/catalog', $current_page); ?>">
            <img src="/icon/catalog.svg" alt="" width="24" height="24"> Каталог
        </a>
        <a href="/favorites" class="hp-nav-mob-item" data-favorites-toggle>
            <img src="/icon/favorite.svg" alt="" width="24" height="24"> Избранное
            <?php if ($favCount > 0): ?>
                <span class="fav-count-badge"><?php echo $favCount; ?></span>
            <?php else: ?>
                <span class="fav-count-badge hidden"></span>
            <?php endif; ?>
        </a>
        <a href="/cart" class="hp-nav-mob-item" data-cart-toggle>
            <img src="/icon/ba.svg" alt="" width="24" height="24"> Корзина
            <?php if ($cartCount > 0): ?>
                <span class="cart-count-badge"><?php echo $cartCount; ?></span>
            <?php else: ?>
                <span class="cart-count-badge hidden"></span>
            <?php endif; ?>
        </a>
    </div>
</div>

<!-- CSS попапов — ДО HTML, чтобы не было мерцания -->
<link rel="stylesheet" href="/css/cart_popup.css">
<link rel="stylesheet" href="/css/favorites_popup.css">

<!-- Попапы -->
<?php include __DIR__ . '/inc/cart_popup.php'; ?>
<?php include __DIR__ . '/inc/favorites_popup.php'; ?>

<script src="/js/cart-popup.js" defer></script>
<script src="/js/favorites-popup.js" defer></script>
<script src="/js/theme.js" defer></script>

<script>
(function() {
    const burger = document.getElementById('hp-burger');
    const drawer = document.getElementById('hp-drawer');
    const overlay = document.getElementById('hp-overlay');
    const drawerClose = document.getElementById('hp-drawer-close');

    function openDrawer() {
        if (drawer && overlay) {
            drawer.classList.add('is-open');
            overlay.classList.add('is-visible');
            if (burger) burger.classList.add('change');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeDrawer() {
        if (drawer && overlay) {
            drawer.classList.remove('is-open');
            overlay.classList.remove('is-visible');
            if (burger) burger.classList.remove('change');
            document.body.style.overflow = '';
        }
    }

    if (burger) {
        burger.addEventListener('click', () => {
            if (drawer.classList.contains('is-open')) {
                closeDrawer();
            } else {
                openDrawer();
            }
        });
    }

    if (drawerClose) {
        drawerClose.addEventListener('click', closeDrawer);
    }

    if (overlay) {
        overlay.addEventListener('click', closeDrawer);
    }

    const drawerLinks = document.querySelectorAll('.hp-nav-drawer-link');
    drawerLinks.forEach(link => {
        link.addEventListener('click', closeDrawer);
    });

    const moreWrap = document.getElementById('hp-more-wrap');
    const moreBtn = document.getElementById('hp-more-btn');

    function toggleDropdown() {
        if (!moreWrap) return;
        const isOpen = moreWrap.classList.toggle('is-open');
        if (isOpen) {
            setTimeout(() => {
                const handleOutside = (e) => {
                    if (!moreWrap.contains(e.target)) {
                        moreWrap.classList.remove('is-open');
                        document.removeEventListener('click', handleOutside);
                    }
                };
                document.addEventListener('click', handleOutside, { once: true });
            }, 0);
        }
    }

    if (moreBtn) {
        moreBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            toggleDropdown();
        });
    }

    function updateCartCount(count) {
        const badges = document.querySelectorAll('.cart-count-badge');
        badges.forEach(badge => {
            if (count > 0) {
                badge.textContent = count;
                badge.classList.remove('hidden');
            } else {
                badge.classList.add('hidden');
            }
        });
    }

    function updateFavCount(count) {
        const badges = document.querySelectorAll('.fav-count-badge');
        badges.forEach(badge => {
            if (count > 0) {
                badge.textContent = count;
                badge.classList.remove('hidden');
            } else {
                badge.classList.add('hidden');
            }
        });
    }

    updateCartCount(<?php echo $cartCount; ?>);
    updateFavCount(<?php echo $favCount; ?>);
    window.updateCartCount = updateCartCount;
    window.updateFavCount = updateFavCount;

    function setHeaderSticky() {
        const wrapper = document.querySelector('.hp-nav-wrapper');
        const desktop = document.querySelector('.hp-nav-desktop');
        const topBar = document.querySelector('.hp-nav-top-bar');

        if (!wrapper) return;

        const getHeaderHeight = () => {
            if (window.innerWidth <= 960 && topBar) {
                return topBar.offsetHeight;
            }
            if (desktop) {
                return desktop.offsetHeight;
            }
            return 60;
        };

        const height = getHeaderHeight();
        wrapper.style.setProperty('--hp-header-height', height + 'px');
    }

    setHeaderSticky();
    window.addEventListener('resize', setHeaderSticky);

    // =============================================
    // ПОИСК: ДЕСКТОП (иконка + выезжающая строка)
    // =============================================
    const searchBtn = document.getElementById('hpSearchBtn');
    const searchBar = document.getElementById('hpDesktopSearchBar');
    const searchOverlay = document.getElementById('hpSearchOverlay');
    const searchBarClose = document.getElementById('hpSearchBarClose');
    const headerSearchInput = document.getElementById('headerSearchInput');

    function openDesktopSearch() {
        if (!searchBar || !searchOverlay) return;
        searchBar.classList.add('is-open');
        searchOverlay.classList.add('is-visible');
        setTimeout(() => {
            if (headerSearchInput) headerSearchInput.focus();
        }, 300);
    }

    function closeDesktopSearch() {
        if (!searchBar || !searchOverlay) return;
        searchBar.classList.remove('is-open');
        searchOverlay.classList.remove('is-visible');
        hideDesktopSuggestions();
        if (headerSearchInput) headerSearchInput.blur();
    }

    if (searchBtn) {
        searchBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            if (searchBar.classList.contains('is-open')) {
                closeDesktopSearch();
            } else {
                openDesktopSearch();
            }
        });
    }

    if (searchBarClose) {
        searchBarClose.addEventListener('click', closeDesktopSearch);
    }

    if (searchOverlay) {
        searchOverlay.addEventListener('click', closeDesktopSearch);
    }

    // =============================================
    // ПОИСК: МОБИЛЬНЫЙ
    // =============================================
    const mobileSearchBtn = document.getElementById('hpMobileSearchBtn');
    const mobileSearchBar = document.getElementById('hpMobileSearchBar');
    const mobileSearchClose = document.getElementById('hpMobileSearchClose');
    const mobileSearchInput = document.getElementById('mobileSearchInput');

    function openMobileSearch() {
        if (!mobileSearchBar) return;
        mobileSearchBar.classList.add('is-open');
        setTimeout(() => {
            if (mobileSearchInput) mobileSearchInput.focus();
        }, 350);
    }

    function closeMobileSearch() {
        if (!mobileSearchBar) return;
        mobileSearchBar.classList.remove('is-open');
        hideMobileSuggestions();
        if (mobileSearchInput) mobileSearchInput.blur();
    }

    if (mobileSearchBtn) {
        mobileSearchBtn.addEventListener('click', openMobileSearch);
    }

    if (mobileSearchClose) {
        mobileSearchClose.addEventListener('click', closeMobileSearch);
    }

    // =============================================
    // ОБЩИЙ ФУНКЦИОНАЛ ПОИСКА (Enter)
    // =============================================
    function doSearch(input) {
        if (!input) return;
        const query = input.value.trim();
        if (query) {
            window.location.href = '/catalog/order?search=' + encodeURIComponent(query);
        }
    }

    if (headerSearchInput) {
        headerSearchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                hideDesktopSuggestions();
                doSearch(headerSearchInput);
            }
        });
    }

    if (mobileSearchInput) {
        mobileSearchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                hideMobileSuggestions();
                closeMobileSearch();
                doSearch(mobileSearchInput);
            }
        });
    }

    // Закрытие поиска по Escape
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeDesktopSearch();
            closeMobileSearch();
        }
    });

    // =============================================
    // ПОДСКАЗКИ ПОИСКА (автодополнение)
    // =============================================
    const desktopSuggestions = document.getElementById('hpDesktopSuggestions');
    const mobileSuggestions = document.getElementById('hpMobileSuggestions');
    let hpSuggestTimer = null;

    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function renderHpSuggestions(suggestions, container) {
        if (!container) return;
        let html = '';
        let currentType = '';

        suggestions.forEach(s => {
            const typeLabel = s.type === 'category' ? '📁 Категории' : '🛍️ Товары';
            if (s.type !== currentType) {
                currentType = s.type;
                html += '<div class="hp-suggest-group">' + typeLabel + '</div>';
            }

            if (s.type === 'category') {
                html += '<div class="hp-suggest-item hp-suggest-cat" data-source="' + escapeHtml(s.source) + '" data-cat-id="' + s.id + '">' +
                    '<span class="hp-suggest-icon">📁</span>' +
                    '<span class="hp-suggest-text">' + escapeHtml(s.name) + '</span>' +
                    '<span class="hp-suggest-source">' + escapeHtml(s.sourceLabel) + '</span>' +
                    '</div>';
            } else {
                const img = s.image
                    ? '<img src="' + escapeHtml(s.image) + '" alt="" class="hp-suggest-img">'
                    : '<span class="hp-suggest-icon">📦</span>';
                html += '<div class="hp-suggest-item hp-suggest-prod" data-source="' + escapeHtml(s.source) + '" data-prod-id="' + s.id + '">' +
                    img +
                    '<span class="hp-suggest-text">' + escapeHtml(s.label) + '</span>' +
                    '<span class="hp-suggest-price">' + (s.price_formatted || '') + '</span>' +
                    '</div>';
            }
        });

        container.innerHTML = html;
        container.style.display = 'block';
    }

    function hideDesktopSuggestions() {
        if (desktopSuggestions) desktopSuggestions.style.display = 'none';
    }

    function hideMobileSuggestions() {
        if (mobileSuggestions) mobileSuggestions.style.display = 'none';
    }

    function fetchHpSuggestions(query, container) {
        if (query.length < 2) {
            container.style.display = 'none';
            return;
        }

        fetch('/kiosk/api.php?action=search_suggestions&q=' + encodeURIComponent(query))
            .then(r => r.json())
            .then(data => {
                if (data.success && data.suggestions && data.suggestions.length > 0) {
                    renderHpSuggestions(data.suggestions, container);
                } else {
                    container.style.display = 'none';
                }
            })
            .catch(() => { container.style.display = 'none'; });
    }

    // Десктопные подсказки
    if (headerSearchInput && desktopSuggestions) {
        headerSearchInput.addEventListener('input', function() {
            const val = this.value.trim();
            if (hpSuggestTimer) clearTimeout(hpSuggestTimer);
            if (val.length >= 2) {
                hpSuggestTimer = setTimeout(function() {
                    fetchHpSuggestions(val, desktopSuggestions);
                }, 200);
            } else {
                desktopSuggestions.style.display = 'none';
            }
        });

        headerSearchInput.addEventListener('blur', function() {
            setTimeout(hideDesktopSuggestions, 200);
        });

        headerSearchInput.addEventListener('focus', function() {
            if (this.value.trim().length >= 2) {
                fetchHpSuggestions(this.value.trim(), desktopSuggestions);
            }
        });
    }

    // Мобильные подсказки
    if (mobileSearchInput && mobileSuggestions) {
        mobileSearchInput.addEventListener('input', function() {
            const val = this.value.trim();
            if (hpSuggestTimer) clearTimeout(hpSuggestTimer);
            if (val.length >= 2) {
                hpSuggestTimer = setTimeout(function() {
                    fetchHpSuggestions(val, mobileSuggestions);
                }, 200);
            } else {
                mobileSuggestions.style.display = 'none';
            }
        });

        mobileSearchInput.addEventListener('blur', function() {
            setTimeout(hideMobileSuggestions, 200);
        });

        mobileSearchInput.addEventListener('focus', function() {
            if (this.value.trim().length >= 2) {
                fetchHpSuggestions(this.value.trim(), mobileSuggestions);
            }
        });
    }

    // Клик по подсказкам (делегирование)
    document.addEventListener('click', function(e) {
        const catItem = e.target.closest('.hp-suggest-cat');
        const prodItem = e.target.closest('.hp-suggest-prod');

        if (catItem) {
            const source = catItem.dataset.source;
            const catId = parseInt(catItem.dataset.catId);
            const catName = catItem.querySelector('.hp-suggest-text').textContent;
            const names = {
                'products': '📦 Товары для предзаказа',
                'products_instock': '✅ Товары в наличии',
                'products_digital': '💻 Цифровые товары',
            };
            hideDesktopSuggestions();
            hideMobileSuggestions();
            closeDesktopSearch();
            closeMobileSearch();
            window.location.href = '/catalog/order?cat=' + catId + '&source=' + source;
            return;
        }

        if (prodItem) {
            const prodId = parseInt(prodItem.dataset.prodId);
            hideDesktopSuggestions();
            hideMobileSuggestions();
            closeDesktopSearch();
            closeMobileSearch();
            // Открываем попап товара — используем существующий механизм
            const link = document.querySelector('.card-image-link[data-product-id="' + prodId + '"]');
            if (link) {
                link.click();
            } else {
                // Если не на странице каталога — переходим на страницу каталога с поиском
                window.location.href = '/catalog/order?search=id:' + prodId;
            }
        }
    });
})();
</script>