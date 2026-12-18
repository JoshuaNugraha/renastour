<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::domain((string) config('app.domain'))->group(function (): void {
    Route::get('/', function () {
        return view('welcome');
    });
});
