@extends('admin.layouts.app')

@section('title', 'Listing Management')
@section('breadcrumb', 'Listing Management')

@section('content')
<section class="page-intro listings-page-intro">
    <div>
        <span class="eyebrow">MODERATION / PROPERTY INVENTORY</span>
        <h1>Listing Management<span class="heading-dot">.</span></h1>
        <p>Review property submissions and manage published listings across Rentsifer.</p>
    </div>
    <div class="intro-meta">
        <span class="live-pulse"></span>
        <span>Live database records</span>
    </div>
</section>

<section class="listings-toolbar">
    <div class="listings-toolbar-copy">
        <span class="toolbar-mark"></span>
        <div>
            <strong>Property moderation</strong>
            <small id="listingsResultCount">Loading listings...</small>
        </div>
    </div>
    <button type="button" class="btn btn-refresh" id="refreshListings">
        <i class="bi bi-arrow-clockwise"></i> Refresh
    </button>
</section>

<div class="listings-error d-none" id="listingsError" role="alert"></div>

<section class="listings-filter-panel" aria-label="Listing status filters">
    <div class="listings-tabs" role="tablist" aria-label="Listing status">
        <button type="button" class="listings-tab is-active" data-listing-status="pending" role="tab" aria-selected="true">
            <i class="bi bi-hourglass-split"></i>
            Pending review
            <span class="listings-tab-count" id="pendingListingCount">—</span>
        </button>
        <button type="button" class="listings-tab" data-listing-status="active" role="tab" aria-selected="false">
            <i class="bi bi-check-circle"></i>
            Published
        </button>
    </div>

    <label class="listings-per-page">
        <span>Rows</span>
        <select id="listingsPerPage" class="users-filter-input" aria-label="Rows per page">
            <option value="15" selected>15</option>
            <option value="25">25</option>
            <option value="50">50</option>
        </select>
    </label>
</section>

<section class="listings-table-card">
    <div class="listings-table-heading">
        <div>
            <h2 id="listingsTableTitle">Pending submissions</h2>
            <p id="listingsTableDescription">Properties waiting for an administrator review</p>
        </div>
        <span class="users-table-live"><span></span> DATABASE</span>
    </div>

    <div class="listings-table-scroll">
        <table class="listings-table">
            <thead>
                <tr>
                    <th scope="col">PROPERTY</th>
                    <th scope="col">OWNER</th>
                    <th scope="col">LOCATION</th>
                    <th scope="col">PROPERTY TYPE</th>
                    <th scope="col">RENT</th>
                    <th scope="col">STATUS</th>
                    <th scope="col"><span class="visually-hidden">Actions</span></th>
                </tr>
            </thead>
            <tbody id="listingsTableBody">
                <tr>
                    <td colspan="7">
                        <div class="listings-loading">
                            <span class="users-spinner"></span>
                            Loading property listings...
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="listings-table-footer">
        <span id="listingsPaginationInfo">Loading...</span>
        <div class="users-pagination" id="listingsPagination">
            <button type="button" disabled aria-label="Previous page"><i class="bi bi-chevron-left"></i></button>
            <span class="users-page-number">1 / 1</span>
            <button type="button" disabled aria-label="Next page"><i class="bi bi-chevron-right"></i></button>
        </div>
    </div>
</section>

<div class="modal fade listings-detail-modal" id="listingDetailsModal" tabindex="-1" aria-labelledby="listingDetailsTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <span class="eyebrow">PROPERTY REVIEW</span>
                    <h2 class="modal-title" id="listingDetailsTitle">Listing details</h2>
                </div>
                <button type="button" class="users-modal-close" data-bs-dismiss="modal" aria-label="Close">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <div class="modal-body" id="listingDetailsBody">
                <div class="listings-loading"><span class="users-spinner"></span>Loading property details...</div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade listings-reason-modal" id="listingReasonModal" tabindex="-1" aria-labelledby="listingReasonTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <span class="eyebrow">MODERATION DECISION</span>
                    <h2 class="modal-title" id="listingReasonTitle">Provide feedback</h2>
                </div>
                <button type="button" class="users-modal-close" data-bs-dismiss="modal" aria-label="Close">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <div class="modal-body">
                <p class="listings-reason-description" id="listingReasonDescription">Explain the reason for this moderation action.</p>
                <label class="users-filter-field" for="listingReasonInput">
                    <span>Reason / feedback</span>
                    <textarea id="listingReasonInput" class="users-filter-input listings-reason-input" rows="5" maxlength="2000" placeholder="Write a clear explanation for the property owner..."></textarea>
                </label>
                <div class="listings-reason-footer">
                    <span id="listingReasonCounter">0 / 2000</span>
                    <button type="button" class="btn btn-refresh" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="listings-submit-action" id="submitListingReason">
                        Confirm action <i class="bi bi-arrow-right"></i>
                    </button>
                </div>
                <p class="listings-reason-error d-none" id="listingReasonError" role="alert"></p>
            </div>
        </div>
    </div>
</div>
@endsection