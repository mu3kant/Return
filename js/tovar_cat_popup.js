document.addEventListener('DOMContentLoaded', () => {
  const page = document.getElementById('productPage');
  if (!page) return;

  const closeBtn = page.querySelector('.product-page-close');
  const thumbsContainer = document.getElementById('thumbsContainer');
  const mainImg = document.getElementById('popupMainImg');

  // Поля страницы
  const titleEl = document.getElementById('popupProductTitle');
  const skuEl = document.getElementById('popupSku');
  const artFullEl = document.getElementById('popupArtFull');
  const priceEl = document.getElementById('popupPrice');
  const oldPriceEl = document.getElementById('popupOldPrice');
  const priceBlock = document.getElementById('popupPriceBlock');
  const badgesEl = document.getElementById('popupBadges');
  const charsContainer = document.getElementById('popupCharsContainer');
  const descEl = document.getElementById('popupDescription');
  const cartGroup = document.getElementById('popupCartGroup');
  const addToCartBtn = document.getElementById('popupAddToCart');
  const addToFavBtn = document.getElementById('popupAddToFav');

  // Конфигурация характеристик из настроек
  const popupCharsConfig = window.POPUP_CHARS_CONFIG || [];
  const discountSettings = window.DISCOUNT_SETTINGS || {};

  // Сохраняем позицию скролла
  let savedScrollPosition = 0;
  let currentProductId = 0;
  let currentSource = 'products';

  function getCurrentSource() {
    const wrapper = document.querySelector('.catalog-wrapper');
    if (wrapper) {
      const p = wrapper.getAttribute('data-page');
      if (p === 'instock') return 'products_instock';
      if (p === 'digital') return 'products_digital';
    }
    return 'products';
  }

  function safeJsonParse(str) {
    if (!str) return [];
    try { const p = JSON.parse(str); return Array.isArray(p) ? p : []; }
    catch (e) { return []; }
  }

  function escapeHtml(str) {
    if (!str) return '';
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
  }

  function formatDescription(text) {
    if (!text) return '';
    return escapeHtml(String(text).trim())
      .replace(/\\\\n/g, '<br>')
      .replace(/\\n/g, '<br>');
  }

  function renderBadges(product) {
    if (!badgesEl) return;
    const badges = [];
    if (product.isSale && discountSettings.sale_label) {
      badges.push({ type: 'sale', label: discountSettings.sale_label });
    }
    if (product.isNew && discountSettings.new_label) {
      badges.push({ type: 'new', label: discountSettings.new_label });
    }
    if (product.hasDiscount && discountSettings.show_discount_badge) {
      badges.push({ type: 'discount', label: discountSettings.discount_label });
    }
    if (badges.length === 0) { badgesEl.style.display = 'none'; return; }
    badgesEl.style.display = 'flex';
    badgesEl.innerHTML = badges.map(b => `<span class="badge badge-${b.type}">${escapeHtml(b.label)}</span>`).join('');
  }

  function renderChars(product) {
    if (!charsContainer) return;
    charsContainer.innerHTML = '';

    const chars = [];

    popupCharsConfig.forEach(cfg => {
      if (!cfg.enabled) return;
      const field = cfg.field || '';
      const label = cfg.label || field;
      let value = '';

      switch (field) {
        case 'dimensions':
          const parts = [];
          if (product.dlina) parts.push(product.dlina);
          if (product.shirina) parts.push(product.shirina);
          if (product.vysota) parts.push(product.vysota);
          value = parts.length > 0 ? parts.join(' × ') : '';
          break;
        case 'age':
          value = product.age || '';
          break;
        case 'material':
          value = product.material || '';
          break;
        case 'brand':
          value = product.brand || '';
          break;
        case 'country':
          value = product.country || '';
          break;
        case 'moroz':
          value = product.moroz ? 'Да' : '';
          break;
        default:
          value = product[field] || '';
      }

      if (value) {
        chars.push({ label, value });
      }
    });

    if (chars.length === 0) { charsContainer.style.display = 'none'; return; }
    charsContainer.style.display = 'flex';

    chars.forEach(ch => {
      const row = document.createElement('div');
      row.className = 'chars-row';
      const labelSpan = document.createElement('span');
      labelSpan.className = 'char-label';
      labelSpan.textContent = ch.label + ':';
      const valueSpan = document.createElement('span');
      valueSpan.className = 'char-value';
      valueSpan.textContent = ch.value;
      row.appendChild(labelSpan);
      row.appendChild(valueSpan);
      charsContainer.appendChild(row);
    });
  }

  function updateCartButton(qty) {
    if (!cartGroup) return;
    const textSpan = addToCartBtn.querySelector('.btn-cart-text');
    const qtyControl = cartGroup.querySelector('.cart-qty-control');
    const qtyValue = cartGroup.querySelector('.cart-qty-value');
    if (qty > 0) {
      cartGroup.classList.add('in-cart');
      addToCartBtn.classList.add('in-cart');
      if (textSpan) textSpan.textContent = 'В корзине';
      if (qtyControl) { qtyControl.style.display = 'inline-flex'; if (qtyValue) qtyValue.textContent = qty; }
    } else {
      cartGroup.classList.remove('in-cart');
      addToCartBtn.classList.remove('in-cart');
      if (textSpan) textSpan.textContent = 'В корзину';
      if (qtyControl) qtyControl.style.display = 'none';
    }
  }

  function updateFavButton(isFav) {
    if (!addToFavBtn) return;
    if (isFav) {
      addToFavBtn.classList.add('fav-active');
      addToFavBtn.querySelector('span').textContent = 'В избранном';
    } else {
      addToFavBtn.classList.remove('fav-active');
      addToFavBtn.querySelector('span').textContent = 'В избранное';
    }
  }

  function loadCartState() {
    if (!currentProductId) return;
    const cartKey = currentSource + '_' + currentProductId;
    fetch('/php/cart-favorite-handler.php?action=get_cart_map')
      .then(r => r.json())
      .then(data => { if (data.success) { const map = data.map || {}; updateCartButton(map[cartKey] || 0); } })
      .catch(() => {});
  }

  function loadFavState() {
    if (!currentProductId) return;
    fetch('/php/cart-favorite-handler.php?action=get_favorites')
      .then(r => r.json())
      .then(data => { if (data.success) { const favs = data.favorites || []; updateFavButton(favs.includes(currentProductId)); } })
      .catch(() => {});
  }

  function openPage(product) {
    if (!product || typeof product !== 'object') return;
    if (typeof product.id !== 'number' || product.id <= 0) return;

    savedScrollPosition = window.scrollY;
    currentProductId = product.id;
    currentSource = getCurrentSource();

    titleEl.textContent = product.title ? String(product.title).trim() : 'Товар';
    skuEl.textContent = product.article ? 'Арт: ' + String(product.article).trim() : '';
    artFullEl.textContent = product.art_full ? 'Код: ' + String(product.art_full).trim() : '';

    // Цена со скидкой
    const priceValue = typeof product.price === 'number' ? product.price : 0;
    const oldPriceValue = typeof product.oldPrice === 'number' && product.oldPrice > 0 ? product.oldPrice : 0;

    if (oldPriceValue > 0) {
      oldPriceEl.textContent = new Intl.NumberFormat('ru-RU').format(oldPriceValue);
      oldPriceEl.style.display = '';
      priceEl.classList.add('price-discounted');
    } else {
      oldPriceEl.style.display = 'none';
      priceEl.classList.remove('price-discounted');
    }

    priceEl.textContent = priceValue > 0 ? new Intl.NumberFormat('ru-RU').format(priceValue) + ' ₽' : '';

    // Бейджи
    renderBadges(product);

    // Характеристики из настроек
    renderChars(product);

    descEl.innerHTML = formatDescription(product.description);

    addToCartBtn.dataset.productId = String(product.id);
    addToCartBtn.dataset.source = currentSource;
    if (cartGroup) { cartGroup.dataset.productId = String(product.id); cartGroup.dataset.source = currentSource; }
    updateCartButton(0);

    if (addToFavBtn) { addToFavBtn.dataset.productId = String(product.id); updateFavButton(false); }

    const images = safeJsonParse(product.images);
    mainImg.src = images[0] || '';
    mainImg.alt = titleEl.textContent;

    thumbsContainer.innerHTML = '';
    images.forEach((img, idx) => {
      if (!img) return;
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'thumb-btn' + (idx === 0 ? ' active' : '');
      btn.setAttribute('aria-label', 'Миниатюра фото');
      btn.dataset.index = idx;
      const imgEl = document.createElement('img');
      imgEl.src = img; imgEl.alt = 'Миниатюра'; imgEl.loading = 'lazy';
      btn.appendChild(imgEl);
      btn.onclick = () => setMainImage(idx, images);
      thumbsContainer.appendChild(btn);
    });

    page.scrollTop = 0;
    page.style.display = 'flex';
    document.body.style.top = `-${savedScrollPosition}px`;
    document.body.style.position = 'fixed';
    document.body.style.left = '0';
    document.body.style.right = '0';
    document.body.style.width = '100%';

    loadCartState();
    loadFavState();
  }

  function setMainImage(index, images) {
    if (!mainImg || index < 0 || index >= images.length) return;
    const img = images[index];
    if (!img) return;
    mainImg.src = img;
    mainImg.alt = titleEl.textContent;
    const btns = thumbsContainer.querySelectorAll('.thumb-btn');
    btns.forEach((b, i) => b.classList.toggle('active', i === index));
    const activeBtn = thumbsContainer.querySelector('.thumb-btn.active');
    if (activeBtn) activeBtn.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'center' });
  }

  function closePage() {
    page.style.display = 'none';
    document.body.style.position = '';
    document.body.style.top = '';
    document.body.style.left = '';
    document.body.style.right = '';
    document.body.style.width = '';
    window.scrollTo(0, savedScrollPosition);
  }

  function handleAddToCart() {
    const productId = parseInt(addToCartBtn.dataset.productId, 10);
    if (!productId) return;
    const source = addToCartBtn.dataset.source || 'products';
    const cartKey = source + '_' + productId;

    fetch('/php/cart-favorite-handler.php?action=get_cart_map')
      .then(r => r.json())
      .then(data => {
        const map = data.map || {};
        if (map[cartKey] > 0) return;
        return fetch('/php/cart-favorite-handler.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: `action=add_to_cart&product_id=${productId}&source=${encodeURIComponent(source)}`
        });
      })
      .then(response => { if (!response) return; return response.json(); })
      .then(data => {
        if (!data || !data.success) return;
        updateCartButton(data.qty || 1);
        if (typeof window.updateCartCount === 'function') window.updateCartCount(data.totalItems || 0);
        document.dispatchEvent(new CustomEvent('cart-updated'));
      })
      .catch(err => console.error(err));
  }

  function handleAddToFav() {
    const productId = parseInt(addToFavBtn.dataset.productId, 10);
    if (!productId) return;
    const isFav = addToFavBtn.classList.contains('fav-active');
    const action = isFav ? 'remove_from_favorites' : 'add_to_favorites';

    fetch('/php/cart-favorite-handler.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `action=${action}&product_id=${productId}`
    })
      .then(r => r.json())
      .then(data => {
        if (data.success) {
          updateFavButton(!isFav);
          if (typeof window.updateFavCount === 'function') window.updateFavCount(data.totalFavorites || 0);
          document.dispatchEvent(new CustomEvent('favorites-updated'));
        }
      })
      .catch(err => console.error(err));
  }

  // Счётчик +/-
  addToCartBtn.addEventListener('click', (e) => {
    if (e.target.closest('.cart-qty-btn')) {
      const qtyBtn = e.target.closest('.cart-qty-btn');
      const productId = parseInt(addToCartBtn.dataset.productId, 10);
      if (!productId) return;
      const source = addToCartBtn.dataset.source || 'products';
      const cartKey = source + '_' + productId;

      fetch('/php/cart-favorite-handler.php?action=get_cart_map')
        .then(r => r.json())
        .then(data => {
          const map = data.map || {};
          const currentQty = map[cartKey] || 0;
          const isPlus = qtyBtn.classList.contains('cart-qty-plus');
          const newQty = isPlus ? currentQty + 1 : currentQty - 1;
          return fetch('/php/cart-favorite-handler.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=update_cart_qty&product_id=${productId}&source=${encodeURIComponent(source)}&qty=${newQty}`
          }).then(r => r.json()).then(resp => ({ newQty, resp }));
        })
        .then(({ newQty, resp }) => {
          if (resp.success) {
            updateCartButton(Math.max(0, newQty));
            if (typeof window.updateCartCount === 'function') window.updateCartCount(resp.totalItems || 0);
            document.dispatchEvent(new CustomEvent('cart-updated'));
          }
        })
        .catch(() => {});
      return;
    }
    handleAddToCart();
  });

  if (addToFavBtn) addToFavBtn.addEventListener('click', handleAddToFav);

  // Открытие по клику на карточку
  document.querySelectorAll('[data-product-id]').forEach(el => {
    el.addEventListener('click', (e) => {
      if (e.target.closest('.btn-cart, .list-btn-cart, .card-favorite-btn, .cart-qty-btn')) return;
      if (e.target.tagName === 'A' || e.target.closest('a')) e.preventDefault();

      const price = parseFloat(el.dataset.price) || 0;
      const oldPrice = parseFloat(el.dataset.oldPrice) || 0;
      const isSale = parseInt(el.dataset.isSale, 10) || 0;
      const isNew = parseInt(el.dataset.isNew, 10) || 0;
      const hasDiscount = oldPrice > 0;

      openPage({
        id: parseInt(el.dataset.productId, 10),
        title: el.dataset.title || '',
        article: el.dataset.article || '',
        art_full: el.dataset.artFull || '',
        price: price,
        oldPrice: oldPrice,
        dlina: el.dataset.dlina || '',
        shirina: el.dataset.shirina || '',
        vysota: el.dataset.vysota || '',
        brand: el.dataset.brandName || '',
        country: el.dataset.countryName || '',
        age: el.dataset.age || '',
        material: el.dataset.material || '',
        moroz: parseInt(el.dataset.moroz, 10) || 0,
        description: el.dataset.description || '',
        images: el.dataset.images || '[]',
        isSale: isSale,
        isNew: isNew,
        hasDiscount: hasDiscount
      });
    });
  });

  if (closeBtn) closeBtn.addEventListener('click', closePage);

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && page.style.display !== 'none') closePage();
  });
});