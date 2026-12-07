(() => {
    const root = document.getElementById('tenantEnquiryDetails');
    if (!root) return;

    const enquiryId = root.dataset.enquiryId;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    const el = (id) => document.getElementById(id);

    const state = {
        enquiry: null,
        messages: [],
        currentPage: 1,
        lastPage: 1,
        loadingOlder: false,
    };

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;',
    })[char]);

    const formatDate = (value) => {
        if (!value) return '—';
        const date = new Date(value);
        return Number.isNaN(date.getTime())
            ? '—'
            : new Intl.DateTimeFormat(undefined, {
                dateStyle: 'medium',
                timeStyle: 'short',
            }).format(date);
    };

    const request = async (url, options = {}) => {
        const headers = {
            Accept: 'application/json',
            ...(options.body ? { 'Content-Type': 'application/json' } : {}),
            ...(options.method && options.method !== 'GET' ? { 'X-CSRF-TOKEN': csrfToken ?? '' } : {}),
            ...options.headers,
        };

        const response = await fetch(url, {
            credentials: 'same-origin',
            ...options,
            headers,
        });

        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
            const validationMessage = data.errors
                ? Object.values(data.errors).flat().join(' ')
                : null;

            throw new Error(validationMessage || data.message || 'Something went wrong. Please try again.');
        }

        return data;
    };

    const showError = (message) => {
        const error = el('enquiryPageError');
        error.textContent = message;
        error.hidden = false;
    };

    const statusLabel = (status) => ({
        pending: 'Awaiting reply',
        responded: 'Replied',
        closed: 'Closed',
    })[status] || status || 'Unknown';

    const renderStatus = () => {
        const status = state.enquiry?.status || 'pending';
        const badge = el('enquiryStatus');

        badge.textContent = statusLabel(status);
        badge.className = `tenant-status-badge is-${escapeHtml(status)}`;

        const closed = status === 'closed';
        el('replySection').hidden = closed;
        el('closedEnquiryNotice').hidden = !closed;
        el('closeEnquiryButton').hidden = closed;
        el('closeEnquiryButton').disabled = false;
    };

    const renderEnquiry = (enquiry) => {
        state.enquiry = enquiry;

        el('enquiryPropertyTitle').textContent = enquiry.property?.title || 'Property enquiry';
        el('enquiryReference').textContent = `Enquiry #${enquiry.id}`;
        el('enquiryCreatedAt').textContent = formatDate(enquiry.created_at);
        el('enquiryLastActivity').textContent = formatDate(enquiry.last_activity_at);

        const propertyLink = el('enquiryPropertyLink');
        if (enquiry.property?.id) {
            propertyLink.href = `/properties/${encodeURIComponent(enquiry.property.id)}`;
            propertyLink.hidden = false;
        } else {
            propertyLink.hidden = true;
        }

        el('reportEnquiryButton').disabled = false;
        renderStatus();
    };

    const renderMessages = () => {
        const container = el('conversationMessages');
        const messages = [...state.messages].sort((a, b) => {
            const first = new Date(a.sent_at).getTime() || 0;
            const second = new Date(b.sent_at).getTime() || 0;
            return first - second || Number(a.id || 0) - Number(b.id || 0);
        });

        el('conversationMessageCount').textContent =
            `${messages.length} ${messages.length === 1 ? 'message' : 'messages'}`;

        if (!messages.length) {
            container.innerHTML = '<div class="tenant-state-card"><p>No replies yet. Your original enquiry is shown when available.</p></div>';
            return;
        }

        container.innerHTML = messages.map((message) => {
            const senderId = Number(message.sender?.id);
            const tenantId = Number(state.enquiry?.tenant?.id);
            const ownerId = Number(state.enquiry?.owner?.id);
            const isTenant = senderId === tenantId;
            const isOwner = senderId === ownerId;
            const senderLabel = isTenant ? 'You' : (isOwner ? 'Property owner' : 'Property team');
            const ownMessage = isTenant;
            const reportButton = !ownMessage && !message.isInitial
                ? `<button type="button" class="tenant-message-report" data-report-message="${Number(message.id)}">Report message</button>`
                : '';

            return `
                <article class="tenant-message ${ownMessage ? 'is-own' : 'is-received'}">
                    <div class="tenant-message-header">
                        <strong>${escapeHtml(senderLabel)}</strong>
                        <time>${escapeHtml(formatDate(message.sent_at))}</time>
                    </div>
                    <p>${escapeHtml(message.message_text).replace(/\n/g, '<br>')}</p>
                    ${reportButton}
                </article>
            `;
        }).join('');
    };

    const loadEnquiry = async () => {
        const result = await request(`/api/enquiries/${encodeURIComponent(enquiryId)}`);
        if (!result.data) throw new Error('Enquiry details could not be loaded.');
        renderEnquiry(result.data);

        state.messages = state.messages.filter((message) => !message.isInitial);

        if (result.data.message) {
            state.messages.push({
                id: `initial-${result.data.id}`,
                message_text: result.data.message,
                sent_at: result.data.created_at,
                sender: result.data.tenant,
                isInitial: true,
            });
        }
    };

    const loadMessages = async (page = 1) => {
        const result = await request(
            `/api/enquiries/${encodeURIComponent(enquiryId)}/messages?page=${page}`
        );

        const messages = Array.isArray(result.data) ? result.data : [];

        state.messages = page === 1
            ? [...state.messages.filter((message) => message.isInitial), ...messages]
            : [...state.messages, ...messages];

        state.currentPage = result.current_page || page;
        state.lastPage = result.last_page || 1;
        state.loadingOlder = false;

        el('conversationPagination').hidden = state.currentPage >= state.lastPage;
        el('loadOlderMessagesButton').disabled = false;

        renderMessages();
    };

    const openReportDialog = (messageId = '') => {
        el('reportTargetMessageId').value = messageId;
        el('enquiryReportError').hidden = true;
        el('enquiryReportForm').reset();
        el('reportTargetMessageId').value = messageId;
        el('enquiryReportDialog').hidden = false;
        el('enquiryReportCategory').focus();
    };

    const closeReportDialog = () => {
        el('enquiryReportDialog').hidden = true;
    };

    el('conversationMessages').addEventListener('click', (event) => {
        const button = event.target.closest('[data-report-message]');
        if (button) openReportDialog(button.dataset.reportMessage);
    });

    el('reportEnquiryButton').addEventListener('click', () => openReportDialog());

    el('closeEnquiryReportDialog').addEventListener('click', closeReportDialog);
    el('cancelEnquiryReport').addEventListener('click', closeReportDialog);

    el('enquiryReportDialog').addEventListener('click', (event) => {
        if (event.target === el('enquiryReportDialog')) closeReportDialog();
    });

    el('loadOlderMessagesButton').addEventListener('click', async () => {
        if (state.loadingOlder || state.currentPage >= state.lastPage) return;

        state.loadingOlder = true;
        el('loadOlderMessagesButton').disabled = true;

        try {
            await loadMessages(state.currentPage + 1);
        } catch (error) {
            state.loadingOlder = false;
            el('loadOlderMessagesButton').disabled = false;
            showError(error.message);
        }
    });

    el('enquiryReplyMessage').addEventListener('input', (event) => {
        el('replyCharacterCount').textContent = `${event.target.value.length} / 5000`;
    });

    el('enquiryReplyForm').addEventListener('submit', async (event) => {
        event.preventDefault();

        const textarea = el('enquiryReplyMessage');
        const button = el('sendReplyButton');
        const message = textarea.value.trim();

        if (!message || state.enquiry?.status === 'closed') return;

        button.disabled = true;
        button.textContent = 'Sending...';

        try {
            const result = await request(`/api/enquiries/${encodeURIComponent(enquiryId)}/messages`, {
                method: 'POST',
                body: JSON.stringify({ message_text: message }),
            });

            if (result.data) {
                state.messages.push(result.data);
                textarea.value = '';
                el('replyCharacterCount').textContent = '0 / 5000';
                renderMessages();
            }

            await loadEnquiry();
            renderMessages();
        } catch (error) {
            showError(error.message);
        } finally {
            button.disabled = false;
            button.textContent = 'Send message';
        }
    });

    el('closeEnquiryButton').addEventListener('click', async () => {
        if (!window.confirm('Are you sure you want to close this enquiry? You will no longer be able to send messages.')) {
            return;
        }

        const button = el('closeEnquiryButton');
        button.disabled = true;
        button.textContent = 'Closing...';

        try {
            await request(`/api/enquiries/${encodeURIComponent(enquiryId)}/close`, {
                method: 'PATCH',
                body: JSON.stringify({}),
            });

            await loadEnquiry();
        } catch (error) {
            showError(error.message);
            button.disabled = false;
            button.textContent = 'Close enquiry';
        }
    });

    el('enquiryReportForm').addEventListener('submit', async (event) => {
        event.preventDefault();

        const button = el('submitEnquiryReport');
        const errorBox = el('enquiryReportError');
        const messageId = el('reportTargetMessageId').value;
        const reason = el('enquiryReportReason').value.trim();

        if (reason.length < 10 || reason.length > 255) {
            errorBox.textContent = 'Please enter between 10 and 255 characters.';
            errorBox.hidden = false;
            return;
        }

        const payload = {
            enquiry_id: Number(enquiryId),
            category: el('enquiryReportCategory').value,
            reason,
        };

        if (messageId) payload.message_id = Number(messageId);

        button.disabled = true;
        button.textContent = 'Submitting...';
        errorBox.hidden = true;

        try {
            await request('/api/reports', {
                method: 'POST',
                body: JSON.stringify(payload),
            });

            closeReportDialog();
            window.alert('Your report has been submitted for review.');
        } catch (error) {
            errorBox.textContent = error.message;
            errorBox.hidden = false;
        } finally {
            button.disabled = false;
            button.textContent = 'Submit report';
        }
    });

    const initialise = async () => {
        try {
            await loadEnquiry();
            await loadMessages();
            el('enquiryPageContent').hidden = false;
        } catch (error) {
            showError(error.message);
        } finally {
            el('enquiryPageLoading').hidden = true;
        }
    };

    initialise();
})();