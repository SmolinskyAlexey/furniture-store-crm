class ClientSourcesWizard extends CRMListPage {
    constructor() {
        super({
            rootId: "client-sources-page",
            pageKey: "currentClientSourcesPage",
            cacheKey: "clientSources",
            query: "getClientSources",
            mount: "mountClientSources"
        });
        this.cardsPerPage = 50;
        this.ready = this.init();
    }

    mountClientSources(sources) {
        this.root.querySelector(".default-table tbody").innerHTML = window.ClientSourcesTemplates.renderClientSources(sources.list);
        this.root.querySelector(".total-count").innerHTML = ui.count(sources.total_num, 'источник', 'источника', 'источников');
        this.updatePagination();
    }
}

window.ClientSourcesWizard = ClientSourcesWizard;
