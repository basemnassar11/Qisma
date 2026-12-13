<?php

use App\Http\Controllers\AcceptInvitationController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\BillReceiptController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MemberAdminController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettlementController;
use App\Http\Controllers\SplitRuleController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => to_route(auth()->check() ? 'dashboard' : 'login'))->name('home');

Route::patch('locale', LocaleController::class)->name('locale.update');

Route::middleware(['guest', 'signed'])->group(function () {
    Route::get('invitations/{token}', [AcceptInvitationController::class, 'show'])->name('invitations.show');
    Route::post('invitations/{token}', [AcceptInvitationController::class, 'store'])
        ->middleware('throttle:6,1')->name('invitations.accept');
});

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::get('members', [MemberController::class, 'index'])->name('members.index');
    Route::post('members', [MemberController::class, 'store'])->name('members.store');
    Route::delete('members/{member}', [MemberController::class, 'destroy'])->name('members.destroy');
    Route::post('members/{member}/invitation', [InvitationController::class, 'store'])->name('members.invitation.store');
    Route::delete('members/{member}/invitation', [InvitationController::class, 'destroy'])->name('members.invitation.destroy');
    Route::put('members/{member}/admin', [MemberAdminController::class, 'update'])->name('members.admin.update');
    Route::get('split-rules', [SplitRuleController::class, 'edit'])->name('split-rules.edit');
    Route::put('split-rules', [SplitRuleController::class, 'update'])->name('split-rules.update');
    Route::resource('settlements', SettlementController::class)->except(['show']);
    Route::get('bills/{bill}/receipt', BillReceiptController::class)->name('bills.receipt');
    Route::resource('bills', BillController::class);
    Route::get('reports', ReportController::class)->name('reports.show');
});

require __DIR__.'/settings.php';
