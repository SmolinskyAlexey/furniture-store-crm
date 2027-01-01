class OverheadExpenses extends CRMListPage {

    constructor() {
        super({
            rootId: "overhead_expenses-page",
            pageKey: "currentOverheadExpensesPage",
            cacheKey: "overhead_expenses",
            section: "overhead_expenses",
            rows: data => window.OverheadExpensesTemplates.renderOverheadExpenses(data.list),
            filters: {
                "#select-warehouse": "warehouse_id",
                "#select-service": "service_id",
                "#date": "date"
            },
            tabs: "status_id"
        });
        this.ready = this.init();
    }
}

window.OverheadExpenses = OverheadExpenses;
