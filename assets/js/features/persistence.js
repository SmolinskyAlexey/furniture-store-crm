function closeUniversalModal() {
    document.querySelector('#modalContainer').innerHTML = '';
    document.querySelector('#modalContainer').style.display = 'none';
}

window.universalHandleObjectDelete = async (objectType, objectId) => {
    if (!confirm('Вы действительно желаете удалить запись ?')) {
        return;
    }

    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('item_id', objectId);
    if (objectType === 'overhead_expenses') {
        formData.append('cash_version', document.querySelector('#overhead_form [name="cash_version"]').value);
    }

    const response = await fetch('/ajax/' + objectType + '/', {
        method: 'POST',
        body: formData,
    });

    if (!response.ok) {
        throw new Error('Ошибка при загрузке клиента');
    }

    if (objectType === 'overhead_expenses' || objectType === 'orders' || objectType === 'client_sources') {
        const result = await response.json();
        if (result.status !== 'ok') {
            this.showNotification(result.error || 'Не удалось удалить запись', 'error');
            return;
        }
    }

    window.closeUniversalModal();
    this.showNotification("success delete", 'success');
    setTimeout(function () { window.location.reload(); }, 500);
}

// The order's phone is in client cards with another name (one phone can be a family's): the manager picks
// one of these cards or a new card. Resolves with a card id, 'new', or null when cancelled.
window.chooseOrderClient = (result) => new Promise(resolve => {
    const overlay = document.createElement('div');
    overlay.className = 'order-client-choice';
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.style.cssText = 'position:fixed;inset:0;z-index:100000;display:flex;align-items:center;justify-content:center;background:var(--c-overlay, rgba(16,24,40,.45));';
    const box = document.createElement('div');
    box.style.cssText = 'width:calc(100% - 32px);max-width:480px;max-height:80vh;overflow:auto;padding:20px;border-radius:var(--radius-lg, 12px);background:var(--c-surface, #fff);color:var(--c-text, #1c2230);box-shadow:var(--shadow-lg, none);';
    const text = document.createElement('p');
    text.style.cssText = 'margin:0 0 12px;';
    text.textContent = result.error || 'Выберите карточку клиента';
    box.appendChild(text);
    const done = (value) => {
        overlay.remove();
        resolve(value);
    };
    const addButton = (label, className, value) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn ' + className;
        button.style.cssText = 'display:block;width:100%;margin-top:8px;text-align:left;white-space:normal;';
        button.textContent = label;
        button.addEventListener('click', () => done(value));
        box.appendChild(button);
        return button;
    };
    const first = result.clients.map(card => addButton(
        (card.name || 'Без имени') + (card.phone ? ', ' + card.phone : '') + ' — заказов: ' + (card.orders_count || 0)
            + (card.last_order_at ? ', последний ' + card.last_order_at : ''),
        'btn-secondary', String(card.id)))[0];
    if (result.can_create) addButton('Создать новую карточку клиента', 'btn-primary', 'new');
    addButton('Отмена', 'btn-secondary', null);
    overlay.appendChild(box);
    document.body.appendChild(overlay);
    if (first && first.focus) first.focus();
});

// Keeps the manager's answer in the form, so a later save attempt of the same order does not ask again.
// The key ties it to the cards and name it was given for: after the phone or name changes the server asks again.
window.setOrderClientChoice = (form, choice, key) => {
    for (const [name, value] of [['client_choice', choice], ['client_choice_key', key || '']]) {
        let input = form.querySelector('input[name="' + name + '"]');
        if (!input) {
            input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            form.appendChild(input);
        }
        input.value = value;
    }
};

window.universalHandleObjectCreateOrUpdate = async (objectType, objectId, event) => {
    const is_new = (objectId == 0 || objectId == null);
    const modal = document.getElementById(is_new ? "modalAddTop" : "modalEditTop");
    const form = modal.querySelector('form');
    if (objectType === 'orders' && !window.validateOrderPaymentDates(form, true)) return;
    const modalBody = modal.querySelector('.modal-body');
    const submitButton = event ? event.target.closest('button') : modal.querySelector('button[type="submit"]');

    // Блокируем кнопку и показываем прелоадер
    if (submitButton) {
        submitButton.disabled = true;
        submitButton.classList.add('button-loading');
    }
    modalBody.classList.add('modal-loading');

    // Создаём FormData из всей формы
    const formData = new FormData(form);
    formData.set('action', is_new ? 'add' : 'edit');

    if (!is_new) {
        formData.set('item_id', objectId);
    }
    try {
        const response = await fetch('/ajax/' + objectType + '/', {
            method: 'POST',
            body: formData,
        });

        // Проверяем, действительно ли ответ JSON
        const contentType = response.headers.get('content-type');
        let result;
        let text;

        try {
            text = await response.text();
            result = JSON.parse(text);
        } catch (error) {
            alert('Ответ сервера не в формате JSON:\n\n' + text ?? '');
            throw new Error('Ответ сервера не JSON');
        }

        if (objectType === 'overhead_expenses' && result.code === 'cash_date_mismatch' && /^\d{4}-\d{2}-\d{2}$/.test(result.cash_date || '')) {
            const accepted = window.confirm(`Выбранная дата не совпадает с датой текущей смены. Изменить фактическую дату на ${result.cash_date} и списать деньги в текущей смене? Если отменить, можно выбрать «Без списания из кассы».`);
            if (!accepted) return;
            form.querySelector('[name="actual_expense_date"]').value = result.cash_date;
            formData.set('actual_expense_date', result.cash_date);
            const retry = await fetch('/ajax/' + objectType + '/', {method: 'POST', body: formData});
            result = await retry.json();
            if (!retry.ok) throw new Error(result.error || 'Ошибка при сохранении данных');
        }

        if (objectType === 'orders' && is_new && result.code === 'client_choice' && Array.isArray(result.clients)) {
            const choice = await window.chooseOrderClient(result);
            if (choice === null) return;
            window.setOrderClientChoice(form, choice, result.choice_key);
            formData.set('client_choice', choice);
            formData.set('client_choice_key', result.choice_key || '');
            const retry = await fetch('/ajax/' + objectType + '/', {method: 'POST', body: formData});
            result = await retry.json();
            if (!retry.ok) throw new Error(result.error || 'Ошибка при сохранении данных');
        }

        if (!response.ok || result.status === 'error') {
            if (objectType === 'orders') window.validateOrderPaymentDates(form, true);
            throw new Error(result.error || 'Ошибка при сохранении данных');
        }

        window.closeUniversalModal();
        this.showNotification("Success", 'success');

    } catch (error) {
        console.error("Ошибка:", error);
        this.showNotification(error.message || "Произошла неизвестная ошибка");
    } finally {
        // Разблокируем кнопку и убираем прелоадер
        if (submitButton) {
            submitButton.disabled = false;
            submitButton.classList.remove('button-loading');
        }
        modalBody.classList.remove('modal-loading');
    }
};




// быстрое добавление товара из заказа
window.createCatalogProductFast = async (event, add_act = 'add') => {

    const container = event.target.closest('fieldset');
    const modalBody = container.querySelector('.modal-body');
    const submitButton = container.querySelector('button[type="submit"]');

    const nameInput = container.querySelector('input[name="name"]');
    const categoryInput = container.querySelector('select[name="category_id"]');

    if(nameInput){
        // Сбрасываем стили ошибки
        nameInput.style.borderColor = '';

        // Проверяем поле name
        if (!nameInput.value.trim()) {
            nameInput.style.borderColor = 'red';
            nameInput.placeholder = 'Это поле обязательно для заполнения!';
            nameInput.focus();

            // Восстанавливаем стиль при любом вводе (однократно)
            nameInput.addEventListener('input', function restore() {
                nameInput.style.borderColor = '';
                nameInput.placeholder = '...';
                nameInput.removeEventListener('input', restore);
            }, { once: true }); // Обработчик сработает только один раз

            return;
        }
    }

    if(categoryInput){
        // Сбрасываем стили ошибки
        categoryInput.style.borderColor = '';

        // Проверяем поле category
        if ( !categoryInput.value.trim() || categoryInput.value === "0" ) {
            categoryInput.style.borderColor = 'red';
            categoryInput.placeholder = 'Это поле обязательно для заполнения!';
            categoryInput.focus();

            // Восстанавливаем стиль при любом вводе (однократно)
            categoryInput.addEventListener('input', function restore() {
                categoryInput.style.borderColor = '';
                categoryInput.placeholder = '...';
                categoryInput.removeEventListener('input', restore);
            }, { once: true }); // Обработчик сработает только один раз

            return;
        }
    }

    // Блокируем кнопку и показываем прелоадер
    if (submitButton) {
        submitButton.disabled = true;
        submitButton.classList.add('button-loading');
    }
    modalBody.classList.add('modal-loading');

    // Создаём FormData из всей формы
    const formData = new FormData();

    let is_price = !modalBody.classList.contains('modal-body--supplier');

    container.querySelectorAll('input, textarea, select').forEach(el => {
        if (el.name) { // важно, чтобы было имя, иначе в FormData не добавится
            if ((el.type === 'checkbox' || el.type === 'radio') && !el.checked) {
                // не добавляем неотмеченные чекбоксы/радио
                return;
            }
            formData.append(el.name, el.value);
        }
    });

    formData.set('action', add_act);



    try {
        const response = await fetch('/ajax/catalog/', {
            method: 'POST',
            body: formData,
        });

        const result = await response.json();

        if (!response.ok || result.status === 'error') {
            throw new Error(result.error);
        }

        let url_img = '';
        if (result.images && result.images.length > 0) {
            url_img = result.images.map(image => {
                // Используем preview если есть, иначе full
                return imageUrl = image.preview || image.full || '';
            }).join('');
        }

        selectProductFromPopup(result.id, (is_price ? result.price_last : result.source_price_last), result.name, url_img, formData.get('supplier_id'), formData.get('new_prod_warehouse_id'), (result.source_price_last ? result.source_price_last : null) );

        container.querySelectorAll('input, textarea, select').forEach(el => {
            if (el.type === 'checkbox' || el.type === 'radio') {
                el.checked = false; // снимаем выбор
            } else {
                el.value = ''; // очищаем значение
            }
        });

    } catch (error) {
        console.error("Ошибка:", error);
        this.showNotification(error.message || "Произошла неизвестная ошибка");
    } finally {
        // Разблокируем кнопку и убираем прелоадер
        if (submitButton) {
            submitButton.disabled = false;
            submitButton.classList.remove('button-loading');
        }
        modalBody.classList.remove('modal-loading');
    }
};


// для создания копии товара

window.assignModalIdAndCopy = async (button) => {
    const modal = button.closest('.modal');
    if (!modal) return;

    const originalId = modal.id;

    // Временно присваиваем id, который ожидает universalHandleObjectCreateOrUpdate
    modal.id = "modalAddTop";

    // Вызываем метод
    window.universalHandleObjectCreateOrUpdate('catalog', 0);

    // Через короткое время возвращаем исходный id
    setTimeout(() => {
        modal.id = originalId;
    }, 1000); // достаточно 1 секунды, можно меньше
}
//
