
// Глобальные переменные

let ordersWizard, catalogWizard, shiftsWizard, refundsWizard, clientsWizard, supplierRequestsWizard, writeOffsWizard, stockTransfersWizard, overheadExpenses, categoriesWizard, servicesWizard, clientSourcesWizard, usersLoginLogWizard, directoryWizard, contractorsWizard, reportsWizard;

// Инициализация приложения

window.addEventListener('DOMContentLoaded', () => {

    // Создаем экземпляр мастера заказов
    ordersWizard = new OrdersWizard();
    catalogWizard = new CatalogWizard();
    shiftsWizard = new ShiftsWizard();
    refundsWizard = new RefundsWizard();
    clientsWizard = new ClientsWizard();
    supplierRequestsWizard = new SupplierRequestsWizard();
    writeOffsWizard = new WriteOffsWizard();
    stockTransfersWizard = new StockTransfersWizard();
    overheadExpenses = new OverheadExpenses();
    categoriesWizard     = new CategoriesWizard();
    servicesWizard        = new ServicesWizard();
    clientSourcesWizard   = new ClientSourcesWizard();
    usersLoginLogWizard   = new UsersLoginLogWizard();
    directoryWizard       = new DirectoryWizard();
    contractorsWizard     = new ContractorsWizard(); 
    reportsWizard         = new ReportsWizard(); 

    // Инициализация навигации
    initializeNavigation();
    initializeCopyButtons();
    if (document.body.classList.contains('sidebar-collapsed')) window.toggleSidebarCollapsed(true);

});


// Навигация по страницам

function initializeNavigation() {

    // Обработчики для активных пунктов меню
    document.querySelectorAll('.menu-item').forEach(item => {
        item.addEventListener('click', (e) => {

            // Убираем активный класс со всех пунктов
            document.querySelectorAll('.menu-item').forEach(mi => mi.classList.remove('active'));

            // Добавляем активный класс к текущему
            e.currentTarget.classList.add('active');
        });
    });

}


// Свёрнутое меню (компьютер): значки с подсказками; выбор помнится в этом браузере.
// Сам класс ставит sidebar.php до отрисовки, чтобы меню не мигало

window.toggleSidebarCollapsed = (force) => {
    const body = document.body;
    const on = typeof force === 'boolean' ? force : !body.classList.contains('sidebar-collapsed');
    body.classList.toggle('sidebar-collapsed', on);
    document.querySelectorAll('.sidebar .menu-item, .sidebar .admin-block-menu-item').forEach(item => {
        const text = item.querySelector('.menu-text');
        if (on && text) item.title = text.textContent.trim();
        else item.removeAttribute('title');
    });
    const label = document.querySelector('.sidebar-collapse-btn .menu-text');
    if (label) label.textContent = on ? 'Развернуть меню' : 'Свернуть меню';
    if (typeof force === 'boolean') return;
    try { localStorage.setItem('sidebarCollapsed', on ? '1' : '0'); } catch (error) { /* хранилище браузера закрыто */ }
};


// Кнопки «Копировать» (страница ИИ-помощника)

function initializeCopyButtons() {
    document.querySelectorAll('.ai-copy').forEach(button => button.addEventListener('click', async () => {
        const text = button.getAttribute('data-copy');
        const label = button.querySelector('span');
        try {
            await navigator.clipboard.writeText(text);
            label.textContent = 'Скопировано';
            setTimeout(() => { label.textContent = 'Копировать'; }, 2000);
        } catch (error) {
            window.prompt('Скопируйте адрес:', text);
        }
    }));
}
