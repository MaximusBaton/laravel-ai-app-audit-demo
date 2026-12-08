<?php

namespace App\Services\Ai;

use RuntimeException;

/**
 * The model stopped without a complete answer: it refused, or it ran out of
 * output tokens. Asking again with the same prompt gives the same result, so
 * the caller should not retry.
 */
class IncompleteResponseException extends RuntimeException
{
    public function __construct(public readonly string $stopReason)
    {
        parent::__construct("The model did not finish its answer (stop reason: {$stopReason}).");
    }
}
