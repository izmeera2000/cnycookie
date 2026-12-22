(() => {
    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;
        if (!target) {
            return;
        }

        const quantityStep = target.closest('[data-cart-step]');
        if (quantityStep) {
            const form = quantityStep.closest('form[data-cart-form]');
            const input = form?.elements.quantity;
            if (!form || !(input instanceof HTMLInputElement)) {
                return;
            }

            const step = Number(quantityStep.dataset.cartStep);
            const nextQuantity = Number(input.value) + step;
            if (nextQuantity < Number(input.min) || nextQuantity > Number(input.max)) {
                return;
            }

            input.value = String(nextQuantity);
            form.requestSubmit();
            return;
        }

        const trigger = target.closest('[data-open-summary]');
        if (trigger) {
            const dialog = document.getElementById(trigger.dataset.openSummary);
            if (dialog instanceof HTMLDialogElement && !dialog.open) {
                dialog.showModal();
            }

            return;
        }

        const submitCheckout = target.closest('[data-submit-checkout]');
        if (submitCheckout) {
            const dialog = submitCheckout.closest('dialog');
            if (dialog instanceof HTMLDialogElement && dialog.open) {
                dialog.close();
            }

            const form = document.getElementById('checkout-form');
            if (form instanceof HTMLFormElement) {
                form.requestSubmit();
            }

            return;
        }

        const closeButton = target.closest('[data-close-summary]');
        if (closeButton) {
            const dialog = closeButton.closest('dialog');
            if (dialog instanceof HTMLDialogElement && dialog.open) {
                dialog.close();
            }

            return;
        }

        const dialog = target.closest('dialog[data-summary-dialog]');
        if (dialog && target === dialog && dialog.open) {
            dialog.close();
        }
    });

    const toastRegion = document.getElementById('toast-container');
    if (!toastRegion || !window.fetch || !window.FormData) {
        return;
    }

    const showToast = (message, type) => {
        const toast = document.createElement('div');
        const text = document.createElement('span');
        const dismissButton = document.createElement('button');
        let timeout;

        toast.className = `toast toast-${type}`;
        toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
        text.className = 'toast-message';
        text.textContent = message;
        dismissButton.className = 'toast-dismiss';
        dismissButton.type = 'button';
        dismissButton.setAttribute('aria-label', 'Dismiss notification');
        dismissButton.textContent = '×';
        toast.append(text, dismissButton);
        toastRegion.append(toast);

        const dismiss = () => {
            window.clearTimeout(timeout);
            toast.classList.add('toast-hiding');
            window.setTimeout(() => toast.remove(), 180);
        };

        dismissButton.addEventListener('click', dismiss);
        timeout = window.setTimeout(dismiss, 4000);
    };

    const updateCartCount = (count) => {
        document.querySelectorAll('.cart-count').forEach((counter) => {
            counter.textContent = String(count);
        });

        const cartLink = document.querySelector('.cart-link');
        if (cartLink) {
            cartLink.setAttribute('aria-label', `Shopping cart, ${count} items`);
        }
    };

    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('form[data-cart-form]');
        if (!form) {
            return;
        }

        event.preventDefault();
        const controls = form.querySelectorAll('[data-cart-step], input[name="quantity"]');
        const body = new FormData(form);

        controls.forEach((control) => {
            control.disabled = true;
        });

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
            const response = await window.fetch(form.action, {
                method: 'POST',
                body,
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
                },
            });

            let result;
            try {
                result = await response.json();
            } catch {
                throw new Error('The cart could not be updated. Please refresh and try again.');
            }

            if (!response.ok) {
                const validationMessage = result.errors
                    ? Object.values(result.errors).flat()[0]
                    : null;
                throw new Error(validationMessage || result.message || 'The cart could not be updated.');
            }

            if (typeof result.cart_count !== 'number' || typeof result.cart_html !== 'string') {
                throw new Error('The cart response was incomplete. Please refresh and try again.');
            }

            updateCartCount(result.cart_count);

            const cartContent = document.querySelector('[data-cart-content]');
            if (cartContent) {
                cartContent.innerHTML = result.cart_html;
            }

            showToast(result.message, 'success');
        } catch (error) {
            showToast(error instanceof Error ? error.message : 'The cart could not be updated.', 'error');
        } finally {
            controls.forEach((control) => {
                control.disabled = false;
            });
        }
    });
})();
