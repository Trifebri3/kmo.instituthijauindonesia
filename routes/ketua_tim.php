<?php

use App\Http\Controllers\KetuaTim\KetuaTimDashboardController;
use Illuminate\Support\Facades\Route;

// Isolated Routes for Role: Ketua Tim (Admin Tim & Super Admin juga dapat membuka detail tim/konten bila diperlukan)
Route::prefix('ketua-tim')->name('ketua_tim.')->middleware(['auth'])->group(function () {
    Route::middleware('role.ketua_tim')->get('/', [KetuaTimDashboardController::class, 'index'])->name('dashboard');
    Route::get('/teams/{organization}', [KetuaTimDashboardController::class, 'showTeam'])->name('teams.show');
    Route::post('/teams/{organization}/invite', [KetuaTimDashboardController::class, 'inviteMember'])->name('teams.invite');
    Route::post('/teams/{organization}/members/{member}/update', [KetuaTimDashboardController::class, 'updateMember'])->name('teams.members.update');
    Route::delete('/teams/{organization}/members/{member}', [KetuaTimDashboardController::class, 'removeMember'])->name('teams.members.remove');
    Route::get('/contents/{content}', [KetuaTimDashboardController::class, 'showContent'])->name('contents.show');
    Route::post('/contents/{content}/tasks', [KetuaTimDashboardController::class, 'delegateTask'])->name('contents.tasks.store');
    Route::post('/contents/{content}/tasks/{task}/complete', [KetuaTimDashboardController::class, 'completeTask'])->name('contents.tasks.complete');
    Route::post('/contents/{content}/tasks/{task}/review', [KetuaTimDashboardController::class, 'reviewTask'])->name('contents.tasks.review');
    Route::post('/contents/{content}/production', [KetuaTimDashboardController::class, 'updateProduction'])->name('contents.production');
    Route::post('/contents/{content}/qc', [KetuaTimDashboardController::class, 'qcDecision'])->name('contents.qc');
    Route::post('/contents/{content}/evidence', [KetuaTimDashboardController::class, 'submitEvidenceAndComplete'])->name('contents.evidence');
});
