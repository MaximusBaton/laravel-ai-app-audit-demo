<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\JobPosting;
use App\Models\Payment;
use App\Services\Payments\PaymentFulfiller;
use App\Services\Payments\PaymentGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function __construct(private PaymentGateway $gateway) {}

    public function publishJob(Request $request, JobPosting $job): RedirectResponse
    {
        Gate::authorize('manage', $job);

        $payment = Payment::create([
            'company_id' => $job->company_id,
            'job_id' => $job->id,
            'type' => Payment::TYPE_JOB_POST,
            'amount' => (int) $request->input('amount'),
            'currency' => config('payments.currency'),
        ]);

        $job->forceFill(['status' => JobPosting::STATUS_PENDING_PAYMENT])->save();

        return $this->checkout($payment, 'Job post: '.$job->title);
    }

    public function buyCredits(Request $request): RedirectResponse
    {
        $payment = Payment::create([
            'company_id' => $request->user()->company_id,
            'type' => Payment::TYPE_CREDITS,
            'amount' => (int) $request->input('amount'),
            'currency' => config('payments.currency'),
        ]);

        return $this->checkout($payment, config('payments.credits_pack_size').' AI scoring credits');
    }

    public function success(Request $request, PaymentFulfiller $fulfiller): View
    {
        $payment = Payment::where('stripe_session_id', $request->query('session_id'))->firstOrFail();

        // Publish right away so the recruiter does not have to wait for the webhook.
        if ($payment->type === Payment::TYPE_JOB_POST && $payment->status !== 'paid') {
            $fulfiller->fulfill($payment);
        }

        return view('billing.success', ['payment' => $payment->fresh(['job'])]);
    }

    public function cancel(): View
    {
        return view('billing.cancel');
    }

    private function checkout(Payment $payment, string $description): RedirectResponse
    {
        $session = $this->gateway->createCheckoutSession($payment, $description);

        $payment->update(['stripe_session_id' => $session->id]);

        return redirect()->away($session->url);
    }
}
