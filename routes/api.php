<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\SavingController;

Route::middleware('auth:sanctum')->group(function () {
    // Admin actions
    Route::post('savings/plans', [SavingController::class, 'createPlan'])->middleware('role:cooperative_admin');

    // Member actions
    Route::post('savings/{planId}/subscribe', [SavingController::class, 'subscribe'])->middleware('role:member|cooperative_admin');
    Route::post('savings/{savingId}/pause', [SavingController::class, 'pause'])->middleware('role:member|cooperative_admin');

    // View
    Route::get('savings', [SavingController::class, 'listSavings']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('members/invite', [MemberController::class, 'sendInvite'])->middleware('role:cooperative_admin');
    Route::get('members', [MemberController::class, 'listMembers'])->middleware('role:cooperative_admin');
});

Route::post('members/register', [MemberController::class, 'registerMember']);

Route::prefix('v1')->group(function () {
    Route::post('auth/register-cooperative', [AuthController::class, 'registerCooperative']);
    Route::post('auth/verify-otp', [AuthController::class, 'verifyOtp']);
    Route::post('auth/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);
    });
});
Route::middleware(['auth:sanctum', 'role:cooperative_admin'])->group(function () {
    Route::post('contributions', [ContributionController::class, 'setContribution']);
});
