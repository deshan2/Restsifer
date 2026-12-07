(() => {
    'use strict';

    const $ = (id) => document.getElementById(id);
    const root = document.getElementById('tn-list');

    if (!root) return;

    const state = {
        items: [],
        page: 1,
        lastPage: 1,
        total: 0,
        unread: 0,
        filter: 'all',
        busy: false,
    };

    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;',
    })[char]);

    const dateParts = (value) => {
        if (!value) return { date: 'Date unavailable', time: '' };

        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return { date: 'Date unavailable', time: '' };

        return {
            date: new Intl.DateTimeFormat(undefined, {
                day: 'numeric', month: 'short', year: 'numeric',
            }).format(date),
            time: new Intl.DateTimeFormat(undefined, {
                hour: 'numeric', minute: '2-digit',
            }).format(date),
        };
    };

    const typeInfo = (type) => {
        const value = String(type || '').toLowerCase();

        if (value.includes('enquir') || value.includes('message') || value.includes('reply')) {
            return { icon: '✉', label: 'Conversation', style: 'conversation' };
        }
        if (value.includes('view')) {
            return { icon: '⌖', label: 'Viewing update', style: 'viewing' };
        }
        if (value.includes('propert') || value.includes('moder')) {
            return { icon: '⌂', label: 'Property update', style: 'property' };
        }
        if (value.includes('report') || value.includes('support') || value.includes('ticket')) {
            return { icon: '◈', label: 'Support update', style: 'support' };
        }
        if (value.includes('account') || value.includes('user') || value.includes('verif')) {
            return { icon: '◎', label: 'Account update', style: 'account' };
        }

        return { icon: '✧', label: 'Rentsifer update', style: 'general' };
    };

    const setAlert = (message, kind = 'success') => {
        const alert = $('tn-alert');
        alert.textContent = message;
        alert.className = `tn-alert is-${kind}`;
        alert.hidden = false;
    };

    const clearAlert = () => {
        $('tn-alert').hidden = true;
    };

    const setBusy = (busy) => {
        state.busy = busy;
        $('tn-mark-all').disabled = busy || state.unread === 0;
        root.querySelectorAll('button[data-action]').forEach((button) => {
            button.disabled = busy;
        });
    };

    const updateSummary = () => {
        const read = Math.max(0, state.total - state.unread);

        $('tn-total').textContent = state.total;
        $('tn-unread').textContent = state.unread;
        $('tn-read').textContent = read;
        $('tn-filter-all').textContent = state.items.length;
        $('tn-filter-unread').textContent = state.items.filter((item) => !item.read_at).length;
        $('tn-filter-read').textContent = state.items.filter((item) => Boolean(item.read_at)).length;
        $('tn-inbox-count').textContent = `${state.total} ${state.total === 1 ? 'update' : 'updates'}`;

        const navCount = $('tn-nav-count');
        if (navCount) {
            navCount.textContent = state.unread > 99 ? '99+' : String(state.unread);
            navCount.hidden = state.unread === 0;
        }

        $('tn-mark-all').disabled = state.busy || state.unread === 0;
    };

    const render = () => {
        const filtered = state.items.filter((item) => {
            if (state.filter === 'unread') return !item.read_at;
            if (state.filter === 'read') return Boolean(item.read_at);
            return true;
        });

        document.querySelectorAll('.tn-filter').forEach((button) => {
            const active = button.dataset.filter === state.filter;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-pressed', String(active));
        });

        if (!filtered.length) {
            root.hidden = true;
            $('tn-empty').hidden = false;
            $('tn-empty-title').textContent = state.items.length
                ? 'Nothing in this view'
                : 'You’re all caught up';
            $('tn-empty-copy').textContent = state.items.length
                ? 'Try another filter to see your other notifications.'
                : 'New updates about your properties and account will appear here.';
        } else {
            $('tn-empty').hidden = true;
            root.hidden = false;

            root.innerHTML = filtered.map((item) => {
                const info = typeInfo(item.type);
                const date = dateParts(item.created_at);
                const unread = !item.read_at;

                return `
                    <article class="tn-item ${unread ? 'is-unread' : ''}" data-id="${Number(item.id)}">
                        <span class="tn-item-icon is-${info.style}" aria-hidden="true">${info.icon}</span>
                        <div class="tn-item-content">
                            <div class="tn-item-topline">
                                <span class="tn-item-category">${escapeHtml(info.label)}</span>
                                ${unread ? '<span class="tn-unread-label"><i></i> New</span>' : ''}
                            </div>
                            <h3>${escapeHtml(item.title || 'Rentsifer notification')}</h3>
                            ${item.body ? `<p>${escapeHtml(item.body)}</p>` : ''}
                            <div class="tn-item-meta">
                                <time datetime="${escapeHtml(item.created_at || '')}">${escapeHtml(date.date)}${date.time ? ` · ${escapeHtml(date.time)}` : ''}</time>
                                <span class="tn-meta-dot"></span>
                                <span>${unread ? 'Not yet read' : 'Read'}</span>
                            </div>
                        </div>
                        <div class="tn-item-action">
                            ${unread
                                ? `<button type="button" data-action="read" data-id="${Number(item.id)}">Mark read</button>`
                                : `<button type="button" data-action="unread" data-id="${Number(item.id)}">Mark unread</button>`}
                        </div>
                    </article>
                `;
            }).join('');
        }

        const pagination = $('tn-pagination');
        pagination.hidden = state.lastPage <= 1;
        $('tn-page-info').textContent = `Page ${state.page} of ${state.lastPage}`;
        $('tn-prev').disabled = state.page <= 1 || state.busy;
        $('tn-next').disabled = state.page >= state.lastPage || state.busy;
        updateSummary();
    };

    const loadUnreadCount = async () => {
        const response = await fetch('/api/notifications/unread-count', {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
        });

        if (!response.ok) throw new Error('Could not load unread count.');

        const data = await response.json();
        state.unread = Number(data.unread_count || 0);
    };

    const load = async (page = state.page) => {
        if (state.busy) return;

        clearAlert();
        state.busy = true;
        $('tn-loading').hidden = false;
        $('tn-error').hidden = true;
        $('tn-empty').hidden = true;
        root.hidden = true;
        $('tn-pagination').hidden = true;
        $('tn-mark-all').disabled = true;

        try {
            const [listResponse] = await Promise.all([
                fetch(`/api/notifications?page=${page}`, {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json' },
                }),
                loadUnreadCount(),
            ]);

            if (!listResponse.ok) {
                throw new Error('Could not load notifications.');
            }

            const result = await listResponse.json();
            state.items = Array.isArray(result.data) ? result.data : [];
            state.page = Number(result.current_page || page);
            state.lastPage = Number(result.last_page || 1);
            state.total = Number(result.total || 0);

            updateSummary();
            render();
        } catch (error) {
            $('tn-error').hidden = false;
            console.error('Notifications load failed:', error);
        } finally {
            state.busy = false;
            $('tn-loading').hidden = true;
            updateSummary();
            render();
        }
    };

    const updateNotification = async (id, action) => {
        if (state.busy) return;

        setBusy(true);
        clearAlert();

        try {
            const response = await fetch(`/api/notifications/${id}/${action}`, {
                method: 'PATCH',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({}),
            });

            const result = await response.json().catch(() => ({}));
            if (!response.ok) {
                throw new Error(result.message || 'Could not update this notification.');
            }

            await load(state.page);
            setAlert(action === 'read' ? 'Notification marked as read.' : 'Notification marked as unread.');
        } catch (error) {
            setAlert(error.message || 'Something went wrong. Please try again.', 'error');
            setBusy(false);
            render();
        }
    };

    root.addEventListener('click', (event) => {
        const button = event.target.closest('button[data-action]');
        if (!button || state.busy) return;

        updateNotification(Number(button.dataset.id), button.dataset.action);
    });

    document.querySelectorAll('.tn-filter').forEach((button) => {
        button.addEventListener('click', () => {
            state.filter = button.dataset.filter;
            render();
        });
    });

    $('tn-mark-all').addEventListener('click', async () => {
        if (state.busy || state.unread === 0) return;
        if (!window.confirm('Mark all your notifications as read?')) return;

        setBusy(true);
        clearAlert();

        try {
            const response = await fetch('/api/notifications/read-all', {
                method: 'PATCH',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({}),
            });

            const result = await response.json().catch(() => ({}));
            if (!response.ok) {
                throw new Error(result.message || 'Could not update notifications.');
            }

            await load(state.page);
            setAlert(`${Number(result.updated_count || 0)} notifications marked as read.`);
        } catch (error) {
            setAlert(error.message || 'Something went wrong. Please try again.', 'error');
            setBusy(false);
            render();
        }
    });

    $('tn-prev').addEventListener('click', () => {
        if (state.page > 1 && !state.busy) load(state.page - 1);
    });

    $('tn-next').addEventListener('click', () => {
        if (state.page < state.lastPage && !state.busy) load(state.page + 1);
    });

    $('tn-retry').addEventListener('click', () => load(state.page));

    load(1);
})();