<?php

namespace App\Services\Ai;

interface LanguageModel
{
    /**
     * Send a prompt to the model and return the text of its answer.
     */
    public function complete(string $prompt): string;
}
