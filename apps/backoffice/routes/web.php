<?php

use App\Http\Controllers\StaffPasswordController;
use App\Http\Controllers\UserModerationEventExportController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::middleware('web')->group(function (): void {
    Route::get('forgot-password', [StaffPasswordController::class, 'showForgot']);
    Route::post('forgot-password', [StaffPasswordController::class, 'sendForgot']);
    Route::get('reset-password/{token}', [StaffPasswordController::class, 'showReset']);
    Route::post('reset-password', [StaffPasswordController::class, 'reset']);
});

Route::middleware(['web', 'auth'])
    ->get('admin/user-moderation-events/export', UserModerationEventExportController::class)
    ->name('admin.user-moderation-events.export');
