class ClientsWizard extends CRMListPage {
    constructor() {
        super({
            rootId: "clients-page",
            pageKey: "currentClientsPage",
            cacheKey: "clients",
            query: "getClients",
            mount: "mountClients"
        });
        this.ready = this.init();
    }

    mountClients(clients){
        const html = window.ClientsTemplates.renderClients(clients.list);
        const table = this.root.querySelector(".default-table tbody");
        const totalLabel = this.root.querySelector(".total-count");

        table.innerHTML = html;

        totalLabel.innerHTML = ui.count(clients.total_num,'клиент','клиента','клиентов');
        this.clientsPagination();
    }

    // Status (potential / active / inactive / lost), source and "only with debt"
    initializeFilters(){
        const bind = (selector, key, read) => {
            const element = document.querySelector(selector);
            element?.addEventListener('change', () => {
                this.cache.filter[key] = read(element);
                this.currentClientsPage = 1;
                this.preloadData();
            });
        };
        bind('#select-segment', 'segment', el => el.value);
        bind('#select-source', 'source_id', el => el.value);
        bind('#only-debt', 'only_debt', el => el.checked);
    }

    clientsPagination() { this.updatePagination(); }
}

window.ClientsWizard = ClientsWizard;
