<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['company_id', 'job_id', 'stripe_session_id', 'type', 'amount', 'currency', 'status'])]
class Payment extends Model
{
    public const TYPE_JOB_POST = 'job_post';

    public const TYPE_CREDITS = 'credits';

    /**
     * The price of this purchase in cents, as configured on the server.
     */
    public function expectedAmount(): int
    {
        return (int) match ($this->type) {
            self::TYPE_JOB_POST => config('payments.job_post_price'),
            self::TYPE_CREDITS => config('payments.credits_pack_price'),
            default => 0,
        };
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<JobPosting, $this>
     */
    public function job(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class, 'job_id');
    }

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
        ];
    }
}
