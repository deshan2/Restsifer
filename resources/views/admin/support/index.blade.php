@extends('admin.layouts.app')

@section('title', 'Support Management')
@section('breadcrumb', 'Support')

@section('content')
<div class="admin-page support-page" id="adminSupportPage"
     data-queue-url="{{ url('/api/moderation/support-tickets') }}"
     data-ticket-url="{{ url('/api/support/tickets') }}">

    <div class="admin-page-intro">
        <div>
            <div class="admin-eyebrow">CUSTOMER EXPERIENCE</div>
            <h1>Support Management</h1>
            <p>Review support requests, manage ticket ownership, and assist customers.</p>
        </div>
        <span class="support-access-label"><i class="bi bi-shield-check"></i> Support workspace</span>
    </div>

    <div class="support-toolbar">
        <div>
            <strong>Support ticket queue</strong>
            <span>Review and manage incoming requests</span>
        </div>
        <button type="button" class="support-refresh-button" id="supportRefresh">
            <i class="bi bi-arrow-clockwise"></i> Refresh
        </button>
    </div>

    <div class="support-error" id="supportError" role="alert" hidden></div>

    <div class="support-filter-panel">
        <label>
            Status
            <select id="supportStatusFilter">
                <option value="">All statuses</option>
                <option value="open">Open</option>
                <option value="in_progress">In progress</option>
                <option value="resolved">Resolved</option>
                <option value="closed">Closed</option>
            </select>
        </label>
        <label>
            Category
            <input type="text" id="supportCategoryFilter" placeholder="Filter category">
        </label>
        <label>
            Assigned to
            <input type="number" min="1" id="supportAssigneeFilter" placeholder="User ID">
        </label>
        <button type="button" id="supportApplyFilters">Apply filters</button>
        <button type="button" id="supportResetFilters">Reset</button>
    </div>

    <div class="support-table-card">
        <div class="support-result-summary" id="supportResultSummary">Loading support tickets…</div>
        <div class="support-table-wrapper">
            <table class="support-table">
                <thead>
                    <tr>
                        <th>Ticket</th>
                        <th>Customer</th>
                        <th>Category</th>
                        <th>Assigned to</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="supportTicketRows">
                    <tr><td colspan="7" class="support-table-message">Loading tickets…</td></tr>
                </tbody>
            </table>
        </div>
        <div class="support-pagination" id="supportPagination"></div>
    </div>

    <div class="support-detail-panel" id="supportTicketDetails" hidden>
        <div class="support-detail-heading">
            <div>
                <div class="admin-eyebrow">TICKET DETAILS</div>
                <h2 id="supportDetailSubject">Ticket</h2>
            </div>
            <button type="button" id="supportCloseDetails" aria-label="Close details">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <div id="supportDetailContent"></div>
        <div class="support-conversation" id="supportConversation"></div>
    </div>
</div>
@endsection