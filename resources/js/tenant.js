// RENTSIFER TENANT THEME CONTROLLER
(() => {
    'use strict';

    const root = document.documentElement;
    const button = document.getElementById('tenant-theme-toggle');
    const icon = document.getElementById('tenant-theme-icon');
    const label = button?.querySelector('.tenant-theme-label');
    const themeColor = document.querySelector('meta[name="theme-color"]');

    const validTheme = (value) => value === 'dark' || value === 'light';

    let savedTheme = null;

    try {
        savedTheme = localStorage.getItem('rentsifer-tenant-theme');
    } catch (error) {
        savedTheme = null;
    }

    const applyTheme = (theme) => {
        const selected = validTheme(theme) ? theme : 'light';

        root.dataset.theme = selected;

        if (themeColor) {
            themeColor.setAttribute(
                'content',
                selected === 'dark' ? '#0b1422' : '#edf2f7'
            );
        }

        if (button) {
            const nextTheme = selected === 'dark' ? 'light' : 'dark';
            button.setAttribute(
                'aria-label',
                `Switch to ${nextTheme} mode`
            );
            button.setAttribute('title', `Switch to ${nextTheme} mode`);
        }

        if (icon) {
            icon.textContent = selected === 'dark' ? '\u2600' : '\u263D';
        }

        if (label) {
            label.textContent = selected === 'dark' ? 'Light mode' : 'Dark mode';
        }
    };

    applyTheme(validTheme(savedTheme) ? savedTheme : 'light');

    button?.addEventListener('click', () => {
        const nextTheme = root.dataset.theme === 'dark' ? 'light' : 'dark';

        applyTheme(nextTheme);

        try {
            localStorage.setItem('rentsifer-tenant-theme', nextTheme);
        } catch (error) {
            // Theme still works for the current page if storage is unavailable.
        }
    });
})();
// END RENTSIFER TENANT THEME CONTROLLER
// RENTSIFER TENANT PORTAL INTERACTIONS
(() => {
    'use strict';

    const app = document.querySelector('#tenant-app');
    const toggle = document.querySelector('#tenant-menu-toggle');
    const overlay = document.querySelector('#tenant-sidebar-overlay');

    if (app && toggle && overlay) {
        const closeSidebar = () => {
            app.classList.remove('sidebar-open');
            toggle.setAttribute('aria-expanded', 'false');
        };

        toggle.addEventListener('click', () => {
            const isOpen = app.classList.toggle('sidebar-open');
            toggle.setAttribute('aria-expanded', String(isOpen));
        });

        overlay.addEventListener('click', closeSidebar);

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') closeSidebar();
        });

        window.addEventListener('resize', () => {
            if (window.innerWidth > 760) closeSidebar();
        });
    }

    const dashboard = document.querySelector('#tenant-saved-count');
    if (!dashboard) return;

    const endpoints = {
        saved: '/api/saved-properties',
        enquiries: '/api/enquiries',
        viewings: '/api/viewing-requests',
        notifications: '/api/notifications/unread-count'
    };

    const getJson = async (url) => {
        const response = await fetch(url, {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        });

        if (response.status === 401 || response.status === 419) {
            window.location.assign('/login');
            throw new Error('Your session has expired. Please sign in again.');
        }

        if (!response.ok) {
            throw new Error('Unable to load dashboard information.');
        }

        return response.json();
    };

    const setText = (id, value) => {
        const element = document.getElementById(id);
        if (element) element.textContent = String(value);
    };

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    })[char]);

    const formatDate = (value, includeTime = false) => {
        if (!value) return 'Date unavailable';
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return 'Date unavailable';

        return new Intl.DateTimeFormat('en-LK', {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
            ...(includeTime ? { hour: 'numeric', minute: '2-digit' } : {})
        }).format(date);
    };

    const statusLabel = (status) => String(status || 'unknown')
        .replaceAll('_', ' ');

    const statusClass = (status) => 'status-' + String(status || 'unknown')
        .toLowerCase().replace(/[^a-z0-9_-]/g, '');

    const emptyState = (title, description, link = false) => `
        <div class="tenant-empty-state">
            <strong>${escapeHtml(title)}</strong>
            <span>${escapeHtml(description)}</span>
            ${link ? '<a href="/properties">Explore properties →</a>' : ''}
        </div>`;

    const renderEnquiries = (items) => {
        const container = document.getElementById('tenant-recent-enquiries');
        if (!container) return;

        if (!items.length) {
            container.innerHTML = emptyState(
                'No enquiries yet',
                'Your property conversations will appear here.',
                true
            );
            return;
        }

        container.innerHTML = items.slice(0, 4).map((item) => `
            <div class="tenant-activity-item">
                <span class="tenant-item-icon">▤</span>
                <div class="tenant-item-copy">
                    <strong>${escapeHtml(item.property?.title || 'Property enquiry')}</strong>
                    <small>${escapeHtml(formatDate(item.created_at))} · Enquiry #${escapeHtml(item.id)}</small>
                </div>
                <span class="tenant-status ${statusClass(item.status)}">${escapeHtml(statusLabel(item.status))}</span>
            </div>
        `).join('');
    };

    const renderViewings = (items) => {
        const container = document.getElementById('tenant-upcoming-viewings');
        if (!container) return;

        const now = Date.now();
        const upcoming = items
            .filter((item) => {
                const date = new Date(item.requested_at).getTime();
                return date >= now && ['pending', 'confirmed'].includes(item.status);
            })
            .sort((a, b) => new Date(a.requested_at) - new Date(b.requested_at))
            .slice(0, 4);

        setText('tenant-viewing-count', upcoming.length);

        if (!upcoming.length) {
            container.innerHTML = emptyState(
                'Nothing scheduled',
                'Upcoming property visits will appear here.'
            );
            return;
        }

        container.innerHTML = upcoming.map((item) => `
            <div class="tenant-viewing-item">
                <span class="tenant-item-icon">◷</span>
                <div class="tenant-item-copy">
                    <strong>${escapeHtml(item.property?.title || 'Property viewing')}</strong>
                    <small>${escapeHtml(formatDate(item.requested_at, true))}</small>
                </div>
                <span class="tenant-status ${statusClass(item.status)}">${escapeHtml(statusLabel(item.status))}</span>
            </div>
        `).join('');
    };

    const renderNotifications = (payload) => {
        const container = document.getElementById('tenant-recent-notifications');
        if (!container) return;

        const items = Array.isArray(payload?.data) ? payload.data : [];

        if (!items.length) {
            container.innerHTML = emptyState(
                'All caught up',
                'New account updates will appear here.'
            );
            return;
        }

        container.innerHTML = items.slice(0, 3).map((item) => `
            <div class="tenant-notification-item ${item.read_at ? '' : 'is-unread'}">
                <span class="tenant-item-icon">♧</span>
                <div class="tenant-item-copy">
                    <strong>${escapeHtml(item.title || 'Account update')}</strong>
                    <small>${escapeHtml(item.body || '')}</small>
                    <small>${escapeHtml(formatDate(item.created_at))}</small>
                </div>
            </div>
        `).join('');
    };

    const showDashboardError = (message) => {
        const alert = document.getElementById('tenant-dashboard-alert');
        if (!alert) return;
        alert.textContent = message;
        alert.hidden = false;
    };

    const loadDashboard = async () => {
        const results = await Promise.allSettled([
            getJson(endpoints.saved),
            getJson(endpoints.enquiries),
            getJson(endpoints.viewings),
            getJson(endpoints.notifications)
        ]);

        const [savedResult, enquiryResult, viewingResult, notificationResult] = results;
        let failed = 0;

        if (savedResult.status === 'fulfilled') {
            const savedPayload = savedResult.value;
            const savedCount = Array.isArray(savedPayload)
                ? savedPayload.length
                : Number(savedPayload?.meta?.total ?? savedPayload?.total ?? 0);
            setText('tenant-saved-count', savedCount);
        } else {
            setText('tenant-saved-count', '—');
            failed++;
        }

        if (enquiryResult.status === 'fulfilled') {
            const payload = enquiryResult.value;
            const enquiries = Array.isArray(payload?.data) ? payload.data : [];
            const open = enquiries.filter((item) => item.status !== 'closed');
            setText('tenant-enquiry-count', open.length);
            renderEnquiries(enquiries);
        } else {
            setText('tenant-enquiry-count', '—');
            document.getElementById('tenant-recent-enquiries').innerHTML =
                '<div class="tenant-error-state">Unable to load enquiries.</div>';
            failed++;
        }

        if (viewingResult.status === 'fulfilled') {
            const payload = viewingResult.value;
            const viewings = Array.isArray(payload?.data) ? payload.data : [];
            renderViewings(viewings);
        } else {
            setText('tenant-viewing-count', '—');
            document.getElementById('tenant-upcoming-viewings').innerHTML =
                '<div class="tenant-error-state">Unable to load viewing requests.</div>';
            failed++;
        }

        if (notificationResult.status === 'fulfilled') {
            setText('tenant-notification-count', notificationResult.value.unread_count ?? 0);
            renderNotifications(await getJson('/api/notifications').catch(() => ({ data: [] })));
        } else {
            setText('tenant-notification-count', '—');
            document.getElementById('tenant-recent-notifications').innerHTML =
                '<div class="tenant-error-state">Unable to load notifications.</div>';
            failed++;
        }

        if (failed) {
            showDashboardError('Some dashboard information could not be loaded. Please refresh the page to try again.');
        }
    };

    loadDashboard().catch(() => {
        showDashboardError('Your dashboard could not be loaded. Please refresh the page or sign in again.');
    });
})();
// END RENTSIFER TENANT PORTAL INTERACTIONS