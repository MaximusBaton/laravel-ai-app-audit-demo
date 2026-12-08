<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ApplicationPolicy
{
    /**
     * Recruiters manage only applications to their own company's jobs.
     */
    public function manage(User $user, Application $application): Response
    {
        return $user->company_id === $application->job->company_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
