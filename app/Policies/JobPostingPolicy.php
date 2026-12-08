<?php

namespace App\Policies;

use App\Models\JobPosting;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class JobPostingPolicy
{
    /**
     * Recruiters manage only their own company's jobs. Other jobs answer
     * 404, so their IDs cannot be probed.
     */
    public function manage(User $user, JobPosting $job): Response
    {
        return $user->company_id === $job->company_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
