<?php
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\MyBookingsController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\HallController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::get('bookings', [BookingController::class, 'index']);
Route::post('bookings', [BookingController::class, 'store']);
Route::put('bookings/{id}', [BookingController::class, 'update']);
Route::delete('bookings/{id}', [BookingController::class, 'destroy']);
Route::get('calendar', [CalendarController::class, 'show']);
Route::post('halls', [HallController::class, 'save']);
Route::put('halls/{id}', [HallController::class, 'save']);
Route::get('halls/{id}/tariffs', [HallController::class, 'tariffs']);
Route::get('business', [\App\Http\Controllers\BusinessController::class, 'show']);
Route::put('business', [\App\Http\Controllers\BusinessController::class, 'update']);
Route::get('quote', [\App\Http\Controllers\QuoteController::class, 'admin']);
Route::get('public/{slug}/quote', [\App\Http\Controllers\QuoteController::class, 'public']);
Route::get('integrations/log', [WebhookController::class, 'log']);
Route::get('me', [AuthController::class, 'me']);
Route::get('public/{slug}', [PublicController::class, 'show']);
Route::get('public/{slug}/slots', [PublicController::class, 'slots']);
Route::post('public/{slug}/bookings', [PublicController::class, 'book']);
Route::get('my/bookings', [MyBookingsController::class, 'index']);
Route::delete('my/bookings/{id}', [MyBookingsController::class, 'destroy']);
Route::post('webhooks/{business}', [WebhookController::class, 'receive']);
Route::post('auth', [AuthController::class, 'admin'])->middleware('throttle:10,1');
Route::post('client/auth', [AuthController::class, 'client'])->middleware('throttle:10,1');

require __DIR__.'/mock.php';
