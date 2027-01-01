/** Справочники без своих фильтров: колонки берутся из шапки таблицы, то есть из COLUMNS контроллера */
class DirectoryWizard extends CRMListPage {
    static sections = {
        'users-page': 'users',
        'team-users-page': 'team_users',
        'warehouses-page': 'warehouses',
        'attributes-page': 'attributes',
        'translations-page': 'translations',
    };

    static roles = { isRootAdmin: 'ROOT', isWarehouseAdmin: 'Warehouse admin', isDeveloper: 'Developer' };

    constructor() {
        const rootId = Object.keys(DirectoryWizard.sections).find(id => document.getElementById(id));
        super({
            rootId,
            pageKey: "currentDirectoryPage",
            cacheKey: "directory",
            section: DirectoryWizard.sections[rootId],
            rows: data => data.list.map(row => this.renderRow(row)).join("")
        });
        this.ready = this.init();
    }

    renderRow(row) {
        const keys = [...this.root.querySelectorAll('thead th')].map(th => th.dataset.key);
        return `<tr>${keys.map(key => this.renderCell(key, row)).join('')}</tr>`;
    }

    renderCell(key, row) {
        const id = Number(row.id);
        if (key === 'id') return `<td><strong>#${id}</strong></td>`;
        if (key !== 'actions') return `<td>${ui.text(row[key])}${key === 'user_login' ? this.renderRoles(row) : ''}</td>`;
        return `
            <td class="actions-cell">
                <div class="actions-wrapper">
                    <button class="btn btn-icon btn-secondary" onclick="window.showUniversalModal('${this.listConfig.section}',${id})" title="Редактировать">✏️</button>
                </div>
            </td>`;
    }

    renderRoles(row) {
        const roles = Object.keys(DirectoryWizard.roles).filter(role => Number(row[role]));
        return roles.length ? `<br><b>${roles.map(role => DirectoryWizard.roles[role]).join(', ')}</b>` : '';
    }
}

window.DirectoryWizard = DirectoryWizard;
