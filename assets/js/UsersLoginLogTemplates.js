// UsersLoginLogTemplates.js
window.UsersLoginLogTemplates = class {
    static badges = { login: 'finished', failed: 'error', logout: 'in_work' };

    static renderUsersLoginLog(rows = []) {
        return rows.map(row => `
            <tr>
                <td><strong>#${Number(row.id)}</strong></td>
                <td>${ui.text(row.created_at)}</td>
                <td><span class="badge badge-${this.badges[row.event]}">${ui.name(row.event)}</span></td>
                <td>${ui.text(row.user_name)}</td>
                <td>${ui.text(row.IP)}</td>
                <td>${ui.text(row.device_info)}</td>
            </tr>
        `).join("");
    }
};
