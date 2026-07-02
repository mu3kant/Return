<?php
require_once __DIR__ . '/../config/config.php';

// Загружаем слайды
$slides = [];
$stmtSlides = $pdo->query("SELECT * FROM home_slider WHERE is_active = 1 ORDER BY sort_order ASC, id ASC");
$slides = $stmtSlides->fetchAll(PDO::FETCH_ASSOC);

// Загружаем новости и акции (активные, сортировка по дате)
$newsItems = [];
$stmtNews = $pdo->query("SELECT * FROM news_promotions WHERE is_active = 1 AND (date_to IS NULL OR date_to >= CURDATE()) ORDER BY sort_order ASC, created_at DESC LIMIT 6");
$newsItems = $stmtNews->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="page-content-inner">

<?php if (!empty($slides)): ?>
<!-- Карусель -->
<div class="home-carousel" id="homeCarousel">
    <div class="carousel-track">
        <?php foreach ($slides as $i => $slide): ?>
        <div class="carousel-slide <?= $i === 0 ? 'active' : '' ?>" data-index="<?= $i ?>">
            <?php if (!empty($slide['link_url'])): ?><a href="<?= htmlspecialchars($slide['link_url']) ?>"><?php endif; ?>
            <img src="<?= htmlspecialchars($slide['image_url']) ?>" alt="<?= htmlspecialchars($slide['title'] ?? '') ?>" loading="<?= $i === 0 ? 'eager' : 'lazy' ?>">
            <?php if (!empty($slide['title']) || !empty($slide['subtitle'])): ?>
            <div class="carousel-caption">
                <?php if (!empty($slide['title'])): ?><h3 class="carousel-title"><?= htmlspecialchars($slide['title']) ?></h3><?php endif; ?>
                <?php if (!empty($slide['subtitle'])): ?><p class="carousel-subtitle"><?= htmlspecialchars($slide['subtitle']) ?></p><?php endif; ?>
            </div>
            <?php endif; ?>
            <?php if (!empty($slide['link_url'])): ?></a><?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php if (count($slides) > 1): ?>
    <button type="button" class="carousel-btn carousel-prev" aria-label="Предыдущий слайд">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"></polyline></svg>
    </button>
    <button type="button" class="carousel-btn carousel-next" aria-label="Следующий слайд">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"></polyline></svg>
    </button>
    <div class="carousel-dots">
        <?php foreach ($slides as $i => $slide): ?>
        <button type="button" class="carousel-dot <?= $i === 0 ? 'active' : '' ?>" data-index="<?= $i ?>" aria-label="Слайд <?= $i + 1 ?>"></button>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php if (!empty($newsItems)): ?>
<!-- Новости и акции -->
<section class="home-news-section" style="margin-bottom: 40px;">
    <h2 class="kids-section-title">📢 Новости и акции</h2>
    <p class="kids-section-subtitle">Будьте в курсе событий</p>
    <div class="news-grid">
        <?php foreach ($newsItems as $item): ?>
        <article class="news-card <?= $item['type'] === 'promotion' ? 'news-card-promotion' : '' ?>">
            <?php if (!empty($item['image_url'])): ?>
            <div class="news-card-image">
                <img src="<?= htmlspecialchars($item['image_url']) ?>" alt="<?= htmlspecialchars($item['title']) ?>" loading="lazy">
            </div>
            <?php endif; ?>
            <div class="news-card-body">
                <div class="news-card-meta">
                    <span class="news-card-type <?= $item['type'] === 'promotion' ? 'type-promotion' : 'type-news' ?>">
                        <?= $item['type'] === 'promotion' ? '🎉 Акция' : '📰 Новость' ?>
                    </span>
                    <?php if (!empty($item['date_from'])): ?>
                    <span class="news-card-date"><?= date('d.m.Y', strtotime($item['date_from'])) ?></span>
                    <?php endif; ?>
                </div>
                <h3 class="news-card-title"><?= htmlspecialchars($item['title']) ?></h3>
                <?php if (!empty($item['short_text'])): ?>
                <p class="news-card-text"><?= nl2br(htmlspecialchars($item['short_text'])) ?></p>
                <?php endif; ?>
                <?php if (!empty($item['link_url'])): ?>
                <a href="<?= htmlspecialchars($item['link_url']) ?>" class="news-card-link" target="_blank" rel="noopener">Подробнее →</a>
                <?php endif; ?>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- Заголовок в градиентном блоке -->
<div class="gradient-block gradient-sunset-bg" style="text-align:center; margin-bottom: 32px;">
  <h1 style="color:#fff; font-size:clamp(1.8rem, 5vw, 2.5rem); margin:0 0 16px; text-shadow:0 2px 8px rgba(0,0,0,0.15);">
    «Город Детства»: игрушки и творчество с любовью из России
  </h1>
  <p style="color:rgba(255,255,255,0.92); font-size:clamp(1rem, 2.5vw, 1.2rem); max-width:800px; margin:0 auto 20px;">
    Детство должно быть наполнено радостью, открытиями и вдохновением. В «Городе Детства» мы собрали коллекцию игрушек и наборов для творчества, которые:
  </p>
  <div style="display:flex; justify-content:center; gap:12px; flex-wrap:wrap;">
    <span class="kids-badge" style="background:rgba(255,255,255,0.2); color:#fff;">🎯 развивают важные навыки через игру</span>
    <span class="kids-badge" style="background:rgba(255,255,255,0.2); color:#fff;">💡 пробуждают фантазию и любознательность</span>
    <span class="kids-badge" style="background:rgba(255,255,255,0.2); color:#fff;">❤️ дарят незабываемые моменты вместе с семьёй</span>
  </div>
</div>

<!-- Разделы товаров -->
<section style="margin-bottom: 40px;">
  <h2 class="kids-section-title">🧸 Наши категории</h2>
  <p class="kids-section-subtitle">Выберите то, что интересно вашему ребёнку</p>
  
  <div class="info-grid">
    <div class="info-card" style="border-color: var(--brand-orange);">
      <span class="info-icon">💎</span>
      <h3>Алмазные мозаики</h3>
      <p>Создавайте яркие картины со стразами</p>
    </div>
    <div class="info-card" style="border-color: var(--brand-blue);">
      <span class="info-icon">🧵</span>
      <h3>Наборы «Сшей игрушку»</h3>
      <p>Освойте основы шитья с готовыми выкройками</p>
    </div>
    <div class="info-card" style="border-color: var(--brand-green);">
      <span class="info-icon">🎨</span>
      <h3>Лепка</h3>
      <p>Глина, пластилин, полимерная глина — дайте волю фантазии!</p>
    </div>
    <div class="info-card" style="border-color: var(--brand-purple);">
      <span class="info-icon">🔥</span>
      <h3>Выжигание и выпиливание</h3>
      <p>Познакомьтесь с народными промыслами</p>
    </div>
    <div class="info-card" style="border-color: var(--brand-pink);">
      <span class="info-icon">🕯️</span>
      <h3>Свечи и мыло</h3>
      <p>Безопасное творчество с натуральными компонентами</p>
    </div>
  </div>
</section>

<!-- Как сделать заказ -->
<section style="margin-bottom: 40px;">
  <h2 class="kids-section-title">🛒 Как сделать заказ</h2>
  <p class="kids-section-subtitle">Просто и быстро — выбирайте удобный способ</p>
  
  <div class="info-grid">
    <div class="info-card" style="border-color: var(--brand-blue);">
      <span class="info-icon">🖥️</span>
      <h3>На сайте mini-city.ru</h3>
      <p>Удобная навигация, фильтры, подробные описания и быстрая корзина</p>
    </div>
    <div class="info-card" style="border-color: var(--brand-green);">
      <span class="info-icon">🏪</span>
      <h3>В розничном магазине</h3>
      <p>Приходите в гости, чтобы увидеть товары вживую</p>
      <p style="margin-top:8px; font-weight:800; color:var(--brand-red);">📍 г. Уфа, ул. Машиностроителей, 21/1</p>
    </div>
  </div>
  
  <!-- Карта -->
  <div style="border-radius: var(--radius-lg); overflow: hidden; box-shadow: var(--shadow-md); margin-top: 20px;">
    <div style="position: relative; overflow: hidden;">
      <a href="https://yandex.ru/maps/org/gorod_detstva_mini_city/221304724646/?utm_medium=mapframe&utm_source=maps" style="color:#eee;font-size:12px;position:absolute;top:0px;z-index:10;">Город Детства - Mini-city</a>
      <iframe allowfullscreen="true" frameborder="0" height="300" src="https://yandex.ru/map-widget/v1/org/gorod_detstva_mini_city/221304724646/?ll=56.116031%2C54.810066&z=14" style="border: none; width: 100%;"></iframe>
    </div>
  </div>
</section>

<!-- Соцсети и акции -->
<div class="gradient-block gradient-warm-bg" style="text-align:center; margin-bottom: 35px;">
  <h2 style="margin:0 0 12px; font-size:1.7rem; color:#fff;">🎉 Будьте в курсе новостей и акций!</h2>
  <p style="font-size:1.05rem; opacity:0.9; margin-bottom:20px;">Подписывайтесь на наше сообщество ВКонтакте</p>
  <div style="display:flex; flex-direction:column; align-items:center; gap:8px; margin-bottom:20px;">
    <span class="kids-badge" style="background:rgba(255,255,255,0.2); color:#fff;">📢 анонсы новинок и эксклюзивные скидки</span>
    <span class="kids-badge" style="background:rgba(255,255,255,0.2); color:#fff;">💡 идеи для творчества и игр с детьми</span>
    <span class="kids-badge" style="background:rgba(255,255,255,0.2); color:#fff;">🎁 розыгрыши призов и подарки</span>
  </div>
  <a href="https://vk.com/mini_city_ru" class="btn" style="background:#fff; color:var(--brand-orange); box-shadow:0 4px 20px rgba(0,0,0,0.15);">👉 Группа ВКонтакте</a>
</div>

<!-- Призыв к действию -->
<div class="content-card" style="text-align:center;">
  <h2 style="font-size:1.6rem; font-weight:900; margin:0 0 16px; background:var(--gradient-sunset); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text;">
    Начните волшебное путешествие в «Город Детства» уже сегодня!
  </h2>
  <p style="font-size:1.1rem; color:var(--text-secondary); margin:0 0 24px; font-weight:600;">
    Выберите игрушку, которая вдохновит вашего ребёнка на новые открытия!
  </p>
  <a href="/catalog" class="btn btn-orange" style="font-size:1.2rem; padding:16px 40px;">🛍️ Перейти в каталог</a>
</div>

</div>

<style>
/* =========================================
   КАРУСЕЛЬ
   ========================================= */
.home-carousel {
    position: relative;
    width: 100%;
    max-width: 1200px;
    margin: 0 auto 32px;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    background: #f8f8f8;
}

.carousel-track {
    position: relative;
    width: 100%;
    aspect-ratio: 16 / 7;
    overflow: hidden;
}

.carousel-slide {
    position: absolute;
    inset: 0;
    opacity: 0;
    transition: opacity 0.6s ease;
    z-index: 1;
}

.carousel-slide.active {
    opacity: 1;
    z-index: 2;
}

.carousel-slide img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.carousel-caption {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    padding: 30px 24px 20px;
    background: linear-gradient(transparent, rgba(0,0,0,0.55));
    color: #fff;
}

.carousel-title {
    margin: 0 0 4px;
    font-size: 1.4rem;
    font-weight: 800;
    text-shadow: 0 2px 8px rgba(0,0,0,0.3);
}

.carousel-subtitle {
    margin: 0;
    font-size: 0.95rem;
    opacity: 0.9;
    text-shadow: 0 1px 4px rgba(0,0,0,0.3);
    font-weight: 600;
}

.carousel-btn {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    z-index: 10;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: rgba(255,255,255,0.85);
    backdrop-filter: blur(4px);
    border: none;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #333;
    transition: all 0.2s;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.carousel-btn:hover {
    background: #fff;
    transform: translateY(-50%) scale(1.08);
}

.carousel-btn svg {
    width: 22px;
    height: 22px;
}

.carousel-prev { left: 14px; }
.carousel-next { right: 14px; }

.carousel-dots {
    position: absolute;
    bottom: 10px;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    gap: 8px;
    z-index: 10;
}

.carousel-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: rgba(255,255,255,0.5);
    border: none;
    cursor: pointer;
    transition: all 0.2s;
    padding: 0;
}

.carousel-dot.active {
    background: #fff;
    transform: scale(1.2);
}

/* =========================================
   НОВОСТИ И АКЦИИ
   ========================================= */
.news-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px;
}

.news-card {
    background: #fff;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(0,0,0,0.04), 0 4px 12px rgba(0,0,0,0.04);
    transition: all 0.3s ease;
    display: flex;
    flex-direction: column;
}

.news-card:hover {
    box-shadow: 0 4px 12px rgba(0,0,0,0.06), 0 12px 32px rgba(0,0,0,0.08);
    transform: translateY(-4px);
}

.news-card-promotion {
    border: 2px solid #FFD166;
}

.news-card-image {
    width: 100%;
    aspect-ratio: 16 / 9;
    overflow: hidden;
    background: #f8f8f8;
}

.news-card-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.4s ease;
}

.news-card:hover .news-card-image img {
    transform: scale(1.05);
}

.news-card-body {
    padding: 16px 18px 18px;
    display: flex;
    flex-direction: column;
    gap: 8px;
    flex: 1;
}

.news-card-meta {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.news-card-type {
    font-size: 0.72rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: 3px 10px;
    border-radius: 100px;
}

.type-news {
    background: #E3F2FD;
    color: #1565C0;
}

.type-promotion {
    background: #FFF3E0;
    color: #E65100;
}

.news-card-date {
    font-size: 0.75rem;
    color: var(--text-light);
    font-weight: 600;
}

.news-card-title {
    margin: 0;
    font-size: 1rem;
    font-weight: 800;
    color: var(--text-main);
    line-height: 1.3;
}

.news-card-text {
    margin: 0;
    font-size: 0.88rem;
    color: var(--text-secondary);
    line-height: 1.5;
    flex: 1;
}

.news-card-link {
    font-size: 0.85rem;
    font-weight: 700;
    color: var(--brand-orange);
    text-decoration: none;
    transition: color 0.2s;
    margin-top: auto;
}

.news-card-link:hover {
    color: var(--brand-orange-hover);
    text-decoration: underline;
}

@media (max-width: 768px) {
    .carousel-track {
        aspect-ratio: 16 / 9;
    }
    .carousel-title {
        font-size: 1.1rem;
    }
    .carousel-subtitle {
        font-size: 0.85rem;
    }
    .carousel-btn {
        width: 36px;
        height: 36px;
    }
    .carousel-btn svg {
        width: 18px;
        height: 18px;
    }
    .news-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 480px) {
    .carousel-track {
        aspect-ratio: 4 / 3;
    }
    .carousel-caption {
        padding: 20px 14px 14px;
    }
    .carousel-title {
        font-size: 0.95rem;
    }
    .carousel-subtitle {
        font-size: 0.78rem;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const carousel = document.getElementById('homeCarousel');
    if (!carousel) return;

    const track = carousel.querySelector('.carousel-track');
    const slides = carousel.querySelectorAll('.carousel-slide');
    const dots = carousel.querySelectorAll('.carousel-dot');
    const prevBtn = carousel.querySelector('.carousel-prev');
    const nextBtn = carousel.querySelector('.carousel-next');
    let currentIndex = 0;
    let interval = null;

    function goTo(index) {
        slides.forEach(s => s.classList.remove('active'));
        dots.forEach(d => d.classList.remove('active'));
        currentIndex = (index + slides.length) % slides.length;
        slides[currentIndex].classList.add('active');
        if (dots[currentIndex]) dots[currentIndex].classList.add('active');
    }

    function next() { goTo(currentIndex + 1); }
    function prev() { goTo(currentIndex - 1); }

    function startAutoplay() {
        stopAutoplay();
        interval = setInterval(next, 5000);
    }

    function stopAutoplay() {
        if (interval) { clearInterval(interval); interval = null; }
    }

    if (prevBtn) prevBtn.addEventListener('click', function(e) { e.stopPropagation(); prev(); startAutoplay(); });
    if (nextBtn) nextBtn.addEventListener('click', function(e) { e.stopPropagation(); next(); startAutoplay(); });

    dots.forEach(dot => {
        dot.addEventListener('click', function() {
            goTo(parseInt(this.dataset.index));
            startAutoplay();
        });
    });

    carousel.addEventListener('mouseenter', stopAutoplay);
    carousel.addEventListener('mouseleave', startAutoplay);

    if (slides.length > 1) startAutoplay();
});
</script>