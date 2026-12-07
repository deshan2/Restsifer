@extends('admin.layouts.app')

@section('title', 'Reports & Moderation')
@section('breadcrumb', 'Reports')

@section('content')
<div class="admin-page listings-page reports-page" id="adminReportsPage">

    <div class="admin-page-intro">
        <div>
            <div class="admin-eyebrow">TRUST & SAFETY</div>
            <h1>Reports & Moderation</h1>
            <p>Review reported properties and accounts, manage investigations, and record moderation decisions.</p>
        </div>

        <div class="reports-intro-actions">
            <span class="reports-access-label">
                <i class="bi bi-shield-check"></i>
                Administrator workspace
            </span>
        </div>
    </div>

    <div class="reports-toolbar">
        <div class="reports-toolbar-copy">
            <span class="reports-toolbar-title">Report review queue</span>
            <span class="reports-toolbar-description">Review and manage submitted reports</span>
        </div>

        <button type="button" class="reports-refresh-button" id="reportsRefresh">
            <i class="bi bi-arrow-clockwise"></i>
            <span>Refresh</span>
        </button>
    </div>

    <div class="reports-alert" id="reportsError" role="alert" hidden>
        <i class="bi bi-exclamation-circle"></i>
        <span id="reportsErrorText"></span>
        <button type="button" id="reportsErrorClose" aria-label="Close">&times;</button>
    </div>

    <section class="reports-filter-panel">
        <div class="reports-filter-heading">
            <div>
                <h2>Filter reports</h2>
                <p>Choose a status or report category</p>
            </div>
            <button type="button" id="reportsResetFilters" class="reports-reset-button">
                Reset filters
            </button>
        </div>

        <div class="reports-filter-controls">
            <div class="reports-filter-field">
                <label for="reportsStatusFilter">Report status</label>
                <select id="reportsStatusFilter" class="form-select">
                    <option value="">All statuses</option>
                    <option value="pending">Pending</option>
                    <option value="under_review">Under review</option>
                    <option value="resolved">Resolved</option>
                    <option value="dismissed">Dismissed</option>
                </select>
            </div>

            <div class="reports-filter-field">
                <label for="reportsCategoryFilter">Report category</label>
                <select id="reportsCategoryFilter" class="form-select">
                    <option value="">All categories</option>
                    <option value="fraud">Fraud</option>
                    <option value="scam">Scam</option>
                    <option value="misleading_information">Misleading information</option>
                    <option value="inappropriate_content">Inappropriate content</option>
                    <option value="harassment">Harassment</option>
                    <option value="duplicate_listing">Duplicate listing</option>
                    <option value="suspicious_activity">Suspicious activity</option>
                    <option value="other">Other</option>
                </select>
            </div>
        </div>
    </section>

    <section class="reports-table-card">
        <div class="reports-table-header">
            <div>
                <h2>Submitted reports</h2>
                <p id="reportsResultSummary">Reports will appear here</p>
            </div>
            <span class="reports-live-indicator">
                <span></span>
                Live data
            </span>
        </div>

        <div class="reports-table-wrap">
            <table class="table reports-table">
                <thead>
                    <tr>
                        <th>REPORT</th>
                        <th>REPORTED ITEM</th>
                        <th>REPORTER</th>
                        <th>ASSIGNED MODERATOR</th>
                        <th>SUBMITTED</th>
                        <th>STATUS</th>
                        <th class="text-end">ACTION</th>
                    </tr>
                </thead>
                <tbody id="reportsTableBody">
                    <tr>
                        <td colspan="7" class="reports-table-message">
                            <span class="reports-loading-spinner"></span>
                            Loading reports...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="reports-pagination">
            <span id="reportsPaginationInfo">Waiting for reports...</span>
            <div id="reportsPaginationControls" class="reports-pagination-controls"></div>
        </div>
    </section>
</div>

{{-- Report details modal --}}
<div class="modal fade" id="reportDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content reports-modal-content">
            <div class="modal-header">
                <div>
                    <div class="reports-modal-eyebrow">REPORT DETAILS</div>
                    <h5 class="modal-title" id="reportDetailsTitle">Report details</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body" id="reportDetailsBody">
                <div class="reports-table-message">Select a report to view its details.</div>
            </div>

            <div class="modal-footer reports-modal-footer" id="reportDetailsFooter">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

{{-- Resolution modal --}}
<div class="modal fade" id="reportResolutionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content reports-modal-content">
            <div class="modal-header">
                <div>
                    <div class="reports-modal-eyebrow">MODERATION DECISION</div>
                    <h5 class="modal-title" id="reportResolutionTitle">Complete report review</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <p id="reportResolutionDescription" class="reports-resolution-description">
                    Provide a clear explanation for this moderation decision.
                </p>

                <label for="reportResolutionInput" class="form-label">Resolution notes</label>
                <textarea
                    id="reportResolutionInput"
                    class="form-control"
                    rows="5"
                    minlength="5"
                    maxlength="2000"
                    placeholder="Explain the decision and any relevant findings..."
                ></textarea>

                <div class="reports-resolution-meta">
                    <span>Minimum 5 characters</span>
                    <span id="reportResolutionCounter">0 / 2000</span>
                </div>

                <div id="reportResolutionError" class="reports-inline-error" hidden></div>
            </div>

            <div class="modal-footer reports-modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" id="reportResolutionSubmit" class="reports-primary-button">
                    Confirm decision
                </button>
            </div>
        </div>
    </div>
</div>
@endsection