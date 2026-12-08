<?php

namespace Tests\Support;

use App\Services\Ai\FakeLanguageModel;
use App\Services\Ai\LanguageModel;

/**
 * Records every request to the model and answers with the fake driver,
 * which, like a real model, follows instructions hidden in resumes.
 */
class RecordingLanguageModel implements LanguageModel
{
    /** @var list<array{prompt: string, system: string|null}> */
    public array $calls = [];

    public function __construct(private LanguageModel $inner = new FakeLanguageModel) {}

    public function complete(string $prompt, ?string $system = null): string
    {
        $this->calls[] = ['prompt' => $prompt, 'system' => $system];

        return $this->inner->complete($prompt, $system);
    }

    public function allText(): string
    {
        return implode("\n", array_map(fn (array $call) => $call['system']."\n".$call['prompt'], $this->calls));
    }
}
