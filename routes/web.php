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
    Route::delete('rooms/{room:uuid}', [RoomController::class, 'destroy'])->name('rooms.destroy');
    Route::get('rooms/{room:uuid}', [RoomController::class, 'show'])->name('rooms.show');
    Route::post('rooms/{room:uuid}/start', [RoomController::class, 'start'])->name('rooms.start');
    Route::post('rooms/{room:uuid}/end', [RoomController::class, 'end'])->name('rooms.end');
});

Route::post('rooms/{room:uuid}/messages', [RoomController::class, 'messages'])->name('rooms.messages');

Route::prefix('join')->name('join.')->group(function () {
    Route::get('{room:uuid}', [JoinController::class, 'show'])->name('show');
    Route::post('{room:uuid}', [JoinController::class, 'store'])->name('store');
    Route::get('{room:uuid}/room', [JoinController::class, 'room'])->name('room');
});

Route::prefix('signal')->name('signal.')->group(function () {
    Route::post('{room:uuid}/offer', [SignalController::class, 'offer'])->name('offer');
    Route::post('{room:uuid}/answer', [SignalController::class, 'answer'])->name('answer');
    Route::post('{room:uuid}/ice', [SignalController::class, 'ice'])->name('ice');
    Route::post('{room:uuid}/ready', [SignalController::class, 'ready'])->name('ready');
});

require __DIR__.'/settings.php';
