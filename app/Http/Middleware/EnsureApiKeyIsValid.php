<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiKeyIsValid
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! self::hasValidKey($request)) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized API Access: Invalid or missing API key.',
            ], 401);
        }

        return $next($request);
    }

    public static function hasValidKey(Request $request): bool
    {
        $apiKey = (string) $request->header('X-API-KEY');
        $expected = (string) config('services.portal.api_key');

        return $apiKey !== '' && $expected !== '' && hash_equals($expected, $apiKey);
    }

    /**
     * The end visitor's IP. Calls with a valid key come from our own client website's server,
     * so the connection IP is that server's and shared by every visitor; the site forwards the
     * visitor's IP in X-Client-IP. The header is trusted only when the key is valid, so callers
     * without the key cannot choose the IP they are counted under.
     *
     * Static so the rate limiter can use it too: Laravel runs throttle middleware before this one.
     */
    public static function clientIp(Request $request): ?string
    {
        if (self::hasValidKey($request)) {
            $forwarded = trim((string) $request->header('X-Client-IP'));

            if (filter_var($forwarded, FILTER_VALIDATE_IP)) {
                return $forwarded;
            }
        }

        return $request->ip();
    }
}
