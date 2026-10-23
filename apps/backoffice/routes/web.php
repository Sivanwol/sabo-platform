<?php

use App\Http\Controllers\UserModerationEventExportController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::middleware(['web', 'auth'])
    ->get('admin/user-moderation-events/export', UserModerationEventExportController::class)
    ->name('admin.user-moderation-events.export');
