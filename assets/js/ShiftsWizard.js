class ShiftsWizard extends CRMListPage {

    constructor() {
        super({
            rootId: "shifts-page",
            pageKey: "currentShiftsPage",
            cacheKey: "shifts",
            section: "shifts",
            rows: data => window.ShiftsTemplates.renderShifts(data.list),
            filters: {
                "#select-warehouse": "warehouse_id",
                "#created_at": "created_at"
            }
        });
        this.ready = this.init();
    }
}

window.ShiftsWizard = ShiftsWizard;
