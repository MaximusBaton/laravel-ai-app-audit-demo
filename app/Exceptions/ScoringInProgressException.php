<?php

namespace App\Exceptions;

use RuntimeException;

class ScoringInProgressException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('This application is already being scored. Please wait a few seconds.');
    }
}
