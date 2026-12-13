<?php

use App\Http\Controllers\BillController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\SettlementController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => to_route(auth()->check() ? 'dashboard' : 'login'))->name('home');

Route::patch('locale', LocaleController::class)->name('locale.update');

Route::middleware(['auth'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    Route::get('members', [MemberController::class, 'index'])->name('members.index');
    Route::post('members', [MemberController::class, 'store'])->name('members.store');
    Route::resource('settlements', SettlementController::class)->except(['show']);
    Route::resource('bills', BillController::class)->only(['index', 'create', 'store', 'show']);
});

require __DIR__.'/settings.php';
