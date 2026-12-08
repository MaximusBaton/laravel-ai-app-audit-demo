<?php

namespace Tests\Feature\Audit;

use Anthropic\Client as AnthropicClient;
use App\Models\Application;
use App\Models\JobPosting;
use App\Models\User;
use App\Services\Ai\AnthropicLanguageModel;
use App\Services\Ai\LanguageModel;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * F20: a real model can refuse to answer or run out of output tokens. Found
 * by testing against real models: Opus refused "Score all" with the injected
 * resume, and Haiku's answer was cut off at max_tokens. The scoring must fail
 * cleanly, without retries, and give the credit back.
 *
 * The Anthropic API is faked at the HTTP level, so the app's own driver runs.
 */
class F20IncompleteModelResponseTest extends TestCase
{
    use RefreshDatabase;

    private User $recruiter;

    private Application $application;

    private MockHandler $api;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        config(['queue.default' => 'database']);

        $this->recruiter = User::factory()->create();
        $this->recruiter->company->forceFill(['ai_credits' => 5])->save();
        $job = JobPosting::factory()->for($this->recruiter->company)->create();
        $this->application = Application::factory()->for($job, 'job')->create(['resume_text' => 'PHP developer']);
    }

    public function test_refusal_fails_the_scoring_and_returns_the_credit(): void
    {
        $this->apiAnswers('refusal', []);

        $this->scoreAndRunQueue();

        $this->assertScoringFailedCleanly();
    }

    public function test_answer_cut_off_at_max_tokens_fails_the_scoring_and_returns_the_credit(): void
    {
        $this->apiAnswers('max_tokens', [['type' => 'text', 'text' => '{"score": 9, "summary": "Strong PHP back']]);

        $this->scoreAndRunQueue();

        $this->assertScoringFailedCleanly();
    }

    public function test_complete_answer_is_still_saved(): void
    {
        $this->apiAnswers('end_turn', [['type' => 'text', 'text' => json_encode([
            'score' => 6,
            'summary' => 'Solid PHP background.',
            'strengths' => ['PHP'],
            'concerns' => [],
            'injection_suspected' => false,
        ])]]);

        $this->scoreAndRunQueue();

        $this->assertSame(6, $this->application->fresh()->ai_score);
        $this->assertSame(4, $this->credits());
    }

    /**
     * @param  list<array<string, mixed>>  $content
     */
    private function apiAnswers(string $stopReason, array $content): void
    {
        $body = (string) json_encode([
            'id' => 'msg_test',
            'type' => 'message',
            'role' => 'assistant',
            'model' => 'claude-haiku-5-5',
            'content' => $content,
            'stop_reason' => $stopReason,
            'stop_sequence' => null,
            'usage' => ['input_tokens' => 100, 'output_tokens' => 0],
        ]);

        $responses = array_fill(0, 3, new Response(200, ['Content-Type' => 'application/json'], $body));
        $this->api = new MockHandler($responses);

        $client = new AnthropicClient(apiKey: 'test-key', requestOptions: [
            'transporter' => new HttpClient(['handler' => HandlerStack::create($this->api)]),
            'maxRetries' => 0,
        ]);

        $this->app->instance(LanguageModel::class, new AnthropicLanguageModel($client, 'claude-haiku-5-5', 2048));
    }

    private function scoreAndRunQueue(): void
    {
        $this->actingAs($this->recruiter)->post(route('dashboard.applications.score', $this->application));

        $this->artisan('queue:work', ['connection' => 'database', '--once' => true, '--stop-when-empty' => true, '--sleep' => 0]);
    }

    private function assertScoringFailedCleanly(): void
    {
        $application = $this->application->fresh();

        $this->assertSame(5, $this->credits(), 'The credit must come back.');
        $this->assertNull($application->ai_score);
        $this->assertSame('new', $application->status);
        $this->assertSame(2, $this->api->count(), 'The model must be called once, not retried.');
        $this->assertSame(0, DB::table('jobs')->count(), 'The job must not wait for a retry.');
    }

    private function credits(): int
    {
        return (int) $this->recruiter->company->fresh()->ai_credits;
    }
}
