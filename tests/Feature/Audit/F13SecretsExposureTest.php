<?php

namespace Tests\Feature\Audit;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F13: secrets must not reach the browser or the repository, and production
 * must not run in debug mode.
 */
class F13SecretsExposureTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_expose_only_the_publishable_stripe_key(): void
    {
        config([
            'services.stripe.key' => 'demo-publishable-key-for-test',
            'services.stripe.secret' => 'demo-secret-key-must-not-leak',
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('demo-secret-key-must-not-leak')
            ->assertSee('demo-publishable-key-for-test');
    }

    public function test_docker_compose_does_not_hardcode_the_app_key(): void
    {
        $this->assertStringNotContainsString('APP_KEY', (string) file_get_contents(base_path('docker-compose.yml')));
        $this->assertStringContainsString('key:generate', (string) file_get_contents(base_path('docker/entrypoint.sh')));
    }

    public function test_production_compose_file_does_not_enable_debug_mode(): void
    {
        $compose = (string) file_get_contents(base_path('docker-compose.prod.yml'));

        $this->assertDoesNotMatchRegularExpression('/APP_DEBUG:\s*["\']?true/i', $compose);
        $this->assertMatchesRegularExpression('/APP_DEBUG:\s*["\']?false/i', $compose);
    }
}
