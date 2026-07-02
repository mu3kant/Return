<?php
// catalog-landing.php — промежуточная страница каталога
session_start();
?><!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Каталог — Город Детства</title>
    <link rel="stylesheet" href="/css/style.css">
    <style>
        .catalog-choice-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 24px;
            max-width: 1000px;
            margin: 40px auto;
            padding: 0 16px;
        }
        .catalog-choice-card {
            background: #fff;
            border-radius: 20px;
            padding: 36px 24px;
            text-align: center;
            text-decoration: none;
            color: inherit;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            transition: all 0.3s ease;
            border: 3px solid transparent;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
        }
        .catalog-choice-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 12px 40px rgba(0,0,0,0.1);
        }
        .catalog-choice-card .card-icon {
            font-size: 3.5rem;
            line-height: 1;
        }
        .catalog-choice-card h3 {
            font-size: 1.4rem;
            font-weight: 900;
            margin: 0;
        }
        .catalog-choice-card p {
            font-size: 0.95rem;
            color: #666;
            margin: 0;
            line-height: 1.5;
        }
        .catalog-choice-card .card-badge {
            display: inline-block;
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 700;
            margin-top: 8px;
        }
        .order-card { border-color: #FF6B35; }
        .order-card:hover { background: #FFF5F0; }
        .instock-card { border-color: #00B4D8; }
        .instock-card:hover { background: #F0FAFF; }
        .digital-card { border-color: #7B2FF7; }
        .digital-card:hover { background: #F8F4FF; }
        .page-title {
            text-align: center;
            margin: 40px 0 0;
            font-size: 2rem;
            font-weight: 900;
            color: #2D3436;
        }
        .page-subtitle {
            text-align: center;
            color: #888;
            margin: 8px 0 0;
            font-size: 1.1rem;
        }
    </style>
</head>
<body class="<?php include __DIR__ . '/inc/theme_class.php'; ?>">
    <?php include 'header.php'; ?>
    <main class="page-content">
        <h1 class="page-title">🛍️ Наш каталог</h1>
        <p class="page-subtitle">Выберите категорию товаров</p>
        
        <div class="catalog-choice-grid">
            <a href="/catalog/order" class="catalog-choice-card order-card">
                <span class="card-icon">📦</span>
                <h3>Под заказ</h3>
                <p>Широкий ассортимент игрушек и наборов для творчества под заказ. Большой выбор!</p>
                <span class="card-badge" style="background:#FF6B35;color:#fff;">Перейти →</span>
            </a>
            
            <a href="/instock" class="catalog-choice-card instock-card">
                <span class="card-icon">✅</span>
                <h3>В наличии</h3>
                <p>Товары, которые уже есть на складе — быстрая отправка в течение 1-2 дней</p>
                <span class="card-badge" style="background:#00B4D8;color:#fff;">Перейти →</span>
            </a>
            
            <a href="/digital" class="catalog-choice-card digital-card">
                <span class="card-icon">💻</span>
                <h3>Цифровые товары</h3>
                <p>Мгновенная доставка — скачивайте сразу после оплаты!</p>
                <span class="card-badge" style="background:#7B2FF7;color:#fff;">Перейти →</span>
            </a>
        </div>
    </main>
    <?php include 'footer.php'; ?>
</body>
</html>