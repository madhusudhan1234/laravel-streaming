<?php

use App\Http\Controllers\Api\EpisodeUploadController;
use Illuminate\Support\Facades\Route;

// Automation API (tech-weekly-automation). Bearer token: WEEKLY_API_TOKEN.
Route::middleware(['weekly.token', 'throttle:10,1'])->group(function () {
    Route::post('/episodes/upload', [EpisodeUploadController::class, 'store'])->name('api.episodes.upload');
});
