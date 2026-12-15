<?php

use App\Http\Controllers\Api\V1\InboundEmailController;
use App\Http\Controllers\Api\V1\LeadIngestController;
use App\Http\Controllers\Api\V1\ReferenceController;
use App\Http\Controllers\Api\V1\WhatsAppWebhookController;
use App\Http\Middleware\VerifyCrmSignature;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('leads/ingest', LeadIngestController::class)
        ->middleware([VerifyCrmSignature::class, 'throttle:crm-ingest'])
        ->name('leads.ingest');

    Route::post('inbound-email', InboundEmailController::class)
        ->middleware('throttle:120,1')
        ->name('inbound-email');

    // SRS §5.7 optional WhatsApp Business API (Meta Cloud API webhook)
    Route::get('whatsapp/webhook', [WhatsAppWebhookController::class, 'verify'])->middleware('throttle:30,1')->name('whatsapp.verify');
    Route::post('whatsapp/webhook', [WhatsAppWebhookController::class, 'receive'])->middleware('throttle:600,1')->name('whatsapp.webhook');

    Route::middleware('throttle:60,1')->group(function () {
        Route::get('reference/pincodes/{pincode}', [ReferenceController::class, 'pincode'])
            ->where('pincode', '[0-9]{6}')->name('reference.pincode');
        Route::get('products/active', [ReferenceController::class, 'products'])->name('products.active');
    });
});
