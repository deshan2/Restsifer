const root = document.getElementById('tenant-viewings-list');

if (root) {
    const $ = (id) => document.getElementById(id);
    const loading = $('tenant-viewings-loading');
    const empty = $('tenant-viewings-empty');
    const error = $('tenant-viewings-error');
    const alertBox = $('tenant-viewings-alert');
    const filter = $('tenant-viewings-filter');
    const pagination = $('tenant-viewings-pagination');
    const dialog = $('tenant-viewings-reschedule-dialog');
    const form = $('tenant-viewings-reschedule-form');
    const dateInput = $('tenant-viewings-new-date');
    const formError = $('tenant-viewings-reschedule-error');
    const submitButton = $('tenant-viewings-reschedule-submit');

    let requests = [];
    let currentPage = 1;
    let selectedFilter = 'all';
    let activeRequestId = null;
    const pageSize = 15;

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
    })[char]);

    const formatDate = (value) => {
        if (!value) return 'Date unavailable';
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return 'Date unavailable';

        return new Intl.DateTimeFormat(undefined, {
            day: 'numeric', month: 'short', year: 'numeric',
            hour: 'numeric', minute: '2-digit',
        }).format(date);
    };

    const statuses = {
        pending: { label: 'Pending', className: 'is-pending' },
        confirmed: { label: 'Confirmed', className: 'is-confirmed' },
        declined: { label: 'Declined', className: 'is-declined' },
        completed: { label: 'Completed', className: 'is-completed' },
        cancelled: { label: 'Cancelled', className: 'is-cancelled' },
    };

    const statusInfo = (status) => statuses[String(status || '').toLowerCase()]
        || { label: 'Unknown', className: 'is-unknown' };

    const showAlert = (message, type = 'success') => {
        alertBox.hidden = !message;
        alertBox.textContent = message || '';
        alertBox.dataset.type = type;
    };

    const apiRequest = async (url, options = {}) => {
        const headers = {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(options.headers || {}),
        };

        if (options.body) {
            headers['Content-Type'] = 'application/json';
            headers['X-CSRF-TOKEN'] =
                document.querySelector('meta[name="csrf-token"]')?.content || '';
        }

        const response = await fetch(url, {
            credentials: 'same-origin',
            ...options,
            headers,
        });

        if (response.status === 401 || response.status === 419) {
            window.location.assign('/login');
            throw new Error('Your session has expired. Please sign in again.');
        }

        let payload = {};
        try {
            payload = await response.json();
        } catch (_) {
            // Keep the HTTP status as the fallback error.
        }

        if (!response.ok) {
            const validationMessage = payload.errors
                ? Object.values(payload.errors).flat().join(' ')
                : '';
            throw new Error(validationMessage || payload.message || `Request failed (${response.status}).`);
        }

        return payload;
    };

    const loadAllRequests = async () => {
        const first = await apiRequest('/api/viewing-requests?page=1');
        const all = Array.isArray(first.data) ? [...first.data] : [];
        const lastPage = Number(first.last_page ?? first.meta?.last_page ?? 1);

        for (let page = 2; page <= lastPage; page += 1) {
            const result = await apiRequest(`/api/viewing-requests?page=${page}`);
            if (Array.isArray(result.data)) all.push(...result.data);
        }

        return all;
    };

    const filteredRequests = () => requests.filter((item) => (
        selectedFilter === 'all' || item.status === selectedFilter
    ));

    const renderSummary = () => {
        $('tenant-viewings-total').textContent = requests.length;
        $('tenant-viewings-pending').textContent =
            requests.filter((item) => item.status === 'pending').length;
        $('tenant-viewings-confirmed').textContent =
            requests.filter((item) => item.status === 'confirmed').length;
        $('tenant-viewings-completed').textContent =
            requests.filter((item) => item.status === 'completed').length;
    };

    const render = () => {
        const filtered = filteredRequests();
        const lastPage = Math.max(1, Math.ceil(filtered.length / pageSize));
        currentPage = Math.min(currentPage, lastPage);

        const start = (currentPage - 1) * pageSize;
        const visible = filtered.slice(start, start + pageSize);

        root.innerHTML = visible.map((item) => {
            const status = statusInfo(item.status);
            const canReschedule = ['pending', 'confirmed'].includes(item.status);
            const canCancel = item.status === 'pending';

            return `
                <article class="tenant-viewing-card">
                    <div class="tenant-viewing-card-main">
                        <div class="tenant-viewing-card-top">
                            <span class="tenant-viewing-reference">REQUEST #${escapeHtml(item.id)}</span>
                            <span class="tenant-viewing-status ${status.className}">
                                ${status.label}
                            </span>
                        </div>
                        <h3>${escapeHtml(item.property?.title || 'Property viewing')}</h3>
                        <div class="tenant-viewing-details">
                            <span><strong>Requested visit</strong>${escapeHtml(formatDate(item.requested_at))}</span>
                            <span><strong>Request submitted</strong>${escapeHtml(formatDate(item.created_at))}</span>
                            ${item.owner?.name ? `<span><strong>Property contact</strong>${escapeHtml(item.owner.name)}</span>` : ''}
                        </div>
                        ${item.notes ? `<p class="tenant-viewing-notes">${escapeHtml(item.notes)}</p>` : ''}
                        <div class="tenant-viewing-actions">
                            ${canReschedule ? `<button type="button" class="tenant-button tenant-button-secondary" data-reschedule="${escapeHtml(item.id)}">Reschedule</button>` : ''}
                            ${canCancel ? `<button type="button" class="tenant-button tenant-button-danger" data-cancel="${escapeHtml(item.id)}">Cancel request</button>` : ''}
                        </div>
                    </div>
                </article>
            `;
        }).join('');

        const hasItems = visible.length > 0;
        root.hidden = !hasItems;
        empty.hidden = hasItems;
        pagination.hidden = filtered.length <= pageSize;

        $('tenant-viewings-empty-title').textContent = selectedFilter === 'all'
            ? 'No viewing requests yet'
            : 'No matching viewing requests';

        $('tenant-viewings-empty-message').textContent = selectedFilter === 'all'
            ? 'When you request a property visit, your appointment details and updates will appear here.'
            : 'There are no viewing requests with this status.';

        $('tenant-viewings-previous').disabled = currentPage <= 1;
        $('tenant-viewings-next').disabled = currentPage >= lastPage;
        $('tenant-viewings-pagination-info').textContent = `Page ${currentPage} of ${lastPage}`;
    };

    const load = async () => {
        loading.hidden = false;
        root.hidden = true;
        empty.hidden = true;
        error.hidden = true;
        pagination.hidden = true;
        showAlert('');

        try {
            requests = await loadAllRequests();
            requests.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
            renderSummary();
            render();
        } catch (exception) {
            error.hidden = false;
            showAlert(exception.message || 'Unable to load viewing requests.', 'error');
        } finally {
            loading.hidden = true;
        }
    };

    const closeDialog = () => {
        if (dialog.open) dialog.close();
        activeRequestId = null;
        form.reset();
        formError.hidden = true;
        formError.textContent = '';
        submitButton.disabled = false;
    };

    const openReschedule = (id) => {
        const item = requests.find((request) => Number(request.id) === Number(id));
        if (!item || !['pending', 'confirmed'].includes(item.status)) return;

        activeRequestId = item.id;
        const current = new Date();
        current.setMinutes(current.getMinutes() - current.getTimezoneOffset());
        dateInput.min = current.toISOString().slice(0, 16);

        const requested = new Date(item.requested_at);
        if (!Number.isNaN(requested.getTime())) {
            requested.setMinutes(requested.getMinutes() - requested.getTimezoneOffset());
            dateInput.value = requested.toISOString().slice(0, 16);
        } else {
            dateInput.value = '';
        }

        formError.hidden = true;
        dialog.showModal();
    };

    root.addEventListener('click', async (event) => {
        const rescheduleButton = event.target.closest('[data-reschedule]');
        if (rescheduleButton) {
            openReschedule(rescheduleButton.dataset.reschedule);
            return;
        }

        const cancelButton = event.target.closest('[data-cancel]');
        if (!cancelButton) return;

        const id = cancelButton.dataset.cancel;
        const item = requests.find((request) => Number(request.id) === Number(id));
        if (!item || item.status !== 'pending') return;

        if (!window.confirm('Cancel this property viewing request?')) return;

        cancelButton.disabled = true;
        try {
            await apiRequest(`/api/viewing-requests/${encodeURIComponent(id)}/cancel`, {
                method: 'PATCH',
                body: JSON.stringify({}),
            });
            showAlert('Viewing request cancelled successfully.');
            await load();
        } catch (exception) {
            cancelButton.disabled = false;
            showAlert(exception.message || 'Unable to cancel this request.', 'error');
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!activeRequestId || !dateInput.value) return;

        const selectedDate = new Date(dateInput.value);
        if (Number.isNaN(selectedDate.getTime()) || selectedDate <= new Date()) {
            formError.textContent = 'Choose a date and time in the future.';
            formError.hidden = false;
            return;
        }

        submitButton.disabled = true;
        formError.hidden = true;

        try {
            await apiRequest(`/api/viewing-requests/${encodeURIComponent(activeRequestId)}/reschedule`, {
                method: 'PATCH',
                body: JSON.stringify({ requested_at: selectedDate.toISOString() }),
            });
            closeDialog();
            showAlert('Viewing request rescheduled. It is now pending review.');
            await load();
        } catch (exception) {
            formError.textContent = exception.message || 'Unable to reschedule this request.';
            formError.hidden = false;
            submitButton.disabled = false;
        }
    });

    dialog.querySelectorAll('[data-close-reschedule]').forEach((button) => {
        button.addEventListener('click', closeDialog);
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) closeDialog();
    });

    filter.addEventListener('change', () => {
        selectedFilter = filter.value;
        currentPage = 1;
        render();
    });

    $('tenant-viewings-previous').addEventListener('click', () => {
        if (currentPage > 1) {
            currentPage -= 1;
            render();
        }
    });

    $('tenant-viewings-next').addEventListener('click', () => {
        currentPage += 1;
        render();
    });

    $('tenant-viewings-retry').addEventListener('click', load);

    load();
}