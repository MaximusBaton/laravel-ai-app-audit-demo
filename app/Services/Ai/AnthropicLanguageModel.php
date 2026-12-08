<?php

namespace App\Services\Ai;

use Anthropic\Client;
use Anthropic\Messages\TextBlock;

class AnthropicLanguageModel implements LanguageModel
{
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

        $text = '';

        foreach ($message->content as $block) {
            if ($block instanceof TextBlock) {
                $text .= $block->text;
            }
        }

        return $text;
    }
}
