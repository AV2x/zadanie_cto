<?php
use App\Http\Controllers\MockCrmController;
use Illuminate\Support\Facades\Route;

// Имитация внешней системы, не для production.
if (!app()->isProduction()) {
    Route::post('mock-crm', [MockCrmController::class, 'receive']);
    Route::get('mock-crm/events', [MockCrmController::class, 'events']);
    Route::post('mock-crm/sign', [MockCrmController::class, 'sign']);
}
