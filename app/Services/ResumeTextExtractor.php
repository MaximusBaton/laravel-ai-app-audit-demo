<?php

namespace App\Services;

use Smalot\PdfParser\Parser;

class ResumeTextExtractor
{
    public function __construct(private Parser $parser) {}

    public function extract(string $path): string
    {
        $text = $this->parser->parseFile($path)->getText();

        return trim((string) preg_replace("/[ \t]+\n/", "\n", $text));
    }
}
