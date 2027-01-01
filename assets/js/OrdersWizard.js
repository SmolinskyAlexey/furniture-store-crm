class OrdersWizard extends CRMListPage {

    constructor() {
        super({
            rootId: "ordersPage",
            pageKey: "currentOrdersPage",
            cacheKey: "orders",
            section: "orders",
            table: "orders-table",
            rows: data => window.OrdersTemplates.renderOrders(data.list),
            filters: {
                "#statuses": "status_id",
                "#select-pay_method": "payment_method_id",
                "#select-pay_method_postpay": "payment_method_postpay_id",
                "#select-warehouse": "warehouse_id",
                "#select-manager": "manager_id",
                "#date": "created_from",
                "#date_to": "created_to",
                "#delivery_date": "delivery_date",
                "#only-debt": "only_debt",
                "#show-only-deleted": "only_deleted"
            },
            tabs: "status_id"
        });
        this.ready = this.init();
    }
}

window.OrdersWizard = OrdersWizard;
