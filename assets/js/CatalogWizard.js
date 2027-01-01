class CatalogWizard extends CRMListPage {

    constructor() {
        super({
            rootId: "catalogPage",
            pageKey: "currentProductsPage",
            cacheKey: "products",
            section: "catalog",
            rows: data => window.CatalogTemplates.renderCatalog(data.list, data.allow_edit),
            filters: {
                "#select-warehouse": "warehouse_id",
                "#select-category": "category_id",
                "#in-stock": "in_stock",
                "#show-only-deleted": "only_deleted",
                "#show-only-negative": "only_negative"
            },
            tabs: "category_id"
        });
        this.ready = this.init();
    }

    // Витрина открывается с отмеченным «В наличии» и складом, выбранным в окне фильтров
    initializeFilters() {
        this.cache.filter = { in_stock: true, warehouse_id: document.querySelector("#select-warehouse")?.value };
        super.initializeFilters();
    }
}

window.CatalogWizard = CatalogWizard;
