<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiKeyMiddleware
{
    public function handle(Request $request, Closure $next): JsonResponse
    {
        $configuredKey = config('services.sap_bridge.api_key') ?? env('SAP_BRIDGE_API_KEY');
        $providedKey = $request->header('x-sap-bridge-api-key');

        if (!$configuredKey || !$providedKey || !hash_equals($configuredKey, $providedKey)) {
            return response()->json([
                'message' => 'Unauthorized.',
            ], 401);
        }

        return $next($request);
    }
}


