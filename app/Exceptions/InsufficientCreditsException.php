<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientCreditsException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Not enough AI credits. Buy a credit pack to continue scoring.');
    }
}
