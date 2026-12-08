<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
        }

        if ($request->user()->markEmailAsVerified()) {
            // Breeze code: App\Models\User has the email verification methods but
            // does not opt in to the MustVerifyEmail contract (verification is off).
            event(new Verified($request->user())); // @phpstan-ignore argument.type
        }

        return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
    }
}
