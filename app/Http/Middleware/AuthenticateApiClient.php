<?php

namespace App\Http\Middleware;

use App\Models\ApiClient;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiClient
{
    public function handle(Request $request, Closure $next, string $scope = ''): Response
    {
        $keyId = (string) $request->header('X-API-Key', '');
        $secret = (string) $request->header('X-API-Secret', '');

        if ($keyId === '' || $secret === '') {
            return response()->json([
                'error' => 'missing_credentials',
                'message' => 'X-API-Key and X-API-Secret headers are required.',
            ], 401);
        }

        $client = ApiClient::query()->where('key_id', $keyId)->first();

        if ($client === null || ! hash_equals($client->secret_hash, ApiClient::hashSecret($secret))) {
            return response()->json(['error' => 'invalid_credentials', 'message' => 'Invalid API credentials.'], 401);
        }

        if (! $client->isUsable()) {
            return response()->json(['error' => 'client_inactive', 'message' => 'This API client is disabled or expired.'], 403);
        }

        if ($scope !== '' && ! $client->hasScope($scope)) {
            return response()->json([
                'error' => 'insufficient_scope',
                'message' => 'This API client does not have the required scope: '.$scope,
            ], 403);
        }

        $rateKey = 'api-client:'.$client->id;
        $limit = max(1, (int) $client->rate_limit_per_minute);

        if (RateLimiter::tooManyAttempts($rateKey, $limit)) {
            return response()->json([
                'error' => 'rate_limited',
                'message' => 'Rate limit exceeded. Retry after '.RateLimiter::availableIn($rateKey).' seconds.',
            ], 429, ['Retry-After' => (string) RateLimiter::availableIn($rateKey)]);
        }

        RateLimiter::hit($rateKey, 60);
        $client->forceFill(['last_used_at' => now()])->save();

        $request->attributes->set('api_client', $client);

        return $next($request);
    }
}
