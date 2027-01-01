let currentProductsPage = 1;
const cardsPerPage = 20;
let totalProducts = 0;
let selectedProducts = [];

window.showProductSelectModal = async () => {

    document.getElementById("modalProductSelect").style.display = 'flex';
    document.querySelector("#modalProductSelect .modal").style.display = 'flex';
    // Сразу в поиск: продавец обычно начинает с названия (на телефоне не открываем клавиатуру сами)
    if (window.matchMedia?.('(hover: hover)').matches) {
        setTimeout(() => document.querySelector('#modalProductSelect .product-search-bar .search-input')?.focus(), 50);
    }

    updateProductListForSelectModal();
    if(document.getElementById("modalProductSelect").getAttribute("listeners-atached") != 'true'){
        attachProductSelectListeners();
        document.getElementById("modalProductSelect").setAttribute("listeners-atached", 'true');
    }

}


function productAttributesHtml(attributes) {
    return (attributes || []).map(item => `<div class="attr_row"><div class="attr_name">${item.attribute_name}:&nbsp;</div><div class="attr_value">${item.attribute_value}</div></div>`).join('');
}

/** Склады в списках выбора; выбранный раньше склад остаётся */
async function fillWarehouseSelects(selector, allTitle, selectedId = null) {
    try {
        const json = await CRMFrontend.api.post('warehouses', 'list');
        if (json.ok != '1' || !json.list) return;
        const options = `<option value="all">${allTitle}</option>` + json.list.map(item => `<option value="${item.id}">${item.name}</option>`).join('');
        document.querySelectorAll(selector).forEach(select => {
            const current = select.value || String(selectedId ?? '');
            select.innerHTML = options;
            select.value = [...select.options].some(option => option.value === current) ? current : 'all';
        });
    } catch (error) {
        console.error(error);
    }
}

async function updateProductListForSelectModal() {

    // this.showLoading(true);


    // Получаем активный таб и его категорию
    const activeTab = document.querySelector(".category-tab.active");
    const categoryId = activeTab?.dataset.category || null;

    // Получаем значение из поля поиска
    const searchInput = document.querySelector(".product-search-bar input");
    const search = searchInput?.value || "";

    //Получем значение "только в наличии"
    const inStockCheckbox = document.querySelector(".in-stock-checkbox input");
    const inStockVal = inStockCheckbox?.checked || false;

    const warehouseSelect = document.querySelector(".select-warehouse-choose-prod select");
    const wh_idVal = warehouseSelect?.value || "";

    try {
        const response = await CRMFrontend.api.list('catalog', (currentProductsPage - 1) * cardsPerPage, cardsPerPage, {
            category_id: categoryId, search, in_stock: inStockVal, warehouse_id: wh_idVal
        });

        totalProducts = response.total_num || 0; ///

        const productCards = response.list.map(product => {
            const images = Object.values(product.images || {}).map(image => image.preview || image.full || '').filter(Boolean);

            return `
                <div class="product-card" data-id="${product.id}" id="product-row-${product.id}">

                    <div class="product-image">
                        ${images.map(url => `<img class="img-product-order" src="${url}" />`).join('')}
                    </div>

                    <div class="product-info">
                        <div class="product-name">${product.name}</div>
                        <div class="product-attributes">${productAttributesHtml(product.attributes)}</div>
                    </div>

                    <div class="product-card-right-container">
                        <div class="product-card-right-container-block">
                            <div class="product-price">
                                <span class="product-sale-price">${product.price.toLocaleString()}&nbsp;<small>₴</small></span><br>
                                <span class="product-source-price">${product.source_price.toLocaleString()}&nbsp;<small>₴</small></span>
                            </div>
                            <div class="product-actions">
                                <button class="btn btn-primary add-product-btn"
                                        data-product-id="${product.id}"
                                        title="Добавить в заказ"
                                        onclick="selectProductFromPopup(${product.id}, '${product.price}', '${product.name}', '${images.join(';')}')">
                                    <span class="btn-icon">+</span>
                                    <span class="btn-text">${LANGS.get('choose')}</span>
                                </button>
                            </div>
                        </div>
                        <div class="product-details">В наличии: ${product.stock}&nbsp;шт</div>
                    </div>
                </div>
            `;
        }).join('');

        document.getElementById('productGrid').innerHTML =
            productCards || '<div class="product-not-found">Товары не найдены</div>';

        renderPagination(); ///

    } finally {
        // this.showLoading(false);
    }


}

function attachProductSelectListeners() {

    // Категории
    document.querySelectorAll('.category-tabs .category-tab').forEach(tab => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('.category-tabs .category-tab')
                .forEach(t => t.classList.remove('active'));

            tab.classList.add('active');

            updateProductListForSelectModal();
        });
    });

    // Кнопка поиска
    document.querySelector('.product-search-bar .search-btn').addEventListener('click', () => {
        currentProductsPage = 1;
        updateProductListForSelectModal();
    });

    // Кнопка в наличии
    document.querySelector('.in-stock-checkbox input').addEventListener('change', () => {
        currentProductsPage = 1;
        updateProductListForSelectModal();
    });

    document.querySelector(".select-warehouse-choose-prod select").addEventListener('change', () => {
        currentProductsPage = 1;
        updateProductListForSelectModal();
    });


    // строка поиска и кнопка очистки
    const input = document.querySelector('.product-search-bar input');
    const clearBtn = document.querySelector('.product-search-bar .clear-btn');

    if (!input || !clearBtn) return;

    // При вводе — показываем/скрываем кнопку очистки
    input.addEventListener("input", () => {
        clearBtn.style.display = input.value ? "block" : "none";
    });

    // Кнопка стереть
    clearBtn.addEventListener("click", () => {
        input.value = "";
        clearBtn.style.display = "none";
        input.focus();
        currentProductsPage = 1;
        updateProductListForSelectModal();
    });

    // Пагинация
    const paginationContainer = document.getElementById("order-products-pagination");
    if (!paginationContainer) return;

    const prevBtn = paginationContainer.querySelector(".prev-arrow");
    const nextBtn = paginationContainer.querySelector(".next-arrow");

    prevBtn.addEventListener("click", async () => {
        if (currentProductsPage > 1) {
            currentProductsPage--;
            await updateProductListForSelectModal();
        }
    });

    nextBtn.addEventListener("click", async () => {
        const totalPages = Math.ceil(totalProducts / cardsPerPage);
        if (currentProductsPage < totalPages) {
            currentProductsPage++;
            await updateProductListForSelectModal();
        }
    });


}

function renderPagination() {
    const paginationContainer = document.getElementById("order-products-pagination");
    if (!paginationContainer) return;

    const prevBtn = paginationContainer.querySelector(".prev-arrow");
    const nextBtn = paginationContainer.querySelector(".next-arrow");
    const pageIndicator = paginationContainer.querySelector(".page-indicator");

    const totalPages = Math.ceil(totalProducts / cardsPerPage);

    // Обновляем текст
    pageIndicator.innerHTML = `стр ${currentProductsPage}&nbsp;из ${totalPages}`;

    // Обновляем кнопки
    prevBtn.disabled = currentProductsPage <= 1;
    nextBtn.disabled = currentProductsPage >= totalPages;
}

window.closeProductSelectModal = async () => {

    document.getElementById("modalProductSelect").style.display = 'none';
    document.querySelector("#modalProductSelect .modal").style.display = 'none';
}

//

function selectProductFromPopup(id, price, name, imagesStr, supplier_id = null, warehouse_id = null, source_price = null) {
    // Добавление товара в DOM основного попапа заказа
    const container = document.querySelector('.products-table tbody');
    if (!container) return;

    const image = (imagesStr || '').split(';')[0];
    const quantity = 1;
    selectedProducts.push({
        id,
        name,
        price: parseFloat(price),
        source_price: parseFloat(source_price),
        quantity
    });

    CRMFrontend.api.list('catalog', 0, 1, { id }).then(({ list }) => {
        const attributes = document.querySelector(`#product-row-${id} .product-attributes-in-card`);
        if (attributes) attributes.innerHTML = productAttributesHtml(list?.[0]?.attributes);
    }).catch(console.error);

    const isSupplierRequest = currentModalType === "supplier_requests";
    const isWriteOff = currentModalType === "write_offs";
    const isOrder = !isSupplierRequest && !isWriteOff;
    
    const stepButton = (delta, title, sign) => isWriteOff ? '' :
        `<button type="button" class="quantity-btn" onclick="changeQuantity(${id}, ${delta})" title="${title}">${sign}</button>`;
    const supplierCheckbox = (title, attributes) => `
                <div class="form-group">
                    <label class="checkbox_input has-value">
                        <input class="qqq form-input green" type="checkbox" ${attributes}>
                        <div class="checkbox__check_mark"></div>
                        <div class="tit">${title}</div>
                    </label>
                </div>`;

    container.insertAdjacentHTML('beforeend', `
        <tr id="product-row-${id}">
            <td>
                <div class="product-card" data-id="${id}">

                    <input type="hidden" name='products[${id}][product_id]' value="${id}" />

                    <div class="product-image">
                        ${image ? `<img class="img-product-order" src="${image}" />` : ''}
                    </div>

                    <div class="product-info">
                        <div class="product-name">${name}</div>
                        <div class="product-attributes-in-card"></div>
                    </div>

                    <div class="product-card-right-container">
                        <div class="product-card-right-container-block">
                            ${isSupplierRequest ? `
                            <div class="input-source-price">
                                <label class="product-label">Цена закупки:</label>
                                <input type="number" class="js-product-price form-input product-price" name='products[${id}][price]' value="${price}" placeholder="Введите цену"
                                onchange="updatePaymentFields()"/>
                            </div>` : `
                            <div class="product-price">
                                <div class="product-sale-price"> ${price} &nbsp;<small>₴</small></div>
                                <div class="product-source-price"></div>
                            </div>`}
                            <div class="product-actions">
                                ${isOrder ? `
                                <div class="select-warehouse">
                                    Склад реализации
                                    <select name='products[${id}][warehouse_id]' class="dropdown-filter new-row-whSelect">
                                    <option disabled>Загрузка...</option>
                                    </select>
                                </div>` : ''}
                                <div class="quantity-control active">
                                    ${stepButton(-1, 'Уменьшить количество', '−')}
                                    <input autocomplete="off" type="number" min="0" max="100" onchange="setQuantity(${id}, this.value)" value="${quantity}" class="form-input quantity-input m-t-0" placeholder="Кол-во" name="products[${id}][quantity]">
                                    ${stepButton(1, 'Увеличить количество', '+')}
                                </div>
                            </div>
                        </div>
                        <div class="product-details"></div>
                    </div>
                </div>
            </td>
            ${isOrder ? `
            <td>
                <input type="hidden" name='orders_from_supplier[${id}][product_id]' value="${id}" />
                <input type="hidden" name='orders_from_supplier[${id}][supplier_id]' value="${supplier_id}"/>
                ${supplierCheckbox('Провести через гараж', `value="1" name="products[${id}][through_warehouse]"`)}
                ${supplierCheckbox('Заказать у поставщика', `value="${supplier_id ? '1' : '0'}" ${supplier_id ? 'checked="checked"' : ''} name="orders_from_supplier[${id}][is_orders_from_supplier]"`)}
                <div class="form-group">
                    <textarea placeholder="Введите комментарий" name="orders_from_supplier[${id}][note]" class="form-input"></textarea>
                </div>
            </td>` : ''}
        </tr>
    `);
    if (isOrder) fillWarehouseSelects('.products-table .new-row-whSelect', 'Выберите склад', warehouse_id);


    if (document.querySelector('.select-product-modal')) {
        window.closeProductSelectModal();
    }

    updatePaymentFields();

}


//// Подсчет оплаты и стоимостей

function calculateFullTotal() {

    const baseTotal = selectedProducts.reduce(
        (sum, p) => {
            const price = parseFloat(p.price) || 0;
            const quantity = parseInt(p.quantity) || 0;
            return sum + price * quantity;
        },
        0
    );
    return baseTotal;
}


function calculateFullTotalForSupplier() {

    let baseTotal = 0;

    // Находим все элементы с ценой и количеством
    const priceInputs = document.querySelectorAll('input.js-product-price');

    priceInputs.forEach((priceInput) => {
        // Найти соседний или соответствующий input количества
        const rowElement = priceInput.closest('.product-card-right-container-block');
        const quantityInput = rowElement?.querySelector('.quantity-input');

        // Получаем значения цены и количества
        const priceValue = parseFloat(priceInput.value) || 0;
        const quantityValue = parseInt(quantityInput?.value) || 1; // По умолчанию 1, если не найдено

        // Умножаем цену на количество и добавляем к общей сумме
        baseTotal += priceValue * quantityValue;

    });

    // Доп. услуги входят в итог заявки так же, как при сохранении (SupplierRequests.php)
    ['serv_assembly', 'serv_packaging', 'serv_lifting', 'serv_delivery'].forEach((name) => {
        baseTotal += parseFloat(document.querySelector(`#modalContainer input[name="${name}"]`)?.value) || 0;
    });

    // Возвращаем общую сумму
    return baseTotal;
}


function updatePaymentFields() {

    if (currentModalType === "supplier_requests") {

        // Ищем <label> вместо <input> для supplier_requests
        let totalInput = document.querySelector('label[name="total_amount_income"]');

        if (!totalInput) return;

        const total = Number(calculateFullTotalForSupplier()) || 0;
        totalInput.innerHTML = formatFooterMoney(total);
        setFooterTotal(total, 0);

    } else {

        const prepayInput = document.querySelector('input[name="prepay"]');
        const prepay2Input = document.querySelector('input[name="prepay_2"]');
        const postpayInput = document.querySelector('input[name="postpay"]');
        const postpay2Input = document.querySelector('input[name="postpay2"]');
        const discountInput = document.querySelector('input[name="discount"]');
        const totalDebt = document.querySelector('input[name="total_amount_debt"]');

        let totalInput = document.querySelector('input[name="total_amount_income"]');
        let totalInputLabel = document.querySelector('label[name="total_amount_income"]');

        if (!prepayInput || !postpayInput || !totalInput || !totalDebt) return;

        const total = Number(calculateFullTotal()) || 0;
        let prepay = parseFloat(prepayInput.value) || 0;
        let prepay2 = parseFloat(prepay2Input.value) || 0;
        let postpay = parseFloat(postpayInput.value) || 0;//Math.max(0, total - prepay);
        let postpay2 = parseFloat(postpay2Input.value) || 0;
        let discount = parseFloat(discountInput.value) || 0;
        let debt = parseFloat(total - (prepay + prepay2 + postpay + postpay2 + discount)) || 0;//долг клиента

        totalInput.value = total.toFixed(0);
        if(totalInputLabel){
            totalInputLabel.innerHTML = formatFooterMoney(total);
        }
        totalDebt.value = debt.toFixed(0);
        setFooterTotal(total, debt, prepay + prepay2 + postpay + postpay2, discount);
    }

}

// Итог и долг в нижней панели карточки (только отображение)
function formatFooterMoney(value) {
    return Math.round(value).toLocaleString('ru-RU') + '&nbsp;₴';
}

window.validateOrderPaymentDates = (form, showErrors = false) => {
    const fields = [
        ['prepay', 'prepay_date', 'payment_method_id', 'Предоплата'],
        ['prepay_2', 'prepay_2_date', 'payment_method_2_id', 'Предоплата 2'],
        ['postpay', 'postpay_date', 'payment_method_postpay_id', 'Доплата'],
        ['postpay2', 'postpay2_date', 'payment_method_postpay2_id', 'Доплата 2'],
        ['services_pay', 'services_pay_date', 'payment_method_services_id', 'Оплата доставки'],
    ];
    let valid = true;
    for (const [amountName, dateName, methodName, label] of fields) {
        const amount = form.querySelector(`[name="${amountName}"]`);
        const date = form.querySelector(`[name="${dateName}"]`);
        const method = form.querySelector(`[name="${methodName}"]`);
        const hasAmount = Number(amount?.value || 0) !== 0;
        const dateOk = !date || (!hasAmount && !date.value) || (!!date.value && date.validity?.valid !== false);
        const methodOk = !method || !hasAmount || Number(method.value || 0) > 0;
        if (date) date.setAttribute('aria-invalid', String(!dateOk));
        if (method) method.setAttribute('aria-invalid', String(!methodOk));
        if (showErrors) {
            for (const [field, ok, message] of [
                [date, dateOk, `${label}: укажите корректную дату оплаты.`],
                [method, methodOk, `${label}: выберите способ оплаты.`],
            ]) {
                if (!field) continue;
                let error = field.parentElement?.querySelector('.payment-field-error');
                if (!ok && !error) {
                    error = document.createElement('small');
                    error.className = 'payment-field-error';
                    field.parentElement?.append(error);
                }
                if (error) {
                    error.textContent = ok ? '' : message;
                    error.hidden = ok;
                }
            }
        }
        valid = dateOk && methodOk && valid;
    }
    return valid;
};

function setFooterTotal(total, debt, paid = null, discount = 0) {
    const totalEl = document.querySelector('#modalContainer [data-footer-total]');
    if (totalEl) totalEl.innerHTML = formatFooterMoney(total);
    const debtEl = document.querySelector('#modalContainer [data-footer-debt]');
    if (debtEl) {
        debtEl.innerHTML = formatFooterMoney(debt);
        debtEl.parentElement.hidden = !(debt > 0);
    }
    // Плитки оплаты в заказе: Сумма / Оплачено (полоса) / Долг, переплата или «Оплачен полностью»
    const tiles = document.querySelector('#modalContainer [data-pay-tiles]');
    if (!tiles || paid === null) return;
    const set = (sel, html) => { const el = tiles.querySelector(sel); if (el) el.innerHTML = html; };
    set('[data-pay-total]', formatFooterMoney(total));
    set('[data-pay-paid]', formatFooterMoney(paid));
    set('[data-pay-paid-label]', 'Оплачено' + (discount > 0 ? ' · скидка ' + formatFooterMoney(discount) : ''));
    set('[data-pay-debt]', formatFooterMoney(Math.abs(debt)));
    const bar = tiles.querySelector('[data-pay-bar]');
    if (bar) bar.style.width = (total > 0 ? Math.max(0, Math.min(100, Math.round((paid + discount) / total * 100))) : 0) + '%';
    const debtTile = tiles.querySelector('[data-pay-debt-tile]');
    if (debtTile) {
        const state = debt > 0 ? 'is-debt' : (debt < 0 ? 'is-over' : (total > 0 ? 'is-ok' : ''));
        debtTile.classList.remove('is-debt', 'is-over', 'is-ok');
        if (state) debtTile.classList.add(state);
        set('[data-pay-debt-label]', debt > 0 ? 'Долг клиента' : (debt < 0 ? 'Переплата' : (total > 0 ? 'Оплачен полностью' : 'Долг клиента')));
    }
}


////


function attachListenersForOrderModal() {
    const prepayInput = document.querySelector('input[name="prepay"]');
    const prepay2Input = document.querySelector('input[name="prepay_2"]');
    const postpayInput = document.querySelector('input[name="postpay"]');
    const postpay2Input = document.querySelector('input[name="postpay2"]');
    const discountInput = document.querySelector('input[name="discount"]');
    const serviceFields = [
        'serv_dismantling',
        'serv_assembly',
        'serv_packaging',
        'serv_lifting',
        'serv_delivery'
    ];

    if (prepayInput) {
        prepayInput.addEventListener('input', updatePaymentFields);
    }
    if (prepay2Input) {
        prepay2Input.addEventListener('input', updatePaymentFields);
    }
    if (postpayInput) {
        postpayInput.addEventListener('input', updatePaymentFields);
    }
    if (postpay2Input) {
        postpay2Input.addEventListener('input', updatePaymentFields);
    }
    if (discountInput) {
        discountInput.addEventListener('input', updatePaymentFields);
    }

    serviceFields.forEach(name => {
        const input = document.querySelector(`input[name="${name}"]`);
        if (input) {
            input.addEventListener('input', updatePaymentFields);
        }
    });

    // Запрет вводить буквы в инпуты с типом number
    document.querySelectorAll('input[type="number"]').forEach(input => {
        input.addEventListener('keydown', function (e) {
            // Разрешённые клавиши:
            const allowedKeys = [
                'Backspace', 'ArrowLeft', 'ArrowRight', 'Delete', 'Tab',
                'Home', 'End'
            ];

            const isNumber = /^[0-9]$/.test(e.key);
            const isAllowed = allowedKeys.includes(e.key);

            if (!isNumber && !isAllowed) {
                e.preventDefault();
            }
        });
    });

    // Выбор типа доставки
    const deliveryOptions = document.querySelectorAll('.delivery-options .delivery-option');

    deliveryOptions.forEach(option => {
        option.addEventListener('click', () => {
            // Убираем active со всех опций внутри delivery-options
            deliveryOptions.forEach(opt => opt.classList.remove('active'));
            // Добавляем active на текущий элемент
            option.classList.add('active');
            if(document.querySelector(".delivery-option-block")){
                if(option.getAttribute('data-value') == 'pickup'){//при самовывозе скрываем блок с доп. информацией про доставку
                    document.querySelector(".delivery-option-block").style.display="none";
                    var celarinputs = document.querySelectorAll(".delivery-option-block input,.delivery-option-block textarea");
                    if(celarinputs){
                        for (var i = 0; i < celarinputs.length; i++) {
                            celarinputs[i].value = '';
                        }
                    }
                }else{
                    document.querySelector(".delivery-option-block").style.display="block";
                }
            }
        });
    });


}

function changeQuantity(id, delta, convertPoidtoPid = 0) {

    let productId = String(id);
    if(convertPoidtoPid == 1){
        var pId = document.querySelector(`input[name="products[${id}][product_id]"]`);
        if(pId){
            productId = pId.value;
        }
    }

    const countInput = document.querySelector(`input[name="products[${id}][quantity]"]`);

    const nextValue = delta + Number(countInput.value || "0");

    if (nextValue <= 0) {
        // document.querySelector(`#product-row-${id}`)?.remove();
         countInput.value = 0;
    } else {
        countInput.value = nextValue;
    }

    selectedProducts = selectedProducts.map(product => {
        if (product.id == productId ){
            return { ...product, quantity: nextValue }
        }
        return product;
    });


    updatePaymentFields();

}

function setQuantity(id, quantity, convertPoidtoPid = 0) {

    if (!Number(quantity) && quantity != "0") {
        return;
    }

    if (quantity <= 0) {
        document.querySelector(`#product-row-${id}`)?.remove();
    }

    let productId = String(id);
    if(convertPoidtoPid == 1){
        var pId = document.querySelector(`input[name="products[${id}][product_id]"]`);
        if(pId){
            productId = pId.value;
        }
    }

    selectedProducts = selectedProducts.map(product => {
        if (product.id === productId) {
            return { ...product, quantity: Number(quantity) }
        }
        return product;
    });

    updatePaymentFields();
}
