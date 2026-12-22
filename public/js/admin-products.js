document.addEventListener('DOMContentLoaded', () => {
    const productTableBody = document.getElementById('product-table-body');
    const productCount = document.getElementById('product-count');
    const toastElement = document.getElementById('product-toast');
    const editForm = document.querySelector('[data-product-form="update"]');
    const editModal = document.getElementById('editProductModal');

    function updateCommissionLimit(select) {
        const form = select.closest('form');
        if (!form) {
            return;
        }

        form.elements.commission_rate.max = select.value === 'fixed' ? '999.99' : '100';
    }

    document.querySelectorAll('select[data-commission-type]').forEach((select) => {
        select.addEventListener('change', () => updateCommissionLimit(select));
        updateCommissionLimit(select);
    });

    editModal.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;
        if (!trigger || !trigger.matches('[data-edit-product]')) {
            return;
        }

        editForm.action = trigger.dataset.updateUrl;
        editForm.elements.name.value = trigger.dataset.name;
        editForm.elements.category.value = trigger.dataset.category;
        editForm.elements.price.value = trigger.dataset.price;
        editForm.elements.commission_type.value = trigger.dataset.commissionType;
        updateCommissionLimit(editForm.elements.commission_type);
        editForm.elements.commission_rate.value = trigger.dataset.commissionRate;
        editForm.elements.stock.value = trigger.dataset.stock;
        editForm.elements.image_url.value = trigger.dataset.imageUrl;
        editForm.elements.image.value = '';
        updateImagePreview(editForm, trigger.dataset.imageUrl);
        editForm.elements.description.value = trigger.dataset.description;
        editForm.elements.is_featured.checked = trigger.dataset.featured === '1';
        editForm.elements.is_active.checked = trigger.dataset.active === '1';
    });

    document.querySelectorAll('[data-product-form]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearFormErrors(form);

            const submitButton = form.querySelector('button[type="submit"]');
            const originalButtonText = submitButton.textContent.trim();
            submitButton.disabled = true;
            submitButton.textContent = 'Saving...';

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: new FormData(form),
                });
                let result;

                try {
                    result = await response.json();
                } catch {
                    throw new Error('The server returned an unexpected response. Please refresh and try again.');
                }

                if (response.status === 422) {
                    showFormErrors(form, Object.values(result.errors || {}).flat());
                    return;
                }

                if (!response.ok) {
                    throw new Error(result.message || 'The cookie could not be saved. Please try again.');
                }

                if (productTableBody) {
                    updateProductRow(result);
                }

                const activeProductsCount = document.querySelector('[data-active-product-count]');
                if (activeProductsCount) {
                    activeProductsCount.textContent = String(result.active_products_count);
                }

                bootstrap.Modal.getOrCreateInstance(form.closest('.modal')).hide();

                if (form.dataset.productForm === 'create') {
                    form.reset();
                    updateCommissionLimit(form.elements.commission_type);
                    resetImagePreview(form);
                }

                showToast(result.message);
            } catch (error) {
                showFormErrors(form, [error instanceof Error ? error.message : 'The cookie could not be saved. Please try again.']);
            } finally {
                submitButton.disabled = false;
                submitButton.textContent = originalButtonText;
            }
        });

    });

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!form.matches('.visibility-toggle-form')) {
            return;
        }

        event.preventDefault();

        const submitButton = form.querySelector('button[type="submit"]');
        submitButton.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: new FormData(form),
            });
            let result;

            try {
                result = await response.json();
            } catch {
                throw new Error('The server returned an unexpected response. Please refresh and try again.');
            }

            if (!response.ok) {
                throw new Error(result.message || 'The cookie visibility could not be changed. Please try again.');
            }

            updateProductRow(result);

            const activeProductsCount = document.querySelector('[data-active-product-count]');
            if (activeProductsCount) {
                activeProductsCount.textContent = String(result.active_products_count);
            }

            showToast(result.message);
        } catch (error) {
            showToast(
                error instanceof Error ? error.message : 'The cookie visibility could not be changed. Please try again.',
                'danger',
            );
        } finally {
            submitButton.disabled = false;
        }
    });

    function updateProductRow(result) {
        const template = document.createElement('template');
        template.innerHTML = result.product_html.trim();
        const row = template.content.firstElementChild;

        if (!row || row.tagName !== 'TR') {
            throw new Error('The saved cookie could not be added to the menu. Please refresh and try again.');
        }

        const existingRow = productTableBody.querySelector(`[data-product-row-id="${result.product_id}"]`);
        if (existingRow) {
            existingRow.replaceWith(row);
        } else {
            productTableBody.querySelector('[data-empty-products]')?.remove();
            productTableBody.append(row);
        }

        const rows = [...productTableBody.querySelectorAll('[data-product-row-id]')]
            .sort((left, right) => left.dataset.productName.localeCompare(right.dataset.productName));
        rows.forEach((productRow) => productTableBody.append(productRow));
        productCount.textContent = String(rows.length);
    }

    function showFormErrors(form, messages) {
        const errorBox = form.querySelector('.product-form-errors');
        const list = document.createElement('ul');
        list.className = 'mb-0';

        messages.forEach((message) => {
            const item = document.createElement('li');
            item.textContent = message;
            list.append(item);
        });

        errorBox.replaceChildren(list);
        errorBox.classList.remove('d-none');
    }

    function clearFormErrors(form) {
        const errorBox = form.querySelector('.product-form-errors');
        errorBox.replaceChildren();
        errorBox.classList.add('d-none');
    }

    document.querySelectorAll('[data-product-image-input]').forEach((input) => {
        input.addEventListener('change', () => {
            const form = input.closest('form');
            const file = input.files[0];

            if (!file) {
                resetImagePreview(form);
                return;
            }

            const previewUrl = URL.createObjectURL(file);
            const previousPreviewUrl = form.dataset.imagePreviewUrl;
            if (previousPreviewUrl) {
                URL.revokeObjectURL(previousPreviewUrl);
            }
            form.dataset.imagePreviewUrl = previewUrl;
            updateImagePreview(form, previewUrl);
        });
    });

    function updateImagePreview(form, imageUrl) {
        const preview = form.querySelector('[data-product-image-preview]');
        const placeholder = form.querySelector('[data-product-image-placeholder]');

        if (!imageUrl) {
            resetImagePreview(form);
            return;
        }

        preview.src = imageUrl;
        preview.hidden = false;
        placeholder.hidden = true;
    }

    function resetImagePreview(form) {
        const preview = form.querySelector('[data-product-image-preview]');
        const placeholder = form.querySelector('[data-product-image-placeholder]');

        preview.removeAttribute('src');
        preview.hidden = true;
        placeholder.hidden = false;

        if (form.dataset.imagePreviewUrl) {
            URL.revokeObjectURL(form.dataset.imagePreviewUrl);
            delete form.dataset.imagePreviewUrl;
        }
    }

    function showToast(message, variant = 'success') {
        toastElement.querySelector('.toast-body').textContent = message;
        toastElement.classList.toggle('text-bg-success', variant === 'success');
        toastElement.classList.toggle('text-bg-danger', variant === 'danger');
        bootstrap.Toast.getOrCreateInstance(toastElement).show();
    }
});
