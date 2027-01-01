class CategoriesWizard extends CRMListPage {

    constructor() {
        super({
            rootId: "categories-page",
            pageKey: "currentCategoriesPage",
            cacheKey: "categories",
            section: "categories",
            rows: data => window.CategoriesTemplates.renderCategories(data.list)
        });
        this.ready = this.init();
    }
}

window.CategoriesWizard = CategoriesWizard;
