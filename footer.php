<?php
// Загружаем страницы для футера
$footerPages = [];
if (isset($pdo)) {
    $stmtFooter = $pdo->query("SELECT slug, title FROM site_pages WHERE is_enabled = 1 AND show_in_menu = 1 ORDER BY sort_order ASC");
    $footerPages = $stmtFooter->fetchAll(PDO::FETCH_ASSOC);
}
?>
<footer class="site-footer">
  <style>
    .site-footer {
      background: linear-gradient(180deg, var(--bg-body) 0%, #FFF0E6 100%);
      color: var(--text-main);
      padding: 32px 16px 24px;
      margin: 0 auto 0;
      font-family: 'Nunito', system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
      box-shadow: 0 -4px 30px rgba(255, 107, 53, 0.08);
      border-top: 4px solid var(--brand-primary);
      position: relative;
      overflow: hidden;
    }
    
    /* Декоративные элементы */
    .site-footer::before {
      content: '🌟✨🎈';
      position: absolute;
      top: -10px;
      right: 20px;
      font-size: 2rem;
      opacity: 0.3;
      letter-spacing: 10px;
      pointer-events: none;
    }
    
    .footer-inner {
      max-width: 1100px;
      margin: 0 auto;
      display: grid;
      grid-template-columns: 1fr 1fr 1.4fr;
      gap: 28px;
      position: relative;
      z-index: 1;
    }
    .footer-col-title {
      margin: 0 0 14px 0;
      font-size: 0.9rem;
      text-transform: uppercase;
      letter-spacing: 1px;
      font-weight: 800;
      color: var(--brand-primary);
      padding-bottom: 8px;
      border-bottom: 3px solid var(--border-color);
    }
    .footer-link {
      color: var(--text-secondary);
      text-decoration: none;
      font-size: 0.95rem;
      display: inline-flex;
      align-items: center;
      gap: 10px;
      padding: 6px 0;
      transition: all 0.2s;
      font-weight: 600;
    }
    .footer-link:hover {
      color: var(--brand-primary);
      transform: translateX(4px);
    }
    .footer-nav {
      display: flex;
      flex-direction: column;
      gap: 2px;
    }
    .footer-contact-row {
      display: flex;
      align-items: flex-start;
      gap: 10px;
      font-size: 0.95rem;
      line-height: 1.5;
      color: var(--text-secondary);
      padding: 6px 0;
      font-weight: 600;
    }
    .footer-contact-row strong {
      color: var(--text-main);
      display: block;
      font-size: 0.8rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      opacity: 0.7;
    }
    .footer-icon {
      width: 20px;
      height: 20px;
      flex-shrink: 0;
      margin-top: 2px;
      opacity: 0.6;
    }
    .footer-divider {
      height: 2px;
      background: linear-gradient(to right, transparent, var(--border-color), transparent);
      margin: 24px auto;
      max-width: 600px;
    }
    .footer-slogan {
      text-align: center;
      font-size: 1.1rem;
      color: var(--brand-primary);
      font-weight: 800;
      margin: 0 0 4px;
    }
    .footer-slogan-sub {
      text-align: center;
      font-size: 0.85rem;
      color: var(--text-light);
      margin: 0;
      font-weight: 600;
    }
    .footer-copy {
      text-align: center;
      font-size: 0.8rem;
      color: var(--text-light);
      margin-top: 16px;
      padding-top: 16px;
      border-top: 2px solid var(--bg-surface);
      font-weight: 600;
    }

    @media (max-width: 768px) {
      .footer-inner {
        grid-template-columns: 1fr 1fr;
        gap: 24px;
      }
      .site-footer {
        padding: 24px 14px 20px;
      }
    }
    @media (max-width: 480px) {
      .footer-inner {
        grid-template-columns: 1fr;
        gap: 20px;
      }
      .footer-col-title {
        margin-bottom: 10px;
      }
      .footer-nav {
        gap: 0;
      }
    }
  </style>

  <div class="footer-inner">
    <!-- Страницы -->
    <div>
      <h4 class="footer-col-title">📄 Информация</h4>
      <nav class="footer-nav">
        <?php foreach ($footerPages as $fp):
          $fpSlug = $fp['slug'];
          $fpUrl = ($fpSlug === 'home') ? '/' : '/pages/' . urlencode($fpSlug);
        ?>
        <a href="<?= $fpUrl ?>" class="footer-link">
          <?= htmlspecialchars($fp['title']) ?>
        </a>
        <?php endforeach; ?>
        <a href="/policy" class="footer-link">Политика конфиденциальности</a>
        <a href="/offer" class="footer-link">Публичная оферта</a>
      </nav>
    </div>

    <!-- Соцсети -->
    <div>
      <h4 class="footer-col-title">🌐 Мы в сети</h4>
      <nav class="footer-nav">
        <a href="https://vk.com/mini_city_ru" target="_blank" rel="noopener noreferrer" class="footer-link">
          <img src="icon/vk.svg" alt="" class="footer-icon"> ВКонтакте
        </a>
      </nav>
    </div>

    <!-- Контакты -->
    <div>
      <h4 class="footer-col-title">📞 Контакты</h4>
      <div class="footer-contact-row">
        <img src="icon/phone.svg" alt="" class="footer-icon">
        <div>
          <strong>Телефон</strong>
          +7 927 239‑61‑74
        </div>
      </div>
      <div class="footer-contact-row">
        <img src="icon/location.svg" alt="" class="footer-icon">
        <div>
          <strong>Адрес</strong>
          г. Уфа, ул. Машиностроителей, 21/1
        </div>
      </div>
      <div class="footer-contact-row">
        <img src="icon/site.svg" alt="" class="footer-icon">
        <div>
          <strong>Сайт</strong>
          mini-city.ru
        </div>
      </div>
    </div>
  </div>

  <div class="footer-divider"></div>

  <p class="footer-slogan">✨ Пусть детство будет волшебным! ✨</p>
  <p class="footer-slogan-sub">«Город Детства» — где рождаются счастливые моменты ❤️</p>

  <p class="footer-copy">© 2026 ООО «Город Детства». Все права защищены.</p>
</footer>

<?php include __DIR__ . '/inc/tracker.php'; ?>