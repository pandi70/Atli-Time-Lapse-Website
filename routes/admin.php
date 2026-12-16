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
use App\Http\Controllers\Admin\Crm;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->name('login.store')->middleware('throttle:5,1');
        Route::get('two-factor-challenge', [AuthController::class, 'showChallenge'])->name('two-factor.challenge');
        Route::post('two-factor-challenge', [AuthController::class, 'challenge'])->name('two-factor.verify')->middleware('throttle:5,1');
    });

    Route::middleware(['auth', \App\Http\Middleware\EnforceSessionSecurity::class])->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
        Route::put('profile/email', [ProfileController::class, 'updateEmailIdentity'])->name('profile.email');
        Route::post('profile/two-factor', [ProfileController::class, 'enableTwoFactor'])->name('profile.two-factor.enable');
        Route::post('profile/two-factor/confirm', [ProfileController::class, 'confirmTwoFactor'])->name('profile.two-factor.confirm')->middleware('throttle:10,1');
        Route::post('profile/two-factor/recovery-codes', [ProfileController::class, 'regenerateRecoveryCodes'])->name('profile.two-factor.recovery');
        Route::delete('profile/two-factor', [ProfileController::class, 'disableTwoFactor'])->name('profile.two-factor.disable');

        // ---------------------------------------------------------------- CRM (SRS Phase 1)
        Route::prefix('crm')->name('crm.')->group(function () {
            Route::get('/', [Crm\CrmDashboardController::class, 'index'])->name('dashboard')->middleware('can:leads.view');

            Route::middleware('can:leads.view')->group(function () {
                Route::get('leads', [Crm\LeadController::class, 'index'])->name('leads.index');
                Route::get('leads/create', [Crm\LeadController::class, 'create'])->name('leads.create')->middleware('can:leads.create');
                Route::get('leads/customer-lookup', [Crm\LeadController::class, 'customerLookup'])->name('leads.customer-lookup')->middleware(['can:leads.create', 'throttle:120,1']);
                Route::post('leads', [Crm\LeadController::class, 'store'])->name('leads.store')->middleware('can:leads.create');
                Route::get('leads/{lead}', [Crm\LeadController::class, 'show'])->name('leads.show');
                Route::get('leads/{lead}/edit', [Crm\LeadController::class, 'edit'])->name('leads.edit')->middleware('can:leads.update');
                Route::put('leads/{lead}', [Crm\LeadController::class, 'update'])->name('leads.update')->middleware('can:leads.update');
                Route::post('leads/{lead}/stage', [Crm\LeadController::class, 'stage'])->name('leads.stage')->middleware('can:leads.update');
                Route::post('leads/{lead}/assign', [Crm\LeadController::class, 'assign'])->name('leads.assign')->middleware('can:leads.reassign');
                Route::post('leads/{lead}/follow-up', [Crm\LeadController::class, 'followUp'])->name('leads.follow-up')->middleware('can:leads.update');
                Route::post('leads/{lead}/read', [Crm\LeadController::class, 'markRead'])->name('leads.read')->middleware('can:leads.update');
                Route::post('leads/{lead}/dismiss-alert', [Crm\LeadController::class, 'dismissAlert'])->name('leads.dismiss-alert')->middleware('can:leads.update');
                Route::post('leads/{lead}/activities', [Crm\LeadController::class, 'logActivity'])->name('leads.activities.store')->middleware('can:leads.update');
                Route::post('leads/{lead}/emails', [Crm\LeadEmailController::class, 'store'])->name('leads.emails.store')->middleware('can:leads.update');
                Route::get('emails/{email}', [Crm\LeadEmailController::class, 'show'])->name('emails.show');
                Route::get('emails/{email}/attachments/{index}', [Crm\LeadEmailController::class, 'attachment'])->name('emails.attachment');

                // Quotes
                Route::post('leads/{lead}/quotes', [Crm\QuoteController::class, 'store'])->name('quotes.store')->middleware('can:quotes.edit');
                Route::get('quotes/{quote}', [Crm\QuoteController::class, 'show'])->name('quotes.show');
                Route::get('quotes/{quote}/edit', [Crm\QuoteController::class, 'edit'])->name('quotes.edit')->middleware('can:quotes.edit');
                Route::put('quotes/{quote}', [Crm\QuoteController::class, 'update'])->name('quotes.update')->middleware('can:quotes.edit');
                Route::get('quotes/{quote}/pdf', [Crm\QuoteController::class, 'pdf'])->name('quotes.pdf');
                Route::post('quotes/{quote}/attachments', [Crm\QuoteController::class, 'uploadAttachment'])->name('quotes.attachments.store')->middleware('can:quotes.edit');
                Route::delete('quotes/{quote}/attachments/{index}', [Crm\QuoteController::class, 'removeAttachment'])->name('quotes.attachments.destroy')->middleware('can:quotes.edit');
                Route::get('quotes/{quote}/send', [Crm\QuoteController::class, 'compose'])->name('quotes.compose')->middleware('can:quotes.send');
                Route::post('quotes/{quote}/send', [Crm\QuoteController::class, 'send'])->name('quotes.send')->middleware('can:quotes.send');
                Route::post('quotes/{quote}/revise', [Crm\QuoteController::class, 'revise'])->name('quotes.revise')->middleware('can:quotes.edit');
                Route::post('quotes/{quote}/submit-approval', [Crm\QuoteController::class, 'submitApproval'])->name('quotes.submit-approval')->middleware('can:quotes.edit');
                Route::post('quotes/{quote}/decide', [Crm\QuoteController::class, 'decide'])->name('quotes.decide')->middleware('can:quotes.approve');
                Route::delete('quotes/{quote}', [Crm\QuoteController::class, 'destroy'])->name('quotes.destroy')->middleware('can:quotes.edit');

                // Purchase orders
                Route::get('purchase-orders', [Crm\PurchaseOrderController::class, 'index'])->name('purchase-orders.index');
                Route::get('purchase-orders/new', [Crm\PurchaseOrderController::class, 'pick'])->name('purchase-orders.pick')->middleware('can:po.upload');
                Route::get('leads/{lead}/purchase-orders/create', [Crm\PurchaseOrderController::class, 'create'])->name('purchase-orders.create')->middleware('can:po.upload');
                Route::post('leads/{lead}/purchase-orders', [Crm\PurchaseOrderController::class, 'store'])->name('purchase-orders.store')->middleware('can:po.upload');
                Route::get('purchase-orders/{purchaseOrder}/file', [Crm\PurchaseOrderController::class, 'file'])->name('purchase-orders.file');
            });

            // Unmatched email queue (FR-7.3)
            Route::middleware('can:emails.unmatched')->group(function () {
                Route::get('unmatched-emails', [Crm\LeadEmailController::class, 'unmatched'])->name('emails.unmatched');
                Route::post('unmatched-emails/{email}/link', [Crm\LeadEmailController::class, 'link'])->name('emails.link');
                Route::post('unmatched-emails/{email}/new-lead', [Crm\LeadEmailController::class, 'spawnLead'])->name('emails.spawn');
                Route::post('unmatched-emails/{email}/dismiss', [Crm\LeadEmailController::class, 'dismiss'])->name('emails.dismiss');
            });

            // Customer master (FR-3)
            Route::middleware('can:customers.view')->group(function () {
                Route::get('accounts', [Crm\AccountController::class, 'index'])->name('accounts.index');
                Route::get('accounts/{account}', [Crm\AccountController::class, 'show'])->name('accounts.show');
            });
            Route::middleware('can:customers.manage')->group(function () {
                Route::get('accounts-new', [Crm\AccountController::class, 'create'])->name('accounts.create');
                Route::post('accounts', [Crm\AccountController::class, 'store'])->name('accounts.store');
                Route::get('accounts/{account}/edit', [Crm\AccountController::class, 'edit'])->name('accounts.edit');
                Route::put('accounts/{account}', [Crm\AccountController::class, 'update'])->name('accounts.update');
                Route::post('accounts/{account}/merge', [Crm\AccountController::class, 'merge'])->name('accounts.merge');
                Route::post('accounts/{account}/contacts', [Crm\AccountController::class, 'storeContact'])->name('accounts.contacts.store');
                Route::put('contacts/{contact}', [Crm\AccountController::class, 'updateContact'])->name('contacts.update');
            });

            // Configuration (Central Admin only)
            Route::middleware('can:crm.settings')->group(function () {
                Route::get('settings', [Crm\CrmSettingController::class, 'edit'])->name('settings.edit');
                Route::put('settings', [Crm\CrmSettingController::class, 'update'])->name('settings.update');
                Route::post('settings/holidays', [Crm\CrmSettingController::class, 'addHoliday'])->name('settings.holidays.store');
                Route::delete('settings/holidays/{holiday}', [Crm\CrmSettingController::class, 'removeHoliday'])->name('settings.holidays.destroy');
                Route::post('settings/brochures', [Crm\CrmSettingController::class, 'addBrochure'])->name('settings.brochures.store');
                Route::delete('settings/brochures/{index}', [Crm\CrmSettingController::class, 'removeBrochure'])->name('settings.brochures.destroy');
                Route::post('settings/pincodes', [Crm\CrmSettingController::class, 'importPincodes'])->name('settings.pincodes.import');
                Route::resource('distributors', Crm\DistributorController::class)->except('show');
            });
            Route::get('audit-log', [Crm\AuditLogController::class, 'index'])->name('audit.index')->middleware('can:audit.view');
        });

        Route::middleware('can:admin.site')->group(function () {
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
        Route::get('company-settings',[CompanySettingController::class, 'edit'])->name('company-settings.edit');
        Route::put('company-settings', [CompanySettingController::class, 'update'])->name('company-settings.update');

        Route::get('email-settings', [EmailSettingController::class, 'edit'])->name('email-settings.edit');
        Route::put('email-settings', [EmailSettingController::class, 'update'])->name('email-settings.update');
        Route::post('email-settings/test', [EmailSettingController::class, 'sendTest'])->name('email-settings.test');
        Route::put('email-settings/inbound', [EmailSettingController::class, 'updateInbound'])->name('email-settings.inbound');
        Route::post('email-settings/inbound/test', [EmailSettingController::class, 'testInbound'])->name('email-settings.inbound.test')->middleware('throttle:10,1');
        Route::post('email-settings/inbound/fetch', [EmailSettingController::class, 'fetchInbound'])->name('email-settings.inbound.fetch')->middleware('throttle:10,1');
        });
    });
});
