<?php

use App\Http\Controllers\User\UserDashboardController;
use Illuminate\Support\Facades\Route;

// Isolated Routes for Role: User
Route::prefix('user')->name('user.')->middleware(['auth', 'role.user'])->group(function () {
    Route::get('/', [UserDashboardController::class, 'index'])->name('dashboard');
    Route::get('/contents/{content}', [UserDashboardController::class, 'showContent'])->name('contents.show');
    Route::post('/contents/{content}/production', [UserDashboardController::class, 'updateProduction'])->name('contents.production');
    Route::post('/contents/{content}/evidence', [UserDashboardController::class, 'submitEvidenceAndComplete'])->name('contents.evidence');
    Route::post('/contents/{content}/tasks/{task}/complete', [UserDashboardController::class, 'completeTask'])->name('contents.tasks.complete');
});
