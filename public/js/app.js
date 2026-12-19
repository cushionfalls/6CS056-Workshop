window.AppHelpers = {
    escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#39;');
    },

    getCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
    },

    buildRowActions(basePath, id) {
        const safeId = encodeURIComponent(id);
        const csrfToken = this.escapeHtml(this.getCsrfToken());

        return `
            <div class="flex items-center gap-2 whitespace-nowrap">
                <a href="${basePath}/${safeId}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-gray-50 transition">View</a>
                <a href="${basePath}/${safeId}/edit" class="inline-flex items-center rounded-md border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-800 hover:bg-amber-100 transition">Edit</a>
                <form action="${basePath}/${safeId}" method="POST" class="inline"
                      onsubmit="return confirm('Are you sure you want to delete this record?')">
                    <input type="hidden" name="_token" value="${csrfToken}" autocomplete="off">
                    <input type="hidden" name="_method" value="DELETE">
                    <button type="submit" class="inline-flex items-center rounded-md bg-red-600 px-2.5 py-1 text-xs font-medium text-white shadow-xs hover:bg-red-700 cursor-pointer transition">Delete</button>
                </form>
            </div>
        `;
    },

    showError(element, message) {
        if (!element) {
            return;
        }
        element.textContent = message;
        element.hidden = false;
    },

    clearError(element) {
        if (!element) {
            return;
        }
        element.textContent = '';
        element.hidden = true;
    },

    async fetchJson(url, signal) {
        const response = await fetch(url, {
            signal,
            headers: { Accept: 'application/json' },
        });

        if (!response.ok) {
            throw new Error(`Request failed with status ${response.status}`);
        }

        return response.json();
    },
};
