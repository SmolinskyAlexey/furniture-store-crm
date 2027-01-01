// UsersLoginLogTemplates.js
window.UsersLoginLogTemplates = class {
    static badges = { login: 'finished', failed: 'error', logout: 'in_work' };

    static renderUsersLoginLog(rows = []) {
        const text = value => window.ClientsTemplates.text(value);
        return rows.map(row => `
            <tr>
                <td><strong>#${Number(row.id)}</strong></td>
                <td>${text(row.created_at)}</td>
                <td><span class="badge badge-${this.badges[row.event]}">${ui.name(row.event)}</span></td>
                <td>${text(row.user_name)}</td>
                <td>${text(row.IP)}</td>
                <td>${text(row.device_info)}</td>
            </tr>
        `).join("");
    }
};
