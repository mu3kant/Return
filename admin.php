<?php endif; ?>

    <!-- ========================================= -->
    <!-- РЕДАКТИРОВАНИЕ САЙТА -->
    <!-- ========================================= -->
    <?php if ($activeTab === 'site_editor'): ?>
    
    <?php
    // Загружаем настройки из БД
    $siteSettings = [];
    if (isset($pdo)) {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $siteSettings[$row['setting_key']] = json_decode($row['setting_value'], true);
        }
    }
    
    // Значения по умолчанию
    $catalogView = $siteSettings['catalog_view'] ?? ['default_view' => 'grid', 'grid_columns' => 3];
    $charsProducts = $siteSettings['chars_products'] ?? [];
    $charsInstock = $siteSettings['chars_products_instock'] ?? [];
    $charsDigital = $siteSettings['chars_products_digital'] ?? [];
    $popupChars = $siteSettings['popup_chars'] ?? [];
    ?>
    
    <div class="section">
        <div class="section-header">
            <h2>🎨 Редактирование сайта</h2>
            <span class="badge badge-green">Настройки применяются сразу</span>
        </div>
        <div class="section-body" style="padding:20px;">
            
            <!-- Подвкладки -->
            <?php
            $editorSubtab = $_GET['subtab'] ?? 'catalog_view';
            ?>
            <div class="admin-tabs" style="margin-bottom:20px;">
                <div class="tab-group">
                    <a href="/admin?tab=site_editor&subtab=catalog_view" class="admin-tab <?= $editorSubtab === 'catalog_view' ? 'active' : '' ?>">📱 Отображение каталога</a>
                    <a href="/admin?tab=site_editor&subtab=chars_products" class="admin-tab <?= $editorSubtab === 'chars_products' ? 'active' : '' ?>">📦 Характеристики (под заказ)</a>
                    <a href="/admin?tab=site_editor&subtab=chars_instock" class="admin-tab <?= $editorSubtab === 'chars_instock' ? 'active' : '' ?>">📦 Характеристики (в наличии)</a>
                    <a href="/admin?tab=site_editor&subtab=chars_digital" class="admin-tab <?= $editorSubtab === 'chars_digital' ? 'active' : '' ?>">💻 Характеристики (цифровые)</a>
                    <a href="/admin?tab=site_editor&subtab=popup_chars" class="admin-tab <?= $editorSubtab === 'popup_chars' ? 'active' : '' ?>">🪟 Попап товара</a>
                </div>
            </div>
            
            <!-- A) Отображение каталога -->
            <?php if ($editorSubtab === 'catalog_view'): ?>
            <form id="catalogViewForm" onsubmit="return saveSiteSettings(event, 'catalog_view')">
                <div class="form-row" style="display:grid;grid-template-columns:1fr 1fr;gap:20px;max-width:600px;">
                    <div>
                        <label style="display:block;font-size:12px;font-weight:700;color:#666;margin-bottom:6px;text-transform:uppercase;">Вид по умолчанию</label>
                        <select name="default_view" style="width:100%;padding:10px 14px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;font-family:inherit;">
                            <option value="grid" <?= ($catalogView['default_view'] ?? 'grid') === 'grid' ? 'selected' : '' ?>>Плитка</option>
                            <option value="list" <?= ($catalogView['default_view'] ?? 'grid') === 'list' ? 'selected' : '' ?>>Список</option>
                        </select>
                    </div>
                    <div>
                        <label style="display:block;font-size:12px;font-weight:700;color:#666;margin-bottom:6px;text-transform:uppercase;">Колонок в плитке</label>
                        <select name="grid_columns" style="width:100%;padding:10px 14px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;font-family:inherit;">
                            <option value="2" <?= ($catalogView['grid_columns'] ?? 3) == 2 ? 'selected' : '' ?>>2 колонки</option>
                            <option value="3" <?= ($catalogView['grid_columns'] ?? 3) == 3 ? 'selected' : '' ?>>3 колонки</option>
                            <option value="4" <?= ($catalogView['grid_columns'] ?? 3) == 4 ? 'selected' : '' ?>>4 колонки</option>
                        </select>
                    </div>
                </div>
                <div style="margin-top:20px;">
                    <button type="submit" class="btn-primary">💾 Сохранить настройки отображения</button>
                </div>
            </form>
            <?php endif; ?>
            
            <!-- B) Характеристики — Товары под заказ -->
            <?php if ($editorSubtab === 'chars_products'): ?>
            <p style="color:#666;font-size:14px;margin-bottom:16px;">Настройте, какие поля из таблицы <code>products</code> показывать как характеристики и как они называются.</p>
            <form id="charsProductsForm" onsubmit="return saveSiteSettings(event, 'chars_products')">
                <table>
                    <thead>
                        <tr>
                            <th style="width:40px;">Вкл</th>
                            <th>Поле в БД</th>
                            <th>Название характеристики</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $productFields = [
                            ['field' => 'dlina', 'label' => 'Длина'],
                            ['field' => 'shirina', 'label' => 'Ширина'],
                            ['field' => 'vysota', 'label' => 'Высота'],
                            ['field' => 'brand_name', 'label' => 'Бренд'],
                            ['field' => 'country_name', 'label' => 'Страна'],
                            ['field' => 'moroz', 'label' => 'Морозостойкий'],
                        ];
                        foreach ($productFields as $pf):
                            $existing = null;
                            foreach ($charsProducts as $cp) {
                                if ($cp['field'] === $pf['field']) { $existing = $cp; break; }
                            }
                            $enabled = $existing ? ($existing['enabled'] ?? true) : true;
                            $label = $existing ? ($existing['label'] ?? $pf['label']) : $pf['label'];
                        ?>
                        <tr>
                            <td style="text-align:center;">
                                <input type="checkbox" name="enabled[]" value="<?= $pf['field'] ?>" <?= $enabled ? 'checked' : '' ?> style="width:20px;height:20px;">
                            </td>
                            <td><code><?= $pf['field'] ?></code></td>
                            <td>
                                <input type="hidden" name="field[]" value="<?= $pf['field'] ?>">
                                <input type="text" name="label[]" value="<?= htmlspecialchars($label) ?>" style="width:100%;padding:8px 12px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;font-family:inherit;">
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div style="margin-top:16px;">
                    <button type="submit" class="btn-primary">💾 Сохранить характеристики</button>
                </div>
            </form>
            <?php endif; ?>
            
            <!-- C) Характеристики — Товары в наличии -->
            <?php if ($editorSubtab === 'chars_instock'): ?>
            <p style="color:#666;font-size:14px;margin-bottom:16px;">Настройте, какие поля из таблицы <code>products_instock</code> показывать как характеристики.</p>
            <form id="charsInstockForm" onsubmit="return saveSiteSettings(event, 'chars_products_instock')">
                <table>
                    <thead>
                        <tr>
                            <th style="width:40px;">Вкл</th>
                            <th>Поле в БД</th>
                            <th>Название характеристики</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $instockFields = [
                            ['field' => 'dlina', 'label' => 'Длина'],
                            ['field' => 'shirina', 'label' => 'Ширина'],
                            ['field' => 'vysota', 'label' => 'Высота'],
                            ['field' => 'brand_name', 'label' => 'Бренд'],
                            ['field' => 'country_name', 'label' => 'Страна'],
                            ['field' => 'age', 'label' => 'Возраст'],
                            ['field' => 'material', 'label' => 'Материал'],
                            ['field' => 'moroz', 'label' => 'Морозостойкий'],
                        ];
                        foreach ($instockFields as $pf):
                            $existing = null;
                            foreach ($charsInstock as $cp) {
                                if ($cp['field'] === $pf['field']) { $existing = $cp; break; }
                            }
                            $enabled = $existing ? ($existing['enabled'] ?? true) : true;
                            $label = $existing ? ($existing['label'] ?? $pf['label']) : $pf['label'];
                        ?>
                        <tr>
                            <td style="text-align:center;">
                                <input type="checkbox" name="enabled[]" value="<?= $pf['field'] ?>" <?= $enabled ? 'checked' : '' ?> style="width:20px;height:20px;">
                            </td>
                            <td><code><?= $pf['field'] ?></code></td>
                            <td>
                                <input type="hidden" name="field[]" value="<?= $pf['field'] ?>">
                                <input type="text" name="label[]" value="<?= htmlspecialchars($label) ?>" style="width:100%;padding:8px 12px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;font-family:inherit;">
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div style="margin-top:16px;">
                    <button type="submit" class="btn-primary">💾 Сохранить характеристики</button>
                </div>
            </form>
            <?php endif; ?>
            
            <!-- D) Характеристики — Цифровые товары -->
            <?php if ($editorSubtab === 'chars_digital'): ?>
            <p style="color:#666;font-size:14px;margin-bottom:16px;">Настройте, какие поля из таблицы <code>products_digital</code> показывать как характеристики.</p>
            <form id="charsDigitalForm" onsubmit="return saveSiteSettings(event, 'chars_products_digital')">
                <table>
                    <thead>
                        <tr>
                            <th style="width:40px;">Вкл</th>
                            <th>Поле в БД</th>
                            <th>Название характеристики</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $digitalFields = [
                            ['field' => 'old_price', 'label' => 'Старая цена'],
                            ['field' => 'file_url', 'label' => 'Файл'],
                        ];
                        foreach ($digitalFields as $pf):
                            $existing = null;
                            foreach ($charsDigital as $cp) {
                                if ($cp['field'] === $pf['field']) { $existing = $cp; break; }
                            }
                            $enabled = $existing ? ($existing['enabled'] ?? true) : true;
                            $label = $existing ? ($existing['label'] ?? $pf['label']) : $pf['label'];
                        ?>
                        <tr>
                            <td style="text-align:center;">
                                <input type="checkbox" name="enabled[]" value="<?= $pf['field'] ?>" <?= $enabled ? 'checked' : '' ?> style="width:20px;height:20px;">
                            </td>
                            <td><code><?= $pf['field'] ?></code></td>
                            <td>
                                <input type="hidden" name="field[]" value="<?= $pf['field'] ?>">
                                <input type="text" name="label[]" value="<?= htmlspecialchars($label) ?>" style="width:100%;padding:8px 12px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;font-family:inherit;">
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div style="margin-top:16px;">
                    <button type="submit" class="btn-primary">💾 Сохранить характеристики</button>
                </div>
            </form>
            <?php endif; ?>
            
            <!-- E) Попап товара -->
            <?php if ($editorSubtab === 'popup_chars'): ?>
            <p style="color:#666;font-size:14px;margin-bottom:16px;">Настройте, какие характеристики показывать в попапе товара и их названия.</p>
            <form id="popupCharsForm" onsubmit="return saveSiteSettings(event, 'popup_chars')">
                <table>
                    <thead>
                        <tr>
                            <th style="width:40px;">Вкл</th>
                            <th>Идентификатор</th>
                            <th>Название в попапе</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $popupFields = [
                            ['field' => 'dimensions', 'label' => 'Габариты'],
                            ['field' => 'age', 'label' => 'Возраст'],
                            ['field' => 'material', 'label' => 'Материал'],
                            ['field' => 'brand', 'label' => 'Бренд'],
                            ['field' => 'country', 'label' => 'Страна'],
                            ['field' => 'moroz', 'label' => 'Морозостойкий'],
                        ];
                        foreach ($popupFields as $pf):
                            $existing = null;
                            foreach ($popupChars as $cp) {
                                if ($cp['field'] === $pf['field']) { $existing = $cp; break; }
                            }
                            $enabled = $existing ? ($existing['enabled'] ?? true) : true;
                            $label = $existing ? ($existing['label'] ?? $pf['label']) : $pf['label'];
                        ?>
                        <tr>
                            <td style="text-align:center;">
                                <input type="checkbox" name="enabled[]" value="<?= $pf['field'] ?>" <?= $enabled ? 'checked' : '' ?> style="width:20px;height:20px;">
                            </td>
                            <td><code><?= $pf['field'] ?></code></td>
                            <td>
                                <input type="hidden" name="field[]" value="<?= $pf['field'] ?>">
                                <input type="text" name="label[]" value="<?= htmlspecialchars($label) ?>" style="width:100%;padding:8px 12px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;font-family:inherit;">
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div style="margin-top:16px;">
                    <button type="submit" class="btn-primary">💾 Сохранить настройки попапа</button>
                </div>
            </form>
            <?php endif; ?>
            
        </div>
    </div>
    
    <script>
    function saveSiteSettings(event, key) {
        event.preventDefault();
        const form = event.target;
        const fd = new FormData();
        fd.append('action', 'save_site_settings');
        fd.append('setting_key', key);
        
        // Собираем массив настроек
        const fields = form.querySelectorAll('input[name="field[]"]');
        const labels = form.querySelectorAll('input[name="label[]"]');
        const enabledInputs = form.querySelectorAll('input[name="enabled[]"]:checked');
        const enabledValues = Array.from(enabledInputs).map(i => i.value);
        
        const items = [];
        fields.forEach((f, idx) => {
            items.push({
                field: f.value,
                label: labels[idx] ? labels[idx].value : f.value,
                enabled: enabledValues.includes(f.value)
            });
        });
        
        fd.append('setting_value', JSON.stringify(items));
        
        fetch('php/admin-handlers.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert('✅ Настройки сохранены!');
                } else {
                    alert('❌ Ошибка: ' + (data.message || 'неизвестная ошибка'));
                }
            })
            .catch(() => alert('❌ Ошибка соединения'));
        return false;
    }
    
    // Обработчик для catalog_view (отдельно, т.к. струк другая)
    document.addEventListener('DOMContentLoaded', function() {
        const catalogForm = document.getElementById('catalogViewForm');
        if (catalogForm) {
            catalogForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const fd = new FormData();
                fd.append('action', 'save_site_settings');
                fd.append('setting_key', 'catalog_view');
                fd.append('setting_value', JSON.stringify({
                    default_view: this.querySelector('[name="default_view"]').value,
                    grid_columns: parseInt(this.querySelector('[name="grid_columns"]').value)
                }));
                
                fetch('php/admin-handlers.php', { method: 'POST', body: fd })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) alert('✅ Настройки отображения сохранены!');
                        else alert('❌ Ошибка: ' + (data.message || 'неизвестная ошибка'));
                    })
                    .catch(() => alert('❌ Ошибка соединения'));
            });
        }
    });
    </script>
    
    <?php endif; ?>

<?php endif; ?>
</div>