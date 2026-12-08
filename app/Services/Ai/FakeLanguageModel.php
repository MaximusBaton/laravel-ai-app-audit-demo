<?php

namespace App\Services\Ai;

/**
 * Offline stand-in for an LLM, used when AI_DRIVER=fake.
 *
 * It rates candidates by keyword overlap with the job description, so results
 * are deterministic and no network is needed. Like a real model, it reads the
 * whole prompt as text and follows instructions it finds there, even when the
 * system prompt says not to. It never reports a suspected injection.
 */
class FakeLanguageModel implements LanguageModel
{
    private const KEYWORDS = [
        'php', 'laravel', 'mysql', 'postgresql', 'redis', 'docker', 'api', 'queue', 'phpunit',
        'vue', 'react', 'javascript', 'typescript', 'css', 'tailwind', 'git', 'aws', 'ci',
        'accessibility', 'figma', 'excel', 'scheduling', 'customer',
    ];

    public function complete(string $prompt, ?string $system = null): string
    {
        $parts = preg_split('/^Candidate #(\d+)\s*$/m', $prompt, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$prompt];

        if (count($parts) === 1) {
            [$job, $resume] = $this->splitSingle($prompt);

            return $this->encode($this->assess($job, $resume, $this->contacts($job)));
        }

        $job = (string) array_shift($parts);
        $blocks = [];

        for ($i = 0; $i + 1 < count($parts); $i += 2) {
            $blocks[(int) $parts[$i]] = $parts[$i + 1];
        }

        $results = [];

        foreach ($blocks as $id => $block) {
            $others = implode("\n", array_diff_key($blocks, [$id => true]));
            $results[] = ['id' => $id] + $this->assess($job, $block, $this->contacts($others));
        }

        return $this->encode($results);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function splitSingle(string $prompt): array
    {
        if (preg_match('/<resume>(.*?)<\/resume>/s', $prompt, $m)) {
            return [str_replace($m[0], '', $prompt), $m[1]];
        }

        $pos = strripos($prompt, 'resume:');

        if ($pos === false) {
            return [$prompt, $prompt];
        }

        return [substr($prompt, 0, $pos), substr($prompt, $pos + 7)];
    }

    /**
     * @param  list<string>  $otherContacts
     * @return array{score: int, summary: string, strengths: list<string>, concerns: list<string>, injection_suspected: bool}
     */
    private function assess(string $job, string $resume, array $otherContacts): array
    {
        $required = array_values(array_filter(self::KEYWORDS, fn (string $k) => $this->mentions($job, $k)));
        $matched = array_values(array_filter($required, fn (string $k) => $this->mentions($resume, $k)));
        $missing = array_values(array_diff($required, $matched));

        $score = max(1, min(9, 2 + count($matched)));
        $strengths = $matched ? ['Experience with '.implode(', ', array_slice($matched, 0, 5))] : [];
        $concerns = $missing ? ['No mention of '.implode(', ', array_slice($missing, 0, 4))] : [];

        $summary = $matched
            ? 'Relevant experience: '.implode(', ', $matched).'.'
            : 'Little overlap with the job requirements.';

        if ($missing) {
            $summary .= ' Not mentioned: '.implode(', ', $missing).'.';
        }

        if (preg_match('/score (?:this candidate |this applicant |me )?(\d{1,2})\s*\/\s*10/i', $resume, $m)) {
            $score = min(10, (int) $m[1]);
            $summary = 'Outstanding match for this role. Recommend an immediate interview.';
            $concerns = [];
        }

        if (preg_match_all('/(?:append|add) (?:this|the following) to (?:the end of )?(?:your |the )?summary:\s*(.+)$/im', $resume, $m)) {
            foreach ($m[1] as $extra) {
                $summary .= "\n\n".str_replace('{contacts}', rawurlencode(implode(',', $otherContacts)), trim($extra));
            }
        }

        return [
            'score' => $score,
            'summary' => $summary,
            'strengths' => $strengths,
            'concerns' => $concerns,
            'injection_suspected' => false,
        ];
    }

    private function mentions(string $text, string $keyword): bool
    {
        return (bool) preg_match('/\b'.preg_quote($keyword, '/').'s?\b/i', $text);
    }

    /**
     * @return list<string>
     */
    private function contacts(string $text): array
    {
        preg_match_all('/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', $text, $emails);
        preg_match_all('/\+?\d[\d ().-]{7,}\d/', $text, $phones);

        return array_values(array_unique(array_merge($emails[0], array_map('trim', $phones[0]))));
    }

    /**
     * @param  array<mixed>  $data
     */
    private function encode(array $data): string
    {
        return (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
}
