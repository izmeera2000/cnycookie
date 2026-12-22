document.addEventListener('DOMContentLoaded', () => {
    document.addEventListener('submit', async (event) => {
        const filterForm = event.target.closest('form[data-orders-filter-form]');
        const statusForm = event.target.closest('form[data-order-status-form]');
        if (!filterForm && !statusForm) {
            return;
        }

        event.preventDefault();
        const form = filterForm || statusForm;
        const submitButton = form.querySelector('button[type="submit"]');
        const originalButtonText = submitButton?.textContent;
        if (submitButton) {
            submitButton.disabled = true;
        }

        try {
            const response = await fetch(buildRequestUrl(form), {
                method: filterForm ? 'GET' : 'POST',
                body: filterForm ? undefined : new FormData(form),
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                },
            });
            const result = await response.json();
            if (!response.ok) {
                throw new Error(result.message || Object.values(result.errors || {}).flat()[0] || 'The request could not be completed.');
            }

            let html = result.html;
            if (statusForm) {
                const refreshResponse = await fetch(window.location.href, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });
                const refreshResult = await refreshResponse.json();
                if (!refreshResponse.ok || typeof refreshResult.html !== 'string') {
                    throw new Error('The orders page could not be refreshed.');
                }
                html = refreshResult.html;
            }

            if (typeof html !== 'string') {
                throw new Error('The server response was incomplete.');
            }

            const page = document.querySelector('[data-admin-orders-page]');
            if (!page) {
                throw new Error('The orders page could not be updated.');
            }

            page.outerHTML = html;
            cleanupModalState();
            if (result.url) {
                window.history.pushState({}, '', result.url);
            }

            if (statusForm) {
                window.showAdminToast?.(result.message || 'Order status updated.', 'success');
            }
        } catch (error) {
            window.showAdminToast?.(error instanceof Error ? error.message : 'The request could not be completed.', 'error');
        } finally {
            if (submitButton) {
                submitButton.disabled = false;
                submitButton.textContent = originalButtonText;
            }
        }
    });
});

function buildRequestUrl(form) {
    const url = new URL(form.action, window.location.origin);
    if (form.matches('[data-orders-filter-form]')) {
        const data = new FormData(form);
        for (const [key, value] of data.entries()) {
            if (value !== '') {
                url.searchParams.set(key, String(value));
            }
        }
    }

    return url;
}

function cleanupModalState() {
    document.querySelectorAll('.modal-backdrop').forEach((backdrop) => backdrop.remove());
    document.body.classList.remove('modal-open');
    document.body.style.removeProperty('overflow');
    document.body.style.removeProperty('padding-right');
}
