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

    buildRowActions(basePath, id, canManage = true) {
        const safeId = encodeURIComponent(id);
        const viewLink = `<a href="${basePath}/${safeId}">View</a>`;

        if (!canManage) {
            return viewLink;
        }

        const csrfToken = this.escapeHtml(this.getCsrfToken());

        return `
            ${viewLink}
            <a href="${basePath}/${safeId}/edit">Edit</a>
            <form action="${basePath}/${safeId}" method="POST" class="inline-form"
                  onsubmit="return confirm('Are you sure you want to delete this record?')">
                <input type="hidden" name="_token" value="${csrfToken}" autocomplete="off">
                <input type="hidden" name="_method" value="DELETE">
                <button type="submit" class="btn">Delete</button>
            </form>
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
