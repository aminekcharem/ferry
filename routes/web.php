<?php

use App\Http\Controllers\Admin\BackofficeSettingController;
use App\Http\Controllers\Admin\TombolaController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CtnReservationMessageController;
use App\Http\Controllers\VehicleSpecificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/reservation-ctn', function () {
    return view('reservation-ctn', ['locale' => 'en']);
})->name('reservation.ctn');
Route::post('/reservation-ctn', [CtnReservationMessageController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('reservation.ctn.store');
Route::get('/reservation-ctn/{locale}', function (string $locale) {
    return view('reservation-ctn', ['locale' => $locale]);
})->whereIn('locale', ['en', 'fr', 'de'])->name('reservation.ctn.localized');
Route::post('/reservation-ctn/{locale}', [CtnReservationMessageController::class, 'store'])
    ->whereIn('locale', ['en', 'fr', 'de'])
    ->middleware('throttle:10,1')
    ->name('reservation.ctn.store.localized');

Route::prefix('vehicle-specifications')->middleware('throttle:30,1')->group(function (): void {
    Route::get('/years', [VehicleSpecificationController::class, 'years'])->name('vehicle-specifications.years');
    Route::get('/dimensions', [VehicleSpecificationController::class, 'dimensions'])->name('vehicle-specifications.dimensions');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:3,1');
});

Route::middleware('auth')->group(function (): void {
    Route::middleware('admin')->prefix('/backoffice/tombola')->name('backoffice.tombola.')->group(function (): void {
        Route::get('/', [TombolaController::class, 'index'])->name('index');
        Route::patch('/', [TombolaController::class, 'update'])->name('update');
        Route::post('/reset', [TombolaController::class, 'reset'])->name('reset');
    });
    Route::view('/dashboard', 'dashboard')->name('dashboard');
    Route::get('/backoffice/reservations-ctn', [CtnReservationMessageController::class, 'index'])
        ->name('backoffice.ctn-reservations.index');
    Route::get('/backoffice/reservations-ctn/{ctnReservationMessage}/edit', [CtnReservationMessageController::class, 'edit'])
        ->name('backoffice.ctn-reservations.edit');
    Route::get('/backoffice/reservations-ctn/{ctnReservationMessage}', [CtnReservationMessageController::class, 'show'])
        ->name('backoffice.ctn-reservations.show');
    Route::patch('/backoffice/reservations-ctn/{ctnReservationMessage}', [CtnReservationMessageController::class, 'update'])
        ->name('backoffice.ctn-reservations.update');
    Route::patch('/backoffice/reservations-ctn/{ctnReservationMessage}/status', [CtnReservationMessageController::class, 'updateStatus'])
        ->name('backoffice.ctn-reservations.update-status');
    Route::middleware('admin')->prefix('/backoffice/settings')->name('backoffice.settings.')->group(function (): void {
        Route::get('/', [BackofficeSettingController::class, 'edit'])->name('edit');
        Route::patch('/', [BackofficeSettingController::class, 'update'])->name('update');
    });
    Route::middleware('admin')->prefix('/backoffice/users')->name('backoffice.users.')->group(function (): void {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('/create', [UserController::class, 'create'])->name('create');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
        Route::patch('/{user}', [UserController::class, 'update'])->name('update');
        Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
    });
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
