# Rentsifer API Documentation

## 1. Overview
- Base URL: http://127.0.0.1:8000
- Framework: Laravel 13
- Database: MySQL
- Authentication: Laravel session-based authentication
- Content-Type: application/json
- Middleware: web

## 2. Authentication

Authentication uses Laravel's web guard and session cookies.
Obtain a CSRF token and retain the session cookies before sending state-changing requests.

| Method | Endpoint | Description |
|---|---|---|
| GET | /api/auth/csrf-token | Obtain CSRF token |
| POST | /api/auth/register | Register tenant |
| POST | /api/auth/login | Login |
| GET | /api/auth/me | Current authenticated user |
| POST | /api/auth/logout | Logout |

Registration fields:
- name: required, string, max 150
- email: required, valid email, unique, max 255
- phone: required, unique, valid phone, max 20
- password: required, minimum 8 characters
- password_confirmation: must match password
- role: prohibited; new accounts receive tenant role

Login fields: email and password.
Only active accounts can log in.
Login rate limit: 5 attempts per 60 seconds.
Registration rate limit: 5 per minute.

## 3. Public Property Search

| Method | Endpoint | Description |
|---|---|---|
| GET | /api/properties/search | Search publicly visible properties |

Supported query parameters:
- city_id, area_id, property_type_id
- min_rent, max_rent, currency, rent_period
- min_bedrooms, min_bathrooms
- min_size, max_size, size_unit
- is_furnished, amenities[]
- available_on, posted_within_days
- sort: newest, rent_asc, rent_desc
- page, per_page (maximum 50)

Default pagination: 15 records.
Search validation:
- max_rent must be greater than or equal to min_rent
- currency and rent_period are required when filtering or sorting by rent
- amenities: maximum 30 distinct valid IDs
- posted_within_days: 1 to 365
- per_page: 1 to 50
Only publicly visible properties with active property types are returned.
Private owner and agent details are excluded.

## 4. Properties

All endpoints below require authentication and authorization.

| Method | Endpoint | Description |
|---|---|---|
| GET | /api/properties | List accessible properties |
| POST | /api/properties | Create property |
| GET | /api/properties/{property} | View property |
| PUT/PATCH | /api/properties/{property} | Update property |
| DELETE | /api/properties/{property} | Archive property |
| PUT | /api/properties/{property}/agent | Assign agent |
| DELETE | /api/properties/{property}/agent | Unassign agent |

Property creation is restricted to authorized active landlords.
The owner is assigned server-side and new listings start with pending status.

Main fields:
title, description, rules, property_type_id, rent, deposit, currency,
rent_period, city_id, area_id, bedrooms, bathrooms, size, size_unit,
is_furnished, available_from, amenities.

Validation includes positive rent, valid location relationships,
active property type and valid amenity IDs.
Additional validation:
- description and rules: optional, maximum 10000 characters each
- deposit: optional, numeric and non-negative
- currency: 3 uppercase letters
- rent_period: daily, weekly or monthly
- area_id must belong to the selected city
- amenities: maximum 30 distinct valid amenity IDs

## 5. Property Images

| Method | Endpoint | Description |
|---|---|---|
| POST | /api/properties/{property}/images | Upload images |
| PATCH | /api/properties/{property}/images/reorder | Reorder images |
| PATCH | /api/properties/{property}/images/{image} | Update alt text |
| DELETE | /api/properties/{property}/images/{image} | Delete image |

Upload accepts JPG, JPEG, PNG and WEBP.
Maximum 10 images per request; maximum 2 MB per image.
Optional alt_texts can be supplied.
Reordering requires the exact set of image IDs belonging to the property.

## 6. Saved Properties

Tenant access only.

| Method | Endpoint | Description |
|---|---|---|
| GET | /api/saved-properties | List saved properties |
| POST | /api/saved-properties/{property} | Save property |
| DELETE | /api/saved-properties/{property} | Remove saved property |

Only publicly visible properties with active property types can be saved.

## 7. Enquiries

| Method | Endpoint | Description |
|---|---|---|
| POST | /api/properties/{property}/enquiries | Submit enquiry |
| GET | /api/enquiries | List accessible enquiries |
| GET | /api/enquiries/{enquiry} | View enquiry |
| PATCH | /api/enquiries/{enquiry}/close | Close enquiry |

Enquiry creation requires an active tenant.
The property must be publicly available.
Tenants cannot enquire about their own properties.
message is required, 10–5000 characters.
Creation rate limit: 10 per minute.

## 8. Enquiry Messages

| Method | Endpoint | Description |
|---|---|---|
| POST | /api/enquiries/{enquiry}/messages | Send message |
| GET | /api/enquiries/{enquiry}/messages | List messages |
| PATCH | /api/messages/{message}/read | Mark received message as read |

message_text is required, 1–5000 characters.
Closed enquiries cannot receive new messages.
Sending messages is limited to 10 per minute.

## 9. Viewing Requests

| Method | Endpoint | Description |
|---|---|---|
| POST | /api/properties/{property}/viewing-requests | Request viewing |
| GET | /api/viewing-requests | List accessible requests |
| GET | /api/viewing-requests/{viewingRequest} | View request |
| PATCH | /api/viewing-requests/{viewingRequest}/reschedule | Reschedule |
| PATCH | /api/viewing-requests/{viewingRequest}/status | Update status |
| PATCH | /api/viewing-requests/{viewingRequest}/cancel | Cancel |

Supported statuses:
- pending
- confirmed
- declined
- completed
- cancelled

Workflow:
- pending → confirmed or declined
- confirmed → completed
- Tenant may reschedule own pending/confirmed requests; rescheduling resets status to pending.
- Tenant may cancel own pending requests.
- Owner or assigned agent manages status.

requested_at must be in the future.
Creation rate limit: 5 per minute.

## 10. Property Moderation

| Method | Endpoint | Description |
|---|---|---|
| GET | /api/moderation/properties | List pending properties |
| POST | /api/moderation/properties/{property}/approve | Approve |
| POST | /api/moderation/properties/{property}/reject | Reject |
| POST | /api/moderation/properties/{property}/request-changes | Request changes |
| POST | /api/moderation/properties/{property}/unpublish | Unpublish |

Actions:
- Approve: active
- Reject: rejected
- Request changes: remains pending
- Unpublish: paused

Reason is required for rejection, change requests and unpublishing.
Actions create audit records and notify the property owner.

## 11. Reports

| Method | Endpoint | Description |
|---|---|---|
| POST | /api/reports | Submit report |
| GET | /api/reports | List own reports |
| GET | /api/moderation/reports | Moderation queue |
| PATCH | /api/moderation/reports/{report}/assign | Assign report |
| PATCH | /api/moderation/reports/{report}/status | Update status |

A report targets either a property or a user, not both.
- The target property or user must exist and be active.
- Users cannot report their own accounts.
reason: 10–255 characters.
category: fraud, scam, misleading_information, inappropriate_content,
harassment, duplicate_listing, suspicious_activity or other.

Statuses: pending, under_review, resolved, dismissed.
Final decisions require a resolution.
Only administrators can assign reports to other moderators.

## 12. Support Tickets

| Method | Endpoint | Description |
|---|---|---|
| POST | /api/support/tickets | Create ticket |
| GET | /api/support/tickets | List own tickets |
| GET | /api/support/tickets/{ticket} | View ticket |
| GET | /api/support/tickets/{ticket}/messages | List messages |
| POST | /api/support/tickets/{ticket}/messages | Send message |
| GET | /api/moderation/support-tickets | Staff queue |
| PATCH | /api/moderation/support-tickets/{ticket}/assign | Assign ticket |
| PATCH | /api/moderation/support-tickets/{ticket}/status | Update status |

Creation fields:
- subject: 3–200 characters
- category: required, max 100
- description: 10–10000 characters

Statuses: open, in_progress, resolved, closed.
Workflow: open → in_progress → resolved → closed.
Message field: message, 1–10000 characters.
Resolved and closed tickets cannot receive new messages.
Assignment validation:
- Assigned staff must be an active administrator or support moderator.
- Only administrators may assign tickets to another staff member.

## 13. Notifications

| Method | Endpoint | Description |
|---|---|---|
| GET | /api/notifications | List own notifications |
| GET | /api/notifications/unread-count | Get unread count |
| PATCH | /api/notifications/read-all | Mark all as read |
| PATCH | /api/notifications/{notification}/read | Mark one as read |

Notifications are private to their recipient.
Pagination defaults to 20 records.

## 14. Admin Dashboard

| Method | Endpoint | Description |
|---|---|---|
| GET | /api/admin/dashboard | Admin dashboard statistics and audit reporting |

Requires view-admin-reports permission.

Returns:
- Overview counts for users, properties, enquiries, reports and support tickets
- User counts by role and status
- Property, enquiry, report and support status statistics
- Search analytics for the last 30 days
- Top searched cities and property categories
- Average moderation duration
- Monthly users, properties and enquiries for 12 months
- 15 recent audit activities

## 15. Authorization Summary

- Tenant: own enquiries, viewing requests, saved properties, reports and support tickets.
- Landlord: own properties and related enquiries/viewings.
- Agent: assigned properties and related enquiries/viewings.
- Administrator: authorized administration, reporting and moderation.
- Support moderator: authorized moderation and support ticket management.

Server-side authorization and ownership checks apply.
Private enquiries, messages, viewing requests and support tickets must not be accessible to other tenants.

## 16. Common HTTP Status Codes

| Status | Meaning |
|---|---|
| 200 | Successful request |
| 201 | Resource created |
| 401 | Authentication required or invalid credentials |
| 403 | Permission denied |
| 404 | Resource not found or access hidden |
| 409 | Workflow conflict |
| 419 | CSRF/session token mismatch |
| 422 | Validation failure |
| 429 | Rate limit exceeded |
| 500 | Unexpected server error |

Validation errors use Laravel JSON validation responses when JSON is requested.
Individual endpoints may return message, data, pagination or metadata fields.

## 17. Rate Limits

| Operation | Limit |
|---|---|
| Registration | 5 per minute |
| Login | 5 attempts per 60 seconds |
| Enquiry creation | 10 per minute |
| Enquiry messages | 10 per minute |
| Viewing request creation | 5 per minute |
| Report submission | 5 per minute |
| Support ticket creation | 5 per minute |
| Support ticket messages | 10 per minute |
| Property image upload | 10 per minute |

## 18. Security Notes

- Keep session cookies and CSRF tokens private.
- Never expose passwords, session identifiers or private contact details.
- Use HTTPS in production.
- Set APP_DEBUG=false in production.
- Enable secure session cookies in production.
- Keep authorization and ownership checks server-side.
- Search analytics stores aggregate dimensions, not IP addresses or raw search queries.

---
Rentsifer API Documentation