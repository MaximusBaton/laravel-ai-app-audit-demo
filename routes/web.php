<?php

use App\Http\Controllers\Dashboard\ApplicationController;
use App\Http\Controllers\Dashboard\BillingController;
use App\Http\Controllers\Dashboard\CompanySettingsController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\JobPostingController;
use App\Http\Controllers\Dashboard\ResumeController;
use App\Http\Controllers\Dashboard\ScoringController;
use App\Http\Controllers\FakeCheckoutController;
use App\Http\Controllers\JobApplicationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicJobController;
use App\Http\Controllers\StripeWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicJobController::class, 'index'])->name('jobs.index');
Route::get('/jobs/{job}', [PublicJobController::class, 'show'])->name('jobs.show');
Route::post('/jobs/{job}/apply', [JobApplicationController::class, 'store'])->middleware('throttle:applications')->name('jobs.apply');
Route::get('/jobs/{job}/applied', [JobApplicationController::class, 'applied'])->name('jobs.applied');

Route::post('/stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');

if (config('payments.driver') === 'fake') {
    Route::get('/fake-checkout/{session}', [FakeCheckoutController::class, 'show'])->name('fake-checkout.show');
    Route::post('/fake-checkout/{session}/pay', [FakeCheckoutController::class, 'pay'])->name('fake-checkout.pay');
    Route::post('/fake-checkout/{session}/cancel', [FakeCheckoutController::class, 'cancel'])->name('fake-checkout.cancel');
}

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::prefix('dashboard')->name('dashboard.')->group(function () {
        Route::get('/jobs/create', [JobPostingController::class, 'create'])->name('jobs.create');
        Route::post('/jobs', [JobPostingController::class, 'store'])->name('jobs.store');
        Route::get('/jobs/{job}', [JobPostingController::class, 'show'])->name('jobs.show');
        Route::get('/jobs/{job}/edit', [JobPostingController::class, 'edit'])->name('jobs.edit');
        Route::put('/jobs/{job}', [JobPostingController::class, 'update'])->name('jobs.update');
        Route::post('/jobs/{job}/score-all', [ScoringController::class, 'scoreAll'])->middleware('throttle:scoring')->name('jobs.score-all');
        Route::post('/jobs/{job}/publish', [BillingController::class, 'publishJob'])->name('jobs.publish');

        Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
        Route::get('/applications/{application}', [ApplicationController::class, 'show'])->name('applications.show');
        Route::get('/applications/{application}/resume', [ResumeController::class, 'show'])->name('applications.resume');
        Route::patch('/applications/{application}/status', [ApplicationController::class, 'updateStatus'])->name('applications.status');
        Route::post('/applications/{application}/invite', [ApplicationController::class, 'invite'])->name('applications.invite');
        Route::post('/applications/{application}/score', [ScoringController::class, 'score'])->middleware('throttle:scoring')->name('applications.score');

        Route::get('/settings', [CompanySettingsController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [CompanySettingsController::class, 'update'])->name('settings.update');

        Route::post('/credits/checkout', [BillingController::class, 'buyCredits'])->name('credits.checkout');
    });

    Route::get('/billing/success', [BillingController::class, 'success'])->name('billing.success');
    Route::get('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
