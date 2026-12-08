<?php

namespace App\Services\Ai;

interface LanguageModel
{
    /**
     * Send a prompt to the model and return the text of its answer. The
     * system prompt holds the app's own instructions; the prompt may carry
     * untrusted data.
     */
    public function complete(string $prompt, ?string $system = null): string;
}
