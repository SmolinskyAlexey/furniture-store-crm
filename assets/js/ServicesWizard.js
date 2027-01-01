class ServicesWizard extends CRMListPage {

    constructor() {
        super({
            rootId: "services-page",
            pageKey: "currentServicesPage",
            cacheKey: "services",
            section: "services",
            rows: data => window.ServicesTemplates.renderServices(data.list)
        });
        this.ready = this.init();
    }
}

window.ServicesWizard = ServicesWizard;
