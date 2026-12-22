<?php

declare(strict_types=1);

use App\Http\Controllers\MidtransNotificationController;
use Illuminate\Support\Facades\Route;

Route::post('/midtrans/notification', [MidtransNotificationController::class, 'store'])
    ->middleware('throttle:60,1')
    ->name('midtrans.notification');
