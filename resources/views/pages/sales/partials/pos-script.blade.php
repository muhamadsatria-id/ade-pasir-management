<script>
    const searchProductsUrl = @json(route('sales.search_products'));
    const getPriceUrl = @json(route('sales.get_price'));

    let cartIndex = 0;
    let searchTimer = null;
    let allowFinalSubmit = false;
    let latestCatalogProducts = [];

    function rupiah(value) {
        return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
    }

    function parseCurrency(value) {
        const digits = String(value ?? '').replace(/[^0-9]/g, '');
        return digits === '' ? 0 : Number(digits);
    }

    function formatCurrencyInput(value) {
        const numericValue = parseCurrency(value);
        return numericValue > 0 ? numericValue.toLocaleString('id-ID') : '';
    }

    function isManualPriceRow(row) {
        return String(row?.dataset?.manualPrice || '0') === '1';
    }

    function setRowPrice(row, price, sourceText = null) {
        const normalizedPrice = Math.max(0, parseCurrency(price));
        const hiddenInput = row.querySelector('.cart-price-input');
        const priceLabel = row.querySelector('.cart-price-label');
        const manualInput = row.querySelector('.cart-price-manual-input');
        const selectedCard = document.querySelector(
            `.selected-product-card[data-code="${CSS.escape(String(row.dataset.kodeBarang))}"]`
        );

        if (hiddenInput) {
            hiddenInput.value = String(normalizedPrice);
        }

        if (priceLabel) {
            priceLabel.textContent = rupiah(normalizedPrice);
        }

        if (manualInput && document.activeElement !== manualInput) {
            manualInput.value = normalizedPrice > 0 ? normalizedPrice.toLocaleString('id-ID') : '';
        }

        if (selectedCard) {
            const selectedPriceLabel = selectedCard.querySelector('.selected-price-label');
            const selectedPriceInput = selectedCard.querySelector('.selected-price-input');

            if (selectedPriceLabel) {
                selectedPriceLabel.textContent = rupiah(normalizedPrice);
            }

            if (selectedPriceInput && document.activeElement !== selectedPriceInput) {
                selectedPriceInput.value = normalizedPrice > 0 ? normalizedPrice.toLocaleString('id-ID') : '';
            }
        }

        if (sourceText !== null) {
            row.dataset.priceSource = sourceText;
        }

        calculateRow(row);
    }

    function syncPriceModeUi(row) {
        const manualMode = isManualPriceRow(row);
        const autoToggle = row.querySelector('.cart-auto-price-toggle');
        const manualInput = row.querySelector('.cart-price-manual-input');
        const editButton = row.querySelector('.cart-edit-price-button');
        const sourceLabel = row.querySelector('.cart-price-source-label');
        const manualFlag = row.querySelector('.cart-manual-price-flag');

        if (manualFlag) {
            manualFlag.value = manualMode ? '1' : '0';
        }

        if (autoToggle) {
            autoToggle.checked = !manualMode;
        }

        if (manualInput) {
            manualInput.classList.toggle('hidden', !manualMode);
            manualInput.readOnly = !manualMode;
        }

        if (editButton) {
            editButton.classList.toggle('text-primary', manualMode);
            editButton.classList.toggle('text-on-surface-variant', !manualMode);
        }

        if (sourceLabel) {
            sourceLabel.textContent = manualMode ? 'Harga manual transaksi' : (row.dataset.priceSource || 'Harga otomatis');
            sourceLabel.classList.toggle('text-primary', manualMode);
        }
    }

    async function setRowAutoPriceMode(row, autoMode) {
        row.dataset.manualPrice = autoMode ? '0' : '1';
        syncPriceModeUi(row);

        if (autoMode) {
            await fetchPriceForRow(row);
        } else {
            const currentPrice = parseCurrency(row.querySelector('.cart-price-input')?.value || 0);
            setRowPrice(row, currentPrice, 'Harga manual transaksi');
            row.querySelector('.cart-price-manual-input')?.focus();
        }

        renderSelectedProducts();
    }

    function bindRowPriceControls(row) {
        const autoToggle = row.querySelector('.cart-auto-price-toggle');
        const editButton = row.querySelector('.cart-edit-price-button');
        const manualInput = row.querySelector('.cart-price-manual-input');

        if (autoToggle) {
            autoToggle.addEventListener('change', function() {
                setRowAutoPriceMode(row, autoToggle.checked);
            });
        }

        if (editButton) {
            editButton.addEventListener('click', function() {
                setRowAutoPriceMode(row, false);
            });
        }

        if (manualInput) {
            manualInput.addEventListener('input', function() {
                row.dataset.manualPrice = '1';
                setRowPrice(row, parseCurrency(manualInput.value), 'Harga manual transaksi');
                syncPriceModeUi(row);
            });

            manualInput.addEventListener('blur', function() {
                manualInput.value = formatCurrencyInput(manualInput.value);
            });
        }

        syncPriceModeUi(row);
    }

    function escapeHtml(value) {
        return String(value ?? '').replace(/[&<>"']/g, function(character) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            } [character];
        });
    }

    function switchCustomerType(type, button) {
        const container = document.getElementById('customer-type-toggle');

        container.querySelectorAll('button').forEach(function(item) {
            item.className =
                'flex-1 py-2 font-label text-label-md rounded transition-all text-on-surface-variant hover:bg-surface-container-highest';
        });

        button.className =
            'flex-1 py-2 font-label text-label-md rounded transition-all bg-primary text-on-primary';

        document.getElementById('tipe_pelanggan_input').value = type;

        document.getElementById('field-user').classList.add('hidden');
        document.getElementById('field-toko').classList.add('hidden');
        document.getElementById('field-sales').classList.add('hidden');

        if (type === 'USER') {
            document.getElementById('field-user').classList.remove('hidden');
        } else if (type === 'TOKO') {
            document.getElementById('field-toko').classList.remove('hidden');
        } else if (type === 'SALES') {
            document.getElementById('field-sales').classList.remove('hidden');
        }

        updateMasterPriceOption();
        refreshCartPrices();
    }

    function switchPayMethod(method) {
        const cashButton = document.getElementById('pay-cash');
        const tempoButton = document.getElementById('pay-tempo');
        const dueDateContainer = document.getElementById('due-date-container');
        const dueDateInput = document.getElementById('jatuh_tempo_input');

        document.getElementById('metode_bayar_input').value = method;

        const activeClasses =
            'py-2.5 rounded border-2 border-primary bg-primary-container/20 text-primary font-label text-label-md';
        const inactiveClasses =
            'py-2.5 rounded border border-outline-variant text-on-surface-variant font-label text-label-md';

        if (method === 'CASH') {
            cashButton.className = activeClasses;
            tempoButton.className = inactiveClasses;
            dueDateContainer.classList.add('hidden');
            dueDateInput.removeAttribute('required');
            dueDateInput.value = '';
        } else {
            tempoButton.className = activeClasses;
            cashButton.className = inactiveClasses;
            dueDateContainer.classList.remove('hidden');
            dueDateInput.setAttribute('required', 'required');
        }
    }

    function getActiveTargetId() {
        const type = document.getElementById('tipe_pelanggan_input').value;

        if (type === 'TOKO') {
            return document.getElementById('customer_id_toko_select').value || '';
        }

        if (type === 'SALES') {
            return document.getElementById('sales_id_select').value || '';
        }

        return '';
    }

    function updateMasterPriceOption() {
        const type = document.getElementById('tipe_pelanggan_input')?.value || 'USER';
        const checkbox = document.getElementById('save_price_to_master');
        const wrapper = document.getElementById('save-master-price-wrapper');
        const help = document.getElementById('save-master-price-help');
        const targetId = getActiveTargetId();
        const canSave = (type === 'TOKO' || type === 'SALES') && String(targetId || '').trim() !== '';

        if (!checkbox || !wrapper) {
            return;
        }

        wrapper.classList.toggle('hidden', type === 'USER');
        wrapper.classList.toggle('flex', type !== 'USER');
        checkbox.disabled = !canSave;

        if (!canSave) {
            checkbox.checked = false;
        }

        if (help) {
            if (type === 'TOKO') {
                help.textContent = canSave ?
                    '' :
                    '';
            } else if (type === 'SALES') {
                help.textContent = canSave ?
                    '' :
                    '';
            } else {
                help.textContent = 'Aktif untuk kategori TOKO atau SALES setelah target dipilih.';
            }
        }
    }

    async function searchProducts(keyword) {
        const catalogRows = document.getElementById('productCatalogRows');
        const cleanKw = String(keyword || '').trim();

        catalogRows.innerHTML = `
        <tr>
            <td colspan="5" class="px-md py-xl text-center font-body text-body-md font-normal text-on-surface-variant">
                Memuat katalog produk...
            </td>
        </tr>
    `;

        try {
            const url = new URL(searchProductsUrl, window.location.origin);
            url.searchParams.set('q', cleanKw);
            const response = await fetch(url.toString(), {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const payload = await response.json();

            if (!response.ok) {
                throw new Error(payload.message || 'Gagal memuat produk.');
            }

            latestCatalogProducts = payload.data || [];
            renderProductCatalog(latestCatalogProducts);
        } catch (error) {
            catalogRows.innerHTML = `
            <tr>
                <td colspan="5" class="px-md py-xl text-center font-body text-body-md font-normal text-on-surface">
                    ${escapeHtml(error.message || 'Gagal memuat katalog produk.')}
                </td>
            </tr>
        `;
        }
    }

    function getCartRow(code) {
        return document.querySelector(
            `#cart-rows tr[data-kode-barang="${CSS.escape(String(code))}"]`
        );
    }

    function renderProductCatalog(products) {
        const catalogRows = document.getElementById('productCatalogRows');

        if (!products.length) {
            catalogRows.innerHTML = `
            <tr>
                <td colspan="5" class="px-md py-xl text-center font-body text-body-md font-normal text-on-surface-variant">
                    Produk tidak ditemukan.
                </td>
            </tr>
        `;
            return;
        }

        catalogRows.innerHTML = products.map(function(product) {
            const row = getCartRow(product.kode_barang);
            const selected = Boolean(row);
            const cartPrice = row ?
                Number(row.querySelector('.cart-price-input')?.value || 0) :
                0;
            const normalPrice = Number(product.harga_jual_normal || 0);
            const displayPrice = cartPrice > 0 ? cartPrice : normalPrice;
            const priceNote = cartPrice > 0 ? 'Harga transaksi' : 'Harga jual normal';
            const stock = Number(product.sisa_stok || 0);
            const outOfStock = stock <= 0;

            return `
            <tr class="group transition-colors hover:bg-surface-container-low">
                <td class="px-md py-md font-body text-body-md font-normal text-on-surface">
                    <div class="font-semibold text-on-surface">
                        ${escapeHtml(product.nama_barang)}
                    </div>
                    <div class="text-label-sm text-on-surface-variant flex flex-wrap items-center gap-1.5 mt-0.5">
                        <span>SKU: ${escapeHtml(product.kode_barang)}</span>
                        <span class="text-[11px] font-bold text-error">
                            HPP: ${rupiah(product.harga_beli_terakhir || 0)}
                        </span>
                    </div>
                </td>

                <td class="px-md py-md font-body text-body-md font-normal text-on-surface">
                    <span class="rounded-sm bg-surface-container-high px-sm py-1 text-label-md font-bold text-on-surface-variant">
                        ${escapeHtml(product.satuan || 'Unit')}
                    </span>
                </td>

                <td class="px-md py-md text-right font-body text-body-md font-normal text-on-surface">
                    <span class="font-semibold ${outOfStock ? 'text-error' : 'text-primary'}">
                        ${outOfStock ? '0' : stock.toLocaleString('id-ID')}
                    </span>
                    ${outOfStock
                        ? `<div>
                        </div>`
                        : ''}
                </td>

                <td class="px-md py-md text-right font-body text-body-md font-normal text-on-surface">
                    <div class="font-semibold text-on-surface">
                        ${displayPrice > 0 ? rupiah(displayPrice) : '-'}
                    </div>
                    <div class="text-label-sm text-on-surface-variant">${priceNote}</div>
                </td>

                <td class="px-md py-md text-center font-body text-body-md font-normal text-on-surface">
                    <button
                        type="button"
                        data-code="${escapeHtml(product.kode_barang)}"
                        data-out-of-stock="${outOfStock ? '1' : '0'}"
                        aria-disabled="${outOfStock ? 'true' : 'false'}"
                        class="catalog-add-button mx-auto inline-flex items-center gap-xs rounded border px-md py-sm text-label-md font-bold transition-all ${
                            outOfStock
                                ? 'cursor-not-allowed border-error/30 bg-error/10 text-error opacity-70'
                                : selected
                                    ? 'border-primary bg-primary/10 text-primary'
                                    : 'border-outline-variant bg-white text-on-surface hover:border-primary hover:bg-primary hover:text-on-primary'
                        }"
                    >
                        <span class="material-symbols-outlined text-[18px]">
                            ${outOfStock ? 'block' : selected ? 'check' : 'add'}
                        </span>
                        ${outOfStock ? 'Habis' : selected ? 'Dipilih' : 'Tambah'}
                    </button>
                </td>
            </tr>
        `;
        }).join('');

        catalogRows.querySelectorAll('.catalog-add-button').forEach(function(button) {
            button.addEventListener('click', async function() {
                const code = button.dataset.code;
                const product = latestCatalogProducts.find(function(item) {
                    return String(item.kode_barang) === String(code);
                });

                if (!product) {
                    return;
                }

                if (button.dataset.outOfStock === '1' || Number(product.sisa_stok || 0) <= 0) {
                    alert('Produk ini habis.');
                    return;
                }

                await addRow(product);
                renderProductCatalog(latestCatalogProducts);
                renderSelectedProducts();
            });
        });
    }

    async function addRow(product) {
        if (Number(product.sisa_stok || 0) <= 0) {
            alert('Produk ini habis.');
            return;
        }

        const existingRow = getCartRow(product.kode_barang);

        if (existingRow) {
            const quantityInput = existingRow.querySelector('.cart-qty');
            const currentQuantity = Number(quantityInput.value || 0);
            const stock = Number(existingRow.dataset.stock || product.sisa_stok || 0);

            if (stock > 0 && currentQuantity >= stock) {
                alert('Jumlah barang sudah mencapai stok yang tersedia.');
                return;
            }

            quantityInput.value = String(currentQuantity + 1);
            calculateRow(existingRow);
            renderSelectedProducts();
            return;
        }

        cartIndex += 1;

        const tbody = document.getElementById('cart-rows');
        const row = document.createElement('tr');

        row.className = 'transition-colors hover:bg-surface-container-low';
        row.dataset.kodeBarang = product.kode_barang;
        row.dataset.namaBarang = product.nama_barang;
        row.dataset.satuan = product.satuan || 'Unit';
        row.dataset.stock = Number(product.sisa_stok || 0);
        row.dataset.hargaBeli = Number(product.harga_beli_terakhir || 0);

        row.innerHTML = `
        <td class="cart-no px-md py-3 text-center font-body text-body-md font-normal text-on-surface-variant">
            ${cartIndex}
        </td>

        <td class="px-md py-3 font-body text-body-md font-normal text-on-surface">
            <input type="hidden" form="posForm" name="kode_barang[]" value="${escapeHtml(product.kode_barang)}">

            <div class="font-semibold text-on-surface">
                ${escapeHtml(product.nama_barang)}
            </div>

            <div class="text-label-sm text-on-surface-variant flex flex-wrap items-center gap-1.5 mt-0.5">
                <span>${escapeHtml(product.kode_barang)} · Stok <span class="row-stock">${Number(product.sisa_stok || 0)}</span></span>
                <span class="text-[11px] font-bold text-error">
                    HPP: ${rupiah(product.harga_beli_terakhir || 0)}
                </span>
            </div>
        </td>

        <td class="px-md py-3 text-center font-body text-body-md font-normal text-on-surface">
            <input
                type="hidden"
                form="posForm"
                name="qty[]"
                value="1"
                class="cart-qty"
            >
            <span class="cart-qty-label hidden">1</span>
            <div class="inline-flex items-center gap-1 rounded border border-outline-variant bg-surface-container-lowest p-0.5">
                <button
                    type="button"
                    class="cart-qty-minus inline-flex h-7 w-7 items-center justify-center rounded text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary"
                    aria-label="Kurangi jumlah"
                    title="Kurangi jumlah"
                >
                    <span class="material-symbols-outlined text-[16px]">remove</span>
                </button>
                <input
                    type="text"
                    inputmode="decimal"
                    class="cart-qty-visible h-7 w-14 rounded border border-outline-variant bg-transparent px-1 text-center font-label text-label-md text-on-surface tabular-nums outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                    value="1"
                    max="${Number(product.sisa_stok || 0)}"
                    title="Maksimal ${Number(product.sisa_stok || 0).toLocaleString('id-ID')}"
                    aria-label="Jumlah barang"
                >
                <button
                    type="button"
                    class="cart-qty-plus inline-flex h-7 w-7 items-center justify-center rounded text-on-surface-variant transition-colors hover:bg-surface-container hover:text-primary"
                    aria-label="Tambah jumlah"
                    title="Tambah jumlah"
                >
                    <span class="material-symbols-outlined text-[16px]">add</span>
                </button>
            </div>
        </td>

        <td class="row-unit px-md py-3 text-center font-body text-body-md font-normal text-on-surface-variant">
            ${escapeHtml(product.satuan || 'Unit')}
        </td>

        <td class="px-md py-3 text-right font-body text-body-md font-normal text-on-surface">
            <input type="hidden" form="posForm" name="harga_jual[]" class="cart-price-input" value="0">
            <input type="hidden" form="posForm" name="is_manual_price[]" class="cart-manual-price-flag" value="0">
            <div class="flex flex-col items-end gap-1">
                <div class="flex items-center justify-end gap-2">
                    <span class="cart-price-label font-semibold text-primary">Rp 0</span>
                    <button
                        type="button"
                        class="cart-edit-price-button inline-flex h-7 w-7 items-center justify-center rounded-sm text-on-surface-variant transition-colors hover:bg-primary/10 hover:text-primary"
                        title="Edit harga transaksi"
                    >
                        <span class="material-symbols-outlined text-[18px]">edit</span>
                    </button>
                </div>
                <label class="flex items-center gap-1 text-[10px] font-bold uppercase tracking-wide text-on-surface-variant">
                    <input type="checkbox" class="cart-auto-price-toggle h-3.5 w-3.5 rounded border-outline-variant text-primary" checked>
                    Otomatis
                </label>
                <input
                    type="text"
                    inputmode="numeric"
                    class="cart-price-manual-input hidden h-9 w-32 rounded border border-outline-variant bg-white px-3 text-right text-body-md font-semibold text-on-surface outline-none focus:border-primary focus:ring-4 focus:ring-primary/10"
                    placeholder="0"
                >
                <div class="cart-price-source-label text-[10px] text-on-surface-variant">Harga otomatis</div>
            </div>
        </td>

        <td class="px-md py-3 text-right font-body text-body-md font-normal text-on-surface">
            <input type="hidden" form="posForm" name="subtotal[]" class="cart-subtotal-input" value="0">
            <span class="cart-subtotal-label font-bold text-on-surface">Rp 0</span>
        </td>

        <td class="px-md py-3 text-center font-body text-body-md font-normal text-on-surface">
            <button
                type="button"
                class="inline-flex h-8 w-8 items-center justify-center rounded-sm text-error transition-colors hover:bg-error/10"
                aria-label="Hapus barang"
                title="Hapus barang"
            >
                <span class="material-symbols-outlined text-[19px]">delete</span>
            </button>
        </td>
    `;

        tbody.appendChild(row);
        bindRowPriceControls(row);
        bindCartQtyControls(row);

        row.querySelector('button[aria-label="Hapus barang"]').addEventListener('click', function() {
            removeCartRow(this);
            renderProductCatalog(latestCatalogProducts);
            renderSelectedProducts();
        });

        await fetchPriceForRow(row);
        calculateRow(row);
        renumberCartRows();
        renderSelectedProducts();
    }

    function removeCartRow(button) {
        button.closest('tr')?.remove();
        renumberCartRows();
        calculateGrandTotal();
        renderSelectedProducts();
    }

    function renumberCartRows() {
        document.querySelectorAll('#cart-rows tr').forEach(function(row, index) {
            const numberCell = row.querySelector('.cart-no');

            if (numberCell) {
                numberCell.textContent = String(index + 1);
            }
        });

        cartIndex = document.querySelectorAll('#cart-rows tr').length;
    }

    async function fetchPriceForRow(row) {
        if (isManualPriceRow(row)) {
            calculateRow(row);
            return;
        }

        const code = row.dataset.kodeBarang;
        const type = document.getElementById('tipe_pelanggan_input').value;
        const targetId = getActiveTargetId();
        const url = new URL(getPriceUrl, window.location.origin);

        url.searchParams.set('kode_barang', code);
        url.searchParams.set('tipe_pelanggan', type);

        if (targetId) {
            url.searchParams.set('target_id', targetId);
        }

        try {
            const response = await fetch(url.toString(), {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const payload = await response.json();

            if (!response.ok || !payload.success) {
                throw new Error(payload.message || 'Harga barang tidak ditemukan.');
            }

            const sourceText = payload.sumber_harga ?
                String(payload.sumber_harga).replace(/_/g, ' ') :
                'Harga otomatis';

            setRowPrice(row, Number(payload.harga_jual || 0), sourceText);
            row.querySelector('.row-stock').textContent = Number(payload.sisa_stok || 0);
            row.querySelector('.row-unit').textContent = payload.satuan || '-';

            row.dataset.stock = Number(payload.sisa_stok || 0);
            row.dataset.satuan = payload.satuan || '-';
            row.dataset.priceSource = sourceText;
            syncPriceModeUi(row);

            const quantityInput = row.querySelector('.cart-qty');
            quantityInput.max = String(Number(payload.sisa_stok || 0));

            const visibleQuantityInput = row.querySelector('.cart-qty-visible');

            if (visibleQuantityInput) {
                visibleQuantityInput.max = String(Number(payload.sisa_stok || 0));
                visibleQuantityInput.title = `Maksimal ${Number(payload.sisa_stok || 0).toLocaleString('id-ID')}`;
            }

            calculateRow(row);
        } catch (error) {
            setRowPrice(row, 0, 'Harga otomatis gagal');
            alert(error.message || 'Gagal mengambil harga barang.');
        }
    }
    async function refreshCartPrices() {
        const rows = document.querySelectorAll('#cart-rows tr');

        for (const row of rows) {
            if (!isManualPriceRow(row)) {
                await fetchPriceForRow(row);
            } else {
                calculateRow(row);
            }
        }

        calculateGrandTotal();
        renderSelectedProducts();
        renderProductCatalog(latestCatalogProducts);
    }

    function formatCartQty(quantity) {
        return Number(quantity || 0).toLocaleString('id-ID', {
            maximumFractionDigits: 3
        });
    }

    function normalizeCartQuantity(row, rawValue) {
        const stock = Number(row.dataset.stock || 0);
        let quantity = Number.parseFloat(String(rawValue ?? '').replace(',', '.'));

        if (!Number.isFinite(quantity) || quantity <= 0) {
            quantity = 1;
        }

        if (stock > 0 && quantity > stock) {
            quantity = stock;
        }

        return quantity;
    }

    function setCartQuantity(row, rawValue) {
        const quantity = normalizeCartQuantity(row, rawValue);
        const hiddenInput = row.querySelector('.cart-qty');
        const visibleInput = row.querySelector('.cart-qty-visible');

        if (hiddenInput) {
            hiddenInput.value = String(quantity);
        }

        if (visibleInput && document.activeElement !== visibleInput) {
            visibleInput.value = formatCartQty(quantity);
        }

        calculateRow(row);
        renderSelectedProducts();
    }

    function bindCartQtyControls(row) {
        const visibleInput = row.querySelector('.cart-qty-visible');
        const minusButton = row.querySelector('.cart-qty-minus');
        const plusButton = row.querySelector('.cart-qty-plus');
        const hiddenInput = row.querySelector('.cart-qty');

        visibleInput?.addEventListener('input', function() {
            setCartQuantity(row, this.value);
        });

        visibleInput?.addEventListener('change', function() {
            const stock = Number(row.dataset.stock || 0);
            const raw = Number.parseFloat(String(this.value || '').replace(',', '.'));

            if (stock > 0 && Number.isFinite(raw) && raw > stock) {
                alert(`Jumlah tidak boleh melebihi stok yang tersedia (${formatCartQty(stock)}).`);
            }

            setCartQuantity(row, this.value);
            this.value = formatCartQty(hiddenInput?.value || 1);
        });

        visibleInput?.addEventListener('blur', function() {
            this.value = formatCartQty(hiddenInput?.value || 1);
        });

        minusButton?.addEventListener('click', function() {
            const current = Number(hiddenInput?.value || 1);

            if (current <= 1) {
                return;
            }

            setCartQuantity(row, current - 1);
        });

        plusButton?.addEventListener('click', function() {
            const current = Number(hiddenInput?.value || 1);
            const stock = Number(row.dataset.stock || 0);

            if (stock > 0 && current >= stock) {
                alert('Jumlah barang sudah mencapai stok yang tersedia.');
                return;
            }

            setCartQuantity(row, current + 1);
        });
    }

    function calculateRow(row) {
        const quantity = Number(row.querySelector('.cart-qty')?.value || 0);
        const price = Number(row.querySelector('.cart-price-input')?.value || 0);
        const subtotal = Math.round(quantity * price);

        row.querySelector('.cart-qty-label').textContent =
            quantity.toLocaleString('id-ID', {
                maximumFractionDigits: 3
            });

        const visibleQtyInput = row.querySelector('.cart-qty-visible');

        if (visibleQtyInput && document.activeElement !== visibleQtyInput) {
            visibleQtyInput.value = formatCartQty(quantity);
        }

        row.querySelector('.cart-subtotal-input').value = subtotal;
        row.querySelector('.cart-subtotal-label').textContent = rupiah(subtotal);

        const selectedCard = document.querySelector(
            `.selected-product-card[data-code="${CSS.escape(String(row.dataset.kodeBarang))}"]`
        );

        if (selectedCard) {
            const selectedSubtotal = selectedCard.querySelector('.selected-subtotal');

            if (selectedSubtotal) {
                selectedSubtotal.textContent = rupiah(subtotal);
            }
        }

        calculateGrandTotal();
    }

    function calculateGrandTotal() {
        let total = 0;

        document.querySelectorAll('.cart-subtotal-input').forEach(function(input) {
            total += Number(input.value || 0);
        });

        document.getElementById('grand-total').textContent = rupiah(total);

        const modalTotal = document.getElementById('selectionGrandTotal');

        if (modalTotal) {
            modalTotal.textContent = rupiah(total);
        }

        return total;
    }

    function renderSelectedProducts() {
        const list = document.getElementById('selectedProductList');
        const countBadge = document.getElementById('selectedProductCount');
        const rows = Array.from(document.querySelectorAll('#cart-rows tr'));

        countBadge.textContent = `${rows.length} Item`;

        if (!rows.length) {
            list.innerHTML = `
            <div class="flex h-full min-h-52 flex-col items-center justify-center rounded-md border-2 border-dashed border-outline-variant/60 p-xl text-center text-on-surface-variant">
                <span class="material-symbols-outlined mb-sm text-4xl">add_shopping_cart</span>
                <p class="font-bold">Belum ada produk dipilih</p>
                <p class="mt-1 text-label-sm">Klik tombol Tambah pada katalog produk.</p>
            </div>
        `;

            calculateGrandTotal();
            return;
        }

        list.innerHTML = rows.map(function(row) {
            const code = row.dataset.kodeBarang;
            const name = row.dataset.namaBarang;
            const unit = row.dataset.satuan || 'Unit';
            const stock = Number(row.dataset.stock || 0);
            const quantity = Number(row.querySelector('.cart-qty')?.value || 1);
            const price = Number(row.querySelector('.cart-price-input')?.value || 0);
            const manualPrice = isManualPriceRow(row);
            const subtotal = Number(row.querySelector('.cart-subtotal-input')?.value || 0);

            return `
            <article
                class="selected-product-card relative flex flex-col gap-md rounded-md border border-outline-variant bg-white p-md shadow-sm"
                data-code="${escapeHtml(code)}"
            >
                <div class="flex items-start justify-between gap-md">
                    <div class="min-w-0 pr-xl">
                        <h5 class="font-semibold text-on-surface">
                            ${escapeHtml(name)}
                        </h5>
                        <div class="text-label-sm text-on-surface-variant flex flex-wrap items-center gap-1.5 mt-0.5">
                            <span>SKU: ${escapeHtml(code)}</span>
                            <span class="text-[11px] font-bold text-error">
                                HPP: ${rupiah(row?.dataset?.hargaBeli || 0)}
                            </span>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="selected-remove-button absolute right-md top-md text-on-surface-variant transition-colors hover:text-error"
                        data-code="${escapeHtml(code)}"
                        aria-label="Hapus produk"
                    >
                        <span class="material-symbols-outlined">delete</span>
                    </button>
                </div>

                <div class="flex items-end justify-between gap-md">
                    <div class="min-w-0 flex-1">
                        <label class="mb-1 block text-label-md font-bold text-on-surface-variant">
                            Quantity
                        </label>

                        <div class="flex">
                            <input
                                type="number"
                                step="any"
                                min="0.001"
                                max="${stock}"
                                value="${quantity}"
                                data-code="${escapeHtml(code)}"
                                class="selected-qty-input h-10 min-w-0 flex-1 rounded-l-lg border border-outline-variant px-md text-body-md font-semibold text-on-surface outline-none focus:border-primary focus:ring-4 focus:ring-primary/10"
                            >

                            <span class="rounded-r-lg border border-l-0 border-outline-variant bg-surface-container-high px-md py-sm text-label-md font-bold text-on-surface-variant">
                                ${escapeHtml(unit)}
                            </span>
                        </div>

                        <p class="mt-1 text-label-sm text-on-surface-variant">
                            Stok tersedia: ${stock.toLocaleString('id-ID')}
                        </p>
                    </div>

                    <div class="shrink-0 text-right">
                        <div class="text-label-md text-on-surface-variant">Harga Satuan</div>
                        <div class="selected-price-label font-bold text-primary">
                            ${rupiah(price)}
                        </div>
                        <label class="mt-1 flex items-center justify-end gap-1 text-[10px] font-bold uppercase tracking-wide text-on-surface-variant">
                            <input type="checkbox" class="selected-auto-price-toggle h-3.5 w-3.5 rounded border-outline-variant text-primary" data-code="${escapeHtml(code)}" ${manualPrice ? '' : 'checked'}>
                            Otomatis
                        </label>
                        <input
                            type="text"
                            inputmode="numeric"
                            data-code="${escapeHtml(code)}"
                            value="${price > 0 ? price.toLocaleString('id-ID') : ''}"
                            class="selected-price-input mt-1 h-9 w-32 rounded border border-outline-variant px-3 text-right text-body-md font-semibold outline-none focus:border-primary focus:ring-4 focus:ring-primary/10 ${manualPrice ? '' : 'hidden'}"
                            placeholder="0"
                        >
                        <div class="mt-2 text-label-md text-on-surface-variant">Subtotal</div>
                        <div class="selected-subtotal font-headline-md text-headline-md font-bold text-primary">
                            ${rupiah(subtotal)}
                        </div>
                    </div>
                </div>
            </article>
        `;
        }).join('');

        list.querySelectorAll('.selected-qty-input').forEach(function(input) {
            function applyQuantity(normalizeEmpty = false) {
                const row = getCartRow(input.dataset.code);

                if (!row) {
                    return;
                }

                if (input.value === '' && !normalizeEmpty) {
                    return;
                }

                const stock = Number(row.dataset.stock || 0);
                let valStr = String(input.value || '').replace(',', '.');
                let quantity = Number.parseFloat(valStr);

                if (!Number.isFinite(quantity) || quantity <= 0) {
                    if (normalizeEmpty) {
                        quantity = 1;
                    } else {
                        return;
                    }
                }

                if (stock > 0 && quantity > stock) {
                    quantity = stock;
                }

                if (normalizeEmpty) {
                    input.value = String(quantity);
                }
                row.querySelector('.cart-qty').value = String(quantity);
                calculateRow(row);
            }

            input.addEventListener('input', function() {
                applyQuantity(false);
            });

            input.addEventListener('change', function() {
                applyQuantity(true);
            });

            input.addEventListener('blur', function() {
                applyQuantity(true);
            });
        });

        list.querySelectorAll('.selected-auto-price-toggle').forEach(function(toggle) {
            toggle.addEventListener('change', function() {
                const row = getCartRow(toggle.dataset.code);

                if (row) {
                    setRowAutoPriceMode(row, toggle.checked);
                }
            });
        });

        list.querySelectorAll('.selected-price-input').forEach(function(input) {
            input.addEventListener('input', function() {
                const row = getCartRow(input.dataset.code);

                if (row) {
                    row.dataset.manualPrice = '1';
                    setRowPrice(row, parseCurrency(input.value), 'Harga manual transaksi');
                    syncPriceModeUi(row);
                }
            });

            input.addEventListener('blur', function() {
                input.value = formatCurrencyInput(input.value);
            });
        });

        list.querySelectorAll('.selected-remove-button').forEach(function(button) {
            button.addEventListener('click', function() {
                const row = getCartRow(button.dataset.code);

                if (row) {
                    row.remove();
                    renumberCartRows();
                    calculateGrandTotal();
                    renderSelectedProducts();
                    renderProductCatalog(latestCatalogProducts);
                }
            });
        });

        calculateGrandTotal();
    }

    function escapeAttr(value) {
        return escapeHtml(value).replace(/`/g, '&#096;');
    }

    const posCustomers = @json($customers);
    const posSalesPeople = @json($salesPeople);

    function initPosSearchableSelects() {
        function setupAutocomplete(containerClass, inputId, hiddenId, listId, data, nameKey, codeKey, emptyText) {
            const input = document.getElementById(inputId);
            const hidden = document.getElementById(hiddenId);
            const list = document.getElementById(listId);
            if (!input || !hidden || !list) return;

            function renderList(query = '') {
                const q = String(query || '').toLowerCase().trim();
                const rawData = Array.isArray(data) ? data : [];
                const selectedName = String(input.dataset.selectedName || '').toLowerCase().trim();

                let filtered;
                if (!q || (selectedName && q === selectedName)) {
                    filtered = rawData;
                } else {
                    filtered = rawData.filter(item => {
                        const name = String(item[nameKey] || '').toLowerCase();
                        const code = String(item[codeKey] || '').toLowerCase();
                        return name.includes(q) || code.includes(q);
                    });
                }

                if (!filtered.length) {
                    list.innerHTML = `<div class="px-4 py-3 font-body text-body-sm text-on-surface-variant">${emptyText}</div>`;
                    list.classList.remove('hidden');
                    return;
                }

                list.innerHTML = filtered.map(item => `
                <button type="button" class="block w-full px-4 py-2.5 text-left hover:bg-surface-container-low cursor-pointer border-b border-outline-variant/30 transition-colors" data-id="${item.id}" data-name="${escapeAttr(item[nameKey] || '')}">
                    <div class="font-label text-label-md text-on-surface">${escapeHtml(item[nameKey] || '')}</div>
                </button>
            `).join('');
                list.classList.remove('hidden');
            }

            input.addEventListener('focus', () => {
                try {
                    input.select();
                } catch (e) {}
                renderList('');
            });

            input.addEventListener('click', () => {
                renderList('');
            });

            input.addEventListener('input', (e) => {
                hidden.value = '';
                input.dataset.selectedName = '';
                hidden.dispatchEvent(new Event('change'));
                renderList(e.target.value);
            });

            list.addEventListener('click', (e) => {
                const btn = e.target.closest('[data-id]');
                if (!btn) return;
                hidden.value = btn.dataset.id;
                input.value = btn.dataset.name;
                input.dataset.selectedName = btn.dataset.name;
                list.classList.add('hidden');
                hidden.dispatchEvent(new Event('change'));
            });

            document.addEventListener('click', (e) => {
                if (!e.target.closest('.' + containerClass)) {
                    list.classList.add('hidden');
                }
            });
        }

        setupAutocomplete('dropdown-container-toko', 'toko_search_input', 'customer_id_toko_select', 'toko_dropdown_list', posCustomers, 'nama_pelanggan', 'kode_cuts', 'Toko tidak ditemukan');
        setupAutocomplete('dropdown-container-sales-toko', 'sales_toko_search_input', 'customer_id_sales_select', 'sales_toko_dropdown_list', posCustomers, 'nama_pelanggan', 'kode_cuts', 'Toko tidak ditemukan');
        setupAutocomplete('dropdown-container-salesperson', 'salesperson_search_input', 'sales_id_select', 'salesperson_dropdown_list', posSalesPeople, 'nama_sales', 'kode_sales', 'Sales tidak ditemukan');
    }

    function getCustomerDisplayName() {
        const type = document.getElementById('tipe_pelanggan_input').value;

        if (type === 'USER') {
            return document.getElementById('nama_pelanggan_manual').value || 'User Umum';
        }

        if (type === 'TOKO') {
            return document.getElementById('toko_search_input').value || 'Toko belum dipilih';
        }

        const customerName = document.getElementById('sales_toko_search_input').value || 'Target toko';
        const salesName = document.getElementById('salesperson_search_input').value || 'Sales';

        return customerName + ' / ' + salesName;
    }

    function showConfirmSubmitModal() {
        const itemCount = document.querySelectorAll('#cart-rows tr').length;
        const total = calculateGrandTotal();
        const payMethod = document.getElementById('metode_bayar_input').value;
        const customerName = getCustomerDisplayName();

        document.getElementById('confirmSummaryText').textContent =
            `Simpan transaksi untuk ${customerName}, jumlah item ${itemCount}, metode bayar ${payMethod}, dengan total ${rupiah(total)}? Setelah disimpan, stok barang akan langsung diperbarui.`;

        const modal = document.getElementById('confirmSubmitModal');
        modal.hidden = false;
    }

    function hideConfirmSubmitModal() {
        const modal = document.getElementById('confirmSubmitModal');
        modal.hidden = true;
    }

    document.addEventListener('DOMContentLoaded', function() {
        initPosSearchableSelects();
        const productCatalogSearch = document.getElementById('productCatalogSearch');
        const form = document.getElementById('posForm');
        const executeButton = document.getElementById('executeSubmitBtn');

        productCatalogSearch?.addEventListener('input', function(event) {
            window.clearTimeout(searchTimer);

            searchTimer = window.setTimeout(function() {
                searchProducts(event.target.value);
            }, 250);
        });

        function handlePricingTargetChange() {
            updateMasterPriceOption();
            refreshCartPrices();
        }

        document.getElementById('customer_id_toko_select')
            ?.addEventListener('change', handlePricingTargetChange);

        document.getElementById('customer_id_sales_select')
            ?.addEventListener('change', handlePricingTargetChange);

        document.getElementById('sales_id_select')
            ?.addEventListener('change', handlePricingTargetChange);

        updateMasterPriceOption();

        form?.addEventListener('submit', function(event) {
            if (allowFinalSubmit) {
                return;
            }

            event.preventDefault();

            if (!document.querySelector('#cart-rows tr')) {
                alert('Keranjang belanja masih kosong. Tambahkan minimal satu barang.');
                return;
            }

            showConfirmSubmitModal();
        });

        executeButton?.addEventListener('click', function() {
            allowFinalSubmit = true;
            executeButton.disabled = true;
            executeButton.textContent = 'Menyimpan...';

            hideConfirmSubmitModal();
            form.submit();
        });

        document.addEventListener('keydown', function(event) {
            if (event.key !== 'Escape') {
                return;
            }

            const confirmModal = document.getElementById('confirmSubmitModal');

            if (confirmModal && !confirmModal.hidden) {
                hideConfirmSubmitModal();
            }
        });
    });
</script>