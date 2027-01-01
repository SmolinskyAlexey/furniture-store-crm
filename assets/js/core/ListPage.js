/**
 * Shared list lifecycle. A page gives: rootId, pageKey, cacheKey, section, rows(data) -> html of the table rows and, when needed,
 * table (class of the table), perPage, filters ({selector: filter key}) and tabs (filter key of the .filter-tab buttons).
 */
class CRMListPage {
    constructor(config) {
        this.listConfig = config;
        this.isLoading = false;
        this.cardsPerPage = config.perPage || 20;
        this[config.pageKey] = 1;
        this.state = {};
        this.cache = { filter: {} };
        this._requestNumber = 0;
    }

    async init() {
        this.root = document.getElementById(this.listConfig.rootId);
        if (!this.root) return;
        try {
            this.initializeFilters();
            this.attachSearchListeners();
            await this.preloadData();
            this.state.initialized = true;
        } catch (error) {
            this.showError(error.message || 'Ошибка загрузки данных');
        }
    }

    get currentPage() {
        return this[this.listConfig.pageKey];
    }

    set currentPage(value) {
        this[this.listConfig.pageKey] = value;
    }

    loadPage() {
        return CRMFrontend.api.list(
            this.listConfig.section,
            (this.currentPage - 1) * this.cardsPerPage,
            this.cardsPerPage,
            this.cache.filter
        );
    }

    async preloadData() {
        const request = ++this._requestNumber;
        this.showLoading(true);
        try {
            const data = await this.loadPage();
            // A slow response must not replace a newer search/filter result.
            if (request !== this._requestNumber) return false;
            if (!data || !Array.isArray(data.list)) {
                throw new Error(data?.error || 'Ошибка загрузки данных');
            }
            this.cache[this.listConfig.cacheKey] = data;
            this.mountRows(this.listConfig.rows(data));
            return true;
        } catch (error) {
            if (request === this._requestNumber) this.showError(error.message || 'Ошибка загрузки данных');
            return false;
        } finally {
            if (request === this._requestNumber) this.showLoading(false);
        }
    }

    showLoading(show) {
        CRMFrontend.ui.loading(this, show);
    }

    showError(message) {
        CRMFrontend.ui.error(message);
    }

    mountRows(html) {
        this.root.querySelector(`.${this.listConfig.table || 'default-table'} tbody`).innerHTML = html;
        this.updatePagination();
    }

    /** A changed filter starts the list from the first page */
    initializeFilters() {
        const { filters = {}, tabs: tabsKey } = this.listConfig;
        const apply = (key, value) => {
            this.cache.filter[key] = value;
            this.currentPage = 1;
            this.preloadData();
        };
        Object.entries(filters).forEach(([selector, key]) => {
            const field = document.querySelector(selector);
            field?.addEventListener('change', () => apply(key, field.type === 'checkbox' ? field.checked : field.value));
        });
        if (!tabsKey) return;
        const tabs = document.querySelectorAll('.filter-tab');
        tabs.forEach(tab => tab.addEventListener('click', () => {
            tabs.forEach(item => item.classList.toggle('active', item === tab));
            apply(tabsKey, tab.getAttribute('data-category'));
        }));
    }

    setSearch(value) {
        this.cache.filter.search = value;
    }

    attachSearchListeners() {
        const root = document.querySelector('.search-bar');
        if (!root || this._searchRoot === root) return;
        this._searchEvents?.abort();
        this._searchRoot = root;
        this._searchEvents = new AbortController();
        const options = { signal: this._searchEvents.signal };
        const input = root.querySelector('.search-input');
        const clear = root.querySelector('.clear-btn');
        const button = root.querySelector('.search-btn');
        if (!input || !clear || !button) return;
        const toggleClear = () => { clear.style.display = input.value ? 'block' : 'none'; };
        const search = event => {
            event?.preventDefault();
            this.setSearch(input.value);
            this.currentPage = 1;
            return this.preloadData();
        };
        input.addEventListener('input', () => {
            toggleClear();
            if (!input.value) this.setSearch('');
        }, options);
        input.addEventListener('keydown', event => {
            if (event.key === 'Enter') search(event);
        }, options);
        clear.addEventListener('click', event => {
            input.value = '';
            toggleClear();
            input.focus();
            search(event);
        }, options);
        button.addEventListener('click', search, options);
        toggleClear();
    }

    updatePagination() {
        const container = this.root?.querySelector('.table-pagination');
        if (!container) return;
        const total = Number(this.cache[this.listConfig.cacheKey]?.total_num) || 0;
        this._totalPages = Math.ceil(total / this.cardsPerPage);
        const totalLabel = this.root?.querySelector('.total-count');
        if (totalLabel) {
            const list = this.cache[this.listConfig.cacheKey]?.list;
            const shown = Array.isArray(list) ? list.length : Math.min(this.cardsPerPage, total);
            const from = total && shown ? (this.currentPage - 1) * this.cardsPerPage + 1 : 0;
            const to = total && shown ? Math.min(from + shown - 1, total) : 0;
            const format = window.LANGS?.get?.('showing_range') || 'Showing {from}–{to} of {total}';
            totalLabel.textContent = format
                .replaceAll('{from}', String(from))
                .replaceAll('{to}', String(to))
                .replaceAll('{total}', String(total));
        }
        const previous = container.querySelector('.prev-arrow');
        const next = container.querySelector('.next-arrow');
        const indicator = container.querySelector('.page-indicator');
        if (!previous || !next || !indicator) return;
        if (this._paginationRoot !== container) {
            this._paginationEvents?.abort();
            this._paginationEvents = new AbortController();
            this._paginationRoot = container;
            const options = { signal: this._paginationEvents.signal };
            previous.addEventListener('click', () => {
                if (this.currentPage > 1) {
                    this.currentPage -= 1;
                    this.preloadData();
                }
            }, options);
            next.addEventListener('click', () => {
                if (this.currentPage < this._totalPages) {
                    this.currentPage += 1;
                    this.preloadData();
                }
            }, options);
        }
        indicator.innerHTML = `стр ${this.currentPage}&nbsp;из ${this._totalPages}`;
        container.classList.toggle('hidden', this._totalPages === 0);
        previous.setAttribute('aria-disabled', String(this.currentPage <= 1));
        next.setAttribute('aria-disabled', String(this.currentPage >= this._totalPages));
    }

    destroy() {
        this._requestNumber += 1;
        this._searchEvents?.abort();
        this._paginationEvents?.abort();
    }
}

window.CRMListPage = CRMListPage;
