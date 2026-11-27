<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TicketController;

Route::get('/', [TicketController::class, 'index'])->name('home');
Route::post('/ticket/register', [TicketController::class, 'store'])->name('ticket.store');
Route::get('/ticket/check', [TicketController::class, 'check'])->name('ticket.check');
Route::get('/ticket/{bookingCode}', [TicketController::class, 'show'])->name('ticket.show');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::put('dashboard/tickets/{ticket}', [DashboardController::class, 'update'])->name('dashboard.tickets.update');
    Route::delete('dashboard/tickets/{ticket}', [DashboardController::class, 'destroy'])->name('dashboard.tickets.destroy');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
