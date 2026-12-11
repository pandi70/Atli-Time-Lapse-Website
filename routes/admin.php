<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CompanySettingController;
use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EmailSettingController;
use App\Http\Controllers\Admin\InboxReplyController;
use App\Http\Controllers\Admin\PartnerApplicationController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\QuoteRequestController;
use App\Http\Controllers\Admin\RegionController;
use App\Http\Controllers\Admin\ServiceRequestController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WarrantyRegistrationController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->name('login.store')->middleware('throttle:5,1');
    });

    Route::middleware('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::resource('categories', CategoryController::class)->except('show');
        Route::resource('products', ProductController::class)->except('show');
        Route::resource('regions', RegionController::class)->except('show');
        Route::resource('partner-applications', PartnerApplicationController::class)
            ->only(['index', 'show', 'destroy'])
            ->parameters(['partner-applications' => 'partnerApplication']);
        Route::put('partner-applications/{partnerApplication}/status', [PartnerApplicationController::class, 'updateStatus'])
            ->name('partner-applications.status');
        Route::resource('quote-requests', QuoteRequestController::class)
            ->only(['index', 'show', 'destroy'])
            ->parameters(['quote-requests' => 'quoteRequest']);
        Route::put('quote-requests/{quoteRequest}/status', [QuoteRequestController::class, 'updateStatus'])
            ->name('quote-requests.status');

        Route::resource('contact-messages', ContactMessageController::class)->only(['index', 'show', 'update', 'destroy']);
        Route::resource('service-requests', ServiceRequestController::class)->only(['index', 'show', 'update', 'destroy']);
        Route::resource('warranty-registrations', WarrantyRegistrationController::class)->only(['index', 'show', 'update', 'destroy']);

        Route::post('inbox/{source}/{id}/reply', [InboxReplyController::class, 'store'])->name('inbox.reply');

        Route::resource('users', UserController::class)->except('show');

        Route::post('notifications/clear', [NotificationController::class, 'clear'])->name('notifications.clear');
        Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

        Route::get('company-settings',[CompanySettingController::class, 'edit'])->name('company-settings.edit');
        Route::put('company-settings', [CompanySettingController::class, 'update'])->name('company-settings.update');

        Route::get('email-settings', [EmailSettingController::class, 'edit'])->name('email-settings.edit');
        Route::put('email-settings', [EmailSettingController::class, 'update'])->name('email-settings.update');
        Route::post('email-settings/test', [EmailSettingController::class, 'sendTest'])->name('email-settings.test');
    });
});
