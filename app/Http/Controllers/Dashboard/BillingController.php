<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\JobPosting;
use App\Models\Payment;
use App\Services\Payments\PaymentGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function __construct(private PaymentGateway $gateway) {}

    public function publishJob(JobPosting $job): RedirectResponse
    {
        Gate::authorize('manage', $job);

        $payment = Payment::create([
            'company_id' => $job->company_id,
            'job_id' => $job->id,
            'type' => Payment::TYPE_JOB_POST,
            'amount' => (int) config('payments.job_post_price'),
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
            'amount' => (int) config('payments.credits_pack_price'),
            'currency' => config('payments.currency'),
        ]);

        return $this->checkout($payment, config('payments.credits_pack_size').' AI scoring credits');
    }

    /**
     * Shows the current payment status. Only the verified Stripe webhook
     * marks a payment as paid: anyone can open this URL without paying.
     */
    public function success(Request $request): View
    {
        $payment = Payment::with('job')
            ->where('company_id', $request->user()->company_id)
            ->where('stripe_session_id', (string) $request->query('session_id'))
            ->firstOrFail();

        return view('billing.success', ['payment' => $payment]);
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
