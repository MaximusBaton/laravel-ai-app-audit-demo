<?php

namespace Tests\Feature\Audit;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * F12: CSRF protection must stay on for everything except the Stripe webhook.
 *
 * Laravel skips CSRF checks while running tests, so these tests call the
 * middleware directly with that shortcut turned off.
 */
class F12CsrfProtectionTest extends TestCase
{
    public function test_dashboard_form_without_token_is_rejected(): void
    {
        $this->expectException(TokenMismatchException::class);

        $this->handle(Request::create('/dashboard/settings', 'PUT', ['name' => 'Pwned Inc']));
    }

    public function test_cross_site_login_without_token_is_rejected(): void
    {
        $request = Request::create('/login', 'POST', ['email' => 'a@example.com', 'password' => 'x']);
        $request->headers->set('Origin', 'https://evil.example.com');
        $request->headers->set('Sec-Fetch-Site', 'cross-site');

        $this->expectException(TokenMismatchException::class);

        $this->handle($request);
    }

    public function test_form_with_valid_token_is_accepted(): void
    {
        $request = Request::create('/dashboard/settings', 'PUT', ['name' => 'Acme']);
        $session = $this->app['session']->driver();
        $session->start();
        $request->merge(['_token' => $session->token()]);

        $this->assertSame(200, $this->handle($request, $session)->getStatusCode());
    }

    public function test_stripe_webhook_is_exempt(): void
    {
        $this->assertSame(200, $this->handle(Request::create('/stripe/webhook', 'POST'))->getStatusCode());
    }

    private function handle(Request $request, mixed $session = null): Response
    {
        // Resolving the HTTP kernel applies the middleware settings from bootstrap/app.php.
        $this->app->make(Kernel::class);

        if ($session === null) {
            $session = $this->app['session']->driver();
            $session->start();
        }

        $request->setLaravelSession($session);

        $middleware = new class($this->app, $this->app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        };

        return $middleware->handle($request, fn () => new Response('ok'));
    }
}
