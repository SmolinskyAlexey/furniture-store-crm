window.ClientsTemplates = class {

    // Client status: colored badge, the rule in the tooltip
    static segment(client) {
        if (!client.segment_name) return ui.v('');
        return `<span class="client-status" style="background:${ui.esc(client.segment_color)}" title="${ui.esc(client.segment_hint)}">${ui.esc(client.segment_name)}</span>`;
    }

    static renderClients (clients = []) {
        return clients.map(client => {
            const debt = Number(client.debt) || 0;
            return `
            <tr>
                <td><strong>#${Number(client.id)}</strong></td>
                <td>${ui.text(client.name)}</td>
                <td>${ui.text(client.phone)}</td>
                <td>${this.segment(client)}</td>
                <td>${ui.text(client.source_name)}</td>
                <td>${Number(client.orders_count) || 0}</td>
                <td>${debt > 0 ? `<span class="client-debt">${ui.money(debt, true)}</span>` : ui.v('')}</td>
                <td>${ui.text(client.last_order)}</td>
                <td>${ui.text(client.email)}</td>
                <td>${ui.text(client.comment)}</td>
                <td>${ui.text(client.created_at)}</td>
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
