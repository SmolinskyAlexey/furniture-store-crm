// ClientSourcesTemplates.js
window.ClientSourcesTemplates = class {
    static renderClientSources(sources = []) {
        const esc = value => String(value ?? '').replace(/[&<>"']/g, ch => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'}[ch]));
        return sources.map(source => `
            <tr${Number(source.is_active) ? '' : ' class="muted"'}>
                <td><strong>#${Number(source.id)}</strong></td>
                <td>${esc(source.name)}</td>
                <td>${Number(source.sorting_order) || 0}</td>
                <td>${Number(source.is_active) ? 'Да' : 'Нет'}</td>
                <td>${Number(source.clients_count) || 0}</td>
                <td>${Number(source.orders_count) || 0}</td>
                <td>${window.ClientsTemplates.money(source.orders_sum)}</td>
                <td class="actions-cell">
                    <div class="actions-wrapper">
                        <button class="btn btn-icon btn-secondary" onclick="window.showUniversalModal('client_sources',${Number(source.id)})" title="Редактировать">✏️</button>
                    </div>
                </td>
            </tr>
        `).join("");
    }
};
