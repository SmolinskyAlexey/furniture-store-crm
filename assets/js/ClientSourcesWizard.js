class ClientSourcesWizard extends CRMListPage {

    constructor() {
        super({
            rootId: "client-sources-page",
            pageKey: "currentClientSourcesPage",
            cacheKey: "clientSources",
            section: "client_sources",
            rows: data => window.ClientSourcesTemplates.renderClientSources(data.list),
            perPage: 50
        });
        this.ready = this.init();
    }
}

window.ClientSourcesWizard = ClientSourcesWizard;
