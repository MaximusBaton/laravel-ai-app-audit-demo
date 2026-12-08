<?php

namespace App\Models\Scopes;

use App\Models\JobPosting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Limits applications to the jobs of the signed-in recruiter's company.
 * Queue workers, console commands and guests are not affected.
 */
class CurrentCompanyScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = Auth::user();

        if ($user === null) {
            return;
        }

        $builder->whereIn(
            $model->qualifyColumn('job_id'),
            JobPosting::query()->select('id')->where('company_id', $user->company_id),
        );
    }
}
