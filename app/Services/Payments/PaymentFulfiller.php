<?php

namespace App\Services\Payments;

use App\Models\JobPosting;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class PaymentFulfiller
{
    public function fulfill(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $payment->update(['status' => 'paid']);

            if ($payment->type === Payment::TYPE_JOB_POST) {
                $payment->job?->forceFill(['status' => JobPosting::STATUS_PUBLISHED])->save();
            }

            if ($payment->type === Payment::TYPE_CREDITS) {
                $payment->company->increment('ai_credits', (int) config('payments.credits_pack_size'));
            }
        });
    }
}
