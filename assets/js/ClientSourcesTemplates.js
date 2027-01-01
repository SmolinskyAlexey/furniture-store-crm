// ClientSourcesTemplates.js
window.ClientSourcesTemplates = class {
    static renderClientSources(sources = []) {
        return sources.map(source => `
            <tr${Number(source.is_active) ? '' : ' class="muted"'}>
                <td><strong>#${Number(source.id)}</strong></td>
                <td>${ui.esc(source.name)}</td>
                <td>${Number(source.sorting_order) || 0}</td>
                <td>${Number(source.is_active) ? 'Да' : 'Нет'}</td>
                <td>${Number(source.clients_count) || 0}</td>
                <td>${Number(source.orders_count) || 0}</td>
                <td>${ui.money(Number(source.orders_sum) || 0, true)}</td>
                <td class="actions-cell">
                    <div class="actions-wrapper">
                        <button class="btn btn-icon btn-secondary" onclick="window.showUniversalModal('client_sources',${Number(source.id)})" title="Редактировать">✏️</button>
                    </div>
                </td>
            </tr>
        `).join("");
    }
};
