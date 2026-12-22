<?php

declare(strict_types=1);

use App\Http\Controllers\CompanyProfileController;
use App\Http\Controllers\CustomerEmailVerificationController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MakePaymentController;
use App\Http\Controllers\ParticipantInfoController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\TourController;
use App\Http\Controllers\TourDetailController;
use Illuminate\Support\Facades\Route;

Route::domain((string) config('app.domain'))->group(function (): void {
    Route::get('/', [HomeController::class, 'index'])->name('visitor.home');
    Route::get('/tours', [TourController::class, 'index'])->name('visitor.tours');
    Route::get('/tour-detail', [TourDetailController::class, 'index'])->name('visitor.tour-detail');
    Route::get('/tour-detail/{tourSlug}', [TourDetailController::class, 'show'])->name('visitor.tour-detail.show');
    Route::get('/participants', [ParticipantInfoController::class, 'index'])->name('visitor.participants');
    Route::get('/payment', [PaymentController::class, 'index'])->name('visitor.payment');
    Route::post('/payment', [PaymentController::class, 'store'])
        ->middleware('throttle:15,1')
        ->name('visitor.payment.store');
    Route::get('/make-payment/{noForm}', [MakePaymentController::class, 'show'])
        ->where('noForm', '[A-Za-z0-9\-]+')
        ->name('visitor.make-payment');
    Route::get('/payment/status/{id}', [PaymentController::class, 'show'])
        ->middleware('throttle:30,1')
        ->name('visitor.payment.show');
    Route::get('/gallery', [GalleryController::class, 'index'])->name('visitor.gallery');
    Route::get('/company-profile', [CompanyProfileController::class, 'index'])->name('visitor.company-profile');
});

Route::domain((string) config('app.portal_domain'))->group(function (): void {
    Route::get('/email/verify/{id}/{hash}', [CustomerEmailVerificationController::class, 'show'])
        ->middleware(['signed', 'throttle:6,1'])
        ->whereNumber('id')
        ->name('portal.verification.verify');
});
