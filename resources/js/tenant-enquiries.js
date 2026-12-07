const list = document.getElementById('tenant-enquiries-list');

if (list) {
    const loading = document.getElementById('tenant-enquiries-loading');
    const empty = document.getElementById('tenant-enquiries-empty');
    const emptyTitle = document.getElementById('tenant-enquiries-empty-title');
    const emptyMessage = document.getElementById('tenant-enquiries-empty-message');
    const error = document.getElementById('tenant-enquiries-error');
    const alertBox = document.getElementById('tenant-enquiries-alert');
    const filter = document.getElementById('tenant-enquiries-filter');
    const pagination = document.getElementById('tenant-enquiries-pagination');
    const previousButton = document.getElementById('tenant-enquiries-previous');
    const nextButton = document.getElementById('tenant-enquiries-next');
    const paginationInfo = document.getElementById('tenant-enquiries-pagination-info');

    let enquiries = [];
    let viewingRequests = [];
    let currentPage = 1;
    let lastPage = 1;
    let selectedFilter = 'all';

    const setText = (id, value) => {
        const element = document.getElementById(id);
        if (element) element.textContent = String(value);
    };

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;',
    })[char]);

    const formatDate = (value) => {
        if (!value) return 'Date unavailable';

        const date = new Date(value);

        if (Number.isNaN(date.getTime())) return 'Date unavailable';

        return new Intl.DateTimeFormat(undefined, {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
            hour: 'numeric',
            minute: '2-digit',
        }).format(date);
    };

    const statusDetails = (status) => {
        const statuses = {
            pending: { label: 'New', className: 'is-new' },
            responded: { label: 'Replied', className: 'is-replied' },
            closed: { label: 'Closed', className: 'is-closed' },
        };

        return statuses[status] || {
            label: 'Unknown',
            className: 'is-unknown',
        };
    };

    const requestIsActive = (request) => (
        ['pending', 'confirmed'].includes(String(request.status || '').toLowerCase())
    );

    const getViewingRequest = (enquiry) => viewingRequests.find((request) => (
        Number(request.property?.id) === Number(enquiry.property?.id)
        && requestIsActive(request)
    ));

    const fetchJson = async (url) => {
        const response = await fetch(url, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (response.status === 401 || response.status === 419) {
            window.location.assign('/login');
            throw new Error('Your session has expired.');
        }

        if (!response.ok) {
            throw new Error(`Request failed (${response.status}).`);
        }

        return response.json();
    };

    const fetchViewingRequests = async () => {
        const first = await fetchJson('/api/viewing-requests?page=1');
        const requests = Array.isArray(first.data) ? first.data : [];
        const pages = Number(first.last_page ?? first.meta?.last_page ?? 1);

        for (let page = 2; page <= pages; page += 1) {
            const result = await fetchJson(`/api/viewing-requests?page=${page}`);
            if (Array.isArray(result.data)) requests.push(...result.data);
        }

        return requests;
    };

    const getFilteredEnquiries = () => enquiries.filter((enquiry) => {
        if (selectedFilter === 'viewing_requested') {
            return Boolean(getViewingRequest(enquiry));
        }

        return selectedFilter === 'all' || enquiry.status === selectedFilter;
    });

    const renderSummary = (payload) => {
        const total = Number(payload.total ?? payload.meta?.total ?? enquiries.length);
        setText('tenant-enquiries-total', total);

        setText('tenant-enquiries-open', enquiries.filter((item) => item.status === 'pending').length);
        setText('tenant-enquiries-replied', enquiries.filter((item) => item.status === 'responded').length);
        setText('tenant-enquiries-closed', enquiries.filter((item) => item.status === 'closed').length);
    };

    const renderCards = () => {
        const filtered = getFilteredEnquiries();

        list.innerHTML = filtered.map((enquiry) => {
            const propertyTitle = enquiry.property?.title || 'Property enquiry';
            const status = statusDetails(enquiry.status);
            const viewingRequest = getViewingRequest(enquiry);

            return `
                <article class="tenant-enquiry-card">
                    <div class="tenant-enquiry-card-main">
                        <div class="tenant-enquiry-card-top">
                            <span class="tenant-enquiry-reference">ENQUIRY #${escapeHtml(enquiry.id)}</span>
                            <div class="tenant-enquiry-badges">
                                <span class="tenant-enquiry-status ${status.className}">
                                    ${status.label}
                                </span>
                                ${viewingRequest ? `
                                    <span class="tenant-enquiry-status is-viewing">
                                        Viewing requested
                                    </span>
                                ` : ''}
                            </div>
                        </div>

                        <h3>${escapeHtml(propertyTitle)}</h3>

                        <p class="tenant-enquiry-message">
                            ${escapeHtml(enquiry.message || 'No message preview available.')}
                        </p>

                        <div class="tenant-enquiry-meta">
                            <span>
                                <strong>Submitted</strong>
                                ${escapeHtml(formatDate(enquiry.created_at))}
                            </span>
                            <span>
                                <strong>Last activity</strong>
                                ${escapeHtml(formatDate(enquiry.last_activity_at || enquiry.created_at))}
                            </span>
                        </div>

                        <div class="tenant-enquiry-card-actions">
                            <a class="tenant-button tenant-button-secondary"
                               href="/tenant/enquiries/${encodeURIComponent(enquiry.id)}">
                                View conversation
                            </a>
                        </div>
                    </div>
                </article>
            `;
        }).join('');

        const hasItems = filtered.length > 0;

        list.hidden = !hasItems;
        empty.hidden = hasItems;
        pagination.hidden = lastPage <= 1;

        if (!hasItems) {
            emptyTitle.textContent = selectedFilter === 'all'
                ? 'No enquiries yet'
                : 'No matching enquiries';

            emptyMessage.textContent = selectedFilter === 'all'
                ? 'When you contact an owner or agent about a property, your conversations will appear here.'
                : 'There are no enquiries matching this filter on the current page.';
        }

        previousButton.disabled = currentPage <= 1;
        nextButton.disabled = currentPage >= lastPage;

        paginationInfo.textContent = `Page ${currentPage} of ${lastPage}`;
    };

    const loadEnquiries = async () => {
        loading.hidden = false;
        list.hidden = true;
        empty.hidden = true;
        error.hidden = true;
        pagination.hidden = true;
        alertBox.hidden = true;

        try {
            const [enquiryPayload, requests] = await Promise.all([
                fetchJson(`/api/enquiries?page=${currentPage}`),
                fetchViewingRequests(),
            ]);

            enquiries = Array.isArray(enquiryPayload.data) ? enquiryPayload.data : [];
            viewingRequests = requests;

            currentPage = Number(enquiryPayload.current_page ?? enquiryPayload.meta?.current_page ?? currentPage);
            lastPage = Number(enquiryPayload.last_page ?? enquiryPayload.meta?.last_page ?? 1);

            renderSummary(enquiryPayload);
            renderCards();
        } catch (exception) {
            error.hidden = false;
            alertBox.hidden = false;
            alertBox.textContent = exception.message || 'Unable to load your enquiries.';
        } finally {
            loading.hidden = true;
        }
    };

    filter.addEventListener('change', () => {
        selectedFilter = filter.value;
        renderCards();
    });

    previousButton.addEventListener('click', () => {
        if (currentPage > 1) {
            currentPage -= 1;
            loadEnquiries();
        }
    });

    nextButton.addEventListener('click', () => {
        if (currentPage < lastPage) {
            currentPage += 1;
            loadEnquiries();
        }
    });

    document.getElementById('tenant-enquiries-retry').addEventListener('click', loadEnquiries);

    loadEnquiries();
}