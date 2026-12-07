@extends('admin.layouts.app')

@section('title', 'Overview')
@section('breadcrumb', 'Overview')

@section('content')
    <section class="page-intro">
        <div>
            <span class="eyebrow">PLATFORM OVERVIEW / LIVE OPERATIONS</span>
            <h1><span id="dashboardGreeting" data-user-name="{{ explode(' ', auth()->user()->name)[0] }}">Good day, {{ explode(' ', auth()->user()->name)[0] }}</span><span class="heading-dot">.</span></h1>
            <p>Here is what is happening across your Rentsifer platform.</p>
        </div>
        <div class="intro-meta">
            <span class="live-pulse"></span>
            <span>Live platform data</span>
        </div>
    </section>

    <section class="overview-toolbar">
        <div><span class="toolbar-mark"></span><strong>Platform performance</strong><span class="toolbar-muted">Updated from your database</span></div>
        <button type="button" class="btn btn-refresh" id="refreshDashboard"><i class="bi bi-arrow-clockwise"></i> Refresh data</button>
    </section>

    <div class="dashboard-error d-none" id="dashboardError" role="alert"></div>

    <section class="metric-grid" aria-label="Platform key performance indicators">
        <article class="metric-card metric-card-primary">
            <div class="metric-top"><span>Total users</span><span class="metric-icon"><i class="bi bi-people"></i></span></div>
            <div class="metric-value" id="metricUsers">—</div>
            <div class="metric-foot"><span class="metric-foot-dot"></span>Registered platform accounts</div>
        </article>
        <article class="metric-card">
            <div class="metric-top"><span>Property listings</span><span class="metric-icon"><i class="bi bi-buildings"></i></span></div>
            <div class="metric-value" id="metricProperties">—</div>
            <div class="metric-foot"><span class="metric-foot-dot teal"></span><span id="metricActiveListings">—</span> active listings</div>
        </article>
        <article class="metric-card">
            <div class="metric-top"><span>Pending approvals</span><span class="metric-icon amber"><i class="bi bi-hourglass-split"></i></span></div>
            <div class="metric-value" id="metricPending">—</div>
            <div class="metric-foot"><span class="metric-foot-dot amber"></span>Awaiting moderation</div>
        </article>
        <article class="metric-card">
            <div class="metric-top"><span>Open reports</span><span class="metric-icon rose"><i class="bi bi-flag"></i></span></div>
            <div class="metric-value" id="metricReports">—</div>
            <div class="metric-foot"><span class="metric-foot-dot rose"></span><span id="metricTotalReports">—</span> total reports</div>
        </article>
        <article class="metric-card">
            <div class="metric-top"><span>Enquiries</span><span class="metric-icon violet"><i class="bi bi-chat-left-text"></i></span></div>
            <div class="metric-value" id="metricEnquiries">—</div>
            <div class="metric-foot"><span class="metric-foot-dot violet"></span>Rental conversations</div>
        </article>
        <article class="metric-card">
            <div class="metric-top"><span>Property searches</span><span class="metric-icon"><i class="bi bi-search"></i></span></div>
            <div class="metric-value" id="metricSearches">—</div>
            <div class="metric-foot"><span class="metric-foot-dot teal"></span>Last 30 days</div>
        </article>
    </section>

    <section class="dashboard-grid">
        <article class="panel-card chart-panel">
            <div class="panel-heading">
                <div><span class="eyebrow">PLATFORM GROWTH</span><h2>Activity over time</h2><p>Monthly registrations, listings and enquiries</p></div>
                <span class="panel-period">12 MONTHS</span>
            </div>
            <div class="chart-wrap"><canvas id="growthChart" aria-label="Monthly platform activity chart"></canvas></div>
            <div class="chart-legend">
                <span><i class="legend-dot navy"></i>Users</span>
                <span><i class="legend-dot teal"></i>Listings</span>
                <span><i class="legend-dot amber"></i>Enquiries</span>
            </div>
        </article>

        <article class="panel-card moderation-panel">
            <div class="panel-heading">
                <div><span class="eyebrow">TRUST & SAFETY</span><h2>Moderation pulse</h2><p>Listing review performance</p></div>
                <span class="panel-icon"><i class="bi bi-shield-check"></i></span>
            </div>
            <div class="moderation-stat">
                <span class="moderation-number" id="moderationCompleted">—</span>
                <span class="moderation-caption">Completed reviews</span>
            </div>
            <div class="moderation-divider"></div>
            <div class="moderation-row"><span>Average review time</span><strong id="moderationAverage">—</strong></div>
            <div class="moderation-row"><span>Open support tickets</span><strong id="metricSupport">—</strong></div>
            <div class="moderation-note"><i class="bi bi-info-circle"></i><span>Metrics are calculated from recorded platform activity.</span></div>
        </article>
    </section>

    <section class="dashboard-grid lower-grid">
        <article class="panel-card activity-panel">
            <div class="panel-heading">
                <div><span class="eyebrow">AUDIT TRAIL</span><h2>Recent activity</h2><p>Latest recorded administrator actions</p></div>
                <span class="activity-count" id="activityCount">0 EVENTS</span>
            </div>
            <div class="activity-list" id="recentActivity">
                <div class="loading-line"></div><div class="loading-line"></div><div class="loading-line"></div>
            </div>
        </article>

        <article class="panel-card breakdown-panel">
            <div class="panel-heading">
                <div><span class="eyebrow">PLATFORM MIX</span><h2>Account distribution</h2><p>Users by account role</p></div>
            </div>
            <div class="role-list" id="roleBreakdown">
                <div class="loading-line"></div><div class="loading-line"></div><div class="loading-line"></div>
            </div>
        </article>
    </section>
@endsection

@push('head')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
@endpush