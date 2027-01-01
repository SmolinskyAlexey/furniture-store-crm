class StockTransfersWizard extends CRMListPage {

    constructor() {
        super({
            rootId: "stocktransfers-page",
            pageKey: "currentStockTransfersPage",
            cacheKey: "stockTransfers",
            section: "stock_transfers",
            rows: data => window.StockTransfersTemplates.renderStockTransfers(data.list)
        });
        this.ready = this.init();
    }
}

window.StockTransfersWizard = StockTransfersWizard;
