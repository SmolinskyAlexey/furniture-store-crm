class ReportsWizard {
    constructor() {
        this.isLoading = false;
        this.cache = { filter: {} };
        this.init();
    }

    async init() {
        if (!document.getElementById("reportsPage")) return;
        this.initializeFilters();
        await this.preloadData();
    }

    async preloadData() {
        const request = this._request = (this._request || 0) + 1;
        CRMFrontend.ui.loading(this, true);
        try {
            const stats = await CRMFrontend.api.post('reports', 'get_reports_stats', this.cache.filter);
            // Ответ на прежний фильтр не затирает новый
            if (request === this._request) this.mountReports(stats);
        } catch (error) {
            if (request === this._request) CRMFrontend.ui.error(error.message);
        } finally {
            if (request === this._request) CRMFrontend.ui.loading(this, false);
        }
    }

    mountReports(stats) {
        const templates = window.ReportsTemplates;
        Object.entries({
            ".stats-metrics-row": templates.renderMetrics(stats.metrics),
            "#top-managers": templates.renderTopManagers(stats.top_managers),
            "#top-warehouses": templates.renderTopWarehouses(stats.top_warehouses),
            "#top-products": templates.renderTopProducts(stats.top_products),
            ".stock-summary": templates.renderStockSummary(stats.stock)
        }).forEach(([selector, html]) => {
            const block = document.querySelector(selector);
            if (block) block.innerHTML = html;
        });
    }

    initializeFilters() {
        Object.entries({
            "#date_from": "date_from",
            "#date_to": "date_to",
            "#select-warehouse": "warehouse_id",
            "#select-manager": "manager_id"
        }).forEach(([selector, key]) => {
            const field = document.querySelector(selector);
            field?.addEventListener('change', () => {
                this.cache.filter[key] = field.value;
                this.preloadData();
            });
        });
    }
}
