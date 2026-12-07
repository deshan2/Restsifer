const THEME_STORAGE_KEY = 'rentsifer-admin-theme';

const getPreferredTheme = () => {
    try {
        const saved = localStorage.getItem(THEME_STORAGE_KEY);
        if (saved === 'light' || saved === 'dark') return saved;
    } catch (error) {
        // Storage can be unavailable in restricted browsing contexts.
    }

    return window.matchMedia?.('(prefers-color-scheme: dark)').matches
        ? 'dark'
        : 'light';
};

const applyAdminTheme = (theme, persist = false) => {
    const selected = theme === 'dark' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-admin-theme', selected);

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        const icon = button.querySelector('[data-theme-icon]');
        const label = button.querySelector('[data-theme-label]');

        if (icon) {
            icon.className = selected === 'dark'
                ? 'bi bi-sun'
                : 'bi bi-moon-stars';
        }

        if (label) {
            label.textContent = selected === 'dark'
                ? 'Light mode'
                : 'Dark mode';
        }

        button.setAttribute(
            'aria-label',
            selected === 'dark' ? 'Switch to light mode' : 'Switch to dark mode'
        );

        button.setAttribute('aria-pressed', String(selected === 'dark'));
        button.setAttribute('title', selected === 'dark'
            ? 'Switch to light mode'
            : 'Switch to dark mode');
    });

    if (persist) {
        try {
            localStorage.setItem(THEME_STORAGE_KEY, selected);
        } catch (error) {
            // Theme remains active for the current page.
        }
    }

    document.dispatchEvent(new CustomEvent('admin:theme-changed', {
        detail: { theme: selected },
    }));
};

const getThemeColor = (variable, fallback) => {
    const value = getComputedStyle(document.documentElement)
        .getPropertyValue(variable)
        .trim();

    return value || fallback;
};

const formatNumber = (value) =>
    new Intl.NumberFormat().format(Number(value ?? 0));

const groupCount = (groups, name) => {
    if (!Array.isArray(groups)) return 0;
    const match = groups.find((item) => item.name === name);
    return Number(match?.total ?? 0);
};

const setText = (id, value) => {
    const element = document.getElementById(id);
    if (element) element.textContent = value;
};

const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#039;',
}[character]));

const actionIcon = (action) => {
    if (String(action).includes('approved')) return 'bi-check2-circle';
    if (String(action).includes('rejected')) return 'bi-x-circle';
    if (String(action).includes('suspended')) return 'bi-person-x';
    if (String(action).includes('report')) return 'bi-flag';
    if (String(action).includes('support')) return 'bi-headset';
    if (String(action).includes('property')) return 'bi-buildings';
    return 'bi-activity';
};

const prettyAction = (value) => String(value ?? 'Platform event')
    .replaceAll('.', ' ')
    .replaceAll('_', ' ')
    .replace(/\b\w/g, (letter) => letter.toUpperCase());

let growthChart = null;
let latestChartData = null;

const renderGrowthChart = (charts) => {
    const canvas = document.getElementById('growthChart');
    if (!canvas || typeof Chart === 'undefined') return;

    latestChartData = charts ?? {};

    const users = latestChartData.monthly_user_registrations ?? [];
    const properties = latestChartData.monthly_property_listings ?? [];
    const enquiries = latestChartData.monthly_enquiries ?? [];

    const labels = users.map((item) => {
        const [year, month] = String(item.month).split('-');
        return new Date(Number(year), Number(month) - 1, 1)
            .toLocaleDateString(undefined, { month: 'short' });
    });

    const textColor = getThemeColor('--admin-chart-tick', '#8794A6');
    const gridColor = getThemeColor('--admin-chart-grid', '#E9EEF4');
    const tooltipBg = getThemeColor('--admin-chart-tooltip', '#FFFFFF');
    const tooltipText = getThemeColor('--admin-chart-tooltip-text', '#18243B');

    if (growthChart) growthChart.destroy();

    growthChart = new Chart(canvas, {
        type: 'line',
        data: {
            labels,
            datasets: [
                {
                    label: 'Users',
                    data: users.map((item) => Number(item.total)),
                    borderColor: '#3975B9',
                    backgroundColor: 'rgba(57,117,185,.09)',
                    tension: .38,
                    fill: true,
                    borderWidth: 2.3,
                    pointRadius: 2.5,
                    pointHoverRadius: 5,
                },
                {
                    label: 'Listings',
                    data: properties.map((item) => Number(item.total)),
                    borderColor: '#16A6A1',
                    backgroundColor: 'rgba(22,166,161,.05)',
                    tension: .38,
                    fill: false,
                    borderWidth: 2.3,
                    pointRadius: 2.5,
                    pointHoverRadius: 5,
                },
                {
                    label: 'Enquiries',
                    data: enquiries.map((item) => Number(item.total)),
                    borderColor: '#F4A261',
                    backgroundColor: 'rgba(244,162,97,.05)',
                    tension: .38,
                    fill: false,
                    borderWidth: 2.3,
                    pointRadius: 2.5,
                    pointHoverRadius: 5,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    backgroundColor: tooltipBg,
                    titleColor: tooltipText,
                    bodyColor: tooltipText,
                    borderColor: gridColor,
                    borderWidth: 1,
                    padding: 12,
                    cornerRadius: 9,
                    displayColors: true,
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        color: textColor,
                        font: { family: 'DM Sans', size: 10 },
                    },
                    border: { display: false },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: gridColor },
                    ticks: {
                        precision: 0,
                        color: textColor,
                        font: { family: 'DM Sans', size: 10 },
                    },
                    border: { display: false },
                },
            },
        },
    });
};

const renderActivity = (events) => {
    const container = document.getElementById('recentActivity');
    if (!container) return;

    setText('activityCount', `${events.length} EVENTS`);

    if (!events.length) {
        container.innerHTML = '<div class="activity-empty">No recorded activity yet.</div>';
        return;
    }

    container.innerHTML = events.map((event) => {
        const actor = event.actor?.name ?? 'System';
        const action = prettyAction(event.action);
        const entity = `${event.entity_type ?? 'record'} #${event.entity_id ?? '—'}`;
        const date = event.created_at
            ? new Date(event.created_at).toLocaleString()
            : 'Date unavailable';

        return `
            <div class="activity-item">
                <span class="activity-icon"><i class="bi ${actionIcon(event.action)}"></i></span>
                <div class="activity-copy">
                    <strong>${escapeHtml(action)}</strong>
                    <small>${escapeHtml(actor)} · ${escapeHtml(entity)} · ${escapeHtml(date)}</small>
                </div>
            </div>`;
    }).join('');
};

const renderRoles = (groups) => {
    const container = document.getElementById('roleBreakdown');
    if (!container) return;

    if (!Array.isArray(groups) || !groups.length) {
        container.innerHTML = '<div class="activity-empty">No account data available.</div>';
        return;
    }

    const total = groups.reduce((sum, item) => sum + Number(item.total ?? 0), 0) || 1;

    container.innerHTML = groups.map((item) => {
        const amount = Number(item.total ?? 0);
        const percent = Math.round((amount / total) * 100);

        return `
            <div class="role-row">
                <div class="role-row-top">
                    <span>${escapeHtml(item.name)}</span>
                    <strong>${formatNumber(amount)} <span class="role-percentage">· ${percent}%</span></strong>
                </div>
                <div class="role-track"><div class="role-fill" style="width:${percent}%"></div></div>
            </div>`;
    }).join('');
};

const loadDashboard = async () => {
    const errorBox = document.getElementById('dashboardError');
    const refresh = document.getElementById('refreshDashboard');

    if (refresh) {
        refresh.disabled = true;
        refresh.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Loading...';
    }

    errorBox?.classList.add('d-none');

    try {
        const response = await fetch('/api/admin/dashboard', {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (response.status === 401 || response.status === 403) {
            window.location.href = '/admin/login';
            return;
        }

        if (!response.ok) {
            throw new Error(`Dashboard request failed (${response.status}).`);
        }

        const data = await response.json();
        const overview = data.overview ?? {};
        const propertyGroups = data.properties?.by_status ?? [];
        const reportGroups = data.reports?.by_status ?? [];

        setText('metricUsers', formatNumber(overview.total_users));
        setText('metricProperties', formatNumber(overview.total_properties));
        setText('metricActiveListings', formatNumber(groupCount(propertyGroups, 'active')));
        setText('metricPending', formatNumber(groupCount(propertyGroups, 'pending')));
        setText('metricReports', formatNumber(
            groupCount(reportGroups, 'pending') + groupCount(reportGroups, 'under_review')
        ));
        setText('metricTotalReports', formatNumber(overview.total_reports));
        setText('metricEnquiries', formatNumber(overview.total_enquiries));
        setText('metricSearches', formatNumber(overview.total_searches));
        setText('metricSupport', formatNumber(overview.open_support_tickets));

        setText('moderationCompleted', formatNumber(data.moderation?.completed_moderation_count));

        const average = data.moderation?.average_moderation_minutes;
        setText('moderationAverage', average === null || average === undefined
            ? 'Not available'
            : `${formatNumber(average)} min`);

        renderGrowthChart(data.charts ?? {});
        renderActivity(data.recent_activity ?? []);
        renderRoles(data.users?.by_role ?? []);
    } catch (error) {
        if (errorBox) {
            errorBox.textContent = error.message || 'Unable to load dashboard data.';
            errorBox.classList.remove('d-none');
        }
    } finally {
        if (refresh) {
            refresh.disabled = false;
            refresh.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Refresh data';
        }
    }
};

const updateAdminLocalTime = () => {
    const now = new Date();
    const hour = now.getHours();

    let greeting;

    if (hour >= 5 && hour < 12) {
        greeting = 'morning';
    } else if (hour >= 12 && hour < 17) {
        greeting = 'afternoon';
    } else if (hour >= 17 && hour < 21) {
        greeting = 'evening';
    } else {
        greeting = 'night';
    }

    const greetingElement = document.getElementById('dashboardGreeting');

    if (greetingElement) {
        const userName = greetingElement.dataset.userName || 'there';
        greetingElement.textContent = `Good ${greeting}, ${userName}`;
    }

    const dateElement = document.getElementById('adminLocalDate');

    if (dateElement) {
        dateElement.textContent = new Intl.DateTimeFormat(undefined, {
            weekday: 'short',
            day: '2-digit',
            month: 'short',
            year: 'numeric',
        }).format(now);

        const timeZone = Intl.DateTimeFormat().resolvedOptions().timeZone;

        if (timeZone) {
            dateElement.title = `Your local timezone: ${timeZone}`;
        }
    }
};
document.addEventListener('DOMContentLoaded', () => {
    applyAdminTheme(getPreferredTheme());
    updateAdminLocalTime();

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const current = document.documentElement.getAttribute('data-admin-theme');
            applyAdminTheme(current === 'dark' ? 'light' : 'dark', true);
        });
    });

    document.querySelector('[data-password-toggle]')?.addEventListener('click', function () {
        const field = document.getElementById('password');
        const icon = this.querySelector('i');

        if (!field || !icon) return;

        const showing = field.type === 'text';
        field.type = showing ? 'password' : 'text';
        icon.className = showing ? 'bi bi-eye' : 'bi bi-eye-slash';
        this.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
    });

    document.addEventListener('admin:theme-changed', () => {
        if (latestChartData && document.getElementById('growthChart')) {
            renderGrowthChart(latestChartData);
        }
    });

    if (document.getElementById('growthChart')) {
        loadDashboard();
        document.getElementById('refreshDashboard')
            ?.addEventListener('click', loadDashboard);
    }

    const sidebar = document.getElementById('adminSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');

    const closeSidebar = () => {
        sidebar?.classList.remove('sidebar-open');
        backdrop?.classList.remove('show');
    };

    document.getElementById('sidebarToggle')?.addEventListener('click', () => {
        sidebar?.classList.toggle('sidebar-open');
        backdrop?.classList.toggle('show');
    });

    backdrop?.addEventListener('click', closeSidebar);
});

// ============================================================
// RENTSIFER ADMIN - USER MANAGEMENT
// ============================================================
(() => {
    const initUserManagement = () => {
        const tableBody = document.getElementById('usersTableBody');
        if (!tableBody) return;

        const searchInput = document.getElementById('usersSearch');
        const roleFilter = document.getElementById('usersRoleFilter');
        const statusFilter = document.getElementById('usersStatusFilter');
        const pagination = document.getElementById('usersPagination');
        const errorBox = document.getElementById('usersError');
        const refreshButton = document.getElementById('refreshUsers');
        const modalElement = document.getElementById('userDetailsModal');
        const modalBody = document.getElementById('userDetailsBody');
        const currentUserId = Number(
            document.querySelector('.users-page-intro')?.dataset.currentUserId ?? 0
        );

        const modal = modalElement && window.bootstrap
            ? bootstrap.Modal.getOrCreateInstance(modalElement)
            : null;

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

        let currentPage = 1;
        let lastPage = 1;
        let searchTimer = null;
        let selectedUserId = null;
        let requestController = null;

        const roleLabels = {
            tenant: 'Tenant',
            landlord: 'Landlord',
            agent: 'Agent',
            administrator: 'Administrator',
            support_moderator: 'Support moderator',
        };

        const statusLabels = {
            active: 'Active',
            pending: 'Pending',
            suspended: 'Suspended',
            inactive: 'Inactive',
        };

        const showError = (message) => {
            if (!errorBox) return;
            errorBox.textContent = message;
            errorBox.classList.remove('d-none');
        };

        const clearError = () => errorBox?.classList.add('d-none');

        const formatDate = (value) => {
            if (!value) return '—';
            const date = new Date(value);
            return Number.isNaN(date.getTime())
                ? '—'
                : date.toLocaleDateString(undefined, {
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric',
                });
        };

        const initials = (name) => {
            const parts = String(name ?? '').trim().split(/\s+/).filter(Boolean);
            return parts.slice(0, 2).map((part) => part[0]).join('').toUpperCase() || '?';
        };

        const badgeClass = (status) => ({
            active: 'users-status-active',
            pending: 'users-status-pending',
            suspended: 'users-status-suspended',
            inactive: 'users-status-inactive',
        }[status] ?? 'users-status-inactive');

        const request = async (url, options = {}) => {
            const response = await fetch(url, {
                credentials: 'same-origin',
                ...options,
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    ...(options.method && options.method !== 'GET'
                        ? { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken }
                        : {}),
                    ...(options.headers ?? {}),
                },
            });

            if (response.status === 401) {
                window.location.href = '/admin/login';
                throw new Error('Your session has expired. Please sign in again.');
            }

            const payload = await response.json().catch(() => ({}));

            if (!response.ok) {
                const validationMessage = payload.errors
                    ? Object.values(payload.errors).flat().join(' ')
                    : '';

                throw new Error(
                    validationMessage ||
                    payload.message ||
                    `Request failed (${response.status}).`
                );
            }

            return payload;
        };

        const renderLoading = () => {
            tableBody.innerHTML = `
                <tr><td colspan="6">
                    <div class="users-loading">
                        <span class="users-spinner"></span>
                        Loading registered accounts...
                    </div>
                </td></tr>`;
        };

        const renderEmpty = () => {
            tableBody.innerHTML = `
                <tr><td colspan="6">
                    <div class="users-empty">
                        <i class="bi bi-people"></i>
                        <strong>No matching accounts</strong>
                        <span>Try changing your search or filters.</span>
                    </div>
                </td></tr>`;
        };

        const renderUsers = (users) => {
            if (!users.length) {
                renderEmpty();
                return;
            }

            tableBody.innerHTML = users.map((user) => {
                const verified = Boolean(user.email_verified_at);

                return `
                    <tr>
                        <td>
                            <div class="users-person">
                                <span class="users-avatar">${escapeHtml(initials(user.name))}</span>
                                <span class="users-person-copy">
                                    <strong>${escapeHtml(user.name)}</strong>
                                    <small>${escapeHtml(user.email)}</small>
                                    <small>${escapeHtml(user.phone)}</small>
                                </span>
                            </div>
                        </td>
                        <td>
                            <span class="users-role-label">
                                ${escapeHtml(roleLabels[user.role] ?? user.role)}
                            </span>
                        </td>
                        <td>
                            <span class="users-status ${badgeClass(user.status)}">
                                ${escapeHtml(statusLabels[user.status] ?? user.status)}
                            </span>
                        </td>
                        <td>
                            <span class="users-verification ${verified ? 'is-verified' : 'is-unverified'}">
                                <i class="bi ${verified ? 'bi-patch-check-fill' : 'bi-clock'}"></i>
                                ${verified ? 'Verified' : 'Not verified'}
                            </span>
                        </td>
                        <td><span class="users-date">${escapeHtml(formatDate(user.created_at))}</span></td>
                        <td class="users-action-cell">
                            <button type="button"
                                class="users-view-button"
                                data-user-action="details"
                                data-user-id="${Number(user.id)}"
                                aria-label="View ${escapeHtml(user.name)}">
                                View details <i class="bi bi-arrow-up-right"></i>
                            </button>
                        </td>
                    </tr>`;
            }).join('');
        };

        const renderPagination = (meta) => {
            currentPage = Number(meta.current_page ?? 1);
            lastPage = Number(meta.last_page ?? 1);

            const from = meta.from ?? 0;
            const to = meta.to ?? 0;
            const total = Number(meta.total ?? 0);

            document.getElementById('usersPaginationInfo').textContent =
                `Showing ${formatNumber(from)}–${formatNumber(to)} of ${formatNumber(total)} accounts`;

            pagination.innerHTML = `
                <button type="button" data-page="${currentPage - 1}"
                    ${currentPage <= 1 ? 'disabled' : ''}
                    aria-label="Previous page">
                    <i class="bi bi-chevron-left"></i>
                </button>
                <span class="users-page-number">${currentPage} / ${lastPage}</span>
                <button type="button" data-page="${currentPage + 1}"
                    ${currentPage >= lastPage ? 'disabled' : ''}
                    aria-label="Next page">
                    <i class="bi bi-chevron-right"></i>
                </button>`;
        };

        const loadUsers = async () => {
            clearError();

            if (requestController) requestController.abort();
            requestController = new AbortController();

            const params = new URLSearchParams({
                page: String(currentPage),
                per_page: '10',
            });

            if (searchInput.value.trim()) {
                params.set('search', searchInput.value.trim());
            }
            if (roleFilter.value) params.set('role', roleFilter.value);
            if (statusFilter.value) params.set('status', statusFilter.value);

            renderLoading();

            if (refreshButton) {
                refreshButton.disabled = true;
                refreshButton.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Loading...';
            }

            try {
                const response = await fetch(`/api/admin/users?${params.toString()}`, {
                    credentials: 'same-origin',
                    signal: requestController.signal,
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (response.status === 401) {
                    window.location.href = '/admin/login';
                    return;
                }

                const payload = await response.json().catch(() => ({}));

                if (!response.ok) {
                    throw new Error(payload.message || `Unable to load users (${response.status}).`);
                }

                renderUsers(payload.data ?? []);
                renderPagination(payload.meta ?? {});
                document.getElementById('usersResultCount').textContent =
                    `${formatNumber(payload.meta?.total ?? 0)} registered accounts`;
            } catch (error) {
                if (error.name === 'AbortError') return;
                tableBody.innerHTML = `
                    <tr><td colspan="6">
                        <div class="users-empty">
                            <i class="bi bi-exclamation-circle"></i>
                            <strong>Unable to load accounts</strong>
                            <span>${escapeHtml(error.message)}</span>
                        </div>
                    </td></tr>`;
                showError(error.message || 'Unable to load user accounts.');
            } finally {
                if (refreshButton) {
                    refreshButton.disabled = false;
                    refreshButton.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Refresh';
                }
            }
        };

        const renderDetails = (user) => {
            const isSelf = Number(user.id) === currentUserId;
            const verified = Boolean(user.email_verified_at);

            document.getElementById('userDetailsTitle').textContent = user.name;

            modalBody.innerHTML = `
                <div class="users-detail-profile">
                    <span class="users-detail-avatar">${escapeHtml(initials(user.name))}</span>
                    <div>
                        <h3>${escapeHtml(user.name)}</h3>
                        <p>${escapeHtml(user.email)}</p>
                        <span class="users-status ${badgeClass(user.status)}">
                            ${escapeHtml(statusLabels[user.status] ?? user.status)}
                        </span>
                    </div>
                </div>

                <div class="users-detail-grid">
                    <div class="users-detail-item">
                        <span>Phone number</span>
                        <strong>${escapeHtml(user.phone || 'Not provided')}</strong>
                    </div>
                    <div class="users-detail-item">
                        <span>Preferred city</span>
                        <strong>${escapeHtml(user.preferred_city || 'Not provided')}</strong>
                    </div>
                    <div class="users-detail-item">
                        <span>Account created</span>
                        <strong>${escapeHtml(formatDate(user.created_at))}</strong>
                    </div>
                    <div class="users-detail-item">
                        <span>Last updated</span>
                        <strong>${escapeHtml(formatDate(user.updated_at))}</strong>
                    </div>
                    <div class="users-detail-item">
                        <span>Email verification</span>
                        <strong class="${verified ? 'users-verified-text' : 'users-unverified-text'}">
                            <i class="bi ${verified ? 'bi-patch-check-fill' : 'bi-clock'}"></i>
                            ${verified ? 'Email verified' : 'Email not verified'}
                        </strong>
                    </div>
                    <div class="users-detail-item">
                        <span>Account ID</span>
                        <strong>#${Number(user.id)}</strong>
                    </div>
                </div>

                <div class="users-management-controls">
                    <div class="users-control-heading">
                        <h3>Access management</h3>
                        <p>Changes are recorded in the administrator audit trail.</p>
                    </div>

                    <label class="users-detail-label" for="detailUserRole">Account role</label>
                    <div class="users-role-control">
                        <select id="detailUserRole" class="users-filter-input" ${isSelf ? 'disabled' : ''}>
                            ${Object.entries(roleLabels).map(([value, label]) => `
                                <option value="${value}" ${user.role === value ? 'selected' : ''}>
                                    ${escapeHtml(label)}
                                </option>`).join('')}
                        </select>
                        <button type="button" class="users-action-primary"
                            id="saveUserRole" ${isSelf ? 'disabled' : ''}>
                            Save role
                        </button>
                    </div>
                    ${isSelf ? '<p class="users-control-note">You cannot change your own administrator role.</p>' : ''}

                    <div class="users-status-control">
                        <div>
                            <strong>Account status</strong>
                            <small>Control this account’s access to Rentsifer.</small>
                        </div>
                        ${user.role === 'landlord' && user.status === 'pending'
                            ? `<button type="button" class="users-action-primary" id="approveLandlord">
                                <i class="bi bi-check-circle"></i> Approve landlord
                               </button>`
                            : user.status === 'active'
                                ? `<button type="button" class="users-action-danger"
                                    id="changeUserStatus" ${isSelf ? 'disabled' : ''}>
                                    <i class="bi bi-person-x"></i> Suspend account
                                   </button>`
                                : user.status === 'suspended'
                                    ? `<button type="button" class="users-action-primary" id="changeUserStatus">
                                        <i class="bi bi-person-check"></i> Reactivate account
                                       </button>`
                                    : '<span class="users-control-note">This account status cannot be changed here.</span>'}
                    </div>
                </div>

                <div class="users-detail-feedback d-none" id="userDetailFeedback" role="alert"></div>`;

            selectedUserId = Number(user.id);
        };

        const loadDetails = async (id) => {
            selectedUserId = Number(id);
            modalBody.innerHTML = `
                <div class="users-loading">
                    <span class="users-spinner"></span>
                    Loading account details...
                </div>`;

            modal?.show();

            try {
                const payload = await request(`/api/admin/users/${selectedUserId}`);
                renderDetails(payload.data);
            } catch (error) {
                modalBody.innerHTML = `
                    <div class="users-empty">
                        <i class="bi bi-exclamation-circle"></i>
                        <strong>Unable to load account</strong>
                        <span>${escapeHtml(error.message)}</span>
                    </div>`;
            }
        };

        const showDetailFeedback = (message, isError = false) => {
            const feedback = document.getElementById('userDetailFeedback');
            if (!feedback) return;
            feedback.textContent = message;
            feedback.className = `users-detail-feedback ${isError ? 'is-error' : 'is-success'}`;
        };

        const updateUser = async (endpoint, payload, confirmation) => {
            if (!selectedUserId) return;
            if (confirmation && !window.confirm(confirmation)) return;

            const buttons = modalBody.querySelectorAll('button');
            buttons.forEach((button) => { button.disabled = true; });

            try {
                const result = await request(
                    `/api/admin/users/${selectedUserId}/${endpoint}`,
                    {
                        method: 'PATCH',
                        body: JSON.stringify(payload),
                    }
                );

                showDetailFeedback(result.message || 'Account updated successfully.');
                await loadUsers();
                await loadDetails(selectedUserId);
            } catch (error) {
                showDetailFeedback(error.message || 'Unable to update account.', true);
                buttons.forEach((button) => { button.disabled = false; });
            }
        };

        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimer);
            currentPage = 1;
            searchTimer = setTimeout(loadUsers, 350);
        });

        document.getElementById('clearUsersSearch')?.addEventListener('click', () => {
            searchInput.value = '';
            currentPage = 1;
            loadUsers();
            searchInput.focus();
        });

        roleFilter.addEventListener('change', () => {
            currentPage = 1;
            loadUsers();
        });

        statusFilter.addEventListener('change', () => {
            currentPage = 1;
            loadUsers();
        });

        refreshButton?.addEventListener('click', () => loadUsers());

        pagination.addEventListener('click', (event) => {
            const button = event.target.closest('[data-page]');
            if (!button || button.disabled) return;
            currentPage = Number(button.dataset.page);
            loadUsers();
        });

        tableBody.addEventListener('click', (event) => {
            const button = event.target.closest('[data-user-action="details"]');
            if (button) loadDetails(button.dataset.userId);
        });

        modalBody.addEventListener('click', (event) => {
            if (event.target.closest('#saveUserRole')) {
                const role = document.getElementById('detailUserRole')?.value;
                if (role) {
                    updateUser(
                        'role',
                        { role },
                        'Are you sure you want to change this user’s role?'
                    );
                }
            }

            if (event.target.closest('#approveLandlord')) {
                updateUser(
                    'status',
                    { status: 'active' },
                    'Approve this landlord account? The landlord will be able to sign in after approval.'
                );
            }

            if (event.target.closest('#changeUserStatus')) {
                const currentStatus = modalBody.querySelector('.users-status')?.textContent.trim().toLowerCase();
                const nextStatus = currentStatus === 'active' ? 'suspended' : 'active';

                updateUser(
                    'status',
                    { status: nextStatus },
                    nextStatus === 'suspended'
                        ? 'Suspend this user account?'
                        : 'Reactivate this user account?'
                );
            }
        });

        loadUsers();
    };

    document.addEventListener('DOMContentLoaded', initUserManagement);
})();

// ============================================================
// RENTSIFER LISTING MANAGEMENT MODULE
// ============================================================
(() => {
    const initListingManagement = () => {
        const tableBody = document.getElementById('listingsTableBody');
        if (!tableBody) return;

        const errorBox = document.getElementById('listingsError');
        const countLabel = document.getElementById('listingsResultCount');
        const paginationInfo = document.getElementById('listingsPaginationInfo');
        const pagination = document.getElementById('listingsPagination');
        const refreshButton = document.getElementById('refreshListings');
        const perPageSelect = document.getElementById('listingsPerPage');
        const pendingCount = document.getElementById('pendingListingCount');
        const detailBody = document.getElementById('listingDetailsBody');
        const reasonInput = document.getElementById('listingReasonInput');
        const reasonCounter = document.getElementById('listingReasonCounter');
        const reasonError = document.getElementById('listingReasonError');
        const reasonSubmit = document.getElementById('submitListingReason');

        const detailModalElement = document.getElementById('listingDetailsModal');
        const reasonModalElement = document.getElementById('listingReasonModal');

        if (!window.bootstrap || !detailModalElement || !reasonModalElement) {
            console.error('Listing Management requires Bootstrap modal support.');
            return;
        }

        const detailModal = bootstrap.Modal.getOrCreateInstance(detailModalElement);
        const reasonModal = bootstrap.Modal.getOrCreateInstance(reasonModalElement);

        let status = 'pending';
        let currentPage = 1;
        let perPage = Number(perPageSelect.value) || 15;
        let lastPage = 1;
        let currentProperties = [];
        let pendingAction = null;
        let loading = false;

        const escape = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;',
        })[character]);

        const money = (property) => {
            const amount = Number(property.rent);
            if (!Number.isFinite(amount)) return 'Not specified';

            const currency = property.currency || 'LKR';
            const formatted = new Intl.NumberFormat('en-LK', {
                maximumFractionDigits: 2,
            }).format(amount);

            return `${escape(currency)} ${formatted}${property.rent_period ? ` / ${escape(property.rent_period)}` : ''}`;
        };

        const dateLabel = (value) => {
            if (!value) return '—';
            const date = new Date(value);
            if (Number.isNaN(date.getTime())) return '—';

            return new Intl.DateTimeFormat('en', {
                day: '2-digit',
                month: 'short',
                year: 'numeric',
            }).format(date);
        };

        const locationLabel = (property) => {
            return [
                property.area?.name,
                property.city?.name,
            ].filter(Boolean).join(', ') || 'Location not specified';
        };

        const imageMarkup = (property, large = false) => {
            const image = property.images?.find((item) => item.image_url)?.image_url;

            if (image) {
                return `<img class="${large ? 'listings-detail-image' : 'listings-property-image'}" src="${escape(image)}" alt="${escape(property.title || 'Property image')}" loading="lazy">`;
            }

            return `<div class="${large ? 'listings-detail-image listings-image-placeholder' : 'listings-property-image listings-image-placeholder'}"><i class="bi bi-buildings"></i></div>`;
        };

        const showError = (message) => {
            errorBox.textContent = message;
            errorBox.classList.remove('d-none');
        };

        const clearError = () => {
            errorBox.textContent = '';
            errorBox.classList.add('d-none');
        };

        const request = async (url, options = {}) => {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

            const response = await fetch(url, {
                credentials: 'same-origin',
                ...options,
                headers: {
                    Accept: 'application/json',
                    ...(options.body ? { 'Content-Type': 'application/json' } : {}),
                    ...(options.method && options.method !== 'GET' ? { 'X-CSRF-TOKEN': csrf || '' } : {}),
                    ...options.headers,
                },
            });

            const result = await response.json().catch(() => ({}));

            if (!response.ok) {
                const validationMessage = result.errors
                    ? Object.values(result.errors).flat().join(' ')
                    : '';

                throw new Error(validationMessage || result.message || `Request failed (${response.status}).`);
            }

            return result;
        };

        const renderLoading = () => {
            tableBody.innerHTML = `
                <tr><td colspan="7">
                    <div class="listings-loading">
                        <span class="users-spinner"></span>
                        Loading property listings...
                    </div>
                </td></tr>`;
        };

        const renderEmpty = () => {
            const isPending = status === 'pending';

            tableBody.innerHTML = `
                <tr><td colspan="7">
                    <div class="listings-empty">
                        <span class="listings-empty-icon"><i class="bi ${isPending ? 'bi-inbox' : 'bi-buildings'}"></i></span>
                        <strong>${isPending ? 'All caught up' : 'No published listings found'}</strong>
                        <p>${isPending ? 'There are no property submissions waiting for review.' : 'There are currently no active property listings.'}</p>
                    </div>
                </td></tr>`;
        };

        const renderRows = (properties) => {
            if (!properties.length) {
                renderEmpty();
                return;
            }

            tableBody.innerHTML = properties.map((property) => {
                const id = Number(property.id);
                const owner = property.owner?.name || property.agent?.name || 'Unknown owner';
                const type = property.property_type?.name || property.propertyType?.name || 'Unclassified';
                const title = property.title || 'Untitled property';

                return `
                    <tr>
                        <td>
                            <div class="listings-property-cell">
                                ${imageMarkup(property)}
                                <div class="listings-property-copy">
                                    <strong>${escape(title)}</strong>
                                    <small>#${escape(id)} · ${escape(dateLabel(property.created_at))}</small>
                                </div>
                            </div>
                        </td>
                        <td><span class="listings-owner">${escape(owner)}</span></td>
                        <td><span class="listings-location"><i class="bi bi-geo-alt"></i>${escape(locationLabel(property))}</span></td>
                        <td><span class="listings-type">${escape(type)}</span></td>
                        <td><span class="listings-rent">${money(property)}</span></td>
                        <td><span class="listings-status listings-status-${escape(property.status)}">${escape(property.status || 'unknown')}</span></td>
                        <td>
                            <div class="listings-row-actions">
                                <button type="button" class="listings-icon-button" data-listing-action="view" data-listing-id="${escape(id)}" aria-label="View listing" title="View details">
                                    <i class="bi bi-eye"></i>
                                </button>
                                ${status === 'pending' ? `
                                    <button type="button" class="listings-icon-button listings-approve-icon" data-listing-action="approve" data-listing-id="${escape(id)}" aria-label="Approve listing" title="Approve">
                                        <i class="bi bi-check-lg"></i>
                                    </button>
                                    <button type="button" class="listings-icon-button listings-reject-icon" data-listing-action="reject" data-listing-id="${escape(id)}" aria-label="Reject listing" title="Reject">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                ` : `
                                    <button type="button" class="listings-icon-button listings-reject-icon" data-listing-action="unpublish" data-listing-id="${escape(id)}" aria-label="Unpublish listing" title="Unpublish">
                                        <i class="bi bi-eye-slash"></i>
                                    </button>
                                `}
                            </div>
                        </td>
                    </tr>`;
            }).join('');
        };

        const renderPagination = (data) => {
            const from = data.from ?? 0;
            const to = data.to ?? 0;
            const total = data.total ?? 0;

            paginationInfo.textContent = total
                ? `Showing ${from}–${to} of ${total} listings`
                : 'No listings to display';

            pagination.innerHTML = `
                <button type="button" data-listing-page="${Math.max(1, currentPage - 1)}" ${currentPage <= 1 ? 'disabled' : ''} aria-label="Previous page">
                    <i class="bi bi-chevron-left"></i>
                </button>
                <span class="users-page-number">${currentPage} / ${lastPage}</span>
                <button type="button" data-listing-page="${Math.min(lastPage, currentPage + 1)}" ${currentPage >= lastPage ? 'disabled' : ''} aria-label="Next page">
                    <i class="bi bi-chevron-right"></i>
                </button>`;
        };

        const updateHeadings = () => {
            const pending = status === 'pending';

            document.getElementById('listingsTableTitle').textContent = pending
                ? 'Pending submissions'
                : 'Published properties';

            document.getElementById('listingsTableDescription').textContent = pending
                ? 'Properties waiting for an administrator review'
                : 'Currently active property listings';

            document.querySelectorAll('[data-listing-status]').forEach((button) => {
                const active = button.dataset.listingStatus === status;
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-selected', String(active));
            });
        };

        const loadListings = async () => {
            if (loading) return;
            loading = true;
            clearError();
            renderLoading();
            countLabel.textContent = 'Loading listings...';
            refreshButton.disabled = true;

            try {
                const params = new URLSearchParams({
                    status,
                    page: String(currentPage),
                    per_page: String(perPage),
                });

                const data = await request(`/api/moderation/properties?${params.toString()}`);

                currentProperties = Array.isArray(data.data) ? data.data : [];
                currentPage = Number(data.current_page) || 1;
                lastPage = Math.max(1, Number(data.last_page) || 1);

                countLabel.textContent = `${Number(data.total) || 0} ${status === 'pending' ? 'awaiting review' : 'published listings'}`;

                renderRows(currentProperties);
                renderPagination(data);
            } catch (error) {
                tableBody.innerHTML = `
                    <tr><td colspan="7">
                        <div class="listings-empty listings-load-error">
                            <span class="listings-empty-icon"><i class="bi bi-exclamation-triangle"></i></span>
                            <strong>Unable to load listings</strong>
                            <p>${escape(error.message)}</p>
                            <button type="button" class="listings-retry-button" data-listing-action="refresh">Try again</button>
                        </div>
                    </td></tr>`;
                countLabel.textContent = 'Unable to load records';
                showError(error.message);
            } finally {
                loading = false;
                refreshButton.disabled = false;
            }
        };

        const showDetails = (property) => {
            const title = property.title || 'Untitled property';
            document.getElementById('listingDetailsTitle').textContent = title;

            const amenities = Array.isArray(property.amenities)
                ? property.amenities.map((item) => item.name).filter(Boolean)
                : [];

            const description = property.description || 'No description has been provided.';
            const rules = property.rules || 'No additional rules provided.';
            const owner = property.owner?.name || 'Not available';
            const email = property.owner?.email || 'Not available';
            const type = property.property_type?.name || property.propertyType?.name || 'Unclassified';

            detailBody.innerHTML = `
                <div class="listings-detail-layout">
                    <div class="listings-detail-main">
                        ${imageMarkup(property, true)}
                        <div class="listings-detail-heading">
                            <div>
                                <span class="listings-status listings-status-${escape(property.status)}">${escape(property.status)}</span>
                                <h3>${escape(title)}</h3>
                                <p><i class="bi bi-geo-alt"></i> ${escape(locationLabel(property))}</p>
                            </div>
                            <strong class="listings-detail-rent">${money(property)}</strong>
                        </div>
                        <div class="listings-detail-section">
                            <h4>Property description</h4>
                            <p>${escape(description)}</p>
                        </div>
                        <div class="listings-detail-section">
                            <h4>Property rules</h4>
                            <p>${escape(rules)}</p>
                        </div>
                        <div class="listings-detail-section">
                            <h4>Amenities</h4>
                            <div class="listings-amenities">
                                ${amenities.length ? amenities.map((name) => `<span>${escape(name)}</span>`).join('') : '<span>No amenities listed</span>'}
                            </div>
                        </div>
                    </div>
                    <aside class="listings-detail-aside">
                        <h4>Listing information</h4>
                        <dl>
                            <div><dt>Reference</dt><dd>#${escape(property.id)}</dd></div>
                            <div><dt>Owner</dt><dd>${escape(owner)}</dd></div>
                            <div><dt>Email</dt><dd>${escape(email)}</dd></div>
                            <div><dt>Property type</dt><dd>${escape(type)}</dd></div>
                            <div><dt>Bedrooms</dt><dd>${escape(property.bedrooms ?? '—')}</dd></div>
                            <div><dt>Bathrooms</dt><dd>${escape(property.bathrooms ?? '—')}</dd></div>
                            <div><dt>Size</dt><dd>${escape(property.size ?? '—')} ${escape(property.size_unit || '')}</dd></div>
                            <div><dt>Furnished</dt><dd>${property.is_furnished ? 'Yes' : 'No'}</dd></div>
                            <div><dt>Available from</dt><dd>${escape(dateLabel(property.available_from))}</dd></div>
                            <div><dt>Submitted</dt><dd>${escape(dateLabel(property.created_at))}</dd></div>
                        </dl>
                    </aside>
                </div>`;

            detailModal.show();
        };

        const openReasonModal = (action, propertyId) => {
            const copy = {
                reject: ['Reject property listing', 'Explain why this property cannot be approved. The owner will be notified.'],
                requestChanges: ['Request listing changes', 'Describe the corrections required before this listing can be approved.'],
                unpublish: ['Unpublish property listing', 'Explain why this currently published property must be temporarily unpublished.'],
            };

            const [title, description] = copy[action];
            pendingAction = { action, propertyId };

            document.getElementById('listingReasonTitle').textContent = title;
            document.getElementById('listingReasonDescription').textContent = description;

            reasonInput.value = '';
            reasonCounter.textContent = '0 / 2000';
            reasonError.classList.add('d-none');
            reasonError.textContent = '';

            reasonModal.show();
            setTimeout(() => reasonInput.focus(), 150);
        };

        const submitReasonAction = async () => {
            if (!pendingAction) return;

            const reason = reasonInput.value.trim();

            if (!reason) {
                reasonError.textContent = 'Please provide a reason before continuing.';
                reasonError.classList.remove('d-none');
                reasonInput.focus();
                return;
            }

            const { action, propertyId } = pendingAction;
            const endpoint = action === 'requestChanges' ? 'request-changes' : action;

            reasonSubmit.disabled = true;
            reasonSubmit.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Processing...';

            try {
                await request(`/api/moderation/properties/${propertyId}/${endpoint}`, {
                    method: 'POST',
                    body: JSON.stringify({ reason }),
                });

                pendingAction = null;
                reasonModal.hide();
                detailModal.hide();
                await loadListings();
            } catch (error) {
                reasonError.textContent = error.message;
                reasonError.classList.remove('d-none');
            } finally {
                reasonSubmit.disabled = false;
                reasonSubmit.innerHTML = 'Confirm action <i class="bi bi-arrow-right"></i>';
            }
        };

        const approveListing = async (propertyId) => {
            if (!window.confirm('Approve this property listing? It will become publicly available.')) return;

            try {
                await request(`/api/moderation/properties/${propertyId}/approve`, {
                    method: 'POST',
                    body: JSON.stringify({}),
                });

                detailModal.hide();
                await loadListings();
            } catch (error) {
                showError(error.message);
            }
        };

        document.querySelectorAll('[data-listing-status]').forEach((button) => {
            button.addEventListener('click', () => {
                if (loading || status === button.dataset.listingStatus) return;

                status = button.dataset.listingStatus;
                currentPage = 1;
                updateHeadings();
                loadListings();
            });
        });

        perPageSelect.addEventListener('change', () => {
            perPage = Number(perPageSelect.value) || 15;
            currentPage = 1;
            loadListings();
        });

        refreshButton.addEventListener('click', loadListings);

        pagination.addEventListener('click', (event) => {
            const button = event.target.closest('[data-listing-page]');
            if (!button || button.disabled || loading) return;

            currentPage = Number(button.dataset.listingPage) || 1;
            loadListings();
        });

        tableBody.addEventListener('click', (event) => {
            const button = event.target.closest('[data-listing-action]');
            if (!button) return;

            const action = button.dataset.listingAction;

            if (action === 'refresh') {
                loadListings();
                return;
            }

            const propertyId = Number(button.dataset.listingId);
            const property = currentProperties.find((item) => Number(item.id) === propertyId);

            if (!property) return;

            if (action === 'view') {
                showDetails(property);
            } else if (action === 'approve') {
                approveListing(propertyId);
            } else if (action === 'reject') {
                openReasonModal('reject', propertyId);
            } else if (action === 'unpublish') {
                openReasonModal('unpublish', propertyId);
            }
        });

        detailBody.addEventListener('click', (event) => {
            const button = event.target.closest('[data-detail-action]');
            if (!button) return;

            const action = button.dataset.detailAction;
            const propertyId = Number(button.dataset.propertyId);

            if (action === 'approve') approveListing(propertyId);
            if (action === 'reject') openReasonModal('reject', propertyId);
            if (action === 'request-changes') openReasonModal('requestChanges', propertyId);
            if (action === 'unpublish') openReasonModal('unpublish', propertyId);
        });

        reasonInput.addEventListener('input', () => {
            reasonCounter.textContent = `${reasonInput.value.length} / 2000`;
        });

        reasonSubmit.addEventListener('click', submitReasonAction);

        detailModalElement.addEventListener('show.bs.modal', (event) => {
            const property = currentProperties.find((item) => {
                return Number(item.id) === Number(event.relatedTarget?.dataset?.listingId);
            });

            if (!property) return;
        });

        const originalShowDetails = showDetails;
        const enhancedShowDetails = (property) => {
            originalShowDetails(property);

            const actions = property.status === 'pending'
                ? `
                    <button type="button" class="listings-submit-action" data-detail-action="approve" data-property-id="${escape(property.id)}"><i class="bi bi-check-lg"></i> Approve listing</button>
                    <button type="button" class="listings-secondary-action" data-detail-action="request-changes" data-property-id="${escape(property.id)}">Request changes</button>
                    <button type="button" class="listings-danger-action" data-detail-action="reject" data-property-id="${escape(property.id)}">Reject listing</button>`
                : property.status === 'active'
                    ? `<button type="button" class="listings-danger-action" data-detail-action="unpublish" data-property-id="${escape(property.id)}"><i class="bi bi-eye-slash"></i> Unpublish listing</button>`
                    : '';

            detailBody.insertAdjacentHTML('beforeend', `<div class="listings-detail-actions">${actions}</div>`);
        };

        // Use the enhanced detail renderer for table actions.
        tableBody.addEventListener('dblclick', () => {});
        const originalTableClick = tableBody.onclick;
        void originalTableClick;

        // Replace the view action handler with the full detail view.
        tableBody.addEventListener('click', (event) => {
            const button = event.target.closest('[data-listing-action="view"]');
            if (!button) return;

            const property = currentProperties.find((item) => Number(item.id) === Number(button.dataset.listingId));
            if (property) enhancedShowDetails(property);
        });

        pendingCount.textContent = 'Live';
        updateHeadings();
        loadListings();
    };

    document.addEventListener('DOMContentLoaded', initListingManagement);
})();
// ============================================================
// RENTSIFER REPORTS MANAGEMENT MODULE
// ============================================================

(() => {
    'use strict';

    const initReports = () => {
        const page = document.getElementById('adminReportsPage');
        if (!page) return;

        const tableBody = document.getElementById('reportsTableBody');
        const statusFilter = document.getElementById('reportsStatusFilter');
        const categoryFilter = document.getElementById('reportsCategoryFilter');
        const refreshButton = document.getElementById('reportsRefresh');
        const resetButton = document.getElementById('reportsResetFilters');
        const errorBox = document.getElementById('reportsError');
        const errorText = document.getElementById('reportsErrorText');
        const errorClose = document.getElementById('reportsErrorClose');
        const summary = document.getElementById('reportsResultSummary');
        const paginationInfo = document.getElementById('reportsPaginationInfo');
        const paginationControls = document.getElementById('reportsPaginationControls');

        const detailsModalElement = document.getElementById('reportDetailsModal');
        const detailsTitle = document.getElementById('reportDetailsTitle');
        const detailsBody = document.getElementById('reportDetailsBody');
        const detailsFooter = document.getElementById('reportDetailsFooter');

        const resolutionModalElement = document.getElementById('reportResolutionModal');
        const resolutionTitle = document.getElementById('reportResolutionTitle');
        const resolutionDescription = document.getElementById('reportResolutionDescription');
        const resolutionInput = document.getElementById('reportResolutionInput');
        const resolutionCounter = document.getElementById('reportResolutionCounter');
        const resolutionError = document.getElementById('reportResolutionError');
        const resolutionSubmit = document.getElementById('reportResolutionSubmit');

        if (!window.bootstrap || !detailsModalElement || !resolutionModalElement) {
            console.error('Reports module requires Bootstrap modal support.');
            return;
        }

        const detailsModal = bootstrap.Modal.getOrCreateInstance(detailsModalElement);
        const resolutionModal = bootstrap.Modal.getOrCreateInstance(resolutionModalElement);

        let reports = [];
        let currentPage = 1;
        let lastPage = 1;
        let loading = false;
        let pendingDecision = null;

        const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        })[char]);

        const categoryLabels = {
            fraud: 'Fraud',
            scam: 'Scam',
            misleading_information: 'Misleading information',
            inappropriate_content: 'Inappropriate content',
            harassment: 'Harassment',
            duplicate_listing: 'Duplicate listing',
            suspicious_activity: 'Suspicious activity',
            other: 'Other'
        };

        const statusLabels = {
            pending: 'Pending',
            under_review: 'Under review',
            resolved: 'Resolved',
            dismissed: 'Dismissed'
        };

        const formatDate = (value) => {
            if (!value) return '—';
            const date = new Date(value);
            if (Number.isNaN(date.getTime())) return '—';

            return new Intl.DateTimeFormat(undefined, {
                day: '2-digit',
                month: 'short',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            }).format(date);
        };

        const showError = (message) => {
            errorText.textContent = message || 'Something went wrong.';
            errorBox.hidden = false;
        };

        const clearError = () => {
            errorBox.hidden = true;
            errorText.textContent = '';
        };

        const request = async (url, options = {}) => {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

            const headers = {
                Accept: 'application/json',
                ...(options.body ? { 'Content-Type': 'application/json' } : {}),
                ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}),
                ...options.headers
            };

            const response = await fetch(url, {
                credentials: 'same-origin',
                ...options,
                headers
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                const validationMessage = data.errors
                    ? Object.values(data.errors).flat().join(' ')
                    : '';

                throw new Error(validationMessage || data.message || `Request failed (${response.status}).`);
            }

            return data;
        };

        const statusBadge = (status) => {
            const known = statusLabels[status] || status || 'Unknown';
            return `<span class="reports-status-badge reports-status-${escapeHtml(status)}">${escapeHtml(known)}</span>`;
        };

        const renderLoading = () => {
            tableBody.innerHTML = `
                <tr><td colspan="7" class="reports-table-message">
                    <span class="reports-loading-spinner"></span> Loading reports...
                </td></tr>`;
        };

        const renderEmpty = () => {
            tableBody.innerHTML = `
                <tr><td colspan="7" class="reports-table-message">
                    <i class="bi bi-inbox"></i>
                    <strong>No reports found</strong>
                    <span>Try changing the selected filters.</span>
                </td></tr>`;
        };

        const renderRows = () => {
            if (!reports.length) {
                renderEmpty();
                return;
            }

            tableBody.innerHTML = reports.map((report) => {
                const target = report.property
                    ? `<span class="reports-target-type"><i class="bi bi-house"></i> Property</span>
                       <strong>${escapeHtml(report.property.title)}</strong>`
                    : `<span class="reports-target-type"><i class="bi bi-person"></i> Account</span>
                       <strong>${escapeHtml(report.reported_user?.name || 'Unavailable account')}</strong>`;

                return `
                    <tr>
                        <td>
                            <span class="reports-id">#${escapeHtml(report.id)}</span>
                            <span class="reports-category">${escapeHtml(categoryLabels[report.category] || report.category || 'Other')}</span>
                        </td>
                        <td class="reports-target-cell">${target}</td>
                        <td>${escapeHtml(report.reporter?.name || 'Unknown')}</td>
                        <td>${escapeHtml(report.moderator?.name || 'Unassigned')}</td>
                        <td><span class="reports-date">${escapeHtml(formatDate(report.created_at))}</span></td>
                        <td>${statusBadge(report.status)}</td>
                        <td class="text-end">
                            <button type="button" class="reports-view-button" data-report-action="view" data-report-id="${escapeHtml(report.id)}">
                                View <i class="bi bi-arrow-up-right"></i>
                            </button>
                        </td>
                    </tr>`;
            }).join('');
        };

        const renderPagination = (meta) => {
            const from = meta.from ?? 0;
            const to = meta.to ?? 0;
            const total = meta.total ?? 0;

            paginationInfo.textContent = total
                ? `Showing ${from}–${to} of ${total} reports`
                : 'No reports to display';

            paginationControls.innerHTML = '';

            const makeButton = (label, page, disabled, active = false) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = `reports-page-button${active ? ' active' : ''}`;
                button.textContent = label;
                button.disabled = disabled;
                button.addEventListener('click', () => {
                    if (!loading && page >= 1 && page <= lastPage) {
                        currentPage = page;
                        loadReports();
                    }
                });
                return button;
            };

            paginationControls.append(
                makeButton('Previous', currentPage - 1, currentPage <= 1)
            );

            const start = Math.max(1, currentPage - 2);
            const end = Math.min(lastPage, currentPage + 2);

            for (let page = start; page <= end; page++) {
                paginationControls.append(
                    makeButton(String(page), page, page === currentPage, page === currentPage)
                );
            }

            paginationControls.append(
                makeButton('Next', currentPage + 1, currentPage >= lastPage)
            );
        };

        const loadReports = async () => {
            if (loading) return;

            loading = true;
            clearError();
            renderLoading();

            const params = new URLSearchParams({
                page: String(currentPage)
            });

            if (statusFilter.value) params.set('status', statusFilter.value);
            if (categoryFilter.value) params.set('category', categoryFilter.value);

            try {
                const data = await request(`/api/moderation/reports?${params.toString()}`);
                reports = Array.isArray(data.data) ? data.data : [];
                lastPage = Math.max(1, Number(data.last_page) || 1);

                summary.textContent = `${Number(data.total) || 0} reports in the review queue`;
                renderRows();
                renderPagination(data);
            } catch (error) {
                tableBody.innerHTML = `
                    <tr><td colspan="7" class="reports-table-message reports-table-error">
                        <i class="bi bi-exclamation-triangle"></i>
                        Unable to load reports
                    </td></tr>`;
                showError(error.message);
                paginationInfo.textContent = 'Reports could not be loaded';
            } finally {
                loading = false;
            }
        };

        const findReport = (id) => reports.find((report) => Number(report.id) === Number(id));

        const openDetails = (report) => {
            detailsTitle.textContent = `Report #${report.id}`;

            const target = report.property
                ? `<div class="reports-detail-value">${escapeHtml(report.property.title)}</div><div class="reports-detail-label">Reported property</div>`
                : `<div class="reports-detail-value">${escapeHtml(report.reported_user?.name || 'Unavailable account')}</div><div class="reports-detail-label">Reported account</div>`;

            detailsBody.innerHTML = `
                <div class="reports-detail-grid">
                    <div class="reports-detail-card">${target}</div>
                    <div class="reports-detail-card">
                        <div class="reports-detail-value">${escapeHtml(categoryLabels[report.category] || report.category || 'Other')}</div>
                        <div class="reports-detail-label">Category</div>
                    </div>
                    <div class="reports-detail-card">
                        <div class="reports-detail-value">${escapeHtml(report.reporter?.name || 'Unknown')}</div>
                        <div class="reports-detail-label">Submitted by</div>
                    </div>
                    <div class="reports-detail-card">
                        <div class="reports-detail-value">${escapeHtml(report.moderator?.name || 'Unassigned')}</div>
                        <div class="reports-detail-label">Assigned moderator</div>
                    </div>
                </div>

                <div class="reports-detail-section">
                    <span class="reports-detail-label">Report status</span>
                    ${statusBadge(report.status)}
                </div>

                <div class="reports-detail-section">
                    <span class="reports-detail-label">Reason provided</span>
                    <p class="reports-reason-text">${escapeHtml(report.reason)}</p>
                </div>

                <div class="reports-detail-section">
                    <span class="reports-detail-label">Submitted</span>
                    <p>${escapeHtml(formatDate(report.created_at))}</p>
                </div>

                ${report.resolution ? `
                    <div class="reports-detail-section">
                        <span class="reports-detail-label">Resolution notes</span>
                        <p class="reports-reason-text">${escapeHtml(report.resolution)}</p>
                    </div>` : ''}
            `;

            detailsFooter.innerHTML = '<button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>';

            if (report.status === 'pending' && !report.moderator) {
                addDetailAction('Claim report', 'claim', report.id);
            }

            if (report.status === 'pending' || report.status === 'under_review') {
                if (report.moderator) {
                    addDetailAction('Start review', 'review', report.id, report.status !== 'pending');
                }
                if (report.status === 'under_review') {
                    addDetailAction('Resolve', 'resolve', report.id);
                    addDetailAction('Dismiss', 'dismiss', report.id);
                }
            }

            detailsModal.show();
        };

        const addDetailAction = (label, action, id, disabled = false) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = action === 'dismiss'
                ? 'reports-danger-button'
                : 'reports-primary-button';
            button.textContent = label;
            button.disabled = disabled;
            button.dataset.reportDetailAction = action;
            button.dataset.reportId = String(id);
            detailsFooter.prepend(button);
        };

        const openResolution = (id, decision) => {
            pendingDecision = { id, decision };
            resolutionInput.value = '';
            resolutionCounter.textContent = '0 / 2000';
            resolutionError.hidden = true;

            const isResolve = decision === 'resolved';
            resolutionTitle.textContent = isResolve ? 'Resolve report' : 'Dismiss report';
            resolutionDescription.textContent = isResolve
                ? 'Explain the action taken and why this report is considered resolved.'
                : 'Explain why this report is being dismissed.';

            resolutionSubmit.textContent = isResolve ? 'Confirm resolution' : 'Confirm dismissal';
            resolutionModal.show();
        };

        const runAction = async (action, id) => {
            clearError();

            try {
                if (action === 'claim') {
                    await request(`/api/moderation/reports/${id}/assign`, {
                        method: 'PATCH',
                        body: JSON.stringify({})
                    });
                } else if (action === 'review') {
                    await request(`/api/moderation/reports/${id}/status`, {
                        method: 'PATCH',
                        body: JSON.stringify({ status: 'under_review' })
                    });
                } else if (action === 'resolve' || action === 'dismiss') {
                    openResolution(id, action === 'resolve' ? 'resolved' : 'dismissed');
                    return;
                }

                detailsModal.hide();
                await loadReports();
            } catch (error) {
                showError(error.message);
            }
        };

        tableBody.addEventListener('click', (event) => {
            const button = event.target.closest('[data-report-action="view"]');
            if (!button) return;

            const report = findReport(button.dataset.reportId);
            if (report) openDetails(report);
        });

        detailsFooter.addEventListener('click', (event) => {
            const button = event.target.closest('[data-report-detail-action]');
            if (!button || button.disabled) return;

            runAction(button.dataset.reportDetailAction, button.dataset.reportId);
        });

        resolutionInput.addEventListener('input', () => {
            resolutionCounter.textContent = `${resolutionInput.value.length} / 2000`;
        });

        resolutionSubmit.addEventListener('click', async () => {
            if (!pendingDecision || loading) return;

            const resolution = resolutionInput.value.trim();

            if (resolution.length < 5) {
                resolutionError.textContent = 'Please enter at least 5 characters.';
                resolutionError.hidden = false;
                return;
            }

            resolutionSubmit.disabled = true;
            resolutionSubmit.textContent = 'Saving...';

            try {
                await request(`/api/moderation/reports/${pendingDecision.id}/status`, {
                    method: 'PATCH',
                    body: JSON.stringify({
                        status: pendingDecision.decision,
                        resolution
                    })
                });

                resolutionModal.hide();
                detailsModal.hide();
                pendingDecision = null;
                await loadReports();
            } catch (error) {
                resolutionError.textContent = error.message;
                resolutionError.hidden = false;
            } finally {
                resolutionSubmit.disabled = false;
                resolutionSubmit.textContent = 'Confirm decision';
            }
        });

        refreshButton.addEventListener('click', loadReports);
        errorClose.addEventListener('click', clearError);

        statusFilter.addEventListener('change', () => {
            currentPage = 1;
            loadReports();
        });

        categoryFilter.addEventListener('change', () => {
            currentPage = 1;
            loadReports();
        });

        resetButton.addEventListener('click', () => {
            statusFilter.value = '';
            categoryFilter.value = '';
            currentPage = 1;
            loadReports();
        });

        loadReports();
    };

    document.addEventListener('DOMContentLoaded', initReports);
})();
// ============================================================
// RENTSIFER PROPERTY CATALOG MANAGEMENT MODULE
// ============================================================

(() => {
    const initPropertyCatalog = () => {
        const page = document.getElementById('adminCatalogPage');
        if (!page || page.dataset.initialized === 'true') return;
        page.dataset.initialized = 'true';

        const $ = (id) => document.getElementById(id);
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
        const api = '/api/admin/catalog';

        const state = {
            property_types: [],
            cities: [],
            areas: [],
            amenities: [],
            activeTab: 'types',
            loading: false,
        };

        const errorBox = $('catalogError');
        const errorText = $('catalogErrorText');

        const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;',
        })[char]);

        const showError = (message) => {
            errorText.textContent = message || 'Something went wrong.';
            errorBox.hidden = false;
        };

        const clearError = () => {
            errorText.textContent = '';
            errorBox.hidden = true;
        };

        const request = async (url, options = {}) => {
            const method = (options.method || 'GET').toUpperCase();

            const response = await fetch(url, {
                credentials: 'same-origin',
                ...options,
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    ...(method !== 'GET' ? {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    } : {}),
                    ...(options.headers || {}),
                },
            });

            if (response.status === 401) {
                window.location.href = '/admin/login';
                throw new Error('Your session expired. Please sign in again.');
            }

            const payload = await response.json().catch(() => ({}));

            if (!response.ok) {
                const validation = payload.errors
                    ? Object.values(payload.errors).flat().join(' ')
                    : '';

                throw new Error(
                    validation || payload.message || `Request failed (${response.status}).`
                );
            }

            return payload;
        };

        const send = (url, method, data = null) => request(url, {
            method,
            ...(data ? { body: JSON.stringify(data) } : {}),
        });

        const setFeedback = (id, message = '', type = 'error') => {
            const element = $(id);
            if (!element) return;

            element.textContent = message;
            element.className = `catalog-form-feedback ${message ? `is-${type}` : ''}`;
        };

        const setSubmitting = (button, submitting, label) => {
            if (!button) return;
            button.disabled = submitting;
            if (submitting) {
                button.dataset.originalText = button.innerHTML;
                button.textContent = label || 'Saving...';
            } else if (button.dataset.originalText) {
                button.innerHTML = button.dataset.originalText;
                delete button.dataset.originalText;
            }
        };

        const emptyRow = (columns, message) => `
            <tr><td colspan="${columns}">
                <div class="catalog-empty-state">
                    <i class="bi bi-inbox"></i>
                    <strong>${escapeHtml(message)}</strong>
                </div>
            </td></tr>`;

        const actionButtons = (type, id) => `
            <div class="catalog-row-actions">
                <button type="button" class="catalog-icon-button"
                    data-catalog-edit="${type}" data-id="${escapeHtml(id)}"
                    aria-label="Edit">
                    <i class="bi bi-pencil-square"></i>
                </button>
                <button type="button" class="catalog-icon-button is-danger"
                    data-catalog-delete="${type}" data-id="${escapeHtml(id)}"
                    aria-label="Delete">
                    <i class="bi bi-trash3"></i>
                </button>
            </div>`;

        const renderTypes = () => {
            const body = $('propertyTypeTableBody');
            $('catalogTypeCount').textContent = state.property_types.length;
            $('catalogTabTypes').textContent = state.property_types.length;
            $('propertyTypeTableCount').textContent = `${state.property_types.length} ITEMS`;

            if (!state.property_types.length) {
                body.innerHTML = emptyRow(3, 'No property types have been added yet.');
                return;
            }

            body.innerHTML = state.property_types.map((item) => `
                <tr>
                    <td>
                        <div class="catalog-primary-cell">
                            <span class="catalog-row-icon"><i class="bi bi-house"></i></span>
                            <strong>${escapeHtml(item.name)}</strong>
                        </div>
                    </td>
                    <td>
                        <label class="catalog-status-toggle">
                            <input type="checkbox" data-catalog-toggle="${item.id}"
                                ${item.active ? 'checked' : ''}>
                            <span class="catalog-status-track"></span>
                            <span class="catalog-status-label">${item.active ? 'Active' : 'Inactive'}</span>
                        </label>
                    </td>
                    <td>${actionButtons('property-types', item.id)}</td>
                </tr>
            `).join('');
        };

        const renderLocations = () => {
            const cityBody = $('cityTableBody');
            const areaBody = $('areaTableBody');

            const areaCount = state.areas.length;
            $('catalogLocationCount').textContent = `${state.cities.length} / ${areaCount}`;
            $('catalogTabLocations').textContent = state.cities.length + areaCount;
            $('cityTableCount').textContent = `${state.cities.length} CITIES`;
            $('areaTableCount').textContent = `${areaCount} AREAS`;

            if (!state.cities.length) {
                cityBody.innerHTML = emptyRow(3, 'No cities have been added yet.');
            } else {
                cityBody.innerHTML = state.cities.map((city) => `
                    <tr>
                        <td>
                            <div class="catalog-primary-cell">
                                <span class="catalog-row-icon"><i class="bi bi-geo-alt"></i></span>
                                <strong>${escapeHtml(city.city_name)}</strong>
                            </div>
                        </td>
                        <td><span class="catalog-count-pill">${(city.areas || []).length} areas</span></td>
                        <td>${actionButtons('cities', city.id)}</td>
                    </tr>
                `).join('');
            }

            if (!state.areas.length) {
                areaBody.innerHTML = emptyRow(3, 'No areas have been added yet.');
            } else {
                areaBody.innerHTML = state.areas.map((area) => `
                    <tr>
                        <td><strong>${escapeHtml(area.area_name)}</strong></td>
                        <td><span class="catalog-parent-city">${escapeHtml(area.city?.city_name || 'Unknown city')}</span></td>
                        <td>${actionButtons('areas', area.area_id)}</td>
                    </tr>
                `).join('');
            }

            const citySelect = $('areaCity');
            const selected = citySelect.value;

            citySelect.innerHTML = '<option value="">Select a city</option>' +
                state.cities.map((city) =>
                    `<option value="${city.id}">${escapeHtml(city.city_name)}</option>`
                ).join('');

            if (state.cities.some((city) => String(city.id) === selected)) {
                citySelect.value = selected;
            }

            citySelect.disabled = state.cities.length === 0;
            $('areaSubmit').disabled = state.cities.length === 0;
        };

        const renderAmenities = () => {
            const body = $('amenityTableBody');
            $('catalogAmenityCount').textContent = state.amenities.length;
            $('catalogTabAmenities').textContent = state.amenities.length;
            $('amenityTableCount').textContent = `${state.amenities.length} ITEMS`;

            if (!state.amenities.length) {
                body.innerHTML = emptyRow(3, 'No amenities have been added yet.');
                return;
            }

            body.innerHTML = state.amenities.map((item) => `
                <tr>
                    <td>
                        <div class="catalog-primary-cell">
                            <span class="catalog-row-icon"><i class="bi bi-stars"></i></span>
                            <strong>${escapeHtml(item.name)}</strong>
                        </div>
                    </td>
                    <td><span class="catalog-count-pill">${Number(item.properties_count || 0)} properties</span></td>
                    <td>${actionButtons('amenities', item.id)}</td>
                </tr>
            `).join('');
        };

        const renderAll = () => {
            renderTypes();
            renderLocations();
            renderAmenities();
            $('catalogLastUpdated').textContent =
                `Updated ${new Intl.DateTimeFormat(undefined, {
                    hour: 'numeric',
                    minute: '2-digit'
                }).format(new Date())}`;
        };

        const loadCatalog = async () => {
            if (state.loading) return;
            state.loading = true;
            clearError();
            $('catalogRefresh').disabled = true;

            try {
                const payload = await request(api);
                const data = payload.data || {};

                state.property_types = Array.isArray(data.property_types) ? data.property_types : [];
                state.cities = Array.isArray(data.cities) ? data.cities : [];
                state.areas = Array.isArray(data.areas) ? data.areas : [];
                state.amenities = Array.isArray(data.amenities) ? data.amenities : [];

                renderAll();
            } catch (error) {
                showError(error.message);
            } finally {
                state.loading = false;
                $('catalogRefresh').disabled = false;
            }
        };

        const resetTypeForm = () => {
            $('propertyTypeForm').reset();
            $('propertyTypeId').value = '';
            $('propertyTypeActive').checked = true;
            $('propertyTypeFormTitle').textContent = 'Add property type';
            $('propertyTypeSubmit').innerHTML = '<i class="bi bi-plus-lg"></i> Add type';
            $('propertyTypeCancel').hidden = true;
            setFeedback('propertyTypeFeedback');
        };

        const resetCityForm = () => {
            $('cityForm').reset();
            $('cityId').value = '';
            $('cityFormTitle').textContent = 'Add a city';
            $('citySubmit').innerHTML = '<i class="bi bi-plus-lg"></i> Add city';
            $('cityCancel').hidden = true;
            setFeedback('cityFeedback');
        };

        const resetAreaForm = () => {
            $('areaForm').reset();
            $('areaId').value = '';
            $('areaFormTitle').textContent = 'Add an area';
            $('areaSubmit').innerHTML = '<i class="bi bi-plus-lg"></i> Add area';
            $('areaCancel').hidden = true;
            setFeedback('areaFeedback');
        };

        const resetAmenityForm = () => {
            $('amenityForm').reset();
            $('amenityId').value = '';
            $('amenityFormTitle').textContent = 'Add amenity';
            $('amenitySubmit').innerHTML = '<i class="bi bi-plus-lg"></i> Add amenity';
            $('amenityCancel').hidden = true;
            setFeedback('amenityFeedback');
        };

        const resetForm = (type) => ({
            'property-types': resetTypeForm,
            cities: resetCityForm,
            areas: resetAreaForm,
            amenities: resetAmenityForm,
        }[type]?.());

        const editItem = (type, id) => {
            if (type === 'property-types') {
                const item = state.property_types.find((row) => String(row.id) === String(id));
                if (!item) return;
                $('propertyTypeId').value = item.id;
                $('propertyTypeName').value = item.name;
                $('propertyTypeActive').checked = Boolean(item.active);
                $('propertyTypeFormTitle').textContent = 'Edit property type';
                $('propertyTypeSubmit').innerHTML = '<i class="bi bi-check-lg"></i> Save changes';
                $('propertyTypeCancel').hidden = false;
                $('propertyTypeName').focus();
            } else if (type === 'cities') {
                const item = state.cities.find((row) => String(row.id) === String(id));
                if (!item) return;
                $('cityId').value = item.id;
                $('cityName').value = item.city_name;
                $('cityFormTitle').textContent = 'Edit city';
                $('citySubmit').innerHTML = '<i class="bi bi-check-lg"></i> Save changes';
                $('cityCancel').hidden = false;
                $('cityName').focus();
            } else if (type === 'areas') {
                const item = state.areas.find((row) => String(row.area_id) === String(id));
                if (!item) return;
                $('areaId').value = item.area_id;
                $('areaCity').value = item.city_id;
                $('areaName').value = item.area_name;
                $('areaFormTitle').textContent = 'Edit area';
                $('areaSubmit').innerHTML = '<i class="bi bi-check-lg"></i> Save changes';
                $('areaCancel').hidden = false;
                $('areaName').focus();
            } else if (type === 'amenities') {
                const item = state.amenities.find((row) => String(row.id) === String(id));
                if (!item) return;
                $('amenityId').value = item.id;
                $('amenityName').value = item.name;
                $('amenityFormTitle').textContent = 'Edit amenity';
                $('amenitySubmit').innerHTML = '<i class="bi bi-check-lg"></i> Save changes';
                $('amenityCancel').hidden = false;
                $('amenityName').focus();
            }
        };

        const submitForm = async (event, config) => {
            event.preventDefault();
            if (state.loading) return;

            const form = event.currentTarget;
            const button = form.querySelector('[type="submit"]');
            const id = $(config.id).value;
            const method = id ? 'PATCH' : 'POST';
            const url = id ? `${api}/${config.endpoint}/${encodeURIComponent(id)}` : `${api}/${config.endpoint}`;

            const data = config.values();
            setFeedback(config.feedback);
            setSubmitting(button, true);

            try {
                const result = await send(url, method, data);
                resetForm(config.endpoint);
                await loadCatalog();
                setFeedback(config.feedback, result.message || 'Saved successfully.', 'success');
            } catch (error) {
                setFeedback(config.feedback, error.message);
            } finally {
                setSubmitting(button, false);
            }
        };

        $('propertyTypeForm').addEventListener('submit', (event) => submitForm(event, {
            id: 'propertyTypeId',
            endpoint: 'property-types',
            feedback: 'propertyTypeFeedback',
            values: () => ({
                name: $('propertyTypeName').value.trim(),
                active: $('propertyTypeActive').checked,
            }),
        }));

        $('cityForm').addEventListener('submit', (event) => submitForm(event, {
            id: 'cityId',
            endpoint: 'cities',
            feedback: 'cityFeedback',
            values: () => ({ city_name: $('cityName').value.trim() }),
        }));

        $('areaForm').addEventListener('submit', (event) => submitForm(event, {
            id: 'areaId',
            endpoint: 'areas',
            feedback: 'areaFeedback',
            values: () => ({
                city_id: Number($('areaCity').value),
                area_name: $('areaName').value.trim(),
            }),
        }));

        $('amenityForm').addEventListener('submit', (event) => submitForm(event, {
            id: 'amenityId',
            endpoint: 'amenities',
            feedback: 'amenityFeedback',
            values: () => ({ name: $('amenityName').value.trim() }),
        }));

        $('propertyTypeCancel').addEventListener('click', resetTypeForm);
        $('cityCancel').addEventListener('click', resetCityForm);
        $('areaCancel').addEventListener('click', resetAreaForm);
        $('amenityCancel').addEventListener('click', resetAmenityForm);

        $('catalogRefresh').addEventListener('click', loadCatalog);
        $('catalogErrorClose').addEventListener('click', clearError);

        document.querySelectorAll('[data-catalog-tab]').forEach((button) => {
            button.addEventListener('click', () => {
                state.activeTab = button.dataset.catalogTab;

                document.querySelectorAll('[data-catalog-tab]').forEach((tab) => {
                    const active = tab === button;
                    tab.classList.toggle('active', active);
                    tab.setAttribute('aria-selected', active ? 'true' : 'false');
                });

                document.querySelectorAll('[data-catalog-panel]').forEach((panel) => {
                    const active = panel.dataset.catalogPanel === state.activeTab;
                    panel.classList.toggle('active', active);
                    panel.hidden = !active;
                });
            });
        });

        page.addEventListener('click', async (event) => {
            const edit = event.target.closest('[data-catalog-edit]');
            if (edit) {
                editItem(edit.dataset.catalogEdit, edit.dataset.id);
                return;
            }

            const remove = event.target.closest('[data-catalog-delete]');
            if (!remove) return;

            const type = remove.dataset.catalogDelete;
            const id = remove.dataset.id;

            const labels = {
                'property-types': 'property type',
                cities: 'city',
                areas: 'area',
                amenities: 'amenity',
            };

            if (!window.confirm(`Delete this ${labels[type]}? This action cannot be undone.`)) return;

            remove.disabled = true;

            try {
                const result = await send(
                    `${api}/${type}/${encodeURIComponent(id)}`,
                    'DELETE'
                );

                resetForm(type);
                await loadCatalog();
                clearError();
                window.alert(result.message || 'Record deleted successfully.');
            } catch (error) {
                showError(error.message);
            } finally {
                remove.disabled = false;
            }
        });

        page.addEventListener('change', async (event) => {
            const toggle = event.target.closest('[data-catalog-toggle]');
            if (!toggle) return;

            const id = toggle.dataset.catalogToggle;
            const item = state.property_types.find((row) => String(row.id) === String(id));
            if (!item) return;

            toggle.disabled = true;

            try {
                await send(`${api}/property-types/${encodeURIComponent(id)}`, 'PATCH', {
                    active: toggle.checked,
                });
                await loadCatalog();
            } catch (error) {
                toggle.checked = !toggle.checked;
                showError(error.message);
            } finally {
                toggle.disabled = false;
            }
        });

        loadCatalog();
    };

    document.addEventListener('DOMContentLoaded', initPropertyCatalog);
})();
// ============================================================
// RENTSIFER SUPPORT MANAGEMENT MODULE
// Read-only queue, ticket details and conversation
// ============================================================

(() => {
    const initSupport = () => {
        const page = document.getElementById('adminSupportPage');
        if (!page || page.dataset.initialized === 'true') return;
        page.dataset.initialized = 'true';

        const $ = (id) => document.getElementById(id);
        const rows = $('supportTicketRows');
        const errorBox = $('supportError');
        const summary = $('supportResultSummary');
        const pagination = $('supportPagination');
        const details = $('supportTicketDetails');

        const state = { page: 1, lastPage: 1, loading: false };

        const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;',
        })[char]);

        const formatDate = (value) => {
            if (!value) return '—';
            const date = new Date(value);
            return Number.isNaN(date.getTime()) ? '—' : date.toLocaleString();
        };

        const request = async (url) => {
            const response = await fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });

            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                throw new Error(payload.message || `Request failed (${response.status})`);
            }
            return payload;
        };

        const showError = (message) => {
            errorBox.textContent = message || 'Unable to load support information.';
            errorBox.hidden = false;
        };

        const clearError = () => {
            errorBox.textContent = '';
            errorBox.hidden = true;
        };

        const statusLabel = (status) => ({
            open: 'Open',
            in_progress: 'In progress',
            resolved: 'Resolved',
            closed: 'Closed',
        })[status] || status || 'Unknown';

        const renderRows = (tickets) => {
            if (!tickets.length) {
                rows.innerHTML = '<tr><td colspan="7" class="support-table-message">No support tickets found.</td></tr>';
                return;
            }

            rows.innerHTML = tickets.map((ticket) => `
                <tr>
                    <td>
                        <strong>#${escapeHtml(ticket.id)}</strong>
                        <span class="support-ticket-subject">${escapeHtml(ticket.subject)}</span>
                    </td>
                    <td>${escapeHtml(ticket.user?.name || ticket.name || ticket.email || 'Guest')}</td>
                    <td>${escapeHtml(ticket.category || 'General')}</td>
                    <td>${escapeHtml(ticket.assignee?.name || 'Unassigned')}</td>
                    <td><span class="support-status support-status-${escapeHtml(ticket.status)}">${escapeHtml(statusLabel(ticket.status))}</span></td>
                    <td>${escapeHtml(formatDate(ticket.created_at))}</td>
                    <td><button type="button" class="support-view-ticket" data-ticket-id="${escapeHtml(ticket.id)}">View <i class="bi bi-arrow-up-right"></i></button></td>
                </tr>
            `).join('');
        };

        const renderPagination = () => {
            pagination.innerHTML = `
                <span>Page ${state.page} of ${state.lastPage}</span>
                <div>
                    <button type="button" data-support-page="${state.page - 1}" ${state.page <= 1 ? 'disabled' : ''}>Previous</button>
                    <button type="button" data-support-page="${state.page + 1}" ${state.page >= state.lastPage ? 'disabled' : ''}>Next</button>
                </div>
            `;
        };

        const loadTickets = async () => {
            if (state.loading) return;
            state.loading = true;
            clearError();
            summary.textContent = 'Loading support tickets…';
            rows.innerHTML = '<tr><td colspan="7" class="support-table-message">Loading tickets…</td></tr>';

            try {
                const params = new URLSearchParams({ page: String(state.page) });
                const status = $('supportStatusFilter').value;
                const category = $('supportCategoryFilter').value.trim();
                const assignee = $('supportAssigneeFilter').value.trim();

                if (status) params.set('status', status);
                if (category) params.set('category', category);
                if (assignee) params.set('assigned_to', assignee);

                const payload = await request(`${page.dataset.queueUrl}?${params.toString()}`);
                const tickets = Array.isArray(payload.data) ? payload.data : [];

                state.page = Number(payload.current_page || 1);
                state.lastPage = Number(payload.last_page || 1);

                summary.textContent = `${payload.total ?? tickets.length} ticket(s) found`;
                renderRows(tickets);
                renderPagination();
            } catch (error) {
                summary.textContent = 'Could not load tickets';
                rows.innerHTML = '<tr><td colspan="7" class="support-table-message">Ticket list unavailable.</td></tr>';
                pagination.innerHTML = '';
                showError(error.message);
            } finally {
                state.loading = false;
            }
        };

        const loadTicketDetails = async (id) => {
            clearError();
            details.hidden = false;
            $('supportDetailSubject').textContent = `Ticket #${id}`;
            $('supportDetailContent').innerHTML = '<p class="support-detail-loading">Loading ticket details…</p>';
            $('supportConversation').innerHTML = '';

            try {
                const base = page.dataset.ticketUrl.replace(/\/$/, '');
                const [ticketPayload, messagePayload] = await Promise.all([
                    request(`${base}/${encodeURIComponent(id)}`),
                    request(`${base}/${encodeURIComponent(id)}/messages`),
                ]);

                const ticket = ticketPayload.data;
                const messages = Array.isArray(messagePayload.data) ? messagePayload.data : [];

                $('supportDetailSubject').textContent = ticket.subject || `Ticket #${id}`;
                $('supportDetailContent').innerHTML = `
                    <div class="support-detail-grid">
                        <div><span>Ticket</span><strong>#${escapeHtml(ticket.id)}</strong></div>
                        <div><span>Customer</span><strong>${escapeHtml(ticket.user?.name || ticket.name || ticket.email || 'Guest')}</strong></div>
                        <div><span>Email</span><strong>${escapeHtml(ticket.email || 'Not provided')}</strong></div>
                        <div><span>Phone</span><strong>${escapeHtml(ticket.phone || 'Not provided')}</strong></div>
                        <div><span>Category</span><strong>${escapeHtml(ticket.category || 'General')}</strong></div>
                        <div><span>Assigned to</span><strong>${escapeHtml(ticket.assignee?.name || 'Unassigned')}</strong></div>
                        <div><span>Status</span><strong>${escapeHtml(statusLabel(ticket.status))}</strong></div>
                        <div><span>Created</span><strong>${escapeHtml(formatDate(ticket.created_at))}</strong></div>
                    </div>
                    <div class="support-description">
                        <span>Customer request</span>
                        <p>${escapeHtml(ticket.description || 'No description provided.').replace(/\n/g, '<br>')}</p>
                    </div>
                `;

                $('supportConversation').innerHTML = `
                    <h3>Conversation</h3>
                    ${messages.length ? messages.map((message) => `
                        <article class="support-message">
                            <div><strong>${escapeHtml(message.sender?.name || 'Unknown')}</strong><time>${escapeHtml(formatDate(message.created_at))}</time></div>
                            <p>${escapeHtml(message.message || '').replace(/\n/g, '<br>')}</p>
                        </article>
                    `).join('') : '<p class="support-empty-conversation">No messages in this conversation yet.</p>'}
                `;
                details.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } catch (error) {
                $('supportDetailContent').innerHTML = '<p class="support-detail-loading">Unable to load this ticket.</p>';
                showError(error.message);
            }
        };

        $('supportApplyFilters').addEventListener('click', () => {
            state.page = 1;
            loadTickets();
        });

        $('supportResetFilters').addEventListener('click', () => {
            $('supportStatusFilter').value = '';
            $('supportCategoryFilter').value = '';
            $('supportAssigneeFilter').value = '';
            state.page = 1;
            loadTickets();
        });

        $('supportRefresh').addEventListener('click', loadTickets);
        $('supportCloseDetails').addEventListener('click', () => { details.hidden = true; });

        rows.addEventListener('click', (event) => {
            const button = event.target.closest('[data-ticket-id]');
            if (button) loadTicketDetails(button.dataset.ticketId);
        });

        pagination.addEventListener('click', (event) => {
            const button = event.target.closest('[data-support-page]');
            if (!button || button.disabled) return;
            state.page = Number(button.dataset.supportPage);
            loadTickets();
        });

        loadTickets();
    };

    document.addEventListener('DOMContentLoaded', initSupport);
})();
// Settings section navigation
(() => {
    const initSettingsTabs = () => {
        const page = document.querySelector('.settings-page');
        if (!page) return;

        const tabs = [...page.querySelectorAll('[data-settings-tab]')];
        const panels = [...page.querySelectorAll('[data-settings-panel]')];

        const activate = (name) => {
            tabs.forEach((tab) => {
                const selected = tab.dataset.settingsTab === name;
                tab.classList.toggle('active', selected);
                tab.setAttribute('aria-selected', selected ? 'true' : 'false');
            });

            panels.forEach((panel) => {
                const selected = panel.dataset.settingsPanel === name;
                panel.hidden = !selected;
                panel.classList.toggle('active', selected);
            });
        };

        tabs.forEach((tab) => {
            tab.setAttribute('role', 'tab');
            tab.addEventListener('click', () => activate(tab.dataset.settingsTab));
        });

        panels.forEach((panel) => panel.setAttribute('role', 'tabpanel'));
        activate('faqs');
    };

    document.addEventListener('DOMContentLoaded', initSettingsTabs);
})();