<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FlightController as Flights;
use App\Http\Controllers\Admin\FlightController as AdminFlights;

Route::prefix('flights')->group(function () {
    Route::get('/meta', [Flights::class, 'meta']);
    Route::get('/search', [Flights::class, 'search'])->middleware('throttle:90,1');
    Route::post('/quote', [Flights::class, 'quote'])->middleware('throttle:60,1');
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/bookings', [Flights::class, 'mine']);
        Route::post('/bookings', [Flights::class, 'hold'])->middleware('throttle:15,1');
        Route::get('/bookings/{id}', [Flights::class, 'show'])->whereNumber('id');
        Route::post('/bookings/{id}/cancel', [Flights::class, 'cancel'])->whereNumber('id');
    });
});
Route::prefix('admin/flights')->middleware(['auth:admin', \App\Http\Middleware\AdminMiddleware::class])->group(function () {
    Route::get('/', [AdminFlights::class, 'index']);
    Route::get('/bookings', [AdminFlights::class, 'bookings']);
    Route::post('/bookings/{id}/confirm-payment', [AdminFlights::class, 'confirmPayment'])->whereNumber('id');
    Route::post('/bookings/{id}/cancel', [AdminFlights::class, 'cancelBooking'])->whereNumber('id');
    Route::post('/catalog/{kind}', [AdminFlights::class, 'catalog'])->where('kind', 'airlines|airports');
    Route::put('/catalog/{kind}/{id}', [AdminFlights::class, 'catalog'])->where('kind', 'airlines|airports')->whereNumber('id');
    Route::post('/segments', [AdminFlights::class, 'save']);
    Route::put('/segments/{id}', [AdminFlights::class, 'save'])->whereNumber('id');
    Route::get('/segments/{id}/affected', [AdminFlights::class, 'affected'])->whereNumber('id');
    Route::post('/checks', [AdminFlights::class, 'check']);
    Route::post('/import', [AdminFlights::class, 'import']);
    Route::post('/itineraries', [AdminFlights::class, 'itinerary']);
    Route::delete('/itineraries/{id}', [AdminFlights::class, 'deactivate'])->whereNumber('id');
});
