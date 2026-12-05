window.ClientsTemplates = class {

    static esc(value) {
        return String(value ?? '').replace(/[&<>"']/g, ch => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'}[ch]));
    }

    static text(value) {
        return (value === null || value === undefined || value === '' || value === 'null') ? ui.v(value) : this.esc(value);
    }

    // Sum with kopecks when there are any: a debt of 0.30 must not show as 0
    static money(value) {
        const n = Math.round((Number(value) || 0) * 100) / 100;
        const digits = Number.isInteger(n) ? 0 : 2;
        return `<span class="num">${(n < 0 ? '−' : '') + Math.abs(n).toLocaleString('ru-RU', {minimumFractionDigits: digits, maximumFractionDigits: digits})}&nbsp;₴</span>`;
    }

    // Client status: colored badge, the rule in the tooltip
    static segment(client) {
        if (!client.segment_name) return ui.v('');
        return `<span class="client-status" style="background:${this.esc(client.segment_color)}" title="${this.esc(client.segment_hint)}">${this.esc(client.segment_name)}</span>`;
    }

    static renderClients (clients = []) {
        return clients.map(client => {
            const debt = Number(client.debt) || 0;
            return `
            <tr>
                <td><strong>#${Number(client.id)}</strong></td>
                <td>${this.text(client.name)}</td>
                <td>${this.text(client.phone)}</td>
                <td>${this.segment(client)}</td>
                <td>${this.text(client.source_name)}</td>
                <td>${Number(client.orders_count) || 0}</td>
                <td>${debt > 0 ? `<span class="client-debt">${this.money(debt)}</span>` : ui.v('')}</td>
                <td>${this.text(client.last_order)}</td>
                <td>${this.text(client.email)}</td>
                <td>${this.text(client.comment)}</td>
                <td>${this.text(client.created_at)}</td>
                <td class="actions-cell">
                    <div class="actions-wrapper">
                        <button class="btn btn-icon btn-secondary" onclick="window.showUniversalModal('clients',${Number(client.id)})" title="Редактировать">✏️</button>
                    </div>
                </td>
            </tr>
            `;
        }).join("");
    };

};

// Client card tabs: "Данные" and "Заказы"
window.clientCardTab = (button, tabId) => {
    const card = button.closest('.tabs');
    if (!card) return;
    card.querySelectorAll('.client-tab').forEach(tab => tab.classList.toggle('active', tab === button));
    card.querySelectorAll(':scope > .tabs__content').forEach(panel => {
        const show = panel.id === tabId;
        panel.hidden = !show;
        panel.classList.toggle('active', show);
        panel.classList.toggle('d-block', show);
    });
};
