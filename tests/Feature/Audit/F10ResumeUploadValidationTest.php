<?php

namespace Tests\Feature\Audit;

use App\Models\Application;
use App\Models\JobPosting;
use Dompdf\Dompdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * F10: only real, reasonably sized PDF files are accepted as resumes.
 */
class F10ResumeUploadValidationTest extends TestCase
{
    use RefreshDatabase;

    private JobPosting $job;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        $this->job = JobPosting::factory()->create();
    }

    public function test_html_file_is_rejected(): void
    {
        $this->apply(UploadedFile::fake()->createWithContent('resume.html', '<html><script>alert(document.cookie)</script></html>'))
            ->assertSessionHasErrors('resume');

        $this->assertSame(0, Application::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_html_renamed_to_pdf_is_rejected(): void
    {
        $this->apply(UploadedFile::fake()->createWithContent('resume.pdf', '<html><script>alert(document.cookie)</script></html>'))
            ->assertSessionHasErrors('resume');

        $this->assertSame(0, Application::count());
    }

    public function test_svg_file_is_rejected(): void
    {
        $this->apply(UploadedFile::fake()->createWithContent('resume.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"></svg>'))
            ->assertSessionHasErrors('resume');

        $this->assertSame(0, Application::count());
    }

    public function test_oversized_file_is_rejected(): void
    {
        $this->apply(UploadedFile::fake()->create('resume.pdf', 6 * 1024, 'application/pdf'))
            ->assertSessionHasErrors('resume');

        $this->assertSame(0, Application::count());
    }

    public function test_pdf_with_too_many_pages_is_rejected(): void
    {
        $this->apply($this->pdfWithPages(6))->assertSessionHasErrors('resume');

        $this->assertSame(0, Application::count());
    }

    public function test_normal_pdf_is_accepted(): void
    {
        $this->apply($this->pdfWithPages(2))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('jobs.applied', $this->job));

        $this->assertSame(1, Application::count());
    }

    /**
     * @return TestResponse<Response>
     */
    private function apply(UploadedFile $file): TestResponse
    {
        return $this->post(route('jobs.apply', $this->job), [
            'name' => 'Casey Example',
            'email' => 'casey@example.com',
            'resume' => $file,
        ]);
    }

    private function pdfWithPages(int $pages): UploadedFile
    {
        $html = implode('<div style="page-break-before: always"></div>', array_fill(0, $pages, '<p>Casey Example, PHP developer</p>'));
        $dompdf = new Dompdf;
        $dompdf->loadHtml($html);
        $dompdf->render();

        $path = tempnam(sys_get_temp_dir(), 'cv');
        file_put_contents($path, $dompdf->output());

        return new UploadedFile($path, 'resume.pdf', 'application/pdf', null, true);
    }
}
