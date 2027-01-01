CRMFrontend.api = {
    /** Action of a section; empty fields and "all" are not sent */
    post(section, action, fields = {}) {
        const body = new FormData();
        body.append('action', action);
        Object.entries(fields).forEach(([key, value]) => {
            const empty = value === undefined || value === null || value === false || value === '';
            if (!empty && (value !== 'all' || key === 'search')) body.append(key, value);
        });
        return this.json(`/ajax/${section}/`, { method: 'POST', body });
    },

    /** Page of a section's list */
    list(section, offset, limit, filters = {}) {
        return this.post(section, 'get_list', { offset, limit, ...filters });
    },

    // Keep payloads and response shapes intact; HTML/PDF use their own readers.
    async json(url, options, errorMessage = 'Ошибка загрузки данных') {
        const response = await fetch(url, options);
        if (!response.ok) throw new Error(errorMessage);
        return response.json();
    }
};
