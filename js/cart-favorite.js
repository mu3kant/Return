document.addEventListener('DOMContentLoaded', () => {
    // =========================================
    // ЗАГРУЗКА СОСТОЯНИЯ КОРЗИНЫ ПРИ СТАРТЕ
    // =========================================
    let cartMap = {}; // cartKey -> qty

    function loadCartState() {
        return fetch('/php/cart-favorite-handler.php?action=get_cart_map')
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    cartMap = data.map || {};
                    syncAllCartButtons();
                }
            })
            .catch(() => {});
    }

    /**
     * Синхронизирует все группы корзины на странице с состоянием cartMap
     */
    function syncAllCartButtons() {
        document.querySelectorAll('.cart-btn-group').forEach(group => {
            const productId = parseInt(group.dataset.productId, 10);
            const source = group.dataset.source || 'products';
            if (!productId) return;
            const cartKey = source + '_' + productId;
            const qty = cartMap[cartKey] || 0;
            updateButtonGroupState(group, qty);
        });
    }

    /**
     * Обновляет состояние группы (кнопка + счётчик)
     */
    function updateButtonGroupState(group, qty) {
        if (!group) return;
        const isInCart = qty > 0;

        const btn = group.querySelector('.btn-cart, .list-btn-cart, .btn-cart-large');
        const qtyControl = group.querySelector('.cart-qty-control');
        const qtyValue = group.querySelector('.cart-qty-value');
        const textSpan = btn ? btn.querySelector('.btn-cart-text') : null;

        if (isInCart) {
            group.classList.add('in-cart');
            if (btn) btn.classList.add('in-cart');
            if (textSpan) textSpan.textContent = 'В корзине';

            if (qtyControl) {
                qtyControl.style.display = 'inline-flex';
                if (qtyValue) qtyValue.textContent = qty;
            }

            // Блокируем + если достигнут лимит
            updatePlusButtonState(group, qty);
        } else {
            group.classList.remove('in-cart');
            if (btn) btn.classList.remove('in-cart');
            if (textSpan) textSpan.textContent = 'В корзину';
            if (qtyControl) qtyControl.style.display = 'none';
        }
    }

    /**
     * Блокирует кнопку + если достигнут лимит остатка
     */
    function updatePlusButtonState(group, currentQty) {
        const maxQty = parseInt(group.dataset.maxQty, 10) || 0;
        const plusBtn = group.querySelector('.cart-qty-plus');
        if (!plusBtn) return;

        // maxQty = 0 означает безлимит (предзаказ)
        if (maxQty > 0 && currentQty >= maxQty) {
            plusBtn.disabled = true;
            plusBtn.style.opacity = '0.4';
            plusBtn.style.cursor = 'not-allowed';
        } else {
            plusBtn.disabled = false;
            plusBtn.style.opacity = '';
            plusBtn.style.cursor = '';
        }
    }

    /**
     * Обновить количество на сервере и синхронизировать UI
     */
    function updateCartQty(productId, source, newQty) {
        const cartKey = source + '_' + productId;

        return fetch('/php/cart-favorite-handler.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=update_cart_qty&product_id=${productId}&source=${encodeURIComponent(source)}&qty=${newQty}`
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                if (newQty <= 0) {
                    delete cartMap[cartKey];
                } else {
                    cartMap[cartKey] = newQty;
                }
                syncAllCartButtons();
                if (typeof window.updateCartCount === 'function') {
                    window.updateCartCount(data.totalItems || 0);
                }
            }
        })
        .catch(() => {});
    }

    /**
     * Добавить товар в корзину (qty +1)
     */
    function addToCart(productId, source) {
        const cartKey = source + '_' + productId;

        return fetch('/php/cart-favorite-handler.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=add_to_cart&product_id=${productId}&source=${encodeURIComponent(source)}`
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                cartMap[cartKey] = data.qty || 1;
                syncAllCartButtons();
                if (typeof window.updateCartCount === 'function') {
                    window.updateCartCount(data.totalItems || 0);
                }
            }
        })
        .catch(() => {});
    }

    // =========================================
    // ИЗБРАННОЕ (кнопки .card-favorite-btn)
    // =========================================
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.card-favorite-btn');
        if (!btn) return;

        e.stopPropagation();
        e.preventDefault();

        const productId = parseInt(btn.dataset.productId, 10);
        if (!productId) return;

        btn.disabled = true;

        fetch('/php/cart-favorite-handler.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=toggle_favorite&product_id=${productId}`
        })
        .then(response => {
            if (!response.ok) throw new Error('Ошибка сервера');
            return response.json();
        })
        .then(data => {
            if (data.success) {
                btn.classList.toggle('favorite-active', data.is_favorite);
                updateFavCount();
                document.querySelectorAll(`.card-favorite-btn[data-product-id="${productId}"]`).forEach(otherBtn => {
                    otherBtn.classList.toggle('favorite-active', data.is_favorite);
                });
                document.dispatchEvent(new CustomEvent('favorites-updated'));
            }
        })
        .catch(err => console.error('Ошибка избранного:', err))
        .finally(() => { btn.disabled = false; });
    });

    // =========================================
    // КОРЗИНА (кнопки .btn-cart, .list-btn-cart, .btn-cart-large внутри .cart-btn-group)
    // =========================================
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.btn-cart, .list-btn-cart, .btn-cart-large');
        if (!btn) return;

        // Если клик по кнопкам +/- внутри счётчика — обрабатываем отдельно
        if (e.target.closest('.cart-qty-btn')) return;

        e.stopPropagation();

        // Ищем родительскую группу
        const group = btn.closest('.cart-btn-group');
        if (!group) return;

        const productId = parseInt(group.dataset.productId, 10);
        if (!productId) return;

        const source = group.dataset.source || 'products';
        const cartKey = source + '_' + productId;
        const currentQty = cartMap[cartKey] || 0;

        if (currentQty > 0) {
            // Уже в корзине — ничего не делаем (счётчик уже виден)
            return;
        }

        // Проверка остатка перед добавлением
        const maxQty = parseInt(group.dataset.maxQty, 10) || 0;
        if (maxQty > 0 && currentQty >= maxQty) {
            // Нельзя добавить — нет свободного остатка
            return;
        }

        // Добавляем
        btn.disabled = true;
        addToCart(productId, source)
            .catch(err => console.error('Ошибка корзины:', err))
            .finally(() => { btn.disabled = false; });
    });

    // =========================================
    // СЧЁТЧИК: +/-
    // =========================================
    document.addEventListener('click', (e) => {
        const qtyBtn = e.target.closest('.cart-qty-btn');
        if (!qtyBtn) return;

        e.stopPropagation();
        e.preventDefault();

        // Ищем родительскую группу
        const group = qtyBtn.closest('.cart-btn-group');
        if (!group) return;

        const productId = parseInt(group.dataset.productId, 10);
        if (!productId) return;

        const source = group.dataset.source || 'products';
        const cartKey = source + '_' + productId;
        const currentQty = cartMap[cartKey] || 0;

        const isPlus = qtyBtn.classList.contains('cart-qty-plus');
        
        // Проверка остатка при увеличении
        if (isPlus) {
            const maxQty = parseInt(group.dataset.maxQty, 10) || 0;
            if (maxQty > 0 && currentQty >= maxQty) {
                // Достигнут лимит — не увеличиваем
                return;
            }
        }

        const newQty = isPlus ? currentQty + 1 : currentQty - 1;

        updateCartQty(productId, source, newQty);
    });

    // =========================================
    // ОБНОВЛЕНИЕ СЧЁТЧИКОВ В ШАПКЕ
    // =========================================
    function updateCartCount() {
        fetch('/php/cart-favorite-handler.php?action=get_cart_count')
            .then(res => res.json())
            .then(data => {
                const count = data.count ?? 0;
                if (typeof window.updateCartCount === 'function') {
                    window.updateCartCount(count);
                } else {
                    const badges = document.querySelectorAll('.cart-count-badge');
                    badges.forEach(badge => {
                        if (count > 0) { badge.textContent = count; badge.classList.remove('hidden'); }
                        else { badge.classList.add('hidden'); }
                    });
                }
            })
            .catch(() => {});
    }

    function updateFavCount() {
        fetch('/php/cart-favorite-handler.php?action=get_favorites_count')
            .then(res => res.json())
            .then(data => {
                const count = data.count ?? 0;
                if (typeof window.updateFavCount === 'function') {
                    window.updateFavCount(count);
                } else {
                    const badges = document.querySelectorAll('.fav-count-badge');
                    badges.forEach(badge => {
                        if (count > 0) { badge.textContent = count; badge.classList.remove('hidden'); }
                        else { badge.classList.add('hidden'); }
                    });
                }
            })
            .catch(() => {});
    }

    // Загружаем состояние корзины и обновляем счётчики
    loadCartState();
    updateCartCount();
    updateFavCount();

    // Слушаем кастомное событие обновления корзины
    document.addEventListener('cart-updated', () => {
        loadCartState();
        updateCartCount();
    });
});