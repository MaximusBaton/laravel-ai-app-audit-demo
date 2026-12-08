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
