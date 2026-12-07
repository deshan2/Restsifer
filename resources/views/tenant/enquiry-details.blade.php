@extends('tenant.layouts.app')

@section('content')
<div class="tenant-page tenant-enquiry-details" id="tenantEnquiryDetails" data-enquiry-id="{{ $enquiryId }}">
    <div class="tenant-page-header">
        <div>
            <a href="{{ route('tenant.enquiries') }}" class="tenant-back-link">
                <span aria-hidden="true">←</span> Back to My Enquiries
            </a>
            <h1>Enquiry Conversation</h1>
            <p>View your enquiry and communicate with the property team.</p>
        </div>

        <div class="tenant-enquiry-header-actions">
            <span id="enquiryStatus" class="tenant-status-badge">Loading...</span>
            <button type="button" id="reportEnquiryButton" class="tenant-button tenant-button-secondary" disabled>
                Report enquiry
            </button>
        </div>
    </div>

    <div id="enquiryPageLoading" class="tenant-state-card" role="status">
        <span class="tenant-loading-spinner" aria-hidden="true"></span>
        <p>Loading enquiry conversation...</p>
    </div>

    <div id="enquiryPageError" class="tenant-alert tenant-alert-error" role="alert" hidden></div>

    <div id="enquiryPageContent" hidden>
        <section class="tenant-enquiry-summary-card" aria-labelledby="enquiryPropertyTitle">
            <div class="tenant-enquiry-summary-main">
                <span class="tenant-section-eyebrow">PROPERTY ENQUIRY</span>
                <h2 id="enquiryPropertyTitle">Property</h2>
                <p id="enquiryReference">Enquiry reference</p>
            </div>

            <div class="tenant-enquiry-summary-meta">
                <div>
                    <span class="tenant-meta-label">Submitted</span>
                    <strong id="enquiryCreatedAt">—</strong>
                </div>
                <div>
                    <span class="tenant-meta-label">Last activity</span>
                    <strong id="enquiryLastActivity">—</strong>
                </div>
            </div>

            <a id="enquiryPropertyLink" href="#" class="tenant-button tenant-button-secondary" hidden>
                View property
            </a>
        </section>

        <section class="tenant-conversation-section" aria-labelledby="conversationHeading">
            <div class="tenant-section-heading">
                <div>
                    <h2 id="conversationHeading">Messages</h2>
                    <p>Your conversation with the property team.</p>
                </div>
                <span id="conversationMessageCount" class="tenant-count-label">0 messages</span>
            </div>

            <div id="conversationMessages" class="tenant-conversation-messages" aria-live="polite">
                <div class="tenant-state-card">
                    <p>Loading messages...</p>
                </div>
            </div>

            <div id="conversationPagination" class="tenant-pagination" hidden>
                <button type="button" id="loadOlderMessagesButton" class="tenant-button tenant-button-secondary">
                    Load older messages
                </button>
            </div>
        </section>

        <section id="replySection" class="tenant-reply-card" aria-labelledby="replyHeading">
            <div>
                <h2 id="replyHeading">Send a reply</h2>
                <p>Keep your communication related to this property enquiry.</p>
            </div>

            <form id="enquiryReplyForm">
                <label for="enquiryReplyMessage">Your message</label>
                <textarea
                    id="enquiryReplyMessage"
                    name="message_text"
                    rows="4"
                    minlength="1"
                    maxlength="5000"
                    placeholder="Write your message..."
                    required
                ></textarea>

                <div class="tenant-form-footer">
                    <span id="replyCharacterCount">0 / 5000</span>
                    <button type="submit" id="sendReplyButton" class="tenant-button tenant-button-primary">
                        Send message
                    </button>
                </div>
            </form>
        </section>

        <section id="closedEnquiryNotice" class="tenant-alert tenant-alert-info" hidden>
            This enquiry is closed. You can view the conversation, but cannot send new messages.
        </section>

        <div class="tenant-enquiry-footer-actions">
            <button type="button" id="closeEnquiryButton" class="tenant-button tenant-button-danger" hidden>
                Close enquiry
            </button>
        </div>
    </div>
</div>

<div id="enquiryReportDialog" class="tenant-dialog-backdrop" hidden>
    <section class="tenant-dialog" role="dialog" aria-modal="true" aria-labelledby="enquiryReportHeading">
        <div class="tenant-dialog-header">
            <h2 id="enquiryReportHeading">Report this conversation</h2>
            <button type="button" id="closeEnquiryReportDialog" class="tenant-dialog-close" aria-label="Close dialog">
                ×
            </button>
        </div>

        <p>Tell us why you are reporting this enquiry or message.</p>

        <form id="enquiryReportForm">
            <input type="hidden" id="reportTargetMessageId" name="message_id">

            <label for="enquiryReportCategory">Report category</label>
            <select id="enquiryReportCategory" name="category" required>
                <option value="">Select a category</option>
                <option value="fraud">Fraud</option>
                <option value="scam">Scam</option>
                <option value="misleading_information">Misleading information</option>
                <option value="inappropriate_content">Inappropriate content</option>
                <option value="harassment">Harassment</option>
                <option value="duplicate_listing">Duplicate listing</option>
                <option value="suspicious_activity">Suspicious activity</option>
                <option value="other">Other</option>
            </select>

            <label for="enquiryReportReason">Details</label>
            <textarea
                id="enquiryReportReason"
                name="reason"
                rows="4"
                minlength="10"
                maxlength="255"
                placeholder="Please explain the reason (10–255 characters)."
                required
            ></textarea>

            <div id="enquiryReportError" class="tenant-alert tenant-alert-error" role="alert" hidden></div>

            <div class="tenant-dialog-actions">
                <button type="button" id="cancelEnquiryReport" class="tenant-button tenant-button-secondary">
                    Cancel
                </button>
                <button type="submit" id="submitEnquiryReport" class="tenant-button tenant-button-danger">
                    Submit report
                </button>
            </div>
        </form>
    </section>
</div>

@vite('resources/js/tenant-enquiry-details.js')
@endsection