<?php

use App\Http\Controllers\Api\ApplicationScoreController;
use Illuminate\Support\Facades\Route;

Route::post('/applications/{application}/score', ApplicationScoreController::class)
    ->middleware(['auth', 'throttle:scoring'])
    ->name('api.applications.score');
