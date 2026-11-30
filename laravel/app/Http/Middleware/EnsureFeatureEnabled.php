<?php

namespace App\Http\Middleware;

use App\Support\FeatureFlag;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFeatureEnabled
{
    public function handle(Request $request, Closure $next, string $flag): Response
    {
        if (! FeatureFlag::enabled($flag)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'This feature is currently disabled.',
                    'feature' => $flag,
                ], 404);
            }

            abort(404);
        }

        return $next($request);
    }
}
