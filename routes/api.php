<?php

use App\Http\Controllers\Api\ApplicationScoreController;
use Illuminate\Support\Facades\Route;

Route::post('/applications/{application}/score', ApplicationScoreController::class)->name('api.applications.score');
