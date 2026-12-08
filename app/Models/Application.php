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
#[Fillable(['job_id', 'name', 'email', 'phone', 'resume_path', 'resume_text', 'ai_score', 'ai_summary', 'status'])]
class Application extends Model
{
    /** @use HasFactory<ApplicationFactory> */
    use HasFactory;

    public const STATUSES = ['new', 'shortlisted', 'rejected', 'invited'];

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
        ];
    }
}
