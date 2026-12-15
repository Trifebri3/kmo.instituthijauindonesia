<?php

use App\Http\Controllers\SuperAdmin\SuperAdminDashboardController;
use Illuminate\Support\Facades\Route;

// Isolated Routes for Role: Super Admin
Route::prefix('superadmin')->name('superadmin.')->middleware(['auth', 'role.superadmin'])->group(function () {
    Route::get('/', [SuperAdminDashboardController::class, 'index'])->name('dashboard');
    Route::post('/requests/{contentRequest}/approve', [SuperAdminDashboardController::class, 'approveAndDistribute'])->name('requests.approve');
    Route::post('/requests/{contentRequest}/revision', [SuperAdminDashboardController::class, 'requestRevision'])->name('requests.revision');
    Route::post('/requests/{contentRequest}/reject', [SuperAdminDashboardController::class, 'reject'])->name('requests.reject');
    Route::post('/organizations', [SuperAdminDashboardController::class, 'storeOrganization'])->name('organizations.store');
    Route::post('/invite-member', [SuperAdminDashboardController::class, 'inviteOrProvisionMember'])->name('members.invite');
    Route::post('/members/{member}/update', [SuperAdminDashboardController::class, 'updateMemberRoles'])->name('members.update');
    Route::delete('/members/{member}', [SuperAdminDashboardController::class, 'removeMember'])->name('members.remove');
    Route::delete('/invitations/{invitation}', [SuperAdminDashboardController::class, 'cancelInvitation'])->name('invitations.cancel');
});
