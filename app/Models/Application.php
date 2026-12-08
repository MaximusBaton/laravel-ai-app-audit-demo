<?php

namespace App\Models;

use App\Models\Scopes\CurrentCompanyScope;
use Database\Factories\ApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([CurrentCompanyScope::class])]
#[Fillable(['job_id', 'name', 'email', 'phone', 'resume_path', 'resume_text', 'ai_score', 'ai_summary', 'ai_strengths', 'ai_concerns', 'status'])]
class Application extends Model
{
    /** @use HasFactory<ApplicationFactory> */
    use HasFactory;

    public const STATUSES = ['new', 'shortlisted', 'rejected', 'invited'];

    /**
     * Flag the application for a human to check, keeping earlier reasons.
     */
    public function flagForReview(string $reason): void
    {
        $reasons = array_filter(explode('; ', (string) $this->review_reason));

        if (! in_array($reason, $reasons, true)) {
            $reasons[] = $reason;
        }

        $this->forceFill([
            'needs_review' => true,
            'review_reason' => implode('; ', $reasons),
        ])->save();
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
            'ai_score' => 'integer',
            'ai_strengths' => 'array',
            'ai_concerns' => 'array',
            'needs_review' => 'boolean',
        ];
    }
}
