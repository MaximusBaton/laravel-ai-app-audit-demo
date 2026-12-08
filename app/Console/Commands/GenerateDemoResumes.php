<?php

namespace App\Console\Commands;

use Dompdf\Dompdf;
use Illuminate\Console\Command;

class GenerateDemoResumes extends Command
{
    protected $signature = 'demo:resumes';

    protected $description = 'Generate the demo resume PDFs in demo/resumes from database/seeders/data/demo.php';

    public function handle(): int
    {
        if (! class_exists(Dompdf::class)) {
            $this->error('dompdf/dompdf is not installed. Run composer install with dev dependencies.');

            return self::FAILURE;
        }

        $data = require database_path('seeders/data/demo.php');
        $directory = base_path('demo/resumes');

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        foreach ($data['candidates'] as $candidate) {
            $dompdf = new Dompdf;
            $dompdf->loadHtml(view('demo.resume', $candidate)->render());
            $dompdf->setPaper('letter');
            $dompdf->render();

            $path = "{$directory}/{$candidate['file']}.pdf";
            file_put_contents($path, $dompdf->output());

            $this->line("Created {$path}");
        }

        return self::SUCCESS;
    }
}
