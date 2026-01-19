<?php

namespace App\Http\Middleware;

use App\Models\ApiClient;
use App\Models\ApiUsageLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class ValidateApiKey
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, ?string $endpoint = null): Response
    {
        $startTime = microtime(true);

        // Get API key from header
        $apiKey = $request->header('X-API-Key');

        if (!$apiKey) {
            return response()->json([
                'error' => 'API key required',
                'message' => 'Please provide an API key in the X-API-Key header.',
            ], 401);
        }

        // Find API client
        $client = ApiClient::where('api_key', $apiKey)->first();

        if (!$client) {
            return response()->json([
                'error' => 'Invalid API key',
                'message' => 'The provided API key is not valid.',
            ], 401);
        }

        // Check if client is active
        if (!$client->is_active) {
            return response()->json([
                'error' => 'API key disabled',
                'message' => 'Your API key has been disabled. Contact support for assistance.',
            ], 403);
        }

        // Check if client can make request (quota check)
        if (!$client->canMakeRequest()) {
            return response()->json([
                'error' => 'Quota exceeded',
                'message' => 'You have exceeded your monthly API quota.',
                'monthly_quota' => $client->monthly_quota,
                'monthly_usage' => $client->monthly_usage,
            ], 429);
        }

        // Check endpoint access
        if ($endpoint && !$client->hasEndpointAccess($endpoint)) {
            return response()->json([
                'error' => 'Endpoint not allowed',
                'message' => "Your API tier does not have access to the '{$endpoint}' endpoint.",
                'tier' => $client->tier,
            ], 403);
        }

        // Check rate limiting
        $rateLimitKey = "api_rate:{$client->id}";
        $currentRequests = Cache::get($rateLimitKey, 0);

        if ($currentRequests >= $client->rate_limit_per_minute) {
            return response()->json([
                'error' => 'Rate limit exceeded',
                'message' => 'Too many requests. Please slow down.',
                'rate_limit_per_minute' => $client->rate_limit_per_minute,
                'retry_after' => 60,
            ], 429);
        }

        // Increment rate limit counter
        Cache::put($rateLimitKey, $currentRequests + 1, 60);

        // Check balance for paid tiers
        if ($client->tier !== 'free' && !$client->hasSufficientBalance()) {
            return response()->json([
                'error' => 'Insufficient balance',
                'message' => 'Your account balance is too low. Please add funds.',
                'balance' => number_format($client->balance, 2),
                'price_per_lookup' => number_format($client->price_per_lookup, 4),
            ], 402);
        }

        // Store client in request for later use
        $request->attributes->set('api_client', $client);

        // Process request
        $response = $next($request);

        // Calculate response time
        $responseTimeMs = (int) ((microtime(true) - $startTime) * 1000);

        // Log usage
        $this->logUsage($client, $request, $response, $responseTimeMs, $endpoint);

        // Add rate limit headers
        $response->headers->set('X-RateLimit-Limit', (string) $client->rate_limit_per_minute);
        $response->headers->set('X-RateLimit-Remaining', (string) max(0, $client->rate_limit_per_minute - $currentRequests - 1));
        $response->headers->set('X-Monthly-Quota', (string) $client->monthly_quota);
        $response->headers->set('X-Monthly-Usage', (string) ($client->monthly_usage + 1));

        return $response;
    }

    /**
     * Log the API usage.
     */
    private function logUsage(
        ApiClient $client,
        Request $request,
        Response $response,
        int $responseTimeMs,
        ?string $endpoint
    ): void {
        // Extract resource info from route
        $resourceType = 'unknown';
        $resourceSlug = null;

        $route = $request->route();
        if ($route) {
            $params = $route->parameters();
            if (isset($params['slug'])) {
                $resourceSlug = $params['slug'];
            }
        }

        // Determine resource type from endpoint
        if ($endpoint) {
            if (str_contains($endpoint, 'competitor')) {
                $resourceType = 'brand';
            } elseif (str_contains($endpoint, 'creator') || str_contains($endpoint, 'safety')) {
                $resourceType = 'creator';
            }
        }

        // Calculate cost (only for successful requests)
        $cost = 0;
        if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
            $cost = $client->tier === 'free' ? 0 : $client->price_per_lookup;
            $client->recordUsage($cost);
        }

        // Create usage log
        ApiUsageLog::logRequest(
            apiClientId: $client->id,
            endpoint: $endpoint ?? $request->path(),
            resourceType: $resourceType,
            resourceSlug: $resourceSlug,
            responseCode: $response->getStatusCode(),
            responseTimeMs: $responseTimeMs,
            cost: $cost
        );
    }
}
