<?php

namespace App\Providers;

use App\Contracts\AiAnalysisService;
use App\Models\Incident;
use App\Models\Project;
use App\Policies\IncidentPolicy;
use App\Policies\ProjectPolicy;
use App\Services\Ai\OpenAiCompatibleAiAnalysisService;
use App\Services\Ai\StubAiAnalysisService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AiAnalysisService::class, function () {
            $provider = config('opscenter.ai.provider', 'stub');

            return match ($provider) {
                'openai', 'openai-compatible' => app(OpenAiCompatibleAiAnalysisService::class),
                default => app(StubAiAnalysisService::class),
            };
        });
    }

    public function boot(): void
    {
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(Incident::class, IncidentPolicy::class);

        RateLimiter::for('api-incidents', function (Request $request) {
            $apiKey = $request->attributes->get('project_api_key');

            return Limit::perMinute(120)->by($apiKey?->id ?? $request->ip());
        });
    }
}
