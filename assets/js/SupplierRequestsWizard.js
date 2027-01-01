class SupplierRequestsWizard extends CRMListPage {

    constructor() {
        super({
            rootId: "supplier-requests-page",
            pageKey: "currentSupplierRequestsPage",
            cacheKey: "supplierRequests",
            section: "supplier_requests",
            rows: data => window.SupplierRequestsTemplates.renderSupplierRequests(data.list),
            filters: {
                "#select-status": "status",
                "#show-only-deleted": "only_deleted"
            }
        });
        this.ready = this.init();
    }
}

window.SupplierRequestsWizard = SupplierRequestsWizard;
