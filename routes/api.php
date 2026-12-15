<?php

use App\Http\Controllers\Api\KetuaTim\KetuaTimApiController;
use App\Http\Controllers\Api\SuperAdmin\SuperAdminApiController;
use App\Http\Controllers\Api\User\UserApiController;
use Illuminate\Support\Facades\Route;

// Isolated API per Role: User, Ketua Tim, Super Admin
Route::middleware(['web', 'auth'])->group(function () {
    Route::prefix('user')->name('api.user.')->middleware('role.user')->group(function () {
        Route::get('/profile', [UserApiController::class, 'profile'])->name('profile');
        Route::get('/requests', [UserApiController::class, 'requests'])->name('requests');
        Route::get('/tasks', [UserApiController::class, 'tasks'])->name('tasks');
    });

    Route::prefix('ketua-tim')->name('api.ketua_tim.')->middleware('role.ketua_tim')->group(function () {
        Route::get('/teams', [KetuaTimApiController::class, 'teams'])->name('teams');
        Route::get('/contents', [KetuaTimApiController::class, 'contents'])->name('contents');
    });

    Route::prefix('superadmin')->name('api.superadmin.')->middleware('role.superadmin')->group(function () {
        Route::get('/overview', [SuperAdminApiController::class, 'overview'])->name('overview');
        Route::get('/requests', [SuperAdminApiController::class, 'requests'])->name('requests');
    });
});
