<?php

namespace App\Services\Payments;

use App\Models\JobPosting;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class PaymentFulfiller
{
    /**
     * Mark the payment as paid and deliver what was bought. Stripe may send
     * the same event more than once, so only the call that moves the payment
     * from "pending" to "paid" delivers anything.
     */
    public function fulfill(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $claimed = Payment::whereKey($payment->id)
                ->where('status', 'pending')
                ->update(['status' => 'paid', 'updated_at' => now()]);

            if ($claimed === 0) {
                return;
            }

            $payment->refresh();

            if ($payment->type === Payment::TYPE_JOB_POST) {
                $payment->job?->forceFill(['status' => JobPosting::STATUS_PUBLISHED])->save();
            }

            if ($payment->type === Payment::TYPE_CREDITS) {
                $payment->company->increment('ai_credits', (int) config('payments.credits_pack_size'));
            }
        });
    }
}
