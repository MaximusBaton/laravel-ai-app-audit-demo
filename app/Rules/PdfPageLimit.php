<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Smalot\PdfParser\Parser;
use Throwable;

class PdfPageLimit implements ValidationRule
{
    public function __construct(private int $maxPages) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            return;
        }

        try {
            $pages = count((new Parser)->parseFile($value->getRealPath())->getPages());
        } catch (Throwable) {
            $fail('The :attribute must be a readable PDF file.');

            return;
        }

        if ($pages > $this->maxPages) {
            $fail("The :attribute may not have more than {$this->maxPages} pages.");
        }
    }
}
