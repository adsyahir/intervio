<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\JoinController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\SignalController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'Welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('rooms', [RoomController::class, 'index'])->name('rooms.index');
    Route::get('rooms/create', [RoomController::class, 'create'])->name('rooms.create');
    Route::post('rooms', [RoomController::class, 'store'])->name('rooms.store');
    Route::get('rooms/{room:slug}', [RoomController::class, 'show'])->name('rooms.show');
    Route::post('rooms/{room:slug}/start', [RoomController::class, 'start'])->name('rooms.start');
    Route::post('rooms/{room:slug}/end', [RoomController::class, 'end'])->name('rooms.end');
});

Route::prefix('join')->name('join.')->group(function () {
    Route::get('{room:slug}', [JoinController::class, 'show'])->name('show');
    Route::post('{room:slug}', [JoinController::class, 'store'])->name('store');
    Route::get('{room:slug}/room', [JoinController::class, 'room'])->name('room');
});

Route::prefix('signal')->name('signal.')->group(function () {
    Route::post('{room:slug}/offer', [SignalController::class, 'offer'])->name('offer');
    Route::post('{room:slug}/answer', [SignalController::class, 'answer'])->name('answer');
    Route::post('{room:slug}/ice', [SignalController::class, 'ice'])->name('ice');
});

require __DIR__ . '/settings.php';
