class UsersLoginLogWizard extends CRMListPage {
    constructor() {
        super({
            rootId: "users-login-log-page",
            pageKey: "currentUsersLoginLogPage",
            cacheKey: "usersLoginLog",
            query: "getUsersLoginLog",
            mount: "mountUsersLoginLog"
        });
        this.ready = this.init();
    }

    initializeFilters() {
        const bind = (selector, key) => {
            const element = document.querySelector(selector);
            element?.addEventListener('change', () => {
                this.cache.filter[key] = element.value;
                this.currentPage = 1;
                this.preloadData();
            });
        };
        bind('#select-user', 'user_id');
        bind('#select-event', 'event');
    }

    mountUsersLoginLog(log) {
        this.root.querySelector(".default-table tbody").innerHTML = window.UsersLoginLogTemplates.renderUsersLoginLog(log.list);
        this.updatePagination();
    }
}

window.UsersLoginLogWizard = UsersLoginLogWizard;
