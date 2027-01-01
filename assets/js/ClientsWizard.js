class ClientsWizard extends CRMListPage {

    constructor() {
        super({
            rootId: "clients-page",
            pageKey: "currentClientsPage",
            cacheKey: "clients",
            section: "clients",
            rows: data => window.ClientsTemplates.renderClients(data.list),
            filters: {
                "#select-segment": "segment",
                "#select-source": "source_id",
                "#only-debt": "only_debt"
            }
        });
        this.ready = this.init();
    }
}

window.ClientsWizard = ClientsWizard;
