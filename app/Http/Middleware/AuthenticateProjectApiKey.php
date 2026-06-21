<?php

namespace App\Http\Middleware;

use App\Services\ApiKeyService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateProjectApiKey
{
    public function __construct(private ApiKeyService $apiKeyService) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json(['success' => false, 'message' => 'Missing API key.'], 401);
        }

        $apiKey = $this->apiKeyService->findByRawKey($token);

        if (! $apiKey || ! $apiKey->isValid()) {
            return response()->json(['success' => false, 'message' => 'Invalid API key.'], 401);
        }

        if (! $apiKey->project || ! $apiKey->project->is_active) {
            return response()->json(['success' => false, 'message' => 'Project inactive.'], 403);
        }

        $this->apiKeyService->touchLastUsed($apiKey);

        $request->attributes->set('project', $apiKey->project);
        $request->attributes->set('project_api_key', $apiKey);

        return $next($request);
    }
}
