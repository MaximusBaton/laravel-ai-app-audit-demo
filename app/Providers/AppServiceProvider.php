<?php

namespace App\Providers;

use Anthropic\Client as AnthropicClient;
use App\Services\Ai\AnthropicLanguageModel;
use App\Services\Ai\FakeLanguageModel;
use App\Services\Ai\LanguageModel;
use App\Services\Payments\FakePaymentGateway;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\StripePaymentGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Stripe\StripeClient;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(LanguageModel::class, function () {
            if (config('ai.driver') === 'anthropic') {
                return new AnthropicLanguageModel(
                    new AnthropicClient(apiKey: (string) config('ai.anthropic.api_key')),
                    (string) config('ai.anthropic.model'),
                    (int) config('ai.anthropic.max_tokens'),
                );
            }

            return new FakeLanguageModel;
        });

        $this->app->bind(PaymentGateway::class, function () {
            if (config('payments.driver') === 'stripe') {
                return new StripePaymentGateway(new StripeClient((string) config('services.stripe.secret')));
            }

            return new FakePaymentGateway;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('applications', function (Request $request) {
            return Limit::perMinute((int) config('hiring.applications_per_minute'))->by($request->ip());
        });

        RateLimiter::for('scoring', function (Request $request) {
            return Limit::perMinute((int) config('hiring.scoring_requests_per_minute'))
                ->by($request->user()?->company_id ?: $request->ip());
        });
    }
}
