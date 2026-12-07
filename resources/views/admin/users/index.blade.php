@extends('admin.layouts.app')

@section('title', 'User Management')
@section('breadcrumb', 'User Management')

@section('content')
<section class="page-intro users-page-intro" data-current-user-id="{{ auth()->id() }}">
    <div>
        <span class="eyebrow">MANAGEMENT / PLATFORM ACCOUNTS</span>
        <h1>User Management<span class="heading-dot">.</span></h1>
        <p>Search, review and manage registered Rentsifer accounts.</p>
    </div>
    <div class="intro-meta">
        <span class="live-pulse"></span>
        <span>Live database records</span>
    </div>
</section>

<section class="users-toolbar">
    <div class="users-toolbar-copy">
        <span class="toolbar-mark"></span>
        <strong>Platform users</strong>
        <span class="toolbar-muted" id="usersResultCount">Loading accounts...</span>
    </div>
    <button type="button" class="btn btn-refresh" id="refreshUsers">
        <i class="bi bi-arrow-clockwise"></i> Refresh
    </button>
</section>

<div class="users-error d-none" id="usersError" role="alert"></div>

<section class="users-filter-panel" aria-label="User filters">
    <div class="users-search-wrap">
        <i class="bi bi-search"></i>
        <input
            type="search"
            id="usersSearch"
            class="users-filter-input"
            placeholder="Search name, email or phone..."
            autocomplete="off"
            aria-label="Search users"
        >
        <button type="button" id="clearUsersSearch" class="users-clear-search" aria-label="Clear search">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <label class="users-filter-field">
        <span>Role</span>
        <select id="usersRoleFilter" class="users-filter-input">
            <option value="">All roles</option>
            <option value="tenant">Tenant</option>
            <option value="landlord">Landlord</option>
            <option value="agent">Agent</option>
            <option value="administrator">Administrator</option>
            <option value="support_moderator">Support moderator</option>
        </select>
    </label>

    <label class="users-filter-field">
        <span>Account status</span>
        <select id="usersStatusFilter" class="users-filter-input">
            <option value="">All statuses</option>
            <option value="active">Active</option>
            <option value="pending">Pending</option>
            <option value="suspended">Suspended</option>
            <option value="inactive">Inactive</option>
        </select>
    </label>
</section>

<section class="users-table-card">
    <div class="users-table-heading">
        <div>
            <h2>Registered accounts</h2>
            <p>Account information and access controls</p>
        </div>
        <span class="users-table-live"><span></span> DATABASE</span>
    </div>

    <div class="users-table-scroll">
        <table class="users-table">
            <thead>
                <tr>
                    <th scope="col">USER</th>
                    <th scope="col">ROLE</th>
                    <th scope="col">STATUS</th>
                    <th scope="col">EMAIL VERIFICATION</th>
                    <th scope="col">JOINED</th>
                    <th scope="col"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody id="usersTableBody">
                <tr>
                    <td colspan="6">
                        <div class="users-loading">
                            <span class="users-spinner"></span>
                            Loading registered accounts...
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="users-table-footer">
        <span id="usersPaginationInfo">Loading...</span>
        <div class="users-pagination" id="usersPagination">
            <button type="button" disabled aria-label="Previous page"><i class="bi bi-chevron-left"></i></button>
            <button type="button" disabled aria-label="Next page"><i class="bi bi-chevron-right"></i></button>
        </div>
    </div>
</section>

<div class="modal fade users-detail-modal" id="userDetailsModal" tabindex="-1" aria-labelledby="userDetailsTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <span class="eyebrow">ACCOUNT MANAGEMENT</span>
                    <h2 class="modal-title" id="userDetailsTitle">User details</h2>
                </div>
                <button type="button" class="users-modal-close" data-bs-dismiss="modal" aria-label="Close">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <div class="modal-body" id="userDetailsBody">
                <div class="users-loading"><span class="users-spinner"></span>Loading account details...</div>
            </div>
        </div>
    </div>
</div>
@endsection