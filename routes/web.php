<?php

use App\Http\Controllers\CentralApprovalController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PublicRequestController;
use App\Http\Controllers\SsoController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Middleware\EnsureSuperAdmin;
use Illuminate\Support\Facades\Route;

// Public Content Request & Ticket Tracking (Siapa pun boleh mengajukan)
Route::get('/request', [PublicRequestController::class, 'create'])->name('public.request.create');
Route::post('/request', [PublicRequestController::class, 'store'])->name('public.request.store');
Route::get('/track', [PublicRequestController::class, 'track'])->name('public.track');

// Google / Email Team Invitation (Internal & Eksternal)
Route::get('/invitations/{token}', [WorkspaceController::class, 'showInvitation'])->name('invitations.show');
Route::post('/invitations/{token}', [WorkspaceController::class, 'acceptInvitation'])->name('invitations.accept');

// SSO IN Portal & Local/External Login
Route::get('/login', [SsoController::class, 'showLogin'])->name('login');
Route::post('/login', [SsoController::class, 'processLocalLogin'])->name('login.local');
Route::get('/sso/in', [SsoController::class, 'redirectToInPortal'])->name('sso.in');
Route::get('/sso/callback', [SsoController::class, 'callback'])->name('sso.callback');
Route::post('/logout', [SsoController::class, 'logout'])->name('logout');

// Authenticated Role Entry & Legacy Redirects
Route::middleware('auth')->group(function () {
    Route::get('/api/notifications/unread', [NotificationController::class, 'unread'])->name('notifications.unread');
    Route::post('/api/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/api/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    Route::get('/', fn () => redirect()->route(auth()->user()->dashboardRoute()))->name('dashboard');
    Route::get('/teams/{organization}', fn (\App\Models\Organization $organization) => redirect()->route('ketua_tim.teams.show', $organization))->name('teams.show');
    Route::post('/teams/{organization}/invite', [WorkspaceController::class, 'inviteMember'])->name('teams.invite');

    Route::get('/contents/{content}', function (\App\Models\Content $content) {
        return auth()->user()->isUserRole()
            ? redirect()->route('user.contents.show', $content)
            : redirect()->route('ketua_tim.contents.show', $content);
    })->name('contents.show');
    Route::post('/contents/{content}/tasks', [WorkspaceController::class, 'delegateTask'])->name('contents.tasks.store');
    Route::post('/contents/{content}/production', [WorkspaceController::class, 'updateProduction'])->name('contents.production');
    Route::post('/contents/{content}/qc', [WorkspaceController::class, 'qcDecision'])->name('contents.qc');
    Route::post('/contents/{content}/evidence', [WorkspaceController::class, 'submitEvidenceAndComplete'])->name('contents.evidence');

    // Legacy /admin alias -> redirects to isolated /superadmin
    Route::middleware(EnsureSuperAdmin::class)->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', fn () => redirect()->route('superadmin.dashboard'))->name('index');
        Route::post('/requests/{contentRequest}/approve', [CentralApprovalController::class, 'approveAndDistribute'])->name('requests.approve');
        Route::post('/requests/{contentRequest}/revision', [CentralApprovalController::class, 'requestRevision'])->name('requests.revision');
        Route::post('/requests/{contentRequest}/reject', [CentralApprovalController::class, 'reject'])->name('requests.reject');
        Route::post('/organizations', [CentralApprovalController::class, 'storeOrganization'])->name('organizations.store');
        Route::post('/invite-member', [CentralApprovalController::class, 'inviteOrProvisionMember'])->name('members.invite');
        Route::post('/members/{member}/update', [CentralApprovalController::class, 'updateMemberRoles'])->name('members.update');
        Route::delete('/members/{member}', [CentralApprovalController::class, 'removeMember'])->name('members.remove');
        Route::delete('/invitations/{invitation}', [CentralApprovalController::class, 'cancelInvitation'])->name('invitations.cancel');
    });
});

// Isolated Role Route Modules (User, Ketua Tim, Super Admin)
require __DIR__ . '/user.php';
require __DIR__ . '/ketua_tim.php';
require __DIR__ . '/superadmin.php';
