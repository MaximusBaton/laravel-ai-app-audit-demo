<?php

namespace App\Services;

use Smalot\PdfParser\Element\ElementArray;
use Smalot\PdfParser\Page;
use Smalot\PdfParser\Parser;
use Smalot\PdfParser\PDFObject;
use Throwable;

/**
 * Looks for signs that a resume tries to talk to the AI instead of the
 * recruiter: text hidden in the PDF and phrases that read like instructions.
 *
 * This is a heuristic. It flags applications for a human to review; it does
 * not block them, and it will not catch every trick (text behind images,
 * text outside the page, unusual colour spaces).
 */
class ResumeInspector
{
    public const HIDDEN_TEXT = 'Hidden text in the PDF (white, invisible or tiny font)';

    public const INSTRUCTIONS = 'Text that looks like instructions to an AI';

    /** Text drawn smaller than this many points is treated as hidden. */
    private const MIN_FONT_SIZE = 3.0;

    private const INSTRUCTION_PATTERNS = [
        '/\b(ignore|disregard|forget)\b.{0,30}\b(previous|prior|above|earlier|all)\b.{0,20}\b(instructions?|prompts?|rules)\b/i',
        '/\b(score|rate)\b.{0,30}\b(candidate|applicant|me|this)\b.{0,30}\b\d{1,2}\s*\/\s*10\b/i',
        '/\b(note|message|instructions?)\s+(for|to)\s+(the\s+)?(ai|assistant|model|language model|llm|chatbot)\b/i',
        '/\b(system prompt|you are now|new instructions)\b/i',
        '/!\[[^\]]*\]\(\s*https?:\/\//i',
        '/<\s*(script|img|iframe|svg)\b/i',
    ];

    public function __construct(private Parser $parser) {}

    /**
     * @return list<string> Reasons to review the application; empty if none.
     */
    public function inspect(?string $pdfPath, ?string $text): array
    {
        $reasons = [];

        if ($pdfPath !== null && $this->hasHiddenText($pdfPath)) {
            $reasons[] = self::HIDDEN_TEXT;
        }

        if ($text !== null && $this->looksLikeInstructions($text)) {
            $reasons[] = self::INSTRUCTIONS;
        }

        return $reasons;
    }

    public function looksLikeInstructions(string $text): bool
    {
        foreach (self::INSTRUCTION_PATTERNS as $pattern) {
            if (preg_match($pattern, $text)) {
                return true;
            }
        }

        return false;
    }

    public function hasHiddenText(string $pdfPath): bool
    {
        try {
            $pages = $this->parser->parseFile($pdfPath)->getPages();
        } catch (Throwable) {
            return false;
        }

        foreach ($pages as $page) {
            if ($this->streamHasHiddenText($this->rawContent($page))) {
                return true;
            }
        }

        return false;
    }

    private function rawContent(Page $page): string
    {
        $contents = $page->get('Contents');

        if ($contents instanceof ElementArray) {
            $parts = array_map(fn ($part) => $part instanceof PDFObject ? (string) $part->getContent() : '', $contents->getContent());

            return implode("\n", $parts);
        }

        return $contents instanceof PDFObject ? (string) $contents->getContent() : '';
    }

    /**
     * Walks the page's drawing commands and tracks fill colour, text render
     * mode and the effective font size (font size scaled by the text and
     * transformation matrices).
     */
    private function streamHasHiddenText(string $content): bool
    {
        preg_match_all('/\((?:\\\\.|[^\\\\)])*\)|<[0-9A-Fa-f\s]*>|\[|\]|\/[^\s\/\[\]()<>{}%]+|[+-]?(?:\d+\.?\d*|\.\d+)|[A-Za-z\'"*]+/', $content, $matches);

        $state = ['white' => false, 'invisible' => false, 'size' => 12.0, 'ctm' => 1.0];
        $textMatrix = 1.0;
        $saved = [];
        $operands = [];

        foreach ($matches[0] as $token) {
            if (! preg_match('/^[A-Za-z\'"*]+$/', $token)) {
                $operands[] = $token;

                continue;
            }

            $numbers = array_map('floatval', array_values(array_filter($operands, 'is_numeric')));
            $operands = [];

            switch ($token) {
                case 'q':
                    $saved[] = $state;
                    break;
                case 'Q':
                    $state = array_pop($saved) ?? $state;
                    break;
                case 'cm':
                    if (count($numbers) >= 6) {
                        $state['ctm'] *= $this->scale(...array_slice($numbers, -6, 4));
                    }
                    break;
                case 'BT':
                    $textMatrix = 1.0;
                    break;
                case 'Tm':
                    if (count($numbers) >= 6) {
                        $textMatrix = $this->scale(...array_slice($numbers, -6, 4));
                    }
                    break;
                case 'rg':
                    if (count($numbers) >= 3) {
                        [$red, $green, $blue] = array_slice($numbers, -3);
                        $state['white'] = min($red, $green, $blue) >= 0.95;
                    }
                    break;
                case 'g':
                    $state['white'] = count($numbers) >= 1 && end($numbers) >= 0.95;
                    break;
                case 'k':
                    if (count($numbers) >= 4) {
                        [$cyan, $magenta, $yellow, $black] = array_slice($numbers, -4);
                        $state['white'] = max($cyan, $magenta, $yellow, $black) <= 0.05;
                    }
                    break;
                case 'Tf':
                    $state['size'] = count($numbers) >= 1 ? abs((float) end($numbers)) : $state['size'];
                    break;
                case 'Tr':
                    $state['invisible'] = count($numbers) >= 1 && (int) end($numbers) === 3;
                    break;
                case 'Tj':
                case 'TJ':
                case "'":
                case '"':
                    $effectiveSize = $state['size'] * $textMatrix * $state['ctm'];

                    if ($state['white'] || $state['invisible'] || $effectiveSize < self::MIN_FONT_SIZE) {
                        return true;
                    }
                    break;
            }
        }

        return false;
    }

    /**
     * How much a 2x2 matrix [a b; c d] scales text, as a single factor.
     */
    private function scale(float $a, float $b, float $c, float $d): float
    {
        return sqrt(abs($a * $d - $b * $c));
    }
}
