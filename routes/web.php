<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PartnerController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\QuoteRequestController;
use App\Http\Controllers\SupportFormController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
Route::get('/about', [AboutController::class, 'index'])->name('about');
Route::get('/contact', [ContactController::class, 'index'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store')->middleware('throttle:10,1');
Route::get('/become-a-partner', [PartnerController::class, 'index'])->name('become-a-partner');
Route::post('/become-a-partner', [PartnerController::class, 'store'])->name('become-a-partner.store')->middleware('throttle:10,1');
Route::get('/request-quote', [QuoteRequestController::class, 'index'])->name('request-quote');
Route::post('/request-quote', [QuoteRequestController::class, 'store'])->name('request-quote.store')->middleware('throttle:10,1');

// Cameras & solutions
Route::view('/compare-cameras', 'pages.compare')->name('compare');
Route::view('/choose-your-camera', 'pages.choose-camera')->name('choose-camera');
Route::view('/solutions/construction-real-estate', 'pages.construction')->name('solutions.construction');
Route::view('/case-studies', 'pages.case-studies')->name('case-studies');
Route::view('/gallery', 'pages.gallery')->name('gallery');

// Support
Route::view('/setup', 'pages.setup')->name('setup');
Route::view('/app-download', 'pages.apps')->name('apps');
Route::view('/timelapse-calculator', 'pages.calculator')->name('calculator');
Route::view('/downloads', 'pages.downloads')->name('downloads');
Route::view('/help-center', 'pages.faq')->name('faq');
Route::get('/warranty-registration', [SupportFormController::class, 'warranty'])->name('warranty');
Route::post('/warranty-registration', [SupportFormController::class, 'storeWarranty'])->name('warranty.store')->middleware('throttle:10,1');
Route::get('/service', [SupportFormController::class, 'service'])->name('service');
Route::post('/service', [SupportFormController::class, 'storeService'])->name('service.store')->middleware('throttle:10,1');

// Content
Route::view('/blog', 'pages.blog')->name('blog');
Route::redirect('/partner-portal', '/become-a-partner')->name('partner-portal');

require __DIR__.'/admin.php';

// Signed, expiring pamphlet download links used in CRM emails (EC-06).
Route::get('crm/files', \App\Http\Controllers\CrmFileController::class)
    ->middleware(['signed', 'throttle:60,1'])
    ->name('crm.files.download');
