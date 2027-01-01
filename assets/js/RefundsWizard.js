class RefundsWizard extends CRMListPage {

    constructor() {
        super({
            rootId: "refunds-page",
            pageKey: "currentRefundsPage",
            cacheKey: "refunds",
            section: "refunds",
            rows: data => window.RefundsTemplates.renderRefunds(data.list),
            filters: {
                "#select-warehouse": "warehouse_id",
                "#date": "created_at"
            }
        });
        this.ready = this.init();
    }
}

window.RefundsWizard = RefundsWizard;
