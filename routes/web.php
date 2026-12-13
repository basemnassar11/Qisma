<?php

use App\Http\Controllers\BillController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\SettlementController;
use App\Http\Controllers\SplitRuleController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => to_route(auth()->check() ? 'dashboard' : 'login'))->name('home');

Route::patch('locale', LocaleController::class)->name('locale.update');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('members', [MemberController::class, 'index'])->name('members.index');
    Route::post('members', [MemberController::class, 'store'])->name('members.store');
    Route::delete('members/{member}', [MemberController::class, 'destroy'])->name('members.destroy');
    Route::get('split-rules', [SplitRuleController::class, 'edit'])->name('split-rules.edit');
    Route::put('split-rules', [SplitRuleController::class, 'update'])->name('split-rules.update');
    Route::resource('settlements', SettlementController::class)->except(['show']);
    Route::resource('bills', BillController::class);
});

require __DIR__.'/settings.php';
