class ContractorsWizard extends CRMListPage {

    constructor() {
        super({
            rootId: "contractors-page",
            pageKey: "currentContractorsPage",
            cacheKey: "contractors",
            section: "contractors",
            rows: data => window.ContractorsTemplates.renderContractors(data.list)
        });
        this.ready = this.init();
    }
}

window.ContractorsWizard = ContractorsWizard;
