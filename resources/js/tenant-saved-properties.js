(() => {
    'use strict';

    const grid = document.getElementById('tenant-saved-grid');
    if (!grid) return;

    const loading = document.getElementById('tenant-saved-loading');
    const empty = document.getElementById('tenant-saved-empty');
    const errorBox = document.getElementById('tenant-saved-error');
    const alertBox = document.getElementById('tenant-saved-alert');
    const pagination = document.getElementById('tenant-saved-pagination');
    const totalElement = document.getElementById('tenant-saved-total');
    const pageLabel = document.getElementById('tenant-saved-page-label');
    const paginationInfo = document.getElementById('tenant-saved-pagination-info');
    const previousButton = document.getElementById('tenant-saved-previous');
    const nextButton = document.getElementById('tenant-saved-next');
    const retryButton = document.getElementById('tenant-saved-retry');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    let currentPage = 1;
    let lastPage = 1;
    let isLoading = false;

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    })[char]);

    const formatDate = (value) => {
        if (!value) return 'Date unavailable';

        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return 'Date unavailable';

        return new Intl.DateTimeFormat('en-LK', {
            day: 'numeric',
            month: 'short',
            year: 'numeric'
        }).format(date);
    };

    const formatMoney = (value, currency) => {
        const amount = Number(value);
        if (!Number.isFinite(amount)) return 'Contact for price';

        try {
            return new Intl.NumberFormat('en-LK', {
                style: 'currency',
                currency: currency || 'LKR',
                maximumFractionDigits: 0
            }).format(amount);
        } catch {
            return `${escapeHtml(currency || 'LKR')} ${amount.toLocaleString('en-LK')}`;
        }
    };

    const showAlert = (message, type = 'success') => {
        alertBox.textContent = message;
        alertBox.className = `tenant-saved-alert is-${type}`;
        alertBox.hidden = false;
    };

    const hideAlert = () => {
        alertBox.hidden = true;
        alertBox.textContent = '';
    };

    const setLoading = (active) => {
        loading.hidden = !active;
        if (active) {
            grid.hidden = true;
            empty.hidden = true;
            errorBox.hidden = true;
            pagination.hidden = true;
        }
    };

    const propertyImage = (property) => {
        const image = property.images?.[0];

        if (!image?.image_path) {
            return '<div class="tenant-saved-image-placeholder"><span aria-hidden="true">⌂</span><small>Rentsifer property</small></div>';
        }

        const path = String(image.image_path).replace(/^\/+/, '');
        const src = `/storage/${path}`;

        return `<img src="${escapeHtml(src)}" alt="${escapeHtml(image.alt_text || property.title || 'Property image')}" loading="lazy" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
            <div class="tenant-saved-image-placeholder" hidden><span aria-hidden="true">⌂</span><small>Image unavailable</small></div>`;
    };

    const renderProperty = (item) => {
        const property = item.property || {};
        const propertyId = Number(item.property_id || property.id);
        const title = property.title || 'Untitled property';
        const propertyType = property.property_type?.name || 'Property';
        const location = [
            property.area?.area_name,
            property.city?.city_name
        ].filter(Boolean).join(', ') || 'Location not specified';

        const features = [
            property.bedrooms != null ? `<span><strong>${escapeHtml(property.bedrooms)}</strong> beds</span>` : '',
            property.bathrooms != null ? `<span><strong>${escapeHtml(property.bathrooms)}</strong> baths</span>` : '',
            property.size != null ? `<span><strong>${escapeHtml(property.size)}</strong> ${escapeHtml(property.size_unit || '')}</span>` : ''
        ].filter(Boolean).join('');

        const rentPeriod = property.rent_period
            ? ` / ${escapeHtml(String(property.rent_period).replaceAll('_', ' '))}`
            : '';

        const availability = property.available_from
            ? `Available from ${escapeHtml(formatDate(property.available_from))}`
            : 'Contact for availability';

        const detailsUrl = `/properties/${encodeURIComponent(propertyId)}`;

        return `
            <article class="tenant-saved-card" data-saved-id="${escapeHtml(item.id)}" data-property-id="${escapeHtml(propertyId)}">
                <div class="tenant-saved-card-image">
                    ${propertyImage(property)}
                    <span class="tenant-saved-type">${escapeHtml(propertyType)}</span>
                </div>

                <div class="tenant-saved-card-body">
                    <div class="tenant-saved-price">
                        <strong>${formatMoney(property.rent, property.currency)}</strong>
                        <span>${rentPeriod}</span>
                    </div>

                    <h3>${escapeHtml(title)}</h3>
                    <p class="tenant-saved-location"><span aria-hidden="true">⌖</span> ${escapeHtml(location)}</p>

                    ${features ? `<div class="tenant-saved-features">${features}</div>` : ''}

                    <div class="tenant-saved-availability">${availability}</div>
                    <div class="tenant-saved-date">Saved ${escapeHtml(formatDate(item.saved_at))}</div>

                    <div class="tenant-saved-card-actions">
                        <a href="${detailsUrl}" class="tenant-primary-button">View property</a>
                        <button type="button" class="tenant-remove-saved" data-remove-property="${escapeHtml(propertyId)}" aria-label="Remove ${escapeHtml(title)} from saved properties">
                            Remove
                        </button>
                    </div>
                </div>
            </article>
        `;
    };

    const updatePagination = (payload) => {
        const meta = payload.meta || {};
        currentPage = Number(meta.current_page || 1);
        lastPage = Number(meta.last_page || 1);

        const total = Number(meta.total ?? payload.total ?? 0);
        totalElement.textContent = total.toLocaleString('en-LK');
        pageLabel.textContent = total ? `${total} saved` : '';

        pagination.hidden = lastPage <= 1;
        paginationInfo.textContent = `Page ${currentPage} of ${lastPage}`;
        previousButton.disabled = currentPage <= 1;
        nextButton.disabled = currentPage >= lastPage;
    };

    async function loadSavedProperties(page = 1) {
        if (isLoading) return;

        isLoading = true;
        hideAlert();
        setLoading(true);

        try {
            const response = await fetch(`/api/saved-properties?page=${page}`, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            if (response.status === 401 || response.status === 419) {
                window.location.assign('/login');
                return;
            }

            const payload = await response.json().catch(() => ({}));

            if (!response.ok) {
                throw new Error(payload.message || 'Unable to load your saved properties.');
            }

            const items = Array.isArray(payload.data) ? payload.data : [];
            updatePagination(payload);

            if (!items.length) {
                grid.hidden = true;
                empty.hidden = false;
                pagination.hidden = true;
                return;
            }

            grid.innerHTML = items.map(renderProperty).join('');
            grid.hidden = false;
            empty.hidden = true;
        } catch (error) {
            errorBox.textContent = error.message || 'Unable to load your saved properties.';
            errorBox.hidden = false;
            grid.hidden = true;
        } finally {
            loading.hidden = true;
            isLoading = false;
        }
    }

    async function removeSavedProperty(propertyId, button) {
        const card = button.closest('.tenant-saved-card');
        const title = card?.querySelector('h3')?.textContent || 'this property';

        if (!window.confirm(`Remove "${title}" from your saved properties?`)) return;

        button.disabled = true;
        button.textContent = 'Removing...';
        hideAlert();

        try {
            const response = await fetch(`/api/saved-properties/${encodeURIComponent(propertyId)}`, {
                method: 'DELETE',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrf
                }
            });

            if (response.status === 401 || response.status === 419) {
                window.location.assign('/login');
                return;
            }

            const payload = await response.json().catch(() => ({}));

            if (!response.ok) {
                throw new Error(payload.message || 'Unable to remove this saved property.');
            }

            showAlert('Property removed from your saved collection.');

            // Refresh the current page. If its last item was removed,
            // move back one page when possible.
            const remainingCards = grid.querySelectorAll('.tenant-saved-card').length - 1;

            if (remainingCards === 0 && currentPage > 1) {
                await loadSavedProperties(currentPage - 1);
            } else {
                await loadSavedProperties(currentPage);
            }
        } catch (error) {
            button.disabled = false;
            button.textContent = 'Remove';
            showAlert(error.message || 'Unable to remove this property.', 'error');
        }
    }

    grid.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-property]');
        if (!button) return;

        removeSavedProperty(button.dataset.removeProperty, button);
    });

    previousButton.addEventListener('click', () => {
        if (currentPage > 1) loadSavedProperties(currentPage - 1);
    });

    nextButton.addEventListener('click', () => {
        if (currentPage < lastPage) loadSavedProperties(currentPage + 1);
    });

    retryButton.addEventListener('click', () => loadSavedProperties(currentPage));

    loadSavedProperties();
})();