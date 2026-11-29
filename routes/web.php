<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Client;
use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\Public;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

/*
 * Public website (client review document §4.1).
 */
Route::get('/', Public\HomeController::class)->name('home');
Route::get('/about', [Public\PageController::class, 'about'])->name('about');
Route::get('/services', [Public\ServiceController::class, 'index'])->name('services');
Route::get('/who-we-serve', [Public\PageController::class, 'whoWeServe'])->name('who-we-serve');
Route::get('/how-it-works', [Public\PageController::class, 'howItWorks'])->name('how-it-works');
Route::get('/gallery', [Public\GalleryController::class, 'index'])->name('gallery');
Route::get('/contact', [Public\ContactController::class, 'show'])->name('contact');
Route::post('/contact', [Public\ContactController::class, 'store'])->middleware('throttle:contact')->name('contact.store');
Route::get('/privacy-policy', [Public\PageController::class, 'privacy'])->name('privacy');
Route::get('/terms-of-use', [Public\PageController::class, 'terms'])->name('terms');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

/*
 * Booking requests and tracking (§4.2, §4.1). Open to guests and signed-in users.
 */
Route::get('/book', [Public\BookingRequestController::class, 'create'])->name('booking.create');
Route::post('/book', [Public\BookingRequestController::class, 'store'])->middleware('throttle:booking')->name('booking.store');
Route::get('/book/received', [Public\BookingRequestController::class, 'confirmation'])->name('booking.confirmation');
Route::get('/book/verify/{booking}/{token}', [Public\BookingRequestController::class, 'verify'])
    ->middleware('throttle:booking-verify')
    ->where('token', '[A-Za-z0-9]{48}')
    ->name('booking.verify');
Route::get('/track', [Public\TrackingController::class, 'show'])->name('tracking.show');
Route::post('/track', [Public\TrackingController::class, 'lookup'])->middleware('throttle:tracking')->name('tracking.lookup');
Route::post('/track/resend-confirmation', [Public\TrackingController::class, 'resendConfirmation'])
    ->middleware(['throttle:tracking', 'throttle:booking-resend'])
    ->name('tracking.resend');

/*
 * The requester's answer to a proposed alternative (§5). Signed, expiring links from their email.
 */
Route::middleware(['signed', 'throttle:booking-verify'])->prefix('/book/alternatives/{alternative}')->name('booking.alternative.')->group(function () {
    Route::get('/', [Public\AlternativeResponseController::class, 'show'])->name('show');
    Route::post('/accept', [Public\AlternativeResponseController::class, 'accept'])->name('accept');
    Route::post('/decline', [Public\AlternativeResponseController::class, 'decline'])->name('decline');
});

/*
 * Feedback after a completed activity, from the signed link in the thank-you email (Q-09).
 */
Route::middleware(['signed', 'throttle:booking-verify'])->prefix('/feedback/{booking}')->name('feedback.')->group(function () {
    Route::get('/', [Public\FeedbackController::class, 'show'])->name('show');
    Route::post('/', [Public\FeedbackController::class, 'store'])->name('store');
});

/*
 * Authentication routes (login, register, password reset, email verification, two-factor)
 * are registered by Laravel Fortify. Run `php artisan route:list` to see them.
 */

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardRedirectController::class)->name('dashboard');

    Route::prefix('account')->name('client.')->middleware('role:client')->group(function () {
        Route::get('/', Client\DashboardController::class)->name('dashboard');

        Route::get('/bookings', [Client\BookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/{booking}', [Client\BookingController::class, 'show'])->name('bookings.show');
        Route::post('/bookings/{booking}/accept', [Client\BookingController::class, 'accept'])->name('bookings.accept');
        Route::post('/bookings/{booking}/decline', [Client\BookingController::class, 'decline'])->name('bookings.decline');
        Route::post('/bookings/{booking}/cancel', [Client\BookingController::class, 'cancel'])->name('bookings.cancel');
        Route::post('/bookings/{booking}/feedback', [Client\BookingController::class, 'feedback'])->name('bookings.feedback');

        Route::get('/profile', [Client\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile/contact', [Client\ProfileController::class, 'updateContact'])->name('profile.contact');
        Route::post('/organisations', [Client\OrganisationController::class, 'store'])->name('organisations.store');
        Route::put('/organisations/{organisation}', [Client\OrganisationController::class, 'update'])->name('organisations.update');

        Route::get('/notifications', [Client\NotificationController::class, 'index'])->name('notifications.index');
    });

    Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
        Route::get('/security', [Admin\SecurityController::class, 'show'])
            ->middleware('password.confirm')
            ->name('security.show');

        Route::middleware('two-factor.enforced')->group(function () {
            Route::get('/', Admin\DashboardController::class)->name('dashboard');
            Route::get('/bookings', [Admin\BookingController::class, 'index'])->name('bookings.index');
            Route::get('/bookings/{booking}', [Admin\BookingController::class, 'show'])->name('bookings.show');

            Route::prefix('/bookings/{booking}')->name('bookings.')->controller(Admin\BookingActionController::class)->group(function () {
                Route::post('/confirm', 'confirm')->name('confirm');
                Route::post('/propose', 'propose')->name('propose');
                Route::post('/schedule', 'schedule')->name('schedule');
                Route::post('/complete', 'complete')->name('complete');
                Route::post('/outcome', [Admin\ScreeningOutcomeController::class, 'store'])->name('outcome');
                Route::post('/{action}', 'changeWithReason')
                    ->whereIn('action', ['decline', 'postpone', 'cancel', 'did-not-proceed'])
                    ->name('change');
            });

            Route::get('/calendar', Admin\CalendarController::class)->name('calendar');

            Route::resource('staff', Admin\StaffController::class)->except(['show', 'destroy'])->parameters(['staff' => 'staff']);
            Route::patch('/staff/{staff}/status', [Admin\StaffController::class, 'toggle'])->name('staff.toggle');

            Route::post('/bookings/{booking}/organisation', Admin\BookingOrganisationController::class)->name('bookings.organisation');
            Route::post('/bookings/{booking}/notes', Admin\BookingNotesController::class)->name('bookings.notes');

            Route::get('/clients', [Admin\ClientController::class, 'index'])->name('clients.index');
            Route::get('/clients/{client}', [Admin\ClientController::class, 'show'])->name('clients.show');
            Route::patch('/clients/{client}/status', [Admin\ClientController::class, 'toggle'])->name('clients.toggle');

            Route::resource('organisations', Admin\OrganisationController::class)->except(['destroy']);
            Route::post('/organisations/{organisation}/contacts', [Admin\OrganisationContactController::class, 'store'])->name('organisations.contacts.store');
            Route::put('/organisations/{organisation}/contacts/{contact}', [Admin\OrganisationContactController::class, 'update'])->scopeBindings()->name('organisations.contacts.update');
            Route::delete('/organisations/{organisation}/contacts/{contact}', [Admin\OrganisationContactController::class, 'destroy'])->scopeBindings()->name('organisations.contacts.destroy');

            Route::resource('services', Admin\ServiceController::class)->except(['show', 'destroy']);
            Route::patch('/services/{service}/status', [Admin\ServiceController::class, 'toggle'])->name('services.toggle');

            Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports.index');
            Route::get('/reports/export/{type}', [Admin\ReportController::class, 'export'])->whereIn('type', ['summary', 'bookings'])->name('reports.export');

            Route::get('/emails', [Admin\EmailTemplateController::class, 'index'])->name('email-templates.index');
            Route::get('/emails/log', [Admin\EmailLogController::class, 'index'])->name('email-log.index');
            Route::get('/emails/{key}', [Admin\EmailTemplateController::class, 'edit'])->where('key', '[a-z_.]+')->name('email-templates.edit');
            Route::put('/emails/{key}', [Admin\EmailTemplateController::class, 'update'])->where('key', '[a-z_.]+')->name('email-templates.update');
            Route::delete('/emails/{key}', [Admin\EmailTemplateController::class, 'destroy'])->where('key', '[a-z_.]+')->name('email-templates.destroy');

            Route::get('/settings', [Admin\SettingsController::class, 'edit'])->name('settings.edit');
            Route::put('/settings', [Admin\SettingsController::class, 'update'])->name('settings.update');

            Route::get('/audit-log', [Admin\AuditLogController::class, 'index'])->name('audit.index');

            Route::prefix('/gallery')->name('gallery.')->group(function () {
                Route::get('/', [Admin\GalleryController::class, 'index'])->name('index');
                Route::get('/upload', [Admin\GalleryUploadController::class, 'create'])->name('upload');
                Route::post('/upload', [Admin\GalleryUploadController::class, 'store'])->name('upload.store');
                Route::post('/bulk', [Admin\GalleryController::class, 'bulk'])->name('bulk');
                Route::get('/{entry}/edit', [Admin\GalleryController::class, 'edit'])->name('edit');
                Route::put('/{entry}', [Admin\GalleryController::class, 'update'])->name('update');
                Route::delete('/{entry}', [Admin\GalleryController::class, 'destroy'])->name('destroy');
                Route::post('/{entry}/publish', [Admin\GalleryController::class, 'publish'])->name('publish');
                Route::post('/{entry}/unpublish', [Admin\GalleryController::class, 'unpublish'])->name('unpublish');
                Route::post('/{entry}/retry', [Admin\GalleryController::class, 'retry'])->name('retry');
            });

            Route::prefix('/consent-records')->name('consent.')->controller(Admin\ConsentRecordController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/{consent}/edit', 'edit')->name('edit');
                Route::put('/{consent}', 'update')->name('update');
                Route::delete('/{consent}', 'destroy')->name('destroy');
                Route::get('/{consent}/form', 'download')->name('download');
            });
        });
    });
});
