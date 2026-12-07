<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminPanelAuthController;
use App\Http\Controllers\AdminReportManagementController;
use App\Http\Controllers\AdminSupportManagementController;
use App\Http\Controllers\AdminSettingsController;
use App\Http\Controllers\AdminPropertyCatalogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\TenantEnquiryDetailsPageController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PropertyImageController;
use App\Http\Controllers\PropertyModerationController;
use App\Http\Controllers\PropertyCatalogApiController;
use App\Http\Controllers\PublicPropertySearchController;
use App\Http\Controllers\PublicPropertyDetailsController;
use App\Http\Controllers\PublicHomeController;
use App\Http\Controllers\PublicFaqController;
use App\Http\Controllers\SavedPropertyController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\ViewingRequestController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\ListingManagementController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicHomeController::class, 'index'])->name('home');
Route::view('/login', 'public.login')->name('login');
Route::view('/verify-email', 'public.verify-email')->name('verification.notice');
Route::view('/email-verified', 'public.email-verified')->name('email.verified');

Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware('throttle:6,1')
    ->name('verification.verify');

Route::view('/forgot-password', 'public.forgot-password')->name('password.request');
Route::get('/reset-password/{token}', function (string $token) {
    return view('public.reset-password', [
        'token' => $token,
        'email' => request()->query('email', ''),
    ]);
})->name('password.reset');
Route::view('/about', 'public.about')->name('about');
Route::get('/legal/{slug}', [\App\Http\Controllers\PublicLegalPageController::class, 'show'])
    ->where('slug', 'terms|privacy|cookies|listing-rules|prohibited-content|disclaimer')
    ->name('legal.show');
Route::get('/faq', [PublicFaqController::class, 'index'])->name('faq');
Route::view('/contact', 'public.contact')->name('contact');
Route::post('/contact', [SupportTicketController::class, 'storeContact'])
    ->middleware('throttle:5,1')
    ->name('contact.submit');
Route::post('/contact', [SupportTicketController::class, 'storeContact'])
    ->middleware('throttle:5,1')
    ->name('contact.submit');
Route::get('/properties', [\App\Http\Controllers\PublicPropertyListingController::class, 'index'])
    ->name('properties.index');
Route::get('/properties/{property}', [PublicPropertyDetailsController::class, 'show'])->whereNumber('property')->name('properties.show');
Route::get('/admin/login', [AdminPanelAuthController::class, 'showLogin'])
    ->name('admin.login');

Route::post('/admin/login', [AdminPanelAuthController::class, 'login'])
    
    ->name('admin.login.submit');

Route::middleware(['auth:admin', 'active.account'])->prefix('admin')->group(function () {
    Route::get('/users', [UserManagementController::class, 'page'])->name('admin.users.index');
    Route::get('/listings', [ListingManagementController::class, 'index'])->name('admin.listings.index');
    Route::get('/reports', [AdminReportManagementController::class, 'index'])->name('admin.reports.index');
    Route::get('/catalog', [AdminPropertyCatalogController::class, 'index'])->name('admin.catalog.index');
    Route::get('/support', [AdminSupportManagementController::class, 'index'])->name('admin.support.index');
    Route::get('/settings', [AdminSettingsController::class, 'index'])->name('admin.settings.index');
    Route::post('/settings/faqs', [AdminSettingsController::class, 'storeFaq'])->name('admin.settings.faqs.store');
    Route::put('/settings/faqs/{faq}', [AdminSettingsController::class, 'updateFaq'])->name('admin.settings.faqs.update');
    Route::delete('/settings/faqs/{faq}', [AdminSettingsController::class, 'deleteFaq'])->name('admin.settings.faqs.delete');
    Route::post('/settings/banners', [AdminSettingsController::class, 'storeBanner'])->name('admin.settings.banners.store');
    Route::put('/settings/banners/{banner}', [AdminSettingsController::class, 'updateBanner'])->name('admin.settings.banners.update');
    Route::delete('/settings/banners/{banner}', [AdminSettingsController::class, 'deleteBanner'])->name('admin.settings.banners.delete');
    Route::post('/settings/legal-pages', [AdminSettingsController::class, 'storeLegalPage'])->name('admin.settings.legal.store');
    Route::put('/settings/legal-pages/{legalPage}', [AdminSettingsController::class, 'updateLegalPage'])->name('admin.settings.legal.update');
    Route::delete('/settings/legal-pages/{legalPage}', [AdminSettingsController::class, 'deleteLegalPage'])->name('admin.settings.legal.delete');
    Route::put('/settings/platform', [AdminSettingsController::class, 'saveSettings'])->name('admin.settings.platform.update');
    Route::get('/', [AdminPanelAuthController::class, 'dashboard'])
        ->name('admin.dashboard');

    Route::post('/logout', [AdminPanelAuthController::class, 'logout'])
        ->name('admin.logout');
});

Route::post('/api/auth/verification/resend', [EmailVerificationController::class, 'resend'])
    ->middleware('throttle:5,1');
Route::prefix('api/auth')->controller(AuthController::class)->group(function () {
    Route::get('/csrf-token', 'csrfToken');
    Route::post('/register', 'register')->middleware('throttle:register');
    Route::post('/login', 'login');
    Route::post('/forgot-password', 'sendResetLink')->middleware('throttle:5,1');
    Route::post('/reset-password', 'resetPassword')->middleware('throttle:10,1');

    Route::middleware(['auth:web', 'active.account'])->group(function () {
        Route::get('/me', 'me');
        Route::post('/logout', 'logout');
    });
});

Route::get(
    'api/properties/search',
    [PublicPropertySearchController::class, 'index']
);

Route::middleware(['auth:admin', 'active.account'])->prefix('api')->group(function () {
    Route::get('admin/dashboard', [AdminDashboardController::class, 'index']);
    Route::get('admin/users', [UserManagementController::class, 'index']);
    Route::get('admin/users/{user}', [UserManagementController::class, 'show']);
    Route::patch('admin/users/{user}/status', [UserManagementController::class, 'updateStatus']);
    Route::patch('admin/users/{user}/role', [UserManagementController::class, 'updateRole']);

    Route::get('admin/catalog', [PropertyCatalogApiController::class, 'index']);

    Route::post('admin/catalog/property-types', [PropertyCatalogApiController::class, 'storePropertyType']);
    Route::patch('admin/catalog/property-types/{id}', [PropertyCatalogApiController::class, 'updatePropertyType']);
    Route::delete('admin/catalog/property-types/{id}', [PropertyCatalogApiController::class, 'deletePropertyType']);

    Route::post('admin/catalog/cities', [PropertyCatalogApiController::class, 'storeCity']);
    Route::patch('admin/catalog/cities/{id}', [PropertyCatalogApiController::class, 'updateCity']);
    Route::delete('admin/catalog/cities/{id}', [PropertyCatalogApiController::class, 'deleteCity']);

    Route::post('admin/catalog/areas', [PropertyCatalogApiController::class, 'storeArea']);
    Route::patch('admin/catalog/areas/{id}', [PropertyCatalogApiController::class, 'updateArea']);
    Route::delete('admin/catalog/areas/{id}', [PropertyCatalogApiController::class, 'deleteArea']);

    Route::post('admin/catalog/amenities', [PropertyCatalogApiController::class, 'storeAmenity']);
    Route::patch('admin/catalog/amenities/{id}', [PropertyCatalogApiController::class, 'updateAmenity']);
    Route::delete('admin/catalog/amenities/{id}', [PropertyCatalogApiController::class, 'deleteAmenity']);
});
Route::middleware(['auth:web', 'active.account'])->prefix('api')->group(function () {

    // Tenant profile
    Route::get('tenant/profile', [\App\Http\Controllers\TenantProfileController::class, 'show']);
    Route::put('tenant/profile', [\App\Http\Controllers\TenantProfileController::class, 'update'])
        ->middleware('throttle:10,1');
    Route::get('saved-properties', [SavedPropertyController::class, 'index']);
    Route::post('saved-properties/{property}', [SavedPropertyController::class, 'store']);
    Route::delete('saved-properties/{property}', [SavedPropertyController::class, 'destroy']);

    Route::post('properties/{property}/enquiries', [EnquiryController::class, 'store'])
        ->middleware('throttle:10,1');
    Route::get('enquiries', [EnquiryController::class, 'index']);
    Route::get('enquiries/{enquiry}', [EnquiryController::class, 'show']);
    Route::patch('enquiries/{enquiry}/close', [EnquiryController::class, 'close']);

    Route::post('enquiries/{enquiry}/messages', [MessageController::class, 'store'])
        ->middleware('throttle:10,1');
    Route::get('enquiries/{enquiry}/messages', [MessageController::class, 'index']);
    Route::patch('messages/{message}/read', [MessageController::class, 'markRead']);

    Route::post('properties/{property}/viewing-requests', [ViewingRequestController::class, 'store'])
        ->middleware('throttle:5,1');
    Route::get('viewing-requests', [ViewingRequestController::class, 'index']);
    Route::get('viewing-requests/{viewingRequest}', [ViewingRequestController::class, 'show']);
    Route::patch('viewing-requests/{viewingRequest}/reschedule', [ViewingRequestController::class, 'reschedule']);
    Route::patch('viewing-requests/{viewingRequest}/status', [ViewingRequestController::class, 'updateStatus']);
    Route::patch('viewing-requests/{viewingRequest}/cancel', [ViewingRequestController::class, 'cancel']);

    Route::post('properties/{property}/images', [PropertyImageController::class, 'store'])
        ->middleware('throttle:10,1');
    Route::patch('properties/{property}/images/reorder', [PropertyImageController::class, 'reorder']);
    Route::patch('properties/{property}/images/{image}', [PropertyImageController::class, 'update']);
    Route::delete('properties/{property}/images/{image}', [PropertyImageController::class, 'destroy']);

    Route::put('properties/{property}/agent', [PropertyController::class, 'assignAgent']);
    Route::delete('properties/{property}/agent', [PropertyController::class, 'unassignAgent']);

    Route::get('moderation/properties', [PropertyModerationController::class, 'index']);
    Route::post('moderation/properties/{property}/approve', [PropertyModerationController::class, 'approve']);
    Route::post('moderation/properties/{property}/reject', [PropertyModerationController::class, 'reject']);
    Route::post('moderation/properties/{property}/request-changes', [PropertyModerationController::class, 'requestChanges']);
    Route::post('moderation/properties/{property}/unpublish', [PropertyModerationController::class, 'unpublish']);

    Route::post('reports', [ReportController::class, 'store'])->middleware('throttle:5,1');
    Route::get('reports', [ReportController::class, 'index']);

    Route::get('moderation/reports', [ReportController::class, 'moderationIndex']);
    Route::patch('moderation/reports/{report}/assign', [ReportController::class, 'assign']);
    Route::patch('moderation/reports/{report}/status', [ReportController::class, 'updateStatus']);

    Route::post('support/tickets', [SupportTicketController::class, 'store'])
        ->middleware('throttle:5,1');
    Route::get('support/tickets', [SupportTicketController::class, 'index']);
    Route::get('support/tickets/{ticket}', [SupportTicketController::class, 'show']);
    Route::get('support/tickets/{ticket}/messages', [SupportTicketController::class, 'messages']);
    Route::post('support/tickets/{ticket}/messages', [SupportTicketController::class, 'storeMessage'])
        ->middleware('throttle:10,1');

    Route::get('moderation/support-tickets', [SupportTicketController::class, 'moderationIndex']);
    Route::patch('moderation/support-tickets/{ticket}/assign', [SupportTicketController::class, 'assign']);
    Route::patch('moderation/support-tickets/{ticket}/status', [SupportTicketController::class, 'updateStatus']);

    Route::get('notifications', [NotificationController::class, 'index']);
    Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::patch('notifications/read-all', [NotificationController::class, 'markAllRead']);
    Route::patch('notifications/{notification}/read', [NotificationController::class, 'markRead']);
    Route::patch('notifications/{notification}/unread', [NotificationController::class, 'markUnread']);

    Route::apiResource('properties', PropertyController::class);
});
Route::view('/register', 'public.register')->name('register');

// RENTSIFER TENANT DASHBOARD ROUTE
Route::get('/tenant/dashboard', [\App\Http\Controllers\TenantDashboardController::class, 'index'])
    ->name('tenant.dashboard');
Route::get('/tenant/profile', [\App\Http\Controllers\TenantProfilePageController::class, 'index'])
    ->name('tenant.profile');
Route::get('/tenant/saved-properties', [\App\Http\Controllers\TenantSavedPropertiesPageController::class, 'index'])
    ->name('tenant.saved-properties');
Route::get('/tenant/enquiries', [\App\Http\Controllers\TenantEnquiriesPageController::class, 'index'])
    ->name('tenant.enquiries');
Route::get('/tenant/enquiries/{enquiry}', [TenantEnquiryDetailsPageController::class, 'show'])
    ->whereNumber('enquiry')
    ->name('tenant.enquiries.show');
Route::get('/tenant/viewing-requests', [\App\Http\Controllers\TenantViewingRequestsPageController::class, 'index'])
    ->name('tenant.viewing-requests');
Route::get('/tenant/notifications', [\App\Http\Controllers\TenantNotificationsPageController::class, 'index'])
    ->name('tenant.notifications');

// LANDLORD AUTHENTICATION
Route::prefix('landlord')->controller(\App\Http\Controllers\LandlordAuthController::class)->group(function () {
    Route::get('/login', 'showLogin')->name('landlord.login');
    Route::post('/login', 'login')->middleware('throttle:5,1')->name('landlord.login.submit');

    Route::get('/register', 'showRegister')->name('landlord.register');
    Route::post('/register', 'register')->middleware('throttle:register')->name('landlord.register.submit');
});
// LANDLORD PORTAL
Route::middleware(['auth:landlord', 'active.account', 'can:access-landlord-portal'])
    ->prefix('landlord')
    ->group(function () {
        Route::post('/logout', [\App\Http\Controllers\LandlordAuthController::class, 'logout'])
            ->name('landlord.logout');

        // LANDLORD PROFILE
        Route::get('/profile',
            [\App\Http\Controllers\LandlordProfileController::class, 'show'])
            ->name('landlord.profile.show');

        Route::patch('/profile',
            [\App\Http\Controllers\LandlordProfileController::class, 'update'])
            ->name('landlord.profile.update');

        Route::patch('/profile/password',
            [\App\Http\Controllers\LandlordProfileController::class, 'updatePassword'])
            ->middleware('throttle:5,1')
            ->name('landlord.profile.password');

        Route::post('/profile/documents',
            [\App\Http\Controllers\LandlordProfileController::class, 'uploadDocument'])
            ->middleware('throttle:10,1')
            ->name('landlord.profile.documents.upload');

        Route::get('/profile/documents/{document}',
            [\App\Http\Controllers\LandlordProfileController::class, 'downloadDocument'])
            ->whereNumber('document')
            ->name('landlord.profile.documents.download');

        Route::delete('/profile/documents/{document}',
            [\App\Http\Controllers\LandlordProfileController::class, 'deleteDocument'])
            ->whereNumber('document')
            ->name('landlord.profile.documents.delete');

        Route::get('/dashboard', [\App\Http\Controllers\LandlordDashboardController::class, 'index'])
            ->name('landlord.dashboard');

        Route::get('/enquiries', [\App\Http\Controllers\LandlordEnquiriesController::class, 'index'])
            ->name('landlord.enquiries.index');

        Route::get('/enquiries/{enquiry}', [\App\Http\Controllers\LandlordEnquiryDetailsController::class, 'show'])
            ->name('landlord.enquiries.show');

        Route::post('/enquiries/{enquiry}/block', [\App\Http\Controllers\LandlordEnquiryDetailsController::class, 'block'])
            ->name('landlord.enquiries.block');

        Route::delete('/enquiries/{enquiry}/block', [\App\Http\Controllers\LandlordEnquiryDetailsController::class, 'unblock'])
            ->name('landlord.enquiries.unblock');

        Route::post('/enquiries/{enquiry}/viewing-invitation', [\App\Http\Controllers\LandlordEnquiryDetailsController::class, 'inviteViewing'])
            ->name('landlord.enquiries.viewing-invitation');
        Route::get('/properties/create', [\App\Http\Controllers\LandlordPropertiesController::class, 'create'])
            ->name('landlord.properties.create');
        Route::get('/properties/{property}/edit', [\App\Http\Controllers\LandlordPropertiesController::class, 'edit'])
            ->name('landlord.properties.edit');
        Route::get('/properties', [\App\Http\Controllers\LandlordPropertiesController::class, 'index'])
            ->name('landlord.properties.index');

        Route::patch('/properties/{property}/pause', [\App\Http\Controllers\LandlordPropertiesController::class, 'pause'])
            ->name('landlord.properties.pause');
    });
