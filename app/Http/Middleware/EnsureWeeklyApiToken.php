<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protects the automation API with a shared bearer token (WEEKLY_API_TOKEN).
 * Denies every request when no token is configured.
 */
class EnsureWeeklyApiToken
{
    public function __construct(private ?string $token = null) {}

    public function handle(Request $request, Closure $next): Response
    {
        $expected = $this->token ?? (string) config('services.weekly_api.token', '');
        $given = (string) $request->bearerToken();

        if ($expected === '' || $given === '' || ! hash_equals($expected, $given)) {
            return new JsonResponse(['message' => 'Unauthorized'], 401);
        }

        return $next($request);
    }
}
