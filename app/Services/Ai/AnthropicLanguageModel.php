<?php

namespace App\Services\Ai;

use Anthropic\Client;
use Anthropic\Messages\TextBlock;

class AnthropicLanguageModel implements LanguageModel
{
    /** Stop reasons that mean the answer is missing or cut off. */
    private const INCOMPLETE = ['refusal', 'max_tokens', 'model_context_window_exceeded'];

    public function __construct(
        private Client $client,
        private string $model,
        private int $maxTokens,
    ) {}

    public function complete(string $prompt, ?string $system = null): string
    {
        $message = $this->client->messages->create(
            maxTokens: $this->maxTokens,
            messages: [['role' => 'user', 'content' => $prompt]],
            model: $this->model,
            system: $system,
        );

        if (in_array($message->stopReason, self::INCOMPLETE, true)) {
            throw new IncompleteResponseException((string) $message->stopReason);
        }

        $text = '';

        foreach ($message->content as $block) {
            if ($block instanceof TextBlock) {
                $text .= $block->text;
            }
        }

        return $text;
    }
}
