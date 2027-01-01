class UsersLoginLogWizard extends CRMListPage {

    constructor() {
        super({
            rootId: "users-login-log-page",
            pageKey: "currentUsersLoginLogPage",
            cacheKey: "usersLoginLog",
            section: "users_login_log",
            rows: data => window.UsersLoginLogTemplates.renderUsersLoginLog(data.list),
            filters: {
                "#select-user": "user_id",
                "#select-event": "event"
            }
        });
        this.ready = this.init();
    }
}

window.UsersLoginLogWizard = UsersLoginLogWizard;
